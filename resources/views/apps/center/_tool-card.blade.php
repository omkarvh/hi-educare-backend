@php
    $badge = $tool->getBadge();
    $catConfig = $tool->getCategoryConfig();
    $isComingSoon = $tool->status === 'coming_soon';
    $isDisabled = $tool->status === 'disabled';

    // Gradient backgrounds per category
    $gradients = [
        'academic'  => 'linear-gradient(135deg, #4361ee, #3a0ca3)',
        'insights'  => 'linear-gradient(135deg, #2ec4b6, #20bf55)',
        'utility'   => 'linear-gradient(135deg, #f9a826, #e76f51)',
        'analytics' => 'linear-gradient(135deg, #4cc9f0, #4895ef)',
    ];
    $iconGradient = $gradients[$tool->category] ?? 'linear-gradient(135deg, #6c757d, #495057)';

    // Icon mapping for better visuals
    $iconMap = [
        'question_paper_generator'       => 'fas fa-file-alt',
        'at_risk_detector'               => 'fas fa-exclamation-triangle',
        'student_360'                     => 'fas fa-user-circle',
        'seating_arrangement'            => 'fas fa-th-large',
        'data_import_export'             => 'fas fa-exchange-alt',
        'result_analysis'                => 'fas fa-chart-pie',
        'syllabus_completion_tracker'    => 'fas fa-tasks',
        'lesson_plan_builder'            => 'fas fa-book-reader',
        'event_calendar'                 => 'fas fa-calendar-alt',
    ];
    $displayIcon = $iconMap[$tool->key] ?? $tool->icon;
@endphp

<div class="col-lg-4 col-md-6 col-sm-12 mb-4 app-card-wrapper"
     data-name="{{ $tool->name }}"
     data-desc="{{ $tool->description }}"
     data-category="{{ $tool->category }}">

    <div class="app-tool-card card h-100 {{ $isComingSoon ? 'is-coming-soon' : '' }}">
        <div class="card-body text-center d-flex flex-column px-4 pt-4 pb-3">

            {{-- Gradient Icon --}}
            <div class="app-icon-wrap" style="background: {{ $iconGradient }}; box-shadow: 0 6px 20px {{ $catConfig['color'] ?? '#6c757d' }}33;">
                <i class="{{ $displayIcon }}"></i>
            </div>

            {{-- Name --}}
            <h5 class="font-weight-bold mb-1" style="font-size: 1.05rem;">{{ $tool->name }}</h5>

            {{-- Description --}}
            <p class="text-muted small flex-grow-1 mb-3" style="line-height: 1.5;">{{ $tool->description }}</p>

            {{-- Tags Row --}}
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="app-cat-tag" style="color: {{ $catConfig['color'] ?? '#6c757d' }}; border-color: {{ $catConfig['color'] ?? '#6c757d' }}40; background: {{ $catConfig['color'] ?? '#6c757d' }}0a;">
                    <i class="{{ $catConfig['icon'] ?? 'fas fa-tag' }} mr-1" style="font-size: 10px;"></i>{{ $catConfig['name'] ?? $tool->category }}
                </span>
                @if($badge)
                    @php
                        $badgeStyle = match($badge['label'] ?? '') {
                            'New'   => 'badge-new',
                            'Beta'  => 'badge-beta',
                            default => 'badge-coming',
                        };
                    @endphp
                    <span class="app-status-badge {{ $badgeStyle }}">
                        @if($badge['label'] === 'New')<i class="fas fa-sparkles mr-1" style="font-size:9px;"></i>@endif
                        {{ $badge['label'] }}
                    </span>
                @endif
            </div>

            {{-- Action Button --}}
            @if($isComingSoon)
                <div class="app-btn-open btn-soon">
                    <i class="far fa-clock mr-1"></i> Coming Soon
                </div>
            @elseif($isDisabled)
                <div class="app-btn-open btn-soon">
                    <i class="fas fa-lock mr-1"></i> Disabled
                </div>
            @else
                <a href="{{ route($tool->route) }}" class="app-btn-open btn-active">
                    <i class="fas fa-arrow-right mr-1"></i> Open Tool
                </a>
            @endif
        </div>
    </div>
</div>
