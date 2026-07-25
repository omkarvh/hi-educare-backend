@push('css')
<style>
    .dd-handle { height: auto; padding: 10px; border-radius: 3px; border: 1px solid #ddd; background: #fafafa; }
    .dd-item > button { margin-top: 12px; }
    .item-details { display: flex; align-items: center; width: 100%; }
    .item-info { flex-grow: 1; }
    .item-name { font-weight: bold; }
    .item-route { font-size: 0.8em; color: #6c757d; font-style: italic; }
    .item-actions { margin-left: auto; white-space: nowrap; }
    .role-tags { margin-top: 5px; }
    .role-tags .badge { margin-right: 5px; font-size: 0.75em; }
</style>
@endpush

@push('js')
<script>
$(function () {
    // Initialize Nestable
    $('#nestable-menu').nestable({ maxDepth: 3 });

    // Save Menu Structure
    $('#saveMenuOrderBtn').on('click', function () {
        let order = $('#nestable-menu').nestable('serialize');
        let button = $(this);
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: "{{ route('superadmin.master-menu.save-order') }}",
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                order: JSON.stringify(order)
            },
            success: function (response) {
                Swal.fire('Success!', response.message, 'success');
            },
            error: function () {
                Swal.fire('Error!', 'Could not save menu structure.', 'error');
            },
            complete: function () {
                button.prop('disabled', false).html('<i class="fas fa-save"></i> Save Structure');
            }
        });
    });

    // Handle Edit Button Click (using event delegation for dynamically added items)
    $('#nestable-menu').on('click', '.edit-item-btn', function () {
        var item = $(this).data('item');
        var roles = $(this).data('roles'); // This should be an array of role names
        var updateUrl = "{{ url('superadmin/master-menu') }}/" + item.id;

        $('#editMenuItemForm').attr('action', updateUrl);
        $('#edit_name').val(item.name);
        $('#edit_icon').val(item.icon);
        $('#edit_route').val(item.route);

        // Reset and check roles in the multi-select
        $('#edit_roles option').prop('selected', false);
        if (roles && roles.length > 0) {
             $('#edit_roles').val(roles);
        }
        
        $('#editMenuItemModal').modal('show');
    });

    // Handle Delete Button Click (using event delegation)
    $('#nestable-menu').on('click', '.delete-item-btn', function () {
        var form = $(this).closest('form');
        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the item and all its children!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        })
    });
});
</script>
@endpush