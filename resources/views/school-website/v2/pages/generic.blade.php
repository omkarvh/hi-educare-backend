@extends('school-website.v2.layouts.master', [
    'seoTitle'       => $page->seo_title ?: $page->title,
    'seoDescription' => $page->seo_description,
])

@section('content')
    @forelse($sections as $section)
        @php
            // Each section binds to a seeded visual variant (blade_partial_path).
            // If that specific variant isn't built yet, gracefully fall back to
            // the section type's style-1 so the catalog choice always renders.
            $swPartial = $section->template->blade_partial_path;
            if (!view()->exists($swPartial)) {
                $swPartial = 'school-website.v2.sections.'.$section->section_type.'.style-1';
            }
        @endphp
        @includeIf($swPartial, [
            'section' => $section,
            'content' => $section->content ?? [],
            'school'  => $school,
            'config'  => $config,
            'colors'  => $colors,
            'slides'  => $slides,
            'erp'     => $erp,
        ])
    @empty
        <section class="sw-section">
            <div class="sw-container" style="text-align:center">
                <p class="sw-eyebrow">Coming soon</p>
                <h1 class="sw-title">{{ $page->title }}</h1>
                <p style="color:var(--sw-muted)">This page has no sections yet.</p>
            </div>
        </section>
    @endforelse
@endsection
