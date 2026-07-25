{{-- The SaaS landing page: just the section loop.
     Header, footer, SEO head and design tokens all come from layouts/app_public. --}}
@extends('layouts.app_public')

@section('canonical', url('/'))

@section('structured_data')
    @php
        $appName = $navSettings['app_name'] ?? config('app.name', 'School ERP');
        $ldDesc = $navSettings['front_seo_description'] ?? 'Complete school management ERP with student management, fee collection, attendance tracking, online exams, mobile apps for parents & staff, and 50+ modules.';
    @endphp
    <script type="application/ld+json">
    {
        "{!! '@' !!}context": "https://schema.org",
        "{!! '@' !!}type": "SoftwareApplication",
        "name": "{{ $appName }}",
        "description": "{{ $ldDesc }}",
        "url": "{{ url('/') }}",
        "applicationCategory": "EducationalApplication",
        "operatingSystem": "Web, Android, iOS, Windows",
        "offers": {
            "{!! '@' !!}type": "Offer",
            "price": "0",
            "priceCurrency": "{{ platform_currency_code() }}",
            "availability": "https://schema.org/InStock"
        },
        "aggregateRating": {
            "{!! '@' !!}type": "AggregateRating",
            "ratingValue": "{{ $navSettings['front_seo_rating'] ?? '4.8' }}",
            "ratingCount": "{{ $navSettings['front_seo_rating_count'] ?? '150' }}",
            "bestRating": "5"
        }
    }
    </script>
@endsection

@section('content')
    @if(isset($sections) && $sections->count() > 0)
        @foreach($sections as $section)
            {{-- Wrapper div gives every section a stable nav anchor + optional bg override --}}
            @php $bgChoice = $section->content['bg'] ?? null; @endphp
            <div id="{{ $section->anchor ?? 'section-' . $section->id }}" @if($bgChoice) class="lp-secbg-{{ $bgChoice }}" @endif>
                @includeFirst(['landing-page.sections.' . $section->section_type, 'landing-page.sections.default'], ['section' => $section])
            </div>
        @endforeach
    @else
        <div class="d-flex align-items-center justify-content-center" style="height: 80vh; background: var(--bg-soft);">
            <div class="text-center animate__animated animate__fadeIn">
                <div class="display-1 text-muted mb-4"><i class="fas fa-magic"></i></div>
                <h1 class="fw-bold">{{ __('Welcome to your new site') }}</h1>
                <p class="lead text-muted mb-4">{{ __('The landing page is ready to be configured.') }}</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-lg rounded-pill px-5">{{ __('Go to Admin Panel') }}</a>
            </div>
        </div>
    @endif

    @include('public.partials._whatsapp-fab')
@endsection
