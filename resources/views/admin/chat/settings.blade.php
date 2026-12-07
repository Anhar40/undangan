@extends('layouts.admin')

@section('title', 'Live Chat — ' . config('app.name'))
@section('admin_section', 'Live Chat')

@section('content')
<div class="admin-page-head">
    <div>
        <span class="admin-eyebrow">Layanan Pelanggan</span>
        <h1>Live Chat</h1>
        <p class="muted">Widget chat dan tombol WhatsApp di pojok kanan bawah situs. Jawaban bot dibatasi pada data situs ini.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-light" href="{{ route('admin.chat.providers.index') }}">Kelola Provider AI</a>
    </div>
</div>

@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@unless ($enabled)
    <div class="alert alert-warning" role="note">
        <div>
            <strong>Live chat sedang nonaktif.</strong>
            <div class="muted small">Aktifkan di bawah dan pastikan minimal satu provider AI berstatus aktif agar widget tampil.</div>
        </div>
    </div>
@endunless

<form method="POST" action="{{ route('admin.chat.settings.update') }}" class="admin-card admin-form">
    @csrf
    @method('PUT')

    <div class="admin-card-head">
        <div>
            <h2>Pengaturan Widget</h2>
            <p class="muted">Nomor WhatsApp juga dipakai tombol WhatsApp mengambang di situs.</p>
        </div>
    </div>

    <div class="field-grid">
        <div class="field">
            <label for="chat_enabled">Status live chat</label>
            <select id="chat_enabled" name="chat_enabled">
                <option value="1" @selected(old('chat_enabled', $enabled ? '1' : '0') === '1')>Aktif</option>
                <option value="0" @selected(old('chat_enabled', $enabled ? '1' : '0') === '0')>Nonaktif</option>
            </select>
        </div>
        <div class="field">
            <label for="chat_whatsapp_number">Nomor WhatsApp</label>
            <input id="chat_whatsapp_number" name="chat_whatsapp_number" type="text"
                   value="{{ old('chat_whatsapp_number', $whatsappNumber) }}" maxlength="20" placeholder="628xxxxxxxxxx">
            <span class="field-hint">Format 62..., tanpa spasi atau tanda hubung.</span>
        </div>
        <div class="field">
            <label for="chat_max_messages">Batas pesan per pengunjung / hari</label>
            <input id="chat_max_messages" name="chat_max_messages" type="number" min="1" max="200"
                   value="{{ old('chat_max_messages', $maxMessages) }}" required>
        </div>
        <div class="field">
            <label for="chat_daily_token_budget">Budget token per pengunjung / hari</label>
            <input id="chat_daily_token_budget" name="chat_daily_token_budget" type="number" min="0" max="5000000"
                   value="{{ old('chat_daily_token_budget', $dailyTokenBudget) }}" required>
            <span class="field-hint">0 = tanpa batas. Setelah habis, bot mengarahkan ke WhatsApp.</span>
        </div>
        <div class="field">
            <label for="chat_operational_hours">Jam layanan</label>
            <input id="chat_operational_hours" name="chat_operational_hours" type="text"
                   value="{{ old('chat_operational_hours', $operationalHours) }}" maxlength="120">
        </div>
        <div class="field full">
            <label for="chat_welcome">Pesan sambutan</label>
            <textarea id="chat_welcome" name="chat_welcome" rows="2" maxlength="500" required>{{ old('chat_welcome', $welcome) }}</textarea>
        </div>
        <div class="field full">
            <label for="chat_whatsapp_message">Pesan awal WhatsApp</label>
            <textarea id="chat_whatsapp_message" name="chat_whatsapp_message" rows="2" maxlength="500">{{ old('chat_whatsapp_message', $whatsappMessage) }}</textarea>
        </div>
        <div class="field full">
            <label for="chat_fallback">Pesan cadangan</label>
            <textarea id="chat_fallback" name="chat_fallback" rows="2" maxlength="500" required>{{ old('chat_fallback', $fallback) }}</textarea>
            <span class="field-hint">Dipakai saat bot tidak punya data, provider gagal, atau budget habis.</span>
        </div>
    </div>

    <div class="admin-form-actions">
        <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
    </div>
</form>

<div class="admin-card">
    <div class="admin-card-head">
        <div>
            <h2>FAQ Cepat</h2>
            <p class="muted">Pertanyaan yang cocok dijawab langsung tanpa memanggil AI, sehingga hemat token dan tidak bisa melenceng.</p>
        </div>
    </div>

    @if ($faqs->isEmpty())
        <div class="admin-empty">
            <h3>Belum ada FAQ</h3>
            <p>Tambahkan pertanyaan yang paling sering ditanyakan customer.</p>
        </div>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr><th>Pertanyaan</th><th>Kata kunci</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($faqs as $faq)
                        <tr>
                            <td>
                                <span class="admin-cell-title">{{ $faq->question }}</span>
                                <span class="admin-cell-sub">{{ \Illuminate\Support\Str::limit($faq->answer, 120) }}</span>
                            </td>
                            <td><span class="admin-cell-sub">{{ $faq->keywords ?: '—' }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('admin.chat.faqs.destroy', $faq) }}"
                                      data-confirm="Hapus FAQ ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="admin-link-btn danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.chat.faqs.store') }}" class="admin-form" style="padding-top:0">
        @csrf
        <div class="field-grid">
            <div class="field full">
                <label for="question">Pertanyaan</label>
                <input id="question" name="question" type="text" maxlength="300" required placeholder="Apakah tamu perlu login?">
            </div>
            <div class="field full">
                <label for="answer">Jawaban</label>
                <textarea id="answer" name="answer" rows="2" maxlength="2000" required></textarea>
            </div>
            <div class="field full">
                <label for="keywords">Kata kunci pemicu (opsional)</label>
                <input id="keywords" name="keywords" type="text" maxlength="300" placeholder="login, akun, tamu">
                <span class="field-hint">Semua kata kunci harus muncul di pesan agar jawaban ini dipakai.</span>
            </div>
        </div>
        <div class="admin-form-actions">
            <button class="btn btn-primary btn-small" type="submit">Tambah FAQ</button>
        </div>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-head">
        <div>
            <h2>Data yang Dibaca Bot</h2>
            <p class="muted">Pratinjau konteks yang dikirim ke provider. Di-cache 10 menit; perubahan template otomatis masuk.</p>
        </div>
    </div>
    <pre style="white-space:pre-wrap;font-size:.8rem;line-height:1.6;margin:0;padding:16px;background:#f8f6f3;border-radius:10px;overflow:auto;max-height:420px">{{ $preview['text'] }}</pre>
</div>
@endsection
