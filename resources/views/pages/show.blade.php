@extends('layouts.app_public')

@section('title', $page->seo_title ?? $page->title)
@section('meta_description', $page->seo_description)
@section('meta_keywords', $page->seo_keywords)

{{-- SEO: Open Graph & Twitter Card --}}
@section('og_title', $page->seo_title ?? $page->title)
@section('og_description', $page->seo_description ?? Str::limit(strip_tags($page->content ?? ''), 160))
@section('og_image', $page->featured_image ? \App\Support\Media::url($page->featured_image) : '')
@section('og_type', 'article')
@section('canonical', url($page->slug))

{{-- SEO: JSON-LD Structured Data --}}
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(array_filter([
    "@"."context" => "https://schema.org",
    "@"."type" => "WebPage",
    "name" => $page->seo_title ?? $page->title,
    "description" => $page->seo_description ?? null,
    "url" => url($page->slug),
    "dateModified" => $page->updated_at->toIso8601String(),
    "publisher" => [
        "@"."type" => "Organization",
        "name" => config('app.name')
    ],
    "breadcrumb" => [
        "@"."type" => "BreadcrumbList",
        "itemListElement" => [
            ["@"."type" => "ListItem", "position" => 1, "name" => "Home", "item" => url('/')],
            ["@"."type" => "ListItem", "position" => 2, "name" => $page->title, "item" => url($page->slug)]
        ]
    ]
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@stop

@section('content')

{{-- Modern Minimal Header --}}
<div class="position-relative py-5">
    <div class="container text-center">
        <h1 class="display-4 fw-bold text-dark mb-3 animate__animated animate__fadeInDown">{{ $page->title }}</h1>
        <nav aria-label="breadcrumb" class="animate__animated animate__fadeInUp">
            <ol class="breadcrumb justify-content-center mb-0 bg-transparent p-0">
                <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">{{ $page->title }}</li>
            </ol>
        </nav>
    </div>
</div>

{{-- Featured Image (Optional) --}}
@if($page->featured_image)
<div class="container mb-5 animate__animated animate__fadeIn">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <img src="{{ \App\Support\Media::url($page->featured_image) }}" class="img-fluid rounded-4 shadow-lg w-100" style="max-height: 500px; object-fit: cover;" alt="{{ $page->title }}">
        </div>
    </div>
</div>
@endif

{{-- Main Content --}}
<div class="container pb-5 mb-5 animate__animated animate__fadeIn animate__delay-1s">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            {{-- Render HTML Content from Summernote --}}
            <div class="page-content">
                {!! $page->content !!}
            </div>
        </div>
    </div>
</div>

<style>
    /* basic styling for summernote content */
    .page-content img { max-width: 100%; height: auto; }
    .page-content table { width: 100% !important; margin-bottom: 1rem; color: #212529; border: 1px solid #dee2e6; }
    .page-content table td, .page-content table th { padding: 0.75rem; vertical-align: top; border-top: 1px solid #dee2e6; }
</style>

@endsection
