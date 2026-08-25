{{-- Native "Gate & Exits" panel. Posts to school.settings.panel.gate-pass. --}}
@php
    $t = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('H:i') : '';
    $gates = implode("\n", $gatePass->gates());
@endphp
<div class="sch-hub-panel-head">
    <h2><i class="{{ $section['icon'] ?? 'fas fa-door-open' }} text-primary"></i> {{ $section['label'] }}</h2>
    @if(!empty($section['blurb']))<p>{{ $section['blurb'] }}</p>@endif
</div>

<form action="{{ route('school.settings.panel.gate-pass') }}" method="POST">
    @csrf
    <div class="sch-hub-reused">

        <div class="section-header"><i class="fas fa-map-signs"></i> Gates</div>
        <div class="form-group">
            <label>Gate names</label>
            <textarea name="allowed_gates" class="form-control" rows="3" placeholder="Main Gate">{{ old('allowed_gates', $gates) }}</textarea>
            <small class="form-text text-muted">
                One per line. These are the gates a pass can be issued for and that a terminal can be
                set to. A pass issued for one gate is refused at another.
            </small>
        </div>

        <div class="section-header"><i class="fas fa-user-check"></i> Approval</div>
        <div class="form-group">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="require_approval_student" name="require_approval_student" value="1" {{ old('require_approval_student', $gatePass->require_approval_student) ? 'checked' : '' }}>
                <label class="custom-control-label" for="require_approval_student">Student exits need a second approval</label>
            </div>
            <small class="form-text text-muted">
                Off by default — the receptionist issuing the pass <em>is</em> the authority in most
                schools. Anything raised from the staff or parent app always waits for the office
                regardless of this setting.
            </small>
        </div>
        <div class="form-group">
            <div class="custom-control custom-switch">
                <input type="checkbox" class="custom-control-input" id="require_approval_staff" name="require_approval_staff" value="1" {{ old('require_approval_staff', $gatePass->require_approval_staff) ? 'checked' : '' }}>
                <label class="custom-control-label" for="require_approval_staff">Staff short leave needs approval</label>
            </div>
        </div>

        <div class="section-header"><i class="fas fa-calendar-check"></i> Effect on Attendance</div>
        <small class="form-text text-muted mb-3 d-block">
            When a student actually walks out, the day is revised against these times. A reason such as
            "School event" keeps them Present regardless. The revision never <em>upgrades</em> a day —
            a child already marked Absent stays Absent.
        </small>
        <div class="row">
            <div class="col-md-4 form-group">
                <label>Absent if they leave before</label>
                <input type="time" name="absent_before_time" class="form-control" value="{{ old('absent_before_time', $t($gatePass->absent_before_time)) }}">
            </div>
            <div class="col-md-4 form-group">
                <label>Half Day if they leave before</label>
                <input type="time" name="half_day_cutoff_time" class="form-control" value="{{ old('half_day_cutoff_time', $t($gatePass->half_day_cutoff_time)) }}">
                <small class="form-text text-muted">After this, the day is left unchanged.</small>
            </div>
            <div class="col-md-4 form-group">
                <label>Pass valid for (minutes before the exit time)</label>
                <input type="number" name="pass_validity_minutes" class="form-control" min="5" max="720"
                       value="{{ old('pass_validity_minutes', $gatePass->pass_validity_minutes) }}">
            </div>
        </div>

        <div class="section-header"><i class="fas fa-user-shield"></i> Collecting the Child</div>
        <div class="row">
            <div class="col-md-6 form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="require_escort_photo" name="require_escort_photo" value="1" {{ old('require_escort_photo', $gatePass->require_escort_photo) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="require_escort_photo">Photo of the person collecting is required</label>
                </div>
            </div>
            <div class="col-md-6 form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="require_escort_id" name="require_escort_id" value="1" {{ old('require_escort_id', $gatePass->require_escort_id) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="require_escort_id">ID proof is required</label>
                </div>
            </div>
            <div class="col-md-6 form-group">
                <label>Parent consent</label>
                <select name="parent_consent_mode" class="form-control">
                    @foreach($consentModes as $key => $label)
                        <option value="{{ $key }}" {{ old('parent_consent_mode', $gatePass->parent_consent_mode) === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted">
                    Recorded, not enforced — the escort details captured at the desk are the consent
                    record. Nothing here blocks a release today.
                </small>
            </div>
        </div>

        <div class="section-header"><i class="fas fa-qrcode"></i> Gate &amp; Alerts</div>
        <div class="row">
            <div class="col-md-6 form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="enable_qr_verify" name="enable_qr_verify" value="1" {{ old('enable_qr_verify', $gatePass->enable_qr_verify) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="enable_qr_verify">Allow QR scanning at the gate</label>
                </div>
            </div>
            <div class="col-md-6 form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="enable_staff_passes" name="enable_staff_passes" value="1" {{ old('enable_staff_passes', $gatePass->enable_staff_passes) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="enable_staff_passes">Allow staff short-leave passes</label>
                </div>
            </div>
            <div class="col-md-6 form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="notify_parent_on_approve" name="notify_parent_on_approve" value="1" {{ old('notify_parent_on_approve', $gatePass->notify_parent_on_approve) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="notify_parent_on_approve">Tell the parent when a pass is approved</label>
                </div>
            </div>
            <div class="col-md-6 form-group">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="notify_parent_on_exit" name="notify_parent_on_exit" value="1" {{ old('notify_parent_on_exit', $gatePass->notify_parent_on_exit) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="notify_parent_on_exit">Tell the parent when the child leaves and returns</label>
                </div>
                <small class="form-text text-muted">
                    Which channels these use is set under Settings → Notifications (Gate Pass Issued / Gate Pass Exit).
                </small>
            </div>
        </div>
    </div>

    <div class="sch-hub-savebar">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Gate Settings</button>
    </div>
</form>
