@extends('adminlte::page')

@section('title', 'Confirm Rollover')

@section('content')
@include('school.academics.partials.header', ['activeTab' => 'sessions'])

<div class="tpl-card no-hover">
    <div class="tpl-card-head">
        <h5 class="tpl-card-title"><i class="fas fa-clipboard-check"></i> Review &amp; Confirm Rollover</h5>
    </div>
    <div class="tpl-card-body">
        <div class="tpl-banner is-warning mb-3">
            <h6 class="mb-1" style="font-weight:700;">{{ $source->name }} <i class="fas fa-long-arrow-alt-right mx-1"></i> {{ $target->name }}</h6>
            <span class="tpl-chip is-green mr-1">{{ $preview['totals']['promote'] }} to promote</span>
            <span class="tpl-chip is-muted">{{ $preview['totals']['graduate'] }} to graduate</span>
            @if($activate)
                <div class="mt-2 text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> <strong>{{ $target->name }}</strong> will become the current session after this runs.</div>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table tpl-table">
                <thead>
                    <tr><th>From</th><th>Action</th><th>To</th><th class="text-right">Students</th></tr>
                </thead>
                <tbody>
                    @foreach($preview['lines'] as $line)
                    <tr>
                        <td>{{ $line['from_label'] }}</td>
                        <td>
                            @if($line['action'] === 'promote')
                                <span class="tpl-chip is-green">Promote</span>
                            @else
                                <span class="tpl-chip is-muted">Graduate</span>
                            @endif
                        </td>
                        <td>{{ $line['action'] === 'promote' ? ($line['to_label'] ?? '') : '—' }}</td>
                        <td class="text-right">{{ $line['count'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('school.academic-sessions.rollover.commit') }}">
            @csrf
            <input type="hidden" name="source_session_id" value="{{ $source->id }}">
            <input type="hidden" name="target_session_id" value="{{ $target->id }}">
            @if($activate)<input type="hidden" name="activate_target" value="1">@endif
            @foreach($rawRows as $i => $row)
                <input type="hidden" name="rows[{{ $i }}][from_class_id]" value="{{ $row['from_class_id'] ?? '' }}">
                <input type="hidden" name="rows[{{ $i }}][from_section_id]" value="{{ $row['from_section_id'] ?? '' }}">
                <input type="hidden" name="rows[{{ $i }}][action]" value="{{ $row['action'] ?? 'hold' }}">
                <input type="hidden" name="rows[{{ $i }}][to_section_id]" value="{{ $row['to_section_id'] ?? '' }}">
            @endforeach

            <a href="{{ route('school.academic-sessions.rollover.create', ['source_session_id' => $source->id]) }}" class="btn tpl-btn-ghost"><i class="fas fa-arrow-left mr-1"></i> Back &amp; edit</a>
            <button type="submit" class="btn tpl-btn-primary" onclick="this.disabled=true;this.innerHTML='Processing…';this.form.submit();">
                <i class="fas fa-check mr-1"></i> Confirm &amp; Run Rollover
            </button>
        </form>
    </div>
</div>
@stop
