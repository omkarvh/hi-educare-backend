@csrf

{{-- Google Books API Search Bar --}}
<div class="tpl-card-body pb-0">
    <div class="lib-autofill">
        <div class="lib-autofill-head">
            <i class="fab fa-google"></i> Auto-Fill from Google Books
        </div>
        <div class="input-group">
            <input type="text" id="isbn-search-input" class="form-control"
                   placeholder="Enter ISBN number or Book Title to auto-fill...">
            <div class="input-group-append">
                <button type="button" id="isbn-search-btn" class="btn tpl-btn-primary">
                    <i class="fas fa-search mr-1"></i> Fetch
                </button>
            </div>
        </div>
        <small class="text-muted">Type an ISBN (e.g., 9780141036144) or title, then click Fetch to auto-populate all fields.</small>
        <div id="isbn-search-results" class="mt-2" style="display:none;"></div>
        <div id="isbn-loading" class="mt-2 text-muted" style="display:none;">
            <i class="fas fa-spinner fa-spin mr-1"></i> Searching Google Books...
        </div>
    </div>
</div>

{{-- Hidden field for Google Books cover URL --}}
<input type="hidden" name="cover_image_url" id="cover_image_url" value="{{ old('cover_image_url', $book->cover_image_url ?? '') }}">

<div class="tpl-card-body">
    <div class="row">
        <div class="col-md-6 form-group">
            <label for="title">Book Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('title') is-invalid @enderror" name="title" id="book-title"
                   value="{{ old('title', $book->title ?? '') }}" required>
            @error('title') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3 form-group">
            <label for="book_category_id">Category</label>
            <select name="book_category_id" class="form-control @error('book_category_id') is-invalid @enderror">
                <option value="">-- All Categories --</option>
                @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ (old('book_category_id', $book->book_category_id ?? '') == $category->id) ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
                @endforeach
            </select>
            @error('book_category_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
        <div class="col-md-3 form-group">
            <label for="class_id">@term('class') Restriction <span class="text-muted">(optional)</span></label>
            <select name="class_id" class="form-control">
                <option value="">-- All @terms('class') --</option>
                @foreach($classes ?? [] as $cls)
                <option value="{{ $cls->id }}" {{ (old('class_id', $book->class_id ?? '') == $cls->id) ? 'selected' : '' }}>
                    {{ $cls->name }}
                </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 form-group">
            <label for="author">Author</label>
            <input type="text" class="form-control" name="author" id="book-author" value="{{ old('author', $book->author ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label for="publisher">Publisher</label>
            <input type="text" class="form-control" name="publisher" id="book-publisher" value="{{ old('publisher', $book->publisher ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label for="isbn">ISBN Number</label>
            <input type="text" class="form-control @error('isbn') is-invalid @enderror" name="isbn" id="book-isbn"
                   value="{{ old('isbn', $book->isbn ?? '') }}">
            @error('isbn') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="row">
        <div class="col-md-3 form-group">
            <label for="publication_year">Publication Year</label>
            <input type="number" class="form-control" name="publication_year" id="book-year"
                   value="{{ old('publication_year', $book->publication_year ?? '') }}" min="1000" max="{{ date('Y') + 1 }}">
        </div>
        <div class="col-md-3 form-group">
            <label for="edition">Edition</label>
            <input type="text" class="form-control" name="edition" id="book-edition" value="{{ old('edition', $book->edition ?? '') }}">
        </div>
        <div class="col-md-3 form-group">
            <label for="language">Language</label>
            <input type="text" class="form-control" name="language" id="book-language" value="{{ old('language', $book->language ?? '') }}">
        </div>
        <div class="col-md-3 form-group">
            <label for="page_count">Page Count</label>
            <input type="number" class="form-control" name="page_count" id="book-pages"
                   value="{{ old('page_count', $book->page_count ?? '') }}" min="1">
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 form-group">
            <label for="subject">@term('subject') / Genre</label>
            <input type="text" class="form-control" name="subject" id="book-subject" value="{{ old('subject', $book->subject ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label for="rack_number">Rack Number</label>
            <input type="text" class="form-control" name="rack_number" value="{{ old('rack_number', $book->rack_number ?? '') }}">
        </div>
        <div class="col-md-4 form-group">
            <label for="quantity">Quantity <span class="text-danger">*</span></label>
            <input type="number" class="form-control @error('quantity') is-invalid @enderror" name="quantity"
                   value="{{ old('quantity', $book->quantity ?? '') }}" required min="1">
            @error('quantity') <span class="invalid-feedback">{{ $message }}</span> @enderror
            @isset($book)
                <small class="form-text text-muted">
                    {{ $book->available_quantity }} of {{ $book->quantity }} currently on the shelf.
                </small>
            @endisset
        </div>
    </div>

    <div class="form-group">
        <label for="description">Description</label>
        <textarea class="form-control" name="description" id="book-description" rows="3"
                  placeholder="Book description or synopsis...">{{ old('description', $book->description ?? '') }}</textarea>
    </div>

    <div class="row">
        <div class="col-md-8 form-group">
            <label for="cover_image">Upload Cover Image</label>
            <div class="custom-file">
                <input type="file" name="cover_image" class="custom-file-input @error('cover_image') is-invalid @enderror"
                       id="cover_image" accept="image/*">
                <label class="custom-file-label" for="cover_image">Choose file</label>
            </div>
            @error('cover_image') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
            <small class="text-muted d-block mt-1">Leave blank if using the Google Books cover image.</small>
        </div>
        <div class="col-md-4 form-group text-center" id="cover-preview-container">
            @php $previewUrl = isset($book) ? $book->cover_url : null; @endphp
            {{-- The label always renders (hidden when empty) so the auto-fill script can reveal it. --}}
            <p class="lib-preview-label" id="cover-preview-label" @unless($previewUrl) style="display:none;" @endunless>Cover Preview</p>
            <img src="{{ $previewUrl ?? '' }}" alt="Cover" class="lib-preview-img" id="cover-preview-img"
                 @unless($previewUrl) style="display:none;" @endunless>
        </div>
    </div>

    {{-- E-Book / Digital Library Section --}}
    <div class="lib-ebook">
        <div class="lib-ebook-head"><i class="fas fa-tablet-alt"></i> E-Library / Digital Book</div>
        <div class="row">
            <div class="col-md-4 form-group mb-0">
                <label for="book_type">Book Type</label>
                <select name="book_type" class="form-control" id="book_type">
                    <option value="physical" {{ (old('book_type', $book->book_type ?? 'physical') == 'physical') ? 'selected' : '' }}>Physical Only</option>
                    <option value="ebook" {{ (old('book_type', $book->book_type ?? '') == 'ebook') ? 'selected' : '' }}>E-Book Only</option>
                    <option value="both" {{ (old('book_type', $book->book_type ?? '') == 'both') ? 'selected' : '' }}>Physical + E-Book</option>
                </select>
            </div>
            <div class="col-md-8 form-group mb-0">
                <label for="ebook_url">E-Book URL <span class="text-muted">(PDF, Google Drive, or external link)</span></label>
                <input type="url" class="form-control @error('ebook_url') is-invalid @enderror" name="ebook_url" id="ebook_url"
                       value="{{ old('ebook_url', $book->ebook_url ?? '') }}" placeholder="https://drive.google.com/file/d/...">
                @error('ebook_url') <span class="invalid-feedback">{{ $message }}</span> @enderror
            </div>
        </div>
    </div>
</div>

<div class="tpl-card-foot">
    <a href="{{ route('school.library.books.index') }}" class="btn tpl-btn-ghost">Cancel</a>
    <button type="submit" class="btn tpl-btn-primary">
        <i class="fas fa-save mr-1"></i> {{ $buttonText ?? 'Save' }}
    </button>
</div>

@section('css')
<style>
    /* Auto-fill panel — a highlighted utility strip above the real fields. */
    .lib-autofill {
        background: var(--tpl-primary-soft);
        border: 1px solid var(--tpl-primary-border);
        border-radius: var(--tpl-radius-sm);
        padding: 14px;
    }
    .lib-autofill-head {
        font-size: 13px;
        font-weight: 600;
        color: var(--tpl-primary);
        margin-bottom: 8px;
    }
    .lib-autofill-head i { margin-right: 6px; }
    #isbn-search-results .list-group-item { border-radius: var(--tpl-radius-sm); }

    /* E-book block — a quiet grouped section inside the form. */
    .lib-ebook {
        background: var(--tpl-bg-soft);
        border: 1px solid var(--tpl-border);
        border-radius: var(--tpl-radius-sm);
        padding: 14px;
        margin-top: 4px;
    }
    .lib-ebook-head {
        font-size: 13px;
        font-weight: 600;
        color: var(--tpl-text-2);
        margin-bottom: 10px;
    }
    .lib-ebook-head i { color: var(--tpl-primary); margin-right: 6px; }

    .lib-preview-label { font-size: 11.5px; color: var(--tpl-text-3); margin-bottom: 4px; }
    .lib-preview-img {
        max-height: 150px;
        border-radius: var(--tpl-radius-sm);
        border: 1px solid var(--tpl-border);
        background: var(--tpl-bg-soft);
    }
</style>
@append

@section('js')
<script>
$(document).ready(function() {
    // File input label update
    $('#cover_image').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').html(fileName);
    });

    // Google Books API Search
    const fetchUrl = "{{ route('school.library.books.fetch-isbn') }}";

    function populateFromResult(result) {
        $('#book-title').val(result.title + (result.subtitle ? ': ' + result.subtitle : ''));
        $('#book-author').val(result.author);
        $('#book-publisher').val(result.publisher);
        $('#book-isbn').val(result.isbn);
        $('#book-description').val(result.description);
        $('#book-year').val(result.publication_year);
        $('#book-language').val(result.language);
        $('#book-pages').val(result.page_count);
        $('#book-subject').val(result.subject);

        if (result.cover_image_url) {
            $('#cover_image_url').val(result.cover_image_url);
            $('#cover-preview-img').attr('src', result.cover_image_url).show();
            $('#cover-preview-label').show();
        }

        $('#isbn-search-results').hide();
        const source = result.source || 'API';
        toastr.success('Book details auto-filled from ' + source + '!');
    }

    $('#isbn-search-btn').on('click', function() {
        const query = $('#isbn-search-input').val().trim();
        if (!query) { toastr.warning('Please enter an ISBN or title.'); return; }

        $('#isbn-loading').show();
        $('#isbn-search-results').hide();

        $.ajax({
            url: fetchUrl,
            data: { q: query },
            success: function(response) {
                $('#isbn-loading').hide();
                if (!response.success) {
                    toastr.error(response.message || 'No results found.');
                    return;
                }

                if (response.count === 1) {
                    populateFromResult(response.results[0]);
                } else {
                    // Show multiple results for selection
                    let html = '<div class="list-group">';
                    response.results.forEach(function(r, i) {
                        html += `<a href="#" class="list-group-item list-group-item-action isbn-result-item py-2" data-index="${i}">
                            <div class="d-flex align-items-center">
                                <img src="${r.cover_image_url || 'https://placehold.co/40x60?text=?'}" class="mr-2 rounded" style="width:30px;height:45px;object-fit:cover;">
                                <div>
                                    <strong>${r.title}</strong><br>
                                    <small class="text-muted">${r.author || 'Unknown'} · ${r.isbn || 'No ISBN'} · ${r.publication_year || ''}</small>
                                </div>
                            </div>
                        </a>`;
                    });
                    html += '</div>';
                    $('#isbn-search-results').html(html).show();

                    // Store results globally for click handlers
                    window._isbnResults = response.results;
                }
            },
            error: function(xhr) {
                $('#isbn-loading').hide();
                const msg = xhr.responseJSON?.message || 'Failed to connect to Google Books API.';
                toastr.error(msg);
            }
        });
    });

    // Handle Enter key in search
    $('#isbn-search-input').on('keypress', function(e) {
        if (e.which === 13) { e.preventDefault(); $('#isbn-search-btn').click(); }
    });

    // Click on search result
    $(document).on('click', '.isbn-result-item', function(e) {
        e.preventDefault();
        const idx = $(this).data('index');
        if (window._isbnResults && window._isbnResults[idx]) {
            populateFromResult(window._isbnResults[idx]);
        }
    });
});
</script>
@append
