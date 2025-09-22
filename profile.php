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
$update_message = '';
$update_type = '';
$pass_message = '';
$pass_type = '';

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Handle Profile Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);

    if (empty($username) || empty($email)) {
        $update_message = "Username and Email are required.";
        $update_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $update_message = "Invalid email format.";
        $update_type = 'error';
    } else {
        // Check if new username or email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->bind_param("ssi", $username, $email, $user_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $update_message = "Username or email is already taken by another user.";
            $update_type = 'error';
        } else {
            $stmt_update = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt_update->bind_param("ssi", $username, $email, $user_id);
            if ($stmt_update->execute()) {
                $_SESSION['username'] = $username; // Update session username
                $update_message = "Profile updated successfully!";
                $update_type = 'success';
            } else {
                $update_message = "Failed to update profile.";
                $update_type = 'error';
            }
            $stmt_update->close();
        }
        $stmt->close();
    }
}

// Handle Password Change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $pass_message = "All password fields are required.";
        $pass_type = 'error';
    } elseif ($new_password !== $confirm_password) {
        $pass_message = "New passwords do not match.";
        $pass_type = 'error';
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (password_verify($old_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt_update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt_update->bind_param("si", $hashed_password, $user_id);
            if ($stmt_update->execute()) {
                $pass_message = "Password changed successfully.";
                $pass_type = 'success';
            } else {
                $pass_message = "Failed to change password.";
                $pass_type = 'error';
            }
            $stmt_update->close();
        } else {
            $pass_message = "Incorrect old password.";
            $pass_type = 'error';
        }
        $stmt->close();
    }
}

// Fetch current user data for the form
$stmt_user = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$current_user = $result_user->fetch_assoc();
$stmt_user->close();

require_once 'common/header.php';
?>

<div class="space-y-8">
    <!-- Profile Information Form -->
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-white mb-4">Edit Profile</h2>
        <?php if ($update_message): ?>
        <div class="mb-4 p-3 rounded-lg text-sm <?php echo $update_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>">
            <?php echo htmlspecialchars($update_message); ?>
        </div>
        <?php endif; ?>
        <form method="POST" action="profile.php" class="space-y-4">
            <input type="hidden" name="update_profile">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-400">Username</label>
                <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($current_user['username']); ?>" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-400">Email</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($current_user['email']); ?>" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700">Update Profile</button>
        </form>
    </div>

    <!-- Change Password Form -->
    <div class="bg-[#1e293b] p-6 rounded-lg shadow-lg">
        <h2 class="text-2xl font-bold text-white mb-4">Change Password</h2>
        <?php if ($pass_message): ?>
        <div class="mb-4 p-3 rounded-lg text-sm <?php echo $pass_type === 'success' ? 'bg-green-500/20 text-green-300' : 'bg-red-500/20 text-red-300'; ?>">
            <?php echo htmlspecialchars($pass_message); ?>
        </div>
        <?php endif; ?>
        <form method="POST" action="profile.php" class="space-y-4">
            <input type="hidden" name="change_password">
            <div>
                <label for="old_password" class="block text-sm font-medium text-gray-400">Old Password</label>
                <input type="password" name="old_password" id="old_password" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium text-gray-400">New Password</label>
                <input type="password" name="new_password" id="new_password" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-400">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required class="w-full mt-1 px-4 py-2 bg-gray-800 border border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <button type="submit" class="w-full bg-orange-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-700">Change Password</button>
        </form>
    </div>

    <!-- Logout Button -->
    <div class="text-center">
        <a href="profile.php?action=logout" class="bg-red-600 text-white font-bold py-3 px-6 rounded-lg hover:bg-red-700 inline-block">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
        </a>
    </div>
</div>

<?php
$conn->close();
require_once 'common/bottom.php';
?>
