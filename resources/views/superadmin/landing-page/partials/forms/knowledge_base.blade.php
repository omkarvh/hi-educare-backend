<div class="alert alert-info">
    <i class="fas fa-book"></i> Add help topics or knowledge base shortcuts.
</div>

<div class="form-group">
    <label>Subtitle</label>
    <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $section->subtitle) }}" placeholder="e.g. How can we help?">
</div>

{{-- Repeater --}}
<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Topics / Articles</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped" id="kb_table">
            <thead>
                <tr>
                    <th style="width: 10%;">Icon</th>
                    <th style="width: 25%;">Title</th>
                    <th>Description</th>
                    <th style="width: 20%;">Link</th>
                    <th style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody id="kb_container">
                @php
                    $articles = $section->content['articles'] ?? [];
                @endphp
                @forelse($articles as $index => $item)
                    <tr class="kb-item">
                        <td>
                            <input type="text" name="content[articles][{{ $index }}][icon]" class="form-control form-control-sm" placeholder="fas fa-book" value="{{ $item['icon'] ?? 'fas fa-book' }}">
                        </td>
                        <td>
                            <input type="text" name="content[articles][{{ $index }}][title]" class="form-control form-control-sm" placeholder="Title" value="{{ $item['title'] ?? '' }}">
                        </td>
                        <td>
                            <textarea name="content[articles][{{ $index }}][description]" class="form-control form-control-sm" rows="1">{{ $item['description'] ?? '' }}</textarea>
                        </td>
                         <td>
                            <input type="text" name="content[articles][{{ $index }}][link]" class="form-control form-control-sm" placeholder="/help/..." value="{{ $item['link'] ?? '' }}">
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                @empty
                    {{-- JS handled --}}
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <button type="button" class="btn btn-success btn-sm" id="add_kb_btn"><i class="fas fa-plus"></i> Add Topic</button>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        let kbIndex = {{ count($articles) }};
        
        $('#add_kb_btn').click(function() {
            const row = `
                <tr class="kb-item">
                    <td>
                        <input type="text" name="content[articles][${kbIndex}][icon]" class="form-control form-control-sm" placeholder="fas fa-book" value="fas fa-book">
                    </td>
                    <td>
                        <input type="text" name="content[articles][${kbIndex}][title]" class="form-control form-control-sm" placeholder="Title">
                    </td>
                    <td>
                        <textarea name="content[articles][${kbIndex}][description]" class="form-control form-control-sm" rows="1"></textarea>
                    </td>
                     <td>
                        <input type="text" name="content[articles][${kbIndex}][link]" class="form-control form-control-sm" placeholder="/help/...">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
            $('#kb_container').append(row);
            kbIndex++;
        });

        $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
        });
    });
</script>
