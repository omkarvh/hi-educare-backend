<div class="alert alert-info">
    <i class="fas fa-info-circle"></i> Add client names or logo URLs. Logos display in an infinite scrolling carousel.
</div>

{{-- Repeater for Clients --}}
<div class="card card-secondary">
    <div class="card-header">
        <h3 class="card-title">Clients / Partners</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped" id="clients_table">
            <thead>
                <tr>
                    <th style="width: 40%;">Client Name</th>
                    <th style="width: 50%;">Logo URL (Optional)</th>
                    <th style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody id="clients_container">
                @php
                    $clients = $section->content['clients'] ?? [];
                @endphp
                @forelse($clients as $index => $item)
                    <tr class="client-item">
                        <td>
                            <input type="text" name="content[clients][{{ $index }}][name]" class="form-control form-control-sm" placeholder="Client Name" value="{{ $item['name'] ?? '' }}">
                        </td>
                        <td>
                            <input type="text" name="content[clients][{{ $index }}][logo_url]" class="form-control form-control-sm" placeholder="https://..." value="{{ $item['logo_url'] ?? '' }}">
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                @empty
                    {{-- Empty state handled by JS --}}
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <button type="button" class="btn btn-success btn-sm" id="add_client_btn"><i class="fas fa-plus"></i> Add Client</button>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        let clientIndex = {{ count($clients) }};
        
        $('#add_client_btn').click(function() {
            const row = `
                <tr class="client-item">
                    <td>
                        <input type="text" name="content[clients][${clientIndex}][name]" class="form-control form-control-sm" placeholder="Client Name">
                    </td>
                    <td>
                        <input type="text" name="content[clients][${clientIndex}][logo_url]" class="form-control form-control-sm" placeholder="https://...">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm remove-row"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `;
            $('#clients_container').append(row);
            clientIndex++;
        });

        $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
        });
    });
</script>
