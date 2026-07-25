<div class="row">
    <div class="col-md-6 form-group">
        <label>Record Date <span class="text-danger">*</span></label>
        <input type="date" name="record_date" class="form-control" value="{{ old('record_date', isset($record) ? $record->record_date->format('Y-m-d') : date('Y-m-d')) }}" required>
    </div>
    <div class="col-md-6 form-group">
        <label>Reported By <span class="text-danger">*</span></label>
        <select name="staff_id" class="form-control" required>
            <option value="">-- Select Staff --</option>
            @foreach($staffs as $staff)
                <option value="{{ $staff->id }}" {{ (isset($record) && $record->staff_id == $staff->id) ? 'selected' : (auth()->user()->staff && auth()->user()->staff->id == $staff->id ? 'selected' : '') }}>
                    {{ $staff->user->name }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-group">
    <label>Incident Type <span class="text-danger">*</span></label>
    <div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="type" id="type_positive" value="positive" {{ (isset($record) && $record->type == 'positive') || !isset($record) ? 'checked' : '' }}>
            <label class="form-check-label" for="type_positive">Positive / Achievement</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="type" id="type_negative" value="negative" {{ (isset($record) && $record->type == 'negative') ? 'checked' : '' }}>
            <label class="form-check-label" for="type_negative">Negative / Misconduct</label>
        </div>
    </div>
</div>

<div class="form-group">
    <label>Title <span class="text-danger">*</span></label>
    <input type="text" name="title" class="form-control" placeholder="e.g., Helped a classmate, Disruptive in class" value="{{ old('title', $record->title ?? '') }}" required>
</div>

<div class="form-group">
    <label>Description <span class="text-danger">*</span></label>
    <textarea name="description" class="form-control" rows="4" placeholder="Detailed notes about the incident..." required>{{ old('description', $record->description ?? '') }}</textarea>
</div>

<div class="form-group mb-0">
    <label>Action Taken (Optional)</label>
    <textarea name="action_taken" class="form-control" rows="3" placeholder="e.g., Praised in assembly, Detention assigned...">{{ old('action_taken', $record->action_taken ?? '') }}</textarea>
</div>