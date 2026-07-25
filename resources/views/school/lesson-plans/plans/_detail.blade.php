{{-- Read-only lesson-plan body. Expects: $plan, $methods, $aids --}}
<div class="card shadow-sm mb-3">
    <div class="card-body">
        @if($plan->chapter_names)
            <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:.5px;">Chapters / Units</h6>
            <p style="white-space:pre-line;">{{ $plan->chapter_names }}</p>
        @endif

        <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:.5px;">Learning objectives</h6>
        <p style="white-space:pre-line;">{{ $plan->learning_objectives ?: '—' }}</p>

        <div class="row mt-3">
            <div class="col-md-6">
                <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:.5px;">Teaching methods</h6>
                @forelse(($plan->teaching_methods ?? []) as $m)
                    <span class="badge badge-info">{{ $methods[$m] ?? $m }}</span>
                @empty <span class="text-muted">—</span> @endforelse
            </div>
            <div class="col-md-6">
                <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:.5px;">Teaching aids</h6>
                @forelse(($plan->teaching_aids ?? []) as $a)
                    <span class="badge badge-secondary">{{ $aids[$a] ?? $a }}</span>
                @empty <span class="text-muted">—</span> @endforelse
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-6">
                <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:.5px;">Planned periods</h6>
                <p>{{ $plan->planned_periods ?? '—' }}</p>
            </div>
            @if($plan->resources_required)
                <div class="col-md-6">
                    <h6 class="text-muted text-uppercase" style="font-size:0.72rem;letter-spacing:.5px;">Resources required</h6>
                    <p style="white-space:pre-line;">{{ $plan->resources_required }}</p>
                </div>
            @endif
        </div>

        <h6 class="text-muted text-uppercase mt-2" style="font-size:0.72rem;letter-spacing:.5px;">Homework / assignments planned</h6>
        <p class="mb-0" style="white-space:pre-line;">{{ $plan->homework_planned ?: '—' }}</p>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white"><strong>Topics ({{ $plan->topics->count() }})</strong></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="text-muted" style="font-size:0.72rem;text-transform:uppercase;">
                <tr><th style="width:70%">Topic</th><th>Source</th></tr>
            </thead>
            <tbody>
                @forelse($plan->topics as $t)
                    <tr>
                        <td>{{ $t->topic_text }}</td>
                        <td>@if($t->syllabus_id)<span class="badge badge-light">Syllabus</span>@else<span class="text-muted small">Ad-hoc</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="text-muted text-center py-3">No topics added.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
