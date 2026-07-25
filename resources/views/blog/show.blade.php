@extends('layouts.app_public')

@section('title', $post->seo_title_effective)
@section('meta_description', $post->meta_description_effective)
@section('meta_keywords', $post->seo_keywords)

{{-- SEO --}}
@section('og_title', $post->seo_title_effective)
@section('og_description', $post->meta_description_effective)
@section('og_image', $post->featured_image_url ?? '')
@section('og_type', 'article')
@section('canonical', url('blog/' . $post->slug))

@section('structured_data')
<script type="application/ld+json">
{!! json_encode(array_filter([
    "@"."context" => "https://schema.org",
    "@"."type" => "BlogPosting",
    "headline" => $post->seo_title_effective,
    "description" => $post->meta_description_effective,
    "url" => url('blog/' . $post->slug),
    "image" => $post->featured_image_url ?? null,
    "datePublished" => ($post->published_at ?? $post->created_at)->toIso8601String(),
    "dateModified" => $post->updated_at->toIso8601String(),
    "author" => [
        "@"."type" => "Person",
        "name" => $post->author?->name ?? 'Admin'
    ],
    "publisher" => [
        "@"."type" => "Organization",
        "name" => config('app.name')
    ],
    "wordCount" => str_word_count(strip_tags($post->content ?? '')),
    "breadcrumb" => [
        "@"."type" => "BreadcrumbList",
        "itemListElement" => [
            ["@"."type" => "ListItem", "position" => 1, "name" => "Home", "item" => url('/')],
            ["@"."type" => "ListItem", "position" => 2, "name" => "Blog", "item" => url('/blog')],
            ["@"."type" => "ListItem", "position" => 3, "name" => $post->title, "item" => url('blog/' . $post->slug)]
        ]
    ]
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@stop

@section('content')
{{-- Featured Image Banner --}}
@if($post->featured_image)
<div class="position-relative" style="height: 400px; overflow: hidden;">
    <img src="{{ \App\Support\Media::url($post->featured_image) }}" class="w-100 h-100" style="object-fit: cover; filter: brightness(0.7);" alt="{{ $post->title }}">
    <div class="position-absolute bottom-0 start-0 w-100 p-4" style="background: linear-gradient(transparent, rgba(0,0,0,0.7));">
        <div class="container">
            @if($post->category)
                <a href="{{ route('blog.category', $post->category->slug) }}" class="badge rounded-pill bg-primary text-white text-decoration-none mb-2">{{ $post->category->name }}</a>
            @endif
            <h1 class="display-5 fw-bold text-white mb-2">{{ $post->title }}</h1>
            <div class="d-flex align-items-center gap-3 text-white-50">
                <span><i class="fas fa-user me-1"></i>{{ $post->author?->name ?? 'Admin' }}</span>
                <span><i class="fas fa-calendar me-1"></i>{{ ($post->published_at ?? $post->created_at)->format('M d, Y') }}</span>
                <span><i class="fas fa-clock me-1"></i>{{ $post->reading_time ?? 1 }} min read</span>
                <span><i class="fas fa-eye me-1"></i>{{ number_format($post->views_count) }} views</span>
            </div>
        </div>
    </div>
</div>
@else
<div class="py-5" style="background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.05), rgba(var(--bs-primary-rgb), 0.02));">
    <div class="container">
        <nav aria-label="breadcrumb" class="animate__animated animate__fadeInDown">
            <ol class="breadcrumb bg-transparent p-0 mb-3">
                <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none text-muted">Blog</a></li>
                <li class="breadcrumb-item active text-primary fw-semibold">{{ $post->title }}</li>
            </ol>
        </nav>
        @if($post->category)
            <a href="{{ route('blog.category', $post->category->slug) }}" class="badge rounded-pill mb-2 text-decoration-none" style="background-color: rgba(var(--bs-primary-rgb), 0.1); color: var(--primary-color);">{{ $post->category->name }}</a>
        @endif
        <h1 class="display-5 fw-bold text-dark mb-3 animate__animated animate__fadeInDown">{{ $post->title }}</h1>
        <div class="d-flex align-items-center gap-3 text-muted animate__animated animate__fadeInUp">
            <span><i class="fas fa-user me-1"></i>{{ $post->author?->name ?? 'Admin' }}</span>
            <span><i class="fas fa-calendar me-1"></i>{{ ($post->published_at ?? $post->created_at)->format('M d, Y') }}</span>
            <span><i class="fas fa-clock me-1"></i>{{ $post->reading_time ?? 1 }} min read</span>
            <span><i class="fas fa-eye me-1"></i>{{ number_format($post->views_count) }} views</span>
        </div>
    </div>
</div>
@endif

<div class="container py-5">
    <div class="row">
        {{-- Main Content --}}
        <div class="col-lg-8">
            {{-- Post Content --}}
            <article class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4 p-lg-5">
                    <div class="blog-content">
                        {!! $post->content !!}
                    </div>
                </div>
            </article>

            {{-- Tags --}}
            @if($post->tags && count($post->tags) > 0)
            <div class="mb-4">
                <i class="fas fa-tags text-muted me-2"></i>
                @foreach($post->tags as $tag)
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 me-1">{{ $tag }}</span>
                @endforeach
            </div>
            @endif

            {{-- Share Buttons --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="fw-bold text-muted me-2"><i class="fas fa-share-alt"></i> Share:</span>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(url('blog/' . $post->slug)) }}&text={{ urlencode($post->title) }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill"><i class="fab fa-twitter"></i> Twitter</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url('blog/' . $post->slug)) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fab fa-facebook"></i> Facebook</a>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url('blog/' . $post->slug)) }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="fab fa-linkedin"></i> LinkedIn</a>
                    <a href="https://wa.me/?text={{ urlencode($post->title . ' ' . url('blog/' . $post->slug)) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                </div>
            </div>

            {{-- Related Posts --}}
            @if($relatedPosts->isNotEmpty())
            <div class="mt-5">
                <h4 class="fw-bold mb-4">Related Posts</h4>
                <div class="row g-4">
                    @foreach($relatedPosts as $related)
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100 hover-lift overflow-hidden">
                            @if($related->featured_image)
                                <img src="{{ \App\Support\Media::url($related->featured_image) }}" class="card-img-top" style="height: 140px; object-fit: cover;" alt="{{ $related->title }}">
                            @else
                                <div class="card-img-top d-flex align-items-center justify-content-center" style="height: 140px; background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.1), rgba(var(--bs-primary-rgb), 0.05));">
                                    <i class="fas fa-newspaper fa-2x" style="color: rgba(var(--bs-primary-rgb), 0.3);"></i>
                                </div>
                            @endif
                            <div class="card-body">
                                <h6 class="card-title fw-bold">
                                    <a href="{{ route('blog.show', $related->slug) }}" class="text-dark text-decoration-none stretched-link">{{ Str::limit($related->title, 50) }}</a>
                                </h6>
                                <small class="text-muted"><i class="fas fa-clock me-1"></i>{{ $related->reading_time ?? 1 }} min</small>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <div class="col-lg-4">
            @include('blog.partials.sidebar')
        </div>
    </div>
</div>

<style>
    .blog-content img { max-width: 100%; height: auto; border-radius: 8px; margin: 1rem 0; }
    .blog-content table { width: 100% !important; margin-bottom: 1rem; border: 1px solid #dee2e6; }
    .blog-content table td, .blog-content table th { padding: 0.75rem; border: 1px solid #dee2e6; }
    .blog-content h2, .blog-content h3, .blog-content h4 { margin-top: 1.5rem; margin-bottom: 0.75rem; }
    .blog-content p { line-height: 1.8; }
    .blog-content blockquote { border-left: 4px solid var(--primary-color, #0d6efd); padding-left: 1rem; margin: 1.5rem 0; color: #555; font-style: italic; }
    .blog-content pre { background: #1e1e1e; color: #dcdcdc; padding: 1rem; border-radius: 8px; overflow-x: auto; }
    .blog-content code { background: #f4f4f4; padding: 2px 6px; border-radius: 4px; font-size: 0.9em; }
</style>
@endsection
