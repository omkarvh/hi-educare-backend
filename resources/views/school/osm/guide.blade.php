@extends('adminlte::page')

@section('title', 'OSM — Guide')

@section('content_header')@stop

@section('content')
@include('school.osm.partials.header', ['activeTab' => 'guide'])

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h4 class="font-weight-bold">How On-Screen Marking (OSM) works</h4>
                <p class="text-muted">Digitize paper evaluation: scan answer sheets, mark them on-screen question-by-question, and get instant score reports — no red pen required.</p>

                <h6 class="font-weight-bold mt-4"><span class="badge badge-secondary mr-1">1</span> Create a session <small class="text-muted">(admin)</small></h6>
                <p>Go to <strong>Sessions → New Session</strong>. Choose the class/section, subject, and (optionally) link an exam &amp; exam type. Turn on <strong>Anonymous evaluation</strong> if you want evaluators to mark coded papers without seeing student names.</p>

                <h6 class="font-weight-bold mt-3"><span class="badge badge-secondary mr-1">2</span> Configure the question paper</h6>
                <p>On the session page, open the <strong>Question Paper</strong> tab and add each question with its maximum marks. Compulsory questions must be marked before a paper can be finished. The total is calculated for you.</p>

                <h6 class="font-weight-bold mt-3"><span class="badge badge-secondary mr-1">3</span> Upload answer sheets (PDF / image)</h6>
                <div class="pl-3 border-left" style="border-color: #6c757d !important;">
                    <p class="mb-2">Open the session you created (click its row on the <strong>Sessions</strong> list), then switch to the <strong><i class="fas fa-file-upload"></i> Answer Sheets</strong> tab.</p>
                    <p class="mb-2">In the upload area at the top of the tab:</p>
                    <ol class="pl-3 mb-2" style="font-size:0.9rem;">
                        <li>Click <strong>Add Row</strong> to add a student–file pairing line.</li>
                        <li>Select a <strong>student</strong> from the dropdown (students enrolled in this session's class/section appear here).</li>
                        <li>Choose the <strong>scanned file</strong> — accepted formats: <code>PDF</code>, <code>JPG</code>, <code>JPEG</code>, <code>PNG</code> (max 20 MB each).</li>
                        <li>Add as many rows as needed — you can upload multiple students at once.</li>
                        <li>Click <strong><i class="fas fa-upload"></i> Upload</strong>.</li>
                    </ol>
                    <p class="mb-0 text-muted" style="font-size:0.85rem;"><i class="fas fa-info-circle mr-1"></i> <strong>Re-uploading</strong> for an existing student replaces the previous file. Multi-page PDFs are supported and each page becomes a separate canvas during evaluation.</p>
                </div>

                <h6 class="font-weight-bold mt-3"><span class="badge badge-secondary mr-1">4</span> Assign evaluators</h6>
                <p>In the <strong>Evaluators</strong> tab, pick one or more staff. Unassigned papers are shared out round-robin. Teachers only ever see the papers assigned to them.</p>

                <h6 class="font-weight-bold mt-3"><span class="badge badge-secondary mr-1">5</span> Evaluate <small class="text-muted">(evaluator)</small></h6>
                <p>Open <strong>Evaluate</strong>, pick a bundle, and mark each question. Marks <strong>auto-save</strong> as you type, a timer tracks effort, and the running total updates live. Use <strong>Finish Paper</strong> when done, or <strong>Reject / UFM</strong> to flag a bad scan or unfair means.</p>

                <h6 class="font-weight-bold mt-3"><span class="badge badge-secondary mr-1">6</span> Moderation <small class="text-muted">(optional)</small></h6>
                <p>If <strong>Moderation</strong> is enabled on the session, evaluated papers route to the <strong>Moderation</strong> tab for a second-level review. The moderator can adjust scores or finalize papers directly.</p>

                <h6 class="font-weight-bold mt-3"><span class="badge badge-secondary mr-1">7</span> Reports</h6>
                <p>The <strong>Reports</strong> tab shows per-session progress, averages, and per-student breakdowns, with a PDF download and an evaluator-performance view. The <strong>Analytics</strong> page provides deeper insights: score distribution histograms, question-wise difficulty analysis, and comparative evaluator statistics.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="font-weight-bold"><i class="fas fa-info-circle text-info mr-1"></i> Good to know</h6>
                <ul class="pl-3 text-muted" style="font-size:0.88rem;">
                    <li class="mb-2">Pages render on a canvas so you can annotate them — tick, cross, underline, circle, highlight, and text. Notes auto-save and appear on the downloadable <strong>evaluated copy</strong>.</li>
                    <li class="mb-2">Answer-sheet files never have a public URL — every view is authenticated and tenant-scoped.</li>
                    <li class="mb-2">Anonymous mode hides identity from evaluators; names are revealed only in reports.</li>
                    <li class="mb-2">Every score change is audit-logged.</li>
                    <li class="mb-2"><strong>Sync to Report Card</strong> pushes finalized OSM scores into the exam-marks pipeline for the linked exam/subject.</li>
                </ul>
            </div>
        </div>

        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <h6 class="font-weight-bold"><i class="fas fa-route text-warning mr-1"></i> Quick navigation</h6>
                <ul class="pl-3 text-muted" style="font-size:0.88rem;">
                    <li class="mb-2"><strong>Upload</strong>: Sessions → click a session → Answer Sheets tab → upload area at top.</li>
                    <li class="mb-2"><strong>Evaluate</strong>: Evaluate tab → pick a bundle → mark each question.</li>
                    <li class="mb-2"><strong>PDF download</strong>: Answer Sheets tab → click the <i class="fas fa-file-pdf"></i> icon next to a sheet, or use the <i class="fas fa-file-download"></i> icon for the evaluated copy with annotations.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
