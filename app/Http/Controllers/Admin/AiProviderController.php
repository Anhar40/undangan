<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AiProviderRequest;
use App\Models\ActivityLog;
use App\Models\AiProvider;
use App\Services\Chat\ChatContextBuilder;
use App\Services\Chat\ChatProviderManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AiProviderController extends Controller
{
    public function index(): View
    {
        return view('admin.chat.providers.index', [
            'providers' => AiProvider::query()->inFallbackOrder()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.chat.providers.form', [
            'provider' => new AiProvider([
                'driver' => 'openai_compatible',
                'temperature' => 0.30,
                'max_tokens' => 400,
                'timeout' => 15,
                'priority' => 0,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(AiProviderRequest $request, ChatContextBuilder $contextBuilder): RedirectResponse
    {
        AiProvider::create($request->validated());
        $contextBuilder->forget();

        $this->log($request, 'chat.provider_created', 'Super Admin menambahkan provider AI '.$request->input('name').'.');

        return redirect()
            ->route('admin.chat.providers.index')
            ->with('status', 'Provider AI ditambahkan.');
    }

    public function edit(AiProvider $provider): View
    {
        return view('admin.chat.providers.form', compact('provider'));
    }

    public function update(AiProviderRequest $request, AiProvider $provider, ChatContextBuilder $contextBuilder): RedirectResponse
    {
        $data = $request->validated();

        // An empty key field means "keep the stored key".
        if (trim((string) ($data['api_key'] ?? '')) === '') {
            unset($data['api_key']);
        }

        $provider->update($data);
        $contextBuilder->forget();

        $this->log($request, 'chat.provider_updated', 'Super Admin memperbarui provider AI '.$provider->name.'.');

        return redirect()
            ->route('admin.chat.providers.edit', $provider)
            ->with('status', 'Provider AI diperbarui.');
    }

    public function destroy(Request $request, AiProvider $provider, ChatContextBuilder $contextBuilder): RedirectResponse
    {
        $name = $provider->name;
        $provider->delete();
        $contextBuilder->forget();

        $this->log($request, 'chat.provider_deleted', 'Super Admin menghapus provider AI '.$name.'.');

        return redirect()
            ->route('admin.chat.providers.index')
            ->with('status', 'Provider AI dihapus.');
    }

    public function toggle(Request $request, AiProvider $provider): RedirectResponse
    {
        $provider->update(['is_active' => ! $provider->is_active]);

        $this->log(
            $request,
            'chat.provider_toggled',
            'Super Admin '.($provider->is_active ? 'mengaktifkan' : 'menonaktifkan').' provider AI '.$provider->name.'.',
        );

        return redirect()
            ->route('admin.chat.providers.index')
            ->with('status', 'Status provider '.$provider->name.' diubah menjadi '.($provider->is_active ? 'aktif' : 'nonaktif').'.');
    }

    public function test(AiProvider $provider, ChatProviderManager $manager): RedirectResponse
    {
        try {
            $result = $manager->test($provider);

            $provider->update([
                'last_tested_at' => now(),
                'last_test_status' => 'ok',
                'last_test_message' => 'Model '.($result->model ?? $provider->model).' menjawab: '.mb_substr($result->content, 0, 80),
            ]);

            return redirect()
                ->route('admin.chat.providers.index')
                ->with('status', 'Koneksi berhasil: '.($result->model ?? $provider->model).'.');
        } catch (Throwable $exception) {
            $provider->update([
                'last_tested_at' => now(),
                'last_test_status' => 'failed',
                // The message is already scrubbed of the response body by the
                // provider adapter, so it is safe to show in the panel.
                'last_test_message' => mb_substr($exception->getMessage(), 0, 300),
            ]);

            return redirect()
                ->route('admin.chat.providers.index')
                ->with('error', 'Koneksi gagal: '.mb_substr($exception->getMessage(), 0, 300));
        }
    }

    private function log(Request $request, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => 'setting',
            'subject_id' => 0,
            'description' => $description,
            'ip_address' => $request->ip(),
        ]);
    }
}
