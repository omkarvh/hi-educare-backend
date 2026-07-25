{{--
    Shared support-ticket conversation thread.
    Params:
      $ticket        — SupportTicket with messages.user loaded
      $viewer        — 'school' | 'superadmin' (whose messages align right)
      $downloadRoute — route name for attachment download
--}}
<style>
    .sup-thread{display:flex;flex-direction:column;gap:14px;padding:6px 2px;}
    .sup-msg{display:flex;gap:10px;max-width:82%;}
    .sup-msg.mine{align-self:flex-end;flex-direction:row-reverse;}
    .sup-ava{width:38px;height:38px;border-radius:50%;flex:0 0 38px;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:14px;}
    .sup-ava.school{background:#2f7fe0;}
    .sup-ava.superadmin{background:#7c4dff;}
    .sup-bubble{background:#fff;border:1px solid #eceef3;border-radius:14px;padding:10px 14px;box-shadow:0 1px 2px rgba(16,24,40,.04);}
    .sup-msg.mine .sup-bubble{background:#f4f8ff;border-color:#dbe9ff;}
    .sup-meta{font-size:12px;color:#8a94a6;margin-bottom:3px;}
    .sup-meta strong{color:#3a4252;}
    .sup-body{white-space:pre-wrap;word-break:break-word;line-height:1.55;color:#2b303b;}
    .sup-attach{display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:13px;padding:5px 10px;border:1px solid #e2e6ee;border-radius:8px;background:#fafbfd;text-decoration:none;}
    @media (prefers-color-scheme: dark){
        .sup-bubble{background:#1f232b;border-color:#2c313b;color:#e6e8ec;}
        .sup-msg.mine .sup-bubble{background:#232a38;border-color:#33405a;}
        .sup-body{color:#dce0e6;}
        .sup-attach{background:#262b34;border-color:#333a45;color:#cfd4dc;}
    }
</style>

<div class="sup-thread">
    @foreach($ticket->messages as $m)
        @php $mine = $m->author_type === $viewer; @endphp
        <div class="sup-msg {{ $mine ? 'mine' : '' }}">
            <div class="sup-ava {{ $m->author_type }}">
                {{ strtoupper(mb_substr($m->author_type === 'superadmin' ? 'Support' : ($m->user->name ?? 'S'), 0, 1)) }}
            </div>
            <div>
                <div class="sup-meta">
                    <strong>{{ $m->author_type === 'superadmin' ? 'Support Team' : ($m->user->name ?? 'School') }}</strong>
                    · {{ $m->created_at->format('d M Y, h:i A') }}
                </div>
                <div class="sup-bubble">
                    <div class="sup-body">{{ $m->body }}</div>
                    @if($m->hasAttachment())
                        <a class="sup-attach" href="{{ route($downloadRoute, [$ticket, $m]) }}">
                            <i class="fas fa-paperclip"></i> {{ $m->attachment_name }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
