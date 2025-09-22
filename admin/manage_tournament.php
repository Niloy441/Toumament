<?php
require_once '../common/config.php';

// Check Admin Session and Tournament ID
if (session_status() == PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Tournament ID not specified or invalid.");
}
$tournament_id = $_GET['id'];

$message = '';
$message_type = '';

// Handle Room Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_room'])) {
    $room_id = trim($_POST['room_id']);
    $room_password = trim($_POST['room_password']);

    $stmt = $conn->prepare("UPDATE tournaments SET room_id = ?, room_password = ?, status = 'Live' WHERE id = ?");
    $stmt->bind_param("ssi", $room_id, $room_password, $tournament_id);
    if ($stmt->execute()) {
        $message = "Room details updated and tournament is now LIVE.";
        $message_type = 'success';
    } else {
        $message = "Error updating room details.";
        $message_type = 'error';
    }
    $stmt->close();
}

// Handle Winner Declaration
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['declare_winner'])) {
    $winner_id = $_POST['winner_id'];

    $conn->begin_transaction();
    try {
        // 1. Get prize pool
        $stmt_tour = $conn->prepare("SELECT prize_pool FROM tournaments WHERE id = ?");
        $stmt_tour->bind_param("i", $tournament_id);
        $stmt_tour->execute();
        $prize_pool = $stmt_tour->get_result()->fetch_assoc()['prize_pool'];
        $stmt_tour->close();

        if ($prize_pool <= 0) throw new Exception("Invalid prize pool amount.");

        // 2. Update winner's wallet
        $stmt_wallet = $conn->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
        $stmt_wallet->bind_param("di", $prize_pool, $winner_id);
        if (!$stmt_wallet->execute()) throw new Exception("Failed to update winner's wallet.");
        $stmt_wallet->close();

        // 3. Record transaction for winner
        $desc = "Prize money for tournament #$tournament_id";
        $stmt_trans = $conn->prepare("INSERT INTO transactions (user_id, amount, type, description) VALUES (?, ?, 'credit', ?)");
        $stmt_trans->bind_param("ids", $winner_id, $prize_pool, $desc);
        if (!$stmt_trans->execute()) throw new Exception("Failed to record prize transaction.");
        $stmt_trans->close();

        // 4. Update tournament status to Completed
        $stmt_complete = $conn->prepare("UPDATE tournaments SET status = 'Completed', winner_id = ? WHERE id = ?");
        $stmt_complete->bind_param("ii", $winner_id, $tournament_id);
        if (!$stmt_complete->execute()) throw new Exception("Failed to complete the tournament.");
        $stmt_complete->close();

        $conn->commit();
        $message = "Winner declared and prize distributed successfully!";
        $message_type = 'success';

    } catch (Exception $e) {
        $conn->rollback();
        $message = "An error occurred: " . $e->getMessage();
        $message_type = 'error';
    }
}

// Fetch tournament details for display
$stmt = $conn->prepare("SELECT * FROM tournaments WHERE id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament) {
    die("Tournament not found.");
}

// Fetch participants for the dropdown and list
$participants_result = $conn->query("
    SELECT u.id, u.username
    FROM users u
    JOIN participants p ON u.id = p.user_id
    WHERE p.tournament_id = $tournament_id
");

require_once 'common/header.php';
?>

<div class="space-y-8">
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h2 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($tournament['title']); ?></h2>
                <p class="text-gray-400"><?php echo htmlspecialchars($tournament['game_name']); ?></p>
            </div>
            <span class="px-3 py-1 text-sm font-semibold rounded-full
                <?php if($tournament['status'] == 'Upcoming') echo 'bg-blue-500 text-white';
                      elseif($tournament['status'] == 'Live') echo 'bg-red-500 text-white';
                      else echo 'bg-green-500 text-white'; ?>">
                <?php echo $tournament['status']; ?>
            </span>
        </div>
        <?php if ($message): ?>
        <div class="mb-4 p-3 rounded-lg text-sm <?php echo $message_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($tournament['status'] == 'Upcoming'): ?>
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h3 class="text-xl font-bold text-white mb-4">Update Room & Go Live</h3>
        <form method="POST" action="manage_tournament.php?id=<?php echo $tournament_id; ?>" class="space-y-4">
            <input type="hidden" name="update_room">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-400">Room ID</label>
                    <input type="text" name="room_id" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400">Room Password</label>
                    <input type="text" name="room_password" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg">
                </div>
            </div>
            <button type="submit" class="w-full bg-red-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-red-700">Update & Go Live</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($tournament['status'] == 'Live'): ?>
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h3 class="text-xl font-bold text-white mb-4">Declare Winner</h3>
        <form method="POST" action="manage_tournament.php?id=<?php echo $tournament_id; ?>" class="space-y-4">
            <input type="hidden" name="declare_winner">
            <div>
                <label class="block text-sm font-medium text-gray-400">Select Winner</label>
                <select name="winner_id" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg">
                    <option value="">-- Select a participant --</option>
                    <?php while($p = $participants_result->fetch_assoc()) echo "<option value='{$p['id']}'>".htmlspecialchars($p['username'])."</option>"; ?>
                </select>
            </div>
            <button type="submit" class="w-full bg-green-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-700">Declare Winner & Distribute Prize</button>
        </form>
    </div>
    <?php endif; ?>

    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h3 class="text-xl font-bold text-white mb-4">Participants (<?php echo $participants_result->num_rows; ?>)</h3>
        <div class="space-y-2">
            <?php
            $participants_result->data_seek(0); // Reset pointer
            if ($participants_result->num_rows > 0):
                while ($p = $participants_result->fetch_assoc()): ?>
                <div class="bg-gray-800 p-3 rounded-lg flex items-center">
                    <i class="fas fa-user-circle text-gray-400 mr-3"></i>
                    <span class="text-white"><?php echo htmlspecialchars($p['username']); ?></span>
                </div>
                <?php endwhile;
            else: ?>
            <p class="text-gray-400 text-center">No participants have joined yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
