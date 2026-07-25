@extends('adminlte::page')
@section('title', 'New Support Ticket')

@section('content_header')
<div class="tpl-page-head">
    <div>
        <h3 class="mb-0"><i class="fas fa-life-ring text-primary mr-1"></i> New Support Ticket</h3>
        <small class="text-muted">Describe your issue or request — the platform team will respond here</small>
    </div>
</div>
@stop

@section('content')
@include('school.partials._alerts')

<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="tpl-card no-hover tpl-form">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-edit"></i> Ticket details</h5>
            </div>
            <form action="{{ route('school.support.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="tpl-card-body">
                    <div class="form-group">
                        <label for="subject">Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" id="subject" class="form-control form-control-lg"
                               value="{{ old('subject') }}" maxlength="160" placeholder="e.g. Unable to generate fee receipts" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="category">Category <span class="text-danger">*</span></label>
                            <select name="category" id="category" class="form-control" required>
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="priority">Priority <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-control" required>
                                @foreach($priorities as $p)
                                    <option value="{{ $p }}" {{ old('priority', 'normal') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="body">Message <span class="text-danger">*</span></label>
                        <textarea name="body" id="body" class="form-control" rows="7" maxlength="5000"
                                  placeholder="Tell us what happened, what you expected, and any steps to reproduce it." required>{{ old('body') }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label for="attachment"><i class="fas fa-paperclip text-muted mr-1"></i> Attachment <span class="text-muted">(optional)</span></label>
                        <input type="file" name="attachment" id="attachment" class="form-control-file">
                        <small class="text-muted">Screenshot or document up to 5 MB (jpg, png, pdf, doc, xls, txt, zip).</small>
                    </div>
                </div>
                <div class="tpl-card-foot">
                    <a href="{{ route('school.support.index') }}" class="btn tpl-btn-ghost">Cancel</a>
                    <button type="submit" class="btn tpl-btn-primary"><i class="fas fa-paper-plane mr-1"></i> Submit Ticket</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="tpl-card no-hover sticky-top" style="top: 20px;">
            <div class="tpl-card-head">
                <h5 class="tpl-card-title"><i class="fas fa-info-circle"></i> Before you submit</h5>
            </div>
            <div class="tpl-card-body">
                <ul class="pl-3 mb-0 text-muted" style="line-height:1.9;">
                    <li>Check the <a href="{{ route('school.knowledge-base.articles.index') }}">Help Center</a> — your answer may already be there.</li>
                    <li>Pick <strong>Urgent</strong> only for outages blocking daily operations.</li>
                    <li>Attach a screenshot for anything visual — it speeds up resolution.</li>
                    <li>You'll get replies in your notification bell and by email.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@stop
