<?php

// --- CRITICAL: Start the session at the very beginning ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'includes/utils.php';

$current_user_name = $_SESSION['user_name'] ?? 'Guest';
$cart_item_count = get_cart_item_count(); // Calculate the count for display

// Redirect to login if not logged in
if (!is_user_logged_in()) {
    header('Location: bootstrap.php');
    exit;
}

// Get the user ID for fetching cart data
$user_id = $_SESSION['user_id'];

/**
 * Fetches all cart items for the current user.
 * @param int $user_id The ID of the logged-in user.
 * @return array An array of cart items, or an empty array on failure.
 */
function get_user_cart_items($user_id) {
    $conn = get_db_connection();
    if ($conn === null) return [];

    // SQL to join carts with products to get details
    $sql = "SELECT 
                c.product_id, 
                c.quantity, 
                p.name, 
                p.price, 
                p.product_image,
                p.stock_quantity
            FROM carts c
            JOIN products p ON c.product_id = p.product_id
            WHERE c.user_id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Bag Fetch SQL Prepare Failed: " . $conn->error);
        $conn->close();
        return [];
    }

    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        error_log("Bag Fetch SQL Execute Failed: " . $stmt->error);
        $stmt->close();
        $conn->close();
        return [];
    }

    $result = $stmt->get_result();
    $cart_items = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();
    $conn->close();
    
    return $cart_items;
}

$cart_items = get_user_cart_items($user_id);
$cart_total = 0.00; // Initialize cart total
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bag - Recur</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">

  <!-- Bootstrap CSS (comment out to see plain HTML) -->
<link href="./node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="./node_modules/bootstrap/dist/css/bootstrap.min.css" rel="stylesheet">

<link rel="stylesheet" href="styles.css">

  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    /* Add a custom style for validation error messages if you want them to be red */
    .error {
      color: #dc3545; /* Bootstrap's danger color */
      font-size: 0.875em;
      margin-top: 0.25rem;
    }
  </style>
</head>
<body>
  
  <!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
      <div class="container">
      <a class="navbar-brand" href="bootstrap.php">Recur</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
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
                    <!-- CART LINK WITH DYNAMIC COUNT -->
                    <li class="nav-item">
  <a class="nav-link active position-relative" href="Cart.php">
    <i class="fas fa-shopping-bag"></i> Bag
    <!-- Dynamic Bag Count Badge -->
    <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle">
      <?php echo $cart_item_count; ?>
    </span>
  </a>
</li>
                    
                    <!-- DYNAMIC AUTH SECTION -->
                    <?php if (is_user_logged_in()): ?>
            <!-- Logged In User Links -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!
              </a>
              <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
    <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
    <li><hr class="dropdown-divider"></li>
    <li><a class="dropdown-item" href="logout_handler.php">Logout</a></li>
</ul>
            </li>
          <?php else: ?>
            <!-- Guest Links -->
            <li class="nav-item">
              <!-- data-bs-toggle and data-bs-target are used by Bootstrap to open the modal -->
              <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
                <i class="fas fa-sign-in-alt"></i> Login
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#registerModal">
                <i class="fas fa-user-plus"></i> Register
              </a>
            </li>
          <?php endif; ?>
                </ul>
            </div>
    </div>
  </nav>

  <!-- CART HEADER -->
  <header class="text-center text-white d-flex align-items-center justify-content-center" 
        style="background: linear-gradient(rgba(122, 158, 126, 0.9), rgba(122, 158, 126, 0.7)), url('https://images.unsplash.com/photo-1483985988355-763728e1935b?q=80&w=2070&auto=format&fit=crop'); background-size: cover; background-position: center; height: 300px; border-radius: 0 0 50px 50px; margin-bottom: 3rem;">
    <div class="container">
        <h1 class="display-3 fw-bold mb-2" style="font-family: var(--font-heading);">Your Shopping Bag</h1>
        <p class="lead fs-4 text-white-50">Review your sustainable finds.</p>
    </div>
</header>

  <!-- CART CONTENT -->
  <div class="container pb-5">
    <div id="cart-message" class="alert d-none" role="alert"></div>

    <?php if (empty($cart_items)): ?>
        <div class="card shadow-sm border-0 rounded-4 p-5 text-center">
            <div class="mb-3 text-muted"><i class="fas fa-shopping-bag fa-4x"></i></div>
            <h3 class="fw-bold" style="font-family: var(--font-heading);">Your bag is empty</h3>
            <p class="text-muted">Looks like you haven't found your treasures yet.</p>
            <a href="Products.php" class="btn btn-primary mt-3 px-5 rounded-pill">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="mb-0" style="color: var(--shine-primary); font-family: var(--font-heading);">
                    <i class="fas fa-list me-2"></i>Items in your bag
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th scope="col" class="ps-4 py-3">Product</th>
                            <th scope="col" class="text-center py-3">Price</th>
                            <th scope="col" class="text-center py-3">Quantity</th>
                            <th scope="col" class="text-end py-3">Subtotal</th>
                            <th scope="col" class="pe-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody id="cart-table-body" class="bg-white">
                        <?php foreach ($cart_items as $item): 
                            $subtotal = $item['quantity'] * $item['price'];
                            $cart_total += $subtotal;
                        ?>
                        <tr id="cart-item-<?php echo $item['product_id']; ?>" data-product-id="<?php echo $item['product_id']; ?>" data-price="<?php echo htmlspecialchars($item['price']); ?>">
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo htmlspecialchars($item['product_image'] ?? 'https://placehold.co/80x80?text=No+Image'); ?>" 
                                         alt="Product" class="rounded shadow-sm me-3" 
                                         style="width: 70px; height: 70px; object-fit: cover;"
                                         onerror="this.src='https://placehold.co/80?text=No+Img';">
                                    <div>
                                        <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                                        <span class="badge bg-light text-muted border">Stock: <?php echo htmlspecialchars($item['stock_quantity']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">₱<span class="product-price"><?php echo number_format($item['price'], 2); ?></span></td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center align-items-center bg-light rounded-pill p-1 d-inline-flex border">
                                    <button class="btn btn-sm btn-link text-decoration-none text-dark decrease-qty" data-product-id="<?php echo $item['product_id']; ?>"><i class="fas fa-minus small"></i></button>
                                    <input type="number" 
                                           class="form-control form-control-sm qty-input border-0 bg-transparent text-center p-0" 
                                           style="width: 40px;"
                                           value="<?php echo htmlspecialchars($item['quantity']); ?>" 
                                           min="1" 
                                           max="<?php echo htmlspecialchars($item['stock_quantity']); ?>"
                                           data-product-id="<?php echo $item['product_id']; ?>"
                                           onchange="updateCartItem(this)">
                                    <button class="btn btn-sm btn-link text-decoration-none text-dark increase-qty" data-product-id="<?php echo $item['product_id']; ?>"><i class="fas fa-plus small"></i></button>
                                </div>
                            </td>
                            <td class="text-end fw-bold" style="color: var(--shine-primary);">₱<span class="item-subtotal-display" id="subtotal-<?php echo $item['product_id']; ?>"><?php echo number_format($subtotal, 2); ?></span></td>
                            <td class="pe-4 text-end">
                                <button class="btn btn-link text-danger p-0 remove-item" data-product-id="<?php echo $item['product_id']; ?>" title="Remove">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card-footer bg-white p-4 border-top">
                <div class="row align-items-center">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <a href="Products.php" class="text-decoration-none text-muted">
                            <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                        </a>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="d-flex justify-content-between justify-content-md-end align-items-center mb-3">
                            <span class="text-muted me-3">Grand Total:</span>
                            <span class="display-6 fw-bold" style="color: var(--shine-primary); font-size: 1.5rem;">
                                ₱<span id="cart-total-display"><?php echo number_format($cart_total, 2); ?></span>
                            </span>
                        </div>
                        <a href="checkout.php" class="btn btn-primary btn-lg rounded-pill px-5 shadow-sm">
                            Checkout <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

  <!-- LOGIN MODAL -->
  <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="loginModalLabel">Log In</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">

        <?php 
            include 'login_form.php';
        ?>
        
        </div>
        <div class="modal-footer justify-content-center">
          <p class="mb-0">Not have an account yet? <a href="#" class="text-decoration-none" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#registerModal">Sign up</a></p>
        </div>
      </div>
    </div>
  </div>

  <!-- REGISTRATION MODAL -->
  <div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="registerModalLabel">Sign Up</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          
        <?php 
            include 'signup_form.php'; 
        ?>

        </div>
        <div class="modal-footer justify-content-center">
          <p class="mb-0">Already have an account? <a href="#" class="text-decoration-none" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#loginModal">Log in</a></p>
        </div>
      </div>
    </div>
  </div>

  <!-- FORGOT PASSWORD MODAL -->
  <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="forgotPasswordModalLabel">Reset Password</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p class="text-muted mb-4">Enter your email address and we'll send you a link to reset your password.</p>
          <form id="forgotPasswordForm">
            <div class="mb-3">
              <label for="resetEmail" class="form-label">Email address</label>
              <input type="email" class="form-control" id="resetEmail" name="resetEmail" required> 
            </div>
            <div class="d-grid">
              <button type="submit" class="btn btn-primary">Send Reset Link</button>
            </div>
          </form>
        </div>
        <div class="modal-footer justify-content-center">
          <p class="mb-0">Remember your password? <a href="#" class="text-decoration-none" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#loginModal">Log in</a></p>
        </div>
      </div>
    </div>
  </div>

<!-- REGISTRATION SUCCESS MODAL -->
<div class="modal fade" id="registrationSuccessModal" tabindex="-1" aria-labelledby="registrationSuccessModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center">
      <div class="modal-body py-5">
        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
        <h4 class="mb-2" id="registrationSuccessModalLabel">Registration Successful!</h4>
        <p class="text-muted mb-4">🎉 Your account has been created. You can now log in.</p>
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#loginModal">
          Go to Login
        </button>
      </div>
    </div>
  </div>
</div>
<!-- CART PRODUCT REMOVAL CONFIRMATION MODAL -->
 <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Remove Item</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to remove this item from your cart?
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Remove Item</button>
      </div>
    </div>
  </div>
</div>

  <!-- FOOTER -->
  <footer class="bg-dark text-white text-center py-3">
    <p class="mb-0">© 2026 Recur | Designed for Web Development</p>
  </footer>

  <!-- Bootstrap JS -->
  <script src="./node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- jQuery and jQuery Validation -->
  <script src="./node_modules/jquery/dist/jquery.min.js"></script>
  <script src="./node_modules/jquery-validation/dist/jquery.validate.min.js"></script>
  <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
  
  <!-- Custom JavaScript for modal interactions -->
  <script>

    const processingProducts = new Set();
    const cartTotalDisplay = document.getElementById('cart-total-display');
    const checkoutTotalDisplay = document.getElementById('checkout-total-display');
    const cartCountDisplay = document.getElementById('cart-count');
    const cartMessageDisplay = document.getElementById('cart-message');

    /**
     * Updates the main cart count in the header.
     * @param {number} count The new total number of items.
     */
    function updateCartCount(count) {
        if (cartCountDisplay) {
            cartCountDisplay.textContent = count;
        }
    }

    /**
     * Shows a feedback message to the user.
     * @param {string} message The message to display.
     * @param {boolean} isSuccess Whether the message is a success or error.
     */
    function showCartMessage(message, isSuccess = true) {
        cartMessageDisplay.textContent = message;
        cartMessageDisplay.classList.remove('d-none', 'alert-success', 'alert-danger');
        cartMessageDisplay.classList.add(isSuccess ? 'alert-success' : 'alert-danger');
        // Auto-hide the message after 5 seconds
        setTimeout(() => {
            cartMessageDisplay.classList.add('d-none');
        }, 5000);
    }
    
    /**
     * Recalculates the cart total based on current visible subtotals.
     */
    function recalculateCartTotal() {
        let total = 0.00;
        document.querySelectorAll('.item-subtotal-display').forEach(el => {
            // Note: We parse the text content which is formatted, so we remove commas
            total += parseFloat(el.textContent.replace(/,/g, ''));
        });
        
        const formattedTotal = total.toFixed(2);
        
        if (cartTotalDisplay) {
            cartTotalDisplay.textContent = formattedTotal;
        }
        if (checkoutTotalDisplay) {
            checkoutTotalDisplay.textContent = formattedTotal;
        }
    }

    function processCartAction(productId, action, quantity = 0, inputEl = null) {
        if (processingProducts.has(productId)) {
            showCartMessage("Please wait...", false);
            return;
        }
        
        processingProducts.add(productId);
        const $row = $(`#cart-item-${productId}`);
        const productPrice = parseFloat($row.data('price'));
        
        // --- FIX: Only disable buttons, NOT the input box ---
        // This prevents the input from flickering gray/blue while typing
        $row.find('button').prop('disabled', true);
        if (inputEl) {
             // Optional: Make it read-only briefly instead of disabled to keep the style
             $(inputEl).prop('readonly', true);
        }

        const formData = new FormData();
        formData.append('product_id', productId);
        if (action === 'update') {
            formData.append('quantity', quantity);
        }
        
        fetch(`cart_action.php?action=${action}`, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                return response.json().catch(() => {
                    return response.text().then(text => ({ success: false, message: text || 'Server error.' }));
                }).then(json => { throw new Error(json.message) });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Only show toast for "add" or significant events, 
                // typically we don't show a toast for every single +/- click to keep it clean.
                // But if you want it, keep showCartMessage.
                // showCartMessage(data.message, true); 
                
                updateCartCount(data.total_items);
                
                if (action === 'remove') {
                    $row.fadeOut(300, function() { 
                        $(this).remove(); 
                        recalculateCartTotal(); 
                        if ($('#cart-table-body').children('tr').length === 0) {
                            window.location.reload(); 
                        }
                    });
                } else if (action === 'update') {
                    const newQty = parseInt(data.new_quantity);
                    const newSubtotal = newQty * productPrice;
                    
                    if (inputEl) {
                        inputEl.value = newQty; 
                        // Remove readonly now that we are done
                        $(inputEl).prop('readonly', false);
                        // Restore focus to input if lost (helps if user is typing fast)
                        inputEl.focus(); 
                    }
                    $row.find('.item-subtotal-display').text(newSubtotal.toFixed(2));
                    recalculateCartTotal();
                    
                    // Re-enable buttons
                    $row.find('button').prop('disabled', false);
                }
                
            } else {
                showCartMessage(data.message, false);
                $row.find('button').prop('disabled', false);
                if (inputEl) $(inputEl).prop('readonly', false);
            }
        })
        .catch(error => {
            showCartMessage("Error: " + error.message, false);
            $row.find('button').prop('disabled', false);
            if (inputEl) $(inputEl).prop('readonly', false);
        })
        .finally(() => {
            processingProducts.delete(productId);
        });
    }

    /**
     * Function to call from the quantity input's onchange event.
     */
    window.updateCartItem = function(input) {
        const productId = parseInt(input.getAttribute('data-product-id'));
        let newQty = parseInt(input.value);
        const maxQty = parseInt(input.max);
        
        // Client-side validation
        if (isNaN(newQty) || newQty < 1) {
            newQty = 1;
            input.value = newQty;
        }
        if (newQty > maxQty) {
            newQty = maxQty;
            input.value = newQty;
            showCartMessage(`Quantity limited to ${maxQty} (stock available).`, false);
        }

        processCartAction(productId, 'update', newQty, input);
    }

    $(document).ready(function () {
      
      // Define a custom method to ensure a field contains only letters,
      // and optionally a single space, hyphen, or apostrophe between words.
      $.validator.addMethod("nameCharacters", function(value, element) {
          if (this.optional(element)) {
              return true;
          }
          
          // Pattern for valid characters and structure (e.g., "John Doe", "Mary-Ann O'Connell")
          const nameRegex = /^[a-zA-Z]+(?:[\s'-][a-zA-Z]+)*$/;
          
          return nameRegex.test(value);
      }, "Please enter a valid name (letters, single spaces, hyphens, and apostrophes only. Cannot start/end with a space or special character).");

      // === Password Toggle Setup ===
      function setupPasswordToggle(toggleBtnId, inputId, iconId) {
        $('#' + toggleBtnId).on('click', function() {
          var passwordInput = $('#' + inputId);
          var buttonIcon = $('#' + iconId);
    
          if (passwordInput.attr('type') === 'password') {
            // Show password
            passwordInput.attr('type', 'text');
            buttonIcon.removeClass('fa-eye').addClass('fa-eye-slash');
            passwordInput.css('background-color', '#fff3cd'); // highlight
            passwordInput.attr('title', 'Password is visible');
          } else {
            // Hide password
            passwordInput.attr('type', 'password');
            buttonIcon.removeClass('fa-eye-slash').addClass('fa-eye');
            passwordInput.css('background-color', ''); // reset
            passwordInput.attr('title', 'Password is hidden');
          }
        });
      }
      
      $(document).on('click', '.increase-qty', function() {
        const productId = $(this).data('product-id');
        const $input = $(this).siblings('.qty-input'); // Find the input box next to the button
        let currentQty = parseInt($input.val());
        const maxQty = parseInt($input.attr('max'));

        if (currentQty < maxQty) {
            const newQty = currentQty + 1;
            $input.val(newQty); // Update the visual input
            processCartAction(productId, 'update', newQty, $input[0]); // Send to server
        } else {
            showCartMessage(`Cannot add more. Only ${maxQty} in stock.`, false);
        }
    });

    $(document).on('click', '.decrease-qty', function() {
        const productId = $(this).data('product-id');
        const $input = $(this).siblings('.qty-input');
        let currentQty = parseInt($input.val());

        if (currentQty > 1) {
            const newQty = currentQty - 1;
            $input.val(newQty); // Update the visual input
            processCartAction(productId, 'update', newQty, $input[0]); // Send to server
        }
    });

    // --- FIX 2: Handle "Remove" (Trash Icon) Button ---
    // Variable to store the ID of the product we want to delete
    let productToDeleteId = null;

    // 1. When the Trash Icon is clicked -> Open Modal
    $(document).on('click', '.remove-item', function() {
        productToDeleteId = $(this).data('product-id'); // Store the ID
        
        // Show the Bootstrap modal
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        deleteModal.show();
    });

    // 2. When the "Remove Item" button INSIDE the modal is clicked -> Do the action
    $('#confirmDeleteBtn').on('click', function() {
        if (productToDeleteId) {
            // Perform the AJAX removal
            processCartAction(productToDeleteId, 'remove');
            
            // Hide the modal
            const modalEl = document.getElementById('deleteModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            modal.hide();
        }
    });
    
      // Apply to all password fields
      setupPasswordToggle('toggleLoginPassword', 'loginPassword', 'loginPasswordIcon');
      setupPasswordToggle('toggleRegisterPassword', 'registerPassword', 'registerPasswordIcon');
      setupPasswordToggle('toggleConfirmPassword', 'confirmPassword', 'confirmPasswordIcon');
      
      // === Form Validation ===
      // Define a custom method to ensure a field is not just whitespace
      $.validator.addMethod("notWhitespaces", function(value, element) {
          return this.optional(element) || /\S/.test(value);
      }, "This field cannot be empty or contain only spaces.");

      // Centralized highlight/unhighlight logic for Bootstrap styling
      const applyBootstrapInvalid = function(element, isInvalid) {
        const $element = $(element);
        const $inputGroup = $element.parent('.input-group');
        const $formCheck = $element.closest('.form-check'); // For checkboxes/radios

        // Always apply/remove is-invalid from the element itself if it's a form-control
        if ($element.hasClass('form-control')) {
            $element.toggleClass('is-invalid', isInvalid);
        }

        // Handle elements within an input-group (like password fields)
        if ($inputGroup.length) {
            // Note: For an input-group, we only add is-invalid to the input itself,
            // but the validation error must be placed after the whole group (handled by errorPlacement)
            $element.toggleClass('is-invalid', isInvalid);
        } 
        // Handle checkboxes/radios within a form-check
        else if ($formCheck.length && ($element.attr('type') === 'checkbox' || $element.attr('type') === 'radio')) {
            $element.toggleClass('is-invalid', isInvalid);
            $formCheck.find('label').toggleClass('is-invalid-label', isInvalid); // Optional: add class to label
        }
      };

      $("#loginForm").validate({
        rules: {
          email: {
            required: true, 
            email: true
          },
          password: {
            required: true,
            minlength: 6,
            notWhitespaces: true 
          }
        },
        messages: {
          email: {
            required: "Please enter your email address",
            email: "Please enter a valid email address"
          },
          password: {
            required: "Please provide your password",
            minlength: "Password must be at least 6 characters",
            notWhitespaces: "Password cannot be empty"
          }
        },
        errorElement: 'div', // Use a div for error messages
        errorClass: 'error invalid-feedback', // Bootstrap's feedback class
        highlight: function(element, errorClass, validClass) {
            applyBootstrapInvalid(element, true);
        },
        unhighlight: function(element, errorClass, validClass) {
            applyBootstrapInvalid(element, false);
        },
        errorPlacement: function(error, element) {
            if (element.parent('.input-group').length) {
              error.insertAfter(element.parent()); 
            } else {
              error.insertAfter(element);
          }
        },
        submitHandler: function(form) {
        
        const loginForm = document.getElementById('loginForm');
        const messageDisplay = document.getElementById('loginMessage');
        const formData = new FormData(loginForm);
        
        // Indicate loading state
        if (messageDisplay) {
            messageDisplay.textContent = 'Logging in...';
            messageDisplay.style.color = '#0d6efd';
        }

        // Perform AJAX Request
        fetch('login_handler.php', { 
            method: 'POST',
            body: formData
        })
        .then(response => response.text()) // Get the raw text response
        .then(data => {
            if (data.trim() === 'success') {
                if (messageDisplay) {
                    messageDisplay.style.color = 'green';
                    messageDisplay.textContent = 'Login successful! Redirecting...';
                }
                
                // Hide modal and redirect on success
                const loginModal = bootstrap.Modal.getInstance(document.getElementById("loginModal"));
                if (loginModal) loginModal.hide();
                
                setTimeout(() => {
                    window.location.href = 'bootstrap.php'; // Redirect to your homepage
                }, 500); 

            } else {
                // Display the PHP error message (e.g., "Invalid email or password.")
                if (messageDisplay) {
                    messageDisplay.style.color = 'red';
                    messageDisplay.textContent = data; 
                }
            }
        })
        .catch(error => {
            // Handle network failure
            if (messageDisplay) {
                messageDisplay.style.color = 'red';
                messageDisplay.textContent = 'Login failed: Could not connect to the server.';
            }
        });
        
        // Prevent default form submission and do not reset the form here
        return false;
        }
      });


      $("#registerForm").validate({
        rules: {
          firstName: {
            required: true, 
            notWhitespaces: true,
            nameCharacters: true
          },
          lastName: {
            required: true, 
            notWhitespaces: true,
            nameCharacters: true
          },
          email: {
            required: true, 
            email: true
          },
          homeAddress: {
            required: true, 
            notWhitespaces: true 
          },
          registerContact: {
            required: true, 
            pattern: /^\+?[0-9]+$/ 
          },
          password: {
            required: true, 
            minlength: 6,
            notWhitespaces: true 
          },
          confirmPassword: {
            required: true, 
            equalTo: "#registerPassword",
            notWhitespaces: true 
          },
          agreeTerms: {
              required: true 
          }
        },
        messages: {
          firstName: {
            required: "Please enter your first name",
            notWhitespaces: "First name cannot be empty",
            nameCharacters: "Please enter a valid first name (letters, single spaces, hyphens, or apostrophes)."
          },
          lastName: {
            required: "Please enter your last name",
            notWhitespaces: "Last name cannot be empty",
            nameCharacters: "Please enter a valid last name (letters, single spaces, hyphens, or apostrophes)."
          },
          registerEmail: {
            required: "Please enter your email address",
            email: "Please enter a valid email address"
          },
          homeAddress: {
            required: "Please provide your home address",
            notWhitespaces: "Home address cannot be empty"
          },
          registerContact: {
            required: "Please provide your contact number",
            pattern: "Only numbers and an optional '+' are allowed"
          },
          registerPassword: {
            required: "Please provide a password",
            minlength: "Password must be at least 6 characters",
            notWhitespaces: "Password cannot be empty"
          },
          confirmPassword: {
            required: "Please confirm your password",
            equalTo: "Passwords do not match",
            notWhitespaces: "Confirm password cannot be empty"
          },
          agreeTerms: {
              required: "You must agree to the terms and conditions"
          }
        },
        errorElement: 'div', // Use a div for error messages
        errorClass: 'error invalid-feedback', // Bootstrap's feedback class
        highlight: function(element, errorClass, validClass) {
            // Using the centralized function
            applyBootstrapInvalid(element, true);
        },
        unhighlight: function(element, errorClass, validClass) {
            // Using the centralized function
            applyBootstrapInvalid(element, false);
        },
        errorPlacement: function(error, element) {
            if (element.parent('.input-group').length) {
              error.insertAfter(element.parent()); 
            } else if (element.attr("name") === "agreeTerms") { 
                // Insert the error after the parent .form-check div to keep it below the checkbox and label
                error.insertAfter(element.closest('.form-check')); 
            } else {
              error.insertAfter(element);
          }
        },
        submitHandler: function(form) {
            
            const registerForm = form; // Use the form element passed by validation
            const formData = new FormData(registerForm);
            
            // 1. Perform AJAX Request to store data
            fetch('store_data.php', { 
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                
                if (data.trim() === 'success') { // Assuming store_data.php echoes 'success' on good save

                    // 2. Success: Hide registration modal
                    var registerModal = bootstrap.Modal.getInstance(document.getElementById("registerModal"));
                    registerModal.hide();

                    // 3. Show success modal after a short delay
                    const successModal = new bootstrap.Modal(document.getElementById("registrationSuccessModal"));
                    setTimeout(() => {
                      successModal.show();
                    }, 400); 

                    // 4. Cleanup
                    registerForm.reset(); 
                    $('#registerForm').find('.is-invalid').removeClass('is-invalid');
                    $('#registerForm').find('.error').remove();
                
                } else {
                    // Handle PHP/Database failure response here (e.g., email already exists)
                    alert("Registration failed! Server response: " + data);
                }
            })
            .catch(error => {
                console.error('Network Error:', error);
                alert("An error occurred during registration. Check console for details.");
            });
            
            return false;
        }
      });
      
    });
    </script>
    
</body>
</html>