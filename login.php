<?php
require_once 'common/config.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// If user is already logged in, redirect to index.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

// Handle Sign Up
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['signup'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'Username or email already taken.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt_insert = $conn->prepare("INSERT INTO users (username, email, password, wallet_balance) VALUES (?, ?, ?, 100.00)"); // Add 100 bonus on signup
            $stmt_insert->bind_param("sss", $username, $email, $hashed_password);

            if ($stmt_insert->execute()) {
                $_SESSION['user_id'] = $stmt_insert->insert_id;
                $_SESSION['username'] = $username;
                header("Location: index.php");
                exit();
            } else {
                $error = 'Something went wrong. Please try again.';
            }
            $stmt_insert->close();
        }
        $stmt->close();
    }
}

// Handle Login
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $username;
                header("Location: index.php");
                exit();
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Login - Boxput Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background-color: #0d1117; color: #c9d1d9; -webkit-user-select: none; user-select: none; }
        .tab-button.active { border-bottom-color: #58a6ff; color: #58a6ff; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-md p-8 space-y-6 bg-[#161b22] rounded-lg shadow-lg">
        <h1 class="text-3xl font-bold text-center text-white">Boxput Play</h1>

        <!-- Tabs -->
        <div class="flex border-b border-gray-700">
            <button id="login-tab-button" class="tab-button flex-1 py-2 text-lg font-semibold text-gray-400 border-b-2 border-transparent focus:outline-none">Login</button>
            <button id="signup-tab-button" class="tab-button flex-1 py-2 text-lg font-semibold text-gray-400 border-b-2 border-transparent focus:outline-none">Sign Up</button>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded-lg text-center" role="alert">
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="bg-green-500/20 border border-green-500 text-green-300 px-4 py-3 rounded-lg text-center" role="alert">
                <p><?php echo $success; ?></p>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="login-form" method="POST" class="space-y-6">
            <input type="hidden" name="login">
            <div>
                <label for="login-username" class="text-sm font-bold text-gray-400">Username</label>
                <input type="text" name="username" id="login-username" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="login-password" class="text-sm font-bold text-gray-400">Password</label>
                <input type="password" name="password" id="login-password" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="w-full py-3 font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-900 focus:ring-blue-500">Login</button>
        </form>

        <!-- Sign Up Form -->
        <form id="signup-form" method="POST" class="space-y-6 hidden">
            <input type="hidden" name="signup">
            <div>
                <label for="signup-username" class="text-sm font-bold text-gray-400">Username</label>
                <input type="text" name="username" id="signup-username" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="signup-email" class="text-sm font-bold text-gray-400">Email</label>
                <input type="email" name="email" id="signup-email" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="signup-password" class="text-sm font-bold text-gray-400">Password</label>
                <input type="password" name="password" id="signup-password" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="w-full py-3 font-bold text-white bg-green-600 rounded-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-900 focus:ring-green-500">Sign Up</button>
        </form>
    </div>

    <script>
        document.addEventListener('contextmenu', event => event.preventDefault());

        const loginTabButton = document.getElementById('login-tab-button');
        const signupTabButton = document.getElementById('signup-tab-button');
        const loginForm = document.getElementById('login-form');
        const signupForm = document.getElementById('signup-form');

        function showLogin() {
            loginTabButton.classList.add('active');
            signupTabButton.classList.remove('active');
            loginForm.classList.remove('hidden');
            signupForm.classList.add('hidden');
        }

        function showSignup() {
            signupTabButton.classList.add('active');
            loginTabButton.classList.remove('active');
            signupForm.classList.remove('hidden');
            loginForm.classList.add('hidden');
        }

        loginTabButton.addEventListener('click', showLogin);
        signupTabButton.addEventListener('click', showSignup);

        // Show the correct tab based on URL or default to login
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('view') === 'signup' || <?php echo (isset($_POST['signup']) && !empty($error)) ? 'true' : 'false'; ?>) {
            showSignup();
        } else {
            showLogin();
        }
    </script>
</body>
</html>
