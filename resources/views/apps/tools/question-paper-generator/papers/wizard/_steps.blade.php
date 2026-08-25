{{--
    Clickable wizard progress bar. Requires $paper and $current (1-4).
    Every step links to its screen so editing a paper is non-linear — you can
    jump straight back to Setup or Sections instead of restarting.
--}}
@php
    $steps = [
        1 => ['label' => 'Setup',              'route' => route('school.apps.qpg.papers.edit', $paper)],
        2 => ['label' => 'Sections',           'route' => route('school.apps.qpg.papers.sections', $paper)],
        3 => ['label' => 'Assign Questions',   'route' => route('school.apps.qpg.papers.pick-questions', $paper)],
        4 => ['label' => 'Preview & Generate', 'route' => route('school.apps.qpg.papers.preview', $paper)],
    ];
@endphp
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            @foreach($steps as $n => $s)
                @php
                    $state = $n < $current ? 'done' : ($n === $current ? 'current' : 'future');
                    $icon  = $state === 'done' ? 'fas fa-check-circle text-success'
                           : ($state === 'current' ? 'fas fa-arrow-circle-right' : 'far fa-circle');
                    $text  = $state === 'current' ? 'font-weight-bold text-primary'
                           : ($state === 'done' ? 'text-success' : 'text-muted');
                @endphp
                <a href="{{ $s['route'] }}" class="{{ $text }}" style="text-decoration:none;">
                    <i class="{{ $icon }} mr-1"></i> Step {{ $n }}: {{ $s['label'] }}
                </a>
                @if(!$loop->last)<i class="fas fa-chevron-right text-muted"></i>@endif
            @endforeach
        </div>
    </div>
</div>
