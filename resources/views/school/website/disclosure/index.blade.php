@extends('adminlte::page')
@section('title', 'Mandatory Disclosure')

@section('content_header')
    <div class="swb-page-head d-flex justify-content-between align-items-center">
        <div><h1><i class="fas fa-clipboard-check mr-2" style="color:var(--tpl-primary)"></i> CBSE Mandatory Disclosure</h1><p>Public disclosure as per CBSE Affiliation Bye-Laws. Greyed hints are pre-filled from your ERP. Add your own rows if the CBSE format changes.</p></div>
        <a href="{{ route('school.website.dashboard') }}" class="btn swb-btn-ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>
@stop

@section('content')
@include('school.website._flash')

<form action="{{ route('school.website.disclosure.update') }}" method="POST" enctype="multipart/form-data" id="discForm">
    @csrf @method('PUT')
    @foreach($schema as $category => $group)
        <div class="swb-card mb-3">
            <div class="swb-card-head"><h3><span class="swb-chip swb-chip-indigo mr-1">{{ $category }}</span> {{ $group['label'] }}</h3></div>
            <div class="swb-card-pad">
                <div class="row">
                    @foreach($group['fields'] as $fieldKey => $label)
                        @php
                            $row = $saved[$fieldKey] ?? null;
                            $isDoc = ($group['value_type'] ?? 'text') === 'document';
                            $placeholder = $prefill[$fieldKey] ?? '';
                        @endphp
                        <div class="col-md-6 form-group">
                            <label>{{ $label }}</label>
                            @if($isDoc)
                                @if($row && $row->value_type === 'document' && $row->value)
                                    <div class="mb-1"><a href="{{ \App\Support\Media::url($row->value) }}" target="_blank" class="swb-chip swb-chip-green"><i class="fas fa-file-pdf mr-1"></i> Uploaded — view</a></div>
                                @endif
                                <input type="file" name="files[{{ $fieldKey }}]" class="form-control-file" accept="application/pdf,image/*">
                            @else
                                <input type="text" name="fields[{{ $fieldKey }}]" class="form-control"
                                       value="{{ $row->value ?? '' }}"
                                       placeholder="{{ $placeholder ?: 'Enter '.$label }}">
                            @endif
                        </div>
                    @endforeach

                    {{-- School-added rows in this category --}}
                    @foreach($customRows[$category] ?? [] as $extra)
                        <div class="col-md-6 form-group">
                            <label>{{ $extra->field_label }}
                                <button type="button" class="swb-icon-btn is-danger swb-del-row" title="Remove this row" form="delRow{{ $extra->id }}" onclick="if(confirm('Remove this row?'))document.getElementById('delRow{{ $extra->id }}').submit()"><i class="fas fa-trash"></i></button>
                                <span class="swb-chip swb-chip-gray ml-1">custom</span>
                            </label>
                            @if($extra->value_type === 'document')
                                @if($extra->value)
                                    <div class="mb-1"><a href="{{ \App\Support\Media::url($extra->value) }}" target="_blank" class="swb-chip swb-chip-green"><i class="fas fa-file-pdf mr-1"></i> Uploaded — view</a></div>
                                @endif
                                <input type="file" name="custom_files[{{ $extra->id }}]" class="form-control-file" accept="application/pdf,image/*">
                            @else
                                <input type="text" name="custom_fields[{{ $extra->id }}]" class="form-control" value="{{ $extra->value }}">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach

    {{-- Additional Information (custom-only category) --}}
    @if(!empty($customRows[\App\Services\SchoolWebsite\DisclosureService::EXTRA_CATEGORY]))
        <div class="swb-card mb-3">
            <div class="swb-card-head"><h3><span class="swb-chip swb-chip-indigo mr-1">{{ \App\Services\SchoolWebsite\DisclosureService::EXTRA_CATEGORY }}</span> Additional Information</h3></div>
            <div class="swb-card-pad">
                <div class="row">
                    @foreach($customRows[\App\Services\SchoolWebsite\DisclosureService::EXTRA_CATEGORY] as $extra)
                        <div class="col-md-6 form-group">
                            <label>{{ $extra->field_label }}
                                <button type="button" class="swb-icon-btn is-danger swb-del-row" title="Remove this row" onclick="if(confirm('Remove this row?'))document.getElementById('delRow{{ $extra->id }}').submit()"><i class="fas fa-trash"></i></button>
                            </label>
                            @if($extra->value_type === 'document')
                                @if($extra->value)
                                    <div class="mb-1"><a href="{{ \App\Support\Media::url($extra->value) }}" target="_blank" class="swb-chip swb-chip-green"><i class="fas fa-file-pdf mr-1"></i> Uploaded — view</a></div>
                                @endif
                                <input type="file" name="custom_files[{{ $extra->id }}]" class="form-control-file" accept="application/pdf,image/*">
                            @else
                                <input type="text" name="custom_fields[{{ $extra->id }}]" class="form-control" value="{{ $extra->value }}">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Add a custom row --}}
    <div class="swb-card mb-3" style="border:1.5px dashed var(--tpl-primary-border);background:#fafaff">
        <div class="swb-card-head"><h3><i class="fas fa-plus-circle mr-1" style="color:var(--tpl-primary)"></i> Add Your Own Row</h3></div>
        <div class="swb-card-pad">
            <p class="text-muted small mb-3">CBSE updated the format, or your school needs an extra disclosure? Add it here — it appears on the public page under the section you pick.</p>
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Section</label>
                    <select name="new_category" class="form-control">
                        @foreach($categories as $cKey => $cLabel)
                            <option value="{{ $cKey }}">{{ $cKey }} — {{ $cLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Row title</label>
                    <input type="text" name="new_label" class="form-control" maxlength="150" placeholder="e.g. Copy of Land Certificate">
                </div>
                <div class="form-group col-md-2">
                    <label>Type</label>
                    <select name="new_type" class="form-control" id="newType">
                        <option value="text">Text</option>
                        <option value="document">Document</option>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Value</label>
                    <input type="text" name="new_value" class="form-control" id="newValueText" placeholder="Text value">
                    <input type="file" name="new_file" class="form-control-file mt-1" id="newValueFile" accept="application/pdf,image/*" style="display:none">
                </div>
            </div>
        </div>
    </div>

    <div class="text-right mb-4"><button class="btn swb-btn" style="padding:10px 24px"><i class="fas fa-save"></i> Save Disclosure</button></div>
</form>

{{-- Hidden delete forms (outside the main form — forms cannot nest) --}}
@foreach($customRows as $rows)
    @foreach($rows as $extra)
        <form id="delRow{{ $extra->id }}" action="{{ route('school.website.disclosure.custom.destroy', $extra->id) }}" method="POST" class="d-none">
            @csrf @method('DELETE')
        </form>
    @endforeach
@endforeach
@stop

@section('css')
    @include('school.website._styles')
<style>
    .swb-del-row{width:26px;height:26px;font-size:.7rem;vertical-align:middle}
</style>
@stop

@section('js')
<script>
    document.getElementById('newType').addEventListener('change', function () {
        var isDoc = this.value === 'document';
        document.getElementById('newValueText').style.display = isDoc ? 'none' : '';
        document.getElementById('newValueFile').style.display = isDoc ? '' : 'none';
    });
</script>
@stop
