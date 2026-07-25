{{-- Reusable book grid partial. Pass $bookList collection. --}}
@php $coverTints = ['plib-cover-c1','plib-cover-c2','plib-cover-c3','plib-cover-c4','plib-cover-c5','plib-cover-c6']; @endphp
<div class="plib-grid mb-4">
    @foreach($bookList as $book)
    <a href="{{ route('parent.library.show', $book->id) }}" class="plib-book-link">
        <div class="tpl-card plib-book-card">
            <div class="plib-cover-wrap">
                @if($book->book_type === 'ebook')
                    <span class="tpl-chip is-blue plib-type-badge"><i class="fas fa-tablet-alt"></i> E-Book</span>
                @elseif($book->book_type === 'both')
                    <span class="tpl-chip is-violet plib-type-badge"><i class="fas fa-layer-group"></i> Physical + E-Book</span>
                @endif

                @if($book->cover_image_url || $book->cover_image)
                    <img src="{{ $book->cover_url }}" alt="{{ $book->title }}" loading="lazy">
                @else
                    <div class="plib-cover-placeholder {{ $coverTints[$loop->index % count($coverTints)] }}">
                        {{ strtoupper(substr($book->title, 0, 1)) }}
                    </div>
                @endif
            </div>

            <div class="plib-book-body">
                <h6 class="plib-book-title">{{ $book->title }}</h6>
                <p class="plib-book-author">{{ $book->author ?? 'Unknown Author' }}</p>

                <div class="plib-book-meta">
                    @if($book->category)
                        <span class="tpl-chip is-violet">{{ $book->category->name }}</span>
                    @else
                        <span></span>
                    @endif

                    @php
                        $availTone = match (true) {
                            $book->available_quantity > 2 => 'is-green',
                            $book->available_quantity > 0 => 'is-amber',
                            default => 'is-red',
                        };
                    @endphp
                    <span class="tpl-chip {{ $availTone }}">{{ max($book->available_quantity, 0) }}/{{ $book->quantity }}</span>
                </div>

                @if(($book->book_type === 'ebook' || $book->book_type === 'both') && $book->ebook_url)
                    <span class="plib-ebook-btn mt-2"><i class="fas fa-tablet-alt"></i> Read Online</span>
                @endif
            </div>
        </div>
    </a>
    @endforeach
</div>
