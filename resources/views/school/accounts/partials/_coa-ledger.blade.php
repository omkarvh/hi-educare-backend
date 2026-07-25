<div class="coa-ledger">
    <div>
        {{ $ledger->name }}
        @if($ledger->code)<span class="code">{{ $ledger->code }}</span>@endif
        @if($ledger->is_system)<span class="coa-sys">system</span>@endif
    </div>
    <div class="coa-bal">{{ $currency }}{{ number_format((float) $ledger->current_balance, 2) }}</div>
</div>
