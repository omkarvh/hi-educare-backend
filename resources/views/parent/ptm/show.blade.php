@extends('adminlte::page')

@section('title', 'PTM — ' . $meeting->title)

@section('content_header')
    <a href="{{ route('parent.ptm.index') }}" class="text-muted" style="font-size:0.85rem;"><i class="fas fa-arrow-left mr-1"></i> Back to meetings</a>
@stop

@php
    $attBadge = ['pending'=>'secondary','present'=>'success','absent'=>'danger','rescheduled'=>'warning'];
    $attLabel = ['pending'=>'Awaiting','present'=>'You attended','absent'=>'Marked absent','rescheduled'=>'Rescheduled'];
@endphp

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">×</button>{{ session('error') }}</div>
@endif

{{-- Meeting header --}}
<div class="card shadow-sm" style="border-radius:12px;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h4 style="font-weight:700;color:#0f172a;">{{ $meeting->title }}</h4>
                <div class="text-muted" style="font-size:0.9rem;">
                    <div><i class="far fa-calendar mr-2"></i>{{ $meeting->meeting_date?->format('l, d M Y') }}
                        @if($meeting->start_time) · {{ \Illuminate\Support\Carbon::parse($meeting->start_time)->format('h:i A') }}@endif</div>
                    <div><i class="fas fa-map-marker-alt mr-2"></i>{{ ucfirst($meeting->mode) }} ·
                        @if($meeting->mode === 'online' && $meeting->online_link)
                            <a href="{{ $meeting->online_link }}" target="_blank" rel="noopener">Join link</a>
                        @else {{ $meeting->venue ?: 'School campus' }} @endif
                    </div>
                </div>
            </div>
            <span class="badge badge-{{ $attBadge[$invitation->attendance_status] ?? 'secondary' }}" style="font-size:0.8rem;">{{ $attLabel[$invitation->attendance_status] ?? ucfirst($invitation->attendance_status) }}</span>
        </div>
        @if($meeting->description)
            <hr><p class="mb-0" style="font-size:0.9rem;color:#475569;">{{ $meeting->description }}</p>
        @endif
    </div>
</div>

{{-- Teacher remarks --}}
<div class="card shadow-sm" style="border-radius:12px;">
    <div class="card-header bg-white"><strong><i class="fas fa-comment-dots text-primary mr-1"></i> Teacher Remarks</strong></div>
    <div class="card-body">
        @forelse($remarks as $rem)
            <div class="mb-3 @if(!$loop->last) pb-3 border-bottom @endif">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted" style="font-size:0.82rem;"><i class="fas fa-user-tie mr-1"></i>{{ $rem->staff->user->name ?? 'Teacher' }}</span>
                    @if($rem->overall_rating)
                        <span>@for($i=1;$i<=5;$i++)<i class="fas fa-star {{ $i <= $rem->overall_rating ? 'text-warning' : 'text-muted' }}" style="font-size:0.8rem;"></i>@endfor</span>
                    @endif
                </div>
                @if($rem->performance_remark)<p class="mb-1"><strong>Performance:</strong> {{ $rem->performance_remark }}</p>@endif
                @if($rem->attendance_remark)<p class="mb-1"><strong>Attendance:</strong> {{ $rem->attendance_remark }}</p>@endif
                @if($rem->behaviour_remark)<p class="mb-0"><strong>Behaviour:</strong> {{ $rem->behaviour_remark }}</p>@endif
            </div>
        @empty
            <div class="text-muted text-center py-3"><i class="fas fa-inbox fa-2x d-block mb-2" style="opacity:.2;"></i>No remarks have been shared yet.</div>
        @endforelse
    </div>
</div>

{{-- Parent feedback --}}
<div class="card shadow-sm" style="border-radius:12px;">
    <div class="card-header bg-white"><strong><i class="fas fa-pen text-success mr-1"></i> Your Feedback</strong></div>
    <div class="card-body">
        @if($feedback)
            <div class="alert alert-light border" style="font-size:0.85rem;"><i class="fas fa-check-circle text-success mr-1"></i> You submitted feedback on {{ $feedback->updated_at->format('d M Y') }}. You can update it below.</div>
        @endif
        <form action="{{ route('parent.ptm.feedback', $meeting) }}" method="POST">
            @csrf
            <div class="form-group">
                <label>Overall rating</label>
                <div class="rating-stars" style="font-size:1.6rem;">
                    @for($i=1;$i<=5;$i++)
                        <label style="cursor:pointer;margin:0;">
                            <input type="radio" name="rating" value="{{ $i }}" class="d-none" @checked(($feedback->rating ?? 0) == $i)>
                            <i class="fas fa-star rate-star {{ ($feedback->rating ?? 0) >= $i ? 'text-warning' : 'text-muted' }}" data-v="{{ $i }}"></i>
                        </label>
                    @endfor
                    <a href="#" id="clearRating" class="ml-2 text-muted" style="font-size:0.75rem;">clear</a>
                </div>
            </div>
            <div class="form-group">
                <label>Comments</label>
                <textarea name="comments" rows="3" class="form-control" placeholder="Share your thoughts, questions, or concerns…">{{ $feedback->comments ?? '' }}</textarea>
            </div>
            <button type="submit" class="btn btn-success"><i class="fas fa-paper-plane mr-1"></i> {{ $feedback ? 'Update' : 'Submit' }} feedback</button>
        </form>
    </div>
</div>
@stop

@push('js')
<script>
$(function () {
    function paint(val) {
        $('.rate-star').each(function () {
            $(this).toggleClass('text-warning', $(this).data('v') <= val).toggleClass('text-muted', $(this).data('v') > val);
        });
    }
    $('.rate-star').on('click', function () {
        var v = $(this).data('v');
        $('input[name=rating][value="' + v + '"]').prop('checked', true);
        paint(v);
    });
    $('#clearRating').on('click', function (e) {
        e.preventDefault();
        $('input[name=rating]').prop('checked', false);
        paint(0);
    });
});
</script>
@endpush
