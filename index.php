<?php
require_once 'common/config.php';
require_once 'common/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle joining a tournament
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['join_tournament'])) {
    $tournament_id = $_POST['tournament_id'];

    // Use a transaction to ensure data integrity
    $conn->begin_transaction();

    try {
        // 1. Get tournament details (entry_fee)
        $stmt_tour = $conn->prepare("SELECT entry_fee FROM tournaments WHERE id = ? AND status = 'Upcoming'");
        $stmt_tour->bind_param("i", $tournament_id);
        $stmt_tour->execute();
        $result_tour = $stmt_tour->get_result();
        if ($result_tour->num_rows == 0) {
            throw new Exception("Tournament not found or has already started.");
        }
        $tournament = $result_tour->fetch_assoc();
        $entry_fee = $tournament['entry_fee'];

        // 2. Check if user has already joined
        $stmt_part = $conn->prepare("SELECT id FROM participants WHERE user_id = ? AND tournament_id = ?");
        $stmt_part->bind_param("ii", $user_id, $tournament_id);
        $stmt_part->execute();
        $stmt_part->store_result();
        if ($stmt_part->num_rows > 0) {
            throw new Exception("You have already joined this tournament.");
        }

        // 3. Get user's wallet balance
        $stmt_user = $conn->prepare("SELECT wallet_balance FROM users WHERE id = ? FOR UPDATE"); // Lock the row
        $stmt_user->bind_param("i", $user_id);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        $user = $result_user->fetch_assoc();
        $wallet_balance = $user['wallet_balance'];

        // 4. Check if balance is sufficient
        if ($wallet_balance < $entry_fee) {
            throw new Exception("Insufficient wallet balance to join.");
        }

        // 5. Deduct entry fee
        $new_balance = $wallet_balance - $entry_fee;
        $stmt_update_wallet = $conn->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
        $stmt_update_wallet->bind_param("di", $new_balance, $user_id);
        if (!$stmt_update_wallet->execute()) {
            throw new Exception("Failed to update wallet balance.");
        }

        // 6. Add to participants
        $stmt_add_part = $conn->prepare("INSERT INTO participants (user_id, tournament_id) VALUES (?, ?)");
        $stmt_add_part->bind_param("ii", $user_id, $tournament_id);
        if (!$stmt_add_part->execute()) {
            throw new Exception("Failed to add you to the tournament.");
        }

        // 7. Record transaction
        $desc = "Entry fee for tournament #$tournament_id";
        $stmt_trans = $conn->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'debit', ?)");
        $stmt_trans->bind_param("ids", $user_id, $entry_fee, $desc);
        if (!$stmt_trans->execute()) {
            throw new Exception("Failed to record the transaction.");
        }

        // If all queries were successful, commit the transaction
        $conn->commit();
        $message = "Successfully joined the tournament!";
        $message_type = 'success';

    } catch (Exception $e) {
        // If any query fails, roll back the changes
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
        $message_type = 'error';
    }
}

// Fetch upcoming tournaments
$tournaments_result = $conn->query("SELECT * FROM tournaments WHERE status = 'Upcoming' ORDER BY match_time ASC");

?>

<h2 class="text-2xl font-bold mb-4 text-white">Upcoming Tournaments</h2>

<?php if ($message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $message_type === 'success' ? 'bg-green-500/20 text-green-300 border border-green-500' : 'bg-red-500/20 text-red-300 border border-red-500'; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?php if ($tournaments_result && $tournaments_result->num_rows > 0): ?>
        <?php while ($row = $tournaments_result->fetch_assoc()): ?>
            <div class="bg-[#1e293b] rounded-lg shadow-lg overflow-hidden">
                <div class="p-4">
                    <h3 class="text-xl font-bold text-white"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['game_name']); ?></p>

                    <div class="mt-4 flex justify-between items-center">
                        <div>
                            <p class="text-gray-300 font-semibold">Prize Pool</p>
                            <p class="text-lg font-bold text-green-400">৳<?php echo number_format($row['prize_pool']); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-300 font-semibold">Entry Fee</p>
                            <p class="text-lg font-bold text-yellow-400">৳<?php echo number_format($row['entry_fee']); ?></p>
                        </div>
                    </div>

                    <div class="mt-4 text-sm text-gray-400">
                        <i class="fas fa-clock mr-2"></i>
                        <span><?php echo date("D, j M Y, g:i a", strtotime($row['match_time'])); ?></span>
                    </div>

                    <div class="mt-4">
                        <form method="POST" action="index.php">
                            <input type="hidden" name="tournament_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="join_tournament" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition duration-300">
                                Join Now
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="text-gray-400">No upcoming tournaments at the moment. Check back later!</p>
    <?php endif; ?>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
