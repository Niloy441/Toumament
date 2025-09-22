<?php
require_once 'common/config.php';
require_once 'common/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$view = isset($_GET['view']) && $_GET['view'] === 'completed' ? 'completed' : 'live';

// Base query
$sql = "SELECT t.* FROM tournaments t
        JOIN participants p ON t.id = p.tournament_id
        WHERE p.user_id = ?";

// Adjust query based on view
if ($view === 'live') {
    $sql .= " AND t.status IN ('Upcoming', 'Live') ORDER BY t.match_time ASC";
} else {
    $sql .= " AND t.status = 'Completed' ORDER BY t.match_time DESC";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$tournaments_result = $stmt->get_result();

?>

<div class="mb-4 border-b border-gray-700">
    <nav class="flex -mb-px" aria-label="Tabs">
        <a href="?view=live" class="w-1/2 py-4 px-1 text-center border-b-2 font-medium text-sm <?php echo $view === 'live' ? 'border-blue-500 text-blue-500' : 'border-transparent text-gray-400 hover:text-gray-200 hover:border-gray-500'; ?>">
            Upcoming/Live
        </a>
        <a href="?view=completed" class="w-1/2 py-4 px-1 text-center border-b-2 font-medium text-sm <?php echo $view === 'completed' ? 'border-blue-500 text-blue-500' : 'border-transparent text-gray-400 hover:text-gray-200 hover:border-gray-500'; ?>">
            Completed
        </a>
    </nav>
</div>

<div class="space-y-4">
    <?php if ($tournaments_result && $tournaments_result->num_rows > 0): ?>
        <?php while ($row = $tournaments_result->fetch_assoc()): ?>
            <div class="bg-[#1e293b] rounded-lg shadow-lg overflow-hidden">
                <div class="p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-xl font-bold text-white"><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p class="text-sm text-gray-400"><?php echo htmlspecialchars($row['game_name']); ?></p>
                        </div>
                        <?php if ($row['status'] === 'Live'): ?>
                            <span class="px-3 py-1 text-xs font-bold text-white bg-red-600 rounded-full">LIVE</span>
                        <?php elseif ($row['status'] === 'Upcoming'): ?>
                            <span class="px-3 py-1 text-xs font-bold text-black bg-yellow-400 rounded-full">UPCOMING</span>
                        <?php elseif ($row['status'] === 'Completed'): ?>
                             <?php if ($row['winner_id'] == $user_id): ?>
                                <span class="px-3 py-1 text-xs font-bold text-black bg-green-400 rounded-full">WINNER</span>
                            <?php else: ?>
                                <span class="px-3 py-1 text-xs font-bold text-white bg-gray-600 rounded-full">COMPLETED</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <div class="mt-4 text-sm text-gray-400">
                        <i class="fas fa-clock mr-2"></i>
                        <span><?php echo date("D, j M Y, g:i a", strtotime($row['match_time'])); ?></span>
                    </div>

                    <div class="mt-2 text-sm text-gray-400">
                        <i class="fas fa-trophy mr-2"></i>
                        <span>Prize Pool: ৳<?php echo number_format($row['prize_pool']); ?></span>
                    </div>

                    <?php if ($row['status'] === 'Live' && !empty($row['room_id'])): ?>
                        <div class="mt-4 border-t border-gray-700 pt-4">
                            <h4 class="font-bold text-white mb-2">Room Details</h4>
                            <div class="grid grid-cols-2 gap-4 text-center">
                                <div>
                                    <p class="text-sm text-gray-400">Room ID</p>
                                    <p class="text-lg font-semibold text-white bg-gray-700 rounded-md py-1"><?php echo htmlspecialchars($row['room_id']); ?></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-400">Password</p>
                                    <p class="text-lg font-semibold text-white bg-gray-700 rounded-md py-1"><?php echo htmlspecialchars($row['room_password']); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($row['status'] === 'Completed'): ?>
                        <div class="mt-4 border-t border-gray-700 pt-4">
                             <h4 class="font-bold text-white">Result</h4>
                             <?php if ($row['winner_id'] == $user_id): ?>
                                <p class="text-green-400 font-semibold">Congratulations! You won ৳<?php echo number_format($row['prize_pool']); ?>.</p>
                            <?php else: ?>
                                <p class="text-gray-400">You participated in this tournament.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="text-center py-10">
            <i class="fas fa-trophy fa-3x text-gray-600"></i>
            <p class="mt-4 text-gray-400">
                <?php if ($view === 'live'): ?>
                    You haven't joined any upcoming tournaments yet.
                <?php else: ?>
                    You have no completed tournaments.
                <?php endif; ?>
            </p>
            <a href="index.php" class="mt-4 inline-block bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700">Find Tournaments</a>
        </div>
    <?php endif; ?>
</div>

<?php
$stmt->close();
$conn->close();
require_once 'common/bottom.php';
?>
