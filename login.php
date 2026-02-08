<?php
require_once 'config.php';



// Generic redirect URL support
if (isset($_GET['redirect_url']) && $_GET['redirect_url']) {
    $_SESSION['pending_redirect_url'] = $_GET['redirect_url'];
}

// Store redirect parameters in session before checking login status
if (isset($_GET['redirect']) && $_GET['redirect'] == 'booking' && isset($_GET['court_id'])) {
    $_SESSION['pending_redirect'] = 'booking';
    $_SESSION['pending_court_id'] = intval($_GET['court_id']);
}

// Redirect if already logged in
if (isLoggedIn()) {
    if (isset($_SESSION['pending_redirect']) && $_SESSION['pending_redirect'] == 'booking' && isset($_SESSION['pending_court_id'])) {
        $court_id = $_SESSION['pending_court_id'];
        unset($_SESSION['pending_redirect']);
        unset($_SESSION['pending_court_id']);
        redirect("booking.php?court_id=$court_id");
    }
    redirect('index.php');
}

$error = '';
$success = '';

// Handle Login
if (isset($_POST['login'])) {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    if (!validateEmail($email)) {
        $error = 'Invalid email format';
    } else {
        $query = "SELECT * FROM users WHERE email = '$email'";
        $result = $conn->query($query);
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Check if password is hashed or plain text
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                // Check for pending redirect after successful login
                if (isset($_SESSION['pending_redirect_url']) && $_SESSION['pending_redirect_url']) {
                    $ru = $_SESSION['pending_redirect_url'];
                    unset($_SESSION['pending_redirect_url']);
                    redirect($ru);
                }

                if (isset($_SESSION['pending_redirect']) && $_SESSION['pending_redirect'] == 'booking' && isset($_SESSION['pending_court_id'])) {
                    $court_id = $_SESSION['pending_court_id'];
                    unset($_SESSION['pending_redirect']);
                    unset($_SESSION['pending_court_id']);
                    redirect("booking.php?court_id=$court_id");
                } elseif ($user['role'] == 'admin') {
                    redirect('admin_dashboard.php');
                } else {
                    redirect('index.php');
                }
            } else {
                $error = 'Invalid password';
            }
        } else {
            $error = 'Email not found';
        }
    }
}

// Handle Signup
if (isset($_POST['signup'])) {
    $full_name = sanitizeInput($_POST['full_name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!validateEmail($email)) {
        $error = 'Invalid email format';
    } elseif (!validatePhone($phone)) {
        $error = 'Invalid phone number';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $check_query = "SELECT * FROM users WHERE email = '$email'";
        $check_result = $conn->query($check_query);
        
        if ($check_result->num_rows > 0) {
            $error = 'Email already registered';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_query = "INSERT INTO users (full_name, email, phone, password) 
                           VALUES ('$full_name', '$email', '$phone', '$hashed_password')";
            
            if ($conn->query($insert_query)) {
                // Auto-login after successful signup
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user'; // Default role
                
                // Check for pending redirect after successful signup
                if (isset($_SESSION['pending_redirect_url']) && $_SESSION['pending_redirect_url']) {
                    $ru = $_SESSION['pending_redirect_url'];
                    unset($_SESSION['pending_redirect_url']);
                    redirect($ru);
                }

                if (isset($_SESSION['pending_redirect']) && $_SESSION['pending_redirect'] == 'booking' && isset($_SESSION['pending_court_id'])) {
                    $court_id = $_SESSION['pending_court_id'];
                    unset($_SESSION['pending_redirect']);
                    unset($_SESSION['pending_court_id']);
                    redirect("booking.php?court_id=$court_id");
                } else {
                    redirect('index.php');
                }
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Sign Up - Futsal Booking</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .navbar {
            background-color: #2c3e50;
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .navbar .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
        }

        .auth-container {
            min-height: calc(100vh - 80px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .auth-box {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }

        .redirect-info {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 15px 20px;
            text-align: center;
            font-weight: 500;
        }

        .auth-tabs {
            display: flex;
            background-color: #f8f9fa;
        }

        .tab-btn {
            flex: 1;
            padding: 18px;
            background-color: transparent;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            color: #666;
            transition: all 0.3s;
        }

        .tab-btn.active {
            background-color: white;
            color: #3498db;
            border-bottom: 3px solid #3498db;
        }

        .auth-form {
            display: none;
            padding: 40px 35px;
        }

        .auth-form.active {
            display: block;
        }

        .auth-form h2 {
            margin-bottom: 30px;
            color: #2c3e50;
            font-size: 1.8rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
            font-size: 0.95rem;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .alert {
            padding: 14px 18px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }

        .alert-error {
            background-color: #fee;
            color: #c33;
            border-left: 4px solid #e74c3c;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #27ae60;
        }

        @media (max-width: 768px) {
            .auth-box {
                margin: 20px;
            }
            
            .auth-form {
                padding: 30px 25px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">Futsal Booking</a>
            <div class="nav-links">
                <a href="index.php">Back to Home</a>
            </div>
        </div>
    </nav>

    <div class="auth-container">
        <div class="auth-box">
            <?php if (isset($_SESSION['pending_redirect']) && $_SESSION['pending_redirect'] == 'booking'): ?>
                <div class="redirect-info">
                     Please login or sign up to book this court
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="padding: 20px;">
                    <div class="alert alert-error"><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="padding: 20px;">
                    <div class="alert alert-success"><?php echo $success; ?></div>
                </div>
            <?php endif; ?>

            <div class="auth-tabs">
                <button class="tab-btn active" onclick="showTab('login')">Login</button>
                <button class="tab-btn" onclick="showTab('signup')">Sign Up</button>
            </div>

            <!-- Login Form -->
            <div id="login-form" class="auth-form active">
                <h2>Welcome Back</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" name="login" class="btn-submit">Login</button>
                </form>
            </div>

            <!-- Signup Form -->
            <div id="signup-form" class="auth-form">
                <h2>Create Account</h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" placeholder="Enter your full name" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="Enter your email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" placeholder="9841234567" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Minimum 6 characters" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Re-enter password" required minlength="6">
                    </div>
                    <button type="submit" name="signup" class="btn-submit">Sign Up</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            const loginForm = document.getElementById('login-form');
            const signupForm = document.getElementById('signup-form');
            const tabButtons = document.querySelectorAll('.tab-btn');

            if (tabName === 'login') {
                loginForm.classList.add('active');
                signupForm.classList.remove('active');
                tabButtons[0].classList.add('active');
                tabButtons[1].classList.remove('active');
            } else {
                signupForm.classList.add('active');
                loginForm.classList.remove('active');
                tabButtons[1].classList.add('active');
                tabButtons[0].classList.remove('active');
            }
        }
    </script>
</body>
</html>