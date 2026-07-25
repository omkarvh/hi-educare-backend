@extends('adminlte::page')

@section('title', $book->title)

@section('content_header')
@stop

@section('css')
<style>
    /* ── Book detail (plib-*) — built on the tpl design language ── */

    /* Star gold is a rating convention, not the panel accent — kept literal. */
    .plib-detail { --plib-star: #f6c23e; }

    .plib-header { display: flex; align-items: flex-start; gap: 24px; padding: 20px; flex-wrap: wrap; }
    .plib-cover {
        flex-shrink: 0;
        width: 180px;
        position: relative;
        border-radius: var(--tpl-radius-sm);
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(17, 24, 39, .16);
    }
    .plib-cover img { width: 100%; display: block; }
    .plib-cover .placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 4rem;
        font-weight: 800;
        color: #fff;
        background: var(--tpl-grad);
    }

    .plib-info { flex: 1 1 auto; min-width: 300px; }
    .plib-title { font-size: 1.6rem; font-weight: 800; margin: 0 0 6px; color: var(--tpl-text); }
    .plib-author { font-size: 1rem; color: var(--tpl-primary); font-weight: 600; margin-bottom: 14px; }

    .plib-ratebox {
        text-align: center;
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 8px 14px;
        flex-shrink: 0;
    }
    .plib-ratebox small { color: var(--tpl-text-3); font-weight: 600; }

    .plib-meta { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .plib-desc {
        font-size: .92rem;
        line-height: 1.6;
        color: var(--tpl-text-2);
        margin-bottom: 20px;
    }
    .plib-desc strong { color: var(--tpl-text); }
    .plib-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

    /* Inline e-book reader */
    .plib-reader { overflow: hidden; margin-top: 18px; display: none; }
    .plib-reader-header {
        background: var(--tpl-text);
        color: #fff;
        padding: 10px 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }
    .plib-reader-header h4 { margin: 0; font-size: .95rem; font-weight: 600; }
    .plib-reader iframe { width: 100%; height: 75vh; border: none; background: var(--tpl-divider); display: block; }

    /* Stars */
    .star-rating { color: var(--plib-star); font-size: 1.15rem; }
    .star-rating .is-off { color: var(--tpl-border-strong); }
    .star-rating-input { display: flex; gap: 8px; flex-direction: row-reverse; justify-content: flex-end; }
    .star-rating-input input { display: none; }
    .star-rating-input label { color: var(--tpl-border-strong); font-size: 2rem; cursor: pointer; margin: 0; transition: color .15s ease; }
    .star-rating-input label:hover,
    .star-rating-input label:hover ~ label,
    .star-rating-input input:checked ~ label { color: var(--plib-star); }
    .star-rating-input input:focus-visible + label { outline: 2px solid var(--tpl-primary); outline-offset: 2px; }

    /* Reviews */
    .plib-review-form { border-right: 1px solid var(--tpl-line); }
    .review-item { border-bottom: 1px solid var(--tpl-line); padding: 14px 0; }
    .review-item:first-child { padding-top: 0; }
    .review-item:last-child { border-bottom: none; }
    .review-author { font-weight: 700; color: var(--tpl-text); font-size: 13.5px; }
    .review-text { margin: 0; font-size: .9rem; color: var(--tpl-text-2); }

    @media (max-width: 767.98px) {
        .plib-review-form { border-right: 0; border-bottom: 1px solid var(--tpl-line); }
    }
</style>
@stop

@section('content')
@php
    $hasEbook = in_array($book->book_type, ['ebook', 'both']) && $book->ebook_url;
    $isPhysical = in_array($book->book_type, ['physical', 'both']);
@endphp

<div class="plib-detail">
    <a href="{{ route('parent.library.index') }}" class="btn tpl-btn-ghost mb-3">
        <i class="fas fa-arrow-left mr-1"></i> Back to Catalog
    </a>

    {{-- Book details --}}
    <div class="tpl-card no-hover">
        <div class="plib-header">
            <div class="plib-cover">
                @if($book->cover_image_url || $book->cover_image)
                    <img src="{{ $book->cover_url }}" alt="{{ $book->title }}">
                @else
                    <div style="padding-top:140%;"></div>
                    <div class="placeholder">{{ strtoupper(substr($book->title, 0, 1)) }}</div>
                @endif
            </div>

            <div class="plib-info">
                <div class="d-flex justify-content-between align-items-start" style="gap:14px;">
                    <h1 class="plib-title">{{ $book->title }}</h1>
                    <div class="plib-ratebox">
                        <div class="star-rating mb-1">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fas fa-star {{ $i <= round($averageRating) ? '' : 'is-off' }}"></i>
                            @endfor
                        </div>
                        <small>{{ number_format($averageRating, 1) }} ({{ $totalRatings }} {{ Str::plural('review', $totalRatings) }})</small>
                    </div>
                </div>

                <p class="plib-author">By {{ $book->author ?? 'Unknown Author' }}</p>

                <div class="plib-meta">
                    @if($book->category)
                        <span class="tpl-chip is-violet"><i class="fas fa-tags mr-1"></i> {{ $book->category->name }}</span>
                    @endif
                    <span class="tpl-chip is-muted"><i class="fas fa-barcode mr-1"></i> {{ $book->isbn ?? 'N/A' }}</span>
                    <span class="tpl-chip is-muted"><i class="fas fa-calendar mr-1"></i> {{ $book->publication_year ?? 'N/A' }}</span>
                    @if($book->available_quantity > 0)
                        <span class="tpl-chip is-green"><i class="fas fa-layer-group mr-1"></i> {{ $book->available_quantity }} Available</span>
                    @else
                        <span class="tpl-chip is-red"><i class="fas fa-layer-group mr-1"></i> Out of Stock</span>
                    @endif
                </div>

                @if($book->description)
                    <div class="plib-desc">
                        <strong>Synopsis:</strong><br>
                        {{ $book->description }}
                    </div>
                @endif

                <div class="plib-actions">
                    @if($hasEbook)
                        <button type="button" class="btn tpl-btn-primary" id="open-reader">
                            <i class="fas fa-tablet-alt mr-2"></i> Read E-Book Now
                        </button>
                    @endif

                    @if($isPhysical)
                        @if($activeRequest)
                            <span class="tpl-chip is-amber"><i class="fas fa-clock mr-1"></i> Request pending ({{ ucfirst($activeRequest->status) }})</span>
                        @elseif($book->available_quantity <= 0)
                            <span class="tpl-chip is-red"><i class="fas fa-times-circle mr-1"></i> Out of stock</span>
                        @else
                            <form action="{{ route('parent.library.request', $book->id) }}" method="POST" style="display:inline;">
                                @csrf
                                {{-- Primary only when there is no e-book button competing with it. --}}
                                <button type="submit" class="btn {{ $hasEbook ? 'tpl-btn-ghost' : 'tpl-btn-primary' }}">
                                    <i class="fas fa-hand-holding-heart mr-2"></i> Request Physical Copy
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        {{-- Inline e-book reader --}}
        @if($hasEbook)
            @php
                // Google Drive share links only embed via their /preview form.
                $embedUrl = str_contains($book->ebook_url, 'drive.google.com/file/d/')
                    ? str_replace('/view', '/preview', $book->ebook_url)
                    : $book->ebook_url;
            @endphp
            <div class="plib-reader" id="ebook-reader">
                <div class="plib-reader-header">
                    <h4><i class="fas fa-book-reader mr-2"></i> E-Book Viewer: {{ $book->title }}</h4>
                    <button type="button" class="btn btn-sm btn-outline-light" id="close-reader"><i class="fas fa-times"></i></button>
                </div>
                <iframe src="{{ $embedUrl }}" allowfullscreen title="E-book viewer"></iframe>
            </div>
        @endif
    </div>

    {{-- Ratings & reviews --}}
    <div class="tpl-card no-hover mt-3 mb-4">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title"><i class="fas fa-comments"></i> Reviews &amp; Ratings</h5>
        </div>
        <div class="tpl-card-body">
            <div class="row">
                {{-- Write a review --}}
                <div class="col-md-5 mb-4 pr-md-4 plib-review-form tpl-form">
                    <h6 class="font-weight-bold mb-3">{{ $userRating ? 'Your Review' : 'Rate this book' }}</h6>
                    <form action="{{ route('parent.library.rate', $book->id) }}" method="POST">
                        @csrf
                        <div class="form-group mb-2">
                            <div class="star-rating-input">
                                @for($i = 5; $i >= 1; $i--)
                                <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}" {{ ($userRating->rating ?? 0) == $i ? 'checked' : '' }} required>
                                <label for="star{{ $i }}" title="{{ $i }} {{ Str::plural('star', $i) }}"><i class="fas fa-star"></i></label>
                                @endfor
                            </div>
                        </div>
                        <div class="form-group">
                            <textarea name="review" class="form-control" rows="3" placeholder="Share your thoughts about this book (optional)...">{{ $userRating->review ?? '' }}</textarea>
                        </div>
                        <button type="submit" class="btn tpl-btn-primary">Submit Review</button>
                    </form>
                </div>

                {{-- Everyone else's reviews --}}
                <div class="col-md-7 pl-md-4">
                    @forelse($reviews as $rating)
                        <div class="review-item">
                            <div class="d-flex justify-content-between mb-1" style="gap:10px;">
                                <span class="review-author">{{ $rating->member->user->name ?? 'Student' }}</span>
                                <small class="text-muted text-nowrap">{{ $rating->created_at->diffForHumans() }}</small>
                            </div>
                            <div class="star-rating mb-2" style="font-size:.9rem;">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fas fa-star {{ $i <= $rating->rating ? '' : 'is-off' }}"></i>
                                @endfor
                            </div>
                            @if($rating->review)
                                <p class="review-text">{{ $rating->review }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="tpl-empty">
                            <div class="tpl-empty-ico"><i class="fas fa-comment-slash"></i></div>
                            <div class="tpl-empty-title">No reviews yet</div>
                            <div class="tpl-empty-sub">Be the first to rate this book.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@push('js')
<script>
    $(function () {
        var $reader = $('#ebook-reader');

        $('#open-reader').on('click', function () {
            $reader.show();
            $('html, body').animate({ scrollTop: $reader.offset().top - 20 }, 250);
        });

        $('#close-reader').on('click', function () {
            $reader.hide();
        });
    });
</script>
@endpush
