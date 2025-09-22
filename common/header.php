<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Placeholder for user wallet balance
$wallet_balance = 0;

// If user is logged in, fetch their balance
// This part will be more dynamic later on
if (isset($_SESSION['user_id'])) {
    // require_once 'config.php'; // We'll need to be careful with file paths
    // $user_id = $_SESSION['user_id'];
    // $result = $conn->query("SELECT wallet_balance FROM users WHERE id = $user_id");
    // if ($result && $result->num_rows > 0) {
    //     $wallet_balance = $result->fetch_assoc()['wallet_balance'];
    // }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Boxput Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background-color: #0d1117;
            color: #c9d1d9;
            -webkit-user-select: none; /* Safari */
            -ms-user-select: none; /* IE 10 and IE 11 */
            user-select: none; /* Standard syntax */
        }
        .bottom-nav {
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.5);
        }
        .bottom-nav a.active {
            color: #58a6ff;
        }
    </style>
</head>
<body class="overflow-x-hidden">
    <div class="container mx-auto max-w-lg min-h-screen bg-[#161b22] pb-24">
        <!-- Top Navigation -->
        <header class="bg-[#161b22] border-b border-gray-700 p-4 flex justify-between items-center sticky top-0 z-50">
            <h1 class="text-2xl font-bold text-white">
                <a href="index.php">Boxput Play</a>
            </h1>
            <div class="wallet-balance bg-gray-800 text-white px-4 py-2 rounded-full">
                <i class="fa-solid fa-wallet"></i>
                <span>৳<?php echo number_format($wallet_balance, 2); ?></span>
            </div>
        </header>

        <!-- Main Content Start -->
        <main class="p-4">
