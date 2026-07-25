@extends('adminlte::page')
@section('title', 'Homework & Assignments')

@section('content_header')
<div class="d-flex flex-wrap justify-content-between align-items-center tpl-page-head">
    <h1 class="m-0">Homework &amp; Assignments</h1>
</div>
@stop

@section('css')
<style>
    /* ── Homework (hw-*) — built on the tpl design language ── */
    .hw-item { padding: 16px; }
    .hw-item + .hw-item { border-top: 1px solid var(--tpl-border-strong); }

    .hw-item-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .hw-by { font-size: 13px; color: var(--tpl-text-3); }
    .hw-title { font-size: 1.1rem; font-weight: 700; color: var(--tpl-text); margin: 0 0 4px; }
    .hw-desc { font-size: 13.5px; line-height: 1.6; color: var(--tpl-text-2); margin: 0 0 12px; }

    .hw-attach {
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 12px 14px;
        margin-bottom: 12px;
    }
    .hw-attach-label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: var(--tpl-text-muted);
        margin-bottom: 7px;
    }
    .hw-attach-list { display: flex; flex-wrap: wrap; gap: 8px; }

    /* Submission form panel */
    .hw-submit {
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius);
        padding: 16px;
        background: #fff;
    }
    .hw-submit-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        color: var(--tpl-text-2);
        margin-bottom: 14px;
    }
    .hw-submit-title i { color: var(--tpl-primary); }
    .hw-submit .custom-file-label,
    .hw-submit .custom-file-input { height: calc(1.5em + 1rem + 2px); }
    .hw-submit .custom-file-label {
        border-radius: var(--tpl-radius-sm);
        border-color: var(--tpl-border-strong);
        display: flex;
        align-items: center;
        color: var(--tpl-text-muted);
    }
    .hw-submit .custom-file-label.selected { color: var(--tpl-text); }
    .hw-submit .custom-file-label::after { height: 100%; display: flex; align-items: center; }

    /* Result banners */
    .hw-marks { font-size: 1rem; font-weight: 700; }

    .pagination { margin-bottom: 0; justify-content: center; }
</style>
@stop

@section('content')
{{-- Pending --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clock"></i> Pending Assignments</h5>
    </div>

    @forelse($upcoming_homework as $hw)
        <div class="hw-item">
            <div class="hw-item-head">
                <div class="tpl-card-chips">
                    <span class="tpl-chip is-muted">{{ $hw->subject->name }}</span>
                    <span class="hw-by">by {{ $hw->staff->user->name }}</span>
                </div>
                <span class="tpl-chip is-red"><i class="fas fa-exclamation-circle mr-1"></i> Due {{ $hw->due_date->format('D, d M Y') }}</span>
            </div>

            <h4 class="hw-title">{{ $hw->title }}</h4>
            <p class="hw-desc">{{ $hw->description }}</p>

            @if($hw->file_path || $hw->studyMaterial)
                <div class="hw-attach">
                    <span class="hw-attach-label"><i class="fas fa-paperclip mr-1"></i> Attachments</span>
                    <div class="hw-attach-list">
                        @if($hw->file_path)
                            <a href="{{ \App\Support\Media::url($hw->file_path) }}" target="_blank" rel="noopener" class="btn tpl-btn-ghost">
                                <i class="fas fa-download mr-1"></i> Attached File
                            </a>
                        @endif
                        @if($hw->studyMaterial)
                            <a href="{{ $hw->studyMaterial->type === 'file' ? \App\Support\Media::url($hw->studyMaterial->content) : $hw->studyMaterial->content }}"
                               target="_blank" rel="noopener" class="btn tpl-btn-ghost">
                                <i class="fas fa-external-link-alt mr-1"></i> {{ $hw->studyMaterial->title }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            @php $submission = $submissions->get($hw->id); @endphp

            @if($submission && $submission->evaluated_at)
                <div class="tpl-banner is-success">
                    <i class="fas fa-check-double"></i> <strong>Evaluated</strong>
                    &nbsp;·&nbsp; Marks: <span class="hw-marks">{{ rtrim(rtrim($submission->marks, '0'), '.') }}</span>
                    @if($submission->remarks)
                        <div class="mt-1">Remarks: {{ $submission->remarks }}</div>
                    @endif
                </div>
            @elseif($submission)
                <div class="tpl-banner">
                    <i class="fas fa-check-circle"></i> <strong>Submitted.</strong> Awaiting evaluation from the teacher.
                </div>
            @else
                <div class="hw-submit tpl-form">
                    <form action="{{ route('parent.homework.submit', $hw) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="hw-submit-title"><i class="fas fa-cloud-upload-alt"></i> Submit Your Work</div>

                        <div class="form-group">
                            <div class="custom-file">
                                <input type="file" class="custom-file-input text-truncate" id="customFile_{{ $hw->id }}" name="submission_file" required>
                                <label class="custom-file-label" for="customFile_{{ $hw->id }}">Choose file...</label>
                            </div>
                            <small class="form-text text-muted mt-2"><i class="fas fa-info-circle mr-1"></i> Please upload the completed assignment (PDF, Word, or image).</small>
                        </div>

                        <div class="form-group">
                            <textarea name="description" rows="2" class="form-control" placeholder="Add optional comments for the teacher..."></textarea>
                        </div>

                        <button type="submit" class="btn tpl-btn-primary">
                            <i class="fas fa-paper-plane mr-2"></i> Submit Homework
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @empty
        <div class="tpl-empty">
            <div class="tpl-empty-ico"><i class="fas fa-check-circle"></i></div>
            <div class="tpl-empty-title">All caught up</div>
            <div class="tpl-empty-sub">No pending homework assignments.</div>
        </div>
    @endforelse
</div>

{{-- Past --}}
<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-history"></i> Past Assignments</h5>
    </div>

    <div style="overflow-x:auto">
        <table class="table tpl-table tpl-table-stack">
            <thead>
                <tr>
                    <th>@term('subject')</th>
                    <th>Assignment Title</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th class="text-center">Marks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($past_homework as $hw)
                    @php $submission = $submissions->get($hw->id); @endphp
                    <tr>
                        <td data-th="{{ term('subject') }}"><span class="tpl-chip is-muted">{{ $hw->subject->name }}</span></td>
                        <td class="tpl-cell-primary">
                            {{ $hw->title }}
                            @if($submission && $submission->remarks)
                                <small class="d-block text-muted mt-1">Remarks: {{ $submission->remarks }}</small>
                            @endif
                        </td>
                        <td data-th="Due Date" class="text-nowrap">
                            <i class="far fa-calendar-alt mr-1 text-muted"></i> {{ $hw->due_date->format('d M, Y') }}
                        </td>
                        <td data-th="Status">
                            @if($submission && $submission->evaluated_at)
                                <span class="tpl-chip is-green"><i class="fas fa-check-double mr-1"></i> Evaluated</span>
                            @elseif($submission)
                                <span class="tpl-chip is-blue"><i class="fas fa-check mr-1"></i> Submitted</span>
                            @else
                                <span class="tpl-chip is-red">Not Submitted</span>
                            @endif
                        </td>
                        <td data-th="Marks" class="text-center">
                            @if($submission && $submission->evaluated_at)
                                <span class="hw-marks" style="color: var(--tpl-green);">{{ rtrim(rtrim($submission->marks, '0'), '.') }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="tpl-empty">
                                <div class="tpl-empty-ico"><i class="fas fa-folder-open"></i></div>
                                <div class="tpl-empty-title">No past assignments</div>
                                <div class="tpl-empty-sub">Completed and expired assignments will be listed here.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($past_homework->hasPages())
        <div class="tpl-card-foot justify-content-center">
            {{ $past_homework->links() }}
        </div>
    @endif
</div>
@stop

@push('js')
<script>
    // Bootstrap 4 custom file input: show the chosen filename.
    $(document).on('change', '.custom-file-input', function () {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label')
            .toggleClass('selected', !!fileName)
            .html(fileName || 'Choose file...');
    });
</script>
@endpush
