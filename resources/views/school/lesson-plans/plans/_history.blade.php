{{-- Approval history timeline. Expects: $plan --}}
<div class="card shadow-sm">
    <div class="card-header bg-white"><strong>Approval history</strong></div>
    <div class="card-body">
        @forelse($plan->reviews->sortByDesc('created_at') as $r)
            @php
                $actionLabel = ['submit'=>'Submitted','approve'=>'Approved','reject'=>'Rejected','return'=>'Returned','resubmit'=>'Resubmitted'][$r->action] ?? ucfirst($r->action);
                $actionColor = $r->action==='approve'?'success':(in_array($r->action,['reject','return'])?'danger':'primary');
            @endphp
            <div class="mb-3 pb-2 border-bottom">
                <span class="badge badge-{{ $actionColor }}">{{ $actionLabel }}</span>
                <span class="text-muted small">by {{ $r->actor->user->name ?? ucfirst($r->actor_role) }}</span>
                <div class="text-muted" style="font-size:0.74rem;">{{ $r->created_at?->format('d M Y, h:i A') }}</div>
                @if($r->comment)<div class="small mt-1">{{ $r->comment }}</div>@endif
            </div>
        @empty
            <div class="text-muted small">Not yet submitted.</div>
        @endforelse
    </div>
</div>
