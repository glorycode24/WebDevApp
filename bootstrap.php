<?php

include_once 'includes/utils.php';

// --- CRITICAL: Start the session at the very beginning ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_user_name = $_SESSION['user_name'] ?? 'Guest';
$cart_item_count = get_cart_item_count(); // Calculate the count for display

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shine - Bootstrap</title>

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
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
      <a class="navbar-brand" href="bootstrap.php">Shine</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="bootstrap.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="Products.php">Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="About.php">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="Contact.php">Contact</a></li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <!-- CART LINK WITH DYNAMIC COUNT -->
                    <li class="nav-item">
  <a class="nav-link position-relative" href="Cart.php">
    <i class="fas fa-shopping-cart"></i> Cart
    <!-- Dynamic Cart Count Badge -->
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
                Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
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

  <!-- HERO -->
  <header class="py-0" style="background-color: var(--shine-bg); overflow: hidden;">
    <div class="container-fluid g-0">
        <div class="row g-0 align-items-center flex-lg-row-reverse">
            
            <div class="col-lg-6">
                <img src="https://images.unsplash.com/photo-1556905055-8f358a7a47b2?q=80&w=2070&auto=format&fit=crop" 
                     class="d-block w-100 shadow-sm" 
                     alt="Thrift Store Rack" 
                     style="height: 600px; object-fit: cover; border-bottom-left-radius: 50px;">
            </div>

            <div class="col-lg-6 py-5">
                <div class="px-5 text-start">
                    <span class="badge rounded-pill bg-secondary mb-3 px-3 py-2" style="font-weight: 500; letter-spacing: 1px;">EST. 2025</span>
                    
                    <h1 class="display-3 fw-bold mb-4" style="color: var(--shine-text); line-height: 1.1;">
                        Timeless Style, <br>
                        <span style="color: var(--shine-primary);">Sustainable Choice.</span>
                    </h1>
                    
                    <p class="lead mb-4" style="color: #666; max-width: 500px;">
                        Give pre-loved fashion a second life. Discover unique vintage pieces that tell a story, curated just for you.
                    </p>
                    
                    <div class="d-grid gap-3 d-sm-flex justify-content-sm-start">
                        <a href="Products.php" class="btn btn-primary btn-lg px-5 py-3 shadow-sm me-sm-3">
                            Shop Collection
                        </a>
                        <a href="About.php" class="btn btn-outline-primary btn-lg px-5 py-3">
                            Our Story
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</header>

  <!-- PRODUCTS -->
  <main class="container my-5">
    <h2 class="text-center mb-4">Featured Products</h2>
    <p class="text-center lead">Our selection of popular and newly added items.</p>

    <div id="featured-product-list" class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <div id="loading-indicator-home" class="col-12 text-center py-5">
            <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading featured products...</span>
            </div>
            <p class="mt-2">Loading featured products...</p>
        </div>
    </div>

    <div class="text-center mt-5">
        <a href="Products.php" class="btn btn-outline-primary btn-lg">View All Products</a>
    </div>
  </main>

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

  <!-- PRODUCT DETAILS MODAL -->
  <div class="modal fade" id="productDetailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content border-0 shadow">
      <div class="modal-header border-0">
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body pb-5">
        <div class="row g-4">
            <div class="col-md-6 text-center">
                <img id="modalProductImage" src="" alt="Product" class="img-fluid rounded shadow-sm" style="max-height: 400px; object-fit: cover;">
            </div>
            <div class="col-md-6">
                <h2 id="modalProductName" class="fw-bold mb-2"></h2>
                <h3 class="text-primary fw-bold mb-3">₱<span id="modalProductPrice"></span></h3>
                
                <p id="modalProductDescription" class="text-muted mb-4" style="line-height: 1.8;"></p>
                
                <div class="mb-3">
                    <span class="badge bg-success" id="modalStockBadge">In Stock</span>
                    <span class="text-muted ms-2 small">Stock: <span id="modalStockCount"></span></span>
                </div>

                <div class="d-flex align-items-center mb-4">
                    <label for="modalQuantity" class="me-3 fw-bold">Quantity:</label>
                    <input type="number" id="modalQuantity" class="form-control text-center" value="1" min="1" style="width: 80px;">
                </div>

                <div class="d-grid gap-2">
                    <button class="btn btn-primary btn-lg buy-now-btn" id="modalBuyNowBtn">
                        <i class="fas fa-bolt me-2"></i> Buy Now
                    </button>
                    <button class="btn btn-outline-secondary btn-lg add-to-cart-btn" id="modalAddToCartBtn">
                        <i class="fas fa-shopping-cart me-2"></i> Add to Cart
                    </button>
                </div>
            </div>
        </div>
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

  <!-- FOOTER -->
  <footer class="bg-dark text-white text-center py-3">
    <p class="mb-0">© 2026 Shine | Designed for Web Development</p>
  </footer>

  <!-- Bootstrap JS -->
  <script src="./node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- jQuery and jQuery Validation -->
  <script src="./node_modules/jquery/dist/jquery.min.js"></script>
  <script src="./node_modules/jquery-validation/dist/jquery.validate.min.js"></script>
  <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
  
  <!-- Custom JavaScript for modal interactions -->
  <script>

    // 1. REUSABLE TOAST FUNCTION
    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toastContainer');
        
        // Create the toast element
        const toastEl = document.createElement('div');
        const bgClass = type === 'success' ? 'bg-success' : 'bg-danger';
        
        toastEl.className = `toast align-items-center text-white ${bgClass} border-0`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        
        toastEl.innerHTML = `
          <div class="d-flex">
            <div class="toast-body fs-6">
              ${type === 'success' ? '<i class="fas fa-check-circle me-2"></i>' : '<i class="fas fa-exclamation-circle me-2"></i>'}
              ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
          </div>
        `;
        
        toastContainer.appendChild(toastEl);
        
        // Initialize Bootstrap Toast
        const toast = new bootstrap.Toast(toastEl, { delay: 2000 }); // 2000ms = 2 seconds
        toast.show();
        
        // Remove from DOM after it hides
        toastEl.addEventListener('hidden.bs.toast', () => {
            toastEl.remove();
        });
    }

    // 2. Cart Count Helper
    function updateCartCount(newCount) {
        const cartBadge = document.querySelector('.navbar .fa-shopping-cart').nextElementSibling;
        if (cartBadge) {
            cartBadge.textContent = newCount;
        }
    }

    $(document).ready(function () {
      
      function updateCartCount(newCount) {
        // Find the badge based on the cart icon's sibling and update its text
        const cartBadge = document.querySelector('.navbar .fa-shopping-cart').nextElementSibling;
        if (cartBadge) {
            cartBadge.textContent = newCount;
        }
    }
      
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

        // --- PRODUCT RENDERING ---
        const productListContainer = $('#product-list, #featured-product-list'); 

        function fetchAndRenderProducts() {
            // Determine URL based on page (bootstrap.php uses limit=4, Products.php uses all)
            // Simple check: if #featured-product-list exists, we are on homepage
            const isHome = $('#featured-product-list').length > 0;
            const url = isHome ? 'product_store_api.php?limit=4' : 'product_store_api.php';

            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    productListContainer.empty(); 

                    if (response.products && response.products.length > 0) {
                        response.products.forEach(product => {
                            const price = parseFloat(product.price) || 0.00;
                            // Escape quotes for the JSON string to prevent JS errors
                            const productData = JSON.stringify(product).replace(/"/g, '&quot;');
                            
                            const productCard = `
                                <div class="col">
                                    <div class="card h-100 shadow-sm border-0 product-card-hover">
                                        <a href="#" class="text-decoration-none text-dark view-product-details" data-product='${productData}'>
                                            <img src="${product.product_image || 'https://placehold.co/400x200?text=Product+Image'}" 
                                                 class="card-img-top product-card-img" 
                                                 alt="${product.name}" 
                                                 style="height: 200px; object-fit: cover; cursor: pointer;"
                                                 onerror="this.onerror=null;this.src='https://placehold.co/400x200?text=Image+Missing';">
                                        </a>
                                        
                                        <div class="card-body d-flex flex-column">
                                            <a href="#" class="text-decoration-none text-dark view-product-details" data-product='${productData}'>
                                                <h5 class="card-title fw-bold">${product.name}</h5>
                                            </a>
                                            <p class="card-text text-muted flex-grow-1 small">
                                                ${product.description ? product.description.substring(0, 60) + '...' : ''}
                                            </p>
                                            <p class="card-text fs-5 fw-bold text-primary mb-3">₱${price.toFixed(2)}</p>
                                            
                                            <div class="mt-auto d-flex gap-2">
                                                <button 
                                                    class="btn btn-outline-primary flex-grow-1 add-to-cart-btn" 
                                                    data-product-id="${product.product_id}"
                                                >
                                                    <i class="fas fa-cart-plus"></i> Add
                                                </button>
                                                <button 
                                                    class="btn btn-success flex-grow-1 buy-now-btn" 
                                                    data-product-id="${product.product_id}"
                                                >
                                                    Buy Now
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                            productListContainer.append(productCard);
                        });
                    } else {
                        productListContainer.append('<div class="col-12 text-center py-5">No products found.</div>');
                    }
                },
                error: function() {
                    productListContainer.html('<div class="col-12 text-center text-danger">Failed to load products.</div>');
                }
            });
        }
        
        fetchAndRenderProducts();


        // --- OPEN PRODUCT DETAILS MODAL ---
        $(document).on('click', '.view-product-details', function(e) {
            e.preventDefault();
            // Retrieve data from the clicked element
            const product = $(this).data('product');
            
            // Populate Modal
            // Reset quantity to 1 every time modal opens
            $('#modalQuantity').val(1);
// Set the max attribute to match stock (prevents ordering more than available)
            $('#modalQuantity').attr('max', product.stock_quantity);
            $('#modalProductImage').attr('src', product.product_image);
            $('#modalProductName').text(product.name);
            $('#modalProductPrice').text(parseFloat(product.price).toFixed(2));
            $('#modalProductDescription').text(product.description);
            $('#modalStockCount').text(product.stock_quantity);
            
            // Attach IDs to the buttons inside the modal so they work too!
            $('#modalAddToCartBtn').data('product-id', product.product_id);
            $('#modalBuyNowBtn').data('product-id', product.product_id);

            // Show Badge Logic
            if(product.stock_quantity > 0) {
                $('#modalStockBadge').removeClass('bg-danger').addClass('bg-success').text('In Stock');
                $('#modalBuyNowBtn, #modalAddToCartBtn').prop('disabled', false);
            } else {
                $('#modalStockBadge').removeClass('bg-success').addClass('bg-danger').text('Out of Stock');
                $('#modalBuyNowBtn, #modalAddToCartBtn').prop('disabled', true);
            }

            // Open Modal
            const modal = new bootstrap.Modal(document.getElementById('productDetailsModal'));
            modal.show();
        });


        // --- HANDLER: ADD TO CART (Standard) ---
        $(document).on('click', '.add-to-cart-btn', function() {
            handleCartAction($(this), 'add');
        });

        // --- HANDLER: BUY NOW (Add + Redirect) ---
        $(document).on('click', '.buy-now-btn', function() {
            handleCartAction($(this), 'buy_now');
        });

        // Combined Function for Cart Actions
        function handleCartAction($btn, type) {
            var productId = $btn.data('product-id');
            var originalText = $btn.html();
            
            // Default quantity is 1 (for grid buttons)
            var quantity = 1;

            // NEW: If this button is inside the modal, grab the input value
            if ($btn.closest('#productDetailsModal').length > 0) {
                quantity = $('#modalQuantity').val();
                
                // Basic validation
                if(quantity < 1) quantity = 1;
            }
            
            // Loading State
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

            $.ajax({
                url: 'cart_action.php?action=add',
                type: 'POST',
                dataType: 'json',
                data: { product_id: productId, quantity: quantity }, // Send the dynamic quantity
                success: function(response) {
                    if (response.success) {
                        updateCartCount(response.total_items);
                        
                        if (type === 'buy_now') {
                            // REDIRECT IMMEDIATELY TO CHECKOUT
                            window.location.href = 'checkout.php';
                        } else {
                            // Stay on page and show toast
                            showToast(response.message, 'success');
                            // If action came from modal, close it
                            var modalEl = document.getElementById('productDetailsModal');
                            var modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }
                    } else {
                        showToast(response.message, 'error');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 401) {
                        var prodModal = bootstrap.Modal.getInstance(document.getElementById('productDetailsModal'));
                        if (prodModal) prodModal.hide();

                        const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                        loginModal.show();
                        $('#loginMessage').text("Please log in to purchase.").css('color', 'red');
                    } else {
                        showToast("An error occurred.", 'error');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        }
    });
    </script>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1100;"></div>
</body>
</html>