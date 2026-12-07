@extends('layouts.admin')

@section('title', 'Provider AI — ' . config('app.name'))
@section('admin_section', 'Provider AI')

@section('content')
<div class="admin-page-head">
    <div>
        <span class="admin-eyebrow">Live Chat</span>
        <h1>Provider AI</h1>
        <p class="muted">Provider dicoba berurutan sesuai prioritas. Jika satu gagal, provider berikutnya menjawab.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-light" href="{{ route('admin.chat.settings') }}">Kembali</a>
        <a class="btn btn-primary" href="{{ route('admin.chat.providers.create') }}">Tambah Provider</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
@endif

<div class="admin-card">
    <div class="admin-card-head">
        <div>
            <h2>Daftar Provider</h2>
            <p class="admin-result-count">{{ $providers->count() }} provider terdaftar.</p>
        </div>
    </div>

    @if ($providers->isEmpty())
        <div class="admin-empty">
            <div class="admin-empty-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a5 5 0 0 1 5 5v2a5 5 0 0 1-10 0V7a5 5 0 0 1 5-5Z"/><path d="M7 12v1a5 5 0 0 0 10 0v-1"/><path d="M12 18v4"/></svg>
            </div>
            <h3>Belum ada provider AI</h3>
            <p>Tambahkan minimal satu provider agar live chat bisa menjawab.</p>
            <a class="btn btn-light btn-small" href="{{ route('admin.chat.providers.create') }}">Tambah Provider</a>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--stack">
                <thead>
                    <tr>
                        <th>Provider</th>
                        <th>Model</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Uji terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($providers as $provider)
                        <tr>
                            <td data-label="Provider">
                                <span class="admin-cell-title">{{ $provider->name }}</span>
                                <span class="admin-cell-sub">{{ \App\Models\AiProvider::DRIVERS[$provider->driver] ?? $provider->driver }}</span>
                                <span class="admin-cell-sub">{{ $provider->base_url ?: 'https://api.openai.com/v1' }}</span>
                            </td>
                            <td data-label="Model"><span class="admin-cell-sub">{{ $provider->model }}</span></td>
                            <td data-label="Prioritas"><span class="admin-cell-sub">{{ $provider->priority }}</span></td>
                            <td data-label="Status">
                                <x-admin.badge :tone="$provider->is_active ? 'success' : 'neutral'">
                                    {{ $provider->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-admin.badge>
                            </td>
                            <td data-label="Uji terakhir">
                                @if ($provider->last_tested_at)
                                    <x-admin.badge :tone="$provider->last_test_status === 'ok' ? 'success' : 'danger'">
                                        {{ $provider->last_test_status === 'ok' ? 'Berhasil' : 'Gagal' }}
                                    </x-admin.badge>
                                    <span class="admin-cell-sub">{{ $provider->last_tested_at->translatedFormat('d M Y H:i') }}</span>
                                @else
                                    <span class="admin-cell-sub">Belum diuji</span>
                                @endif
                            </td>
                            <td data-label="Aksi">
                                <div class="admin-row-actions">
                                    <a class="admin-link" href="{{ route('admin.chat.providers.edit', $provider) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.chat.providers.test', $provider) }}">
                                        @csrf
                                        <button class="admin-link-btn" type="submit">Tes</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.chat.providers.toggle', $provider) }}">
                                        @csrf
                                        <button class="admin-link-btn" type="submit">
                                            {{ $provider->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.chat.providers.destroy', $provider) }}"
                                          data-confirm="Hapus provider {{ $provider->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-link-btn danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
