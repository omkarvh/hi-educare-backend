{{-- Marks for the selected session, grouped by exam. Expects: $marks. --}}
<div class="card shadow-sm border-0 mb-4 h-100">
    <div class="card-header bg-white">
        <strong><i class="fas fa-award mr-1 text-success"></i> Marks</strong>
        <span class="text-muted small">— selected session</span>
    </div>
    <div class="card-body">
        @if($marks->isEmpty())
            <div class="text-center text-muted py-4">
                <i class="fas fa-clipboard-list fa-2x mb-2"></i>
                <p class="mb-0">No marks recorded for this session.</p>
            </div>
        @else
            @foreach($marks as $block)
                <div class="mb-3">
                    <div class="font-weight-bold mb-1">
                        {{ optional($block['exam'])->name ?? 'Exam' }}
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Subject</th>
                                    <th>Type</th>
                                    <th class="text-right">Marks</th>
                                    <th class="text-right">Max</th>
                                    <th class="text-center">Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($block['rows'] as $r)
                                    @php
                                        $hasMax = !is_null($r['max']) && $r['max'] > 0;
                                        $hasMark = !$r['absent'] && !is_null($r['obtained']);
                                        $passed = ($hasMark && !is_null($r['passing'])) ? ($r['obtained'] >= $r['passing']) : null;
                                    @endphp
                                    <tr>
                                        <td>{{ $r['subject'] }}</td>
                                        <td class="text-muted small">{{ $r['type'] ?? '—' }}</td>
                                        <td class="text-right font-weight-bold">
                                            @if($r['absent'])
                                                <span class="text-danger">AB</span>
                                            @elseif($hasMark)
                                                {{ rtrim(rtrim(number_format($r['obtained'], 2), '0'), '.') }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-muted">{{ $hasMax ? $r['max'] : '—' }}</td>
                                        <td class="text-center">
                                            @if($r['absent'])
                                                <span class="badge badge-secondary">Absent</span>
                                            @elseif(!is_null($passed))
                                                <span class="badge {{ $passed ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $passed ? 'Pass' : 'Fail' }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
