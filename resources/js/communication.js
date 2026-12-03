/* Communication module: live chat widget (public), chat inbox + unread badge (admin),
   mail preset and SMS provider pickers. Uses plain polling, so it works on shared hosting. */

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || '';
const time = (iso) => new Date(iso).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });

/* ---------- Public chat widget ---------- */
const widget = document.querySelector('[data-chat-widget]');
if (widget) {
    const cfg = JSON.parse(widget.dataset.config);
    const KEY = 'delix_chat_token';
    const $ = (s) => widget.querySelector(s);
    const panel = $('[data-chat-panel]');
    const log = $('[data-chat-log]');
    const intro = $('[data-chat-intro]');
    const compose = $('[data-chat-compose]');
    const badge = $('[data-chat-badge]');
    const toggle = $('[data-chat-toggle]');
    let token = localStorage.getItem(KEY);
    let lastId = 0;
    let timer = null;
    let busy = false;

    const isOpen = () => !panel.hidden;
    const setError = (form, msg) => {
        const el = form.querySelector('[data-chat-error]');
        el.textContent = msg || '';
        el.classList.toggle('hidden', !msg);
    };
    const render = (m) => {
        if (log.querySelector(`[data-id="${m.id}"]`)) return;
        const row = document.createElement('div');
        row.dataset.id = m.id;
        if (m.from === 'system') {
            row.className = 'text-center';
            const p = document.createElement('p');
            p.className = 'inline-block max-w-[90%] rounded-lg bg-slate-200/70 px-3 py-1.5 text-xs text-slate-600';
            p.textContent = m.body;
            row.append(p);
        } else {
            const mine = m.from === 'customer';
            row.className = 'flex flex-col ' + (mine ? 'items-end' : 'items-start');
            const bubble = document.createElement('p');
            bubble.className = 'max-w-[85%] whitespace-pre-line break-words rounded-2xl px-3.5 py-2 ' + (mine ? 'rounded-br-sm text-white' : 'rounded-bl-sm bg-white text-slate-800 ring-1 ring-slate-200');
            if (mine) bubble.style.background = 'var(--chat)';
            bubble.textContent = m.body; // never innerHTML: message text is untrusted
            const meta = document.createElement('span');
            meta.className = 'mt-0.5 px-1 text-[11px] text-slate-400';
            meta.textContent = (mine ? 'You' : m.name || 'Support') + ' · ' + time(m.at);
            row.append(bubble, meta);
        }
        log.append(row);
        lastId = Math.max(lastId, m.id);
    };
    const apply = (data) => {
        data.messages.forEach(render);
        if (data.messages.length) log.scrollTop = log.scrollHeight;
        $('[data-chat-status]').textContent = data.online ? 'Online, we reply in minutes' : 'Offline, leave a message';
        $('[data-chat-dot]').className = 'h-2 w-2 rounded-full ' + (data.online ? 'bg-emerald-300' : 'bg-white/50');
        const unread = isOpen() ? 0 : data.unread;
        badge.hidden = !unread;
        badge.textContent = unread > 9 ? '9+' : unread;
        let note = log.querySelector('[data-resolved-note]');
        if (data.status === 'resolved' && !note) {
            note = document.createElement('p');
            note.dataset.resolvedNote = '';
            note.className = 'text-center text-xs text-slate-500';
            note.textContent = 'This conversation was marked resolved. Send a message if you need more help.';
            log.append(note);
        } else if (data.status !== 'resolved' && note) note.remove();
    };
    const request = async (url, opts = {}) => {
        const res = await fetch(url, {
            ...opts,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), ...(token ? { 'X-Chat-Token': token } : {}), ...(opts.body ? { 'Content-Type': 'application/json' } : {}) },
            credentials: 'same-origin',
        });
        const data = await res.json().catch(() => ({}));
        return { res, data };
    };
    const reset = () => {
        localStorage.removeItem(KEY);
        token = null;
        lastId = 0;
        log.querySelectorAll('[data-id], [data-resolved-note]').forEach((n) => n.remove());
        intro.hidden = false;
        compose.hidden = true;
    };
    const poll = async () => {
        if (!token || busy || document.hidden) return schedule();
        busy = true;
        try {
            const { res, data } = await request(`${widget.dataset.poll}?after=${lastId}${isOpen() ? '&open=1' : ''}`);
            if (res.status === 404) reset();
            else if (res.ok) apply(data);
        } catch { /* offline: try again next tick */ }
        busy = false;
        schedule();
    };
    const schedule = () => {
        clearTimeout(timer);
        if (token) timer = setTimeout(poll, isOpen() ? cfg.poll : cfg.poll * 3);
    };
    const errorFrom = (res, data) =>
        res.status === 429 ? 'You are sending messages too quickly. Please wait a moment.'
            : res.status === 419 ? 'Your session expired. Please refresh the page.'
                : Object.values(data.errors || {})[0]?.[0] || data.message || 'Message could not be sent. Please try again.';

    const showConversation = () => {
        intro.hidden = true;
        compose.hidden = false;
    };
    if (token) {
        showConversation();
        poll();
    }

    toggle.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(isOpen()));
        toggle.classList.toggle('max-sm:hidden', isOpen()); // full-screen panel on phones has its own close button
        if (isOpen()) {
            badge.hidden = true;
            log.scrollTop = log.scrollHeight;
            (token ? compose : intro).querySelector(token ? 'textarea' : 'input[name="name"]')?.focus();
            if (token) poll();
        }
    });
    $('[data-chat-close]').addEventListener('click', () => {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.classList.remove('max-sm:hidden');
        toggle.focus();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen()) $('[data-chat-close]').click(); });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });

    intro.addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = new FormData(intro);
        for (const field of ['name', 'email', 'phone']) {
            if (cfg.require[field] && !String(f.get(field)).trim()) return setError(intro, `Please enter your ${field}.`);
        }
        if (!String(f.get('message')).trim()) return setError(intro, 'Please type a message.');
        setError(intro, '');
        const btn = intro.querySelector('button');
        btn.disabled = true;
        const { res, data } = await request(widget.dataset.start, { method: 'POST', body: JSON.stringify({ ...Object.fromEntries(f), page: location.href }) }).catch(() => ({ res: { status: 0 }, data: {} }));
        btn.disabled = false;
        if (res.status !== 201) return setError(intro, errorFrom(res, data));
        token = data.token;
        localStorage.setItem(KEY, token);
        intro.reset();
        showConversation();
        apply(data);
        compose.querySelector('textarea').focus();
        schedule();
    });

    const textarea = compose.querySelector('textarea');
    textarea.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            compose.requestSubmit();
        }
    });
    compose.addEventListener('submit', async (e) => {
        e.preventDefault();
        const body = textarea.value.trim();
        if (!body) return;
        const btn = compose.querySelector('button');
        btn.disabled = true;
        const { res, data } = await request(widget.dataset.send, { method: 'POST', body: JSON.stringify({ message: body, after: lastId, website: compose.website.value }) }).catch(() => ({ res: { status: 0 }, data: {} }));
        btn.disabled = false;
        if (res.status === 404) {
            reset();
            return setError(intro, 'That conversation has ended. Start a new one below.');
        }
        if (!res.ok) return setError(compose, errorFrom(res, data));
        setError(compose, '');
        textarea.value = '';
        apply(data);
        schedule();
    });
}

/* ---------- Admin: open conversation (poll + AJAX reply) ---------- */
const thread = document.querySelector('[data-chat-thread]');
if (thread) {
    const box = thread.querySelector('[data-chat-messages]');
    const form = thread.querySelector('[data-chat-reply]');
    const textarea = form.querySelector('textarea');
    const label = thread.querySelector('[data-status-label]');
    let lastId = Number(box.dataset.lastId || 0);
    const append = (data) => {
        if (data.html) {
            const tpl = document.createElement('template');
            tpl.innerHTML = data.html; // server-rendered, escaped by Blade
            tpl.content.querySelectorAll('[data-message-id]').forEach((n) => {
                if (!box.querySelector(`[data-message-id="${n.dataset.messageId}"]`)) box.append(n);
            });
            box.scrollTop = box.scrollHeight;
        }
        if (data.last_id) lastId = Math.max(lastId, data.last_id);
        if (data.status_label && label) label.textContent = data.status_label;
    };
    box.scrollTop = box.scrollHeight;
    const tick = async () => {
        if (!document.hidden) {
            try {
                const res = await fetch(`${thread.dataset.pollUrl}?after=${lastId}`, { headers: { Accept: 'application/json' } });
                if (res.ok) append(await res.json());
            } catch { /* retry next tick */ }
        }
        setTimeout(tick, Number(thread.dataset.interval) || 5000);
    };
    setTimeout(tick, Number(thread.dataset.interval) || 5000);

    textarea.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!textarea.value.trim()) return;
        const btn = form.querySelector('button');
        btn.disabled = true;
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            if (res.ok) {
                append(await res.json());
                textarea.value = '';
            } else alert(res.status === 422 ? 'The reply is empty or too long.' : 'Reply could not be sent. Please try again.');
        } catch {
            alert('Reply could not be sent. Check your connection.');
        }
        btn.disabled = false;
        textarea.focus();
    });
}

/* ---------- Admin: unread chat badge in the sidebar ---------- */
const badgeEl = document.querySelector('[data-chat-unread]');
if (badgeEl) {
    const baseTitle = document.title;
    let previous = null;
    const check = async () => {
        if (!document.hidden) {
            try {
                const res = await fetch(badgeEl.dataset.chatUnread, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const { count } = await res.json();
                    badgeEl.textContent = count > 99 ? '99+' : count;
                    badgeEl.hidden = !count;
                    document.title = count ? `(${count}) ${baseTitle}` : baseTitle;
                    if (previous !== null && count > previous && 'Notification' in window && Notification.permission === 'granted') {
                        new Notification('New live chat message', { body: `${count} conversation(s) waiting for a reply.` });
                    }
                    previous = count;
                }
            } catch { /* ignore */ }
        }
        setTimeout(check, 15000);
    };
    check();
}
document.querySelector('[data-enable-desktop-alerts]')?.addEventListener('click', (e) => {
    Notification.requestPermission().then((p) => { e.target.textContent = p === 'granted' ? 'Desktop alerts on' : 'Alerts blocked by browser'; });
});

/* ---------- Admin: mail provider preset ---------- */
document.querySelector('[data-mail-preset]')?.addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    const help = document.querySelector('[data-preset-help]');
    if (!opt.value) return help.classList.add('hidden');
    const form = e.target.closest('form');
    if (opt.dataset.host) form.mail_host.value = opt.dataset.host;
    form.mail_port.value = opt.dataset.port;
    form.mail_encryption.value = opt.dataset.enc;
    form.mail_driver.value = 'smtp';
    help.textContent = opt.dataset.help;
    help.classList.remove('hidden');
});

/* ---------- Admin: SMS provider fields ---------- */
document.querySelector('[data-sms-provider]')?.addEventListener('change', (e) => {
    document.querySelectorAll('[data-sms-fields]').forEach((fs) => {
        const on = fs.dataset.smsFields === e.target.value;
        fs.hidden = !on;
        fs.classList.toggle('hidden', !on);
        fs.disabled = !on;
    });
});

/* ---------- Admin: notification template editor ---------- */
const tplForm = document.querySelector('[data-template-form]');
if (tplForm) {
    const visual = tplForm.querySelector('[data-editor-visual]');
    const source = tplForm.querySelector('[data-editor-source]');
    const toolbar = tplForm.querySelector('[data-editor-toolbar]');
    const sms = tplForm.querySelector('textarea[name="sms_body"]');
    const counter = tplForm.querySelector('[data-sms-counter]');
    const unknownBox = tplForm.querySelector('[data-unknown-vars]');
    let mode = 'visual';
    let lastField = visual;
    let savedRange = null;

    // The visual editor shows the HTML as typed; the server sanitises it on save and preview.
    visual.innerHTML = source.value;
    const syncToSource = () => { if (mode === 'visual') source.value = visual.innerHTML; };
    const setMode = (m) => {
        if (m === mode) return;
        if (m === 'html') {
            source.value = visual.innerHTML;
            visual.classList.add('hidden');
            toolbar.classList.add('hidden');
            source.classList.remove('hidden');
        } else {
            visual.innerHTML = source.value;
            source.classList.add('hidden');
            visual.classList.remove('hidden');
            toolbar.classList.remove('hidden');
        }
        mode = m;
        tplForm.querySelectorAll('[data-editor-mode]').forEach((b) => {
            const on = b.dataset.editorMode === m;
            b.classList.toggle('bg-white', on);
            b.classList.toggle('shadow-sm', on);
            b.classList.toggle('font-semibold', on);
            b.classList.toggle('text-slate-600', !on);
        });
    };
    tplForm.querySelectorAll('[data-editor-mode]').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.editorMode)));

    toolbar.addEventListener('mousedown', (e) => e.preventDefault()); // keep the selection in the editor
    toolbar.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-cmd]');
        if (!btn) return;
        const [cmd, arg] = btn.dataset.cmd.split(':');
        visual.focus();
        if (cmd === 'createLink') {
            const url = prompt('Link address (https://… or {{tracking_url}})', '{{tracking_url}}');
            if (!url) return;
            if (!/^(https?:\/\/|mailto:|tel:|\{\{\s*[a-z_]+\s*\}\})/i.test(url)) return alert('Use an address starting with https://, mailto: or tel:, or a variable such as {{tracking_url}}.');
            document.execCommand('createLink', false, url);
        } else document.execCommand(cmd, false, arg ? `<${arg}>` : null);
        syncToSource();
        queuePreview();
    });

    // Remember where the cursor was so variable buttons insert in the right place.
    tplForm.querySelectorAll('[data-var-target]').forEach((el) => el.addEventListener('focus', () => (lastField = el)));
    visual.addEventListener('focus', () => (lastField = visual));
    document.addEventListener('selectionchange', () => {
        const sel = document.getSelection();
        if (sel.rangeCount && visual.contains(sel.anchorNode)) savedRange = sel.getRangeAt(0).cloneRange();
    });
    document.querySelectorAll('[data-insert-var]').forEach((btn) => btn.addEventListener('click', () => {
        const text = btn.dataset.insertVar;
        if (lastField === visual) {
            visual.focus();
            const sel = document.getSelection();
            if (savedRange) { sel.removeAllRanges(); sel.addRange(savedRange); }
            document.execCommand('insertText', false, text);
            syncToSource();
        } else {
            const el = lastField;
            const start = el.selectionStart ?? el.value.length;
            el.value = el.value.slice(0, start) + text + el.value.slice(el.selectionEnd ?? start);
            el.focus();
            el.selectionStart = el.selectionEnd = start + text.length;
        }
        queuePreview();
    }));

    // SMS length: GSM-7 = 160 chars (153 per part), Unicode = 70 (67 per part). Variables change the final length.
    const gsm = /^[\n\r\x20-\x7E£¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉÄÖÑÜ§¿äöñüà€]*$/;
    const countSms = (text) => {
        const unicode = !gsm.test(text);
        const [one, many] = unicode ? [70, 67] : [160, 153];
        return { chars: text.length, segments: text.length <= one ? 1 : Math.ceil(text.length / many), unicode };
    };
    const showCount = (c, prefix) => {
        counter.textContent = `${prefix}${c.chars} characters · ${c.segments} SMS part${c.segments > 1 ? 's' : ''}${c.unicode ? ' · contains special characters (70 per part)' : ''}`;
    };
    sms.addEventListener('input', () => { showCount(countSms(sms.value), 'Template: '); queuePreview(); });

    let previewTimer = null;
    const queuePreview = () => { clearTimeout(previewTimer); previewTimer = setTimeout(preview, 500); };
    const preview = async () => {
        syncToSource();
        const body = new FormData();
        body.append('_token', tplForm.querySelector('input[name="_token"]').value);
        ['email_subject', 'email_body', 'sms_body'].forEach((n) => body.append(n, tplForm.elements[n].value));
        try {
            const res = await fetch(tplForm.dataset.previewUrl, { method: 'POST', body, headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            document.querySelector('[data-preview-subject]').textContent = data.subject;
            document.querySelector('[data-preview-email]').srcdoc = data.html;
            document.querySelector('[data-preview-sms]').textContent = data.sms;
            showCount(data.segments, 'With sample data: ');
            unknownBox.classList.toggle('hidden', !data.unknown.length);
            unknownBox.textContent = data.unknown.length ? 'Unknown variables (will not be replaced): ' + data.unknown.map((v) => `{{${v}}}`).join(', ') : '';
        } catch { /* preview is best-effort */ }
    };
    visual.addEventListener('input', () => { syncToSource(); queuePreview(); });
    source.addEventListener('input', queuePreview);
    tplForm.elements.email_subject.addEventListener('input', queuePreview);
    document.querySelector('[data-preview-refresh]')?.addEventListener('click', preview);
    tplForm.addEventListener('submit', syncToSource);
    preview();
}

/* ---------- Admin: WhatsApp template mapping on the notification template editor ---------- */
const waSection = document.querySelector('[data-wa-section]');
if (waSection) {
    const templates = JSON.parse(waSection.dataset.waTemplates);
    const variables = JSON.parse(waSection.dataset.waVariables);
    const samples = JSON.parse(waSection.dataset.waSamples);
    let selected = JSON.parse(waSection.dataset.waSelected) || [];
    const select = waSection.querySelector('[data-wa-template]');
    const params = waSection.querySelector('[data-wa-params]');
    const previewWrap = waSection.querySelector('[data-wa-preview-wrap]');
    const preview = waSection.querySelector('[data-wa-preview]');

    const renderPreview = (tpl) => {
        const values = [...params.querySelectorAll('select')].map((s) => samples[s.value] ?? '');
        const map = Object.fromEntries(tpl.placeholders.map((p, i) => [p, values[i] ?? '']));
        preview.textContent = tpl.body
            ? tpl.body.replace(/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/g, (m, k) => (k in map ? map[k] : m))
            : `${tpl.label}: ${values.join(' | ') || '(no parameters)'}`;
        previewWrap.classList.remove('hidden');
    };
    const render = () => {
        const tpl = templates.find((t) => String(t.id) === select.value);
        params.replaceChildren();
        previewWrap.classList.add('hidden');
        if (!tpl) return;
        tpl.placeholders.forEach((ph, i) => {
            const label = document.createElement('label');
            label.className = 'text-xs text-slate-600';
            label.textContent = `Parameter {{${ph}}}`;
            const s = document.createElement('select');
            s.name = 'whatsapp_parameters[]';
            s.className = 'input mt-1';
            Object.entries(variables).forEach(([key, desc]) => s.add(new Option(`{{${key}}}: ${desc}`, key)));
            const defaults = ['recipient_name', 'tracking_number', 'current_status', 'tracking_url', 'estimated_delivery', 'support_phone'];
            s.value = selected[i] && selected[i] in variables ? selected[i] : defaults[i] ?? 'tracking_number';
            s.addEventListener('change', () => renderPreview(tpl));
            label.append(s);
            params.append(label);
        });
        renderPreview(tpl);
    };
    select.addEventListener('change', () => { selected = []; render(); });
    render();
}
