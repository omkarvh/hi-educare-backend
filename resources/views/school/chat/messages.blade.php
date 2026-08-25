@extends('adminlte::page')

@section('title', 'Messages')

@section('content_header')
    <h1 class="m-0" style="font-size:1.4rem;">Messages</h1>
@stop

@section('css')
<style>
/* Layout only — every colour comes from the global tpl theme (css/tpl-theme.css). */
.pw-chat { display:flex; gap:16px; height:calc(100vh - 230px); min-height:460px; }
.pw-chat__pane { background:#fff; border:1px solid var(--tpl-border,#dbdfe5); border-radius:12px; display:flex; flex-direction:column; overflow:hidden; }
.pw-chat__list { width:330px; flex:0 0 330px; }
.pw-chat__room { flex:1 1 auto; min-width:0; }
.pw-chat__head { padding:12px 14px; border-bottom:1px solid var(--tpl-divider,#f3f4f6); display:flex; align-items:center; justify-content:space-between; gap:8px; }
.pw-chat__head h6 { margin:0; font-weight:700; color:var(--tpl-text,#111827); font-size:.95rem; }
.pw-chat__scroll { flex:1 1 auto; overflow-y:auto; }

.pw-thread { display:flex; gap:10px; padding:11px 14px; cursor:pointer; border-bottom:1px solid var(--tpl-divider,#f3f4f6); }
.pw-thread:hover { background:var(--tpl-bg-soft,#f9fafb); }
.pw-thread.is-active { background:var(--tpl-primary-soft,#eef2ff); box-shadow:inset 3px 0 0 var(--tpl-primary,#4f46e5); }
.pw-thread__avatar { width:38px; height:38px; flex:0 0 38px; border-radius:50%; background:var(--tpl-primary-soft,#eef2ff); color:var(--tpl-primary,#4f46e5); display:flex; align-items:center; justify-content:center; font-weight:700; }
.pw-thread__body { min-width:0; flex:1; }
.pw-thread__name { font-weight:600; color:var(--tpl-text,#111827); font-size:.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.pw-thread__preview { color:var(--tpl-text-3,#6b7280); font-size:.78rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.pw-thread__meta { text-align:right; flex:0 0 auto; }
.pw-thread__time { color:var(--tpl-text-muted,#9ca3af); font-size:.7rem; }
.pw-badge { display:inline-block; min-width:19px; padding:1px 6px; border-radius:10px; background:var(--tpl-primary,#4f46e5); color:#fff; font-size:.7rem; text-align:center; }

.pw-msgs { padding:16px; background:var(--tpl-bg-soft,#f9fafb); }
.pw-msg { display:flex; margin-bottom:8px; }
.pw-msg.is-mine { justify-content:flex-end; }
.pw-msg__bubble { max-width:70%; padding:8px 12px; border-radius:14px; background:#fff; border:1px solid var(--tpl-border,#dbdfe5); font-size:.88rem; color:var(--tpl-text,#111827); word-wrap:break-word; }
.pw-msg.is-mine .pw-msg__bubble { background:var(--tpl-primary,#4f46e5); border-color:var(--tpl-primary,#4f46e5); color:#fff; }
.pw-msg__time { display:block; margin-top:3px; font-size:.68rem; opacity:.7; text-align:right; }
.pw-msg__removed { font-style:italic; opacity:.7; }
.pw-msg__bubble img { max-width:220px; border-radius:8px; display:block; }
.pw-msg.is-mine .pw-msg__bubble a { color:#fff; text-decoration:underline; }

.pw-compose { border-top:1px solid var(--tpl-divider,#f3f4f6); padding:10px 12px; display:flex; align-items:flex-end; gap:8px; }
.pw-compose textarea { flex:1; resize:none; border:1px solid var(--tpl-border,#dbdfe5); border-radius:10px; padding:8px 12px; font-size:.88rem; max-height:110px; }
.pw-compose textarea:focus { outline:none; border-color:var(--tpl-primary,#4f46e5); box-shadow:0 0 0 3px var(--tpl-primary-focus,rgba(79,70,229,.12)); }
.pw-empty { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:var(--tpl-text-muted,#9ca3af); gap:8px; }
.pw-sec-students .list-group-item { cursor:pointer; }

@media (max-width: 767.98px) {
    .pw-chat { flex-direction:column; height:auto; }
    .pw-chat__list { width:100%; flex:none; max-height:38vh; }
    .pw-chat__room { min-height:60vh; }
}
</style>
@stop

@section('content')
@if (!$config['enabled'] || $config['role'] !== 'teacher')
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="fas fa-comment-slash fa-2x text-muted mb-3"></i>
            @if (!$config['enabled'])
                <h5>Chat is not enabled for your school</h5>
                <p class="text-muted mb-0">An administrator can turn it on under Chat Moderation.</p>
            @else
                <h5>Messaging is for teaching staff</h5>
                <p class="text-muted mb-0">
                    Your account has no teaching profile, so it has no conversations.
                    @can('chat.moderate')
                        Use <a href="{{ route('school.chat.index') }}">Chat Moderation</a> to review conversations.
                    @endcan
                </p>
            @endif
        </div>
    </div>
@else
<div class="pw-chat" id="pwChat"
     data-threads-url="{{ route('school.messages.threads') }}"
     data-contacts-url="{{ route('school.messages.contacts') }}"
     data-open-url="{{ route('school.messages.threads.open') }}"
     data-unsend-window="{{ $config['unsend_window_minutes'] }}"
     data-me="{{ auth()->id() }}">

    {{-- Left: conversations --}}
    <div class="pw-chat__pane pw-chat__list">
        <div class="pw-chat__head">
            <h6>Conversations</h6>
            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#pwNewChat">
                <i class="fas fa-plus mr-1"></i> New
            </button>
        </div>
        <div class="pw-chat__scroll" id="pwThreads">
            @forelse ($threads as $thread)
                <div class="pw-thread" data-id="{{ $thread['id'] }}" data-title="{{ $thread['title'] }}" data-frozen="{{ $thread['is_frozen'] ? 1 : 0 }}">
                    <div class="pw-thread__avatar">{{ mb_strtoupper(mb_substr($thread['title'], 0, 1)) }}</div>
                    <div class="pw-thread__body">
                        <div class="pw-thread__name">{{ $thread['title'] }}</div>
                        <div class="pw-thread__preview">{{ $thread['last_message']['is_deleted'] ?? false ? 'Message removed' : ($thread['last_message']['body'] ?? 'Say hello') }}</div>
                    </div>
                    <div class="pw-thread__meta">
                        @if ($thread['unread_count'] > 0)
                            <span class="pw-badge">{{ $thread['unread_count'] }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="pw-empty" style="padding:40px 16px;">
                    <i class="fas fa-comments fa-2x"></i>
                    <div class="text-center" style="font-size:.85rem;">No conversations yet.<br>Start one with <b>New</b>.</div>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right: the open conversation --}}
    <div class="pw-chat__pane pw-chat__room">
        <div class="pw-chat__head">
            <h6 id="pwRoomTitle">Select a conversation</h6>
            <span id="pwFrozenTag" class="badge badge-warning d-none"><i class="fas fa-lock mr-1"></i>Locked by school</span>
        </div>
        <div class="pw-chat__scroll pw-msgs" id="pwMessages">
            <div class="pw-empty" style="height:100%;">
                <i class="fas fa-comment-dots fa-2x"></i>
                <div style="font-size:.85rem;">Pick a conversation on the left, or start a new one.</div>
            </div>
        </div>
        <form class="pw-compose d-none" id="pwCompose" enctype="multipart/form-data">
            <label class="btn btn-light mb-0" title="Attach image or PDF" style="border:1px solid var(--tpl-border,#dbdfe5);">
                <i class="fas fa-paperclip"></i>
                <input type="file" id="pwFile" accept=".jpg,.jpeg,.png,.webp,.pdf" hidden>
            </label>
            <textarea id="pwInput" rows="1" placeholder="Type a message…"></textarea>
            <button type="submit" class="btn btn-primary" id="pwSend"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>
</div>

{{-- New conversation --}}
<div class="modal fade" id="pwNewChat" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title" style="font-size:1rem;">New Conversation</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="pwContacts" style="max-height:60vh;overflow-y:auto;">
                <div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Loading your classes…</div>
            </div>
        </div>
    </div>
</div>
@endif
@stop

@section('js')
@if ($config['enabled'] && $config['role'] === 'teacher')
<script>
(function () {
    const root = document.getElementById('pwChat');
    const CSRF = '{{ csrf_token() }}';
    const ME = parseInt(root.dataset.me, 10);
    const UNSEND_WINDOW = parseInt(root.dataset.unsendWindow, 10);

    const elThreads = document.getElementById('pwThreads');
    const elMessages = document.getElementById('pwMessages');
    const elCompose = document.getElementById('pwCompose');
    const elInput = document.getElementById('pwInput');
    const elFile = document.getElementById('pwFile');
    const elTitle = document.getElementById('pwRoomTitle');
    const elFrozen = document.getElementById('pwFrozenTag');

    let threadId = null, lastId = 0, poller = null, sending = false;

    const esc = (s) => (s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const time = (iso) => iso ? new Date(iso).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}) : '';

    async function api(url, options = {}) {
        const res = await fetch(url, {
            headers: {'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
            ...options,
        });
        if (!res.ok) {
            const payload = await res.json().catch(() => ({}));
            throw new Error(payload.message || 'Something went wrong.');
        }
        return res.json();
    }

    function renderMessage(m) {
        const mine = m.sender_id === ME;
        const wrap = document.createElement('div');
        wrap.className = 'pw-msg' + (mine ? ' is-mine' : '');
        wrap.dataset.id = m.id;

        let inner = '';
        if (m.is_deleted) {
            inner = '<span class="pw-msg__removed">Message removed</span>';
        } else {
            if (m.attachment_url) {
                inner += m.attachment_type === 'image'
                    ? `<a href="${esc(m.attachment_url)}" target="_blank" rel="noopener"><img src="${esc(m.attachment_url)}" alt=""></a>`
                    : `<a href="${esc(m.attachment_url)}" target="_blank" rel="noopener"><i class="fas fa-file-pdf mr-1"></i>${esc(m.attachment_name || 'Attachment')}</a>`;
            }
            if (m.body) inner += (inner ? '<div class="mt-1"></div>' : '') + esc(m.body).replace(/\n/g, '<br>');
        }

        const fresh = mine && !m.is_deleted && m.created_at &&
            (Date.now() - new Date(m.created_at).getTime()) / 60000 <= UNSEND_WINDOW;
        const unsend = fresh ? ' <a href="#" class="pw-unsend" style="font-size:.68rem;opacity:.75;">Unsend</a>' : '';

        wrap.innerHTML = `<div class="pw-msg__bubble">${inner}<span class="pw-msg__time">${time(m.created_at)}${unsend}</span></div>`;
        return wrap;
    }

    function appendMessages(list, {clear = false} = {}) {
        if (clear) elMessages.innerHTML = '';
        list.forEach(m => {
            elMessages.appendChild(renderMessage(m));
            if (m.id > lastId) lastId = m.id;
        });
        elMessages.scrollTop = elMessages.scrollHeight;
    }

    async function markRead() {
        if (!threadId || !lastId) return;
        await api(`/school/messages/threads/${threadId}/read`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'},
            body: JSON.stringify({up_to_message_id: lastId}),
        }).catch(() => {});
        const row = elThreads.querySelector(`.pw-thread[data-id="${threadId}"] .pw-badge`);
        if (row) row.remove();
    }

    async function openThread(id, title, frozen) {
        threadId = id; lastId = 0;
        elTitle.textContent = title;
        elFrozen.classList.toggle('d-none', !frozen);
        elCompose.classList.toggle('d-none', !!frozen);
        elMessages.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i></div>';

        elThreads.querySelectorAll('.pw-thread').forEach(t => t.classList.toggle('is-active', t.dataset.id == id));

        const res = await api(`/school/messages/threads/${id}/messages`);
        appendMessages(res.data, {clear: true});
        if (!res.data.length) {
            elMessages.innerHTML = '<div class="pw-empty" style="height:100%;"><div style="font-size:.85rem;">No messages yet. Say hello 👋</div></div>';
        }
        markRead();

        clearInterval(poller);
        // Same real-time model as the apps: a light incremental poll while the
        // conversation is on screen. MySQL stays the single source of truth.
        poller = setInterval(fetchNew, 5000);
    }

    async function fetchNew() {
        if (!threadId || document.hidden) return;
        try {
            const res = await api(`/school/messages/threads/${threadId}/messages?after_id=${lastId}`);
            if (res.data.length) {
                if (elMessages.querySelector('.pw-empty')) elMessages.innerHTML = '';
                appendMessages(res.data);
                markRead();
            }
        } catch (e) { /* next tick retries */ }
    }

    elThreads.addEventListener('click', (e) => {
        const row = e.target.closest('.pw-thread');
        if (row) openThread(row.dataset.id, row.dataset.title, row.dataset.frozen === '1');
    });

    elMessages.addEventListener('click', async (e) => {
        const link = e.target.closest('.pw-unsend');
        if (!link) return;
        e.preventDefault();
        const el = link.closest('.pw-msg');
        if (!confirm('Unsend this message?')) return;
        try {
            await api(`/school/messages/${el.dataset.id}/unsend`, {method: 'POST'});
            el.querySelector('.pw-msg__bubble').innerHTML = '<span class="pw-msg__removed">Message removed</span>';
        } catch (err) { alert(err.message); }
    });

    elCompose.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (sending || !threadId) return;
        const body = elInput.value.trim();
        const file = elFile.files[0];
        if (!body && !file) return;

        sending = true;
        const form = new FormData();
        if (body) form.append('body', body);
        if (file) form.append('attachment', file);

        try {
            const res = await api(`/school/messages/threads/${threadId}/messages`, {method: 'POST', body: form});
            if (elMessages.querySelector('.pw-empty')) elMessages.innerHTML = '';
            appendMessages([res.data]);
            elInput.value = ''; elFile.value = '';
            elInput.style.height = 'auto';
        } catch (err) {
            alert(err.message);
        } finally {
            sending = false;
        }
    });

    elInput.addEventListener('input', () => {
        elInput.style.height = 'auto';
        elInput.style.height = Math.min(elInput.scrollHeight, 110) + 'px';
    });
    elInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); elCompose.requestSubmit(); }
    });
    elFile.addEventListener('change', () => { if (elFile.files[0]) elCompose.requestSubmit(); });

    // --- New conversation picker -------------------------------------------
    $('#pwNewChat').on('show.bs.modal', async function () {
        const box = document.getElementById('pwContacts');
        try {
            const res = await api(root.dataset.contactsUrl);
            const sections = res.data.sections || [];
            if (!sections.length) {
                box.innerHTML = '<p class="text-center text-muted py-4 mb-0">No sections are assigned to you yet.</p>';
                return;
            }
            box.innerHTML = sections.map((s, i) => `
                <div class="mb-2">
                    <button class="btn btn-block text-left" style="background:var(--tpl-primary-soft,#eef2ff);color:var(--tpl-primary,#4f46e5);font-weight:600;"
                            data-toggle="collapse" data-target="#pwSec${i}">
                        ${esc(s.label)} <span class="text-muted" style="font-weight:400;">— ${s.students.length} students</span>
                    </button>
                    <div class="collapse ${sections.length === 1 ? 'show' : ''}" id="pwSec${i}">
                        <div class="list-group list-group-flush pw-sec-students">
                            ${s.students.map(st => `
                                <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                                    <span>${esc(st.name)}</span>
                                    <span>
                                        ${st.can_student_chat ? `<button class="btn btn-xs btn-outline-primary pw-open" data-type="teacher_student" data-student="${st.student_id}" data-label="${esc(st.name)}">Student</button>` : ''}
                                        ${st.can_parent_chat ? `<button class="btn btn-xs btn-outline-warning pw-open" data-type="teacher_parent" data-student="${st.student_id}" data-label="Parent of ${esc(st.name)}">Parent</button>` : ''}
                                        ${!st.can_student_chat && !st.can_parent_chat ? '<small class="text-muted">No app account</small>' : ''}
                                    </span>
                                </div>`).join('')}
                        </div>
                    </div>
                </div>`).join('');
        } catch (err) {
            box.innerHTML = `<p class="text-center text-danger py-4 mb-0">${esc(err.message)}</p>`;
        }
    });

    document.getElementById('pwContacts').addEventListener('click', async (e) => {
        const btn = e.target.closest('.pw-open');
        if (!btn) return;
        try {
            const res = await api(root.dataset.openUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'},
                body: JSON.stringify({type: btn.dataset.type, student_id: parseInt(btn.dataset.student, 10)}),
            });
            $('#pwNewChat').modal('hide');
            await refreshThreads();
            openThread(res.data.id, btn.dataset.label, false);
        } catch (err) { alert(err.message); }
    });

    async function refreshThreads() {
        const res = await api(root.dataset.threadsUrl);
        if (!res.data.length) return;
        elThreads.innerHTML = res.data.map(t => `
            <div class="pw-thread ${t.id == threadId ? 'is-active' : ''}" data-id="${t.id}" data-title="${esc(t.title)}" data-frozen="${t.is_frozen ? 1 : 0}">
                <div class="pw-thread__avatar">${esc((t.title || '?').charAt(0).toUpperCase())}</div>
                <div class="pw-thread__body">
                    <div class="pw-thread__name">${esc(t.title)}</div>
                    <div class="pw-thread__preview">${esc(t.last_message && t.last_message.is_deleted ? 'Message removed' : ((t.last_message && t.last_message.body) || 'Say hello'))}</div>
                </div>
                <div class="pw-thread__meta">${t.unread_count > 0 ? `<span class="pw-badge">${t.unread_count}</span>` : ''}</div>
            </div>`).join('');
    }

    // Keep the inbox fresh (unread counts) without hammering the server.
    setInterval(() => { if (!document.hidden) refreshThreads(); }, 20000);
})();
</script>
@endif
@stop
