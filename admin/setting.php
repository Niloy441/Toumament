<?php
require_once '../common/config.php';

// Start session and check if admin is logged in
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];
$message = '';
$message_type = '';

// Handle Profile Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_settings'])) {
    $username = trim($_POST['username']);
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($username) || empty($old_password)) {
        $message = "Username and Old Password are required to make any changes.";
        $message_type = 'error';
    } else {
        // Fetch current admin data
        $stmt = $conn->prepare("SELECT username, password FROM admin WHERE id = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();

        // Verify old password
        if (password_verify($old_password, $admin['password'])) {
            $update_query_parts = [];
            $params = [];
            $types = '';

            // Check if username needs updating
            if ($username !== $admin['username']) {
                $update_query_parts[] = "username = ?";
                $params[] = $username;
                $types .= 's';
            }

            // Check if password needs updating
            if (!empty($new_password)) {
                if ($new_password !== $confirm_password) {
                    $message = "New passwords do not match.";
                    $message_type = 'error';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                    $update_query_parts[] = "password = ?";
                    $params[] = $hashed_password;
                    $types .= 's';
                }
            }

            if (empty($message) && !empty($update_query_parts)) {
                $params[] = $admin_id;
                $types .= 'i';

                $sql = "UPDATE admin SET " . implode(', ', $update_query_parts) . " WHERE id = ?";
                $stmt_update = $conn->prepare($sql);
                $stmt_update->bind_param($types, ...$params);

                if ($stmt_update->execute()) {
                    $_SESSION['admin_username'] = $username; // Update session username
                    $message = "Settings updated successfully!";
                    $message_type = 'success';
                } else {
                    $message = "Error updating settings.";
                    $message_type = 'error';
                }
                $stmt_update->close();
            } elseif (empty($message)) {
                $message = "No changes were made.";
                $message_type = 'info';
            }

        } else {
            $message = "Incorrect old password.";
            $message_type = 'error';
        }
    }
}

// Fetch current admin username for the form
$current_admin_username = $_SESSION['admin_username'];

require_once 'common/header.php';
?>

<div class="space-y-8">
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-white mb-4">Admin Settings</h2>
        <?php if ($message): ?>
        <div class="mb-4 p-3 rounded-lg text-sm <?php
            if($message_type === 'success') echo 'bg-green-500/20 text-green-300';
            elseif($message_type === 'error') echo 'bg-red-500/20 text-red-300';
            else echo 'bg-blue-500/20 text-blue-300';
        ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        <form method="POST" action="setting.php" class="space-y-4">
            <input type="hidden" name="update_settings">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-400">Admin Username</label>
                <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($current_admin_username); ?>" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <hr class="border-gray-700 my-4">
            <p class="text-gray-400 text-sm">To change your password, enter your old password and a new one below. To update only the username, just enter your old password.</p>
            <div>
                <label for="old_password" class="block text-sm font-medium text-gray-400">Old Password (Required)</label>
                <input type="password" name="old_password" id="old_password" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium text-gray-400">New Password (Optional)</label>
                <input type="password" name="new_password" id="new_password" class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-400">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
            <button type="submit" class="w-full bg-orange-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-700">Update Settings</button>
        </form>
    </div>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
