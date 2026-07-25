@csrf
<div class="tpl-card-body">
    @if(isset($hasFees) && $hasFees)
        <div class="tpl-banner is-warning mb-3">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Notice:</strong> {{ $feeStudentCount }} {{ Str::plural('student', $feeStudentCount) }} already
            {{ $feeStudentCount == 1 ? 'has' : 'have' }} transport fees assigned for this route.
            Changing the fare here will <strong>only</strong> affect newly assigned students.
        </div>
    @endif

    <div class="row">
        <div class="col-md-6 form-group mb-0">
            <label for="name">Route Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" id="name"
                   value="{{ old('name', $route->name ?? '') }}" placeholder="e.g., Raipur" required>
            @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3 form-group mb-0">
            <label for="fare">Fare <span class="text-danger">*</span></label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text">{{ school_currency_symbol(Auth::user()->school ?? null) }}</span>
                </div>
                <input type="number" step="0.01" min="0" class="form-control @error('fare') is-invalid @enderror"
                       name="fare" id="fare" value="{{ old('fare', $route->fare ?? '') }}" required>
                @error('fare') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="col-md-3 form-group mb-0">
            <label for="vehicle_id">Assign Vehicle <span class="text-muted">(optional)</span></label>
            <select name="vehicle_id" id="vehicle_id" class="form-control @error('vehicle_id') is-invalid @enderror">
                <option value="">None</option>
                @foreach($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}" {{ old('vehicle_id', $route->vehicle_id ?? '') == $vehicle->id ? 'selected' : '' }}>
                        {{ $vehicle->vehicle_number }}{{ $vehicle->model ? ' (' . $vehicle->model . ')' : '' }}
                    </option>
                @endforeach
            </select>
            @error('vehicle_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.transport.routes.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}
    </button>
</div>
