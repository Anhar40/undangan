<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\AiProvider;
use App\Models\ChatFaq;
use App\Models\ChatMessage;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\Chat\ChatContextBuilder;
use App\Support\ChatSettings;
use Database\Seeders\TemplateSeeder;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TemplateSeeder::class);
        Cache::flush();
    }

    public function test_widget_is_hidden_until_a_number_or_chat_is_configured(): void
    {
        // Nothing configured: no floating buttons at all.
        Setting::set(ChatSettings::WHATSAPP_NUMBER, '');

        $this->get('/')->assertOk()->assertDontSee('ud-fab', false);

        // A WhatsApp number alone shows only the WhatsApp button.
        Setting::set(ChatSettings::WHATSAPP_NUMBER, '6287841947229');

        $this->get('/')->assertOk()
            ->assertSee('ud-fab-btn--wa', false)
            ->assertDontSee('data-chat-toggle', false);

        // Enabling chat without a provider still hides the chat button.
        Setting::set(ChatSettings::ENABLED, '1');
        $this->get('/')->assertOk()->assertDontSee('data-chat-toggle', false);

        $this->provider(['name' => 'Primary', 'priority' => 0]);

        $this->get('/')->assertOk()
            ->assertSee('ud-fab-btn--wa', false)
            ->assertSee('data-chat-toggle', false)
            ->assertSee('data-chat-endpoint', false)
            // The panel can be enlarged to fullscreen.
            ->assertSee('data-chat-expand', false)
            ->assertSee('Perbesar chat');
    }

    public function test_chat_endpoint_is_closed_while_disabled(): void
    {
        $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => 'Halo',
        ])->assertNotFound();
    }

    public function test_chat_rejects_invalid_payloads(): void
    {
        $this->enableChat();

        $this->postJson(route('chat.message'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['session', 'message']);

        $this->postJson(route('chat.message'), [
            'session' => 'not-a-uuid',
            'message' => 'Halo',
        ])->assertUnprocessable()->assertJsonValidationErrors('session');

        $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => str_repeat('a', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors('message');
    }

    public function test_chat_is_rate_limited_per_ip(): void
    {
        $this->enableChat();
        Http::fake(['*' => $this->completion('Halo!')]);

        $session = (string) Str::uuid();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('chat.message'), [
                'session' => $session,
                'message' => 'Pesan '.$i,
            ])->assertOk();
        }

        $this->postJson(route('chat.message'), [
            'session' => $session,
            'message' => 'Pesan ke-11',
        ])->assertStatus(429);
    }

    public function test_the_prompt_is_grounded_in_template_prices_from_the_database(): void
    {
        $this->enableChat();
        Http::fake(['*' => $this->completion('Silakan pilih template.')]);

        Template::query()->where('slug', 'tema1')->update(['price' => 123000]);

        $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => 'Harga template apa saja?',
        ])->assertOk();

        Http::assertSent(function ($request): bool {
            $system = $request['messages'][0]['content'] ?? '';

            return str_contains($system, 'Rp123.000')
                && str_contains($system, 'HARGA AKTIVASI');
        });
    }

    public function test_an_invented_price_is_replaced_with_the_fallback(): void
    {
        $this->enableChat();
        // 999.000 is not in the catalog, so this answer must not reach the visitor.
        Http::fake(['*' => $this->completion('Harganya hanya Rp999.000 saja, sangat murah!')]);

        $response = $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => 'Berapa harganya?',
        ])->assertOk();

        $this->assertSame(ChatSettings::fallback(), $response->json('reply'));
        $this->assertStringNotContainsString('999.000', (string) $response->json('reply'));
    }

    public function test_a_price_that_exists_in_the_context_is_kept(): void
    {
        $this->enableChat();
        Template::query()->update(['price' => 150000]);
        Http::fake(['*' => $this->completion('Biaya aktivasi Rp150.000 sekali bayar.')]);

        $response = $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => 'Berapa biayanya?',
        ])->assertOk();

        $this->assertStringContainsString('Rp150.000', (string) $response->json('reply'));
    }

    public function test_a_matching_faq_is_answered_without_calling_the_provider(): void
    {
        $this->enableChat();
        Http::fake();

        ChatFaq::create([
            'question' => 'Apakah tamu perlu login?',
            'answer' => 'Tidak perlu. Tamu cukup membuka tautan undangan.',
            'keywords' => null,
            'is_active' => true,
        ]);

        $response = $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => 'apakah tamu perlu login',
        ])->assertOk();

        $this->assertSame('Tidak perlu. Tamu cukup membuka tautan undangan.', $response->json('reply'));
        Http::assertNothingSent();
    }

    public function test_the_next_provider_answers_when_the_first_one_fails(): void
    {
        $this->enableChat();

        $broken = $this->provider(['name' => 'Rusak', 'base_url' => 'https://broken.test/v1', 'priority' => 0]);
        $healthy = $this->provider(['name' => 'Sehat', 'base_url' => 'https://healthy.test/v1', 'priority' => 1]);

        Http::fake([
            'https://broken.test/*' => Http::response(['error' => 'boom'], 500),
            'https://healthy.test/*' => $this->completion('Jawaban dari provider kedua.'),
        ]);

        $response = $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => 'Halo',
        ])->assertOk();

        $this->assertSame('Jawaban dari provider kedua.', $response->json('reply'));

        $assistant = ChatMessage::where('role', ChatMessage::ROLE_ASSISTANT)->latest('id')->firstOrFail();
        $this->assertSame($healthy->id, $assistant->ai_provider_id);
        $this->assertNotSame($broken->id, $assistant->ai_provider_id);
    }

    public function test_the_budget_stops_the_conversation_and_points_to_whatsapp(): void
    {
        $this->enableChat();
        Setting::set(ChatSettings::MAX_MESSAGES, '1');
        Setting::set(ChatSettings::WHATSAPP_NUMBER, '6287841947229');
        Http::fake(['*' => $this->completion('Halo!')]);

        $session = (string) Str::uuid();

        $this->postJson(route('chat.message'), ['session' => $session, 'message' => 'Pertama'])
            ->assertOk();

        $second = $this->postJson(route('chat.message'), ['session' => $session, 'message' => 'Kedua'])
            ->assertOk();

        $this->assertStringContainsString('wa.me', (string) $second->json('reply'));
        Http::assertSentCount(1);
    }

    public function test_user_markup_is_stripped_before_it_reaches_the_model(): void
    {
        $this->enableChat();
        Http::fake(['*' => $this->completion('Baik.')]);

        $this->postJson(route('chat.message'), [
            'session' => (string) Str::uuid(),
            'message' => '<script>alert(1)</script>Halo admin',
        ])->assertOk();

        Http::assertSent(function ($request): bool {
            $messages = $request->data()['messages'] ?? [];
            $last = $messages === [] ? [] : $messages[count($messages) - 1];

            return ($last['content'] ?? null) === 'alert(1)Halo admin';
        });
    }

    public function test_provider_api_keys_are_encrypted_and_never_rendered(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.chat.providers.store'), [
            'name' => 'OpenRouter',
            'driver' => 'openai_compatible',
            'base_url' => 'https://openrouter.ai/api/v1',
            'model' => 'deepseek/deepseek-chat',
            'api_key' => 'sk-secret-value',
            'temperature' => 0.3,
            'max_tokens' => 400,
            'timeout' => 15,
            'priority' => 0,
            'is_active' => '1',
        ])->assertRedirect(route('admin.chat.providers.index'));

        $provider = AiProvider::firstOrFail();
        $this->assertSame('sk-secret-value', $provider->api_key);

        $raw = DB::table('ai_providers')->where('id', $provider->id)->value('api_key');
        $this->assertNotSame('sk-secret-value', $raw);

        $this->actingAs($admin)->get(route('admin.chat.providers.index'))
            ->assertOk()
            ->assertDontSee('sk-secret-value');

        // An empty key on update keeps the stored secret.
        $this->actingAs($admin)->put(route('admin.chat.providers.update', $provider), [
            'name' => 'OpenRouter Baru',
            'driver' => 'openai_compatible',
            'base_url' => 'https://openrouter.ai/api/v1',
            'model' => 'deepseek/deepseek-chat',
            'api_key' => '',
            'temperature' => 0.3,
            'max_tokens' => 400,
            'timeout' => 15,
            'priority' => 0,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('sk-secret-value', $provider->fresh()->api_key);
        $this->assertSame('OpenRouter Baru', $provider->fresh()->name);
    }

    public function test_admin_chat_pages_render(): void
    {
        $admin = $this->admin();
        $provider = $this->provider();

        $this->actingAs($admin)->get(route('admin.chat.settings'))
            ->assertOk()
            ->assertSee('Live Chat')
            ->assertSee('Data yang Dibaca Bot');

        $this->actingAs($admin)->get(route('admin.chat.providers.index'))
            ->assertOk()
            ->assertSee('Provider AI')
            ->assertSee($provider->model);

        $this->actingAs($admin)->get(route('admin.chat.providers.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.chat.providers.edit', $provider))->assertOk();
    }

    public function test_customers_cannot_open_chat_settings(): void
    {
        $this->actingAs($this->customer())
            ->get(route('admin.chat.settings'))
            ->assertForbidden();
    }

    public function test_admin_can_save_chat_settings(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.chat.settings.update'), [
            'chat_enabled' => '1',
            'chat_welcome' => 'Halo, ada yang bisa dibantu?',
            'chat_whatsapp_number' => '628111222333',
            'chat_whatsapp_message' => 'Halo admin',
            'chat_max_messages' => 15,
            'chat_daily_token_budget' => 20000,
            'chat_operational_hours' => 'Setiap hari 08.00–21.00',
            'chat_fallback' => 'Belum ada datanya, silakan hubungi admin.',
        ])->assertRedirect(route('admin.chat.settings'));

        $this->assertTrue(ChatSettings::enabled());
        $this->assertSame(15, ChatSettings::maxMessages());
        $this->assertSame(20000, ChatSettings::dailyTokenBudget());
        $this->assertSame('628111222333', ChatSettings::whatsappNumber());
    }

    public function test_context_is_cached_until_it_is_invalidated(): void
    {
        $builder = app(ChatContextBuilder::class);
        $builder->forget();

        $first = $builder->build();

        Template::query()->update(['price' => 99000]);

        $this->assertSame($first['text'], $builder->build()['text']);

        $builder->forget();
        $this->assertStringContainsString('Rp99.000', $builder->build()['text']);
    }

    private function enableChat(): void
    {
        Setting::set(ChatSettings::ENABLED, '1');
        Setting::set(ChatSettings::WHATSAPP_NUMBER, '6287841947229');
        $this->provider(['name' => 'Primary', 'priority' => 0]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function provider(array $attributes = []): AiProvider
    {
        return AiProvider::create(array_merge([
            'name' => 'Provider',
            'driver' => 'openai_compatible',
            'base_url' => 'https://api.test/v1',
            'model' => 'test-model',
            'api_key' => 'sk-test-key',
            'temperature' => 0.3,
            'max_tokens' => 200,
            'timeout' => 10,
            'priority' => 0,
            'is_active' => true,
        ], $attributes));
    }

    private function completion(string $content): PromiseInterface|Response
    {
        return Http::response([
            'model' => 'test-model',
            'choices' => [
                ['message' => ['role' => 'assistant', 'content' => $content]],
            ],
            'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 30],
        ], 200);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Super Admin Chat',
            'email' => 'chat-admin-'.uniqid().'@example.test',
            'google_id' => 'google-chat-admin-'.uniqid(),
            'role' => Role::SuperAdmin,
            'status' => UserStatus::Active,
        ]);
    }

    private function customer(): User
    {
        return User::create([
            'name' => 'Customer Chat',
            'email' => 'chat-customer-'.uniqid().'@example.test',
            'google_id' => 'google-chat-customer-'.uniqid(),
            'role' => Role::Customer,
            'status' => UserStatus::Active,
        ]);
    }
}
