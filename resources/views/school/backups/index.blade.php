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
</style>
@stop
