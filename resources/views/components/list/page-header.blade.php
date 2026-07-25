@props(['title'])
{{-- Responsive page header: title stacks above action buttons on mobile, sits inline on ≥sm. --}}
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center" style="gap:.5rem;">
    <h1 class="mb-0">{{ $title }}</h1>
    @isset($actions)
        <div class="d-flex flex-wrap align-items-center" style="gap:.5rem;">
            {{ $actions }}
        </div>
    @endisset
</div>
