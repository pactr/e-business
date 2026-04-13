<?php
session_start();

$host = "localhost";
$username = "root";
$password = "";
$database = "emarket";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    http_response_code(500);
    echo 'error';
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if ($usernameInput === '' || $passwordInput === '') {
        echo 'error';
        exit();
    }

    $safeInput = $conn->real_escape_string($usernameInput);
    $sql = "SELECT * FROM users WHERE email = '$safeInput' OR phone = '$safeInput' OR CONCAT(first_name, ' ', last_name) = '$safeInput' LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($passwordInput, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];

            $isAdmin = 0;
            if (isset($user['is_admin']) && $user['is_admin'] == 1) {
                $isAdmin = 1;
            } elseif (strtolower($user['email']) === 'admin@emarket.com') {
                $isAdmin = 1;
            }

            if ($isAdmin) {
                $_SESSION['is_admin'] = 1;
                echo 'success-admin';
            } else {
                $_SESSION['is_admin'] = 0;
                echo 'success-user';
            }
            $conn->close();
            exit();
        }
    }

    $conn->close();
    echo 'error';
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Market</title>
    <link rel="stylesheet" href="file.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        .auth-container {
            max-width: 420px;
            margin: 50px auto;
            padding: 30px;
            background: #eef5ff;
            border-radius: 12px;
            box-shadow: 0 18px 45px rgba(15, 64, 135, 0.08);
        }
        .auth-container h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #0d4eb8;
        }
        .form-group {
            margin-bottom: 15px;
            position: relative;
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #1d386f;
        }
        .form-group input {
            width: 100%;
            padding: 12px 40px 12px 12px;
            border: 1px solid #cddbf0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s, box-shadow 0.3s;
            background: #ffffff;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3b73ff;
            box-shadow: 0 0 10px rgba(59, 115, 255, 0.18);
        }
        .input-icon {
            position: absolute;
            right: 12px;
            top: 38px;
            color: #5f7cb5;
            cursor: pointer;
        }
        .auth-btn {
            width: 100%;
            padding: 12px;
            background: #1e6fff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .auth-btn:hover {
            background: #154eb9;
        }
        .auth-btn:disabled {
            background: #98b3e6;
            cursor: not-allowed;
        }
        .message {
            text-align: center;
            margin-bottom: 10px;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
        }
        .success {
            background: #e7f0ff;
            color: #0f4a9c;
            border: 1px solid #b9d2ff;
        }
        .error {
            background: #fff0f2;
            color: #9b1e38;
            border: 1px solid #f5c2cc;
        }
        .switch-auth {
            text-align: center;
            margin-top: 18px;
        }
        .switch-auth a {
            color: #1e6fff;
            text-decoration: none;
        }
        .switch-auth a:hover {
            text-decoration: underline;
        }
        .security-features {
            margin-top: 15px;
            padding: 14px;
            background: #eef5ff;
            border-radius: 8px;
            font-size: 13px;
            color: #4e628d;
        }
        .security-features i {
            color: #1e6fff;
            margin-right: 6px;
        }
        .attempts-warning {
            color: #a61e38;
            font-size: 12px;
            text-align: center;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <section id="header">
        <a href="index.php"><img src="icons/234183792-removebg-preview.png" class="logo" alt="" style="width: 90px; height: auto;"></a>
        <div>
            <ul id="navbar">
                <li><a href="index.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li id="ig-bag"><a href="cart.php"><i class="fa-solid fa-cart-shopping"></i></a></li>
            </ul>
        </div>
    </section>

    <div class="auth-container">
        <h2><i class="fas fa-lock"></i> Secure Login</h2>
        <div id="message"></div>
        
        <form id="loginForm">
            <div class="form-group">
                <label for="username">Username or Email:</label>
                <input type="text" id="username" name="username" required 
                       placeholder="Enter your username or email"
                       autocomplete="username">
                <i class="fas fa-user input-icon"></i>
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Enter your password"
                       autocomplete="current-password">
                <i class="fas fa-eye input-icon" id="togglePassword"></i>
            </div>
            
            <button type="submit" class="auth-btn" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>
        
        <div class="security-features">
            <div><i class="fas fa-shield-alt"></i> Encrypted connection</div>
            <div><i class="fas fa-user-shield"></i> Secure authentication</div>
            <div><i class="fas fa-lock"></i> Password protection</div>
        </div>
        
        <div class="switch-auth">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
            <p><a href="index.php">Back to Home</a></p>
        </div>
        
        <div id="attemptsWarning" class="attempts-warning" style="display: none;">
            Too many failed attempts. Please try again later.
        </div>
    </div>

    <script>
        let loginAttempts = 0;
        const maxAttempts = 3;
        let isLocked = false;
        
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this;
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (isLocked) {
                document.getElementById('attemptsWarning').style.display = 'block';
                return;
            }
            
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            const messageDiv = document.getElementById('message');
            const loginBtn = document.getElementById('loginBtn');
            
            if (username.length < 3) {
                messageDiv.innerHTML = '<div class="message error">Username must be at least 3 characters</div>';
                return;
            }
            
            if (password.length < 6) {
                messageDiv.innerHTML = '<div class="message error">Password must be at least 6 characters</div>';
                return;
            }
            
            loginBtn.disabled = true;
            loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
            
            const formData = new FormData();
            formData.append('username', username);
            formData.append('password', password);
            
            fetch('login.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.text())
            .then(data => {
                if (data.includes('success-admin')) {
                    messageDiv.innerHTML = '<div class="message success"><i class="fas fa-check-circle"></i> Admin login successful! Redirecting...</div>';
                    loginAttempts = 0;
                    setTimeout(() => {
                        window.location.href = 'admin.php';
                    }, 1500);
                } else if (data.includes('success-user')) {
                    messageDiv.innerHTML = '<div class="message success"><i class="fas fa-check-circle"></i> Login successful! Redirecting...</div>';
                    loginAttempts = 0;
                    setTimeout(() => {
                        window.location.href = 'shop.php';
                    }, 1500);
                } else {
                    loginAttempts++;
                    messageDiv.innerHTML = '<div class="message error"><i class="fas fa-exclamation-circle"></i> Invalid credentials</div>';
                    if (loginAttempts >= maxAttempts) {
                        isLocked = true;
                        document.getElementById('attemptsWarning').style.display = 'block';
                        messageDiv.innerHTML = '<div class="message error"><i class="fas fa-lock"></i> Account temporarily locked</div>';
                        setTimeout(() => {
                            isLocked = false;
                            loginAttempts = 0;
                            document.getElementById('attemptsWarning').style.display = 'none';
                        }, 300000);
                    }
                }
            })
            .catch(() => {
                messageDiv.innerHTML = '<div class="message error"><i class="fas fa-exclamation-triangle"></i> Network error. Please try again.</div>';
            })
            .finally(() => {
                loginBtn.disabled = false;
                loginBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Login';
            });
        });
        
        window.addEventListener('load', function() {
            document.getElementById('loginForm').reset();
        });
    </script>
</body>
</html>
