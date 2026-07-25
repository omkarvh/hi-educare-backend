<section class="lp-section lp-section-soft">
    <div class="container">
        <x-landing.section-head
            :eyebrow="$section->content['eyebrow'] ?? 'Resources'"
            :title="$section->title"
            :subtitle="$section->subtitle" />

        <div class="row g-4">
            @php
                $content = $section->content ?? ['articles' => []];
                $articles = $content['articles'] ?? [];
            @endphp

            @foreach($articles as $article)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ $article['link'] ?? '#' }}" class="text-decoration-none">
                        <div class="card h-100 border-0 shadow-sm lp-kb-shadow transition-all">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="icon-box bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                                        <i class="{{ $article['icon'] ?? 'fas fa-book' }} fa-lg"></i>
                                    </div>
                                    <h5 class="card-title fw-bold text-dark mb-0">{{ $article['title'] ?? 'Topic' }}</h5>
                                </div>
                                <p class="card-text text-muted small">
                                    {{ $article['description'] ?? 'Learn more about this topic.' }}
                                </p>
                            </div>
                            <div class="card-footer bg-white border-0 pt-0 pb-4 ps-4">
                                <span class="text-primary fw-bold small">Read Article <i class="fas fa-arrow-right ms-1"></i></span>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        
        <div class="text-center mt-5">
            <a href="/help-center" class="lp-btn-ghost rounded-pill px-4">View Help Center</a>
        </div>
    </div>
</section>

@once('lp-knowledge_base-css')
<style>
    .lp-kb-shadow:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
    .transition-all { transition: all 0.3s ease; }
</style>
@endonce
