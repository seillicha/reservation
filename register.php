<?php
// register.php - debug + hardened version

// ─── Debug ────────────────────────────────────────────────────────────────
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

require 'db.php';

// Debug: show if db connection exists
if (!isset($pdo) || !$pdo instanceof PDO) {
    die("<div style='color:red; padding:20px; background:#fee;'>"
        . "Fatal: \$pdo is not a valid PDO object. Check your db.php file."
        . "</div>");
}

// Only admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$error   = '';
$success = '';

$full_name_value = '';
$username_value  = '';
$role_value      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = isset($_POST['full_name']) ? trim($_POST['full_name']) : '';
    $username  = isset($_POST['username'])  ? trim($_POST['username'])  : '';
    $role      = isset($_POST['role'])      ? trim($_POST['role'])      : '';
    $password  = isset($_POST['password'])  ? $_POST['password']        : '';
    $confirm   = isset($_POST['confirm'])   ? $_POST['confirm']         : '';

    $full_name_value = $full_name;
    $username_value  = $username;
    $role_value      = $role;

    if (empty($full_name) || empty($username) || empty($role) || empty($password)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (!in_array($role, ['student', 'teacher', 'admin'])) {
        $error = "Invalid role selected.";
    } else {
        try {
            // Case-insensitive username check (common issue)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE LOWER(username) = LOWER(?)");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Username '$username' is already taken (case-insensitive check).";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("
                    INSERT INTO users 
                    (username, password_hash, role, full_name)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$username, $hash, $role, $full_name]);

                $success = "User <strong>" . htmlspecialchars($username) . "</strong> created successfully!";

                // Clear form
                $full_name_value = $username_value = $role_value = '';
            }
        } catch (PDOException $e) {
            $error = "Database error: " . htmlspecialchars($e->getMessage());
        } catch (Exception $e) {
            $error = "Unexpected error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New User</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Create New User</h1>

        <?php if ($success): ?>
            <p class="success" style="padding:12px; background:#e8f5e9; border:1px solid #c6e6c6; border-radius:4px;">
                <?= $success ?>
            </p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error" style="padding:12px; background:#ffebee; border:1px solid #ffcdd2; border-radius:4px;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" novalidate>
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" 
                   value="<?= htmlspecialchars($full_name_value) ?>" required>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" 
                   value="<?= htmlspecialchars($username_value) ?>" required>

            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="">— Select role —</option>
                <option value="student"  <?= $role_value === 'student'  ? 'selected' : '' ?>>Student</option>
                <option value="teacher"  <?= $role_value === 'teacher'  ? 'selected' : '' ?>>Teacher</option>
                <option value="admin"    <?= $role_value === 'admin'    ? 'selected' : '' ?>>Admin</option>
            </select>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <label for="confirm">Confirm Password</label>
            <input type="password" id="confirm" name="confirm" required>

            <button type="submit">Create User</button>
        </form>

        <p><a href="dashboard.php">← Back to Dashboard</a></p>
    </div>
</body>
</html>