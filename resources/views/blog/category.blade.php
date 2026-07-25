@extends('layouts.app_public')

@section('title', $category->name . ' - Blog')
@section('meta_description', $category->description ?? 'Browse ' . $category->name . ' articles on ' . config('app.name'))
@section('og_type', 'website')
@section('canonical', url('blog/category/' . $category->slug))

@section('content')
{{-- Category Hero --}}
<div class="position-relative py-5" style="background: linear-gradient(135deg, rgba(var(--bs-primary-rgb), 0.05), rgba(var(--bs-primary-rgb), 0.02));">
    <div class="container text-center">
        <nav aria-label="breadcrumb" class="animate__animated animate__fadeInDown">
            <ol class="breadcrumb justify-content-center bg-transparent p-0 mb-3">
                <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none text-muted">Blog</a></li>
                <li class="breadcrumb-item active text-primary fw-semibold">{{ $category->name }}</li>
            </ol>
        </nav>
        <h1 class="display-5 fw-bold text-dark mb-2 animate__animated animate__fadeInDown">
            <i class="{{ $category->icon ?? 'fas fa-folder' }} me-2"></i>{{ $category->name }}
        </h1>
        @if($category->description)
            <p class="lead text-muted animate__animated animate__fadeInUp">{{ $category->description }}</p>
        @endif
    </div>
</div>

<div class="container py-5">
    <div class="row">
        {{-- Main Content --}}
        <div class="col-lg-8">
            @if($posts->isEmpty())
                <div class="text-center py-5">
                    <i class="fas fa-newspaper fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No posts in this category yet</h4>
                    <a href="{{ route('blog.index') }}" class="btn btn-primary mt-3">View All Posts</a>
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
                                <h5 class="card-title fw-bold">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="text-dark text-decoration-none stretched-link">{{ $post->title }}</a>
                                </h5>
                                <p class="card-text text-muted small flex-grow-1">
                                    {{ $post->excerpt ?: Str::limit(strip_tags($post->content ?? ''), 120) }}
                                </p>
                                <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top">
                                    <small class="text-muted">{{ $post->author?->name ?? 'Admin' }}</small>
                                    <small class="text-muted"><i class="fas fa-clock me-1"></i>{{ $post->reading_time ?? 1 }} min</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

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
