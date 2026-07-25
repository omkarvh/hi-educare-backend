{{-- Exam wizard body — NO <script> (injected via innerHTML where inline scripts
     never run). All behaviour is in the drawer shell / standalone page, wired
     through window.eswWirePreview(form). Reused by the full-page fallback. --}}
<form method="POST" action="{{ route('school.exam-setup-wizard.store') }}" id="eswForm"
      data-preview-url="{{ route('school.exam-setup-wizard.preview') }}"
      data-grades-exist="{{ $gradesExist ? '1' : '0' }}">
    @csrf

    {{-- Step 1 — exam details --}}
    <div class="ew-card">
        <div class="ew-head">
            <span class="step-num">1</span><span class="step-title">Exam details</span>
            <div class="step-sub">Name the exam and set its date range.</div>
        </div>
        <div class="ew-body">
            <div class="row">
                <div class="form-group col-md-12">
                    <label class="font-weight-bold">Exam name</label>
                    <input type="text" name="exam_name" class="form-control"
                           value="{{ old('exam_name', 'Half-Yearly Examination' . ($sessionName ? ' ' . $sessionName : '')) }}" required>
                </div>
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Start date</label>
                    <input type="date" name="start_date" id="eswStart" class="form-control" value="{{ old('start_date', $defaultStart) }}" required>
                </div>
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">End date</label>
                    <input type="date" name="end_date" id="eswEnd" class="form-control" value="{{ old('end_date', $defaultStart) }}" required>
                </div>
            </div>
        </div>
    </div>

    {{-- Step 2 — component builder --}}
    <div class="ew-card">
        <div class="ew-head">
            <span class="step-num">2</span><span class="step-title">How is each subject marked?</span>
            <div class="step-sub">Add every component a subject carries — Theory, Practical, Periodic Test, Notebook, SEA… as many as you need.</div>
        </div>
        <div class="ew-body">
            <div class="ew-muted mb-1">Quick fill:</div>
            <div class="ew-presets" id="eswPresets" data-presets='@json($presets)'>
                @foreach($presets as $key => $meta)
                    <button type="button" class="ew-preset-btn" data-preset="{{ $key }}">
                        {{ $meta['label'] }} <span class="ew-preset-sub">{{ $meta['desc'] }}</span>
                    </button>
                @endforeach
            </div>

            <table class="ew-comp-table" id="eswCompTable">
                <thead>
                    <tr>
                        <th style="width:40%;">Component</th>
                        <th style="width:18%;">Short code</th>
                        <th style="width:16%;">Max</th>
                        <th style="width:16%;">Pass</th>
                        <th style="width:10%;"></th>
                    </tr>
                </thead>
                <tbody id="eswCompRows"><!-- rows injected by JS --></tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align:right;font-weight:600;color:#475569;">Total maximum</td>
                        <td id="eswCompTotal" style="font-weight:700;color:#0f172a;">0</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>

            <button type="button" class="ew-add-btn" id="eswAddComp"><i class="fas fa-plus mr-1"></i> Add component</button>
        </div>
    </div>

    {{-- Step 3 — classes --}}
    <div class="ew-card">
        <div class="ew-head">
            <span class="step-num">3</span><span class="step-title">Which classes sit this exam?</span>
            <div class="step-sub">The pattern is applied to every subject of each class you pick.</div>
        </div>
        <div class="ew-body">
            @if(count($classes) === 0)
                <p class="ew-muted mb-0">No classes found. Create classes and map subjects first.</p>
            @else
                <label class="ew-checkall"><input type="checkbox" id="eswSelectAll"> Select all classes</label>
                <div class="class-grid">
                    @foreach($classes as $c)
                        <label class="class-opt {{ $c['subjects'] === 0 ? 'is-empty' : '' }}">
                            <input type="checkbox" name="class_ids[]" value="{{ $c['id'] }}" {{ $c['subjects'] === 0 ? 'disabled' : '' }}>
                            <span class="class-name">{{ $c['name'] }}</span>
                            <span class="class-sub">{{ $c['subjects'] }} subject{{ $c['subjects'] == 1 ? '' : 's' }}</span>
                        </label>
                    @endforeach
                </div>
                <small class="ew-muted d-block mt-2">@terms('class') with no {{ terms('subject', lower: true) }} mapped are greyed out — map {{ terms('subject', lower: true) }} to them first.</small>
            @endif
        </div>
    </div>

    {{-- Step 4 — preview --}}
    <div class="ew-card">
        <div class="ew-head">
            <span class="step-num">4</span><span class="step-title">Preview &amp; create</span>
            <div class="step-sub">Nothing is saved until you click Create.</div>
        </div>
        <div class="ew-body">
            <div id="eswPreviewArea">
                <p class="ew-muted mb-0">Pick a pattern and one or more classes to see what will be created.</p>
            </div>
        </div>
    </div>

    <div class="ew-form-actions">
        <button type="submit" class="btn btn-primary" id="eswSubmit" disabled>
            <i class="fas fa-check mr-1"></i> Create Exam &amp; Mark Setup
        </button>
    </div>
</form>
