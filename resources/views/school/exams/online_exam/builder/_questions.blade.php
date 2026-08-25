{{--
    Step 4 — Questions.

    The balance meter at the top is the difficulty profile of the whole paper —
    the visible payoff for tagging difficulty. Below it, questions are listed per
    section with a per-paper marks override (blank = inherit from the bank) and a
    move-between-sections control. The picker loads candidates over AJAX from the
    same pool the bank is drawn from, minus what's already on the paper.
--}}
@php
    $palette = ['#2f9e68', '#57a773', '#e0a800', '#e8833a', '#d9534f', '#868e96'];
@endphp

{{-- ── Balance meter ──────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover mb-3">
    <div class="tpl-card-head d-flex justify-content-between align-items-center">
        <h5 class="tpl-card-title mb-0"><i class="fas fa-balance-scale"></i> Difficulty balance</h5>
        <span class="text-muted small">{{ $questionCount }} {{ Str::plural('question', $questionCount) }} · {{ $totalMarks }} marks</span>
    </div>
    <div class="tpl-card-body">
        @if($questionCount === 0)
            <p class="text-muted mb-0">Add questions to see the paper's difficulty mix.</p>
        @else
            <div class="oe-balance mb-2">
                @foreach($balance as $i => $band)
                    @if($band['count'] > 0)
                        <span style="width:{{ $band['percent'] }}%; background:{{ $palette[$loop->index % count($palette)] }};"
                              title="{{ $band['label'] }}: {{ $band['count'] }} ({{ $band['percent'] }}%)">
                            {{ $band['percent'] >= 8 ? $band['count'] : '' }}
                        </span>
                    @endif
                @endforeach
            </div>
            <div class="d-flex flex-wrap" style="gap:14px;">
                @foreach($balance as $band)
                    <span class="small text-muted">
                        <i class="fas fa-square" style="color:{{ $palette[$loop->index % count($palette)] }}"></i>
                        {{ $band['label'] }} — {{ $band['count'] }} ({{ $band['percent'] }}%)
                    </span>
                @endforeach
            </div>

            {{--
                The leak pointing the other way. Practice mode shows the answer,
                so a question this cohort has drilled is not measuring the same
                thing it measures for a class seeing it cold. Advisory only —
                the teacher may well want a familiar question.
            --}}
            @if(!empty($exposure) && $exposure['exposed'] > 0)
                <div class="alert alert-warning mt-3 mb-0 py-2 px-3 small">
                    <i class="fas fa-bolt mr-1"></i>
                    <strong>{{ $exposure['exposed'] }} of {{ $exposure['total'] }}</strong>
                    {{ Str::plural('question', $exposure['exposed']) }} on this paper
                    {{ $exposure['exposed'] === 1 ? 'has' : 'have' }} already been practised by
                    {{ $exposure['threshold'] }}+ students, with the solution shown.
                    Scores on {{ $exposure['exposed'] === 1 ? 'it' : 'them' }} will read higher
                    than they should. Swap {{ $exposure['exposed'] === 1 ? 'it' : 'them' }} out if
                    this paper is meant to measure cold recall.
                </div>
            @endif
        @endif
    </div>
</div>

{{-- ── Questions per section ──────────────────────────────────────────── --}}
@foreach($exam->sections as $section)
    <div class="tpl-card no-hover mb-3">
        <div class="tpl-card-head d-flex justify-content-between align-items-center">
            <h5 class="tpl-card-title mb-0"><i class="fas fa-layer-group"></i> {{ $section->name }}
                <span class="text-muted small">· {{ $section->examQuestions->count() }} {{ Str::plural('question', $section->examQuestions->count()) }}</span>
                @if(!empty($section->difficulty_blueprint))
                    <span class="tpl-chip is-muted ml-1" title="Auto-fill targets this blueprint">
                        blueprint: {{ collect($section->difficulty_blueprint)->map(fn($n,$b) => ($bandOptions[$b] ?? $b).' '.$n)->implode(' · ') }}
                    </span>
                @endif
            </h5>
            @if($section->examQuestions->isNotEmpty())
                <form action="{{ route('school.online-exam.builder.sections.clear', [$exam, $section]) }}"
                      method="POST" class="m-0">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn tpl-btn-ghost btn-sm"
                            onclick="return confirm('Remove all {{ $section->examQuestions->count() }} questions from {{ $section->name }}? The questions stay in the bank.')">
                        <i class="fas fa-eraser mr-1"></i> Clear section
                    </button>
                </form>
            @endif
        </div>
        <div class="tpl-card-body p-0">
            @if($section->examQuestions->isEmpty())
                <p class="text-muted p-3 mb-0">No questions in this section yet — add some below.</p>
            @else
                <table class="table tpl-table mb-0">
                    <thead>
                        <tr>
                            <th class="tpl-td-num">#</th>
                            <th>Question</th>
                            <th style="width:110px;">Type</th>
                            <th style="width:110px;">Difficulty</th>
                            <th style="width:110px;">Marks</th>
                            <th style="width:150px;">Section</th>
                            <th style="width:90px;" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($section->examQuestions as $row)
                            @php $q = $row->question; $fid = 'oe-q-' . $row->id; @endphp
                            <tr>
                                <td class="tpl-td-num">{{ $loop->iteration }}</td>
                                <td>{!! \Illuminate\Support\Str::limit(strip_tags($q->question ?? ''), 110) !!}</td>
                                <td>
                                    <span class="tpl-chip is-muted">
                                        {{ $typeOptions[$q->question_type] ?? $q->question_type }}
                                    </span>
                                </td>
                                <td>{{ $bandOptions[$q->difficulty] ?? ($q->difficulty ?: '—') }}</td>
                                {{-- The row-edit inputs live in separate columns but all belong to one
                                     form (id below) via the HTML5 form= attribute — a <form> cannot
                                     span multiple <td>s without the browser reparenting it. --}}
                                <td>
                                    <input type="number" step="0.25" min="0" name="marks" form="{{ $fid }}"
                                           class="form-control form-control-sm" style="width:70px;"
                                           value="{{ $row->marks }}" placeholder="{{ $q->marks ?? 0 }}">
                                </td>
                                <td>
                                    <select name="online_exam_section_id" form="{{ $fid }}" class="form-control form-control-sm">
                                        @foreach($exam->sections as $opt)
                                            <option value="{{ $opt->id }}" @selected($opt->id === $section->id)>{{ $opt->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-right text-nowrap">
                                    <form id="{{ $fid }}" action="{{ route('school.online-exam.builder.questions.update', [$exam, $row->id]) }}"
                                          method="POST" class="d-inline m-0">
                                        @csrf @method('PUT')
                                        <button type="submit" class="tpl-icon-btn" title="Save marks / section"><i class="fas fa-check"></i></button>
                                    </form>
                                    <form action="{{ route('school.online-exam.builder.questions.detach', [$exam, $row->id]) }}"
                                          method="POST" class="d-inline m-0">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="tpl-icon-btn is-danger" title="Remove from paper"
                                                onclick="return confirm('Remove this question from the paper?')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endforeach

{{-- ── Picker ─────────────────────────────────────────────────────────── --}}
<div class="tpl-card no-hover tpl-form" id="oe-picker"
     data-pool-url="{{ route('school.online-exam.builder.question-pool', $exam) }}"
     data-attach-url="{{ route('school.online-exam.builder.questions.attach', $exam) }}">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-plus"></i> Add questions from the bank</h5>
    </div>
    <div class="tpl-card-body">
        <div class="row">
            <div class="col-md-3 form-group">
                <label class="small mb-1">@term('class')</label>
                {{-- Default to the paper's own class so the pool opens on this
                     paper's questions, not the whole school. Still switchable. --}}
                <select class="form-control form-control-sm" data-filter="school_class_id">
                    <option value="">Any</option>
                    @foreach($classes as $c)<option value="{{ $c->id }}" @selected($c->id === $exam->school_class_id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label class="small mb-1">@term('subject')</label>
                <select class="form-control form-control-sm" data-filter="subject_id">
                    <option value="">Any</option>
                    @foreach($subjects as $sub)<option value="{{ $sub->id }}" data-classes="{{ json_encode($subjectClassMap[$sub->id] ?? []) }}" @selected($sub->id === $exam->subject_id)>{{ $sub->name }}{{ $sub->subject_code ? ' ('.$sub->subject_code.')' : '' }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 form-group">
                <label class="small mb-1">Type</label>
                <select class="form-control form-control-sm" data-filter="question_type">
                    <option value="">Any</option>
                    @foreach($typeOptions as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2 form-group">
                <label class="small mb-1">Difficulty</label>
                <select class="form-control form-control-sm" data-filter="difficulty">
                    <option value="">Any</option>
                    @foreach($bandOptions as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4 form-group">
                <label class="small mb-1">@term('subject') topic</label>
                <select class="form-control form-control-sm" data-filter="question_topic_id">
                    <option value="">Any</option>
                    @foreach($topics as $t)
                        {{-- fullName() walks the whole loaded path; the old
                             one-hop version dropped the chapter off a sub-topic. --}}
                        <option value="{{ $t->id }}">{{ $t->fullName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 form-group d-flex align-items-end">
                <button type="button" class="btn tpl-btn-ghost btn-sm btn-block" id="oe-pool-load">
                    <i class="fas fa-search mr-1"></i> Load
                </button>
            </div>
        </div>

        {{-- ── Auto-fill: parameter-driven pick, no ticking boxes ─────────── --}}
        <div class="oe-autofill mt-1 mb-2 p-2" id="oe-autofill"
             data-url="{{ route('school.online-exam.builder.questions.auto-fill', $exam) }}"
             data-token="{{ csrf_token() }}">
            <div class="d-flex flex-wrap align-items-end" style="gap:10px;">
                <div>
                    <label class="small mb-1 d-block"><i class="fas fa-magic mr-1"></i> Auto-fill section</label>
                    <select id="oe-af-section" class="form-control form-control-sm" style="width:auto; display:inline-block;">
                        @foreach($exam->sections as $opt)
                            <option value="{{ $opt->id }}" data-blueprint="{{ !empty($opt->difficulty_blueprint) ? 1 : 0 }}"
                                    data-count="{{ !empty($opt->difficulty_blueprint) ? array_sum(array_map('intval', $opt->difficulty_blueprint)) : '' }}">
                                {{ $opt->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="oe-af-count-wrap">
                    <label class="small mb-1 d-block">How many</label>
                    <input type="number" id="oe-af-count" min="1" max="200" value="10"
                           class="form-control form-control-sm" style="width:90px; display:inline-block;">
                </div>
                <div>
                    <button type="button" class="btn tpl-btn-primary btn-sm" id="oe-af-go">
                        <i class="fas fa-bolt mr-1"></i> Auto-fill
                    </button>
                </div>
                <div class="small text-muted flex-fill" id="oe-af-hint" style="min-width:180px;">
                    Uses the filters above. Pick a subject / topic / type / difficulty, then Auto-fill.
                </div>
            </div>
        </div>

        <form id="oe-attach-form" method="POST" class="mt-2" style="display:none;">
            @csrf
            <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="mb-0"><input type="checkbox" id="oe-pool-all"> Select all</label>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <label class="mb-0 small">Add to</label>
                    <select name="online_exam_section_id" class="form-control form-control-sm" style="width:auto;">
                        @foreach($exam->sections as $opt)<option value="{{ $opt->id }}">{{ $opt->name }}</option>@endforeach
                    </select>
                    <button type="submit" class="btn tpl-btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Add selected</button>
                </div>
            </div>
            <div id="oe-pool-results" class="oe-pool-list"></div>
        </form>
        <p class="text-muted small mb-0" id="oe-pool-hint">Set filters and press Load to pick questions.</p>
    </div>
</div>

@push('css')
<style>
    .oe-pool-list { max-height:340px; overflow-y:auto; border:1px solid #eef2f7; border-radius:10px; }
    .oe-pool-row { display:flex; align-items:center; gap:10px; padding:8px 12px; border-bottom:1px solid #f1f5f9; }
    .oe-pool-row:last-child { border-bottom:none; }
    .oe-pool-row .q { flex:1; min-width:0; font-size:.88rem; }
    .oe-pool-row .meta { font-size:.72rem; color:#94a3b8; }
    .oe-autofill { border:1px dashed #d6dde6; border-radius:10px; background:#fbfdff; }
</style>
@endpush

@push('js')
<script>
(function () {
    var root = document.getElementById('oe-picker');
    if (!root) return;
    var poolUrl   = root.dataset.poolUrl,
        loadBtn   = document.getElementById('oe-pool-load'),
        form      = document.getElementById('oe-attach-form'),
        results   = document.getElementById('oe-pool-results'),
        hint      = document.getElementById('oe-pool-hint'),
        selectAll = document.getElementById('oe-pool-all');

    function esc(s){ var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function filters(){
        var params = new URLSearchParams();
        root.querySelectorAll('[data-filter]').forEach(function (el) {
            if (el.value) params.append(el.dataset.filter, el.value);
        });
        return params.toString();
    }

    // ── Subject follows Class ────────────────────────────────────────────
    // Pick a class and the Subject list narrows to that class's subjects, so
    // it isn't every class's subjects at once. No class = show all.
    var classSel = root.querySelector('[data-filter="school_class_id"]');
    var subjSel  = root.querySelector('[data-filter="subject_id"]');
    if (classSel && subjSel) {
        var subjOpts = Array.prototype.slice.call(subjSel.options);
        var syncSubjects = function () {
            var cid = parseInt(classSel.value, 10);
            subjOpts.forEach(function (opt) {
                if (!opt.value) return; // always keep "Any"
                var ids;
                try { ids = JSON.parse(opt.getAttribute('data-classes') || '[]'); }
                catch (e) { ids = []; }
                // No class picked → show all (globals included). Class picked →
                // only that class's subjects, matching the create/live-class pickers.
                var show = !classSel.value || ids.indexOf(cid) !== -1;
                opt.hidden = !show;
                opt.disabled = !show;
            });
            var cur = subjSel.options[subjSel.selectedIndex];
            if (cur && cur.value && cur.hidden) subjSel.value = ''; // reset if hidden
        };
        classSel.addEventListener('change', syncSubjects);
        syncSubjects();
    }

    loadBtn.addEventListener('click', function () {
        loadBtn.disabled = true;
        var orig = loadBtn.innerHTML;
        loadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        fetch(poolUrl + '?' + filters(), { headers:{'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (rows) {
                if (!rows.length) {
                    form.style.display = 'none';
                    hint.style.display = '';
                    hint.textContent = 'No unused questions match these filters.';
                    return;
                }
                results.innerHTML = rows.map(function (q) {
                    return '<label class="oe-pool-row">' +
                        '<input type="checkbox" name="questions[]" value="' + q.id + '">' +
                        '<span class="q">' + esc(q.question) +
                        '<span class="meta d-block">' + esc(q.type) + ' · ' + esc(q.difficulty) + ' · ' + q.marks + ' marks</span>' +
                        '</span></label>';
                }).join('');
                form.style.display = '';
                hint.style.display = 'none';
                if (selectAll) selectAll.checked = false;
            })
            .catch(function () { hint.style.display = ''; hint.textContent = 'Could not load questions. Try again.'; })
            .finally(function () { loadBtn.disabled = false; loadBtn.innerHTML = orig; });
    });

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            results.querySelectorAll('input[name="questions[]"]').forEach(function (el) { el.checked = selectAll.checked; });
        });
    }

    form.setAttribute('action', root.dataset.attachUrl);
    form.addEventListener('submit', function (e) {
        if (!results.querySelector('input[name="questions[]"]:checked')) {
            e.preventDefault();
            alert('Pick at least one question first.');
        }
    });

    // ── Auto-fill: reuse the same filters, POST straight through (no AJAX) ──
    var af = document.getElementById('oe-autofill');
    if (af) {
        var afSection = document.getElementById('oe-af-section'),
            afCount   = document.getElementById('oe-af-count'),
            afWrap    = document.getElementById('oe-af-count-wrap'),
            afHint    = document.getElementById('oe-af-hint'),
            afGo      = document.getElementById('oe-af-go');

        // A section with a blueprint governs its own counts — the "how many"
        // input would only mislead, so hide it and say so.
        function syncSectionMode() {
            var opt = afSection.options[afSection.selectedIndex];
            var hasBlueprint = opt && opt.dataset.blueprint === '1';
            afWrap.style.display = hasBlueprint ? 'none' : '';
            afHint.textContent = hasBlueprint
                ? 'This section has a difficulty blueprint (' + (opt.dataset.count || '?') + ' questions) — auto-fill matches it per band. Filters still narrow the pool.'
                : 'Uses the filters above. Pick a subject / topic / type / difficulty, then Auto-fill.';
        }
        afSection.addEventListener('change', syncSectionMode);
        syncSectionMode();

        afGo.addEventListener('click', function () {
            var f = document.createElement('form');
            f.method = 'POST';
            f.action = af.dataset.url;
            f.style.display = 'none';

            function hidden(name, value) {
                var i = document.createElement('input');
                i.type = 'hidden'; i.name = name; i.value = value;
                f.appendChild(i);
            }
            hidden('_token', af.dataset.token);
            hidden('online_exam_section_id', afSection.value);
            if (afWrap.style.display !== 'none' && afCount.value) hidden('count', afCount.value);

            // Carry the shared picker filters through verbatim.
            root.querySelectorAll('[data-filter]').forEach(function (el) {
                if (el.value) hidden(el.dataset.filter, el.value);
            });

            document.body.appendChild(f);
            f.submit();
        });
    }
})();
</script>
@endpush
