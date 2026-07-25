{{-- Native "Attendance" panel. Posts to school.settings.panel.attendance. --}}
@php
    $t = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('H:i') : '';
@endphp
<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-clock' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

<form action="{{ route('school.settings.panel.attendance') }}" method="POST">
    @csrf
    <div class="sch-hub-reused">
        <div class="section-header"><i class="fas fa-map-marker-alt"></i> Staff Geolocation &amp; Time</div>

        <div class="form-group">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="staff_attendance_geolocation_enabled" name="staff_attendance_geolocation_enabled" value="1" {{ old('staff_attendance_geolocation_enabled', $school->staff_attendance_geolocation_enabled) ? 'checked' : '' }}>
                <label class="custom-control-label" for="staff_attendance_geolocation_enabled">Enable geolocation restrictions for staff app punch in/out</label>
            </div>
            <small class="form-text text-muted">Mobile-app attendance is verified against physical GPS distance to the school.</small>
        </div>

        <div class="sub-head">Global Campus Coordinates</div>
        <div class="row">
            <div class="col-md-4 form-group"><label>Latitude</label><input type="text" name="latitude" class="form-control" value="{{ old('latitude', $school->latitude) }}" placeholder="e.g. 28.7041"></div>
            <div class="col-md-4 form-group"><label>Longitude</label><input type="text" name="longitude" class="form-control" value="{{ old('longitude', $school->longitude) }}" placeholder="e.g. 77.1025"></div>
            <div class="col-md-4 form-group"><label>Radius (Meters)</label><input type="number" name="attendance_radius" class="form-control" value="{{ old('attendance_radius', $school->attendance_radius) }}" placeholder="e.g. 500"></div>
        </div>

        <div class="sub-head">Allowed Punch Time Windows (Staff App)</div>
        <div class="row">
            <div class="col-md-3 form-group"><label>Punch In Start</label><input type="time" name="staff_punch_in_start" class="form-control" value="{{ old('staff_punch_in_start', $t($school->staff_punch_in_start)) }}"></div>
            <div class="col-md-3 form-group"><label>Punch In End</label><input type="time" name="staff_punch_in_end" class="form-control" value="{{ old('staff_punch_in_end', $t($school->staff_punch_in_end)) }}"></div>
            <div class="col-md-3 form-group"><label>Punch Out Start</label><input type="time" name="staff_punch_out_start" class="form-control" value="{{ old('staff_punch_out_start', $t($school->staff_punch_out_start)) }}"></div>
            <div class="col-md-3 form-group"><label>Punch Out End</label><input type="time" name="staff_punch_out_end" class="form-control" value="{{ old('staff_punch_out_end', $t($school->staff_punch_out_end)) }}"></div>
        </div>

        <div class="section-header"><i class="fas fa-fingerprint"></i> Biometric Attendance</div>
        <small class="form-text text-muted mb-3 d-block">Maps hardware device punches to Clock-In / Clock-Out. Leave blank for smart fallback (first punch = in, last = out).</small>

        <div class="sub-head">Biometric Punch Time Windows</div>
        <div class="row">
            <div class="col-md-3 form-group"><label>Punch In Start</label><input type="time" name="biometric_punch_in_start" class="form-control" value="{{ old('biometric_punch_in_start', $t($school->biometric_punch_in_start)) }}"></div>
            <div class="col-md-3 form-group"><label>Punch In End</label><input type="time" name="biometric_punch_in_end" class="form-control" value="{{ old('biometric_punch_in_end', $t($school->biometric_punch_in_end)) }}"></div>
            <div class="col-md-3 form-group"><label>Punch Out Start</label><input type="time" name="biometric_punch_out_start" class="form-control" value="{{ old('biometric_punch_out_start', $t($school->biometric_punch_out_start)) }}"></div>
            <div class="col-md-3 form-group"><label>Punch Out End</label><input type="time" name="biometric_punch_out_end" class="form-control" value="{{ old('biometric_punch_out_end', $t($school->biometric_punch_out_end)) }}"></div>
        </div>

        <div class="sub-head">Late Detection</div>
        <div class="row">
            <div class="col-md-4 form-group"><label>School Start Time</label><input type="time" name="school_start_time" class="form-control" value="{{ old('school_start_time', $t($school->school_start_time)) }}"><small class="form-text text-muted">Used to auto-detect "Late" status.</small></div>
            <div class="col-md-4 form-group"><label>Grace Period (Minutes)</label><input type="number" name="late_grace_minutes" class="form-control" value="{{ old('late_grace_minutes', $school->late_grace_minutes ?? 30) }}" min="0" max="120" placeholder="30"></div>
        </div>
    </div>

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Attendance</button>
    </div>
</form>
