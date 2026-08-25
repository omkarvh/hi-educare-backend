@extends('adminlte::page')

@section('title', 'Lead Settings')

@php
    $categories = ['walk_in' => 'Walk-in', 'website' => 'Website', 'referral' => 'Referral', 'sibling' => 'Sibling', 'social' => 'Social Media', 'search' => 'Search', 'print' => 'Print', 'event' => 'Event', 'agent' => 'Agent', 'other' => 'Other'];
    $kinds = ['lead' => 'Lead (entry)', 'contact' => 'Contact', 'application' => 'Application', 'documents' => 'Documents', 'entrance' => 'Entrance test', 'counselling' => 'Counselling', 'offer' => 'Offer', 'won' => 'Won (enrolled)', 'lost' => 'Lost'];
    $classes = $classes ?? collect();
    $requirements = $requirements ?? collect();
@endphp

@section('content')
    @include('school.lead.partials.header', ['activeTab' => 'settings'])
    @include('school.partials._alerts')

    <div class="row">
        {{-- Pipeline stages --}}
        <div class="col-lg-7 mb-3">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-1"><i class="fas fa-columns mr-1" style="color:#4f46e5"></i> Pipeline stages</h6>
                    <p class="text-muted mb-3" style="font-size:.8rem">Rename, recolour, activate or add stages. The <strong>kind</strong> is fixed once created — it drives what the module does at that stage (the <em>Won</em> kind unlocks conversion).</p>

                    @foreach($stages as $stage)
                        <form action="{{ route('school.leads.settings.stages.update', $stage->id) }}" method="POST" class="d-flex align-items-center mb-2" style="gap:8px">
                            @csrf @method('PUT')
                            <input type="color" name="color" value="{{ $stage->color ?? '#64748b' }}" style="width:34px;height:34px;border:1px solid #e2e8f0;border-radius:6px;padding:2px">
                            <input type="text" name="name" value="{{ $stage->name }}" class="form-control form-control-sm" style="flex:1 1 auto" required>
                            <span class="lead-badge" style="background:#f1f5f9;color:#475569;font-size:.68rem;font-weight:600;padding:3px 8px;border-radius:6px;white-space:nowrap">{{ $kinds[$stage->kind] ?? $stage->kind }}</span>
                            <label class="mb-0" style="font-size:.75rem;white-space:nowrap"><input type="checkbox" name="is_active" value="1" {{ $stage->is_active ? 'checked' : '' }}> Active</label>
                            <button class="btn tpl-btn-ghost btn-sm" title="Save"><i class="fas fa-save"></i></button>
                    </form>
                    @endforeach

                    <hr>
                    <form action="{{ route('school.leads.settings.stages.store') }}" method="POST" class="form-row align-items-end">
                        @csrf
                        <div class="form-group col-md-5 mb-2"><label class="small text-muted mb-1">New stage name</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Home Visit" required></div>
                        <div class="form-group col-md-4 mb-2"><label class="small text-muted mb-1">Kind</label>
                            <select name="kind" class="form-control form-control-sm" required>
                                @foreach($kinds as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-2 mb-2"><label class="small text-muted mb-1">Colour</label><input type="color" name="color" value="#6366f1" class="form-control form-control-sm" style="height:31px;padding:2px"></div>
                        <div class="form-group col-md-1 mb-2"><button class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-plus"></i></button></div>
                    </form>

                    @if($stages->isNotEmpty())
                        <div class="mt-2">
                            @foreach($stages as $stage)
                                <form action="{{ route('school.leads.settings.stages.destroy', $stage->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete stage “{{ $stage->name }}”? Leads must be moved out first.')">@csrf @method('DELETE')
                                    <button class="btn btn-link btn-sm text-danger p-0 mr-3" style="font-size:.72rem"><i class="fas fa-trash mr-1"></i>{{ $stage->name }}</button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Sources --}}
        <div class="col-lg-5 mb-3">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-1"><i class="fas fa-bullseye mr-1" style="color:#4f46e5"></i> Lead sources</h6>
                    <p class="text-muted mb-3" style="font-size:.8rem">Where leads come from — used for source attribution and funnel analytics.</p>

                    @foreach($sources as $source)
                        <div class="d-flex align-items-center mb-2" style="gap:8px">
                            <form action="{{ route('school.leads.settings.sources.update', $source->id) }}" method="POST" class="d-flex align-items-center" style="gap:8px;flex:1 1 auto">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $source->name }}" class="form-control form-control-sm" style="flex:1 1 auto" required>
                                <select name="category" class="form-control form-control-sm" style="flex:0 0 120px">
                                    @foreach($categories as $c => $label)<option value="{{ $c }}" {{ $source->category === $c ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                                </select>
                                <label class="mb-0" style="font-size:.75rem" title="Active"><input type="checkbox" name="is_active" value="1" {{ $source->is_active ? 'checked' : '' }}></label>
                                <button class="btn tpl-btn-ghost btn-sm" title="Save"><i class="fas fa-save"></i></button>
                            </form>
                            <form action="{{ route('school.leads.settings.sources.destroy', $source->id) }}" method="POST" onsubmit="return confirm('Delete this source?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-link btn-sm text-danger p-0" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    @endforeach

                    <hr>
                    <form action="{{ route('school.leads.settings.sources.store') }}" method="POST" class="form-row align-items-end">
                        @csrf
                        <div class="form-group col-7 mb-2"><label class="small text-muted mb-1">New source</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Instagram Ads" required></div>
                        <div class="form-group col-4 mb-2"><label class="small text-muted mb-1">Category</label>
                            <select name="category" class="form-control form-control-sm">@foreach($categories as $c => $label)<option value="{{ $c }}">{{ $label }}</option>@endforeach</select>
                        </div>
                        <div class="form-group col-1 mb-2"><button class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-plus"></i></button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Required documents checklist --}}
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-1"><i class="fas fa-folder-open mr-1" style="color:#4f46e5"></i> Required documents</h6>
                    <p class="text-muted mb-3" style="font-size:.8rem">The checklist applicants must submit. Leave <strong>Class</strong> as "All classes" to require it everywhere, or scope it to one class (e.g. a previous-year marksheet for Class&nbsp;11).</p>

                    @foreach($requirements as $req)
                        <div class="d-flex align-items-center mb-2" style="gap:8px">
                            <form action="{{ route('school.leads.settings.requirements.update', $req->id) }}" method="POST" class="d-flex align-items-center" style="gap:8px;flex:1 1 auto">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $req->name }}" class="form-control form-control-sm" style="flex:1 1 auto" required>
                                <select name="school_class_id" class="form-control form-control-sm" style="flex:0 0 160px">
                                    <option value="">All classes</option>
                                    @foreach($classes as $c)<option value="{{ $c->id }}" {{ $req->school_class_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                                </select>
                                <label class="mb-0" style="font-size:.75rem;white-space:nowrap" title="Required"><input type="checkbox" name="is_required" value="1" {{ $req->is_required ? 'checked' : '' }}> Req.</label>
                                <label class="mb-0" style="font-size:.75rem;white-space:nowrap" title="Active"><input type="checkbox" name="is_active" value="1" {{ $req->is_active ? 'checked' : '' }}> Active</label>
                                <button class="btn tpl-btn-ghost btn-sm" title="Save"><i class="fas fa-save"></i></button>
                            </form>
                            <form action="{{ route('school.leads.settings.requirements.destroy', $req->id) }}" method="POST" onsubmit="return confirm('Delete this requirement?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-link btn-sm text-danger p-0" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    @endforeach

                    <hr>
                    <form action="{{ route('school.leads.settings.requirements.store') }}" method="POST" class="form-row align-items-end">
                        @csrf
                        <div class="form-group col-md-5 mb-2"><label class="small text-muted mb-1">New document</label><input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Birth Certificate" required></div>
                        <div class="form-group col-md-4 mb-2"><label class="small text-muted mb-1">Class</label>
                            <select name="school_class_id" class="form-control form-control-sm"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                        </div>
                        <div class="form-group col-md-2 mb-2"><label class="mb-0 mt-4" style="font-size:.8rem"><input type="checkbox" name="is_required" value="1" checked> Required</label></div>
                        <div class="form-group col-md-1 mb-2"><button class="btn tpl-btn-primary btn-sm btn-block"><i class="fas fa-plus"></i></button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- What happens when a lead becomes a student --}}
    <div class="row">
        <div class="col-12">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-1"><i class="fas fa-exchange-alt mr-1" style="color:#4f46e5"></i> Conversion</h6>
                    <form action="{{ route('school.leads.settings.conversion.save') }}" method="POST">
                        @csrf
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="lead_post_admission_fee" id="lead_post_admission_fee" value="1" {{ auth()->user()->school->lead_post_admission_fee ? 'checked' : '' }}>
                            <label class="form-check-label" for="lead_post_admission_fee" style="font-size:.86rem">
                                Post the paid admission fee to the student's fee ledger on conversion
                            </label>
                        </div>
                        <p class="text-muted mt-1" style="font-size:.8rem">
                            Only applies to applications whose fee is <strong>Verified</strong> — a real receipt is created and it appears in your collection reports.
                            Leave this off if you account for admission fees outside the fee ledger.
                        </p>
                        <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Which application fields the applicant fills in themselves --}}
    <div class="row">
        <div class="col-12">
            <div class="card tpl-card">
                <div class="card-body">
                    <h6 style="font-weight:700" class="mb-1"><i class="fas fa-clipboard-list mr-1" style="color:#4f46e5"></i> Application form (what parents see)</h6>
                    <p class="text-muted" style="font-size:.82rem">
                        These are the fields on the <a href="{{ route('public.admission.complete', auth()->user()->school->slug) }}" target="_blank">self-service application page</a> you send to applicants.
                        Unticking a field only hides it from parents — your staff can still fill it in on the lead.
                        <strong>Required</strong> means the parent cannot submit without it, which is not the same as the
                        <span class="text-danger">*</span> fields, which are the ones needed before the child can be admitted.
                    </p>

                    <form action="{{ route('school.leads.settings.application-fields.save') }}" method="POST">
                        @csrf
                        <div class="row">
                            @foreach($appSections as $sectionKey => $section)
                                <div class="col-lg-6 mb-3">
                                    <div style="font-weight:600;font-size:.85rem;color:#0f172a;border-bottom:1px solid #e2e8f0;padding-bottom:5px;margin-bottom:8px">
                                        <i class="fas {{ $section['icon'] }} mr-1" style="color:#6366f1"></i> {{ $section['label'] }}
                                    </div>
                                    @foreach($section['fields'] as $key => $field)
                                        @php($override = $appOverrides->get($key))
                                        @php($shown = $override ? (bool) $override->show_on_public : ($field['public'] ?? true))
                                        <div class="d-flex align-items-center justify-content-between py-1" style="font-size:.82rem">
                                            <label class="mb-0" style="font-weight:400;cursor:pointer">
                                                <input type="checkbox" name="show[{{ $key }}]" value="1" {{ $shown ? 'checked' : '' }}>
                                                <span class="ml-1">{{ $field['label'] }}</span>
                                                @if($field['required'] ?? false)<span class="text-danger" title="Needed before this child can be admitted">*</span>@endif
                                            </label>
                                            <label class="mb-0 text-muted" style="font-weight:400;cursor:pointer;font-size:.75rem">
                                                <input type="checkbox" name="required[{{ $key }}]" value="1" {{ $override && $override->is_required ? 'checked' : '' }}>
                                                <span class="ml-1">Required</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save application form</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop
