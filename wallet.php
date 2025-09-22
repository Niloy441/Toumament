<?php
require_once 'common/config.php';

// Start session and check if user is logged in
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user's wallet balance
$stmt_wallet = $conn->prepare("SELECT wallet_balance FROM users WHERE id = ?");
$stmt_wallet->bind_param("i", $user_id);
$stmt_wallet->execute();
$result_wallet = $stmt_wallet->get_result();
$user = $result_wallet->fetch_assoc();
$wallet_balance = $user['wallet_balance'];

// Update header wallet balance
$_SESSION['wallet_balance'] = $wallet_balance; // So header shows it

// Now include header
require_once 'common/header.php';

// Fetch user's transactions
$stmt_trans = $conn->prepare("SELECT amount, type, description, created_at FROM transactions WHERE user_id = ? ORDER BY created_at DESC");
$stmt_trans->bind_param("i", $user_id);
$stmt_trans->execute();
$transactions_result = $stmt_trans->get_result();
?>

<div class="text-center mb-8">
    <div class="bg-[#1e293b] rounded-lg shadow-lg p-6 inline-block">
        <h2 class="text-lg font-semibold text-gray-400">Current Balance</h2>
        <p class="text-5xl font-bold text-white mt-2">৳<?php echo number_format($wallet_balance, 2); ?></p>
    </div>
</div>

<div class="flex justify-center space-x-4 mb-8">
    <button class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg flex items-center space-x-2">
        <i class="fas fa-plus-circle"></i>
        <span>Add Money</span>
    </button>
    <button class="bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-6 rounded-lg flex items-center space-x-2">
        <i class="fas fa-minus-circle"></i>
        <span>Withdraw</span>
    </button>
</div>


<h3 class="text-xl font-bold text-white mb-4">Transaction History</h3>
<div class="space-y-3">
    <?php if ($transactions_result && $transactions_result->num_rows > 0): ?>
        <?php while ($row = $transactions_result->fetch_assoc()): ?>
            <div class="bg-[#1e293b] rounded-lg p-4 flex justify-between items-center">
                <div>
                    <p class="font-semibold text-white"><?php echo htmlspecialchars($row['description']); ?></p>
                    <p class="text-sm text-gray-400"><?php echo date("M j, Y, g:i a", strtotime($row['created_at'])); ?></p>
                </div>
                <div>
                    <p class="font-bold text-lg <?php echo $row['type'] === 'credit' ? 'text-green-400' : 'text-red-400'; ?>">
                        <?php echo $row['type'] === 'credit' ? '+' : '-'; ?>
                        ৳<?php echo number_format($row['amount'], 2); ?>
                    </p>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="text-gray-400 text-center py-4">No transactions yet.</p>
    <?php endif; ?>
</div>

<?php
$stmt_wallet->close();
$stmt_trans->close();
$conn->close();
require_once 'common/bottom.php';
?>
