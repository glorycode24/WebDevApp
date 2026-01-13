<?php
// profile.php
include_once 'includes/utils.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!is_user_logged_in()) {
    header('Location: bootstrap.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_item_count = get_cart_item_count();
$conn = get_db_connection();

// 1. Fetch User Details
$stmt = $conn->prepare("SELECT first_name, last_name, email, contact_number, home_address FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2. Fetch Order History
$order_sql = "SELECT order_id, created_at, total_amount, order_status, payment_method FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$order_stmt = $conn->prepare($order_sql);
$order_stmt->bind_param("i", $user_id);
$order_stmt->execute();
$orders = $order_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$order_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile - Shine</title>
  <link href="./node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">

  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
      <a class="navbar-brand" href="bootstrap.php">Shine</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav me-auto">
              <li class="nav-item"><a class="nav-link" href="bootstrap.php">Home</a></li>
              <li class="nav-item"><a class="nav-link" href="Products.php">Products</a></li>
              <li class="nav-item"><a class="nav-link" href="About.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="Contact.php">Contact</a></li>
          </ul>
          <ul class="navbar-nav ms-auto">
              <li class="nav-item">
                  <a class="nav-link" href="Cart.php">
                      <i class="fas fa-shopping-cart"></i> Cart
                      <span class="badge rounded-pill bg-danger"><?php echo $cart_item_count; ?></span>
                  </a>
              </li>
              <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                      Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                  </a>
                  <ul class="dropdown-menu">
                      <li><a class="dropdown-item active" href="profile.php">My Profile</a></li>
                      <li><hr class="dropdown-divider"></li>
                      <li><a class="dropdown-item" href="logout_handler.php">Logout</a></li>
                  </ul>
              </li>
          </ul>
      </div>
    </div>
  </nav>

  <div class="container py-5">
    <div class="row g-4">
        
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 text-primary"><i class="fas fa-user-circle me-2"></i>My Details</h5>
                </div>
                <div class="card-body">
                    <form id="profileForm">
                        <div class="mb-3">
                            <label class="form-label">Email (Read-only)</label>
                            <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Number</label>
                            <input type="text" class="form-control" name="contact_number" value="<?php echo htmlspecialchars($user['contact_number']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Home Address</label>
                            <textarea class="form-control" name="home_address" rows="3" required><?php echo htmlspecialchars($user['home_address']); ?></textarea>
                        </div>
                        
                        <hr>
                        <p class="text-muted small">Change Password (Optional)</p>
                        <div class="mb-3">
                            <input type="password" class="form-control" name="new_password" placeholder="New Password">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 text-primary"><i class="fas fa-box-open me-2"></i>Order History</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-5">
                            <p class="text-muted mb-0">You haven't placed any orders yet.</p>
                            <a href="Products.php" class="btn btn-link">Start Shopping</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Order #</th>
                                        <th>Date</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold">#<?php echo $order['order_id']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td>
                                            <?php 
                                                $status = $order['order_status'];
                                                $badgeClass = match($status) {
                                                    'Pending' => 'bg-warning text-dark',
                                                    'Shipped', 'Completed' => 'bg-success',
                                                    'Cancelled' => 'bg-danger',
                                                    default => 'bg-secondary'
                                                };
                                            ?>
                                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $status; ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-order-btn" data-id="<?php echo $order['order_id']; ?>">
                                                View Items
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
  </div>

  <div class="modal fade" id="userOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order Items</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modalOrderContent" class="text-center">Loading...</div>
            </div>
        </div>
    </div>
  </div>

  <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1100;"></div>

  <script src="./node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="./node_modules/jquery/dist/jquery.min.js"></script>
  
  <script>
    // Reusable Toast
    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toastContainer');
        const toastEl = document.createElement('div');
        const bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
        
        toastEl.className = `toast align-items-center text-white ${bgClass} border-0`;
        toastEl.innerHTML = `
          <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
          </div>`;
        
        toastContainer.appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { delay: 2000 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    }

    $(document).ready(function() {
        
        // 1. Handle Profile Update
        $('#profileForm').on('submit', function(e) {
            e.preventDefault();
            const btn = $(this).find('button');
            const originalText = btn.text();
            btn.prop('disabled', true).text('Saving...');

            $.post('profile_update.php', $(this).serialize(), function(res) {
                if (res.success) {
                    showToast(res.message, 'success');
                } else {
                    showToast(res.message, 'error');
                }
                btn.prop('disabled', false).text(originalText);
            }, 'json').fail(function() {
                showToast('Server error occurred.', 'error');
                btn.prop('disabled', false).text(originalText);
            });
        });

        // 2. Handle "View Items" Click (Reuse Admin API logic)
        $('.view-order-btn').on('click', function() {
            const orderId = $(this).data('id');
            const modal = new bootstrap.Modal(document.getElementById('userOrderModal'));
            modal.show();
            
            // Re-using the admin API to fetch items is fine since we are just reading order items
            // But strict security would suggest making a 'user_order_api.php'. 
            // For now, let's assume we can fetch data cleanly.
            
            // To be cleaner, let's just make a quick inline fetch here or create a new user-facing API.
            // Since we didn't create a 'user_order_api.php', we can actually use 'admin_order_api.php' 
            // IF we removed the admin check. But we shouldn't do that.
            
            // ALTERNATIVE: Let's just create a quick fetch inside profile.php? No, cleaner to have separate file.
            // Solution: We will create a simple 'user_order_details.php' for this modal below.
            
            $.get('user_order_details.php?order_id=' + orderId, function(data) {
                let html = '<ul class="list-group list-group-flush text-start">';
                data.items.forEach(item => {
                    html += `
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <img src="${item.product_image}" style="width:40px; height:40px; object-fit:cover;" class="rounded me-2">
                                <div>
                                    <h6 class="mb-0 small">${item.name}</h6>
                                    <small class="text-muted">Qty: ${item.quantity}</small>
                                </div>
                            </div>
                            <span class="small fw-bold">$${(item.quantity * item.price_at_purchase).toFixed(2)}</span>
                        </li>
                    `;
                });
                html += '</ul>';
                html += `<div class="mt-3 text-end fw-bold border-top pt-2">Total: $${parseFloat(data.info.total_amount).toFixed(2)}</div>`;
                
                $('#modalOrderContent').html(html);
            }, 'json');
        });
    });
  </script>
</body>
</html>