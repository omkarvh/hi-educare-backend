@extends('adminlte::page')

@section('title', 'Student Documents')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Documents for {{ $student->full_name }}</h1>
</div>
@stop

@section('css')
<style>
    /* ── Document rows (doc-*) — built on tpl-card ── */
    .doc-row {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 16px;
    }
    .doc-row + .doc-row { border-top: 1px solid var(--tpl-line); }

    .doc-meta { flex: 1 1 auto; min-width: 0; }
    .doc-name {
        font-size: 14px;
        font-weight: 600;
        color: var(--tpl-text);
        margin: 0 0 2px;
        overflow-wrap: anywhere;
    }
    .doc-sub { font-size: 12.5px; color: var(--tpl-text-3); }
    .doc-sub .doc-ext {
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: .3px;
    }

    @media (max-width: 575.98px) {
        .doc-row { flex-wrap: wrap; }
        .doc-meta { flex-basis: calc(100% - 60px); }
        .doc-row .tpl-btn-primary { width: 100%; }
    }
</style>
@stop

@section('content')
<div class="tpl-card no-hover" x-data>
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-folder-open"></i> Uploaded Documents</h5>
    </div>

    @forelse($student->documents as $document)
        @php
            $ext = strtolower(pathinfo($document->file_path, PATHINFO_EXTENSION));
            $docUrl = \App\Support\Media::url($document->file_path);
            $docData = json_encode([['name' => $document->name, 'url' => $docUrl, 'ext' => $ext]]);

            // Icon + badge tint by file type, so the list is scannable at a glance.
            [$icon, $tone] = match (true) {
                $ext === 'pdf' => ['fa-file-pdf', 'is-red'],
                in_array($ext, ['doc', 'docx']) => ['fa-file-word', 'is-blue'],
                in_array($ext, ['xls', 'xlsx', 'csv']) => ['fa-file-excel', 'is-green'],
                in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg']) => ['fa-file-image', 'is-violet'],
                in_array($ext, ['zip', 'rar', '7z']) => ['fa-file-archive', 'is-amber'],
                default => ['fa-file-alt', 'is-gray'],
            };
        @endphp
        <div class="doc-row">
            <span class="tpl-ico {{ $tone }}"><i class="fas {{ $icon }}"></i></span>

            <div class="doc-meta">
                <p class="doc-name">{{ $document->name }}</p>
                <div class="doc-sub">
                    @if($ext)<span class="doc-ext">{{ $ext }}</span> &middot; @endif
                    Uploaded on {{ $document->created_at->format('d M, Y') }}
                </div>
            </div>

            <button type="button" class="btn tpl-btn-primary"
                    @click="$dispatch('open-document-viewer', { documents: {{ $docData }} })">
                <i class="fas fa-eye mr-1"></i> View / Download
            </button>
        </div>
    @empty
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
            <div class="tpl-empty-title">No documents found</div>
            <div class="tpl-empty-sub">There are no documents currently on file for {{ $student->first_name }}.</div>
        </div>
    @endforelse
</div>

<x-document-viewer />
@stop
