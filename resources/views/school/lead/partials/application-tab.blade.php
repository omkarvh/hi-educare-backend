{{--
    The admission application, rendered from App\Support\Lead\ApplicationSchema.
    Needs $lead, $appSections, $appValues, $readiness in scope.

    Each section is its own <form> posting only its own keys, so a counsellor can
    save one answer without the rest of the application being touched.
--}}

<div class="mb-3 p-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span style="font-weight:700;font-size:.9rem;color:#0f172a"><i class="fas fa-clipboard-check mr-1" style="color:#4f46e5"></i> Admission readiness</span>
        <span style="font-weight:700;font-size:.9rem;color:{{ $readiness['ready'] ? '#15803d' : '#b45309' }}">{{ $readiness['pct'] }}%</span>
    </div>
    <div style="height:8px;background:#e2e8f0;border-radius:20px;overflow:hidden">
        <div style="height:100%;width:{{ $readiness['pct'] }}%;background:{{ $readiness['ready'] ? '#22c55e' : '#f59e0b' }};border-radius:20px"></div>
    </div>
    @if($lead->application && $lead->application->declaration_accepted_at)
        <div class="mt-2" style="font-size:.78rem;color:#15803d">
            <i class="fas fa-signature mr-1"></i>
            Declared by <strong>{{ $lead->application->data['declaration_name'] ?? 'the applicant' }}</strong>
            on {{ $lead->application->declaration_accepted_at->format('d M Y, H:i') }}
            @if(!empty($lead->application->data['declaration_ip']))<span class="text-muted">· {{ $lead->application->data['declaration_ip'] }}</span>@endif
        </div>
    @endif

    <div class="mt-2" style="font-size:.78rem">
        @if($readiness['ready'])
            <span style="color:#15803d"><i class="fas fa-check-circle mr-1"></i> Everything needed to admit has been captured.</span>
        @else
            <span class="text-muted">Still needed to admit:</span>
            @foreach($readiness['missing'] as $label)
                <span style="background:#fef3c7;color:#b45309;font-weight:600;padding:1px 7px;border-radius:20px;margin-left:4px;display:inline-block">{{ $label }}</span>
            @endforeach
        @endif
        <span class="text-muted d-block mt-1">{{ $readiness['answered'] }} of {{ $readiness['total'] }} details captured.</span>
    </div>
</div>

@can('lead.enquiry.manage')
    {{-- Let the family fill it in themselves — the point of the whole layer. --}}
    @unless($lead->converted_student_id)
        <div class="d-flex flex-wrap align-items-center mb-3" style="gap:10px">
            @if($lead->application_no && ($lead->phone || $lead->email))
                <form action="{{ route('school.leads.application.request', $lead->id) }}" method="POST" class="d-inline">
                    @csrf
                    <button class="btn tpl-btn-ghost btn-sm"><i class="fas fa-paper-plane mr-1"></i> Ask the parent to fill this in</button>
                </form>
                <span class="text-muted" style="font-size:.75rem">
                    Sends {{ $lead->phone ?: $lead->email }} a link to
                    <a href="{{ route('public.admission.complete', $lead->school->slug) }}" target="_blank">the self-service page</a>
                    — they sign in with App. No. <strong>{{ $lead->application_no }}</strong> and their mobile number.
                </span>
            @else
                <span class="text-muted" style="font-size:.75rem">
                    <i class="fas fa-info-circle mr-1"></i>
                    @if(!$lead->application_no)
                        This lead has no application number, so the parent self-service link cannot be used yet.
                    @else
                        Add a mobile number or email to send the parent a self-service link.
                    @endif
                </span>
            @endif
        </div>
    @endunless

    <div class="accordion" id="applicationSections">
        @foreach($appSections as $sectionKey => $section)
            @php
                $sectionMissing = collect($section['fields'])
                    ->filter(fn ($f, $k) => ($f['required'] ?? false) && blank($appValues[$k] ?? null))
                    ->count();
                $sectionFilled = collect($section['fields'])
                    ->filter(fn ($f, $k) => filled($appValues[$k] ?? null))
                    ->count();
            @endphp
            <div class="card mb-2" style="border:1px solid #e2e8f0;box-shadow:none">
                <div class="card-header py-2 px-3" style="background:#fff;cursor:pointer" data-toggle="collapse" data-target="#app-sec-{{ $sectionKey }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <span style="font-weight:600;font-size:.86rem;color:#0f172a">
                            <i class="fas {{ $section['icon'] }} mr-1" style="color:#6366f1"></i> {{ $section['label'] }}
                        </span>
                        <span style="font-size:.72rem" class="text-muted">
                            {{ $sectionFilled }}/{{ count($section['fields']) }}
                            @if($sectionMissing)
                                <span style="background:#fee2e2;color:#b91c1c;font-weight:600;padding:1px 7px;border-radius:20px;margin-left:6px">{{ $sectionMissing }} required</span>
                            @endif
                            <i class="fas fa-chevron-down ml-2"></i>
                        </span>
                    </div>
                </div>
                <div id="app-sec-{{ $sectionKey }}" class="collapse" data-parent="#applicationSections">
                    <div class="card-body py-3">
                        <form action="{{ route('school.leads.application.save', $lead->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="section" value="{{ $sectionKey }}">
                            <div class="form-row">
                                @foreach($section['fields'] as $key => $field)
                                    @php($value = $appValues[$key] ?? null)
                                    @php($isWide = in_array($field['type'], ['textarea'], true))
                                    <div class="form-group {{ $isWide ? 'col-12' : 'col-md-4' }} mb-2">
                                        @if($field['type'] === 'checkbox')
                                            <div class="form-check mt-4">
                                                <input class="form-check-input" type="checkbox" name="data[{{ $key }}]" id="app-{{ $key }}" value="1" {{ ($value === '1' || $value === 1 || $value === true) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="app-{{ $key }}" style="font-size:.83rem">{{ $field['label'] }}</label>
                                            </div>
                                        @else
                                            <label class="small text-muted mb-1">
                                                {{ $field['label'] }}
                                                @if($field['required'] ?? false)<span class="text-danger">*</span>@endif
                                            </label>

                                            @if($field['type'] === 'textarea')
                                                <textarea name="data[{{ $key }}]" class="form-control form-control-sm" rows="2">{{ $value }}</textarea>
                                            @elseif($field['type'] === 'select')
                                                <select name="data[{{ $key }}]" class="form-control form-control-sm">
                                                    <option value="">—</option>
                                                    @foreach(\App\Support\Lead\ApplicationSchema::options($field['options']) as $optValue => $optLabel)
                                                        <option value="{{ $optValue }}" {{ (string) $value === (string) $optValue ? 'selected' : '' }}>{{ $optLabel }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="{{ $field['type'] === 'tel' ? 'text' : $field['type'] }}" name="data[{{ $key }}]" value="{{ $value }}" class="form-control form-control-sm">
                                            @endif
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                            <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-save mr-1"></i> Save {{ strtolower($section['label']) }}</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-muted mt-3 mb-0" style="font-size:.75rem">
        <i class="fas fa-info-circle mr-1"></i> Answers are saved section by section — partial capture is fine. Anything the enquiry already recorded (name, parent, mobile number, email) counts as answered without re-typing.
    </p>
@else
    <p class="text-muted" style="font-size:.85rem">You have read-only access to this application.</p>
@endcan
