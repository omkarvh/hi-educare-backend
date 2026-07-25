@push('css')
<style>
    #role-order-list li {
        cursor: move;
        padding: 12px;
        border: 1px solid #ddd;
        background-color: #f9f9f9;
        margin-bottom: 5px;
        border-radius: 3px;
    }
    #role-order-list li:hover {
        background-color: #f1f1f1;
    }
</style>
@endpush

@push('js')
<script>
$(function () {
    let currentRoleId = null;

    // Make the list sortable
    $("#role-order-list").sortable({
        placeholder: "ui-state-highlight",
        update: function(event, ui) {
            // Optional: You could enable the save button on reorder
        }
    });
    
    $('#roleSelector').on('change', function() {
        currentRoleId = $(this).val();
        if (!currentRoleId) {
            $('#role-order-list').html('');
            $('#saveRoleOrderBtn').hide();
            return;
        }

        let url = `{{ url('superadmin/master-menu/role-order') }}/${currentRoleId}`;
        $('#role-order-list').html('<li class="list-group-item"><i class="fas fa-spinner fa-spin"></i> Loading...</li>');

        $.get(url, function(data) {
            let listHtml = '';
            data.forEach(function(item) {
                listHtml += `<li class="list-group-item" data-id="${item.id}"><i class="${item.icon || 'fas fa-grip-vertical'} mr-2"></i>${item.name}</li>`;
            });
            $('#role-order-list').html(listHtml);
            $('#saveRoleOrderBtn').show();
        }).fail(function() {
            $('#role-order-list').html('<li class="list-group-item text-danger">Failed to load menu items.</li>');
        });
    });

    $('#saveRoleOrderBtn').on('click', function() {
        if (!currentRoleId) return;

        let order = $('#role-order-list').sortable('toArray', { attribute: 'data-id' });
        let button = $(this);
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        
        let url = `{{ url('superadmin/master-menu/role-order') }}/${currentRoleId}`;

        $.ajax({
            url: url,
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                order: order
            },
            success: function(response) {
                Swal.fire('Success!', response.message, 'success');
            },
            error: function() {
                Swal.fire('Error!', 'Could not save the order.', 'error');
            },
            complete: function() {
                button.prop('disabled', false).html('<i class="fas fa-save"></i> Save Order for this Role');
            }
        });
    });
});
</script>
@endpush