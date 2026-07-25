@php
    use App\Services\TerminologyService;

    $termOn        = ($settings['terminology_enabled'] ?? '0') === '1';
    $platformPreset = $settings['terminology_preset'] ?? TerminologyService::DEFAULT_PRESET;
@endphp

{{--
  Dedicated endpoint, NOT the branding one, even though both write the same
  schools.branding column. Two separate forms already post to
  superadmin.settings.branding.update (this drawer section and
  settings/_tab_branding), and that handler writes its checkboxes with
  $request->has() — so a field present in only one of them would be silently
  reset to 0 by a save from the other. A focused endpoint per panel is the
  pattern the settings hub already documents; this keeps it.
--}}
<form data-hub-form action="{{ route('superadmin.settings.terminology.update') }}" method="POST">
    @csrf

    <div class="alert alert-info text-sm">
        <i class="fas fa-info-circle mr-1"></i>
        Lets a school call a Class a <strong>Year</strong>, <strong>Grade</strong> or <strong>Course</strong>, and a
        Section a <strong>Form</strong> or <strong>Stream</strong>. It changes <strong>wording only</strong> — no data,
        no schema, no behaviour. Each school picks its own from
        <em>School&nbsp;&rsaquo;&nbsp;Settings&nbsp;&rsaquo;&nbsp;Academic Wording</em>.
    </div>

    <div class="form-group">
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="terminology_enabled"
                   name="terminology_enabled" value="1" {{ $termOn ? 'checked' : '' }}>
            <label class="custom-control-label" for="terminology_enabled">
                <strong>Enable custom academic wording</strong>
                <span class="text-muted">— when OFF, every school sees Class / Section / Subject regardless of what it saved (safe fallback).</span>
            </label>
        </div>
    </div>

    <h5 class="section-header header-teal"><i class="fas fa-language"></i> Platform Default</h5>
    <small class="form-text text-muted mb-3 d-block">
        The vocabulary a school gets before it chooses its own. Leave on Indian / CBSE unless most of your
        schools are international.
    </small>

    <div class="form-group">
        <select name="terminology_preset" class="form-control" style="max-width: 420px;">
            @foreach($presets as $key => $preset)
            <option value="{{ $key }}" {{ $platformPreset === $key ? 'selected' : '' }}>
                {{ $preset['label'] }} — {{ $preset['class'] }} / {{ $preset['section'] }} / {{ $preset['subject'] }}
            </option>
            @endforeach
        </select>
    </div>

    <h5 class="section-header header-teal"><i class="fas fa-school"></i> Schools using custom wording</h5>
    @if($schoolsWithOverride->isEmpty())
        <p class="text-muted mb-3">None yet — every school is on the platform default.</p>
    @else
        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered">
                <thead class="bg-light">
                    <tr><th>School</th><th>Vocabulary</th></tr>
                </thead>
                <tbody>
                    @foreach($schoolsWithOverride as $s)
                    @php
                        $t = $s->branding['terms'];
                        $p = TerminologyService::PRESETS[$t['preset'] ?? ''] ?? null;
                        $words = [
                            $t['class']   ?? $p['class']   ?? 'Class',
                            $t['section'] ?? $p['section'] ?? 'Section',
                            $t['subject'] ?? $p['subject'] ?? 'Subject',
                        ];
                    @endphp
                    <tr>
                        <td>{{ $s->name }}</td>
                        <td><code>{{ implode(' / ', $words) }}</code></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i> Save Wording Settings</button>
    </div>
</form>
