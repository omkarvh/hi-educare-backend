@extends('adminlte::page')

@section('title', 'Evaluated Papers')

@section('content_header')
    <h1 class="m-0" style="font-weight:700;font-size:1.5rem;color:#0f172a;">Evaluated Papers</h1>
    <p class="text-muted mb-0" style="font-size:0.9rem;">For {{ $student->first_name }} {{ $student->last_name }}</p>
@stop

@section('content')
<div class="row">
    @forelse($sheets as $sheet)
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="font-weight-bold mb-1">{{ $sheet->session->subject->name ?? term('subject') }}</h5>
                    <div class="text-muted mb-2" style="font-size:0.82rem;">{{ $sheet->session->title }}</div>
                    <div class="h3 font-weight-bold text-success mb-0">
                        {{ $sheet->total_score !== null ? rtrim(rtrim(number_format($sheet->total_score,2),'0'),'.') : '—' }}
                        <small class="text-muted" style="font-size:1rem;">/ {{ rtrim(rtrim(number_format($sheet->session->total_marks,2),'0'),'.') }}</small>
                    </div>
                    <a href="{{ route('parent.osm.show', $sheet) }}" class="btn btn-sm btn-outline-primary btn-block mt-3"><i class="fas fa-eye mr-1"></i> View Breakdown</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card shadow-sm"><div class="card-body text-center text-muted py-5">
                <i class="fas fa-pen-nib fa-2x d-block mb-2" style="opacity:.25;"></i>
                No evaluated papers have been published yet.
            </div></div>
        </div>
    @endforelse
</div>
@stop
