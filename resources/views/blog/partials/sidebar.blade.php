{{-- Blog Sidebar Partial: Categories + Recent Posts --}}
<div class="blog-sidebar">
    {{-- Search Form --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3"><i class="fas fa-search text-primary me-2"></i>Search</h5>
            <form action="{{ route('blog.index') }}" method="GET">
                <div class="input-group">
                    <input type="text" class="form-control border-end-0 bg-light" name="q" placeholder="Search posts..." value="{{ request('q') }}">
                    <button class="btn btn-light border-start-0 text-primary" type="submit">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
    {{-- Categories --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3"><i class="fas fa-layer-group text-primary me-2"></i>Categories</h5>
            <ul class="list-unstyled mb-0">
                <li class="mb-2">
                    <a href="{{ route('blog.index') }}" class="text-decoration-none d-flex justify-content-between align-items-center py-1 {{ !isset($category) ? 'fw-bold text-primary' : 'text-muted' }}">
                        <span>All Posts</span>
                    </a>
                </li>
                @foreach($categories as $cat)
                <li class="mb-2">
                    <a href="{{ route('blog.category', $cat->slug) }}" class="text-decoration-none d-flex justify-content-between align-items-center py-1 {{ isset($category) && $category->id === $cat->id ? 'fw-bold text-primary' : 'text-muted' }}">
                        <span><i class="{{ $cat->icon ?? 'fas fa-folder' }} me-2"></i>{{ $cat->name }}</span>
                        <span class="badge bg-light text-dark rounded-pill">{{ $cat->published_posts_count }}</span>
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Tags Cloud (if any posts have tags) --}}
    @php
        $allTags = \App\Models\BlogPost::published()->whereNotNull('tags')->pluck('tags')->flatten()->unique()->take(20);
    @endphp
    @if($allTags->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3"><i class="fas fa-tags text-primary me-2"></i>Tags</h5>
            <div class="d-flex flex-wrap gap-2">
                @foreach($allTags as $tag)
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2">{{ $tag }}</span>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
