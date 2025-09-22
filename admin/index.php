<?php
require_once '../common/config.php';
require_once 'common/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch stats
// 1. Total Users
$total_users_result = $conn->query("SELECT COUNT(*) as count FROM users");
$total_users = $total_users_result->fetch_assoc()['count'];

// 2. Total Tournaments
$total_tournaments_result = $conn->query("SELECT COUNT(*) as count FROM tournaments");
$total_tournaments = $total_tournaments_result->fetch_assoc()['count'];

// 3. Total Prize Distributed
$total_prize_result = $conn->query("SELECT SUM(prize_pool) as total FROM tournaments WHERE status = 'Completed'");
$total_prize = $total_prize_result->fetch_assoc()['total'] ?? 0;

// 4. Total Revenue (Commission)
$total_revenue_result = $conn->query("SELECT SUM(prize_pool * (commission_percentage / 100)) as total FROM tournaments WHERE status = 'Completed'");
$total_revenue = $total_revenue_result->fetch_assoc()['total'] ?? 0;

?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-white">Dashboard</h2>
    <p class="text-gray-400">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
</div>

<!-- Quick Stats -->
<div class="grid grid-cols-2 gap-4 mb-8">
    <div class="bg-[#1e293b] p-4 rounded-lg shadow-lg text-center">
        <i class="fas fa-users fa-2x text-blue-400 mb-2"></i>
        <p class="text-3xl font-bold text-white"><?php echo $total_users; ?></p>
        <p class="text-gray-400">Total Users</p>
    </div>
    <div class="bg-[#1e293b] p-4 rounded-lg shadow-lg text-center">
        <i class="fas fa-trophy fa-2x text-yellow-400 mb-2"></i>
        <p class="text-3xl font-bold text-white"><?php echo $total_tournaments; ?></p>
        <p class="text-gray-400">Total Tournaments</p>
    </div>
    <div class="bg-[#1e293b] p-4 rounded-lg shadow-lg text-center">
        <i class="fas fa-hand-holding-usd fa-2x text-green-400 mb-2"></i>
        <p class="text-3xl font-bold text-white">৳<?php echo number_format($total_prize); ?></p>
        <p class="text-gray-400">Prize Distributed</p>
    </div>
    <div class="bg-[#1e293b] p-4 rounded-lg shadow-lg text-center">
        <i class="fas fa-chart-line fa-2x text-purple-400 mb-2"></i>
        <p class="text-3xl font-bold text-white">৳<?php echo number_format($total_revenue); ?></p>
        <p class="text-gray-400">Total Revenue</p>
    </div>
</div>

<!-- Quick Actions -->
<div>
    <a href="tournament.php" class="w-full flex items-center justify-center bg-orange-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-orange-700 transition duration-300">
        <i class="fas fa-plus-circle mr-2"></i>
        <span>Create New Tournament</span>
    </a>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
