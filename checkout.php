<?php
// checkout.php
include_once 'includes/utils.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (!is_user_logged_in()) {
    header('Location: bootstrap.php'); // Redirect if not logged in
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_item_count = get_cart_item_count(); 
$conn = get_db_connection();

// Fetch current user details
$user_sql = "SELECT first_name, last_name, home_address, email FROM users WHERE user_id = ?";
$stmt = $conn->prepare($user_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch Cart Items
$cart_sql = "SELECT c.quantity, p.name, p.price, p.product_image FROM carts c JOIN products p ON c.product_id = p.product_id WHERE c.user_id = ?";
$cart_stmt = $conn->prepare($cart_sql);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cart_stmt->close();
$conn->close();

// Calculate Total
$total = 0;
foreach ($cart_items as $item) { $total += ($item['price'] * $item['quantity']); }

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
  <title>Checkout - Shine</title>
  <link href="./node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
      .checkout-hero {
          background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://picsum.photos/1200/400?checkout');
          background-size: cover;
          background-position: center;
          padding: 3rem 0;
      }
      .summary-card {
          position: sticky;
          top: 2rem; /* Keeps summary visible while scrolling */
      }
      .form-icon {
          color: #6c757d;
      }
  </style>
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
                  <a class="nav-link active" href="Cart.php">
                      <i class="fas fa-shopping-cart"></i> Cart
                      <span class="badge rounded-pill bg-danger"><?php echo $cart_item_count; ?></span>
                  </a>
              </li>
              <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                      Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!
                  </a>
                  <ul class="dropdown-menu">
                      <li><a class="dropdown-item" href="logout_handler.php">Logout</a></li>
                  </ul>
              </li>
          </ul>
      </div>
    </div>
  </nav>

  <header class="text-center text-white checkout-hero mb-5">
    <div class="container">
      <h1 class="display-4 fw-bold">Secure Checkout</h1>
      <p class="lead mb-0">Complete your purchase securely</p>
    </div>
  </header>

  <div class="container pb-5">
    <form id="checkoutForm">
      <div class="row g-5">
        
        <div class="col-lg-8">
          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
              <h5 class="mb-0 text-primary"><i class="fas fa-map-marker-alt me-2"></i>Shipping Information</h5>
            </div>
            <div class="card-body p-4">
              <div class="row g-3">
                <div class="col-sm-6">
                  <label class="form-label text-muted">First name</label>
                  <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user_data['first_name']); ?>" readonly>
                </div>
                <div class="col-sm-6">
                  <label class="form-label text-muted">Last name</label>
                  <input type="text" class="form-control bg-light" value="<?php echo htmlspecialchars($user_data['last_name']); ?>" readonly>
                </div>
                <div class="col-12">
                  <label class="form-label text-muted">Email</label>
                  <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($user_data['email']); ?>" readonly>
                </div>
                <div class="col-12">
                  <label for="address" class="form-label fw-bold">Shipping Address</label>
                  <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($user_data['home_address']); ?></textarea>
                  <div class="form-text">We will ship your order to this address.</div>
                </div>
              </div>
            </div>
          </div>

          <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
              <h5 class="mb-0 text-primary"><i class="fas fa-credit-card me-2"></i>Payment Method</h5>
            </div>
            <div class="card-body p-4">
              <div class="btn-group w-100 mb-4" role="group">
                  <input type="radio" class="btn-check" name="paymentMethod" id="credit" value="Credit Card" checked>
                  <label class="btn btn-outline-primary py-3" for="credit">
                      <i class="fas fa-credit-card fa-lg mb-1 d-block"></i> Credit Card
                  </label>

                  <input type="radio" class="btn-check" name="paymentMethod" id="cod" value="COD">
                  <label class="btn btn-outline-primary py-3" for="cod">
                      <i class="fas fa-truck fa-lg mb-1 d-block"></i> Cash on Delivery
                  </label>
              </div>

              <div id="card-details" class="p-3 bg-light rounded border">
                  <div class="row g-3">
                      <div class="col-md-6">
                          <label class="form-label small">Name on card</label>
                          <input type="text" class="form-control" placeholder="John Doe">
                      </div>
                      <div class="col-md-6">
                          <label class="form-label small">Card number</label>
                          <input type="text" class="form-control" placeholder="0000 0000 0000 0000">
                      </div>
                      <div class="col-md-6">
                          <label class="form-label small">Expiration</label>
                          <input type="text" class="form-control" placeholder="MM/YY">
                      </div>
                      <div class="col-md-6">
                          <label class="form-label small">CVV</label>
                          <input type="text" class="form-control" placeholder="123">
                      </div>
                  </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card shadow-sm border-0 summary-card">
            <div class="card-header bg-primary text-white py-3">
              <h5 class="mb-0">Order Summary</h5>
            </div>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php foreach ($cart_items as $item): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                  <div class="d-flex align-items-center">
                      <img src="<?php echo htmlspecialchars($item['product_image'] ?? 'https://placehold.co/50'); ?>" 
                           alt="img" class="rounded me-3" style="width: 50px; height: 50px; object-fit: cover;">
                      <div>
                        <h6 class="my-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                        <small class="text-muted">Qty: <?php echo $item['quantity']; ?> x $<?php echo number_format($item['price'], 2); ?></small>
                      </div>
                  </div>
                  <span class="text-muted">$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                </li>
                <?php endforeach; ?>
                
                <li class="list-group-item d-flex justify-content-between bg-light fw-bold py-3">
                  <span class="text-uppercase">Total (USD)</span>
                  <span class="fs-5">$<?php echo number_format($total, 2); ?></span>
                </li>
              </ul>
            </div>
            <div class="card-footer bg-white p-3">
              <button class="btn btn-success btn-lg w-100 shadow-sm" type="submit">
                  <i class="fas fa-lock me-2"></i>Place Secure Order
              </button>
              <div class="text-center mt-2">
                  <small class="text-muted"><i class="fas fa-shield-alt me-1"></i> SSL Encrypted Transaction</small>
              </div>
            </div>
          </div>
          <div class="text-center mt-3">
              <a href="Cart.php" class="text-decoration-none text-secondary"><i class="fas fa-arrow-left me-1"></i> Back to Cart</a>
          </div>
        </div>

      </div>
    </form>
  </div>

  <div class="modal fade" id="successModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-center border-0">
        <div class="modal-body py-5">
          <div class="mb-3 text-success">
            <i class="fas fa-check-circle fa-5x"></i>
          </div>
          <h2 class="fw-bold mb-3">Order Placed!</h2>
          <p class="text-muted mb-4">Thank you for shopping with Shine! Your order has been successfully processed.</p>
          <a href="Products.php" class="btn btn-primary btn-lg px-5 rounded-pill">Continue Shopping</a>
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
                  // Wait a tiny bit just to show the loading state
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
              alert('Network Error');
              btn.disabled = false;
              btn.innerHTML = originalContent;
          });
      });
  </script>
</body>
</html>