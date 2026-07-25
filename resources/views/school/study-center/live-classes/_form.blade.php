<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="title">Class Title</label>
            <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $liveClass->title ?? '') }}" required>
        </div>
        <div class="form-group">
            <label for="school_class_id">@term('class')</label>
            <select name="school_class_id" id="school_class_id" class="form-control" required>
                <option value="">Select @term('class')</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('school_class_id', $liveClass->school_class_id ?? '') == $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="section_id">@term('section')</label>
            <select name="section_id" id="section_id" class="form-control" required>
                 <option value="">Select a class first</option>
                 {{-- This part ensures the value is present on the edit page before JS runs --}}
                 @if(isset($sections))
                    @foreach($sections as $section)
                         <option value="{{ $section->id }}" @selected(old('section_id', $liveClass->section_id ?? '') == $section->id)>
                            {{ $section->name }}
                        </option>
                    @endforeach
                 @endif
            </select>
        </div>
         <div class="form-group">
            <label for="subject_id">@term('subject')</label>
            <select name="subject_id" id="subject_id" class="form-control" required>
                 <option value="">Select a class first</option>
                  {{-- This part ensures the value is present on the edit page before JS runs --}}
                  @if(isset($subjects))
                    @foreach($subjects as $subject)
                         <option value="{{ $subject->id }}" @selected(old('subject_id', $liveClass->subject_id ?? '') == $subject->id)>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                 @endif
            </select>
        </div>
        <div class="form-group">
            <label for="staff_id">Teacher</label>
            <select name="staff_id" id="staff_id" class="form-control" required>
                <option value="">Select Teacher</option>
                @foreach($teachers as $teacher)
                    @if($teacher->user)
                    <option value="{{ $teacher->id }}" @selected(old('staff_id', $liveClass->staff_id ?? '') == $teacher->id)>
                        {{ $teacher->user->name }}
                    </option>
                    @endif
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="start_time">Start Date & Time</label>
            <input type="datetime-local" name="start_time" id="start_time" class="form-control" value="{{ old('start_time', isset($liveClass->start_time) ? $liveClass->start_time->format('Y-m-d\TH:i') : '') }}" required>
        </div>
        <div class="form-group">
            <label for="duration_minutes">Duration (in minutes)</label>
            <input type="number" name="duration_minutes" id="duration_minutes" class="form-control" value="{{ old('duration_minutes', $liveClass->duration_minutes ?? '40') }}" required>
        </div>
        <div class="form-group">
            <label for="provider">Live Class Provider</label>
            @php
                $options = $providerOptions ?? [
                    ['key' => 'jitsi', 'name' => 'Jitsi Meet', 'needs_link' => false, 'is_default' => true],
                    ['key' => 'external_link', 'name' => 'External Link (Zoom, Meet, Teams)', 'needs_link' => true, 'is_default' => false],
                ];
                $defaultKey = collect($options)->firstWhere('is_default', true)['key'] ?? ($options[0]['key'] ?? 'jitsi');
                $selectedProvider = old('provider', $liveClass->provider ?? $defaultKey);
            @endphp
            <select name="provider" id="provider" class="form-control" required>
                @foreach($options as $opt)
                    <option value="{{ $opt['key'] }}" data-needs-link="{{ !empty($opt['needs_link']) ? '1' : '0' }}" @selected($selectedProvider == $opt['key'])>
                        {{ $opt['name'] }}@if(!empty($opt['is_default'])) (Default)@endif
                    </option>
                @endforeach
            </select>
            <small class="form-text text-muted">Providers requiring credentials (e.g. Zoom) appear here only after they're configured in <a href="{{ route('school.study-center.live-classes.settings') }}">Provider Settings</a>.</small>
        </div>
        <div class="form-group" id="meeting_link_group">
            <label for="meeting_link">Meeting Link (Zoom, Google Meet, etc.)</label>
            <input type="url" name="meeting_link" id="meeting_link" class="form-control" value="{{ old('meeting_link', $liveClass->meeting_link ?? '') }}" placeholder="https://...">
        </div>
        <div class="form-group">
            <label for="description">Description (Optional - e.g., Meeting ID, Passcode)</label>
            <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $liveClass->description ?? '') }}</textarea>
        </div>
        @if(isset($liveClass))
        <div class="form-group">
            <label for="recording_link">Recording Link (Optional)</label>
            <input type="url" name="recording_link" id="recording_link" class="form-control" value="{{ old('recording_link', $liveClass->recording_link ?? '') }}" placeholder="https://...">
        </div>
        @else
        <div class="card card-outline card-info mt-3 p-3">
            <h5 class="text-info font-weight-bold"><i class="fas fa-redo-alt mr-2"></i> Recurrence Options</h5>
            <hr class="mt-1 mb-2">
            <div class="form-group mb-2">
                <label for="recurrence">Recurrence Pattern</label>
                <select name="recurrence" id="recurrence" class="form-control">
                    <option value="none" @selected(old('recurrence') == 'none')>None (Single Class)</option>
                    <option value="daily" @selected(old('recurrence') == 'daily')>Daily</option>
                    <option value="weekly" @selected(old('recurrence') == 'weekly')>Weekly</option>
                </select>
            </div>
            <div class="form-group mb-0" id="recurrence_end_group" style="display: none;">
                <label for="recurrence_end_date">End Date</label>
                <input type="date" name="recurrence_end_date" id="recurrence_end_date" class="form-control" value="{{ old('recurrence_end_date') }}">
            </div>
        </div>
        @endif
    </div>
</div>


{{-- This script will now be correctly added to the page --}}
@push('js')
<script>
    $(document).ready(function() {

        function loadDependentData(classId, selectedSectionId = null, selectedSubjectId = null) {
            const sectionSelect = $('#section_id');
            const subjectSelect = $('#subject_id');

            if (!classId) {
                sectionSelect.html('<option value="">Select a class first</option>');
                subjectSelect.html('<option value="">Select a class first</option>');
                return;
            }

            sectionSelect.html('<option value="">Loading @terms('section')...</option>');
            subjectSelect.html('<option value="">Loading @terms('subject')...</option>');

            // Fetch Sections
            const sectionUrl = `{{ route('school.get-sections', ['class_id' => ':classId']) }}`.replace(':classId', classId);
            $.get(sectionUrl, function(data) {
                sectionSelect.html('<option value="">Select @term('section')</option>');
                $.each(data, function(key, value) {
                    sectionSelect.append(`<option value="${value.id}">${value.name}</option>`);
                });
                // If an ID was passed, select it (for the edit page)
                if (selectedSectionId) {
                    sectionSelect.val(selectedSectionId);
                }
            }).fail(function() {
                sectionSelect.html('<option value="">Failed to load sections</option>');
            });

            // Fetch Subjects
            const subjectUrl = `{{ route('school.get-subjects-by-class', ['school_class' => ':classId']) }}`.replace(':classId', classId);
            $.get(subjectUrl, function(data) {
                subjectSelect.html('<option value="">Select @term('subject')</option>');
                $.each(data, function(key, value) {
                    subjectSelect.append(`<option value="${value.id}">${value.name}</option>`);
                });
                // If an ID was passed, select it (for the edit page)
                if (selectedSubjectId) {
                    subjectSelect.val(selectedSubjectId);
                }
            }).fail(function() {
                subjectSelect.html('<option value="">Failed to load subjects</option>');
            });
        }

        // Event listener for when the class dropdown changes
        $('#school_class_id').change(function() {
            loadDependentData($(this).val());
        });

        // --- IMPORTANT ---
        // On page load, check if a class is already selected (for the edit form)
        const initialClassId = $('#school_class_id').val();
        if (initialClassId) {
            const initialSectionId = `{{ old('section_id', $liveClass->section_id ?? '') }}`;
            const initialSubjectId = `{{ old('subject_id', $liveClass->subject_id ?? '') }}`;
            loadDependentData(initialClassId, initialSectionId, initialSubjectId);
        }

        function toggleProviderFields() {
            const selected = $('#provider option:selected');
            const needsLink = selected.data('needs-link') == 1 || selected.data('needs-link') === '1';
            if (needsLink) {
                $('#meeting_link_group').show();
                $('#meeting_link').attr('required', 'required');
            } else {
                // Auto-provisioned providers (Jitsi, Zoom) don't need a pasted link.
                $('#meeting_link_group').hide();
                $('#meeting_link').removeAttr('required').val('');
            }
        }

        $('#provider').change(toggleProviderFields);
        toggleProviderFields();

        function toggleRecurrenceFields() {
            const recurrence = $('#recurrence').val();
            if (recurrence && recurrence !== 'none') {
                $('#recurrence_end_group').show();
                $('#recurrence_end_date').attr('required', 'required');
            } else {
                $('#recurrence_end_group').hide();
                $('#recurrence_end_date').removeAttr('required').val('');
            }
        }
        $('#recurrence').change(toggleRecurrenceFields);
        toggleRecurrenceFields();

    });
</script>
@endpush