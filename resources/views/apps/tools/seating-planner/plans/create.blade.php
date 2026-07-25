@extends('adminlte::page')
@section('title', 'New Seating Plan')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6"><h1 class="m-0"><i class="fas fa-plus mr-2"></i>New Seating Plan</h1></div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.index') }}">Seating Generator</a></li>
            <li class="breadcrumb-item"><a href="{{ route('school.apps.seating.plans.index') }}">Plans</a></li>
            <li class="breadcrumb-item active">New</li>
        </ol>
    </div>
</div>
@stop

@section('content')

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

@if($halls->isEmpty())
    <div class="alert alert-warning">
        You have no active halls yet. <a href="{{ route('school.apps.seating.halls.create') }}">Add a hall</a> before building a plan.
    </div>
@endif

<form action="{{ route('school.apps.seating.plans.store') }}" method="POST" id="planForm">
    @csrf
    <div class="row">
        <div class="col-lg-8">
            {{-- Step 1: Exam --}}
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><span class="badge badge-primary mr-1">1</span> Exam &amp; Sitting</h3></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Exam <span class="text-danger">*</span></label>
                            <select name="exam_id" id="exam_id" class="form-control" required>
                                <option value="">— Select exam —</option>
                                @foreach($exams as $exam)
                                    <option value="{{ $exam->id }}" data-name="{{ $exam->name }}" {{ old('exam_id') == $exam->id ? 'selected' : '' }}>{{ $exam->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Sitting Date</label>
                            <input type="date" name="sitting_date" id="sitting_date" class="form-control" value="{{ old('sitting_date') }}">
                            <small class="text-muted">One plan per exam-day sitting.</small>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Plan Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Half-Yearly — 24 Jun">
                    </div>
                </div>
            </div>

            {{-- Step 2: Scope --}}
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><span class="badge badge-primary mr-1">2</span> Classes &amp; Sections</h3></div>
                <div class="card-body">
                    @forelse($classes as $class)
                        <div class="mb-2 pb-2 border-bottom">
                            <strong>{{ $class->name }}</strong>
                            <div class="mt-1">
                                @forelse($class->sections as $section)
                                    <label class="mr-3 font-weight-normal">
                                        <input type="checkbox" class="scope-cb" name="scope[]" value="{{ $class->id }}:{{ $section->id }}"> {{ $section->name }}
                                    </label>
                                @empty
                                    <label class="mr-3 font-weight-normal">
                                        <input type="checkbox" class="scope-cb" name="scope[]" value="{{ $class->id }}:"> Whole class
                                    </label>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No classes found.</p>
                    @endforelse
                </div>
            </div>

            {{-- Step 3: Halls --}}
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><span class="badge badge-primary mr-1">3</span> Halls</h3></div>
                <div class="card-body">
                    <div class="row">
                        @foreach($halls as $hall)
                            <div class="col-md-6 mb-2">
                                <label class="font-weight-normal">
                                    <input type="checkbox" class="hall-cb" name="halls[]" value="{{ $hall->id }}" data-capacity="{{ $hall->capacity }}">
                                    {{ $hall->name }} <span class="badge badge-info">{{ $hall->capacity }} seats</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Step 4: Strategy --}}
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><span class="badge badge-primary mr-1">4</span> Strategy</h3></div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="d-block">Seating strategy</label>
                        <label class="mr-3 font-weight-normal"><input type="radio" name="strategy" value="interleaved" checked> Class interleaving <small class="text-muted">(recommended)</small></label>
                        <label class="mr-3 font-weight-normal"><input type="radio" name="strategy" value="snake"> Snake + interleave</label>
                        <label class="mr-3 font-weight-normal"><input type="radio" name="strategy" value="sequential"> Sequential (roll order)</label>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Fill order</label>
                            <select name="fill_order" class="form-control">
                                <option value="column" selected>Column-major (best for interleaving)</option>
                                <option value="row">Row-major</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group mb-0">
                            <label>Leave gap (skip every Nth seat)</label>
                            <input type="number" name="seat_gap" class="form-control" min="0" max="5" value="0">
                            <small class="text-muted">0 = fill every seat.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky summary --}}
        <div class="col-lg-4">
            <div class="card card-secondary sticky-top" style="top:70px;">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-balance-scale mr-1"></i> Capacity Check</h3></div>
                <div class="card-body text-center">
                    <div class="row">
                        <div class="col-6">
                            <h2 class="mb-0" id="poolCount">0</h2>
                            <small class="text-muted">Students <span id="poolSpin" class="d-none"><i class="fas fa-spinner fa-spin"></i></span></small>
                        </div>
                        <div class="col-6">
                            <h2 class="mb-0" id="capCount">0</h2>
                            <small class="text-muted">Seats</small>
                        </div>
                    </div>
                    <hr>
                    <div id="fitBadge" class="alert alert-secondary mb-0">Select classes &amp; halls</div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-block" {{ $halls->isEmpty() ? 'disabled' : '' }}>
                        <i class="fas fa-save mr-1"></i> Save Draft &amp; Continue
                    </button>
                    <a href="{{ route('school.apps.seating.plans.index') }}" class="btn btn-link btn-block">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
@stop

@section('js')
<script>
(function () {
    var token       = document.querySelector('#planForm input[name=_token]').value;
    var poolUrl     = "{{ route('school.apps.seating.plans.pool-preview') }}";
    var examSel     = document.getElementById('exam_id');
    var dateInp     = document.getElementById('sitting_date');
    var nameInp     = document.getElementById('name');
    var poolCountEl = document.getElementById('poolCount');
    var capCountEl  = document.getElementById('capCount');
    var fitBadge    = document.getElementById('fitBadge');
    var poolSpin    = document.getElementById('poolSpin');
    var nameTouched = false;

    nameInp.addEventListener('input', function () { nameTouched = true; });

    function autoName() {
        if (nameTouched) return;
        var opt = examSel.options[examSel.selectedIndex];
        var base = opt && opt.dataset.name ? opt.dataset.name : '';
        if (!base) return;
        var d = dateInp.value ? new Date(dateInp.value) : null;
        var suffix = d ? ' — ' + d.toLocaleDateString('en-GB', {day:'2-digit', month:'short'}) : '';
        nameInp.value = base + suffix;
    }

    function selectedScope() {
        return Array.prototype.slice.call(document.querySelectorAll('.scope-cb:checked')).map(function (c) { return c.value; });
    }
    function selectedCapacity() {
        return Array.prototype.slice.call(document.querySelectorAll('.hall-cb:checked'))
            .reduce(function (sum, c) { return sum + (parseInt(c.dataset.capacity) || 0); }, 0);
    }

    function renderFit(pool, cap) {
        poolCountEl.textContent = pool;
        capCountEl.textContent = cap;
        if (!examSel.value || pool === 0 || cap === 0) {
            fitBadge.className = 'alert alert-secondary mb-0';
            fitBadge.textContent = 'Select exam, classes & halls';
        } else if (pool > cap) {
            fitBadge.className = 'alert alert-danger mb-0';
            fitBadge.textContent = 'Over capacity by ' + (pool - cap) + ' — add halls';
        } else {
            fitBadge.className = 'alert alert-success mb-0';
            fitBadge.textContent = (cap - pool) + ' seats spare';
        }
    }

    var poolReq;
    function refreshPool() {
        var cap = selectedCapacity();
        if (!examSel.value) { renderFit(0, cap); return; }
        var scope = selectedScope();
        if (!scope.length) { renderFit(0, cap); return; }

        poolSpin.classList.remove('d-none');
        if (poolReq) poolReq.abort();
        poolReq = new XMLHttpRequest();
        poolReq.open('POST', poolUrl, true);
        poolReq.setRequestHeader('Content-Type', 'application/json');
        poolReq.setRequestHeader('X-CSRF-TOKEN', token);
        poolReq.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        poolReq.onload = function () {
            poolSpin.classList.add('d-none');
            if (poolReq.status === 200) {
                try { var r = JSON.parse(poolReq.responseText); renderFit(r.total || 0, selectedCapacity()); } catch (e) {}
            }
        };
        poolReq.onerror = function () { poolSpin.classList.add('d-none'); };
        poolReq.send(JSON.stringify({ exam_id: examSel.value, scope: scope }));
    }

    examSel.addEventListener('change', function () { autoName(); refreshPool(); });
    dateInp.addEventListener('change', autoName);
    document.querySelectorAll('.scope-cb').forEach(function (c) { c.addEventListener('change', refreshPool); });
    document.querySelectorAll('.hall-cb').forEach(function (c) { c.addEventListener('change', function () { renderFit(parseInt(poolCountEl.textContent) || 0, selectedCapacity()); }); });

    renderFit(0, 0);
})();
</script>
@stop
