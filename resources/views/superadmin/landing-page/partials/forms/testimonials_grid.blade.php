<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Add customer testimonials here. They will be displayed in a 3-column grid.
</div>

{{-- Subtitle --}}
<div class="form-group">
    <label>Subtitle (Optional)</label>
    <input type="text" name="subtitle" class="form-control" value="{{ old('subtitle', $section->subtitle) }}" placeholder="e.g. What our clients say">
</div>

{{-- Repeater for Testimonials --}}
<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Testimonials List</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped" id="testimonials_table">
            <thead>
                <tr>
                    <th style="width: 20%;">Name</th>
                    <th style="width: 20%;">Role</th>
                    <th>Quote</th>
                    <th style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody id="testimonials_container">
                @php
                    $testimonials = $section->content['testimonials'] ?? [];
                @endphp
                @forelse($testimonials as $index => $item)
                    <tr class="testimonial-item">
                        <td>
                            <input type="text" name="content[testimonials][{{ $index }}][name]" class="form-control form-control-sm" placeholder="Name" value="{{ $item['name'] ?? '' }}">
                        </td>
                        <td>
                            <input type="text" name="content[testimonials][{{ $index }}][role]" class="form-control form-control-sm" placeholder="Role (e.g. Principal)" value="{{ $item['role'] ?? '' }}">
                        </td>
                        <td>
                            <textarea name="content[testimonials][{{ $index }}][quote]" class="form-control form-control-sm" rows="2" placeholder="Testimonial text...">{{ $item['quote'] ?? '' }}</textarea>
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                @empty
                    {{-- Empty state will be handled by JS adding a row if needed, or seeding --}}
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <button type="button" class="btn btn-success btn-sm" id="add_testimonial_btn"><i class="fas fa-plus"></i> Add Testimonial</button>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        let testimonialIndex = {{ count($testimonials) }};
        
        $('#add_testimonial_btn').click(function() {
            const row = `
                <tr class="testimonial-item">
                    <td>
                        <input type="text" name="content[testimonials][${testimonialIndex}][name]" class="form-control form-control-sm" placeholder="Name">
                    </td>
                    <td>
                        <input type="text" name="content[testimonials][${testimonialIndex}][role]" class="form-control form-control-sm" placeholder="Role">
                    </td>
                    <td>
                        <textarea name="content[testimonials][${testimonialIndex}][quote]" class="form-control form-control-sm" rows="2" placeholder="Testimonial text..."></textarea>
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
            $('#testimonials_container').append(row);
            testimonialIndex++;
        });

        $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
        });
    });
</script>
