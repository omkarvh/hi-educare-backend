@extends('adminlte::page')

@section('title', 'Parent Profile')

@section('plugins.Select2', true)

@section('content_header')
<div class="d-flex flex-wrap align-items-start justify-content-between tpl-page-head">
    <div>
        <h3 class="mb-1">Parent Profile</h3>
        <small class="text-muted">{{ $parent->name ?: 'Unnamed parent' }} &middot; {{ $parent->email }}</small>
    </div>
    <div class="d-flex align-items-center mt-2 mt-md-0" style="gap:8px;">
        <a href="{{ route('school.parents.index') }}" class="btn tpl-btn-ghost">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
        <a href="{{ route('school.parents.edit', $parent->id) }}" class="btn tpl-btn-primary">
            <i class="fas fa-pen mr-1"></i> Edit
        </a>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

@if(session('generated_credentials'))
<div class="alert alert-warning alert-dismissible bg-warning border-0">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
    <h5><i class="icon fas fa-key"></i> Credentials generated</h5>
    <p class="mb-2">Copy these now — for security they are not stored.</p>
    <ul class="mb-0">
        @foreach(session('generated_credentials') as $type => $creds)
        <li><strong>{{ ucfirst($type) }} login:</strong> User: <code>{{ $creds['username'] }}</code> &middot; Pass: <code>{{ $creds['password'] }}</code></li>
        @endforeach
    </ul>
</div>
@endif

<div class="row">
    {{-- Account card --}}
    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover pm-account">
            <div class="tpl-card-body text-center">
                @php $parentPhoto = \App\Support\Media::url($representative?->father_photo ?: $representative?->mother_photo); @endphp
                @if($parentPhoto)
                    <img src="{{ $parentPhoto }}" alt="{{ $parent->name }}" class="pm-avatar-lg pm-avatar-lg-img">
                @else
                    <div class="pm-avatar-lg">{{ strtoupper(substr($parent->name ?: 'P', 0, 1)) }}</div>
                @endif
                <h4 class="pm-account-name">{{ $parent->name ?: '—' }}</h4>
                <span class="tpl-chip is-violet"><i class="fas fa-user-friends mr-1"></i> Parent account</span>

                <dl class="pm-meta">
                    <div>
                        <dt>Login / Username</dt>
                        <dd class="text-break">{{ $parent->email }}</dd>
                    </div>
                    <div>
                        <dt>Children linked</dt>
                        <dd>{{ $children->count() }}</dd>
                    </div>
                    <div>
                        <dt>Account created</dt>
                        <dd>{{ optional($parent->created_at)->format('d M, Y') ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="pm-account-actions">
                    <form action="{{ route('school.parents.reset-password', $parent->id) }}" method="POST" class="m-0"
                          onsubmit="return confirm('Reset this parent\'s password? A new one will be shown once.');">
                        @csrf
                        <button type="submit" class="btn tpl-btn-ghost btn-block">
                            <i class="fas fa-key mr-1"></i> Reset Password
                        </button>
                    </form>

                    @if($children->isEmpty())
                        <form action="{{ route('school.parents.destroy', $parent->id) }}" method="POST" class="m-0 mt-2"
                              onsubmit="return confirm('Delete this parent account? This cannot be undone.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn tpl-btn-ghost btn-block text-danger">
                                <i class="fas fa-trash mr-1"></i> Delete Account
                            </button>
                        </form>
                    @else
                        <p class="pm-delete-note">
                            <i class="fas fa-lock mr-1"></i> Re-link the linked
                            {{ \Illuminate\Support\Str::plural('child', $children->count()) }} before this account can be deleted.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Contact details + linked children --}}
    <div class="col-lg-8 mb-3">
        {{-- Parent & guardian contact (denormalized from the child records) --}}
        <div class="tpl-card no-hover mb-3">
            <div class="tpl-card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="mb-0"><i class="fas fa-address-book text-muted mr-1"></i> Contact Details</h5>
                    <a href="{{ route('school.parents.edit', $parent->id) }}" class="tpl-chip is-muted" style="text-decoration:none;">
                        <i class="fas fa-pen mr-1"></i> Edit
                    </a>
                </div>

                @php
                    $r = $representative;
                    $phone = $r?->father_phone ?: ($r?->guardian_phone ?: $r?->mother_phone);
                    $email = $r?->parent_email ?: null;
                @endphp

                @if($r)
                    <div class="pm-detail-grid">
                        <div class="pm-detail"><dt>Primary Mobile</dt><dd>{{ $phone ?: '—' }}</dd></div>
                        <div class="pm-detail"><dt>Email</dt><dd class="text-break">{{ $email ?: '—' }}</dd></div>

                        <div class="pm-detail"><dt>Father's Name</dt><dd>{{ $r->father_name ?: '—' }}</dd></div>
                        <div class="pm-detail"><dt>Father's Mobile</dt><dd>{{ $r->father_phone ?: '—' }}</dd></div>
                        <div class="pm-detail"><dt>Father's Occupation</dt><dd>{{ $r->father_occupation ?: '—' }}</dd></div>

                        <div class="pm-detail"><dt>Mother's Name</dt><dd>{{ $r->mother_name ?: '—' }}</dd></div>
                        <div class="pm-detail"><dt>Mother's Mobile</dt><dd>{{ $r->mother_phone ?: '—' }}</dd></div>
                        <div class="pm-detail"><dt>Mother's Occupation</dt><dd>{{ $r->mother_occupation ?: '—' }}</dd></div>

                        @if($r->guardian_name || $r->guardian_relation)
                            <div class="pm-detail"><dt>Guardian</dt><dd>{{ $r->guardian_name ?: '—' }}{{ $r->guardian_relation ? ' ('.$r->guardian_relation.')' : '' }}</dd></div>
                            <div class="pm-detail"><dt>Guardian Mobile</dt><dd>{{ $r->guardian_phone ?: '—' }}</dd></div>
                        @endif

                        <div class="pm-detail pm-detail-wide"><dt>Address</dt><dd>{{ $r->guardian_address ?: ($r->current_address ?: '—') }}</dd></div>
                    </div>
                    <p class="pm-detail-hint"><i class="fas fa-info-circle mr-1"></i> These details are shared across all linked children. Use <strong>Edit</strong> to change them everywhere at once.</p>
                @else
                    <div class="pm-empty">
                        <i class="fas fa-address-book"></i>
                        <p class="mb-0">Contact details appear once a child is linked — they live on the student record.</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Linked children --}}
        <div class="tpl-card no-hover">
            <div class="tpl-card-body">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="mb-0"><i class="fas fa-child text-muted mr-1"></i> Linked Children
                        <span class="tpl-chip is-muted ml-1">{{ $children->count() }}</span>
                    </h5>
                    <button type="button" class="btn tpl-btn-ghost btn-sm" data-toggle="modal" data-target="#attachChildModal">
                        <i class="fas fa-link mr-1"></i> Link a child
                    </button>
                </div>

                @forelse($children as $child)
                    @php
                        $cls = $child->currentSession?->schoolClass?->name;
                        $sec = $child->currentSession?->section?->name;
                        $statusMap = [
                            'active' => 'is-green', 'inactive' => 'is-amber',
                            'left' => 'is-muted', 'passed_out' => 'is-blue',
                        ];
                        $statusChip = $statusMap[$child->status] ?? 'is-muted';
                    @endphp
                    <div class="pm-child">
                        <img src="{{ $child->photo_url }}" alt="" class="pm-child-photo">
                        <div class="pm-child-body">
                            <a href="{{ route('school.students.show', $child->id) }}" class="pm-child-name">
                                {{ $child->full_name }}
                            </a>
                            <div class="pm-child-sub">
                                <span>{{ $child->admission_no }}</span>
                                @if($cls)<span>&middot; {{ $cls }}{{ $sec ? ' — ' . $sec : '' }}</span>@endif
                            </div>
                        </div>
                        <span class="tpl-chip {{ $statusChip }}">{{ ucfirst(str_replace('_', ' ', $child->status)) }}</span>
                        <button type="button" class="tpl-icon-btn ml-2 js-move-child" title="Move to another parent"
                                data-student-id="{{ $child->id }}" data-student-name="{{ $child->full_name }}">
                            <i class="fas fa-exchange-alt"></i>
                        </button>
                        <a href="{{ route('school.students.show', $child->id) }}" class="tpl-icon-btn" title="Open student profile">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                @empty
                    <div class="pm-empty">
                        <i class="fas fa-user-slash"></i>
                        <p class="mb-0">No children are linked to this parent account yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Attach existing student modal --}}
<div class="modal fade" id="attachChildModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form action="{{ route('school.parents.attach-student', $parent->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-link mr-1"></i> Link a child to {{ $parent->name }}</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-2">
                        <label>Find a student</label>
                        <select name="student_id" id="attach_student_select" class="form-control" style="width:100%" required></select>
                    </div>
                    <p class="text-muted mb-0" style="font-size:.82rem;">
                        <i class="fas fa-info-circle mr-1"></i>
                        The student is <strong>moved</strong> to this parent and its family contact details are synced to match.
                        If their previous parent is then left with no children, that account is noted so you can delete it.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-link mr-1"></i> Link Child</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Move child to another parent modal --}}
<div class="modal fade" id="moveChildModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form action="{{ route('school.parents.move-child', $parent->id) }}" method="POST">
            @csrf
            <input type="hidden" name="student_id" id="move_student_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt mr-1"></i> Move <span id="move_student_name">child</span></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="d-block">Move to</label>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="mv_existing" name="target_type" value="existing" class="custom-control-input" checked>
                            <label class="custom-control-label" for="mv_existing">An existing parent</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="mv_new" name="target_type" value="new" class="custom-control-input">
                            <label class="custom-control-label" for="mv_new">A new parent</label>
                        </div>
                    </div>

                    <div id="mv_existing_wrap" class="form-group">
                        <label>Choose parent</label>
                        <select name="target_parent_id" id="move_target_select" class="form-control" style="width:100%"></select>
                    </div>

                    <div id="mv_new_wrap" style="display:none;">
                        <div class="form-group">
                            <label>Parent Name</label>
                            <input type="text" name="name" id="mv_new_name" class="form-control" placeholder="e.g. Rajesh Singh">
                        </div>
                        <div class="form-group">
                            <label>Login Username / Email</label>
                            <input type="text" name="email" id="mv_new_email" class="form-control" placeholder="unique in your school">
                        </div>
                        <div class="form-group mb-0">
                            <label>Mobile Number</label>
                            <input type="text" name="phone" id="mv_new_phone" class="form-control" placeholder="sets the initial password">
                        </div>
                    </div>

                    <p class="text-muted mb-0 mt-2" style="font-size:.82rem;">
                        <i class="fas fa-info-circle mr-1"></i>
                        The child keeps all its records (fees, marks, attendance); only which parent sees it changes.
                        Its family contact details are synced to the destination.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-exchange-alt mr-1"></i> Move Child</button>
                </div>
            </div>
        </form>
    </div>
</div>
@stop

@section('css')
<style>
    .pm-avatar-lg {
        width:74px; height:74px; border-radius:50%; margin:0 auto 12px;
        display:flex; align-items:center; justify-content:center;
        background:var(--tpl-primary-soft); color:var(--tpl-primary);
        font-weight:700; font-size:1.8rem;
    }
    .pm-avatar-lg-img { object-fit:cover; border:3px solid #fff; box-shadow:0 2px 6px rgba(0,0,0,.15); }
    .pm-account-name { font-weight:600; color:var(--tpl-text); margin-bottom:8px; }
    .pm-meta { text-align:left; margin-top:18px; margin-bottom:0; }
    .pm-meta > div { padding:10px 0; border-top:1px solid var(--tpl-divider); }
    .pm-meta dt { font-size:.72rem; text-transform:uppercase; letter-spacing:.5px; color:var(--tpl-text-3); font-weight:600; margin-bottom:2px; }
    .pm-meta dd { margin:0; font-weight:600; color:var(--tpl-text); }
    .pm-account-actions { margin-top:16px; padding-top:16px; border-top:1px solid var(--tpl-divider); }
    .pm-delete-note { font-size:.78rem; color:var(--tpl-text-3); margin:10px 0 0; }

    .pm-detail-grid { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:14px 18px; }
    .pm-detail dt { font-size:.7rem; text-transform:uppercase; letter-spacing:.5px; color:var(--tpl-text-3); font-weight:600; margin-bottom:3px; }
    .pm-detail dd { margin:0; font-weight:600; color:var(--tpl-text); font-size:.9rem; }
    .pm-detail-wide { grid-column:1 / -1; }
    .pm-detail-hint { font-size:.76rem; color:var(--tpl-text-3); margin:16px 0 0; padding-top:12px; border-top:1px solid var(--tpl-divider); }
    @media (max-width: 575.98px) { .pm-detail-grid { grid-template-columns:repeat(2, minmax(0,1fr)); } }

    .pm-child {
        display:flex; align-items:center; gap:12px;
        padding:10px 12px; border:1px solid var(--tpl-border); border-radius:10px;
        margin-bottom:10px; transition:border-color .15s ease, box-shadow .15s ease;
    }
    .pm-child:hover { border-color:var(--tpl-primary-border); box-shadow:var(--tpl-card-shadow); }
    .pm-child-photo { width:44px; height:44px; border-radius:50%; object-fit:cover; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,.1); }
    .pm-child-body { flex:1; min-width:0; }
    .pm-child-name { font-weight:600; color:var(--tpl-text); display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .pm-child-sub { font-size:.8rem; color:var(--tpl-text-3); }
    .pm-empty { text-align:center; padding:34px 12px; color:var(--tpl-text-3); }
    .pm-empty i { font-size:1.8rem; margin-bottom:10px; display:block; opacity:.6; }
</style>
@stop

@section('js')
<script>
$(function () {
    // Attach-child picker (search students in this school).
    $('#attach_student_select').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: 'Search by student name or admission no…',
        dropdownParent: $('#attachChildModal'),
        ajax: {
            url: '{{ route('school.parents.search-students') }}',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term }),
            processResults: data => ({ results: data.results }),
            cache: true
        },
        minimumInputLength: 1
    });

    // Move-child: destination existing-parent picker.
    $('#move_target_select').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: "Search by parent name, username or phone…",
        dropdownParent: $('#moveChildModal'),
        ajax: {
            url: '{{ route('school.parents.search') }}',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term }),
            processResults: data => ({ results: data.results }),
            cache: true
        },
        minimumInputLength: 1
    });

    // Open the move modal seeded with the chosen child.
    $('.js-move-child').on('click', function () {
        $('#move_student_id').val($(this).data('student-id'));
        $('#move_student_name').text($(this).data('student-name'));
        $('#moveChildModal').modal('show');
    });

    // Toggle existing vs new destination.
    $('input[name="target_type"]').on('change', function () {
        if (this.value === 'new') {
            $('#mv_existing_wrap').hide();
            $('#mv_new_wrap').show();
        } else {
            $('#mv_new_wrap').hide();
            $('#mv_existing_wrap').show();
        }
    });
});
</script>
@stop
