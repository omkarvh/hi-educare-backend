@extends('adminlte::page')

@section('title', 'Bulk Question Upload')

@section('content_header')
<div class="tpl-page-head">
    <h3 class="mb-0">Bulk Question Upload</h3>
    <small class="text-muted">Import many questions from a CSV or Excel file</small>
</div>
@stop

@section('content')
    {{-- Success/Error Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            @if(session('success_count'))
                Successfully processed {{ session('success_count') }} out of {{ session('total_rows') }} rows.
            @endif
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <p><strong><i class="fas fa-exclamation-triangle"></i> Oops! There were some errors with your upload request.</strong></p>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('bulk_errors'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <p><strong><i class="fas fa-exclamation-triangle"></i> Some questions could not be uploaded.</strong></p>
            <p>Successfully processed {{ session('success_count') }} out of {{ session('total_rows') }} rows.</p>
            <p>Details for failed rows:</p>
            <ul class="list-unstyled">
                @foreach(session('bulk_errors') as $error)
                    <li>
                        <strong>Line {{ $error['line'] }}:</strong>
                        <ul>
                            @foreach($error['messages'] as $msg)
                                <li>{{ $msg }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="tpl-card no-hover tpl-form">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-upload"></i> Upload Question Data</h5>
        </div>
        <form action="{{ route('school.online-exam.question-bank.bulk-upload.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="tpl-card-body">
                <div class="form-group mb-0">
                    <label for="file">Upload CSV or Excel File <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <div class="custom-file">
                            <input type="file" name="file" class="custom-file-input @error('file') is-invalid @enderror" id="file" required>
                            <label class="custom-file-label" for="file">Choose file</label>
                        </div>
                        @error('file') <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span> @enderror
                    </div>
                    <small class="form-text text-muted">Supported formats: .csv, .xls, .xlsx</small>
                </div>

                {{-- Unchecked by default. A spreadsheet is where hundreds of
                     unchecked questions arrive at once; landing them as drafts
                     keeps them out of every paper picker until someone reads
                     them. --}}
                <div class="form-group mb-0 mt-3">
                    <label class="d-flex align-items-start mb-1">
                        <input type="checkbox" name="publish" value="1" class="mr-2 mt-1"
                               @checked(old('publish'))>
                        <span>
                            <strong>Publish these questions immediately</strong>
                            <small class="form-text text-muted mt-0">
                                Leave this off to import as <strong>drafts</strong>. Drafts are saved
                                in the bank but cannot be added to a paper or served in practice until
                                you publish them.
                            </small>
                        </span>
                    </label>
                </div>
            </div>
            <div class="tpl-card-foot">
                <a href="{{ route('school.online-exam.question-bank.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                <button type="submit" class="btn tpl-btn-primary">
                    <i class="fas fa-check mr-1"></i> Process Upload
                </button>
            </div>
        </form>
    </div>

    <div class="tpl-card no-hover mt-3">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Instructions &amp; Template</h5>
        </div>
        <div class="tpl-card-body">
            <p>
                The template carries <strong>one worked example per question type</strong> — the
                fastest way to learn the format is to open it and copy the row you need.
            </p>
            <p>
                <a href="{{ route('school.online-exam.question-bank.bulk-upload.template') }}" class="btn tpl-btn-ghost">
                    <i class="fas fa-download mr-1"></i> Download CSV Template
                </a>
            </p>

            <h6 class="mt-3">Always required</h6>
            <ul>
                {{-- Looped rather than implode()'d with markup in the glue:
                     `{{ }}` escapes, so the separating tags printed as literal
                     "</code>, <code>" text. Each key is still escaped here. --}}
                <li><code>question_type</code> — one of:
                    @foreach(array_keys($typeOptions) as $key)<code>{{ $key }}</code>@if(!$loop->last), @endif @endforeach
                </li>
                <li><code>class_name</code> and <code>subject_name</code> — must <strong>exactly match</strong> existing
                    {{ term('class', lower: true) }} and {{ term('subject', lower: true) }} names, and the
                    {{ term('subject', lower: true) }} must be assigned to that {{ term('class', lower: true) }}.</li>
                <li><code>question</code> and <code>marks</code>.</li>
            </ul>

            <h6 class="mt-3">The answer column depends on the type</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-2">
                    <thead class="thead-light">
                        <tr><th>Type</th><th>Columns to fill</th><th>Example</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>mcq_single</td><td><code>choices</code>, <code>answer</code></td>
                            <td><code>3 | 4 | 5</code> and <code>2</code> <small class="text-muted">(the 2nd option)</small></td>
                        </tr>
                        <tr>
                            <td>mcq_multi</td><td><code>choices</code>, <code>answer</code></td>
                            <td><code>2 | 3 | 4 | 5</code> and <code>1,3</code></td>
                        </tr>
                        <tr>
                            <td>true_false</td><td><code>answer</code></td>
                            <td><code>true</code> or <code>false</code></td>
                        </tr>
                        <tr>
                            <td>match_following</td><td><code>pairs</code></td>
                            <td><code>Dog=Puppy | Cat=Kitten</code></td>
                        </tr>
                        <tr>
                            <td>ordering</td><td><code>sequence</code></td>
                            <td><code>One | Two | Three</code> <small class="text-muted">(correct order)</small></td>
                        </tr>
                        <tr>
                            <td>fill_blanks</td><td><code>question</code>, <code>blanks</code></td>
                            <td>Question: <code>The capital of &#123;&#123;1&#125;&#125; is &#123;&#123;2&#125;&#125;.</code><br>
                                Blanks: <code>1: France | 2: Paris, paris</code></td>
                        </tr>
                        <tr>
                            <td>short_answer</td><td><code>accepted</code></td>
                            <td><code>Newton, Isaac Newton</code> — <strong>leave empty to grade by hand</strong></td>
                        </tr>
                        <tr>
                            <td>paragraph</td><td>—</td>
                            <td>Always graded by hand.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="small text-muted">
                <code>|</code> separates items, <code>,</code> separates alternatives within one item.
            </p>

            <h6 class="mt-3">Optional on every row</h6>
            <ul>
                <li><code>difficulty</code> —
                    @foreach(array_keys($bandOptions) as $key)<code>{{ $key }}</code>@if(!$loop->last), @endif @endforeach.
                    Defaults to the middle level. It drives paper blueprints, automatic marks and adaptive practice,
                    so it is worth filling in.</li>
                <li>
                    <code>topic</code> — created automatically if it does not exist yet. Write a
                    path to file it properly: <code>Algebra &gt; Quadratics &gt; Factorising</code>
                    creates the chapter, the topic and the sub-topic. A bare name becomes a
                    chapter.
                </li>
                <li><code>negative_marks</code>, <code>solution</code>, <code>tags</code> (comma-separated).</li>
            </ul>

            <h6 class="mt-3">Other notes</h6>
            <ul>
                <li>Basic HTML is supported in question text. Maths renders with KaTeX — write <code>$x^2$</code>.</li>
                <li>Duplicates (same {{ term('class', lower: true) }}, {{ term('subject', lower: true) }}, type,
                    question text and answer) are detected and skipped.</li>
                <li>Files from the old A/B/C/D template still import — those headers are recognised.</li>
            </ul>
        </div>
    </div>
@stop

@section('js')
<script>
    $(document).ready(function () {
        // Update the custom file input label when a file is selected
        $('#file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    });
</script>
@stop
