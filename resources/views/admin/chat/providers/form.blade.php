@extends('layouts.admin')

@section('title', ($provider->exists ? 'Edit' : 'Tambah') . ' Provider AI — ' . config('app.name'))
@section('admin_section', $provider->exists ? 'Edit Provider AI' : 'Tambah Provider AI')

@section('content')
@php($editing = $provider->exists)

<div class="admin-page-head">
    <div>
        <span class="admin-eyebrow">{{ $editing ? 'Live Chat — Edit' : 'Live Chat — Baru' }}</span>
        <h1>{{ $editing ? 'Edit Provider AI' : 'Tambah Provider AI' }}</h1>
        <p class="muted">API key disimpan terenkripsi dan tidak pernah dikirim ke browser pengunjung.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-light" href="{{ route('admin.chat.providers.index') }}">Kembali</a>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST"
      action="{{ $editing ? route('admin.chat.providers.update', $provider) : route('admin.chat.providers.store') }}"
      class="admin-card admin-form">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="admin-card-head">
        <div>
            <h2>Konfigurasi Provider</h2>
            <p class="muted">Format [OI]-compatible dipakai OpenRouter, Groq, DeepSeek, Together, dan gateway sejenis. Cukup sesuaikan base URL dan model.</p>
        </div>
    </div>

    <div class="field-grid">
        <div class="field">
            <label for="name">Nama provider</label>
            <input id="name" name="name" type="text" value="{{ old('name', $provider->name) }}" required maxlength="120" placeholder="OpenRouter – DeepSeek">
        </div>
        <div class="field">
            <label for="driver">Jenis provider</label>
            <select id="driver" name="driver" required>
                @foreach (\App\Models\AiProvider::DRIVERS as $value => $label)
                    <option value="{{ $value }}" @selected(old('driver', $provider->driver) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="base_url">Base URL</label>
            <input id="base_url" name="base_url" type="url" value="{{ old('base_url', $provider->base_url) }}" maxlength="255"
                   placeholder="https://openrouter.ai/api/v1">
            <span class="field-hint">Kosongkan untuk https://api.openai.com/v1.</span>
        </div>
        <div class="field">
            <label for="model">Model</label>
            <input id="model" name="model" type="text" value="{{ old('model', $provider->model) }}" required maxlength="120"
                   placeholder="deepseek/deepseek-chat">
        </div>
        <div class="field full">
            <label for="api_key">API key</label>
            <input id="api_key" name="api_key" type="password" autocomplete="new-password"
                   value="" maxlength="500"
                   placeholder="{{ $editing ? 'Kosongkan untuk mempertahankan key saat ini' : 'sk-...' }}"
                   @required(! $editing)>
            @if ($editing)
                <span class="field-hint">Key tersimpan: <code>{{ $provider->maskedKey() }}</code></span>
            @endif
        </div>
        <div class="field">
            <label for="temperature">Temperature</label>
            <input id="temperature" name="temperature" type="number" step="0.05" min="0" max="2"
                   value="{{ old('temperature', $provider->temperature) }}" required>
            <span class="field-hint">0 = konsisten dan faktual. Disarankan 0,2–0,4.</span>
        </div>
        <div class="field">
            <label for="max_tokens">Max token jawaban</label>
            <input id="max_tokens" name="max_tokens" type="number" min="64" max="4096"
                   value="{{ old('max_tokens', $provider->max_tokens) }}" required>
        </div>
        <div class="field">
            <label for="timeout">Timeout (detik)</label>
            <input id="timeout" name="timeout" type="number" min="5" max="60"
                   value="{{ old('timeout', $provider->timeout) }}" required>
        </div>
        <div class="field">
            <label for="priority">Prioritas</label>
            <input id="priority" name="priority" type="number" min="0" max="999"
                   value="{{ old('priority', $provider->priority) }}" required>
            <span class="field-hint">Angka kecil dicoba lebih dulu.</span>
        </div>
        <div class="field">
            <label for="is_active">Status</label>
            <select id="is_active" name="is_active">
                <option value="1" @selected(old('is_active', $provider->is_active ? '1' : '0') === '1')>Aktif</option>
                <option value="0" @selected(old('is_active', $provider->is_active ? '1' : '0') === '0')>Nonaktif</option>
            </select>
        </div>
    </div>

    <div class="admin-form-actions">
        <button class="btn btn-primary" type="submit">{{ $editing ? 'Simpan Perubahan' : 'Simpan Provider' }}</button>
        <a class="btn btn-light" href="{{ route('admin.chat.providers.index') }}">Batal</a>
    </div>
</form>
@endsection
