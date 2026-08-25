@extends('adminlte::page')

@section('title', 'Lead — ' . ($lead->student_name ?: 'Detail'))

@php
    $typeMeta = [
        'note'         => ['fa-sticky-note', '#64748b', 'Note'],
        'call'         => ['fa-phone', '#0ea5e9', 'Call'],
        'whatsapp'     => ['fa-whatsapp', '#22c55e', 'WhatsApp'],
        'sms'          => ['fa-sms', '#6366f1', 'SMS'],
        'email'        => ['fa-envelope', '#f59e0b', 'Email'],
        'visit'        => ['fa-map-marker-alt', '#ec4899', 'Visit'],
        'follow_up'    => ['fa-bell', '#b45309', 'Follow-up'],
        'stage_change' => ['fa-exchange-alt', '#4f46e5', 'Stage change'],
        'entrance'     => ['fa-file-signature', '#f59e0b', 'Entrance test'],
        'counselling'  => ['fa-comments', '#ec4899', 'Counselling'],
        'document'     => ['fa-file-alt', '#8b5cf6', 'Document'],
        'system'       => ['fa-cog', '#94a3b8', 'System'],
    ];
    $docsByReq = $lead->documents->groupBy('lead_document_requirement_id');
    $adhocDocs = $docsByReq->get(null, collect());
    $test = $lead->entranceTest;
    $statusBadge = fn ($s) => match ($s) {
        'verified' => ['#dcfce7', '#15803d', 'Verified'],
        'rejected' => ['#fee2e2', '#b91c1c', 'Rejected'],
        default    => ['#fef3c7', '#b45309', 'Pending'],
    };
@endphp

@section('content')
    @include('school.lead.partials.header', ['activeTab' => ''])
    @include('school.partials._alerts')

    <div class="mb-3">
        <a href="{{ route('school.leads.board') }}" class="btn tpl-btn-ghost btn-sm"><i class="fas fa-arrow-left mr-1"></i> Back to board</a>
    </div>

    {{-- Possible duplicates: shown, never merged. A wrong merge destroys two
         records' history; a wrong warning costs two seconds. --}}
    @if($duplicates['leads']->isNotEmpty() || $duplicates['students']->isNotEmpty())
        <div class="alert alert-warning" style="font-size:.85rem">
            <div style="font-weight:700"><i class="fas fa-clone mr-1"></i> This may be the same family as an existing record</div>
            @foreach($duplicates['leads'] as $dup)
                <div class="mt-1">
                    <i class="fas fa-funnel-dollar text-muted mr-1"></i>
                    <a href="{{ route('school.leads.show', $dup->id) }}">{{ $dup->student_name ?: 'Unnamed lead' }}</a>
                    <span class="text-muted">
                        · {{ optional($dup->schoolClass)->name ?? $dup->class_name ?? 'no class' }}
                        · {{ optional($dup->pipelineStage)->name ?? 'no stage' }}
                        · added {{ optional($dup->created_at)->format('d M Y') }}
                        @if($dup->converted_student_id) · <strong>already admitted</strong> @endif
                    </span>
                </div>
            @endforeach
            @foreach($duplicates['students'] as $student)
                <div class="mt-1">
                    <i class="fas fa-user-graduate text-muted mr-1"></i>
                    <a href="{{ route('school.students.show', $student->id) }}">{{ trim($student->first_name . ' ' . $student->last_name) }}</a>
                    <span class="text-muted">
                        · already a student{{ optional(optional($student->currentSession)->schoolClass)->name ? ' in ' . $student->currentSession->schoolClass->name : '' }}
                        · same mobile number
                    </span>
                </div>
            @endforeach
            <div class="text-muted mt-2" style="font-size:.78rem">Matched on mobile number or email. If this is a sibling, that is expected — link the parent account when you admit.</div>
        </div>
    @endif

    <div class="row">
        {{-- Summary --}}
        <div class="col-lg-4 mb-3">
            <div class="card tpl-card">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <img src="{{ $lead->photo_url }}" alt="" style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:1px solid #e2e8f0" class="mr-3">
                        <div>
                            <h5 class="mb-0" style="font-weight:700">{{ $lead->student_name ?: 'Unnamed lead' }}</h5>
                            @if($lead->pipelineStage)
                                <span style="background:{{ $lead->pipelineStage->color }}20;color:{{ $lead->pipelineStage->color }};font-size:.72rem;font-weight:600;padding:1px 9px;border-radius:20px;display:inline-block;margin-top:3px">{{ $lead->pipelineStage->name }}</span>
                            @endif
                        </div>
                    </div>

                    @if($lead->converted_student_id)
                        <div class="alert alert-success py-2 px-3" style="font-size:.82rem">
                            <i class="fas fa-check-circle mr-1"></i> Converted to student{{ $lead->converted_at ? ' on ' . $lead->converted_at->format('d M Y') : '' }}.
                            <a href="{{ route('school.students.show', $lead->converted_student_id) }}" class="alert-link d-inline-block mt-1"><i class="fas fa-external-link-alt mr-1"></i>Open student profile</a>
                        </div>
                    @elseif(auth()->user()->can('lead.convert'))
                        {{-- Available on every stage: admitting the student is what
                             WINS the lead, so the stage is the outcome of this
                             button, not a precondition for showing it. --}}
                        @if($readiness['ready'] && $lead->school_class_id && $conversion && $conversion['sections']->isNotEmpty())
                            <button type="button" class="btn tpl-btn-primary btn-block mb-1" data-toggle="modal" data-target="#quickAdmitModal"><i class="fas fa-bolt mr-1"></i> Quick Admit</button>
                            <a href="{{ route('school.leads.convert.review', $lead->id) }}" class="btn tpl-btn-ghost btn-sm btn-block mb-2">Review full admission form</a>
                        @else
                            <a href="{{ route('school.leads.convert.review', $lead->id) }}" class="btn tpl-btn-primary btn-block mb-2"><i class="fas fa-user-plus mr-1"></i> Convert to Student</a>
                            @if(!$readiness['ready'])
                                <p class="text-muted mb-2" style="font-size:.75rem"><i class="fas fa-bolt mr-1"></i> Complete the <a href="#tab-application" data-toggle="tab" onclick="$('a[href=\'#tab-application\']').tab('show')">application</a> to admit in one click.</p>
                            @endif
                        @endif
                        @if(optional($lead->pipelineStage)->kind !== 'won')
                            <p class="text-muted mb-2" style="font-size:.75rem"><i class="fas fa-info-circle mr-1"></i> Admitting moves this lead to <strong>{{ optional($wonStage)->name ?? 'Enrolled' }}</strong> automatically.</p>
                        @endif
                        @php($pendingDocs = $lead->documents->where('status', 'pending')->count())
                        @if($pendingDocs)
                            <p class="mb-3" style="font-size:.75rem;color:#b45309"><i class="fas fa-exclamation-triangle mr-1"></i> {{ $pendingDocs }} document(s) still unverified — only verified documents are carried into the student record.</p>
                        @else
                            <div class="mb-3"></div>
                        @endif
                    @endif

                    <dl class="mb-0" style="font-size:.85rem">
                        <div class="d-flex justify-content-between py-1 border-bottom"><dt class="text-muted font-weight-normal">Class</dt><dd class="mb-0 text-right">{{ optional($lead->schoolClass)->name ?? $lead->class_name ?? '—' }}</dd></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><dt class="text-muted font-weight-normal">Parent</dt><dd class="mb-0 text-right">{{ $lead->parent_name ?? '—' }}</dd></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><dt class="text-muted font-weight-normal">Phone</dt><dd class="mb-0 text-right">{{ $lead->phone ?? '—' }}</dd></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><dt class="text-muted font-weight-normal">Email</dt><dd class="mb-0 text-right">{{ $lead->email ?? '—' }}</dd></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><dt class="text-muted font-weight-normal">Source</dt><dd class="mb-0 text-right">{{ optional($lead->leadSource)->name ?? $lead->source ?? '—' }}</dd></div>
                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <dt class="text-muted font-weight-normal">Owner</dt>
                            <dd class="mb-0 text-right">
                                @can('lead.enquiry.manage')
                                    <form action="{{ route('school.leads.assign', $lead->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <select name="assigned_to" class="form-control form-control-sm d-inline-block" style="width:auto;max-width:160px;font-size:.8rem" onchange="this.form.submit()">
                                            <option value="">Unassigned</option>
                                            @foreach($staff as $member)
                                                <option value="{{ $member->id }}" {{ (int)$lead->assigned_to === (int)$member->id ? 'selected' : '' }}>{{ optional($member->user)->name ?? 'Staff #' . $member->id }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    {{ optional(optional($lead->assignedStaff)->user)->name ?? 'Unassigned' }}
                                @endcan
                            </dd>
                        </div>
                        <div class="d-flex justify-content-between py-1"><dt class="text-muted font-weight-normal">Next follow-up</dt><dd class="mb-0 text-right">{{ optional($lead->follow_up_date)->format('d M Y') ?? '—' }}</dd></div>
                    </dl>

                    <a href="{{ route('school.front-office.admission-enquiries.edit', $lead->id) }}" class="btn tpl-btn-ghost btn-sm btn-block mt-3"><i class="fas fa-pen mr-1"></i> Edit enquiry details</a>
                </div>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="col-lg-8">
            <div class="card tpl-card">
                <div class="card-body">
                    <ul class="nav nav-tabs mb-3" id="leadTabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-timeline"><i class="fas fa-stream mr-1"></i> Timeline</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-docs"><i class="fas fa-folder-open mr-1"></i> Documents
                            @php($pending = $lead->documents->where('status','pending')->count())
                            @if($pending)<span class="badge badge-warning">{{ $pending }}</span>@endif
                        </a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-application"><i class="fas fa-clipboard-list mr-1"></i> Application
                            <span class="badge {{ $readiness['ready'] ? 'badge-success' : 'badge-warning' }}">{{ $readiness['pct'] }}%</span>
                        </a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-assess"><i class="fas fa-file-signature mr-1"></i> Entrance &amp; Counselling</a></li>
                    </ul>

                    <div class="tab-content">
                        {{-- TIMELINE --}}
                        <div class="tab-pane fade show active" id="tab-timeline">
                            <form action="{{ route('school.leads.activities.store', $lead->id) }}" method="POST" class="mb-4">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-4">
                                        <label class="small text-muted mb-1">Type</label>
                                        <select name="type" id="activity-type" class="form-control form-control-sm" required>
                                            <option value="note">Note</option><option value="call">Call</option>
                                            <option value="whatsapp">WhatsApp</option><option value="sms">SMS</option>
                                            <option value="email">Email</option><option value="visit">Visit</option>
                                            <option value="follow_up">Follow-up task</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label class="small text-muted mb-1">Outcome <span class="text-muted">(optional)</span></label>
                                        <input type="text" name="outcome" class="form-control form-control-sm" placeholder="e.g. Interested">
                                    </div>
                                    <div class="form-group col-md-4" id="due-wrap" style="display:none">
                                        <label class="small text-muted mb-1">Due date</label>
                                        <input type="date" name="due_at" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <div class="form-group mb-2"><textarea name="body" class="form-control form-control-sm" rows="2" placeholder="What happened / what to do…"></textarea></div>
                                <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-paper-plane mr-1"></i> Add to timeline</button>
                            </form>

                            @forelse($lead->activities as $a)
                                @php($meta = $typeMeta[$a->type] ?? ['fa-circle', '#94a3b8', ucfirst($a->type)])
                                <div class="d-flex mb-3">
                                    <div style="flex:0 0 34px">
                                        <span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;background:{{ $meta[1] }}18;color:{{ $meta[1] }}"><i class="fas {{ $meta[0] }}"></i></span>
                                    </div>
                                    <div style="flex:1 1 auto;border-bottom:1px solid #f1f5f9;padding-bottom:10px">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <span style="font-weight:600;font-size:.85rem;color:#0f172a">{{ $meta[2] }}
                                                @if($a->outcome)<span style="background:#f1f5f9;color:#475569;font-size:.68rem;font-weight:600;padding:1px 7px;border-radius:20px">{{ $a->outcome }}</span>@endif
                                            </span>
                                            <span class="text-muted" style="font-size:.72rem">{{ $a->created_at->diffForHumans() }}</span>
                                        </div>
                                        @if($a->subject)<div style="font-size:.83rem;color:#334155;margin-top:2px">{{ $a->subject }}</div>@endif
                                        @if($a->body)<div style="font-size:.83rem;color:#475569;margin-top:2px;white-space:pre-line">{{ $a->body }}</div>@endif
                                        <div class="d-flex align-items-center mt-1" style="gap:12px">
                                            <span class="text-muted" style="font-size:.72rem"><i class="fas fa-user mr-1"></i>{{ optional($a->user)->name ?? 'System' }}</span>
                                            @if($a->due_at && !$a->completed_at)
                                                <span style="background:#fef3c7;color:#b45309;font-size:.68rem;font-weight:600;padding:1px 7px;border-radius:20px"><i class="fas fa-clock mr-1"></i>Due {{ $a->due_at->format('d M Y') }}</span>
                                                <form action="{{ route('school.leads.activities.complete', [$lead->id, $a->id]) }}" method="POST" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0" style="font-size:.72rem"><i class="fas fa-check mr-1"></i>Mark done</button></form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted text-center py-4" style="font-size:.85rem"><i class="fas fa-inbox mr-1"></i> No activity yet.</p>
                            @endforelse
                        </div>

                        {{-- DOCUMENTS --}}
                        <div class="tab-pane fade" id="tab-docs">
                            @if($requirements->isEmpty() && $lead->documents->isEmpty())
                                <p class="text-muted" style="font-size:.85rem">No document checklist configured. Add requirements under <a href="{{ route('school.leads.settings.index') }}">Sources &amp; Stages</a>, or upload an ad-hoc document below.</p>
                            @endif

                            @foreach($requirements as $req)
                                @php($doc = ($docsByReq->get($req->id) ?? collect())->first())
                                @php($sb = $doc ? $statusBadge($doc->status) : null)
                                <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="font-size:.85rem">
                                    <div>
                                        <i class="fas {{ $doc && $doc->status==='verified' ? 'fa-check-circle text-success' : 'fa-circle-notch text-muted' }} mr-2"></i>
                                        <strong>{{ $req->name }}</strong>
                                        @if($req->is_required)<span class="text-danger" title="Required">*</span>@endif
                                        @if($req->schoolClass)<span class="text-muted" style="font-size:.75rem">· {{ $req->schoolClass->name }}</span>@endif
                                    </div>
                                    <div>
                                        @if($doc)
                                            <span style="background:{{ $sb[0] }};color:{{ $sb[1] }};font-size:.68rem;font-weight:600;padding:2px 8px;border-radius:20px">{{ $sb[2] }}</span>
                                            <a href="{{ $doc->file_url }}" target="_blank" class="btn btn-link btn-sm p-0 ml-2"><i class="fas fa-eye"></i></a>
                                            @if($doc->status !== 'verified')
                                                <form action="{{ route('school.leads.documents.verify', [$lead->id, $doc->id]) }}" method="POST" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0 ml-1 text-success" title="Verify"><i class="fas fa-check"></i></button></form>
                                                <form action="{{ route('school.leads.documents.reject', [$lead->id, $doc->id]) }}" method="POST" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0 ml-1 text-danger" title="Reject"><i class="fas fa-times"></i></button></form>
                                            @endif
                                        @else
                                            <span class="text-muted" style="font-size:.75rem">Not uploaded</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            @foreach($adhocDocs as $doc)
                                @php($sb = $statusBadge($doc->status))
                                <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="font-size:.85rem">
                                    <div><i class="fas fa-file-alt text-muted mr-2"></i>{{ $doc->label }}</div>
                                    <div>
                                        <span style="background:{{ $sb[0] }};color:{{ $sb[1] }};font-size:.68rem;font-weight:600;padding:2px 8px;border-radius:20px">{{ $sb[2] }}</span>
                                        <a href="{{ $doc->file_url }}" target="_blank" class="btn btn-link btn-sm p-0 ml-2"><i class="fas fa-eye"></i></a>
                                        @if($doc->status !== 'verified')
                                            <form action="{{ route('school.leads.documents.verify', [$lead->id, $doc->id]) }}" method="POST" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0 ml-1 text-success" title="Verify"><i class="fas fa-check"></i></button></form>
                                            <form action="{{ route('school.leads.documents.reject', [$lead->id, $doc->id]) }}" method="POST" class="d-inline">@csrf<button class="btn btn-link btn-sm p-0 ml-1 text-danger" title="Reject"><i class="fas fa-times"></i></button></form>
                                        @endif
                                        <form action="{{ route('school.leads.documents.destroy', [$lead->id, $doc->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove this document?')">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 ml-1 text-danger" title="Delete"><i class="fas fa-trash"></i></button></form>
                                    </div>
                                </div>
                            @endforeach

                            <form action="{{ route('school.leads.documents.store', $lead->id) }}" method="POST" enctype="multipart/form-data" class="form-row align-items-end mt-3">
                                @csrf
                                <div class="form-group col-md-4 mb-2">
                                    <label class="small text-muted mb-1">Requirement</label>
                                    <select name="lead_document_requirement_id" class="form-control form-control-sm" onchange="if(this.value){document.getElementById('doc-label').value=this.options[this.selectedIndex].dataset.name||''}">
                                        <option value="">Other / ad-hoc</option>
                                        @foreach($requirements as $req)<option value="{{ $req->id }}" data-name="{{ $req->name }}">{{ $req->name }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-4 mb-2"><label class="small text-muted mb-1">Label</label><input type="text" name="label" id="doc-label" class="form-control form-control-sm" placeholder="Document name" required></div>
                                <div class="form-group col-md-3 mb-2"><label class="small text-muted mb-1">File</label><input type="file" name="file" class="form-control-file form-control-sm" required></div>
                                <div class="form-group col-md-1 mb-2"><button class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-upload"></i></button></div>
                            </form>
                            <p class="text-muted mb-0" style="font-size:.72rem">PDF / JPG / PNG, up to 10 MB. Files are stored privately.</p>
                        </div>

                        {{-- APPLICATION --}}
                        <div class="tab-pane fade" id="tab-application">
                            @include('school.lead.partials.application-tab')
                        </div>

                        {{-- ENTRANCE + COUNSELLING --}}
                        <div class="tab-pane fade" id="tab-assess">
                            <h6 style="font-weight:700" class="mb-2"><i class="fas fa-file-signature mr-1" style="color:#f59e0b"></i> Entrance test</h6>
                            <form action="{{ route('school.leads.entrance.save', $lead->id) }}" method="POST" class="mb-4">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-6 mb-2"><label class="small text-muted mb-1">Scheduled</label><input type="datetime-local" name="scheduled_at" class="form-control form-control-sm" value="{{ optional(optional($test)->scheduled_at)->format('Y-m-d\TH:i') }}"></div>
                                    <div class="form-group col-md-6 mb-2"><label class="small text-muted mb-1">Venue</label><input type="text" name="venue" class="form-control form-control-sm" value="{{ optional($test)->venue }}"></div>
                                    <div class="form-group col-md-3 mb-2"><label class="small text-muted mb-1">Obtained</label><input type="number" step="0.01" name="obtained_marks" class="form-control form-control-sm" value="{{ optional($test)->obtained_marks }}"></div>
                                    <div class="form-group col-md-3 mb-2"><label class="small text-muted mb-1">Max marks</label><input type="number" step="0.01" name="max_marks" class="form-control form-control-sm" value="{{ optional($test)->max_marks }}"></div>
                                    <div class="form-group col-md-3 mb-2"><label class="small text-muted mb-1">Result</label>
                                        <select name="result" class="form-control form-control-sm">
                                            @foreach(['pending'=>'Pending','pass'=>'Pass','fail'=>'Fail','waitlist'=>'Waitlist'] as $k=>$v)<option value="{{ $k }}" {{ optional($test)->result===$k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-3 mb-2 d-flex align-items-end">
                                        @if($test && $test->percentage !== null)<span class="badge badge-info" style="font-size:.8rem">{{ $test->percentage }}%</span>@endif
                                    </div>
                                </div>
                                <input type="text" name="remarks" class="form-control form-control-sm mb-2" placeholder="Remarks (optional)" value="{{ optional($test)->remarks }}">
                                <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save entrance result</button>
                            </form>

                            <hr>
                            <h6 style="font-weight:700" class="mb-2"><i class="fas fa-comments mr-1" style="color:#ec4899"></i> Counselling / interview</h6>
                            <form action="{{ route('school.leads.counselling.store', $lead->id) }}" method="POST">
                                @csrf
                                <div class="form-row">
                                    <div class="form-group col-md-4 mb-2"><label class="small text-muted mb-1">Date</label><input type="datetime-local" name="scheduled_at" class="form-control form-control-sm"></div>
                                    <div class="form-group col-md-4 mb-2"><label class="small text-muted mb-1">Mode</label>
                                        <select name="mode" class="form-control form-control-sm"><option value="in_person">In person</option><option value="online">Online</option><option value="phone">Phone</option></select>
                                    </div>
                                    <div class="form-group col-md-4 mb-2"><label class="small text-muted mb-1">Recommendation</label>
                                        <select name="recommendation" class="form-control form-control-sm"><option value="recommend">Recommend</option><option value="hold">Hold</option><option value="reject">Reject</option></select>
                                    </div>
                                </div>
                                <div class="form-group mb-2"><textarea name="body" class="form-control form-control-sm" rows="2" placeholder="Counselling notes…"></textarea></div>
                                <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Record counselling</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($conversion && $readiness['ready'] && $lead->school_class_id && $conversion['sections']->isNotEmpty())
        @include('school.lead.partials.quick-admit-modal')
    @endif
@stop

@section('js')
<script>
document.getElementById('activity-type').addEventListener('change', function () {
    document.getElementById('due-wrap').style.display = this.value === 'follow_up' ? 'block' : 'none';
});
</script>
@stop
