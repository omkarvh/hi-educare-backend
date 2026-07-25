@extends('adminlte::page')
@section('title', 'Manage Notification Types')
@section('content_header')
<div>
    <h1 class="mb-0">Notification types</h1>
    <small class="text-muted">Platform events that can trigger SMS, WhatsApp &amp; push messages to schools.</small>
</div>
@stop

@section('css')
<style>
    .gw-stat{border-radius:12px;padding:16px 18px;margin-bottom:15px;display:flex;align-items:center;gap:13px;border:1px solid transparent;}
    .gw-stat-ico{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;color:#fff;}
    .gw-stat-label{font-size:13px;font-weight:500;}
    .gw-stat-value{font-size:27px;font-weight:700;line-height:1.15;}
    .stat-blue{background:#eaf2fe;border-color:#d3e4fb;}
    .stat-blue .gw-stat-ico{background:#2f7fe0;} .stat-blue .gw-stat-label{color:#3d6aa6;} .stat-blue .gw-stat-value{color:#184e8f;}
    .stat-green{background:#e6f6ef;border-color:#cdecdd;}
    .stat-green .gw-stat-ico{background:#1a9e6f;} .stat-green .gw-stat-label{color:#3f8168;} .stat-green .gw-stat-value{color:#0f6e4c;}
    .stat-amber{background:#fdf2df;border-color:#f7e6c4;}
    .stat-amber .gw-stat-ico{background:#d68a13;} .stat-amber .gw-stat-label{color:#977033;} .stat-amber .gw-stat-value{color:#8a5a0a;}
    .gw-search{position:relative;max-width:340px;margin-bottom:14px;}
    .gw-search i{position:absolute;left:11px;top:11px;color:#adb5bd;}
    .gw-search input{padding-left:32px;}
    .gw-row{display:flex;align-items:center;gap:12px;padding:12px 4px;border-bottom:1px solid #eef1f5;border-radius:6px;transition:background .12s;}
    .gw-row:last-child{border-bottom:none;}
    .gw-row:hover{background:#f7f9fc;}
    .gw-logo{width:38px;height:38px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0;}
    .gw-main{flex:1;min-width:0;}
    .gw-name{font-size:14px;font-weight:600;color:#2c3038;display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
    .gw-key{background:#f1f4f8;color:#7a5bbd;font-size:11px;padding:1px 7px;border-radius:5px;font-weight:400;}
    .gw-sub{font-size:12px;color:#a0a8b4;}
    .gw-pill{font-size:11px;padding:3px 9px;border-radius:20px;white-space:nowrap;font-weight:500;}
    .pill-ok{background:#e1f5ee;color:#0f6e56;}
    .pill-muted{background:#eef1f5;color:#77808d;}
    @media (max-width:640px){
        .gw-row{flex-wrap:wrap;column-gap:10px;row-gap:8px;}
        .gw-main{flex:1 1 160px;min-width:130px;}
        .gw-sub{display:none;}
    }

    /* Render the template editor Bootstrap modal as a right-side slide-over drawer. */
    #templateEditorModal{padding-right:0!important;}
    #templateEditorModal .modal-dialog{
        position:fixed;top:0;right:0;margin:0;height:100%;
        width:100%;max-width:520px;
    }
    #templateEditorModal.fade .modal-dialog{transform:translateX(100%);transition:transform .28s ease;}
    #templateEditorModal.show .modal-dialog{transform:translateX(0);}
    #templateEditorModal .modal-content{
        height:100%;display:flex;flex-direction:column;
        border:0;border-radius:0;box-shadow:-4px 0 24px rgba(0,0,0,.15);
    }
    #templateEditorModal .modal-header,#templateEditorModal .modal-footer{flex:0 0 auto;}
    #templateEditorModal .modal-body{flex:1 1 auto;overflow-y:auto;}
    @media (max-width:640px){ #templateEditorModal .modal-dialog{max-width:92vw;} }
</style>
@stop

@section('content')
@include('partials.demo-settings-lock')
@php
    $total    = $notificationTypes->count();
    $active   = $notificationTypes->where('is_active', true)->count();
    $inactive = $total - $active;
    // Types whose notification class is wired to the template renderer — only
    // these get an "Edit Defaults" button; the rest are fixed system messages.
    $templatableTypes = \App\Support\Notifications\TemplateVariables::registeredTypes();
@endphp

@if(session('success'))
    <x-adminlte-alert theme="success" title="Success">{{ session('success') }}</x-adminlte-alert>
@endif

<div class="row">
    <div class="col-md-4 col-6"><div class="gw-stat stat-blue">
        <div class="gw-stat-ico"><i class="fas fa-bell"></i></div>
        <div><div class="gw-stat-label">Notification types</div><div class="gw-stat-value">{{ $total }}</div></div>
    </div></div>
    <div class="col-md-4 col-6"><div class="gw-stat stat-green">
        <div class="gw-stat-ico"><i class="fas fa-check-circle"></i></div>
        <div><div class="gw-stat-label">Active</div><div class="gw-stat-value">{{ $active }}</div></div>
    </div></div>
    <div class="col-md-4 col-12"><div class="gw-stat stat-amber">
        <div class="gw-stat-ico"><i class="fas fa-pause-circle"></i></div>
        <div><div class="gw-stat-label">Inactive</div><div class="gw-stat-value">{{ $inactive }}</div></div>
    </div></div>
</div>

<div class="card">
    <div class="card-body">
        <div class="gw-search">
            <i class="fas fa-search"></i>
            <input type="text" id="ntSearch" class="form-control" placeholder="Search by name or description">
        </div>

        <div id="ntList">
            @forelse($notificationTypes as $type)
                @php $hue = crc32($type->name) % 360; @endphp
                <div class="gw-row" data-search="{{ strtolower($type->name.' '.$type->description) }}">
                    <div class="gw-logo" style="background:hsl({{ $hue }},60%,94%);color:hsl({{ $hue }},52%,40%);">
                        <i class="{{ $type->icon ?? 'fas fa-info-circle' }}"></i>
                    </div>
                    <div class="gw-main">
                        <div class="gw-name">
                            {{ ucwords(str_replace('_', ' ', $type->name)) }}
                            <code class="gw-key">{{ $type->name }}</code>
                        </div>
                        <div class="gw-sub">{{ $type->description }}</div>
                    </div>

                    @if($type->is_active)
                        <span class="gw-pill pill-ok"><i class="fas fa-check"></i> Active</span>
                    @else
                        <span class="gw-pill pill-muted"><i class="fas fa-pause"></i> Inactive</span>
                    @endif

                    <form action="{{ route('superadmin.notification-types.toggle', $type) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm {{ $type->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                            {{ $type->is_active ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                    @if(in_array($type->name, $templatableTypes, true))
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-template"
                        data-type-id="{{ $type->id }}"
                        data-type-label="{{ ucwords(str_replace('_', ' ', $type->name)) }}"
                        title="Edit Platform Default Templates">
                        <i class="fas fa-edit"></i> Edit Defaults
                    </button>
                    @else
                    <span class="gw-pill pill-muted" title="This alert uses a fixed system message — its wording is not editable.">
                        <i class="fas fa-cog"></i> System
                    </span>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted py-4">No notification types have been created yet.</div>
            @endforelse
            <div id="ntEmpty" class="text-center text-muted py-4" style="display:none;">No types match your search.</div>
        </div>
    </div>
</div>

<!-- TEMPLATE EDITOR MODAL -->
<div class="modal fade" id="templateEditorModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white">
                    <i class="fas fa-edit mr-1"></i> Edit Platform Default: <span id="tplTypeLabel"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="tplLoading" class="text-center py-4">
                    <i class="fas fa-spinner fa-spin fa-2x text-muted"></i>
                </div>

                <div id="tplEditorBody" style="display:none;">
                    <div class="callout callout-info py-2">
                        <small><i class="fas fa-info-circle"></i> Click a variable to insert it into the focused message.
                            Leave a message <strong>blank</strong> to disable the platform default for that channel.
                            Changes apply only when the channel is set <strong>Active</strong>.</small>
                    </div>

                    <div class="mb-3">
                        <strong class="text-sm">Available variables:</strong><br>
                        <span id="tplVars"></span>
                    </div>

                    <ul class="nav nav-tabs">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-email"><i class="fas fa-envelope"></i> Email</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-sms"><i class="fas fa-sms"></i> SMS</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-push"><i class="fas fa-bell"></i> Push</a></li>
                    </ul>

                    <div class="tab-content border border-top-0 p-3 bg-white">
                        {{-- Email (platform-only: schools cannot edit email wording) --}}
                        <div class="tab-pane fade show active" id="tab-email">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_email" data-channel="email">
                                <label class="custom-control-label" for="active_email">Active (use this custom Email)</label>
                            </div>
                            <div class="form-group">
                                <label>Subject</label>
                                <input type="text" class="form-control tpl-extra" id="email_subject" placeholder="e.g. Exam results published for @{{student_name}}">
                            </div>
                            <div class="form-group">
                                <label>Body <small class="text-muted">(plain text — each line becomes a paragraph; variables allowed)</small></label>
                                <textarea class="form-control tpl-body" data-channel="email" rows="6"></textarea>
                            </div>
                            <div class="callout callout-info py-2">
                                <small><i class="fas fa-info-circle"></i> Emails render inside the standard branded mail layout.
                                    This tab exists only here — schools cannot edit email wording.</small>
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded text-sm">
                                <div class="font-weight-bold tpl-preview-subject" data-for="email"></div>
                                <div class="tpl-preview" data-for="email" style="white-space:pre-wrap;"></div>
                            </div>
                        </div>

                        {{-- SMS --}}
                        <div class="tab-pane fade" id="tab-sms">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_sms" data-channel="sms">
                                <label class="custom-control-label" for="active_sms">Active (use this custom SMS)</label>
                            </div>
                            <div class="form-group">
                                <label>Message</label>
                                <textarea class="form-control tpl-body" data-channel="sms" rows="4"></textarea>
                            </div>
                            <div class="form-group">
                                <label>DLT Template ID <small class="text-muted">(India regulatory — optional)</small></label>
                                <input type="text" class="form-control tpl-extra" id="dlt_sms" placeholder="e.g. 1234567890123456789">
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded tpl-preview text-sm" data-for="sms" style="white-space:pre-wrap;"></div>
                        </div>

                        {{-- WhatsApp --}}
                        <div class="tab-pane fade" id="tab-whatsapp">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_whatsapp" data-channel="whatsapp">
                                <label class="custom-control-label" for="active_whatsapp">Active (use this custom WhatsApp)</label>
                            </div>
                            <div class="form-group">
                                <label>Provider</label>
                                <select class="form-control tpl-extra" id="wa_provider">
                                    <option value="">Default (free text / SendWAPI)</option>
                                    <option value="sendwapi">SendWAPI</option>
                                    <option value="meta_cloud">Meta Cloud API (Official)</option>
                                    <option value="360dialog">360dialog</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Message <small class="text-muted">(free-text body / fallback)</small></label>
                                <textarea class="form-control tpl-body" data-channel="whatsapp" rows="4"></textarea>
                            </div>
                            <div id="waMetaFields" style="display:none;">
                                <div class="callout callout-warning py-2">
                                    <small><i class="fas fa-exclamation-triangle"></i> Meta Official requires a <strong>pre-approved template</strong>.
                                        Enter the exact template name, language code, and the variable→position map.</small>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Meta Template Name</label>
                                        <input type="text" class="form-control tpl-extra" id="wa_meta_name" placeholder="e.g. exam_result">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Template Language</label>
                                        <input type="text" class="form-control tpl-extra" id="wa_meta_lang" placeholder="en">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Components Map (JSON)</label>
                                    <textarea class="form-control tpl-extra" id="wa_meta_components" rows="3" placeholder='{"body":["student_name","exam"]}'></textarea>
                                    <small class="text-muted">Maps each <code>@{{1}},@{{2}}</code> slot to a variable, e.g. <code>{"body":["student_name","exam"]}</code>.</small>
                                </div>
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded tpl-preview text-sm" data-for="whatsapp" style="white-space:pre-wrap;"></div>
                        </div>

                        {{-- Push --}}
                        <div class="tab-pane fade" id="tab-push">
                            <div class="custom-control custom-switch mb-2">
                                <input type="checkbox" class="custom-control-input tpl-active" id="active_push" data-channel="push">
                                <label class="custom-control-label" for="active_push">Active (use this custom Push)</label>
                            </div>
                            <div class="form-group">
                                <label>Title</label>
                                <input type="text" class="form-control tpl-extra" id="push_subject">
                            </div>
                            <div class="form-group">
                                <label>Body</label>
                                <textarea class="form-control tpl-body" data-channel="push" rows="3"></textarea>
                            </div>
                            <strong class="text-sm">Preview:</strong>
                            <div class="bg-light p-2 border rounded tpl-preview text-sm" data-for="push" style="white-space:pre-wrap;"></div>
                        </div>
                    </div>
                </div>

                <div id="tplError" class="alert alert-danger mt-3" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="btnSaveTemplates">
                    <i class="fas fa-save"></i> Save Platform Defaults
                </button>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
    /* =====================  LIST SEARCH FILTER  ===================== */
    (function(){
        var input=document.getElementById('ntSearch');
        if(!input) return;
        var rows=[].slice.call(document.querySelectorAll('#ntList .gw-row')),
            empty=document.getElementById('ntEmpty');
        input.addEventListener('input',function(){
            var q=(input.value||'').toLowerCase().trim(), shown=0;
            rows.forEach(function(r){
                var ok=!q || r.getAttribute('data-search').indexOf(q)!==-1;
                r.style.display=ok?'':'none';
                if(ok) shown++;
            });
            if(empty) empty.style.display=shown?'none':'';
        });
    })();

    /* =====================  NOTIFICATION TEMPLATE EDITOR  ===================== */
    const tplEditBase = "{{ url('superadmin/notification-types') }}";
    const TPL_OB = '{' + '{', TPL_CB = '}' + '}';
    let tplCurrentTypeId = null;
    let tplSample = {};
    let tplLastBody = null;

    $(document).on('click', '.btn-edit-template', function () {
        tplCurrentTypeId = $(this).data('type-id');
        $('#tplTypeLabel').text($(this).data('type-label'));
        openTemplateEditor(tplCurrentTypeId);
    });

    function openTemplateEditor(typeId) {
        $('#tplError').hide().text('');
        $('#tplLoading').show();
        $('#tplEditorBody').hide();
        $('#templateEditorModal').modal('show');

        $.get(tplEditBase + '/' + typeId + '/template')
            .done(function (res) {
                tplSample = res.sample || {};
                renderTplVariables(res.variables || []);

                fillChannel('email', res.channels.email);
                fillChannel('sms', res.channels.sms);
                fillChannel('whatsapp', res.channels.whatsapp);
                fillChannel('push', res.channels.push);

                $('#email_subject').val((res.channels.email && res.channels.email.subject) || '');
                $('#dlt_sms').val(res.channels.sms.dlt_template_id || '');
                $('#wa_provider').val(res.channels.whatsapp.provider || '');
                $('#wa_meta_name').val(res.channels.whatsapp.meta_template_name || '');
                $('#wa_meta_lang').val(res.channels.whatsapp.meta_template_language || '');
                $('#wa_meta_components').val(res.channels.whatsapp.meta_components || '');
                $('#push_subject').val(res.channels.push.subject || '');

                toggleWaMeta();
                updateAllPreviews();
                $('#tplLoading').hide();
                $('#tplEditorBody').show();
            })
            .fail(function (xhr) {
                $('#tplLoading').hide();
                $('#tplError').show().text((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to load templates.');
            });
    }

    function fillChannel(ch, data) {
        data = data || {};
        $('.tpl-body[data-channel="' + ch + '"]').val(data.body || '');
        $('#active_' + ch).prop('checked', !!data.is_active);
    }

    function renderTplVariables(vars) {
        let html = '';
        vars.forEach(function (v) {
            let token = TPL_OB + v.name + TPL_CB;
            html += '<span class="badge badge-info mr-1 mb-1 tpl-var" style="cursor:pointer;" title="' + v.label + '">' + token + '</span> ';
        });
        $('#tplVars').html(html || '<span class="text-muted text-sm">No variables.</span>');
    }

    $(document).on('focus', '.tpl-body', function () { tplLastBody = this; });

    $(document).on('click', '.tpl-var', function () {
        let token = $(this).text();
        let target = tplLastBody || $('.tab-pane.active .tpl-body')[0];
        if (!target) return;
        let start = target.selectionStart, end = target.selectionEnd, val = target.value;
        target.value = val.substring(0, start) + token + val.substring(end);
        target.selectionStart = target.selectionEnd = start + token.length;
        target.focus();
        updateAllPreviews();
    });

    $(document).on('input', '.tpl-body', updateAllPreviews);

    function updateAllPreviews() {
        ['email', 'sms', 'whatsapp', 'push'].forEach(function (ch) {
            let body = $('.tpl-body[data-channel="' + ch + '"]').val() || '';
            $('.tpl-preview[data-for="' + ch + '"]').text(renderPreview(body));
        });
        $('.tpl-preview-subject[data-for="email"]').text(renderPreview($('#email_subject').val() || ''));
    }

    $(document).on('input', '#email_subject', updateAllPreviews);

    function renderPreview(body) {
        return body.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, function (m, name) {
            return (tplSample[name] !== undefined) ? tplSample[name] : '';
        });
    }

    $(document).on('change', '#wa_provider', toggleWaMeta);
    function toggleWaMeta() {
        let p = $('#wa_provider').val();
        $('#waMetaFields').toggle(p === 'meta_cloud' || p === '360dialog');
    }

    $('#btnSaveTemplates').on('click', function () {
        let btn = $(this), orig = btn.html();
        $('#tplError').hide().text('');

        let channels = {
            email: {
                body: $('.tpl-body[data-channel="email"]').val(),
                is_active: $('#active_email').is(':checked') ? 1 : 0,
                subject: $('#email_subject').val()
            },
            sms: {
                body: $('.tpl-body[data-channel="sms"]').val(),
                is_active: $('#active_sms').is(':checked') ? 1 : 0,
                dlt_template_id: $('#dlt_sms').val()
            },
            whatsapp: {
                body: $('.tpl-body[data-channel="whatsapp"]').val(),
                is_active: $('#active_whatsapp').is(':checked') ? 1 : 0,
                provider: $('#wa_provider').val(),
                meta_template_name: $('#wa_meta_name').val(),
                meta_template_language: $('#wa_meta_lang').val(),
                meta_components: $('#wa_meta_components').val()
            },
            push: {
                body: $('.tpl-body[data-channel="push"]').val(),
                is_active: $('#active_push').is(':checked') ? 1 : 0,
                subject: $('#push_subject').val()
            }
        };

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: tplEditBase + '/' + tplCurrentTypeId + '/template',
            type: 'POST',
            data: { _token: "{{ csrf_token() }}", channels: channels },
            success: function (res) {
                btn.prop('disabled', false).html(orig);
                if (res.status === 'success') {
                    $('#templateEditorModal').modal('hide');
                    $('#tplError').hide();
                    (typeof toastr !== 'undefined') ? toastr.success(res.message) : alert(res.message);
                } else {
                    $('#tplError').show().text(res.message);
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html(orig);
                $('#tplError').show().text((xhr.responseJSON && xhr.responseJSON.message) || 'Save failed.');
            }
        });
    });
</script>
@stop