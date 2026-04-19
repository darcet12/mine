<?php
// Start session for login functionality
session_start();

// Database configuration
$host = 'localhost';
$dbname = 'peacepro_db';
$username = 'root';
$password = '';

// Create connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create users table if it doesn't exist
    $sql = "
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        user_type ENUM('admin', 'customer') DEFAULT 'customer',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql);
    
    // Insert default admin user if not exists (password: admin123)
    $check_admin = $pdo->query("SELECT id FROM users WHERE email = 'admin@peaceproduction.com'");
    if ($check_admin->rowCount() == 0) {
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, user_type) VALUES (?, ?, ?, 'admin')");
        $stmt->execute(['Administrator', 'admin@peaceproduction.com', $admin_password]);
    }
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Initialize variables
$login_error = '';
$register_error = '';
$register_success = '';
$active_form = 'login'; // Default to login form

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $login_error = "⚠️ Please fill in all fields";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['user_email'] = $user['email'];
                
                // Redirect based on user type
                if ($user['user_type'] === 'admin') {
                    header("Location: admindashboard.php");
                } else {
                    header("Location: peace.php");
                }
                exit();
            } else {
                $login_error = "❌ Invalid email or password";
            }
        } catch(PDOException $e) {
            $login_error = "❌ Database error: " . $e->getMessage();
        }
    }
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($full_name) || empty($email) || empty($password)) {
        $register_error = "⚠️ Please fill in all fields";
    } elseif ($password !== $confirm_password) {
        $register_error = "⚠️ Passwords do not match";
    } elseif (strlen($password) < 6) {
        $register_error = "⚠️ Password must be at least 6 characters";
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $register_error = "❌ Email already registered";
            } else {
                // Hash password and insert user (default to customer)
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, user_type) VALUES (?, ?, ?, 'customer')");
                $stmt->execute([$full_name, $email, $hashed_password]);
                
                $register_success = "✅ Registration successful! Please login.";
                $active_form = 'login'; // Switch to login form
            }
        } catch(PDOException $e) {
            $register_error = "❌ Database error: " . $e->getMessage();
        }
    }
}

// Check if switching forms
if (isset($_GET['form'])) {
    $active_form = $_GET['form'] == 'register' ? 'register' : 'login';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Peace Production Company LTD</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #faf9f6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding: 1rem;
        }

        /* Background pattern matching the hero section */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(rgba(10, 40, 45, 0.92), rgba(10, 40, 45, 0.95)),
                        url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJhIiB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGFZSgzMCkiPjxwYXRoIGQ9Ik0wIDBMNjAgNjBNNjAgMEwwIDYwIiBzdHJva2U9IiMyZTU0NWIiIHN0cm9rZS13aWR0aD0iMS41Ii8+PC9wYXR0ZXJuPjwvZGVmcz48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMTYzYzQ0Ii8+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNhKSIgb3BhY2l0eT0iMC4yIi8+PC9zdmc+');
            background-size: cover;
            z-index: -1;
        }

        .login-container {
            width: 100%;
            max-width: 480px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 40px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            border: 2px solid #deb887;
        }

        .header {
            background: #0b2d35;
            padding: 2.5rem 2rem;
            text-align: center;
            border-bottom: 4px solid #deb887;
        }

        .header h1 {
            color: white;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            letter-spacing: 0.5px;
        }

        .header p {
            color: #deb887;
            font-size: 1rem;
            font-weight: 300;
        }

        .demo-credentials {
            margin-top: 1rem;
            padding: 0.8rem;
            background: rgba(222, 184, 135, 0.2);
            border-radius: 30px;
            font-size: 0.9rem;
        }

        .demo-credentials p {
            color: #deb887;
            margin-bottom: 0.3rem;
            font-weight: 500;
        }

        .demo-credentials span {
            display: inline-block;
            background: #0b2d35;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            color: white;
            margin: 0.2rem;
            font-size: 0.8rem;
        }

        .form-container {
            padding: 2.5rem 2rem;
        }

        .tab-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            background: #f0ebe3;
            padding: 0.5rem;
            border-radius: 60px;
        }

        .tab-btn {
            flex: 1;
            padding: 0.8rem;
            border: none;
            background: transparent;
            font-size: 1.1rem;
            font-weight: 600;
            color: #0b2d35;
            cursor: pointer;
            border-radius: 40px;
            transition: all 0.3s;
        }

        .tab-btn.active {
            background: #0b2d35;
            color: white;
            box-shadow: 0 4px 10px rgba(11, 45, 53, 0.2);
        }

        .tab-btn:hover:not(.active) {
            background: #e0d9cc;
        }

        .form {
            display: none;
        }

        .form.active {
            display: block;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #0b2d35;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1.2rem;
            color: #0b2d35;
            font-size: 1.1rem;
            opacity: 0.7;
        }

        .form-control {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e0dcd3;
            border-radius: 60px;
            font-size: 1rem;
            outline: none;
            transition: all 0.3s;
            background: white;
        }

        .form-control:focus {
            border-color: #deb887;
            box-shadow: 0 0 0 3px rgba(222, 184, 135, 0.2);
        }

        .form-control::placeholder {
            color: #a09b92;
            font-weight: 300;
        }

        .password-toggle {
            position: absolute;
            right: 1.2rem;
            color: #0b2d35;
            cursor: pointer;
            font-size: 1.1rem;
            opacity: 0.7;
            transition: 0.2s;
        }

        .password-toggle:hover {
            opacity: 1;
            color: #deb887;
        }

        .btn-login {
            width: 100%;
            padding: 1rem;
            background: #0b2d35;
            color: white;
            border: none;
            border-radius: 60px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
            letter-spacing: 0.5px;
            border: 2px solid transparent;
        }

        .btn-login:hover {
            background: #154c57;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(11, 45, 53, 0.3);
            border-color: #deb887;
        }

        .message {
            padding: 1rem;
            border-radius: 60px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            text-align: center;
            font-size: 0.95rem;
        }

        .message.error {
            background: #fee9e7;
            color: #d44b4b;
            border: 2px solid #d44b4b;
        }

        .message.success {
            background: #e2f3e6;
            color: #2e7d5e;
            border: 2px solid #2e7d5e;
        }

        .message.warning {
            background: #fff3d9;
            color: #ffa500;
            border: 2px solid #ffa500;
        }

        .forgot-password {
            text-align: right;
            margin-top: 0.8rem;
        }

        .forgot-password a {
            color: #0b2d35;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: 0.2s;
        }

        .forgot-password a:hover {
            color: #deb887;
            text-decoration: underline;
        }

        .terms {
            text-align: center;
            margin-top: 2rem;
            color: #5e6a6f;
            font-size: 0.9rem;
        }

        .terms a {
            color: #0b2d35;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
        }

        .terms a:hover {
            color: #deb887;
        }

        .back-home {
            text-align: center;
            margin-top: 1.5rem;
        }

        .back-home a {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #0b2d35;
            text-decoration: none;
            font-weight: 500;
            transition: 0.2s;
            padding: 0.5rem 1.5rem;
            border-radius: 40px;
            background: #f0ebe3;
        }

        .back-home a:hover {
            background: #deb887;
            color: #0b2d35;
            transform: translateX(-5px);
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-container {
                border-radius: 30px;
            }
            
            .header {
                padding: 2rem 1.5rem;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
            
            .form-container {
                padding: 2rem 1.5rem;
            }
            
            .tab-btn {
                font-size: 1rem;
                padding: 0.6rem;
            }
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="header">
        <h1>Peace Production Company LTD</h1>
        <p>Capturing Moments. Creating Memories.</p>
        <div class="demo-credentials">
            <p><i class="fas fa-info-circle"></i> Demo Credentials:</p>
            <span>Admin: admin@peaceproduction.com / admin123</span>
            <span>Customer: register new account</span>
        </div>
    </div>

    <div class="form-container">
        <!-- Tab Buttons -->
        <div class="tab-buttons">
            <button class="tab-btn <?php echo $active_form == 'login' ? 'active' : ''; ?>" 
                    onclick="switchForm('login')">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>Login
            </button>
            <button class="tab-btn <?php echo $active_form == 'register' ? 'active' : ''; ?>" 
                    onclick="switchForm('register')">
                <i class="fas fa-user-plus" style="margin-right: 8px;"></i>Register
            </button>
        </div>

        <!-- Login Form -->
        <div id="loginForm" class="form <?php echo $active_form == 'login' ? 'active' : ''; ?>">
            <?php if ($login_error): ?>
                <div class="message error">
                    <?php echo $login_error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Enter your email" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="loginPassword" class="form-control" 
                               placeholder="Enter your password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('loginPassword')"></i>
                    </div>
                </div>

                <div class="forgot-password">
                    <a href="#">Forgot Password?</a>
                </div>

                <button type="submit" name="login" class="btn-login">
                    <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>Login to Account
                </button>
            </form>
        </div>

        <!-- Register Form -->
        <div id="registerForm" class="form <?php echo $active_form == 'register' ? 'active' : ''; ?>">
            <?php if ($register_error): ?>
                <div class="message error">
                    <?php echo $register_error; ?>
                </div>
            <?php endif; ?>

            <?php if ($register_success): ?>
                <div class="message success">
                    <?php echo $register_success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name</label>
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="full_name" class="form-control" 
                               placeholder="Enter your full name" required
                               value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control" 
                               placeholder="Enter your email" required
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="registerPassword" class="form-control" 
                               placeholder="Min. 6 characters" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('registerPassword')"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="confirm_password" id="confirmPassword" class="form-control" 
                               placeholder="Re-enter password" required>
                        <i class="fas fa-eye password-toggle" onclick="togglePassword('confirmPassword')"></i>
                    </div>
                </div>

                <button type="submit" name="register" class="btn-login">
                    <i class="fas fa-user-plus" style="margin-right: 8px;"></i>Create Account
                </button>
            </form>

            <div class="terms">
                By registering, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
            </div>
        </div>

        <div class="back-home">
            <a href="peace.php"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </div>
    </div>
</div>

<script>
// Switch between login and register forms
function switchForm(formType) {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const loginTab = document.querySelector('.tab-btn:first-child');
    const registerTab = document.querySelector('.tab-btn:last-child');
    
    if (formType === 'login') {
        loginForm.classList.add('active');
        registerForm.classList.remove('active');
        loginTab.classList.add('active');
        registerTab.classList.remove('active');
        // Update URL without page reload
        history.pushState({}, '', '?form=login');
    } else {
        registerForm.classList.add('active');
        loginForm.classList.remove('active');
        registerTab.classList.add('active');
        loginTab.classList.remove('active');
        history.pushState({}, '', '?form=register');
    }
}

// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.nextElementSibling;
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Auto-fill demo credentials (optional)
function fillDemoCredentials(type) {
    if (type === 'admin') {
        document.querySelector('input[name="email"]').value = 'admin@peaceproduction.com';
        document.querySelector('input[name="password"]').value = 'admin123';
    }
}

// Password strength indicator
document.addEventListener('DOMContentLoaded', function() {
    const passwordInput = document.getElementById('registerPassword');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            
            // You can add visual feedback here if needed
        });
    }
});

function checkPasswordStrength(password) {
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]+/)) strength++;
    if (password.match(/[A-Z]+/)) strength++;
    if (password.match(/[0-9]+/)) strength++;
    if (password.match(/[$@#&!]+/)) strength++;
    return strength;
}
</script>

</body>
</html>