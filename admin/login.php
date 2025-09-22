<?php
require_once '../common/config.php'; // Note the path change
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// If admin is already logged in, redirect to index.php
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

// Handle Login
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT id, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($admin = $result->fetch_assoc()) {
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $username;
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
    <title>Admin Login - Boxput Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background-color: #0d1117; color: #c9d1d9; -webkit-user-select: none; user-select: none; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="w-full max-w-sm p-8 space-y-6 bg-[#161b22] rounded-lg shadow-lg">
        <h1 class="text-3xl font-bold text-center text-white">Admin Login</h1>

        <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-300 px-4 py-3 rounded-lg text-center" role="alert">
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <form id="login-form" method="POST" class="space-y-6">
            <input type="hidden" name="login">
            <div>
                <label for="login-username" class="text-sm font-bold text-gray-400">Username</label>
                <input type="text" name="username" id="login-username" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <div>
                <label for="login-password" class="text-sm font-bold text-gray-400">Password</label>
                <input type="password" name="password" id="login-password" required class="w-full px-4 py-2 mt-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <button type="submit" class="w-full py-3 font-bold text-white bg-orange-600 rounded-lg hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-900 focus:ring-orange-500">Login</button>
        </form>
    </div>

    <script>
        document.addEventListener('contextmenu', event => event.preventDefault());
    </script>
</body>
</html>
