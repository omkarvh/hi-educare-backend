@extends('adminlte::page')

@section('title', 'Orphaned Files')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="m-0"><i class="fas fa-search text-warning mr-2"></i>Orphaned Files</h1>
        <a href="{{ route('superadmin.storage.index') }}" class="tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back to Storage</a>
    </div>
@stop

@section('content')
@php
    $fmt = function ($bytes) {
        $bytes = (int) $bytes;
        if ($bytes <= 0) return '0 B';
        $u = ['B','KB','MB','GB','TB'];
        $i = min((int) floor(log($bytes, 1024)), count($u) - 1);
        return round($bytes / (1024 ** $i), $i >= 2 ? 2 : 0) . ' ' . $u[$i];
    };
    $totalCandidates = collect($groups)->sum(fn($g) => count($g['candidates']));
    $totalBytes = collect($groups)->sum('bytes');
@endphp

<div class="container-fluid">

    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        <strong>Review carefully before deleting.</strong> These are files on disk that are not referenced by any database record
        and are older than {{ (int) config('storage_modules.orphan_min_age_days', 7) }} days. Only a curated set of folders with a
        trusted database mapping is checked — deletion is permanent.
    </div>

    <form method="POST" action="{{ route('superadmin.storage.orphans.delete') }}"
          onsubmit="return confirm('Permanently delete the selected orphaned files? This cannot be undone.');">
        @csrf

        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-head">
                <div class="tpl-card-title"><i class="fas fa-ghost"></i> Candidates</div>
                <span class="tpl-chip is-amber">{{ number_format($totalCandidates) }} files · {{ $fmt($totalBytes) }}</span>
            </div>
            <div class="tpl-card-body">

                @foreach($groups as $g)
                    <div class="mb-4">
                        <h6 class="font-weight-bold mb-2">
                            <i class="fas fa-folder mr-1 text-muted"></i>{{ $g['folder'] }}
                            <span class="text-muted small font-weight-normal">
                                ({{ $g['scanned'] }} scanned · {{ $g['referenced'] }} referenced · disk: {{ $g['disk'] }})
                            </span>
                        </h6>

                        @if($g['skipped_reason'])
                            <div class="alert alert-secondary py-2 mb-0 small"><i class="fas fa-info-circle mr-1"></i>{{ $g['skipped_reason'] }}</div>
                        @elseif(empty($g['candidates']))
                            <div class="text-success small"><i class="fas fa-check-circle mr-1"></i>No orphans found — every file is referenced.</div>
                        @else
                            <table class="table tpl-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:36px"><input type="checkbox" class="sc-check-all" data-folder="{{ $loop->index }}"></th>
                                        <th>File</th>
                                        <th class="text-right">Modified</th>
                                        <th class="text-right">Size</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($g['candidates'] as $c)
                                        <tr>
                                            <td><input type="checkbox" name="paths[]" value="{{ $c['path'] }}" class="sc-check" data-folder="{{ $loop->parent->index }}"></td>
                                            <td class="text-truncate" style="max-width:420px" title="{{ $c['path'] }}">{{ $c['path'] }}</td>
                                            <td class="text-right text-muted small">{{ \Carbon\Carbon::createFromTimestamp($c['mtime'])->diffForHumans() }}</td>
                                            <td class="text-right font-weight-bold">{{ $fmt($c['bytes']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endforeach

            </div>
            @if($totalCandidates > 0)
                <div class="tpl-card-foot d-flex justify-content-end">
                    <button type="submit" class="tpl-btn-primary" style="background:var(--tpl-red)">
                        <i class="fas fa-trash-alt mr-1"></i> Delete selected
                    </button>
                </div>
            @endif
        </div>
    </form>
</div>
@stop

@push('js')
<script>
    document.querySelectorAll('.sc-check-all').forEach(function (master) {
        master.addEventListener('change', function () {
            document.querySelectorAll('.sc-check[data-folder="' + master.dataset.folder + '"]')
                .forEach(function (cb) { cb.checked = master.checked; });
        });
    });
</script>
@endpush
