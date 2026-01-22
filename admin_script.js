$(document).ready(function() {

    // --- HELPER: Show Custom Feedback Modal ---
    function showAdminMessage(title, message, isSuccess = true) {
        const icon = isSuccess 
            ? '<i class="fas fa-check-circle text-success fa-3x"></i>' 
            : '<i class="fas fa-times-circle text-danger fa-3x"></i>';
        
        $('#feedbackIcon').html(icon);
        $('#feedbackTitle').text(title);
        $('#feedbackMessage').text(message);
        new bootstrap.Modal(document.getElementById('feedbackModal')).show();
    }

    // --- 1. PRODUCT TABLE ---
    var productTable = $('#productTable').DataTable({
        "processing": true,
        "serverSide": true, 
        "ajax": { "url": "product_api.php", "type": "POST" },
        "columns": [
            { "data": "product_id" }, 
            { "data": "name" },
            { "data": "price", render: $.fn.dataTable.render.number(',', '.', 2, '₱') },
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

    // --- 2. ORDER TABLE ---
    var orderTable = $('#orderTable').DataTable({
        "ajax": "admin_order_api.php", 
        "order": [[ 0, "desc" ]], 
        "columns": [
            { "data": "order_id" },
            { "data": null, render: function(data, type, row) { return row.first_name + ' ' + row.last_name; } },
            { "data": "created_at" },
            { "data": "total_amount", render: $.fn.dataTable.render.number(',', '.', 2, '₱') },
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


    // ============================================
    // PRODUCT ACTIONS
    // ============================================

    // Open Add Modal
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

    // Save Product (Add/Update)
    $('#productForm').submit(function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        var action = $('#action_type').val(); 
        
        $.post('product_action.php?action=' + action, formData, function(response) {
            // Close the form modal first
            bootstrap.Modal.getInstance(document.getElementById('productModal')).hide();
            
            if(response.success) {
                productTable.ajax.reload();
                // Show Success Modal
                showAdminMessage("Success!", response.message, true);
            } else {
                // Show Error Modal
                showAdminMessage("Error", response.message, false);
            }
        }, 'json');
    });

    // --- DELETE PRODUCT LOGIC ---
    let productToDelete = null;

    // 1. Click Trash Icon (Matches the .deleteBtn class in your table)
    $('#productTable tbody').on('click', '.deleteBtn', function() {
        // Get the ID from the button's data-id attribute
        productToDelete = $(this).data('id');
        
        console.log("Delete requested for Product ID:", productToDelete); // Debugging

        // Show the Confirmation Modal
        const modalEl = document.getElementById('deleteProductConfirmModal');
        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    });

    // 2. Click "Delete" inside the Modal
    $('#confirmDeleteProductBtn').click(function() {
        if(productToDelete) {
            const btn = $(this);
            const originalText = btn.text();
            
            // Disable button to indicate loading
            btn.prop('disabled', true).text('Deleting...');

            // Send request to server
            // We send 'id' because that is usually what product_action.php expects
            $.post('product_action.php', { 
                action: 'delete', 
                id: productToDelete 
            }, function(res) {
                
                // Hide Modal
                const modalEl = document.getElementById('deleteProductConfirmModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                if(modal) modal.hide();
                
                // Reset Button
                btn.prop('disabled', false).text(originalText);

                // Handle Success/Error
                if(res.success) {
                    // Refresh the table automatically
                    productTable.ajax.reload(); 
                    showAdminMessage("Deleted!", res.message, true);
                } else {
                    showAdminMessage("Error", res.message, false);
                }
            }, 'json')
            .fail(function() {
                alert("Server connection failed.");
                btn.prop('disabled', false).text(originalText);
            });
        }
    });


    // ============================================
    // USER ACTIONS
    // ============================================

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
            
            if(res.success) showAdminMessage("Updated", res.message, true);
            else showAdminMessage("Error", res.message, false);

        }, 'json');
    });

    // --- DELETE USER LOGIC ---
    let userToDelete = null;

    $('#userTable tbody').on('click', '.deleteUserBtn', function() {
        userToDelete = $(this).data('id');
        new bootstrap.Modal(document.getElementById('deleteUserConfirmModal')).show();
    });

    $('#confirmDeleteUserBtn').click(function() {
        if(userToDelete) {
            $.post('user_action.php?action=delete', {user_id: userToDelete}, function(res) {
                bootstrap.Modal.getInstance(document.getElementById('deleteUserConfirmModal')).hide();
                
                if(res.success) {
                    userTable.ajax.reload();
                    showAdminMessage("Deleted", res.message, true);
                } else {
                    showAdminMessage("Error", res.message, false);
                }
            }, 'json');
        }
    });


    // ============================================
    // ORDER ACTIONS
    // ============================================

    // View Order Details
    $('#orderTable tbody').on('click', '.viewOrderBtn', function() {
        var id = $(this).data('id');
        $('#view_order_id').text(id);
        $('#status_order_id').val(id); 
        $('#orderItemsTableBody').html('<tr><td colspan="4" class="text-center">Loading details...</td></tr>');
        
        new bootstrap.Modal(document.getElementById('orderModal')).show();

        $.get('admin_order_api.php?order_id=' + id, function(data) {
            $('#view_shipping').text(data.info.shipping_address);
            $('#view_payment').text(data.info.payment_method);
            $('#view_total').text('₱' + parseFloat(data.info.total_amount).toFixed(2));
            
            const status = data.info.order_status;
            let badgeClass = 'bg-secondary';
            if(status === 'Pending') badgeClass = 'bg-warning text-dark';
            else if(status === 'Completed' || status === 'Shipped') badgeClass = 'bg-success';
            else if(status === 'Cancelled') badgeClass = 'bg-danger';
            
            $('#view_status_badge').html(`<span class="badge ${badgeClass}">${status}</span>`);
            $('#status_select').val(status);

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

    // --- UPDATE ORDER STATUS LOGIC ---
    
    // 1. Submit form -> Show Confirmation Modal instead of confirm()
    $('#statusForm').submit(function(e) {
        e.preventDefault();
        new bootstrap.Modal(document.getElementById('statusConfirmModal')).show();
    });

    // 2. Click "Yes" in Modal -> Perform AJAX
    $('#confirmStatusBtn').click(function() {
        var formData = $('#statusForm').serialize();
        
        $.post('admin_order_status.php', formData, function(res) {
            bootstrap.Modal.getInstance(document.getElementById('statusConfirmModal')).hide();
            
            if(res.success) {
                // Refresh table
                $('#orderTable').DataTable().ajax.reload(); 
                // Close order details modal
                bootstrap.Modal.getInstance(document.getElementById('orderModal')).hide();
                // Show Success Message
                showAdminMessage("Updated", res.message, true);
            } else {
                showAdminMessage("Error", res.message, false);
            }
        }, 'json');
    });

});