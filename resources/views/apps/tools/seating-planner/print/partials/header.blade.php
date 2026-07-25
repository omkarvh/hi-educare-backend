@php
    $sitting = optional($plan->sitting_date)->format('d M Y');
@endphp
<div class="doc-head">
    <div class="school">{{ optional($school)->name ?? 'School' }}</div>
    <div class="meta">
        {{ optional($plan->exam)->name }}
        @if($plan->academicSession) · {{ $plan->academicSession->name }} @endif
        @if($sitting) · Sitting: {{ $sitting }} @endif
    </div>
    <div class="title">{{ $docTitle ?? $plan->name }}</div>
</div>
