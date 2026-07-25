@extends('adminlte::page')

@section('title', 'OSM — Evaluate Paper')

@section('content_header')@stop

@section('css')
<style>
    .osm-ws { font-family:'Inter',sans-serif; }
    .osm-ws-topbar { display:flex; align-items:center; justify-content:space-between; background:#0f172a; color:#e2e8f0; padding:10px 16px; border-radius:8px; margin-bottom:12px; flex-wrap:wrap; gap:8px; }
    .osm-ws-topbar .meta { font-size:0.82rem; }
    .osm-ws-timer { font-family:monospace; font-size:1.05rem; font-weight:700; color:#a78bfa; }
    .osm-ws-grid { display:grid; grid-template-columns: 1fr 360px; gap:12px; }
    @media (max-width: 991px) { .osm-ws-grid { grid-template-columns: 1fr; } }
    .osm-viewer { background:#1e293b; border-radius:8px; overflow:hidden; height:78vh; display:flex; flex-direction:column; }
    .osm-anno-toolbar { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 8px; background:#0f172a; flex-wrap:wrap; }
    .osm-anno-toolbar .tools, .osm-anno-toolbar .pager { display:flex; align-items:center; gap:4px; }
    .osm-anno-toolbar button { background:#1e293b; color:#cbd5e1; border:1px solid #334155; border-radius:5px; width:30px; height:30px; font-size:0.8rem; cursor:pointer; }
    .osm-anno-toolbar button:hover { background:#334155; color:#fff; }
    .osm-anno-toolbar button.active { background:#7c3aed; color:#fff; border-color:#7c3aed; }
    .osm-anno-toolbar .divider { width:1px; height:20px; background:#334155; margin:0 4px; }
    .osm-anno-toolbar .colors i { display:inline-block; width:18px; height:18px; border-radius:50%; margin:0 2px; cursor:pointer; border:2px solid transparent; vertical-align:middle; }
    .osm-anno-toolbar .colors i.active { border-color:#fff; }
    .osm-anno-toolbar .pager span { color:#cbd5e1; font-size:0.8rem; min-width:54px; text-align:center; }
    .osm-canvas-scroll { flex:1 1 auto; overflow:auto; display:flex; justify-content:center; align-items:flex-start; padding:10px; background:#1e293b; }
    .osm-viewer .noanno { color:#cbd5e1; text-align:center; padding:40px; }
    .osm-panel { background:#fff; border:1px solid #e2e8f0; border-radius:8px; display:flex; flex-direction:column; height:78vh; }
    .osm-palette { display:flex; flex-wrap:wrap; gap:6px; padding:12px; border-bottom:1px solid #e2e8f0; overflow-y:auto; max-height:40%; }
    .osm-qbtn { width:46px; border:1px solid #cbd5e1; border-radius:6px; padding:5px 2px; text-align:center; cursor:pointer; background:#f8fafc; font-size:0.72rem; }
    .osm-qbtn .qn { font-weight:700; color:#0f172a; }
    .osm-qbtn .qm { color:#64748b; font-size:0.66rem; }
    .osm-qbtn.marked { background:#dcfce7; border-color:#86efac; }
    .osm-qbtn.zero { background:#fee2e2; border-color:#fca5a5; }
    .osm-qbtn.active { outline:2px solid #7c3aed; }
    .osm-markpad { padding:14px; flex:1 1 auto; overflow-y:auto; }
    .osm-given-input { font-size:1.4rem; font-weight:700; text-align:center; }
    .osm-ws-bottom { display:flex; justify-content:space-between; align-items:center; padding:12px; border-top:1px solid #e2e8f0; }
    .osm-total { font-size:1.1rem; font-weight:800; color:#0f172a; }
    .osm-save-state { font-size:0.72rem; color:#94a3b8; }
</style>
@stop

@php
    $questions = $session->questions;
    $isPdf = $answerSheet->is_pdf;
@endphp

@section('content')
<div class="osm-ws">
    @if(session('error'))
        <div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
    @endif

    <div class="osm-ws-topbar">
        <div class="d-flex align-items-center" style="gap:14px;">
            <a href="{{ route('school.osm.evaluate.index') }}" class="text-light"><i class="fas fa-arrow-left"></i></a>
            <div class="meta">
                <strong>{{ $session->title }}</strong><br>
                @if($session->anonymous_mode)
                    <span style="font-family:monospace;">Code: {{ $answerSheet->code }}</span>
                @else
                    {{ $answerSheet->student?->full_name ?? '—' }} · Roll {{ $answerSheet->student->roll_no ?? '—' }}
                @endif
                · {{ $answerSheet->page_count }} page(s)
            </div>
        </div>
        <div class="d-flex align-items-center" style="gap:18px;">
            <div><span class="osm-save-state" id="saveState">Ready</span></div>
            <div>Time <span class="osm-ws-timer" id="osmTimer">00:00:00</span></div>
            <div class="osm-total">Total: <span id="osmTotal">{{ rtrim(rtrim(number_format($answerSheet->marks->sum('marks_awarded'),2),'0'),'.') }}</span> / {{ rtrim(rtrim(number_format($session->total_marks,2),'0'),'.') }}</div>
            <a href="{{ route('school.osm.file.evaluated-pdf', $answerSheet) }}" target="_blank" class="text-light" title="Download evaluated copy"><i class="fas fa-file-download"></i></a>
        </div>
    </div>

    <div class="osm-ws-grid">
        {{-- Viewer + annotation canvas --}}
        <div class="osm-viewer">
            @if($answerSheet->file_path)
                <div class="osm-anno-toolbar">
                    <div class="tools">
                        @if($session->allow_annotations)
                            <button type="button" class="anno-tool active" data-tool="select" title="Select / move"><i class="fas fa-mouse-pointer"></i></button>
                            <button type="button" class="anno-tool" data-tool="pen" title="Pen — write freehand"><i class="fas fa-pen"></i></button>
                            <button type="button" class="anno-tool" data-tool="tick" title="Tick"><i class="fas fa-check"></i></button>
                            <button type="button" class="anno-tool" data-tool="cross" title="Cross"><i class="fas fa-times"></i></button>
                            <button type="button" class="anno-tool" data-tool="underline" title="Underline (drag)"><i class="fas fa-minus"></i></button>
                            <button type="button" class="anno-tool" data-tool="circle" title="Circle (drag)"><i class="far fa-circle"></i></button>
                            <button type="button" class="anno-tool" data-tool="highlight" title="Highlight (drag)"><i class="fas fa-highlighter"></i></button>
                            <button type="button" class="anno-tool" data-tool="text" title="Text comment"><i class="fas fa-font"></i></button>
                            <span class="divider"></span>
                            <span class="colors">
                                <i data-color="#e11d48" class="active" style="background:#e11d48"></i>
                                <i data-color="#2563eb" style="background:#2563eb"></i>
                                <i data-color="#16a34a" style="background:#16a34a"></i>
                                <i data-color="#0f172a" style="background:#0f172a"></i>
                            </span>
                            <span class="divider"></span>
                            <button type="button" id="annDelete" title="Delete selected"><i class="fas fa-trash"></i></button>
                        @else
                            <span style="color:#94a3b8;font-size:0.78rem;padding:4px;">Annotations disabled for this session</span>
                        @endif
                    </div>
                    <div class="pager">
                        <button type="button" id="annPrev" title="Previous page"><i class="fas fa-chevron-left"></i></button>
                        <span id="annPageLabel">1 / {{ max(1,$answerSheet->page_count) }}</span>
                        <button type="button" id="annNext" title="Next page"><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
                <div class="osm-canvas-scroll" id="osmCanvasScroll">
                    <canvas id="osmCanvas"></canvas>
                </div>
            @else
                <div class="noanno">No file uploaded for this paper.</div>
            @endif
        </div>

        {{-- Marking panel --}}
        <div class="osm-panel">
            <div class="osm-palette" id="osmPalette">
                @foreach($questions as $q)
                    @php $given = $marks[$q->id] ?? null; @endphp
                    <div class="osm-qbtn {{ $given !== null ? ($given == 0 ? 'zero' : 'marked') : '' }}"
                         data-qid="{{ $q->id }}" data-max="{{ $q->max_marks }}" data-min="{{ $q->min_marks }}"
                         data-label="{{ e($q->question_label) }}" data-compulsory="{{ $q->is_compulsory ? 1 : 0 }}">
                        <div class="qn">{{ $q->question_number }}</div>
                        <div class="qm"><span class="g">{{ $given !== null ? rtrim(rtrim(number_format($given,2),'0'),'.') : '–' }}</span>/{{ rtrim(rtrim(number_format($q->max_marks,2),'0'),'.') }}</div>
                    </div>
                @endforeach
                @if($questions->isEmpty())
                    <div class="text-muted small p-2">No question paper configured. Ask the admin to set it up first.</div>
                @endif
            </div>

            <div class="osm-markpad" id="osmMarkpad" style="display:none;">
                <div class="text-muted small mb-1">Question <span id="mpNo" class="font-weight-bold text-dark"></span> <span id="mpCompulsory" class="badge badge-warning">Compulsory</span></div>
                <div id="mpLabel" class="mb-1 font-weight-bold" style="font-size:0.85rem;color:#475569;"></div>
                <div id="mpQuestionText" class="mb-2 osm-qtext" style="font-size:0.85rem;color:#334155;max-height:30vh;overflow:auto;"></div>
                <label class="small text-muted mb-1">Marks awarded (max <span id="mpMax"></span>)</label>
                <input type="number" step="0.5" min="0" class="form-control osm-given-input mb-2" id="mpGiven">
                <label class="small text-muted mb-1">Comment (optional)</label>
                <textarea class="form-control" id="mpComment" rows="3"></textarea>
                <div class="text-right mt-2"><button class="btn btn-sm btn-outline-secondary" id="mpNext">Next question <i class="fas fa-arrow-right"></i></button></div>
            </div>
            <div class="osm-markpad text-muted text-center" id="osmHint">
                <i class="fas fa-hand-pointer fa-2x d-block mb-2" style="opacity:.3;"></i>
                Select a question above to enter marks.
            </div>

            <div class="osm-ws-bottom">
                <button class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#rejectModal"><i class="fas fa-flag mr-1"></i> Reject / UFM</button>
                <form action="{{ route('school.osm.evaluate.finish', $answerSheet) }}" method="POST" id="finishForm">
                    @csrf
                    <input type="hidden" name="elapsed_seconds" id="elapsedField" value="0">
                    <button type="submit" class="btn btn-sm btn-osm-primary"><i class="fas fa-check mr-1"></i> Finish Paper</button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Reject modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <form action="{{ route('school.osm.evaluate.reject', $answerSheet) }}" method="POST" id="rejectForm">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Reject Paper</h5><button class="close" data-dismiss="modal">×</button></div>
        <div class="modal-body">
            <label>Reason <span class="text-danger">*</span></label>
            <select name="reject_reason" id="rejectSelect" class="form-control" required>
                <option value="">-- Select reason --</option>
                <option>Illegible / poor scan</option>
                <option>Wrong / missing pages</option>
                <option>Unfair means (UFM) suspected</option>
                <option>Mismatched student</option>
                <option value="Other">Other (specify)</option>
            </select>
            <input type="text" id="rejectOther" class="form-control mt-2 d-none" maxlength="255" placeholder="Describe the reason…">
        </div>
        <div class="modal-footer"><button class="btn btn-default" data-dismiss="modal">Cancel</button><button class="btn btn-danger">Reject Paper</button></div>
    </form>
</div></div></div>
@stop

@section('js')
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-fabric.min.js') }}"></script>
<script src="{{ asset('local-cdn-cache/cdnjs-cloudflare-com-pdf.min.js') }}"></script>
<script src="{{ asset('js/osm-annotation-canvas.js') }}"></script>
<script>
$(function () {
    // ---------- Timer ----------
    var seconds = 0;
    function pad(n){ return String(n).padStart(2,'0'); }
    function tick(){
        seconds++;
        var h = Math.floor(seconds/3600), m = Math.floor((seconds%3600)/60), s = seconds%60;
        $('#osmTimer').text(pad(h)+':'+pad(m)+':'+pad(s));
        $('#elapsedField').val(seconds);
    }
    var timer = setInterval(tick, 1000);
    // Pause when tab hidden (per spec).
    document.addEventListener('visibilitychange', function(){
        if (document.hidden) { clearInterval(timer); }
        else { timer = setInterval(tick, 1000); }
    });

    // ---------- Marking ----------
    var saveUrl = '{{ route("school.osm.evaluate.save-mark", $answerSheet) }}';
    var maxTotal = {{ (float) $session->total_marks }};
    var $active = null;

    function setSaveState(t, cls){ $('#saveState').text(t).css('color', cls || '#94a3b8'); }

    function selectQ($btn){
        $('.osm-qbtn').removeClass('active');
        $btn.addClass('active');
        $active = $btn;
        window.osmActiveQuestionId = $btn.data('qid'); // link new annotations to this question
        $('#osmHint').hide(); $('#osmMarkpad').show();
        $('#mpNo').text($btn.find('.qn').text());
        $('#mpMax').text($btn.data('max'));
        $('#mpLabel').text($btn.data('label') || '');
        $('#mpQuestionText').html(questionTexts[$btn.data('qid')] || '');
        $('#mpCompulsory').toggle($btn.data('compulsory') == 1);
        var g = $btn.find('.qm .g').text();
        $('#mpGiven').val(g === '–' ? '' : g).attr('max', $btn.data('max'));
        // comment is loaded lazily from server map below
        $('#mpComment').val(comments[$btn.data('qid')] || '');
        $('#mpGiven').focus();
    }

    var comments = @json($comments);
    var questionTexts = @json($questions->pluck('question_text', 'id'));

    function recalcTotal(){
        var t = 0;
        $('.osm-qbtn').each(function(){
            var v = $(this).find('.qm .g').text();
            if (v !== '–') t += parseFloat(v) || 0;
        });
        $('#osmTotal').text(parseFloat(t.toFixed(2)));
    }

    function saveActive(){
        if (!$active) return;
        var qid = $active.data('qid');
        var max = parseFloat($active.data('max'));
        var val = $('#mpGiven').val();
        var awarded = val === '' ? null : Math.max(0, Math.min(parseFloat(val), max));
        if (awarded !== null) $('#mpGiven').val(awarded);

        setSaveState('Saving…', '#7c3aed');
        $.ajax({
            url: saveUrl, method: 'POST',
            data: { _token: '{{ csrf_token() }}', osm_question_id: qid, marks_awarded: awarded, comment: $('#mpComment').val() },
            success: function(res){
                comments[qid] = $('#mpComment').val();
                var $g = $active.find('.qm .g');
                $g.text(awarded === null ? '–' : parseFloat(awarded));
                $active.removeClass('marked zero');
                if (awarded !== null) $active.addClass(awarded == 0 ? 'zero' : 'marked');
                $('#osmTotal').text(res.running_total);
                setSaveState('Saved ✓', '#059669');
            },
            error: function(){ setSaveState('Save failed', '#dc2626'); }
        });
    }

    $(document).on('click', '.osm-qbtn', function(){ selectQ($(this)); });
    $('#mpGiven').on('change blur', saveActive);
    $('#mpComment').on('blur', saveActive);
    $('#mpGiven').on('keydown', function(e){ if(e.key === 'Enter'){ e.preventDefault(); saveActive(); $('#mpNext').click(); } });
    $('#mpNext').on('click', function(){
        if (!$active) return;
        var $n = $active.nextAll('.osm-qbtn').first();
        if ($n.length) selectQ($n);
    });

    // ---------- Annotation canvas ----------
    var annotator = null;
    @if($answerSheet->file_path)
    annotator = new OsmAnnotator({
        canvasId: 'osmCanvas',
        isPdf: {{ $isPdf ? 'true' : 'false' }},
        fileUrl: '{{ route("school.osm.file", $answerSheet) }}',
        pageCount: {{ max(1, $answerSheet->page_count) }},
        workerSrc: '{{ asset("local-cdn-cache/cdnjs-cloudflare-com-pdf.worker.min.js") }}',
        loadUrl: '{{ route("school.osm.evaluate.annotations", $answerSheet) }}',
        saveUrl: '{{ route("school.osm.evaluate.save-annotations", $answerSheet) }}',
        csrf: '{{ csrf_token() }}',
        allowAnnotations: {{ $session->allow_annotations ? 'true' : 'false' }},
        getActiveQuestionId: function(){ return window.osmActiveQuestionId || null; },
        onPageChange: function(n, total){ $('#annPageLabel').text(n + ' / ' + total); },
        onDirty: function(state){
            if (state === 'saving') setSaveState('Saving notes…', '#7c3aed');
            else if (state === 'saved') setSaveState('Saved ✓', '#059669');
            else if (state === 'error') setSaveState('Note save failed', '#dc2626');
        }
    });
    annotator.init();

    // Toolbar
    $('.anno-tool').on('click', function(){
        $('.anno-tool').removeClass('active'); $(this).addClass('active');
        annotator.setTool($(this).data('tool'));
    });
    $('.osm-anno-toolbar .colors i').on('click', function(){
        $('.osm-anno-toolbar .colors i').removeClass('active'); $(this).addClass('active');
        annotator.setColor($(this).data('color'));
    });
    $('#annDelete').on('click', function(){ annotator.deleteActive(); });
    $('#annPrev').on('click', function(){ annotator.prevPage(); });
    $('#annNext').on('click', function(){ annotator.nextPage(); });
    @endif

    // ---------- Reject "Other" free text ----------
    $('#rejectSelect').on('change', function(){
        var other = $(this).val() === 'Other';
        $('#rejectOther').toggleClass('d-none', !other);
        if (other) $('#rejectOther').focus();
    });
    $('#rejectForm').on('submit', function(e){
        if ($('#rejectSelect').val() === 'Other') {
            var txt = $.trim($('#rejectOther').val());
            if (!txt) { e.preventDefault(); $('#rejectOther').focus(); return; }
            // Send the free text as reject_reason instead of the literal "Other".
            $('#rejectSelect').append($('<option>').val(txt).text(txt)).val(txt);
        }
    });

    // Confirm finish carries the elapsed time + flushes any pending annotations.
    $('#finishForm').on('submit', function(){
        $('#elapsedField').val(seconds);
        if (annotator) annotator.flush();
    });
    window.addEventListener('beforeunload', function(){ if (annotator) annotator.flush(); });
});
</script>
@stop
