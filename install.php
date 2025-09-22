<?php
// Include the database configuration
require_once 'common/config.php';

$error_message = '';
$success_message = '';

try {
    // SQL to create tables
    $sql_users = "CREATE TABLE IF NOT EXISTS `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `email` VARCHAR(100) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `wallet_balance` DECIMAL(10, 2) DEFAULT 0.00,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $sql_admin = "CREATE TABLE IF NOT EXISTS `admin` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL
    )";

    $sql_tournaments = "CREATE TABLE IF NOT EXISTS `tournaments` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `game_name` VARCHAR(100) NOT NULL,
        `entry_fee` DECIMAL(10, 2) NOT NULL,
        `prize_pool` DECIMAL(10, 2) NOT NULL,
        `match_time` DATETIME NOT NULL,
        `room_id` VARCHAR(100) DEFAULT NULL,
        `room_password` VARCHAR(100) DEFAULT NULL,
        `status` ENUM('Upcoming', 'Live', 'Completed') DEFAULT 'Upcoming',
        `winner_id` INT DEFAULT NULL,
        `commission_percentage` INT DEFAULT 20,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $sql_participants = "CREATE TABLE IF NOT EXISTS `participants` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `tournament_id` INT NOT NULL,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (tournament_id) REFERENCES tournaments(id)
    )";

    $sql_transactions = "CREATE TABLE IF NOT EXISTS `transactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `amount` DECIMAL(10, 2) NOT NULL,
        `type` ENUM('credit', 'debit') NOT NULL,
        `description` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )";

    // Execute queries
    if (!$conn->query($sql_users)) throw new Exception("Error creating users table: " . $conn->error);
    if (!$conn->query($sql_admin)) throw new Exception("Error creating admin table: " . $conn->error);
    if (!$conn->query($sql_tournaments)) throw new Exception("Error creating tournaments table: " . $conn->error);
    if (!$conn->query($sql_participants)) throw new Exception("Error creating participants table: " . $conn->error);
    if (!$conn->query($sql_transactions)) throw new Exception("Error creating transactions table: " . $conn->error);

    // Insert default admin user if not exists
    $admin_check = $conn->query("SELECT id FROM admin WHERE username = 'admin'");
    if ($admin_check->num_rows == 0) {
        $admin_user = 'admin';
        $admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO admin (username, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $admin_user, $admin_pass);
        if (!$stmt->execute()) {
            throw new Exception("Error inserting admin user: " . $stmt->error);
        }
        $stmt->close();
    }

    $success_message = "Database and tables created successfully. Default admin user created (admin/admin123). You will be redirected to the login page shortly.";
    // Redirect to login page after a few seconds
    header("refresh:5;url=login.php");

} catch (Exception $e) {
    $error_message = "An error occurred during installation: " . $e->getMessage();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Boxput Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-color: #111827;
            color: #f3f4f6;
        }
    </style>
</head>
<body class="flex items-center justify-center h-screen">
    <div class="text-center">
        <h1 class="text-3xl font-bold mb-4">Boxput Play Installation</h1>
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-500 text-white p-4 rounded-lg">
                <p><?php echo $success_message; ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="bg-red-500 text-white p-4 rounded-lg">
                <p><?php echo $error_message; ?></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
