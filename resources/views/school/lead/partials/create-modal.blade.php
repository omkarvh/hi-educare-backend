{{-- In-module quick-create. Needs $sources, $classes, $staff in scope. --}}
<div class="modal fade" id="newLeadModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route('school.leads.store') }}" method="POST">
                @csrf
                <div class="modal-header" style="background:#4f46e5;color:#fff">
                    <h5 class="modal-title"><i class="fas fa-user-plus mr-2"></i> New Lead</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @if($errors->any())
                        <div class="alert alert-danger py-2 px-3" style="font-size:.82rem"><ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                    @endif
                    <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Student name <span class="text-danger">*</span></label>
                            <input type="text" name="student_name" value="{{ old('student_name') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">@term('class') of interest <span class="text-danger">*</span></label>
                            @if($classes->isNotEmpty())
                                <select name="school_class_id" class="form-control form-control-sm" required>
                                    <option value="">Select @term('class')</option>
                                    @foreach($classes as $class)<option value="{{ $class->id }}" {{ old('school_class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>@endforeach
                                </select>
                            @else
                                <input type="text" name="class_name" value="{{ old('class_name') }}" class="form-control form-control-sm" required>
                            @endif
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Parent name <span class="text-danger">*</span></label>
                            <input type="text" name="parent_name" value="{{ old('parent_name') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Phone <span class="text-danger">*</span></label>
                            <input type="text" name="phone" value="{{ old('phone') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-sm">
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Source</label>
                            <select name="admission_source_id" class="form-control form-control-sm">
                                <option value="">Select source</option>
                                @foreach($sources as $source)<option value="{{ $source->id }}" {{ old('admission_source_id') == $source->id ? 'selected' : '' }}>{{ $source->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Assign to</label>
                            <select name="assigned_to" class="form-control form-control-sm">
                                <option value="">Unassigned</option>
                                @foreach($staff as $member)<option value="{{ $member->id }}" {{ old('assigned_to') == $member->id ? 'selected' : '' }}>{{ optional($member->user)->name ?? 'Staff #' . $member->id }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Next follow-up</label>
                            <input type="date" name="follow_up_date" value="{{ old('follow_up_date') }}" class="form-control form-control-sm">
                        </div>
                        <div class="form-group col-12 mb-0">
                            <label class="small text-muted mb-1">Notes</label>
                            <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Anything worth remembering…">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn tpl-btn-ghost btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Create lead</button>
                </div>
            </form>
        </div>
    </div>
</div>
