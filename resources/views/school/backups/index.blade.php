@extends('adminlte::page')

@section('title', 'Backup Management')

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-0">Backup Management</h3>
        <small class="text-muted">Nightly automated backups & manual snapshots of your school data</small>
    </div>
    <div class="tpl-head-actions">
        <button type="button" class="btn tpl-btn-ghost" data-toggle="modal" data-target="#schedulingModal">
            <i class="fas fa-clock mr-1"></i> Scheduling Settings
        </button>
        <form action="{{ route('school.backups.create') }}" method="POST" class="d-inline m-0">
            @csrf
            <button type="submit" class="btn tpl-btn-primary">
                <i class="fas fa-plus mr-1"></i> Create New Backup
            </button>
        </form>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="tpl-banner mb-3">
    <i class="fas fa-info-circle"></i> Backups are automatically generated every night. You can also create a manual backup at any time using the button above. Backups older than 30 days are automatically deleted.
</div>

@php $sortedBackups = collect($backups)->sortByDesc('last_modified'); @endphp

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-database"></i> Available Backups</h5>
        <div class="d-flex align-items-center" style="gap: 10px;">
            <span class="bk-count">{{ $sortedBackups->count() }} {{ Str::plural('backup', $sortedBackups->count()) }}</span>
            @if($sortedBackups->isNotEmpty())
                <x-tpl.view-toggle storage-key="school-backups" target="#backupViews" />
            @endif
        </div>
    </div>
    <div id="backupViews">
    <div class="tpl-view-list">
    <div class="table-responsive">
        <table class="table tpl-table tpl-table-stack">
            <thead>
                <tr>
                    <th class="tpl-td-num">#</th>
                    <th>Date Created</th>
                    <th>Filename</th>
                    <th class="text-right">Size</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sortedBackups as $backup)
                <tr>
                    <td class="tpl-td-num tpl-hide-sm">{{ $loop->iteration }}</td>
                    <td class="bk-td-strong text-nowrap tpl-cell-primary">{{ $backup['last_modified'] }}</td>
                    <td class="bk-file">{{ $backup['filename'] }}</td>
                    <td class="text-right text-nowrap" data-th="Size">
                        <span class="tpl-chip is-muted">{{ $backup['size'] }} MB</span>
                    </td>
                    <td class="text-right text-nowrap tpl-cell-actions">
                        <a href="{{ route('school.backups.download', $backup['filename']) }}" class="tpl-icon-btn" title="Download backup">
                            <i class="fas fa-download"></i>
                        </a>
                        <form action="{{ route('school.backups.destroy', $backup['filename']) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this backup permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete backup">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-database"></i></div>
                            <div class="tpl-empty-title">No backups yet</div>
                            <div class="tpl-empty-sub">Create your first backup to protect your school data.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>
    <div class="tpl-view-grid d-none tpl-card-body">
        <div class="tpl-grid-cards">
            @foreach($sortedBackups as $backup)
            <div class="bk-grid-card">
                <div class="bk-grid-head">
                    <span class="tpl-ico"><i class="fas fa-file-archive"></i></span>
                    <span class="bk-grid-date">{{ $backup['last_modified'] }}</span>
                </div>
                <div class="bk-file bk-grid-file">{{ $backup['filename'] }}</div>
                <div class="bk-grid-foot">
                    <span class="tpl-chip is-muted">{{ $backup['size'] }} MB</span>
                    <span class="bk-grid-actions">
                        <a href="{{ route('school.backups.download', $backup['filename']) }}" class="tpl-icon-btn" title="Download backup">
                            <i class="fas fa-download"></i>
                        </a>
                        <form action="{{ route('school.backups.destroy', $backup['filename']) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Are you sure you want to delete this backup permanently?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tpl-icon-btn is-danger" title="Delete backup">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    </div>
</div>

{{-- ============ OFF-SITE COPIES ============ --}}
<div class="tpl-card no-hover mt-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-cloud"></i> Off-site Copies</h5>
        <button type="button" class="btn tpl-btn-primary btn-sm" id="btnAddDestination">
            <i class="fas fa-plus mr-1"></i> Add destination
        </button>
    </div>
    <div class="tpl-card-body">
        <p class="bk-tile-sub mt-0 mb-3">
            Automatically send a copy of every backup to storage <strong>you</strong> control, so your data survives even if this server is lost. Cloudflare R2 and Backblaze B2 store the full backup; Telegram receives the database only (files up to 50&nbsp;MB — larger ones trigger an alert instead).
        </p>

        @forelse($destinations as $d)
            @php
                $ok = $d->last_success_at && (! $d->last_error_at || $d->last_success_at->greaterThanOrEqualTo($d->last_error_at));
                $safeConfig = collect($d->config ?? [])->except(['secret_access_key', 'application_key', 'bot_token'])->toArray();
            @endphp
            <div class="ofs-row">
                <div class="ofs-ico ofs-{{ $d->driver }}">
                    <i class="fas fa-{{ $d->isTelegram() ? 'paper-plane' : 'hdd' }}"></i>
                </div>
                <div class="ofs-main">
                    <div class="ofs-title">
                        {{ $d->label }}
                        <span class="tpl-chip is-muted">{{ $d->driverName() }}</span>
                        @unless($d->enabled)<span class="tpl-chip is-warning">Disabled</span>@endunless
                    </div>
                    <div class="ofs-meta">
                        @if($ok)
                            <span class="ofs-stat is-ok"><i class="fas fa-check-circle"></i> Last copy {{ $d->last_success_at->diffForHumans() }}</span>
                        @elseif($d->last_error)
                            <span class="ofs-stat is-err"><i class="fas fa-exclamation-triangle"></i> {{ \Illuminate\Support\Str::limit($d->last_error, 90) }}</span>
                        @else
                            <span class="ofs-stat is-idle"><i class="fas fa-clock"></i> No copy sent yet</span>
                        @endif
                        <span class="ofs-sep">·</span>
                        <span class="text-muted">Keeps last {{ $d->retention_keep }}</span>
                    </div>
                </div>
                <div class="ofs-actions">
                    <button type="button" class="tpl-icon-btn js-edit-dest" title="Edit destination"
                        data-id="{{ $d->id }}"
                        data-driver="{{ $d->driver }}"
                        data-label="{{ $d->label }}"
                        data-retention="{{ $d->retention_keep }}"
                        data-enabled="{{ $d->enabled ? 1 : 0 }}"
                        data-config='@json($safeConfig)'>
                        <i class="fas fa-pen"></i>
                    </button>
                    <form action="{{ route('school.backups.destinations.destroy', $d->id) }}" method="POST" class="d-inline m-0"
                        onsubmit="return confirm('Remove this off-site destination? Copies already in your storage are NOT deleted.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="tpl-icon-btn is-danger" title="Remove destination"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
        @empty
            <div class="tpl-empty">
                <div class="tpl-empty-ico"><i class="fas fa-cloud"></i></div>
                <div class="tpl-empty-title">No off-site copies yet</div>
                <div class="tpl-empty-sub">Add Cloudflare R2, Backblaze B2, or Telegram to keep your data safe off this server.</div>
            </div>
        @endforelse
    </div>
</div>

{{-- Add / Edit destination modal --}}
<div class="modal fade" id="destModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content bk-modal">
            <form id="destForm" action="{{ route('school.backups.destinations.store') }}" method="POST">
                @csrf
                <input type="hidden" name="_method" id="dest_method" value="POST">
                <input type="hidden" name="id" id="dest_id" value="">

                <div class="modal-header bk-modal-head">
                    <h5 class="modal-title" id="destModalTitle">
                        <i class="fas fa-cloud mr-2" style="color: var(--tpl-primary);"></i> Add off-site destination
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body tpl-form">
                    <div class="form-group">
                        <label>Provider</label>
                        <div class="ofs-driver-pick">
                            <label class="ofs-pick"><input type="radio" name="driver" value="r2"><span><i class="fas fa-hdd"></i> Cloudflare R2</span></label>
                            <label class="ofs-pick"><input type="radio" name="driver" value="b2"><span><i class="fas fa-hdd"></i> Backblaze B2</span></label>
                            <label class="ofs-pick"><input type="radio" name="driver" value="telegram"><span><i class="fas fa-paper-plane"></i> Telegram</span></label>
                        </div>
                    </div>

                    <div class="form-group ofs-after-pick d-none">
                        <label for="dest_label">Label</label>
                        <input type="text" name="label" id="dest_label" class="form-control" placeholder="e.g. My Cloudflare R2">
                    </div>

                    {{-- R2 — endpoint-based, matching how Cloudflare presents it --}}
                    <div class="ofs-fields" data-driver="r2">
                        <div class="ofs-help">Cloudflare → R2 → Manage R2 API Tokens shows your <strong>S3 API endpoint</strong>, Access Key ID, and Secret. Paste the endpoint here (it looks like <code>https://&lt;account-id&gt;.r2.cloudflarestorage.com</code>). Use a token with <strong>Object Read &amp; Write</strong> access to this bucket.</div>
                        <div class="form-group">
                            <label>S3 API Endpoint</label>
                            <input type="text" name="r2_endpoint" id="r2_endpoint" class="form-control" placeholder="https://<account-id>.r2.cloudflarestorage.com">
                            <small class="ofs-endpoint-preview text-muted"></small>
                        </div>
                        <div class="form-group"><label>Access Key ID</label><input type="text" name="r2_access_key_id" class="form-control"></div>
                        <div class="form-group"><label>Secret Access Key</label><input type="password" name="r2_secret_access_key" class="form-control ofs-secret" autocomplete="new-password"></div>
                        <div class="form-group"><label>Bucket</label><input type="text" name="r2_bucket" class="form-control" placeholder="just the bucket name, e.g. pms350"></div>
                        <div class="form-group"><label>Folder / prefix <span class="text-muted">(optional)</span></label><input type="text" name="r2_prefix" class="form-control" placeholder="e.g. school-backups"></div>
                    </div>

                    {{-- Backblaze B2 --}}
                    <div class="ofs-fields" data-driver="b2">
                        <div class="ofs-help">Backblaze → App Keys. The S3 endpoint is shown on your bucket's details page.</div>
                        <div class="form-group"><label>Key ID</label><input type="text" name="b2_key_id" class="form-control"></div>
                        <div class="form-group"><label>Application Key</label><input type="password" name="b2_application_key" class="form-control ofs-secret" autocomplete="new-password"></div>
                        <div class="form-group"><label>Bucket</label><input type="text" name="b2_bucket" class="form-control"></div>
                        <div class="form-group"><label>Endpoint</label><input type="text" name="b2_endpoint" class="form-control" placeholder="https://s3.us-west-004.backblazeb2.com"></div>
                        <div class="form-group"><label>Region</label><input type="text" name="b2_region" class="form-control" placeholder="us-west-004"></div>
                        <div class="form-group"><label>Folder / prefix <span class="text-muted">(optional)</span></label><input type="text" name="b2_prefix" class="form-control"></div>
                    </div>

                    {{-- Telegram --}}
                    <div class="ofs-fields" data-driver="telegram">
                        <div class="ofs-help">Create a bot with <strong>&#64;BotFather</strong> for the token, then use your chat ID. Telegram gets the database only (max&nbsp;50&nbsp;MB) — larger data triggers an alert here instead.</div>
                        <div class="form-group"><label>Bot Token</label><input type="password" name="tg_bot_token" class="form-control ofs-secret" autocomplete="new-password"></div>
                        <div class="form-group"><label>Chat ID</label><input type="text" name="tg_chat_id" class="form-control"></div>
                    </div>

                    <div class="row ofs-after-pick d-none">
                        <div class="col-sm-6 form-group">
                            <label for="dest_retention">Copies to keep</label>
                            <input type="number" name="retention_keep" id="dest_retention" class="form-control" value="14" min="1" max="365">
                        </div>
                        <div class="col-sm-6 form-group">
                            <label class="d-block">Status</label>
                            <label class="tpl-switch align-middle mr-2"><input type="checkbox" name="enabled" id="dest_enabled" checked><span class="slider"></span></label>
                            <span class="align-middle">Enabled</span>
                        </div>
                    </div>

                    <div id="destTestResult" class="ofs-test-result d-none"></div>
                </div>

                <div class="modal-footer bk-modal-foot">
                    <button type="button" class="btn tpl-btn-ghost mr-auto" id="btnTestDest"><i class="fas fa-plug mr-1"></i> Test connection</button>
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Scheduling Modal -->
<div class="modal fade" id="schedulingModal" tabindex="-1" role="dialog" aria-labelledby="schedulingModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content bk-modal">
            <form action="{{ route('school.backups.settings.update') }}" method="POST">
                @csrf
                <div class="modal-header bk-modal-head">
                    <h5 class="modal-title" id="schedulingModalLabel">
                        <i class="fas fa-clock mr-2" style="color: var(--tpl-primary);"></i> Automation &amp; Scheduling
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body tpl-form">

                    {{-- Daily Summary --}}
                    <div class="bk-tile mb-3">
                        <div class="bk-tile-head">
                            <div class="bk-tile-title"><i class="fas fa-envelope-open-text"></i> Automated Daily Summary</div>
                            <label class="tpl-switch">
                                <input type="checkbox" id="daily_summary_enabled" name="daily_summary_enabled"
                                    {{ auth()->user()->school->daily_summary_enabled ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <p class="bk-tile-sub">Receive a comprehensive daily heartbeat summary (Attendance metrics, Fees collected, Income &amp; Expenses).</p>
                        <div class="row">
                            <div class="col-sm-6 mb-2 mb-sm-0">
                                <label for="daily_summary_time">Preferred Time</label>
                                <input type="time" name="daily_summary_time" id="daily_summary_time" class="form-control"
                                    value="{{ auth()->user()->school->daily_summary_time ?? '08:00' }}">
                            </div>
                            <div class="col-sm-6">
                                <label>Delivery Channels</label>
                                @php $channels = auth()->user()->school->daily_summary_channels ?? []; @endphp
                                <div class="d-flex flex-wrap align-items-center" style="gap: 15px; min-height: 38px;">
                                    <div class="custom-control custom-checkbox">
                                        <input class="custom-control-input" type="checkbox" id="chan_mail" name="daily_summary_channels[]" value="mail" {{ in_array('mail', $channels) ? 'checked' : '' }}>
                                        <label for="chan_mail" class="custom-control-label">Email</label>
                                    </div>
                                    <div class="custom-control custom-checkbox">
                                        <input class="custom-control-input" type="checkbox" id="chan_wa" name="daily_summary_channels[]" value="whatsapp" {{ in_array('whatsapp', $channels) ? 'checked' : '' }}>
                                        <label for="chan_wa" class="custom-control-label">WhatsApp</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Scheduled Backup --}}
                    <div class="bk-tile mb-0">
                        <div class="bk-tile-head">
                            <div class="bk-tile-title"><i class="fas fa-cloud-upload-alt"></i> Scheduled System Backups</div>
                            <label class="tpl-switch">
                                <input type="checkbox" id="backup_enabled" name="backup_enabled"
                                    {{ auth()->user()->school->backup_enabled ? 'checked' : '' }}>
                                <span class="slider"></span>
                            </label>
                        </div>
                        <p class="bk-tile-sub">Automatically generate a full backup zip (database &amp; tenant files) every night.</p>
                        <div class="row">
                            <div class="col-sm-6">
                                <label for="backup_time">Execution Time</label>
                                <input type="time" name="backup_time" id="backup_time" class="form-control"
                                    value="{{ auth()->user()->school->backup_time ?? '02:00' }}">
                            </div>
                        </div>
                    </div>

                </div>
                <div class="modal-footer bk-modal-foot">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save Preferences</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@section('css')
<style>
    /* Layout only — colors come from the global tpl theme (css/tpl-theme.css). */
    .bk-count { font-size: 12px; font-weight: 500; color: var(--tpl-text-3); }

    .bk-td-strong { font-weight: 600; color: var(--tpl-text); }
    .bk-file {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: .82rem;
        color: var(--tpl-text-2);
        overflow-wrap: anywhere;
    }

    /* Grid view cards */
    .bk-grid-card {
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        padding: 14px;
        background: #fff;
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: box-shadow .18s ease, border-color .18s ease;
    }
    .bk-grid-card:hover { border-color: var(--tpl-primary-border); box-shadow: var(--tpl-card-shadow); }
    .bk-grid-head { display: flex; align-items: center; gap: 10px; }
    .bk-grid-date { font-weight: 600; color: var(--tpl-text); font-size: .88rem; }
    .bk-grid-file { font-size: .74rem; }
    .bk-grid-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        border-top: 1px solid var(--tpl-divider);
        padding-top: 10px;
        margin-top: auto;
    }
    .bk-grid-actions { display: inline-flex; gap: 2px; }

    .bk-modal { border: 1px solid var(--tpl-border); border-radius: 10px; overflow: hidden; }
    .bk-modal-head { border-bottom: 1px solid var(--tpl-divider); padding: 14px 16px; }
    .bk-modal-head .modal-title { font-weight: 700; font-size: 1rem; color: var(--tpl-text); }
    .bk-modal-foot { border-top: 1px solid var(--tpl-divider); padding: 12px 16px; }

    .bk-tile {
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        padding: 14px;
        background: #fff;
    }
    .bk-tile-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .bk-tile-title { font-weight: 700; font-size: .9rem; color: var(--tpl-text); }
    .bk-tile-title i { color: var(--tpl-primary); margin-right: 6px; }
    .bk-tile-sub { font-size: .78rem; color: var(--tpl-text-3); margin: 6px 0 12px; }

    /* ---- Off-site copies ---- */
    .tpl-chip.is-warning { background: #fff4e5; color: #9a5b00; border-color: #ffd699; }

    .ofs-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        border: 1px solid var(--tpl-border);
        border-radius: 10px;
        background: #fff;
        margin-bottom: 10px;
    }
    .ofs-row:last-child { margin-bottom: 0; }
    .ofs-ico {
        flex: 0 0 auto;
        width: 40px; height: 40px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 9px;
        background: var(--tpl-primary-soft, #f3eafc);
        color: var(--tpl-primary);
        font-size: 1rem;
    }
    .ofs-ico.ofs-telegram { background: #e6f3fb; color: #229ED9; }
    .ofs-main { flex: 1 1 auto; min-width: 0; }
    .ofs-title { font-weight: 600; color: var(--tpl-text); display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .ofs-meta { font-size: .78rem; color: var(--tpl-text-3); margin-top: 4px; display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .ofs-sep { color: var(--tpl-text-3); }
    .ofs-stat.is-ok { color: #1a7f4b; }
    .ofs-stat.is-err { color: #b3261e; }
    .ofs-stat.is-idle { color: var(--tpl-text-3); }
    .ofs-actions { flex: 0 0 auto; display: inline-flex; gap: 2px; }

    .ofs-driver-pick { display: flex; flex-wrap: wrap; gap: 10px; }
    .ofs-pick { flex: 1 1 140px; margin: 0; cursor: pointer; }
    .ofs-pick input { position: absolute; opacity: 0; }
    .ofs-pick span {
        display: flex; align-items: center; justify-content: center; gap: 6px;
        padding: 10px; border: 1px solid var(--tpl-border); border-radius: 9px;
        font-size: .85rem; font-weight: 500; color: var(--tpl-text-2);
        transition: border-color .15s ease, background .15s ease;
    }
    .ofs-pick input:checked + span { border-color: var(--tpl-primary); background: var(--tpl-primary-soft, #f3eafc); color: var(--tpl-primary); font-weight: 600; }

    .ofs-fields { display: none; }
    .ofs-fields.is-active { display: block; }
    .ofs-help { font-size: .76rem; color: var(--tpl-text-3); background: var(--tpl-bg-soft, #f7f7fa); border-radius: 8px; padding: 8px 10px; margin-bottom: 12px; }

    .ofs-test-result { font-size: .82rem; border-radius: 8px; padding: 10px 12px; margin-top: 4px; }
    .ofs-test-result.is-ok { background: #e8f6ee; color: #1a7f4b; border: 1px solid #b7e2c8; }
    .ofs-test-result.is-err { background: #fdeceb; color: #b3261e; border: 1px solid #f5c6c3; }
    .ofs-test-result.is-loading { background: var(--tpl-bg-soft, #f7f7fa); color: var(--tpl-text-2); border: 1px solid var(--tpl-border); }
</style>
@stop

@section('js')
<script>
(function () {
    var STORE_URL = "{{ route('school.backups.destinations.store') }}";
    var TEST_URL  = "{{ route('school.backups.destinations.test') }}";
    var BASE_URL  = "{{ url('school/backups/destinations') }}";
    var CSRF      = "{{ csrf_token() }}";

    var form      = document.getElementById('destForm');
    if (!form) return;
    var modalEl   = document.getElementById('destModal');
    var titleEl   = document.getElementById('destModalTitle');
    var methodEl  = document.getElementById('dest_method');
    var idEl      = document.getElementById('dest_id');
    var resultEl  = document.getElementById('destTestResult');

    // Map of config key -> input name, per driver (secrets excluded — they stay blank on edit).
    var FIELD_MAP = {
        r2: { endpoint: 'r2_endpoint', access_key_id: 'r2_access_key_id', bucket: 'r2_bucket', prefix: 'r2_prefix' },
        b2: { key_id: 'b2_key_id', bucket: 'b2_bucket', endpoint: 'b2_endpoint', region: 'b2_region', prefix: 'b2_prefix' },
        telegram: { chat_id: 'tg_chat_id' }
    };

    function setInput(name, value) {
        var el = form.querySelector('[name="' + name + '"]');
        if (el) el.value = value == null ? '' : value;
    }

    function showDriver(driver) {
        form.querySelectorAll('.ofs-fields').forEach(function (b) {
            b.classList.toggle('is-active', b.getAttribute('data-driver') === driver);
        });
        form.querySelectorAll('.ofs-after-pick').forEach(function (b) {
            b.classList.toggle('d-none', !driver);
        });
    }

    function resetForm() {
        form.reset();
        form.action = STORE_URL;
        methodEl.value = 'POST';
        idEl.value = '';
        setInput('retention_keep', 14);
        form.querySelectorAll('input[name="driver"]').forEach(function (r) { r.checked = false; });
        showDriver(null);
        hideResult();
        form.querySelectorAll('.ofs-secret').forEach(function (i) { i.placeholder = ''; });
        updateR2Preview();
    }

    function hideResult() { resultEl.className = 'ofs-test-result d-none'; resultEl.textContent = ''; }
    function showResult(kind, msg) {
        resultEl.className = 'ofs-test-result is-' + kind;
        resultEl.textContent = msg;
    }

    // Provider radios
    form.querySelectorAll('input[name="driver"]').forEach(function (r) {
        r.addEventListener('change', function () { showDriver(this.value); hideResult(); });
    });

    // Live R2 endpoint preview so a wrong value is obvious before saving.
    var r2EndpointInput = document.getElementById('r2_endpoint');
    var r2Preview       = form.querySelector('.ofs-endpoint-preview');
    function normalizeR2Endpoint(v) {
        v = (v || '').trim();
        if (!v) return '';
        if (/^[a-f0-9]{32}$/i.test(v)) return 'https://' + v.toLowerCase() + '.r2.cloudflarestorage.com';
        var m = v.match(/([a-f0-9]{32})\.r2\.cloudflarestorage\.com/i);
        if (m) return 'https://' + m[1].toLowerCase() + '.r2.cloudflarestorage.com';
        if (!/^https?:\/\//i.test(v)) v = 'https://' + v;
        return v.replace(/\/+$/, '');
    }
    function updateR2Preview() {
        if (!r2Preview) return;
        var ep = normalizeR2Endpoint(r2EndpointInput ? r2EndpointInput.value : '');
        if (!ep) { r2Preview.textContent = ''; return; }
        var looksValid = /[a-f0-9]{32}\.r2\.cloudflarestorage\.com/i.test(ep);
        r2Preview.innerHTML = 'Will connect to: <code>' + ep + '</code>'
            + (looksValid ? '' : ' — ⚠️ this doesn’t look like an R2 endpoint.');
        r2Preview.style.color = looksValid ? '' : '#b3261e';
    }
    if (r2EndpointInput) r2EndpointInput.addEventListener('input', updateR2Preview);

    // Add
    var addBtn = document.getElementById('btnAddDestination');
    if (addBtn) addBtn.addEventListener('click', function () {
        resetForm();
        titleEl.innerHTML = '<i class="fas fa-cloud mr-2" style="color: var(--tpl-primary);"></i> Add off-site destination';
        $('#destModal').modal('show');
    });

    // Edit
    document.querySelectorAll('.js-edit-dest').forEach(function (btn) {
        btn.addEventListener('click', function () {
            resetForm();
            var driver = btn.getAttribute('data-driver');
            titleEl.innerHTML = '<i class="fas fa-cloud mr-2" style="color: var(--tpl-primary);"></i> Edit off-site destination';
            form.action = BASE_URL + '/' + btn.getAttribute('data-id');
            methodEl.value = 'PUT';
            idEl.value = btn.getAttribute('data-id');

            var radio = form.querySelector('input[name="driver"][value="' + driver + '"]');
            if (radio) radio.checked = true;
            showDriver(driver);

            setInput('label', btn.getAttribute('data-label'));
            setInput('retention_keep', btn.getAttribute('data-retention'));
            form.querySelector('#dest_enabled').checked = btn.getAttribute('data-enabled') === '1';

            var cfg = {};
            try { cfg = JSON.parse(btn.getAttribute('data-config') || '{}'); } catch (e) {}
            var map = FIELD_MAP[driver] || {};
            Object.keys(map).forEach(function (k) { setInput(map[k], cfg[k]); });
            updateR2Preview();

            // Secrets are never sent to the browser — leave blank, hint that they're kept.
            form.querySelectorAll('.ofs-secret').forEach(function (i) { i.placeholder = '•••••••• (unchanged — leave blank to keep)'; });

            $('#destModal').modal('show');
        });
    });

    // Test connection (AJAX)
    var testBtn = document.getElementById('btnTestDest');
    if (testBtn) testBtn.addEventListener('click', function () {
        var driver = (form.querySelector('input[name="driver"]:checked') || {}).value;
        if (!driver) { showResult('err', 'Choose a provider first.'); return; }

        showResult('loading', 'Testing connection…');
        testBtn.disabled = true;

        var fd = new FormData(form);
        // The test route is always POST. In edit mode the form carries _method=PUT, which
        // Laravel would spoof into a PUT and 404 the test route — strip it.
        fd.delete('_method');
        fetch(TEST_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd
        })
        .then(function (r) { return r.json(); })
        .then(function (d) { showResult(d.ok ? 'ok' : 'err', d.message || (d.ok ? 'Connected.' : 'Connection failed.')); })
        .catch(function () { showResult('err', 'Could not reach the server to run the test.'); })
        .finally(function () { testBtn.disabled = false; });
    });
})();
</script>
@stop
