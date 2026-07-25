@extends('adminlte::page')
@section('title', 'Compose Broadcast Message')
@section('plugins.Select2', true)
@section('plugins.Summernote', true)

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Compose Broadcast Message</h3>
    <small class="text-muted">Send one message to a group across email, SMS, WhatsApp or push</small>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<form action="{{ route('school.communicate.broadcast.send') }}" method="POST">
    @csrf
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="tpl-card no-hover tpl-form">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-pen-nib"></i> Compose Message</h5>
                </div>
                <div class="tpl-card-body">

                    <div class="form-group">
                        <label>Target Channels <span class="text-danger">*</span></label>
                        <div class="tpl-opts tpl-opts-3">
                            <label class="tpl-opt">
                                <input type="checkbox" id="chan_mail" name="channels[]" value="mail" {{ in_array('mail', old('channels', ['mail'])) ? 'checked' : '' }}>
                                <span class="tpl-opt-box">
                                    <i class="fas fa-envelope"></i>
                                    <span class="tpl-opt-text"><strong>Email</strong></span>
                                    <i class="fas fa-check tpl-opt-tick"></i>
                                </span>
                            </label>
                            <label class="tpl-opt">
                                <input type="checkbox" id="chan_sms" name="channels[]" value="sms" {{ in_array('sms', old('channels', [])) ? 'checked' : '' }}>
                                <span class="tpl-opt-box">
                                    <i class="fas fa-sms"></i>
                                    <span class="tpl-opt-text"><strong>SMS</strong></span>
                                    <i class="fas fa-check tpl-opt-tick"></i>
                                </span>
                            </label>
                            <label class="tpl-opt">
                                <input type="checkbox" id="chan_wa" name="channels[]" value="whatsapp" {{ in_array('whatsapp', old('channels', [])) ? 'checked' : '' }}>
                                <span class="tpl-opt-box">
                                    <i class="fab fa-whatsapp"></i>
                                    <span class="tpl-opt-text"><strong>WhatsApp</strong></span>
                                    <i class="fas fa-check tpl-opt-tick"></i>
                                </span>
                            </label>
                            <label class="tpl-opt">
                                <input type="checkbox" id="chan_push" name="channels[]" value="push" {{ in_array('push', old('channels', [])) ? 'checked' : '' }}>
                                <span class="tpl-opt-box">
                                    <i class="fas fa-bell"></i>
                                    <span class="tpl-opt-text"><strong>Push Notification</strong></span>
                                    <i class="fas fa-check tpl-opt-tick"></i>
                                </span>
                            </label>
                        </div>
                        <small class="form-text text-muted">Select at least one delivery method.</small>
                        @error('channels') <span class="text-danger d-block mt-1 small">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label>Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror"
                               value="{{ old('subject') }}" placeholder="Enter message subject" required>
                        @error('subject') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group">
                        <label>Message Body <span class="text-danger">*</span></label>
                        <textarea name="body" class="form-control" id="compose-textarea">{{ old('body') }}</textarea>
                        @error('body') <span class="text-danger d-block mt-1 small">{{ $message }}</span> @enderror
                    </div>

                    <div class="bc-placeholders">
                        <div class="bc-ph-title"><i class="fas fa-magic"></i> Dynamic Placeholders</div>
                        <div class="bc-ph-list">
                            {{-- Must match the keys handled by ManualBroadcastNotification::parseVariables(). --}}
                            @foreach (['recipient_name', 'student_name', 'parent_name', 'admission_no', 'class', 'section', 'school_name', 'date'] as $ph)
                                <button type="button" class="bc-ph" data-ph="[{{ $ph }}]">[{{ $ph }}]</button>
                            @endforeach
                        </div>
                        <small class="text-muted d-block mt-2">
                            Click one to insert it into the message body, or type it into the subject yourself.
                        </small>
                    </div>

                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="tpl-card no-hover tpl-form mb-3">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-users"></i> Select Recipients</h5>
                </div>
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label>Recipient Group <span class="text-danger">*</span></label>
                        <select name="recipient_group" id="recipient_group_selector" class="form-control @error('recipient_group') is-invalid @enderror" required>
                            <optgroup label="General Groups">
                                <option value="all_parents" @selected(old('recipient_group') === 'all_parents')>All Parents</option>
                                <option value="all_staff" @selected(old('recipient_group') === 'all_staff')>All Staff</option>
                            </optgroup>
                            <optgroup label="Fee Status Groups">
                                <option value="parents_with_due_fees" @selected(old('recipient_group') === 'parents_with_due_fees')>Parents with Due Fees</option>
                                <option value="parents_with_no_dues" @selected(old('recipient_group') === 'parents_with_no_dues')>Parents with No Dues</option>
                            </optgroup>
                            <optgroup label="Specific Targeting">
                                <option value="specific_classes" @selected(old('recipient_group') === 'specific_classes')>Parents of Specific @term('class')(es)</option>
                                <option value="specific_students" @selected(old('recipient_group') === 'specific_students')>Specific Student(s) / Parent(s)</option>
                            </optgroup>
                        </select>
                        @error('recipient_group') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <div class="form-group" id="class_selector_div" style="display: none;">
                        <label>Select @term('class')(es)</label>
                        <select name="class_ids[]" class="form-control select2-classes" multiple>
                            @foreach($classes as $class)
                                <option value="{{ $class->id }}" @selected(in_array($class->id, old('class_ids', [])))>{{ $class->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0" id="student_selector_div" style="display: none;">
                        <label>Select Student(s)</label>
                        <select name="student_ids[]" id="student_selector" class="form-control" multiple></select>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <button type="submit" class="btn tpl-btn-primary btn-block">
                        <i class="fas fa-paper-plane mr-1"></i> Dispatch Broadcast
                    </button>
                </div>
            </div>

            <div class="tpl-card no-hover">
                <div class="tpl-card-body">
                    <div class="tpl-aside-title"><div class="tpl-ico is-amber"><i class="fas fa-exclamation-triangle"></i></div> Before you dispatch</div>
                    <ul class="tpl-tips">
                        <li><strong>Queued, not instant</strong> &mdash; dispatching queues the message for background sending. There is no draft step and no way to recall it once queued.</li>
                        <li><strong>Formatting is email-only</strong> &mdash; SMS, WhatsApp and push strip the HTML and receive plain text.</li>
                        <li><strong>Student placeholders</strong> only resolve for parents. For staff recipients they fall back to &ldquo;Student&rdquo; / &ldquo;N/A&rdquo;, so prefer <code>[recipient_name]</code> in mixed sends.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('css')
<style>
    .bc-placeholders {
        margin-top: 20px;
        padding: 14px;
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
    }
    .bc-ph-title {
        font-size: 12px;
        font-weight: 600;
        color: var(--tpl-text-2);
        margin-bottom: 8px;
    }
    .bc-ph-title i { color: var(--tpl-primary); margin-right: 4px; }
    .bc-ph-list { display: flex; flex-wrap: wrap; gap: 6px; }
    .bc-ph {
        border: 1px solid var(--tpl-border-strong);
        background: #fff;
        color: var(--tpl-text-2);
        border-radius: 999px;
        padding: 3px 12px;
        font-size: 12px;
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .bc-ph:hover {
        background: var(--tpl-primary-soft);
        border-color: var(--tpl-primary-border);
        color: var(--tpl-primary);
    }
</style>
@stop

@section('js')
<script>
    $(document).ready(function() {
        $('#compose-textarea').summernote({ height: 250 });

        $('.select2-classes').select2({
            theme: 'bootstrap4',
            width: '100%'
        });

        // Show the matching picker for the chosen recipient group.
        $('#recipient_group_selector').on('change', function() {
            $('#class_selector_div').toggle(this.value === 'specific_classes');
            $('#student_selector_div').toggle(this.value === 'specific_students');
        }).trigger('change');

        $('#student_selector').select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: "Search by Name, Adm. No...",
            ajax: {
                url: '{{ route("school.students.search.select2") }}',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { q: params.term };
                },
                processResults: function(data) {
                    return { results: data.results };
                },
                cache: true
            }
        });

        // Click a placeholder chip to drop it at the cursor in the editor.
        $('.bc-ph').on('click', function() {
            var $editor = $('#compose-textarea');
            $editor.summernote('focus');
            $editor.summernote('editor.insertText', $(this).data('ph'));
        });
    });
</script>
@stop
