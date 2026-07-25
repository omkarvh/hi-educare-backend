@extends('adminlte::page')

@section('title', 'Edit Notice')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Edit Notice</h3>
    <small class="text-muted">{{ $notice->title }}</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.notices.update', $notice->id) }}" method="POST">
    @csrf
    @method('PUT')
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
                               value="{{ old('title', $notice->title) }}" required>
                        @error('title') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    {{-- Audience: update() validates recipient_type as required, so these
                         must be submitted or the save fails. --}}
                    @php $currentType = old('recipient_type', $notice->recipient_type); @endphp
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Send To <span class="text-danger">*</span></label>
                                <select name="recipient_type" id="recipient_type" class="form-control @error('recipient_type') is-invalid @enderror" required>
                                    <option value="all" @selected($currentType === 'all')>All (Entire School)</option>
                                    <option value="staff" @selected($currentType === 'staff')>All Staff</option>
                                    <option value="parents" @selected($currentType === 'parents')>All Parents</option>
                                    <option value="class" @selected($currentType === 'class')>A Specific Class</option>
                                </select>
                                @error('recipient_type') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="col-md-6" id="class_selector_div" style="display: {{ $currentType === 'class' ? 'block' : 'none' }};">
                            <div class="form-group">
                                <label>Select Class <span class="text-danger">*</span></label>
                                <select name="class_id" id="class_id" class="form-control @error('class_id') is-invalid @enderror">
                                    <option value="">-- Select Class --</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class->id }}" @selected(old('class_id', $notice->noticable_id) == $class->id)>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                                @error('class_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Content <span class="text-danger">*</span></label>
                        <textarea name="content" id="notice_editor" class="form-control" rows="10" required>{{ old('content', $notice->content) }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Publish Date <span class="text-danger">*</span></label>
                                <input type="date" name="published_at" class="form-control"
                                       value="{{ old('published_at', $notice->published_at->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Priority</label>
                                <select name="priority" class="form-control">
                                    <option value="normal" @selected(old('priority', $notice->priority ?? 'normal') === 'normal')>Normal</option>
                                    <option value="high" @selected(old('priority', $notice->priority) === 'high')>High</option>
                                    <option value="urgent" @selected(old('priority', $notice->priority) === 'urgent')>Urgent</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" id="popup_expiry_div" style="display: {{ old('is_popup', $notice->is_popup) ? 'block' : 'none' }};">
                            <div class="form-group">
                                <label>Popup Expires On <span class="text-muted">(optional)</span></label>
                                <input type="date" name="popup_expires_at" class="form-control"
                                       value="{{ old('popup_expires_at', optional($notice->popup_expires_at)->format('Y-m-d')) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label>App Popup Alert</label>
                        <div class="d-flex align-items-center" style="gap:10px;">
                            {{-- mb-0 needed: .tpl-form label outranks .tpl-switch's own margin reset. --}}
                            <label class="tpl-switch mb-0">
                                <input type="checkbox" id="is_popup" name="is_popup" value="1" @checked(old('is_popup', $notice->is_popup))>
                                <span class="slider"></span>
                            </label>
                            <label for="is_popup" class="mb-0 font-weight-normal" style="cursor:pointer;">
                                Show as launch &ldquo;News Alert&rdquo; popup in the app
                            </label>
                        </div>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.notices.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Update Notice</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><div class="tpl-ico is-gray"><i class="fas fa-info-circle"></i></div> About this notice</div>
                    <ul class="tpl-tips">
                        <li><strong>Audience</strong> &mdash; changing &ldquo;Send To&rdquo; moves the notice to a different group. Teachers may only keep it on a class they are allotted.</li>
                        <li><strong>Editing</strong> &mdash; changes appear in the parent and staff apps the next time the notice list is opened.</li>
                        <li><strong>Popup alert</strong> &mdash; turning this on re-shows the notice as a launch &ldquo;News Alert&rdquo; until the expiry date.</li>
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
