@extends('adminlte::page')

@section('title', 'PTM — Follow-ups')

@section('content_header')@stop

@php
    $statusBadge = ['open'=>'warning','in_progress'=>'info','done'=>'success','cancelled'=>'secondary'];
@endphp

@section('content')
@include('school.ptm.partials.header', ['activeTab' => 'followups'])

@if(session('success'))<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row mb-2">
    @foreach(['open'=>'Open','in_progress'=>'In progress','done'=>'Done','cancelled'=>'Cancelled'] as $k=>$label)
        <div class="col-6 col-md-3 mb-2">
            <div class="card text-center shadow-sm mb-0">
                <div class="card-body py-3">
                    <div style="font-size:1.6rem;font-weight:800;color:#0f172a;">{{ $counts[$k] ?? 0 }}</div>
                    <div class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">{{ $label }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <form method="GET" class="form-inline">
            <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['open','in_progress','done','cancelled'] as $s)
                    <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                @endforeach
            </select>
        </form>
        <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#newFollowup"><i class="fas fa-plus mr-1"></i> New follow-up</button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;letter-spacing:.4px;">
                    <tr><th class="pl-3">Student</th><th>Meeting</th><th>Action plan</th><th>Assignee</th><th>Due</th><th>Status</th><th class="text-right pr-3">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse($followups as $f)
                        <tr>
                            <td class="pl-3" style="font-weight:600;color:#0f172a;">{{ trim(($f->student->first_name ?? '').' '.($f->student->last_name ?? '')) ?: '—' }}</td>
                            <td style="font-size:0.82rem;">{{ $f->meeting->title ?? '—' }}</td>
                            <td style="font-size:0.85rem;max-width:280px;">{{ \Illuminate\Support\Str::limit($f->action_plan, 90) }}</td>
                            <td style="font-size:0.82rem;">{{ $f->assignee->user->name ?? '—' }}</td>
                            <td style="font-size:0.82rem;">{{ $f->due_date ? $f->due_date->format('d M Y') : '—' }}</td>
                            <td><span class="badge badge-{{ $statusBadge[$f->status] ?? 'secondary' }}">{{ ucfirst(str_replace('_',' ',$f->status)) }}</span></td>
                            <td class="text-right pr-3">
                                <button class="btn btn-xs btn-outline-primary edit-fu"
                                    data-id="{{ $f->id }}" data-action="{{ e($f->action_plan) }}" data-status="{{ $f->status }}"
                                    data-assignee="{{ $f->assigned_to }}" data-due="{{ optional($f->due_date)->format('Y-m-d') }}"><i class="fas fa-edit"></i></button>
                                <form action="{{ route('school.ptm.followups.destroy', $f) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this follow-up?');">
                                    @csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-clipboard-check fa-2x d-block mb-2" style="opacity:.25;"></i>No follow-ups yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($followups->hasPages())<div class="card-footer bg-white">{{ $followups->links() }}</div>@endif
</div>

{{-- New follow-up modal --}}
<div class="modal fade" id="newFollowup" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form action="{{ route('school.ptm.followups.store') }}" method="POST">
        @csrf
        <div class="modal-header"><h5 class="modal-title">New Follow-up</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">
            <div class="form-group">
                <label>Meeting</label>
                <select name="ptm_meeting_id" id="fu_meeting" class="form-control" required>
                    <option value="">-- Select meeting --</option>
                    @foreach($meetings as $m)<option value="{{ $m->id }}">{{ $m->title }} ({{ $m->meeting_date?->format('d M Y') }})</option>@endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Student</label>
                <select name="student_id" id="fu_student" class="form-control" required><option value="">-- Select meeting first --</option></select>
            </div>
            <div class="form-group"><label>Action plan</label><textarea name="action_plan" rows="3" class="form-control" required></textarea></div>
            <div class="form-row">
                <div class="col form-group"><label>Assign to</label>
                    <select name="assigned_to" class="form-control"><option value="">-- Unassigned --</option>
                        @foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->user->name ?? ('Staff #'.$s->id) }}</option>@endforeach
                    </select>
                </div>
                <div class="col form-group"><label>Due date</label><input type="date" name="due_date" class="form-control"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Create</button></div>
    </form>
</div></div></div>

{{-- Edit follow-up modal (populated via JS) --}}
<div class="modal fade" id="editFollowup" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form id="editFollowupForm" method="POST">
        @csrf @method('PUT')
        <div class="modal-header"><h5 class="modal-title">Edit Follow-up</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">
            <div class="form-group"><label>Action plan</label><textarea name="action_plan" id="edit_action" rows="3" class="form-control" required></textarea></div>
            <div class="form-row">
                <div class="col form-group"><label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        @foreach(['open','in_progress','done','cancelled'] as $s)<option value="{{ $s }}">{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach
                    </select>
                </div>
                <div class="col form-group"><label>Due date</label><input type="date" name="due_date" id="edit_due" class="form-control"></div>
            </div>
            <div class="form-group"><label>Assign to</label>
                <select name="assigned_to" id="edit_assignee" class="form-control"><option value="">-- Unassigned --</option>
                    @foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->user->name ?? ('Staff #'.$s->id) }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
    </form>
</div></div></div>
@stop

@push('js')
<script>
$(function () {
    $('#fu_meeting').on('change', function () {
        var id = $(this).val(), $s = $('#fu_student').empty().append('<option value="">Loading…</option>');
        if (!id) { $s.empty().append('<option value="">-- Select meeting first --</option>'); return; }
        $.getJSON('{{ route('school.ptm.followups.roster') }}', { meeting_id: id }, function (data) {
            $s.empty().append('<option value="">-- Select student --</option>');
            data.forEach(function (st) { $s.append('<option value="' + st.id + '">' + st.name + '</option>'); });
        });
    });

    $('.edit-fu').on('click', function () {
        var d = $(this).data();
        $('#editFollowupForm').attr('action', '{{ url('school/ptm/followups') }}/' + d.id);
        $('#edit_action').val(d.action);
        $('#edit_status').val(d.status);
        $('#edit_due').val(d.due || '');
        $('#edit_assignee').val(d.assignee || '');
        $('#editFollowup').modal('show');
    });
});
</script>
@endpush
