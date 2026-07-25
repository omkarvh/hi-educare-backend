{{-- Wizard form body — NO <script> here. Injected into the drawer via innerHTML
     (where inline scripts never execute), so all behaviour lives in the drawer
     shell / standalone page, wired through window.fswWirePreview(form).
     The same partial is reused by the full-page fallback. --}}
<form method="POST" action="{{ route('school.fee-setup-wizard.store') }}" id="fswForm"
      data-preview-url="{{ route('school.fee-setup-wizard.preview') }}"
      data-currency="{{ config('school.currency_symbol') }}">
    @csrf

    {{-- Step 1 — frequency preset --}}
    <div class="fw-card">
        <div class="fw-head">
            <span class="step-num">1</span><span class="step-title">How often do you collect tuition?</span>
            <div class="step-sub">This decides how many installments we create.</div>
        </div>
        <div class="fw-body">
            <div class="freq-grid">
                @foreach($frequencies as $key => $meta)
                    <label class="freq-opt">
                        <input type="radio" name="frequency" value="{{ $key }}" {{ $loop->first ? 'checked' : '' }} required>
                        <div class="freq-box">
                            <div class="ic"><i class="fas fa-calendar-alt"></i></div>
                            <div class="t">{{ $meta['label'] }}</div>
                            <div class="n">{{ $meta['count'] }} installment{{ $meta['count'] > 1 ? 's' : '' }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Step 2 — amount, start, name, fine --}}
    <div class="fw-card">
        <div class="fw-head">
            <span class="step-num">2</span><span class="step-title">Amount &amp; schedule</span>
            <div class="step-sub">The yearly total is split evenly across the installments.</div>
        </div>
        <div class="fw-body">
            <div class="row">
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Structure name</label>
                    <input type="text" name="group_name" class="form-control"
                           value="{{ old('group_name', 'Tuition Fees' . ($sessionName ? ' ' . $sessionName : '')) }}" required>
                    <small class="fw-muted">You'll assign this to classes from "Assign Fees".</small>
                </div>
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Total tuition for the year</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text">{{ config('school.currency_symbol') }}</span></div>
                        <input type="number" name="total_amount" id="fswTotal" class="form-control"
                               min="1" step="0.01" value="{{ old('total_amount') }}" placeholder="e.g. 24000" required>
                    </div>
                </div>
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">First installment due date</label>
                    <input type="date" name="start_date" id="fswStart" class="form-control"
                           value="{{ old('start_date', $defaultStart) }}" required>
                    <small class="fw-muted">Later installments follow automatically.</small>
                </div>
                <div class="form-group col-md-3">
                    <label class="font-weight-bold">Late fine</label>
                    <select name="fine_type" id="fswFineType" class="form-control">
                        <option value="none">No fine</option>
                        <option value="fixed">Fixed amount</option>
                        <option value="percentage">Percentage</option>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label class="font-weight-bold">Fine value</label>
                    <input type="number" name="fine_amount" id="fswFineAmount" class="form-control" min="0" step="0.01" value="0" disabled>
                </div>
                <div class="form-group col-md-6">
                    <label class="font-weight-bold">Show each installment in advance</label>
                    <div class="input-group">
                        <input type="number" name="lead_days" id="fswLeadDays" class="form-control" min="0" max="90" step="1" value="0">
                        <div class="input-group-append"><span class="input-group-text">days before its due date</span></div>
                    </div>
                    <small class="fw-muted">Parents see an installment from its demand date. Leave 0 to show it on the due date; each month still appears in its own turn.</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Step 3 — live preview --}}
    <div class="fw-card">
        <div class="fw-head">
            <span class="step-num">3</span><span class="step-title">Preview &amp; create</span>
            <div class="step-sub">This is exactly what will be created. Nothing is saved until you click Create.</div>
        </div>
        <div class="fw-body">
            <div id="fswPreviewArea">
                <p class="fw-muted mb-0">Enter a total amount above to see the schedule.</p>
            </div>
            <div class="fw-hint">
                <i class="fas fa-info-circle mr-1"></i>
                Tuition here is one continuous ledger — you never "carry forward" unpaid dues between years.
                Anything still owed simply stays visible on Collect Fees.
            </div>
        </div>
    </div>

    <div class="fw-form-actions">
        <button type="submit" class="btn btn-primary" id="fswSubmit" disabled>
            <i class="fas fa-check mr-1"></i> Create Fee Structure
        </button>
    </div>
</form>
