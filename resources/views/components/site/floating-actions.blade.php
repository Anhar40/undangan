@php
    use App\Support\ChatSettings;

    $fabWhatsApp = ChatSettings::whatsappUrl();
    $fabChat = ChatSettings::chatAvailable();
@endphp

@if ($fabWhatsApp !== null || $fabChat)
    <div class="ud-fab"
         data-chat-root
         data-chat-endpoint="{{ route('chat.message', absolute: false) }}"
         data-chat-csrf="{{ csrf_token() }}"
         data-chat-welcome="{{ ChatSettings::welcome() }}">
        @if ($fabChat)
            <div class="ud-chat-panel" id="ud-chat-panel" hidden role="dialog" aria-modal="false"
                 aria-labelledby="ud-chat-title">
                <div class="ud-chat-head">
                    <span id="ud-chat-title">Tanya Asisten</span>
                    <div class="ud-chat-head-actions">
                        <button type="button" class="ud-chat-icon-btn" data-chat-expand
                                aria-label="Perbesar chat" title="Perbesar" aria-pressed="false">
                            <svg class="ud-chat-icon-expand" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M16 3h3a2 2 0 0 1 2 2v3"/>
                                <path d="M8 21H5a2 2 0 0 1-2-2v-3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/>
                            </svg>
                            <svg class="ud-chat-icon-collapse" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M8 3v3a2 2 0 0 1-2 2H3"/><path d="M21 8h-3a2 2 0 0 1-2-2V3"/>
                                <path d="M3 16h3a2 2 0 0 1 2 2v3"/><path d="M16 21v-3a2 2 0 0 1 2-2h3"/>
                            </svg>
                        </button>
                        <button type="button" class="ud-chat-close" data-chat-close aria-label="Tutup chat">&times;</button>
                    </div>
                </div>
                <div class="ud-chat-log" data-chat-log role="log" aria-live="polite">
                    <div class="ud-chat-msg ud-chat-msg--bot">{{ ChatSettings::welcome() }}</div>
                </div>
                <form class="ud-chat-form" data-chat-form>
                    <input type="text" name="message" data-chat-input maxlength="500" required
                           autocomplete="off" placeholder="Tulis pertanyaan…" aria-label="Pesan untuk asisten">
                    {{-- Honeypot: hidden from people, filled by naive bots. --}}
                    <input type="text" name="website" tabindex="-1" autocomplete="off"
                           class="ud-chat-honeypot" aria-hidden="true">
                    <button type="submit" class="ud-chat-send">Kirim</button>
                </form>
                @if ($fabWhatsApp !== null)
                    <a class="ud-chat-wa-link" href="{{ $fabWhatsApp }}" target="_blank" rel="noopener noreferrer">
                        Butuh admin? Chat WhatsApp
                    </a>
                @endif
            </div>
        @endif

        <div class="ud-fab-buttons">
            @if ($fabWhatsApp !== null)
                <a class="ud-fab-btn ud-fab-btn--wa" href="{{ $fabWhatsApp }}" target="_blank"
                   rel="noopener noreferrer" aria-label="Hubungi kami lewat WhatsApp">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.94 11.94 0 0 0 12.02 0C5.4 0 .02 5.38.02 12c0 2.12.55 4.19 1.6 6.02L0 24l6.15-1.6A11.95 11.95 0 0 0 12.02 24C18.64 24 24 18.62 24 12c0-3.2-1.25-6.21-3.48-8.52ZM12.02 21.8c-1.86 0-3.68-.5-5.27-1.44l-.38-.23-3.65.95.98-3.56-.25-.37A9.76 9.76 0 0 1 2.22 12c0-5.4 4.4-9.8 9.8-9.8 2.62 0 5.08 1.02 6.93 2.87A9.72 9.72 0 0 1 21.82 12c0 5.4-4.4 9.8-9.8 9.8Zm5.37-7.34c-.29-.15-1.73-.86-2-.96-.27-.1-.47-.15-.66.15-.2.29-.76.96-.93 1.15-.17.2-.34.22-.63.07-.29-.15-1.24-.46-2.36-1.46-.87-.78-1.46-1.74-1.63-2.03-.17-.29-.02-.45.13-.6.13-.13.29-.34.44-.51.15-.17.2-.29.29-.49.1-.2.05-.37-.02-.52-.07-.15-.66-1.6-.91-2.19-.24-.58-.48-.5-.66-.51h-.56c-.2 0-.52.07-.79.37-.27.29-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.27.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.73-.71 1.97-1.39.24-.68.24-1.27.17-1.39-.07-.12-.27-.2-.56-.34Z"/></svg>
                </a>
            @endif

            @if ($fabChat)
                <button type="button" class="ud-fab-btn ud-fab-btn--chat" data-chat-toggle
                        aria-controls="ud-chat-panel" aria-expanded="false" aria-label="Buka live chat">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.8-.9L3 21l1.9-5.2A8.4 8.4 0 0 1 12 3.1a8.4 8.4 0 0 1 9 8.4Z"/>
                    </svg>
                </button>
            @endif
        </div>
    </div>
@endif
