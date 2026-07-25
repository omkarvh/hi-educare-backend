<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-6 form-group">
            <label>Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                   value="{{ old('title', $event->title ?? '') }}" placeholder="e.g., Annual Sports Day" required>
            @error('title') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3 form-group">
            <label>Type <span class="text-danger">*</span></label>
            <select name="type" id="event_type" class="form-control @error('type') is-invalid @enderror" required>
                <option value="event" {{ old('type', $event->type ?? '') == 'event' ? 'selected' : '' }}>Event</option>
                <option value="holiday" {{ old('type', $event->type ?? '') == 'holiday' ? 'selected' : '' }}>Holiday</option>
            </select>
            <small class="text-muted d-block mt-1" id="event_type_hint"></small>
            @error('type') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3 form-group" id="applies_to_div" style="display: none;">
            <label>Holiday Applies To <span class="text-danger">*</span></label>
            <select name="applies_to" class="form-control">
                <option value="all" {{ old('applies_to', $event->applies_to ?? 'all') == 'all' ? 'selected' : '' }}>All (Students &amp; Staff)</option>
                <option value="students_only" {{ old('applies_to', $event->applies_to ?? '') == 'students_only' ? 'selected' : '' }}>Students Only (Staff Working)</option>
                <option value="staff_only" {{ old('applies_to', $event->applies_to ?? '') == 'staff_only' ? 'selected' : '' }}>Staff Only</option>
            </select>
            <small class="text-muted">Choose who gets this holiday off</small>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            <label>Start Date <span class="text-danger">*</span></label>
            <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                   value="{{ old('start_date', isset($event) ? $event->start_date->format('Y-m-d') : date('Y-m-d')) }}" required>
            @error('start_date') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-6 form-group">
            <label>End Date <span class="text-danger">*</span></label>
            <input type="date" name="end_date" class="form-control @error('end_date') is-invalid @enderror"
                   value="{{ old('end_date', isset($event) ? $event->end_date->format('Y-m-d') : date('Y-m-d')) }}" required>
            @error('end_date') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Audience <span class="text-danger">*</span></label>
                @php
                    $audienceType = old('audience_type', (isset($event) && $event->eventable_type == \App\Models\SchoolClass::class) ? 'class' : 'all');
                @endphp
                <select name="audience_type" id="audience_type" class="form-control @error('audience_type') is-invalid @enderror" required>
                    <option value="all" {{ $audienceType == 'all' ? 'selected' : '' }}>All (Entire School)</option>
                    <option value="class" {{ $audienceType == 'class' ? 'selected' : '' }}>A Specific @term('class')</option>
                </select>
                @error('audience_type') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="col-md-6" id="class_selector_div" style="display: none;">
            <div class="form-group">
                <label>Select @term('class') <span class="text-danger">*</span></label>
                <select name="class_id" id="class_id" class="form-control @error('class_id') is-invalid @enderror">
                    <option value="">-- Select @term('class') --</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ old('class_id', $event->eventable_id ?? '') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                    @endforeach
                </select>
                @error('class_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>

    <div class="form-group mb-0">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="3"
                  placeholder="Optional details shown with the calendar entry">{{ old('description', $event->description ?? '') }}</textarea>
    </div>

    @if(!isset($event))
        @include('components.social-post-checkboxes')
    @endif
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.events.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ isset($event) ? 'Update Event' : 'Create Event' }}
    </button>
</div>
