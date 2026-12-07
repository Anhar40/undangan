/**
 * Floating live chat widget.
 *
 * One request per message (no streaming): the panel shows a typing bubble while
 * the server talks to the AI provider. The session id lives in localStorage so
 * the conversation survives a reload, and the server enforces the budget.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'ud-chat-session';

    function uuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function readSession() {
        try {
            var existing = window.localStorage.getItem(STORAGE_KEY);
            if (existing) return existing;
            var created = uuid();
            window.localStorage.setItem(STORAGE_KEY, created);
            return created;
        } catch (error) {
            return uuid();
        }
    }

    function init() {
        var root = document.querySelector('[data-chat-root]');
        if (!root) return;

        var toggle = root.querySelector('[data-chat-toggle]');
        var panel = root.querySelector('#ud-chat-panel');
        if (!toggle || !panel) return;

        var form = root.querySelector('[data-chat-form]');
        var input = root.querySelector('[data-chat-input]');
        var log = root.querySelector('[data-chat-log]');
        var close = root.querySelector('[data-chat-close]');
        var expand = root.querySelector('[data-chat-expand]');
        var endpoint = root.getAttribute('data-chat-endpoint');
        var csrf = root.getAttribute('data-chat-csrf') || '';
        var session = readSession();
        var busy = false;

        function isFull() {
            return panel.classList.contains('ud-chat-panel--full');
        }

        function setFull(on) {
            panel.classList.toggle('ud-chat-panel--full', on);
            root.classList.toggle('ud-fab--full', on);
            document.body.classList.toggle('ud-chat-locked', on);

            if (expand) {
                expand.setAttribute('aria-pressed', on ? 'true' : 'false');
                expand.setAttribute('aria-label', on ? 'Perkecil chat' : 'Perbesar chat');
                expand.setAttribute('title', on ? 'Perkecil' : 'Perbesar');
            }

            if (log) log.scrollTop = log.scrollHeight;
            if (input) input.focus();
        }

        function open() {
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            if (input) input.focus();
        }

        function shut() {
            // Leaving the panel must also leave fullscreen, otherwise the page
            // stays scroll-locked with no visible chat.
            setFull(false);
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        function append(role, text) {
            var node = document.createElement('div');
            node.className = 'ud-chat-msg ud-chat-msg--' + role;
            node.textContent = text;
            log.appendChild(node);
            log.scrollTop = log.scrollHeight;
            return node;
        }

        toggle.addEventListener('click', function () {
            if (panel.hidden) open(); else shut();
        });

        if (close) close.addEventListener('click', shut);

        if (expand) {
            expand.addEventListener('click', function () {
                setFull(!isFull());
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' || panel.hidden) return;

            // Escape steps out of fullscreen first, then closes the panel.
            if (isFull()) {
                setFull(false);
                return;
            }

            shut();
        });

        if (!form || !input || !log) return;

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (busy) return;

            var message = input.value.trim();
            if (message === '') return;

            busy = true;
            append('user', message);
            input.value = '';

            var typing = append('bot', 'Mengetik…');
            typing.classList.add('ud-chat-msg--typing');

            var body = new URLSearchParams(new FormData(form));
            body.set('session', session);
            body.set('message', message);

            window.fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    session: session,
                    message: message,
                    website: body.get('website') || ''
                })
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                })
                .then(function (result) {
                    typing.remove();

                    if (result.ok && result.data && result.data.reply) {
                        if (result.data.session) {
                            session = result.data.session;
                            try { window.localStorage.setItem(STORAGE_KEY, session); } catch (e) {}
                        }
                        append('bot', result.data.reply);
                        return;
                    }

                    var firstError = '';
                    if (result.data && result.data.errors) {
                        var keys = Object.keys(result.data.errors);
                        if (keys.length) firstError = result.data.errors[keys[0]][0];
                    }
                    append('bot', firstError || 'Maaf, pesan tidak dapat dikirim. Coba lagi sebentar.');
                })
                .catch(function () {
                    typing.remove();
                    append('bot', 'Koneksi terputus. Silakan coba lagi.');
                })
                .finally(function () {
                    busy = false;
                });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
