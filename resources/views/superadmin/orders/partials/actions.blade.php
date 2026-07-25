@php($block = $block ?? false)
{{-- Contextual row action for an order (desktop table + mobile cards). Included with ['order'=>, 'block'=>]. --}}
@if($order->status == 'paid')
    <a href="{{ route('superadmin.orders.invoice', $order->id) }}" class="btn btn-sm btn-outline-primary {{ $block ? 'btn-block' : '' }}">
        <i class="fas fa-download mr-1"></i> Invoice
    </a>
@elseif($order->status == 'pending_verification')
    <a href="{{ route('superadmin.orders.verify', $order->id) }}" class="btn btn-sm btn-success {{ $block ? 'btn-block' : '' }}">
        <i class="fas fa-check-circle mr-1"></i> Verify
    </a>
@else
    @if($block)
        <span class="text-muted small">No action available</span>
    @else
        <span class="text-muted">—</span>
    @endif
@endif
