@extends('adminlte::page')

@section('title', $survey->exists ? 'Edit survey' : 'New survey')

@php
    $seedQuestions = $survey->exists
        ? $survey->questions->map(fn ($q) => [
            'type'       => $q->type->value,
            'prompt'     => $q->prompt,
            'help_text'  => $q->help_text,
            'is_required'=> (bool) $q->is_required,
            'choices'    => collect($q->choices())->pluck('label')->all(),
            'scale_min'  => $q->options['min'] ?? 1,
            'scale_max'  => $q->options['max'] ?? 5,
          ])->values()
        : collect([[ 'type' => 'single_choice', 'prompt' => '', 'help_text' => '', 'is_required' => true, 'choices' => ['', ''], 'scale_min' => 1, 'scale_max' => 5 ]]);
@endphp

@section('content_header')
<div class="d-flex flex-wrap align-items-center justify-content-between tpl-page-head">
    <div>
        <a href="{{ route('school.survey.index') }}" class="text-muted" style="font-size:12px;"><i class="fas fa-arrow-left"></i> All surveys</a>
        <h3 class="mb-0">{{ $survey->exists ? 'Edit survey' : 'Create survey' }}</h3>
    </div>
    <button type="submit" form="surveyForm" class="btn tpl-btn-primary"><i class="fas fa-save mr-1"></i> Save draft</button>
</div>
@stop

@section('content')
    @include('school.survey.partials.flash')

    <form id="surveyForm" method="POST"
          action="{{ $survey->exists ? route('school.survey.update', $survey) : route('school.survey.store') }}"
          class="tpl-form"
          x-data="surveyBuilder({{ Illuminate\Support\Js::from($seedQuestions) }}, {{ Illuminate\Support\Js::from($selectedRoleIds) }}, {{ Illuminate\Support\Js::from($selectedClassIds) }})">
        @csrf
        @if($survey->exists) @method('PUT') @endif

        <div class="row">
            {{-- Left: details + questions --}}
            <div class="col-lg-8">
                <div class="tpl-card no-hover">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Details</h5></div>
                    <div class="tpl-card-body">
                        <div class="form-group">
                            <label class="mb-1">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" value="{{ old('title', $survey->title) }}" class="form-control" required maxlength="255" placeholder="e.g. Term 1 parent satisfaction">
                        </div>
                        <div class="form-group mb-0">
                            <label class="mb-1">Description</label>
                            <textarea name="description" class="form-control" rows="2" maxlength="2000" placeholder="Shown to respondents at the top.">{{ old('description', $survey->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="tpl-card no-hover">
                    <div class="tpl-card-head">
                        <h5 class="tpl-card-title"><i class="fas fa-list-ol"></i> Questions</h5>
                        <span class="text-muted" style="font-size:12px;" x-text="`${questions.length} question(s)`"></span>
                    </div>
                    <div class="tpl-card-body">
                        <template x-for="(q, index) in questions" :key="index">
                            <div class="sv-qblock">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="tpl-chip is-muted" x-text="`Q${index + 1}`"></span>
                                    <div class="text-nowrap">
                                        <button type="button" class="tpl-icon-btn" @click="move(index, -1)" :disabled="index === 0" title="Move up"><i class="fas fa-arrow-up"></i></button>
                                        <button type="button" class="tpl-icon-btn" @click="move(index, 1)" :disabled="index === questions.length - 1" title="Move down"><i class="fas fa-arrow-down"></i></button>
                                        <button type="button" class="tpl-icon-btn is-danger" @click="removeQuestion(index)" :disabled="questions.length === 1" title="Remove"><i class="fas fa-trash"></i></button>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-8 form-group mb-2">
                                        <label class="mb-1">Question <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" :name="`questions[${index}][prompt]`" x-model="q.prompt" required maxlength="1000" placeholder="Type your question…">
                                    </div>
                                    <div class="col-md-4 form-group mb-2">
                                        <label class="mb-1">Type</label>
                                        <select class="form-control custom-select" :name="`questions[${index}][type]`" x-model="q.type">
                                            @foreach($questionTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group mb-2">
                                    <input type="text" class="form-control" :name="`questions[${index}][help_text]`" x-model="q.help_text" maxlength="1000" placeholder="Optional helper text">
                                </div>

                                <div x-show="needsOptions(q.type)" class="mb-2">
                                    <label class="mb-1 d-block">Options</label>
                                    <template x-for="(choice, ci) in q.choices" :key="ci">
                                        <div class="input-group input-group-sm mb-1">
                                            <input type="text" class="form-control" :name="`questions[${index}][choices][]`" x-model="q.choices[ci]" placeholder="Option text">
                                            <div class="input-group-append">
                                                <button type="button" class="btn tpl-btn-ghost" @click="q.choices.splice(ci, 1)"><i class="fas fa-times"></i></button>
                                            </div>
                                        </div>
                                    </template>
                                    <button type="button" class="btn tpl-btn-ghost btn-sm" @click="q.choices.push('')"><i class="fas fa-plus mr-1"></i> Add option</button>
                                </div>

                                <div x-show="q.type === 'rating'" class="form-row mb-2">
                                    <div class="col-6"><label class="mb-1">Scale min</label><input type="number" min="0" max="10" class="form-control" :name="`questions[${index}][scale_min]`" x-model="q.scale_min"></div>
                                    <div class="col-6"><label class="mb-1">Scale max</label><input type="number" min="1" max="10" class="form-control" :name="`questions[${index}][scale_max]`" x-model="q.scale_max"></div>
                                </div>

                                <label class="d-inline-flex align-items-center mb-0" style="gap:8px;cursor:pointer;">
                                    <input type="hidden" :name="`questions[${index}][is_required]`" value="0">
                                    <label class="tpl-switch mb-0"><input type="checkbox" :name="`questions[${index}][is_required]`" value="1" x-model="q.is_required"><span class="slider"></span></label>
                                    <span style="font-size:13px;">Required</span>
                                </label>
                            </div>
                        </template>

                        <button type="button" class="btn tpl-btn-ghost" @click="addQuestion()"><i class="fas fa-plus mr-1"></i> Add question</button>
                    </div>
                </div>
            </div>

            {{-- Right: settings + audience --}}
            <div class="col-lg-4">
                <div class="tpl-card no-hover">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-sliders-h"></i> Settings</h5></div>
                    <div class="tpl-card-body">
                        <div class="form-group">
                            <label class="mb-1">Kind</label>
                            <select name="kind" class="form-control custom-select">
                                @foreach($kinds as $value => $label)<option value="{{ $value }}" @selected(old('kind', $survey->kind?->value) === $value)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="mb-1">Closes at</label>
                            <input type="datetime-local" name="closes_at" class="form-control" value="{{ old('closes_at', $survey->closes_at?->format('Y-m-d\TH:i')) }}">
                            <small class="text-muted">Leave empty to keep open until closed manually.</small>
                        </div>
                        <div class="form-group">
                            <label class="mb-1">Repeat <i class="fas fa-redo text-muted"></i></label>
                            <select name="recurrence_freq" class="form-control custom-select">
                                <option value="">Does not repeat (one-off)</option>
                                @foreach($frequencies as $value => $label)<option value="{{ $value }}" @selected(old('recurrence_freq', $survey->recurrence['freq'] ?? '') === $value)>{{ $label }}</option>@endforeach
                            </select>
                            <small class="text-muted">A repeating feedback form re-opens each period for trend tracking.</small>
                        </div>
                        <div class="d-flex align-items-center mb-2" style="gap:8px;">
                            <label class="tpl-switch mb-0"><input type="hidden" name="is_anonymous" value="0"><input type="checkbox" id="sv-anon" name="is_anonymous" value="1" @checked(old('is_anonymous', $survey->is_anonymous)) @disabled($survey->isLocked())><span class="slider"></span></label>
                            <span style="font-size:13px;">Anonymous responses @if($survey->isLocked())<span class="text-muted">(locked)</span>@endif</span>
                        </div>
                        <div class="d-flex align-items-center" style="gap:8px;" id="sv-resubmit-row">
                            <label class="tpl-switch mb-0"><input type="hidden" name="allow_resubmit" value="0"><input type="checkbox" id="sv-resubmit" name="allow_resubmit" value="1" @checked(old('allow_resubmit', $survey->allow_resubmit && !$survey->is_anonymous))><span class="slider"></span></label>
                            <span style="font-size:13px;">Allow changing the answer <small class="text-muted sv-resubmit-note" style="display:none;">(off for anonymous surveys)</small></span>
                        </div>
                        <div class="d-flex align-items-center" style="gap:8px;">
                            <label class="tpl-switch mb-0"><input type="hidden" name="force_popup" value="0"><input type="checkbox" name="force_popup" value="1" @checked(old('force_popup', $survey->force_popup))><span class="slider"></span></label>
                            <span style="font-size:13px;">Important — prompt recipients on app open <i class="fas fa-bell text-muted" style="font-size:11px;"></i></span>
                        </div>
                    </div>
                </div>

                <div class="tpl-card no-hover">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-users"></i> Audience</h5></div>
                    <div class="tpl-card-body">
                        <div class="form-group">
                            <label class="mb-1">Who can respond</label>
                            <select name="audience_type" class="form-control custom-select">
                                @foreach($audiences as $value => $label)<option value="{{ $value }}" @selected(old('audience_type', $survey->audience_type?->value ?? 'internal') === $value)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="d-flex align-items-center mb-3" style="gap:8px;">
                            <label class="tpl-switch mb-0"><input type="hidden" name="one_per_device" value="0"><input type="checkbox" name="one_per_device" value="1" @checked(old('one_per_device', $survey->settings['one_per_device'] ?? true))><span class="slider"></span></label>
                            <span style="font-size:13px;">Public link: one response per device</span>
                        </div>

                        <label class="mb-1 d-block text-muted" style="font-size:12px;">By role (internal / mixed)</label>
                        @forelse($roles as $role)
                            <div class="sv-check">
                                <input type="checkbox" id="role-{{ $role->id }}" name="target_role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, old('target_role_ids', $selectedRoleIds)))>
                                <label for="role-{{ $role->id }}">{{ ucwords(str_replace('_', ' ', $role->name)) }}</label>
                            </div>
                        @empty
                            <small class="text-muted">No roles available.</small>
                        @endforelse

                        <label class="mb-1 d-block text-muted mt-3" style="font-size:12px;">By class</label>
                        @php $classAudience = old('class_audience', $selectedClassAudience ?? 'students'); @endphp
                        <div class="d-flex" style="gap:16px;" role="radiogroup" aria-label="Class recipients">
                            <label class="sv-check mb-0" style="cursor:pointer;">
                                <input type="radio" name="class_audience" value="students" @checked($classAudience !== 'parents')>
                                <span>Students</span>
                            </label>
                            <label class="sv-check mb-0" style="cursor:pointer;">
                                <input type="radio" name="class_audience" value="parents" @checked($classAudience === 'parents')>
                                <span>Parents / guardians</span>
                            </label>
                        </div>
                        <div class="sv-scroll mt-2">
                            @forelse($classes as $class)
                                <div class="sv-check">
                                    <input type="checkbox" id="class-{{ $class->id }}" name="target_class_ids[]" value="{{ $class->id }}" @checked(in_array($class->id, old('target_class_ids', $selectedClassIds)))>
                                    <label for="class-{{ $class->id }}">{{ $class->name }}</label>
                                </div>
                            @empty
                                <small class="text-muted">No classes available.</small>
                            @endforelse
                        </div>
                        <small class="text-muted d-block mt-2">Choosing <strong>Parents</strong> invites each student's guardian account instead of the student. Recipients are resolved when you publish.</small>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@section('css')
<style>
    /* Layout only — colors from the global tpl theme. */
    .sv-qblock { border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); background: var(--tpl-bg-soft); padding: 14px; margin-bottom: 14px; }
    .sv-check { display: flex; align-items: center; gap: 8px; font-size: 13px; margin-bottom: 4px; }
    .sv-check label { margin: 0; color: var(--tpl-text-2); }
    .sv-scroll { max-height: 180px; overflow-y: auto; padding-right: 4px; }
</style>
@stop

@section('js')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('surveyBuilder', (seedQuestions, seedRoles, seedClasses) => ({
                questions: seedQuestions,
                needsOptions(type) { return ['single_choice', 'multi_choice', 'dropdown'].includes(type); },
                addQuestion() { this.questions.push({ type: 'single_choice', prompt: '', help_text: '', is_required: true, choices: ['', ''], scale_min: 1, scale_max: 5 }); },
                removeQuestion(index) { if (this.questions.length > 1) this.questions.splice(index, 1); },
                move(index, delta) {
                    const to = index + delta;
                    if (to < 0 || to >= this.questions.length) return;
                    const [item] = this.questions.splice(index, 1);
                    this.questions.splice(to, 0, item);
                },
            }));
        });
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        // Anonymous surveys can't dedupe a resubmit, so "Allow changing the answer"
        // is disabled (and unchecked) while Anonymous is on. Mirrors the server guard.
        (function () {
            var anon = document.getElementById('sv-anon');
            var resubmit = document.getElementById('sv-resubmit');
            var note = document.querySelector('.sv-resubmit-note');
            if (!anon || !resubmit) return;
            function sync() {
                var on = anon.checked;
                resubmit.disabled = on;
                if (on) resubmit.checked = false;
                if (note) note.style.display = on ? 'inline' : 'none';
                resubmit.closest('#sv-resubmit-row').style.opacity = on ? '0.55' : '1';
            }
            anon.addEventListener('change', sync);
            sync();
        })();
    </script>
@stop
