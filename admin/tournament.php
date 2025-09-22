<?php
require_once '../common/config.php';
require_once 'common/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';

// Handle Add Tournament
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_tournament'])) {
    $title = trim($_POST['title']);
    $game_name = trim($_POST['game_name']);
    $entry_fee = trim($_POST['entry_fee']);
    $prize_pool = trim($_POST['prize_pool']);
    $match_time = trim($_POST['match_time']);
    $commission = trim($_POST['commission']);

    if (empty($title) || empty($game_name) || empty($entry_fee) || empty($prize_pool) || empty($match_time) || empty($commission)) {
        $message = "All fields are required.";
        $message_type = 'error';
    } elseif (!is_numeric($entry_fee) || !is_numeric($prize_pool) || !is_numeric($commission)) {
        $message = "Fee, Prize, and Commission must be numeric.";
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO tournaments (title, game_name, entry_fee, prize_pool, match_time, commission_percentage) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssddsi", $title, $game_name, $entry_fee, $prize_pool, $match_time, $commission);
        if ($stmt->execute()) {
            $message = "Tournament created successfully!";
            $message_type = 'success';
        } else {
            $message = "Error creating tournament: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Handle Delete Tournament
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_tournament'])) {
    $tournament_id = $_POST['tournament_id'];

    $conn->begin_transaction();
    try {
        // First delete participants of the tournament
        $stmt_del_part = $conn->prepare("DELETE FROM participants WHERE tournament_id = ?");
        $stmt_del_part->bind_param("i", $tournament_id);
        if(!$stmt_del_part->execute()) throw new Exception("Failed to delete participants.");
        $stmt_del_part->close();

        // Then delete the tournament itself
        $stmt_del_tour = $conn->prepare("DELETE FROM tournaments WHERE id = ?");
        $stmt_del_tour->bind_param("i", $tournament_id);
        if(!$stmt_del_tour->execute()) throw new Exception("Failed to delete tournament.");
        $stmt_del_tour->close();

        $conn->commit();
        $message = "Tournament deleted successfully.";
        $message_type = 'success';
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error deleting tournament: " . $e->getMessage();
        $message_type = 'error';
    }
}

// Fetch all tournaments
$tournaments_result = $conn->query("SELECT * FROM tournaments ORDER BY created_at DESC");
?>

<div class="space-y-8">
    <!-- Add Tournament Form -->
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-white mb-4">Create New Tournament</h2>
        <?php if ($message && isset($_POST['add_tournament'])): ?>
        <div class="mb-4 p-3 rounded-lg text-sm <?php echo $message_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        <form method="POST" action="tournament.php" class="space-y-4">
            <input type="hidden" name="add_tournament">
            <div>
                <label class="block text-sm font-medium text-gray-400">Title</label>
                <input type="text" name="title" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-400">Game Name</label>
                <input type="text" name="game_name" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-400">Entry Fee (৳)</label>
                    <input type="number" step="0.01" name="entry_fee" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400">Prize Pool (৳)</label>
                    <input type="number" step="0.01" name="prize_pool" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-400">Match Time</label>
                    <input type="datetime-local" name="match_time" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400">Commission (%)</label>
                    <input type="number" name="commission" value="20" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
            </div>
            <button type="submit" class="w-full bg-orange-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-700">Create Tournament</button>
        </form>
    </div>

    <!-- List of Tournaments -->
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-white mb-4">Manage Tournaments</h2>
        <?php if ($message && isset($_POST['delete_tournament'])): ?>
        <div class="mb-4 p-3 rounded-lg text-sm <?php echo $message_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        <div class="space-y-4">
        <?php if ($tournaments_result && $tournaments_result->num_rows > 0): ?>
            <?php while ($row = $tournaments_result->fetch_assoc()): ?>
                <div class="bg-gray-800 p-4 rounded-lg flex items-center justify-between">
                    <div>
                        <p class="font-bold text-white"><?php echo htmlspecialchars($row['title']); ?></p>
                        <p class="text-sm text-gray-400">
                            <?php echo htmlspecialchars($row['game_name']); ?> -
                            <span class="font-mono"><?php echo date("d M, g:ia", strtotime($row['match_time'])); ?></span>
                        </p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-1 text-xs font-semibold rounded-full
                            <?php if($row['status'] == 'Upcoming') echo 'bg-blue-500 text-white';
                                  elseif($row['status'] == 'Live') echo 'bg-red-500 text-white';
                                  else echo 'bg-green-500 text-white'; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                        <a href="manage_tournament.php?id=<?php echo $row['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-1 px-3 rounded">Manage</a>
                        <form method="POST" action="tournament.php" onsubmit="return confirm('Are you sure you want to delete this tournament? This action cannot be undone.');">
                            <input type="hidden" name="tournament_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="delete_tournament" class="bg-red-600 hover:bg-red-700 text-white font-bold py-1 px-3 rounded">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-gray-400 text-center">No tournaments found.</p>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
