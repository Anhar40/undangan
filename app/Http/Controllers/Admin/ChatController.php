<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AiProvider;
use App\Models\ChatFaq;
use App\Models\Setting;
use App\Services\Chat\ChatContextBuilder;
use App\Support\ChatSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function settings(ChatContextBuilder $contextBuilder): View
    {
        return view('admin.chat.settings', [
            'enabled' => ChatSettings::enabled(),
            'welcome' => ChatSettings::welcome(),
            'whatsappNumber' => ChatSettings::whatsappNumber(),
            'whatsappMessage' => ChatSettings::whatsappMessage(),
            'maxMessages' => ChatSettings::maxMessages(),
            'dailyTokenBudget' => ChatSettings::dailyTokenBudget(),
            'operationalHours' => ChatSettings::operationalHours(),
            'fallback' => ChatSettings::fallback(),
            'faqs' => ChatFaq::query()->orderBy('sort_order')->orderBy('id')->get(),
            'providers' => AiProvider::query()->inFallbackOrder()->get(),
            'preview' => $contextBuilder->build(),
        ]);
    }

    public function updateSettings(Request $request, ChatContextBuilder $contextBuilder): RedirectResponse
    {
        $data = $request->validate([
            'chat_enabled' => ['nullable', 'boolean'],
            'chat_welcome' => ['required', 'string', 'max:500'],
            'chat_whatsapp_number' => ['nullable', 'string', 'max:20'],
            'chat_whatsapp_message' => ['nullable', 'string', 'max:500'],
            'chat_max_messages' => ['required', 'integer', 'min:1', 'max:200'],
            'chat_daily_token_budget' => ['required', 'integer', 'min:0', 'max:5000000'],
            'chat_operational_hours' => ['nullable', 'string', 'max:120'],
            'chat_fallback' => ['required', 'string', 'max:500'],
        ], [
            'chat_welcome.required' => 'Pesan sambutan wajib diisi.',
            'chat_max_messages.min' => 'Batas pesan minimal 1.',
            'chat_fallback.required' => 'Pesan cadangan wajib diisi.',
        ]);

        Setting::set(ChatSettings::ENABLED, $request->boolean('chat_enabled') ? '1' : '0');
        Setting::set(ChatSettings::WELCOME, $data['chat_welcome']);
        Setting::set(ChatSettings::WHATSAPP_NUMBER, (string) ($data['chat_whatsapp_number'] ?? ''));
        Setting::set(ChatSettings::WHATSAPP_MESSAGE, (string) ($data['chat_whatsapp_message'] ?? ''));
        Setting::set(ChatSettings::MAX_MESSAGES, (string) $data['chat_max_messages']);
        Setting::set(ChatSettings::DAILY_TOKEN_BUDGET, (string) $data['chat_daily_token_budget']);
        Setting::set(ChatSettings::OPERATIONAL_HOURS, (string) ($data['chat_operational_hours'] ?? ''));
        Setting::set(ChatSettings::FALLBACK, $data['chat_fallback']);

        $contextBuilder->forget();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'chat.settings_updated',
            'subject_type' => 'setting',
            'subject_id' => 0,
            'description' => 'Super Admin memperbarui pengaturan live chat.',
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.chat.settings')
            ->with('status', 'Pengaturan live chat disimpan.');
    }

    public function storeFaq(Request $request, ChatContextBuilder $contextBuilder): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string', 'max:300'],
        ], [
            'question.required' => 'Pertanyaan wajib diisi.',
            'answer.required' => 'Jawaban wajib diisi.',
        ]);

        ChatFaq::create([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'keywords' => $data['keywords'] ?? null,
            'is_active' => true,
        ]);

        $contextBuilder->forget();

        return redirect()
            ->route('admin.chat.settings')
            ->with('status', 'FAQ ditambahkan.');
    }

    public function destroyFaq(Request $request, ChatFaq $faq, ChatContextBuilder $contextBuilder): RedirectResponse
    {
        $faq->delete();
        $contextBuilder->forget();

        return redirect()
            ->route('admin.chat.settings')
            ->with('status', 'FAQ dihapus.');
    }
}
