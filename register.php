<?php
// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "emarket";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstName = $conn->real_escape_string($_POST['firstName'] ?? '');
    $lastName = $conn->real_escape_string($_POST['lastName'] ?? '');
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $phone = $conn->real_escape_string($_POST['phone'] ?? '');
    $passwordRaw = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    if ($firstName === '' || $lastName === '' || $email === '' || $passwordRaw === '') {
        echo '<div class="message error">Please fill in all required fields.</div>';
        $conn->close();
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo '<div class="message error">Please enter a valid email address.</div>';
        $conn->close();
        exit();
    }

    if ($passwordRaw !== $confirmPassword) {
        echo '<div class="message error">Passwords do not match.</div>';
        $conn->close();
        exit();
    }

    $password = password_hash($passwordRaw, PASSWORD_DEFAULT);
    $check_sql = "SELECT id FROM users WHERE email = '$email'";
    $result = $conn->query($check_sql);
    
    if ($result && $result->num_rows > 0) {
        echo '<div class="message error">Email already exists!</div>';
    } else {
        $sql = "INSERT INTO users (first_name, last_name, email, phone, password) 
                VALUES ('$firstName', '$lastName', '$email', '$phone', '$password')";
        
        if ($conn->query($sql) === TRUE) {
            echo '<div class="message success">Registration successful! Redirecting to login...</div>';
        } else {
            echo '<div class="message error">Registration failed. Please try again.</div>';
        }
    }

    $conn->close();
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - E-Market</title>
    <link rel="stylesheet" href="file.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            max-width: 420px;
            margin: 50px auto;
            padding: 24px;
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
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #1d386f;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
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
        p {
            color: #2e4178;
        }
        a {
            color: #1e6fff;
        }
        a:hover {
            color: #154eb9;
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
        <h2>Create Account</h2>
        <div id="message"></div>
        
        <form id="registerForm">
            <div class="form-group">
                <label for="firstName">First Name:</label>
                <input type="text" id="firstName" name="firstName" required>
            </div>
            
            <div class="form-group">
                <label for="lastName">Last Name:</label>
                <input type="text" id="lastName" name="lastName" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Phone Number:</label>
                <input type="tel" id="phone" name="phone">
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label for="confirmPassword">Confirm Password:</label>
                <input type="password" id="confirmPassword" name="confirmPassword" required>
            </div>
            
            <button type="submit" class="auth-btn">Register</button>
        </form>
        
        <p style="text-align: center; margin-top: 15px;">
            Already have account? <a href="login.php">Login here</a>
        </p>
    </div>

    <script>
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const messageDiv = document.getElementById('message');
            
            if (password !== confirmPassword) {
                messageDiv.innerHTML = '<div class="message error">Passwords do not match!</div>';
                return;
            }
            
            const formData = new FormData(this);
            
            fetch('register.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                messageDiv.innerHTML = data;
                if (data.includes('success')) {
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 2000);
                }
            })
            .catch(() => {
                messageDiv.innerHTML = '<div class="message error">Registration failed!</div>';
            });
        });
    </script>
</body>
</html>