@extends('adminlte::page')

@section('title', 'Add Notice')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Add New Notice</h3>
    <small class="text-muted">Publish an announcement to the whole school, a group, or one class</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.notices.store') }}" method="POST">
    @csrf
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-bullhorn"></i> Notice Details</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                               value="{{ old('title') }}" placeholder="e.g., Annual Day rehearsal schedule" required>
                        @error('title') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    {{-- Audience Selection --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Send To <span class="text-danger">*</span></label>
                                <select name="recipient_type" id="recipient_type" class="form-control @error('recipient_type') is-invalid @enderror" required>
                                    <option value="all" @selected(old('recipient_type') === 'all')>All (Entire School)</option>
                                    <option value="staff" @selected(old('recipient_type') === 'staff')>All Staff</option>
                                    <option value="parents" @selected(old('recipient_type') === 'parents')>All Parents</option>
                                    <option value="class" @selected(old('recipient_type') === 'class')>A Specific Class</option>
                                </select>
                                @error('recipient_type') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="col-md-6" id="class_selector_div" style="display: {{ old('recipient_type') === 'class' ? 'block' : 'none' }};">
                            <div class="form-group">
                                <label>Select Class <span class="text-danger">*</span></label>
                                <select name="class_id" id="class_id" class="form-control @error('class_id') is-invalid @enderror">
                                    <option value="">-- Select Class --</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                                @error('class_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Content <span class="text-danger">*</span></label>
                        <textarea name="content" id="notice_editor" class="form-control" rows="10" required>{{ old('content') }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Publish Date <span class="text-danger">*</span></label>
                                <input type="date" name="published_at" class="form-control"
                                       value="{{ old('published_at', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Priority</label>
                                <select name="priority" class="form-control">
                                    <option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option>
                                    <option value="high" @selected(old('priority') === 'high')>High</option>
                                    <option value="urgent" @selected(old('priority') === 'urgent')>Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" id="popup_expiry_div" style="display: {{ old('is_popup') ? 'block' : 'none' }};">
                            <div class="form-group">
                                <label>Popup Expires On <span class="text-muted">(optional)</span></label>
                                <input type="date" name="popup_expires_at" class="form-control" value="{{ old('popup_expires_at') }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label>App Popup Alert</label>
                        <div class="d-flex align-items-center" style="gap:10px;">
                            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" id="is_popup" name="is_popup" value="1" @checked(old('is_popup'))>
                                <span class="slider"></span>
                            </label>
                            <label for="is_popup" class="mb-0 font-weight-normal" style="cursor:pointer;">
                                Show as launch &ldquo;News Alert&rdquo; popup in the app
                            </label>
                        </div>
                    </div>

                    @include('components.social-post-checkboxes')
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.notices.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-paper-plane mr-1"></i> Publish Notice</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><div class="tpl-ico is-violet"><i class="fas fa-lightbulb"></i></div> Who sees this notice</div>
                    <ul class="tpl-tips">
                        <li><strong>Entire School</strong> &mdash; everyone, staff and parents alike.</li>
                        <li><strong>All Staff</strong> or <strong>All Parents</strong> &mdash; one side only; handy for internal circulars.</li>
                        <li><strong>A Specific Class</strong> &mdash; only that class&rsquo;s parents. Teachers see notices for the classes they are allotted.</li>
                        <li><strong>Popup alert</strong> &mdash; the notice also opens as a &ldquo;News Alert&rdquo; when the app launches, until the expiry date you set.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
    <link href="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.css') }}" rel="stylesheet">
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdn-jsdelivr-net-summernote-bs4.min.js') }}"></script>
<script>
    $(document).ready(function() {
        $('#notice_editor').summernote({ height: 250 });

        // Class picker only applies to the "specific class" audience.
        $('#recipient_type').change(function() {
            if ($(this).val() === 'class') {
                $('#class_selector_div').show();
                $('#class_id').prop('required', true);
            } else {
                $('#class_selector_div').hide();
                $('#class_id').prop('required', false);
            }
        }).trigger('change');

        // Show the optional popup-expiry field only when "popup alert" is on.
        $('#is_popup').change(function() {
            $('#popup_expiry_div').toggle($(this).is(':checked'));
        });
    });
</script>
@stop
