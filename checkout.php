<?php
// checkout.php
include_once 'includes/utils.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. Redirect if not logged in
if (!is_user_logged_in()) {
    header('Location: bootstrap.php'); 
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_item_count = get_cart_item_count(); 
$conn = get_db_connection();

// 2. Fetch current user details (Using your variable name: $user_data)
$user_sql = "SELECT first_name, last_name, home_address, email FROM users WHERE user_id = ?";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 3. Fetch Cart Items
$cart_sql = "SELECT c.quantity, p.name, p.price, p.product_image FROM carts c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cart_stmt->close();
$conn->close();

// 4. Calculate Total
$subtotal = 0;
foreach ($cart_items as $item) { 
    $subtotal += ($item['price'] * $item['quantity']); 
}
// Optional: Add a flat shipping rate
$shipping_fee = 50.00; 
$total = $subtotal + $shipping_fee;

if (empty($cart_items)) {
    header('Location: Cart.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout - Recur</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">

  <link href="./node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  
  <link rel="stylesheet" href="styles.css">

  <style>
      /* Page Specific Overrides */
      body {
          background-color: var(--shine-bg); /* Cream Background */
      }
      .checkout-header {
          /* Sage Green Gradient to match your theme */
          background: linear-gradient(rgba(122, 158, 126, 0.9), rgba(122, 158, 126, 0.7)), url('https://images.unsplash.com/photo-1556905055-8f358a7a47b2?q=80&w=2070&auto=format&fit=crop');
          background-size: cover;
          background-position: center;
          padding: 4rem 0 5rem 0; /* Extra padding bottom for the curve */
          border-radius: 0 0 50px 50px; /* The signature curve */
          margin-bottom: 3rem;
      }
      .summary-card {
          position: sticky;
          top: 2rem; 
          border: 1px solid var(--shine-accent);
          border-radius: 15px;
      }
      .form-control {
          border-radius: 8px;
          padding: 12px;
          border: 1px solid #e0e0e0;
      }
      .form-control:focus {
          border-color: var(--shine-primary);
          box-shadow: 0 0 0 0.2rem rgba(122, 158, 126, 0.25);
      }
      /* Custom Radio Buttons for Payment */
      .btn-outline-primary {
          color: var(--shine-primary);
          border-color: var(--shine-accent);
          background-color: #fff;
      }
      .btn-check:checked + .btn-outline-primary {
          background-color: var(--shine-primary);
          border-color: var(--shine-primary);
          color: #fff;
      }
  </style>
</head>
<body>

  <nav class="navbar navbar-light bg-white border-bottom sticky-top">
    <div class="container">
      <a class="navbar-brand" href="bootstrap.php" style="font-family: var(--font-heading); font-size: 1.5rem; color: var(--shine-primary);">Shine</a>
      <div class="ms-auto">
         <a href="Cart.php" class="text-decoration-none text-muted">
            <i class="fas fa-arrow-left me-1"></i> Back to Cart
         </a>
      </div>
    </div>
  </nav>

  <header class="text-center text-white checkout-header shadow-sm">
    <div class="container">
      <h1 class="display-4 fw-bold" style="font-family: var(--font-heading);">Secure Checkout</h1>
      <p class="lead mb-0 text-white-50">Complete your purchase</p>
    </div>
  </header>

  <div class="container pb-5">
    <form id="checkoutForm">
      <div class="row g-5">
        
        <div class="col-lg-8">
          
          <div class="card shadow-sm border-0 mb-4 rounded-4">
            <div class="card-header bg-white py-3 border-bottom-0">
              <h5 class="mb-0" style="color: var(--shine-primary); font-family: var(--font-heading);">
                  <i class="fas fa-map-marker-alt me-2"></i>Shipping Information
              </h5>
            </div>
            <div class="card-body p-4">
              <div class="row g-3">
                <div class="col-sm-6">
                  <label class="form-label text-muted small">First name</label>
                  <input type="text" class="form-control bg-light" name="first_name" value="<?php echo htmlspecialchars($user_data['first_name']); ?>" readonly>
                </div>
                <div class="col-sm-6">
                  <label class="form-label text-muted small">Last name</label>
                  <input type="text" class="form-control bg-light" name="last_name" value="<?php echo htmlspecialchars($user_data['last_name']); ?>" readonly>
                </div>
                <div class="col-12">
                  <label class="form-label text-muted small">Email</label>
                  <input type="email" class="form-control bg-light" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" readonly>
                </div>
                <div class="col-12">
                  <label for="address" class="form-label fw-bold">Shipping Address</label>
                  <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($user_data['home_address']); ?></textarea>
                  <div class="form-text text-muted">We will ship your order to this address.</div>
                </div>
              </div>
            </div>
          </div>

          <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-white py-3 border-bottom-0">
              <h5 class="mb-0" style="color: var(--shine-primary); font-family: var(--font-heading);">
                  <i class="fas fa-credit-card me-2"></i>Payment Method
              </h5>
            </div>
            <div class="card-body p-4">
              <div class="btn-group w-100 mb-4" role="group">
                  <input type="radio" class="btn-check" name="paymentMethod" id="credit" value="Credit Card" checked>
                  <label class="btn btn-outline-primary py-3 rounded-start" for="credit">
                      <i class="fas fa-credit-card fa-lg mb-1 d-block"></i> Credit Card
                  </label>

                  <input type="radio" class="btn-check" name="paymentMethod" id="cod" value="COD">
                  <label class="btn btn-outline-primary py-3 rounded-end" for="cod">
                      <i class="fas fa-truck fa-lg mb-1 d-block"></i> Cash on Delivery
                  </label>
              </div>

              <div id="card-details" class="p-4 rounded-3 border" style="background-color: #f8f9fa;">
                  <div class="row g-3">
                      <div class="col-md-6">
                          <label class="form-label small text-muted">Name on card</label>
                          <input type="text" class="form-control" placeholder="John Doe">
                      </div>
                      <div class="col-md-6">
                          <label class="form-label small text-muted">Card number</label>
                          <input type="text" class="form-control" placeholder="0000 0000 0000 0000">
                      </div>
                      <div class="col-md-6">
                          <label class="form-label small text-muted">Expiration</label>
                          <input type="text" class="form-control" placeholder="MM/YY">
                      </div>
                      <div class="col-md-6">
                          <label class="form-label small text-muted">CVV</label>
                          <input type="text" class="form-control" placeholder="123">
                      </div>
                  </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card shadow-sm summary-card bg-white">
            <div class="card-header bg-white py-3 border-bottom-0">
              <h5 class="mb-0" style="font-family: var(--font-heading); color: var(--shine-primary);">Order Summary</h5>
            </div>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php foreach ($cart_items as $item): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center py-3 border-light px-4">
                  <div class="d-flex align-items-center">
                      <img src="<?php echo htmlspecialchars($item['product_image'] ?? 'https://placehold.co/50'); ?>" 
                           alt="img" class="rounded me-3 shadow-sm" style="width: 50px; height: 50px; object-fit: cover;">
                      <div>
                        <h6 class="my-0 small fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                      </div>
                  </div>
                  <span class="text-muted small">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                </li>
                <?php endforeach; ?>
                
                <li class="list-group-item d-flex justify-content-between px-4 py-2 border-0 bg-light mt-2">
                    <span class="text-muted small">Subtotal</span>
                    <span class="fw-bold">₱<?php echo number_format($subtotal, 2); ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-4 py-2 border-0 bg-light">
                    <span class="text-muted small">Shipping (Flat Rate)</span>
                    <span class="fw-bold">₱<?php echo number_format($shipping_fee, 2); ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-4 py-3 border-top bg-light">
                  <span class="text-uppercase fw-bold">Total</span>
                  <span class="fs-5 fw-bold" style="color: var(--shine-primary);">₱<?php echo number_format($total, 2); ?></span>
                </li>
              </ul>
            </div>
            <div class="card-footer bg-white p-3 border-top-0">
              <button class="btn btn-primary btn-lg w-100 shadow-sm rounded-pill" type="submit">
                  <i class="fas fa-lock me-2"></i>Place Secure Order
              </button>
              <div class="text-center mt-3">
                  <small class="text-muted" style="font-size: 0.8rem;"><i class="fas fa-shield-alt me-1"></i> SSL Encrypted Transaction</small>
              </div>
            </div>
          </div>
        </div>

      </div>
    </form>
  </div>

  <div class="modal fade" id="successModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-center border-0 rounded-4">
        <div class="modal-body py-5">
          <div class="mb-3" style="color: var(--shine-primary);">
            <i class="fas fa-check-circle fa-5x"></i>
          </div>
          <h2 class="fw-bold mb-3" style="font-family: var(--font-heading);">Order Placed!</h2>
          <p class="text-muted mb-4 px-4">Thank you for shopping with Recur! Your order has been successfully processed.</p>
          <a href="profile.php" class="btn btn-primary btn-lg px-5 rounded-pill">View My Order</a>
        </div>
      </div>
    </div>
  </div>

  <script src="./node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script>
      // Toggle card details visibility
      const paymentRadios = document.querySelectorAll('input[name="paymentMethod"]');
      const cardDetails = document.getElementById('card-details');

      paymentRadios.forEach(radio => {
          radio.addEventListener('change', function() {
              if (this.value === 'COD') {
                  cardDetails.style.display = 'none';
              } else {
                  cardDetails.style.display = 'block';
              }
          });
      });

      // Handle Form Submission
      document.getElementById('checkoutForm').addEventListener('submit', function(e) {
          e.preventDefault();
          
          const btn = this.querySelector('button[type="submit"]');
          const originalContent = btn.innerHTML;
          btn.disabled = true;
          btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

          const formData = new FormData(this);

          fetch('place_order.php', {
              method: 'POST',
              body: formData
          })
          .then(response => response.json())
          .then(data => {
              if (data.success) {
                  setTimeout(() => {
                      const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                      successModal.show();
                  }, 800);
              } else {
                  alert('Error: ' + data.message);
                  btn.disabled = false;
                  btn.innerHTML = originalContent;
              }
          })
          .catch(error => {
              console.error(error);
              alert('Network Error. Please try again.');
              btn.disabled = false;
              btn.innerHTML = originalContent;
          });
      });
  </script>
</body>
</html>