<?php
require_once '../common/config.php';
require_once 'common/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fetch all users
$users_result = $conn->query("SELECT id, username, email, wallet_balance, created_at FROM users ORDER BY created_at DESC");

?>

<div class="space-y-8">
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-white mb-4">Manage Users</h2>

        <div class="overflow-x-auto">
            <table class="min-w-full bg-gray-800 rounded-lg">
                <thead>
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-semibold text-gray-400">Username</th>
                        <th class="px-4 py-2 text-left text-sm font-semibold text-gray-400">Email</th>
                        <th class="px-4 py-2 text-left text-sm font-semibold text-gray-400">Wallet</th>
                        <th class="px-4 py-2 text-left text-sm font-semibold text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700">
                    <?php if ($users_result && $users_result->num_rows > 0): ?>
                        <?php while ($row = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td class="px-4 py-3 text-white">
                                    <p class="font-semibold"><?php echo htmlspecialchars($row['username']); ?></p>
                                    <p class="text-xs text-gray-500">ID: <?php echo $row['id']; ?></p>
                                </td>
                                <td class="px-4 py-3 text-gray-300"><?php echo htmlspecialchars($row['email']); ?></td>
                                <td class="px-4 py-3 font-mono text-white">৳<?php echo number_format($row['wallet_balance'], 2); ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center space-x-2">
                                        <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1 px-2 rounded text-xs">History</button>
                                        <button class="bg-red-600 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-xs">Block</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-gray-400">No users found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
