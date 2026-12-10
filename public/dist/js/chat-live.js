/*
 * Obrolan langsung tanpa websocket: polling ringan (4 dtk saat tab aktif, 20 dtk saat di latar)
 * dan kirim pesan lewat fetch. Markup: [data-chat] dengan data-poll-url & data-last-id,
 * berisi [data-chat-stream] dan form[data-chat-form]. Teks pesan sudah di-escape server.
 */
(function () {
    'use strict';

    function init(root) {
        var stream = root.querySelector('[data-chat-stream]');
        var form = root.querySelector('form[data-chat-form]');
        var input = form ? form.querySelector('textarea') : null;
        var pollUrl = root.getAttribute('data-poll-url');
        var lastId = parseInt(root.getAttribute('data-last-id'), 10) || 0;
        var timer = null;
        var busy = false;
        var seen = {};

        Array.prototype.forEach.call(stream.querySelectorAll('[data-id]'), function (el) {
            seen[el.getAttribute('data-id')] = true;
        });

        function nearBottom() {
            return stream.scrollHeight - stream.scrollTop - stream.clientHeight < 120;
        }

        function scrollDown() {
            stream.scrollTop = stream.scrollHeight;
        }

        function render(m) {
            if (seen[m.id]) return;
            seen[m.id] = true;
            lastId = Math.max(lastId, m.id);

            var empty = stream.querySelector('[data-chat-empty]');
            if (empty) empty.remove();

            var row = document.createElement('div');
            row.className = 'bubble' + (m.mine ? ' me' : '');
            row.setAttribute('data-id', m.id);

            var avatar;
            if (m.avatar) {
                avatar = document.createElement('img');
                avatar.src = m.avatar;
                avatar.alt = '';
            } else {
                avatar = document.createElement('span');
                avatar.textContent = m.initial;
            }
            avatar.className = 'avatar';

            var body = document.createElement('div');
            body.className = 'b-body';
            var name = document.createElement('div');
            name.className = 'b-name';
            name.textContent = m.label;
            var text = document.createElement('div');
            text.innerHTML = m.html; // sudah di-escape di server (e() + nl2br)
            var time = document.createElement('div');
            time.className = 'b-time';
            time.textContent = m.time || '';
            body.appendChild(name);
            body.appendChild(text);
            body.appendChild(time);

            row.appendChild(avatar);
            row.appendChild(body);
            stream.appendChild(row);
        }

        function renderAll(list, forceScroll) {
            var stick = forceScroll || nearBottom();
            (list || []).forEach(render);
            if (stick) scrollDown();
        }

        function schedule(delay) {
            clearTimeout(timer);
            timer = setTimeout(poll, delay);
        }

        function poll() {
            if (busy) return schedule(1000);
            busy = true;
            fetch(pollUrl + (pollUrl.indexOf('?') === -1 ? '?' : '&') + 'after=' + lastId, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.ok ? r.json() : { messages: [] }; })
                .then(function (data) { renderAll(data.messages, false); })
                .catch(function () {})
                .then(function () {
                    busy = false;
                    schedule(document.hidden ? 20000 : 4000);
                });
        }

        if (form && input) {
            var button = form.querySelector('[type=submit]');
            var grow = function () {
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 160) + 'px';
            };
            input.addEventListener('input', grow);
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (input.value.trim()) form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
                }
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!input.value.trim() || (button && button.disabled)) return;
                if (button) button.disabled = true;

                fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body: new FormData(form)
                })
                    .then(function (r) {
                        if (!r.ok) throw new Error('HTTP ' + r.status);
                        return r.json();
                    })
                    .then(function (data) {
                        input.value = '';
                        grow();
                        renderAll(data.messages, true);
                    })
                    .catch(function () {
                        form.submit(); // cadangan: kirim biasa
                    })
                    .then(function () {
                        if (button) button.disabled = false;
                        input.focus();
                    });
            });
        }

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) schedule(200);
        });

        scrollDown();
        schedule(4000);
    }

    document.querySelectorAll('[data-chat]').forEach(init);
})();
