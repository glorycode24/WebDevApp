$(document).ready(function() {

    // --- 1. PRODUCT TABLE ---
    var productTable = $('#productTable').DataTable({
        "processing": true,
        "serverSide": true, 
        "ajax": { "url": "product_api.php", "type": "POST" },
        "columns": [
            { "data": "product_id" }, 
            { "data": "name" },
            { "data": "price", render: $.fn.dataTable.render.number(',', '.', 2, '$') },
            { "data": "stock_quantity" },
            { "data": "description", "render": function(data) { return data && data.length > 30 ? data.substr(0, 30) + '...' : data; } },
            { "data": "product_image", "render": function(data) { return `<img src="${data}" width="40" height="40" style="object-fit:cover;">`; } },
            {
                "data": null,
                "render": function (data, type, row) {
                    return `<button class="btn btn-sm btn-info editBtn" data-id="${row.product_id}">Edit</button> 
                            <button class="btn btn-sm btn-danger deleteBtn" data-id="${row.product_id}">Delete</button>`;
                }
            }
        ]
    });

    // --- 2. ORDER TABLE (NEW) ---
    // This connects to the admin_order_api.php file we just created
    var orderTable = $('#orderTable').DataTable({
        "ajax": "admin_order_api.php", 
        "order": [[ 0, "desc" ]], // Newest orders first
        "columns": [
            { "data": "order_id" },
            { "data": null, render: function(data, type, row) { return row.first_name + ' ' + row.last_name; } },
            { "data": "created_at" },
            { "data": "total_amount", render: $.fn.dataTable.render.number(',', '.', 2, '$') },
            { "data": "order_status", render: function(data) {
                return `<span class="badge bg-${data === 'Pending' ? 'warning' : 'success'}">${data}</span>`;
            }},
            {
                "data": null,
                "render": function (data, type, row) {
                    return `<button class="btn btn-sm btn-primary viewOrderBtn" data-id="${row.order_id}">View Items</button>`;
                }
            }
        ]
    });

    // --- 3. USER TABLE ---
    var userTable = $('#userTable').DataTable({
        "processing": true,
        "serverSide": true,
        "ajax": { "url": "user_api.php", "type": "POST" },
        "columns": [
            { "data": "user_id" },
            { "data": "email" },
            { "data": "first_name" },
            { "data": "role" },
            { "data": "actions" } 
        ]
    });

    // --- BUTTON HANDLERS ---

    // View Order Details
    $('#orderTable tbody').on('click', '.viewOrderBtn', function() {
        var id = $(this).data('id');
        
        // Set IDs for the modal and the hidden form input
        $('#view_order_id').text(id);
        $('#status_order_id').val(id); 
        $('#orderItemsTableBody').html('<tr><td colspan="4" class="text-center">Loading details...</td></tr>');
        
        // Show Modal
        new bootstrap.Modal(document.getElementById('orderModal')).show();

        // Fetch Data
        $.get('admin_order_api.php?order_id=' + id, function(data) {
            // Fill Info
            $('#view_shipping').text(data.info.shipping_address);
            $('#view_payment').text(data.info.payment_method);
            $('#view_total').text('$' + parseFloat(data.info.total_amount).toFixed(2));
            
            // Set Status Badge
            const status = data.info.order_status;
            let badgeClass = 'bg-secondary';
            if(status === 'Pending') badgeClass = 'bg-warning text-dark';
            else if(status === 'Completed' || status === 'Shipped') badgeClass = 'bg-success';
            else if(status === 'Cancelled') badgeClass = 'bg-danger';
            
            $('#view_status_badge').html(`<span class="badge ${badgeClass}">${status}</span>`);
            
            // Set Dropdown Value
            $('#status_select').val(status);

            // Fill Items Table
            var rows = '';
            if(data.items) {
                data.items.forEach(function(item) {
                    var subtotal = item.quantity * item.price_at_purchase;
                    rows += `<tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="${item.product_image}" width="30" class="me-2">
                                ${item.name}
                            </div>
                        </td>
                        <td>${item.quantity}</td>
                        <td>$${parseFloat(item.price_at_purchase).toFixed(2)}</td>
                        <td>$${subtotal.toFixed(2)}</td>
                    </tr>`;
                });
            }
            $('#orderItemsTableBody').html(rows);
        }, 'json');
    });

    // 2. Update Order Status
    $('#statusForm').submit(function(e) {
        e.preventDefault();
        
        if(!confirm("Change order status? If cancelling, stock will be restored.")) return;

        $.post('admin_order_status.php', $(this).serialize(), function(res) {
            if(res.success) {
                alert(res.message);
                // Refresh the table to show new status
                $('#orderTable').DataTable().ajax.reload(); 
                // Close modal
                bootstrap.Modal.getInstance(document.getElementById('orderModal')).hide();
            } else {
                alert("Error: " + res.message);
            }
        }, 'json');
    });

    // Open Add Product Modal
    $('button[data-bs-target="#addProductModal"]').click(function() {
        $('#productForm')[0].reset();
        $('#p_id').val('');
        $('#action_type').val('insert');
        $('#productModalLabel').text('Add New Product');
        new bootstrap.Modal(document.getElementById('productModal')).show();
    });

    // Edit Product
    $('#productTable tbody').on('click', '.editBtn', function() {
        var id = $(this).data('id');
        $.get('product_single_api.php?id=' + id, function(data) {
            $('#p_id').val(data.product_id);
            $('#p_name').val(data.name);
            $('#p_price').val(data.price);
            $('#p_stock').val(data.stock_quantity);
            $('#p_desc').val(data.description);
            $('#p_image').val(data.product_image);
            $('#action_type').val('update');
            $('#productModalLabel').text('Edit Product');
            new bootstrap.Modal(document.getElementById('productModal')).show();
        });
    });

    // Save Product
    $('#productForm').submit(function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        var action = $('#action_type').val(); 
        
        $.post('product_action.php?action=' + action, formData, function(response) {
            if(response.success) {
                bootstrap.Modal.getInstance(document.getElementById('productModal')).hide();
                productTable.ajax.reload();
                alert("Success: " + response.message);
            } else {
                alert("Error: " + response.message);
            }
        }, 'json');
    });

    // Delete Product
    $('#productTable tbody').on('click', '.deleteBtn', function() {
        if(confirm('Delete this product?')) {
            var id = $(this).data('id');
            $.post('product_action.php?action=delete', {product_id: id}, function(res) {
                productTable.ajax.reload();
            }, 'json');
        }
    });

    // Edit User Role
    $('#userTable tbody').on('click', '.editUserBtn', function() {
        var id = $(this).data('id');
        $.get('user_single_api.php?id=' + id, function(data) {
            $('#user_id_role').val(data.user_id);
            $('#user_name_display').text(data.first_name + ' ' + data.last_name);
            $('#role_select').val(data.role);
            new bootstrap.Modal(document.getElementById('userRoleModal')).show();
        });
    });

    // Save User Role
    $('#userRoleForm').submit(function(e) {
        e.preventDefault();
        $.post('user_action.php?action=update_role', $(this).serialize(), function(res) {
            bootstrap.Modal.getInstance(document.getElementById('userRoleModal')).hide();
            userTable.ajax.reload();
            alert(res.message);
        }, 'json');
    });

    // Delete User
    $('#userTable tbody').on('click', '.deleteUserBtn', function() {
        if(confirm('Are you sure? This cannot be undone.')) {
            var id = $(this).data('id');
            $.post('user_action.php?action=delete', {user_id: id}, function(res) {
                if(res.success) {
                    userTable.ajax.reload();
                } else {
                    alert(res.message);
                }
            }, 'json');
        }
    });
});