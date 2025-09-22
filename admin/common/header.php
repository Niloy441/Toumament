<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Admin Panel - Boxput Play</title>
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
            color: #f97316; /* Orange for admin */
        }
    </style>
</head>
<body class="overflow-x-hidden">
    <div class="container mx-auto max-w-lg min-h-screen bg-[#161b22] pb-24">
        <!-- Top Navigation -->
        <header class="bg-[#161b22] border-b border-gray-700 p-4 flex justify-between items-center sticky top-0 z-50">
            <h1 class="text-2xl font-bold text-white">
                <a href="index.php">Admin Panel</a>
            </h1>
            <a href="setting.php" class="text-gray-400 hover:text-white">
                <i class="fas fa-cog fa-lg"></i>
            </a>
        </header>

        <!-- Main Content Start -->
        <main class="p-4">
