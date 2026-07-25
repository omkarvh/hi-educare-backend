{{-- Wallet — lifetime balance + transactions. Expects: $wallet, $currency. --}}
<div class="card shadow-sm border-0 mb-4 h-100">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-wallet mr-1 text-primary"></i> Wallet</strong>
        <span class="badge {{ $wallet['balance'] > 0 ? 'badge-success' : 'badge-light' }}">
            {{ $currency }}{{ number_format($wallet['balance'], 2) }}
        </span>
    </div>
    <div class="card-body p-0">
        @if($wallet['transactions']->isEmpty())
            <p class="text-muted small text-center py-4 mb-0">No wallet activity.</p>
        @else
            <ul class="list-group list-group-flush">
                @foreach($wallet['transactions'] as $tx)
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <span class="small">
                            <span class="badge {{ $tx->type === 'credit' ? 'badge-success' : 'badge-danger' }} mr-1">
                                {{ $tx->type === 'credit' ? '+' : '−' }}
                            </span>
                            {{ \Illuminate\Support\Str::limit($tx->description, 40) }}
                            <br><span class="text-muted">{{ optional($tx->created_at)->format('d M Y') }}</span>
                        </span>
                        <span class="font-weight-bold {{ $tx->type === 'credit' ? 'text-success' : 'text-danger' }}">
                            {{ $currency }}{{ number_format($tx->amount, 2) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
