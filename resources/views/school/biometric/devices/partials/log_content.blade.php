@forelse($recentCommands as $cmd)
    <div class="text-{{ $cmd->status == 'completed' ? 'success' : ($cmd->status == 'failed' ? 'danger' : 'warning') }} mb-1">
        <small>[{{ $cmd->created_at->format('H:i:s') }}]</small> 
        <strong>{{ strtoupper($cmd->command) }}:</strong> 
        {{ $cmd->status }} 
        @if($cmd->result) - {{ $cmd->result }} @endif
    </div>
@empty
    <div class="text-muted">No recent commands.</div>
@endforelse
