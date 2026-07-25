@extends('layouts.app_public')

@section('title', 'Blog')
@section('meta_description', 'Latest articles, guides, and news from ' . config('app.name'))
@section('og_type', 'website')
@section('canonical', url('/blog'))

@section('structured_data')
<script type="application/ld+json">
@verbatim
{
    "@context": "https://schema.org",
    "@type": "Blog",
@endverbatim
    "name": "{{ config('app.name') }} Blog",
    "url": "{{ url('/blog') }}",
    "description": "Latest articles, guides, and news from {{ config('app.name') }}"
}
</script>
@stop

@section('content')
{{-- Blog Hero --}}
<div class="position-relative py-5" style="background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.05), rgba(var(--bs-primary-rgb), 0.02));">
    <div class="container text-center">
        <h1 class="display-5 fw-bold text-dark mb-2 animate__animated animate__fadeInDown">Blog</h1>
        <p class="lead text-muted animate__animated animate__fadeInUp">Latest articles, guides, and updates</p>
    </div>
</div>

<div class="container py-5">
    <div class="row">
        {{-- Main Content --}}
        <div class="col-lg-8">
            @if(request('q'))
                <div class="d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded-4">
                    <h4 class="mb-0">Search results for: "<span class="text-primary">{{ request('q') }}</span>"</h4>
                    <a href="{{ route('blog.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill">Clear</a>
                </div>
            @endif

            @if($posts->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No blog posts yet</h4>
                    <p class="text-muted">Check back soon for new content!</p>
                </div>
            @else
                <div class="row g-4">
                    @foreach($posts as $post)
                    <div class="col-md-6 animate__animated animate__fadeInUp" style="animation-delay: {{ $loop->index * 0.1 }}s;">
                        <div class="card border-0 shadow-sm rounded-4 h-100 hover-lift overflow-hidden">
                            @if($post->featured_image)
                                <img src="{{ \App\Support\Media::url($post->featured_image) }}" class="card-img-top" style="height: 200px; object-fit: cover;" alt="{{ $post->title }}">
                            @else
                                <div class="card-img-top d-flex align-items-center justify-content-center" style="height: 200px; background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.1), rgba(var(--bs-primary-rgb), 0.05));">
                                    <i class="fas fa-newspaper fa-3x" style="color: rgba(var(--bs-primary-rgb), 0.3);"></i>
                                </div>
                            @endif
                            <div class="card-body d-flex flex-column">
                                @if($post->category)
                                    <a href="{{ route('blog.category', $post->category->slug) }}" class="badge rounded-pill mb-2 text-decoration-none" style="background-color: rgba(var(--bs-primary-rgb), 0.1); color: var(--primary-color); width: fit-content;">
                                        {{ $post->category->name }}
                                    </a>
                                @endif
                                <h5 class="card-title fw-bold">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="text-dark text-decoration-none stretched-link">{{ $post->title }}</a>
                                </h5>
                                <p class="card-text text-muted small flex-grow-1">
                                    {{ $post->excerpt ?: Str::limit(strip_tags($post->content ?? ''), 120) }}
                                </p>
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 30px; height: 30px; background: rgba(var(--bs-primary-rgb), 0.1);">
                                            <i class="fas fa-user small" style="color: var(--primary-color);"></i>
                                        </div>
                                        <small class="text-muted">{{ $post->author?->name ?? 'Admin' }}</small>
                                    </div>
                                    <div>
                                        <small class="text-muted"><i class="fas fa-clock me-1"></i>{{ $post->reading_time ?? 1 }} min</small>
                                        <small class="text-muted ms-2"><i class="fas fa-calendar me-1"></i>{{ $post->published_at?->format('M d, Y') ?? $post->created_at->format('M d, Y') }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-5 d-flex justify-content-center">
                    {{ $posts->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <div class="col-lg-4">
            @include('blog.partials.sidebar')
        </div>
    </div>
</div>
@endsection
