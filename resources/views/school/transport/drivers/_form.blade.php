@php
    $isEdit = isset($driver);
    $d = $driver ?? null;
@endphp

<div class="tpl-form">
    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-user"></i> Driver details</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                <div class="form-group col-md-6">
                    <label>Driver name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $d->name ?? '') }}" required>
                    @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="form-group col-md-3">
                    <label>Mobile number</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $d->phone ?? '') }}">
                </div>

                <div class="form-group col-md-3">
                    <label>Alternate mobile number</label>
                    <input type="text" name="alt_phone" class="form-control" value="{{ old('alt_phone', $d->alt_phone ?? '') }}">
                </div>
            </div>

            <div class="row">
                <div class="form-group col-md-4">
                    <label>Licence number</label>
                    <input type="text" name="licence_number" class="form-control" value="{{ old('licence_number', $d->licence_number ?? '') }}">
                </div>

                <div class="form-group col-md-3">
                    <label>Licence valid till</label>
                    <input type="date" name="licence_expiry" class="form-control"
                           value="{{ old('licence_expiry', optional($d?->licence_expiry)->format('Y-m-d')) }}">
                </div>

                <div class="form-group col-md-2">
                    <label>Blood group</label>
                    <input type="text" name="blood_group" class="form-control" value="{{ old('blood_group', $d->blood_group ?? '') }}">
                </div>

                <div class="form-group col-md-3">
                    <label>Emergency contact</label>
                    <input type="text" name="emergency_contact" class="form-control" value="{{ old('emergency_contact', $d->emergency_contact ?? '') }}">
                </div>
            </div>

            <div class="form-group mb-0">
                <label>Address</label>
                <textarea name="address" rows="2" class="form-control">{{ old('address', $d->address ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <div class="tpl-card no-hover">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-bus"></i> Bus &amp; app access</h5>
        </div>
        <div class="tpl-card-body">
            <div class="form-group">
                <label>Assigned bus</label>
                <select name="vehicle_id" class="form-control custom-select">
                    <option value="">Not assigned yet</option>
                    @foreach($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected((int) old('vehicle_id', $d->vehicle_id ?? 0) === $vehicle->id)>
                            {{ $vehicle->vehicle_number }}{{ $vehicle->model ? ' — ' . $vehicle->model : '' }}
                        </option>
                    @endforeach
                </select>
                <small class="form-text text-muted">
                    Location updates from this driver's phone are recorded against this bus. Without it the app can
                    sign in but cannot send tracking.
                </small>
            </div>

            <div class="row">
                <div class="form-group col-md-3">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-control custom-select" required>
                        @foreach(\App\Models\TransportDriver::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $d->status ?? 'active') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">Suspended or Left signs the driver out of every device immediately.</small>
                </div>

                <div class="form-group col-md-3">
                    <label>Joined on</label>
                    <input type="date" name="joined_on" class="form-control"
                           value="{{ old('joined_on', optional($d?->joined_on)->format('Y-m-d')) }}">
                </div>

                <div class="form-group col-md-3">
                    <label>Left on</label>
                    <input type="date" name="left_on" class="form-control"
                           value="{{ old('left_on', optional($d?->left_on)->format('Y-m-d')) }}">
                </div>

                <div class="form-group col-md-3">
                    <label>App screen</label>
                    <select name="app_mode" class="form-control custom-select">
                        <option value="">Use school default</option>
                        @foreach(\App\Models\TransportDriver::APP_MODES as $value => $label)
                            <option value="{{ $value }}" @selected(old('app_mode', $d->app_mode ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">Only change for a driver who needs something different.</small>
                </div>
            </div>

            <div class="form-group mb-0">
                <label>Note</label>
                <textarea name="note" rows="2" class="form-control">{{ old('note', $d->note ?? '') }}</textarea>
            </div>
        </div>
        <div class="tpl-card-foot text-right">
            <a href="{{ route('school.transport.drivers.index') }}" class="btn tpl-btn-ghost">Cancel</a>
            <button type="submit" class="btn tpl-btn-primary">
                <i class="fas fa-save mr-1"></i> {{ $isEdit ? 'Update driver' : 'Add driver' }}
            </button>
        </div>
    </div>
</div>
