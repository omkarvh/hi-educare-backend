@php
    // Data-driven section: pulls the newest published posts itself.
    $count = (int) ($section->content['count'] ?? 3);
    $posts = rescue(
        fn () => \App\Models\BlogPost::where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('published_at')
            ->limit(max(1, min($count, 6)))
            ->get(),
        collect(),
        false
    );
@endphp

@if($posts->isNotEmpty())
@once('lp-blog_feed-css')
<style>
    .lp-blogfeed { padding: var(--sect-pad) 0; }
    .lp-blogfeed .lp-bf-card { height: 100%; overflow: hidden; display: flex; flex-direction: column; text-decoration: none; }
    .lp-blogfeed .lp-bf-img { height: 180px; background: var(--p-soft); }
    .lp-blogfeed .lp-bf-img img { width: 100%; height: 100%; object-fit: cover; }
    .lp-blogfeed .lp-bf-img .lp-bf-placeholder {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 2rem;
    }
    .lp-blogfeed .lp-bf-body { padding: 1.25rem; display: flex; flex-direction: column; flex: 1; }
    .lp-blogfeed .lp-bf-body h5 {
        font-family: var(--font-head);
        font-weight: 600;
        font-size: 1.02rem;
        color: var(--dark);
    }
    .lp-blogfeed .lp-bf-body p { color: var(--muted); font-size: .88rem; }
    .lp-blogfeed .lp-bf-meta { color: var(--muted); font-size: .78rem; margin-top: auto; }
    .lp-blogfeed .lp-bf-meta .lp-bf-read { color: var(--primary); font-weight: 700; }
</style>
@endonce

<section class="lp-blogfeed">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? 'Blog'"
            :title="$section->title"
            :subtitle="$section->subtitle" />

        <div class="row g-4">
            @foreach($posts as $post)
                <div class="col-md-4">
                    <a href="{{ url('/blog/' . $post->slug) }}" class="lp-card lp-bf-card">
                        <div class="lp-bf-img">
                            @if($post->featured_image)
                                <img src="{{ \App\Support\Media::url($post->featured_image) }}" alt="{{ $post->title }}" loading="lazy">
                            @else
                                <div class="lp-bf-placeholder"><i class="fas fa-newspaper"></i></div>
                            @endif
                        </div>
                        <div class="lp-bf-body">
                            <h5>{{ $post->title }}</h5>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?: $post->content), 110) }}</p>
                            <div class="lp-bf-meta">
                                {{ optional($post->published_at)->format('M j, Y') }}
                                @if($post->reading_time) · {{ $post->reading_time }} min read @endif
                                <span class="lp-bf-read float-end">Read <i class="fas fa-arrow-right"></i></span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-4">
            <a href="{{ url('/blog') }}" class="lp-btn-ghost">View All Posts</a>
        </div>
    </div>
</section>
@endif
