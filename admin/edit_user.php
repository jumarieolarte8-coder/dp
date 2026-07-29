<?php
// 1. Session & Auth Guards
session_start();

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// 2. Validate User ID Parameter
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    header("Location: users.php");
    exit();
}

$errors = [];
$successMsg = "";

// 3. Handle Form Submission (UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName   = trim($_POST['first_name'] ?? '');
    $lastName    = trim($_POST['last_name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $role        = trim($_POST['role'] ?? 'customer');
    $cashInput   = filter_input(INPUT_POST, 'cash_balance', FILTER_VALIDATE_FLOAT);

    // Validate Cash Balance Input
    if ($cashInput !== false && $cashInput >= 0) {
        $cashBalance = $cashInput;
    } else {
        $errors[] = "Please provide a valid cash balance.";
    }

    // Basic Validation
    if (empty($firstName)) { $errors[] = "First name is required."; }
    if (empty($lastName))  { $errors[] = "Last name is required."; }
    if (empty($email))     { $errors[] = "Email address is required."; }

    if (empty($errors)) {
        // If password field is filled, update password along with details & cash balance
        if (!empty($password)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ?, email = ?, password = ?, role = ?, cash_balance = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssssdi", $firstName, $lastName, $email, $hashedPassword, $role, $cashBalance, $userId);
        } else {
            // Otherwise, update details & cash balance without touching the existing password
            $stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, cash_balance = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssssdi", $firstName, $lastName, $email, $role, $cashBalance, $userId);
        }

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: users.php?msg=updated");
            exit();
        } else {
            $errors[] = "Database update failed: " . mysqli_error($conn);
            mysqli_stmt_close($stmt);
        }
    }
}

// 4. Fetch Current User Details to Populate Form
$stmt = mysqli_prepare($conn, "SELECT id, first_name, last_name, email, role, cash_balance FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Redirect back if user ID doesn't exist
if (!$user) {
    header("Location: users.php");
    exit();
}

// 5. Render Shared Header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Edit User #<?= $user['id'] ?></h4>
                    <a href="users.php" class="btn btn-dark btn-sm">&larr; Back to Users</a>
                </div>
                <div class="card-body p-4">

                    <!-- Error Messages -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="edit_user.php?id=<?= $user['id'] ?>" method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?= htmlspecialchars($user['first_name']) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?= htmlspecialchars($user['last_name']) ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">
                                New Password <small class="text-muted">(Leave blank to keep current password)</small>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password if changing">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="role" class="form-label">Role</label>
                                <select class="form-select" id="role" name="role">
                                    <option value="customer" <?= ($user['role'] === 'customer') ? 'selected' : '' ?>>Customer</option>
                                    <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label for="cash_balance" class="form-label">Cash Balance (₱)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold text-success">₱</span>
                                    <input type="number" step="0.01" min="0" class="form-control" id="cash_balance" name="cash_balance" 
                                           value="<?= htmlspecialchars(number_format((float)($user['cash_balance'] ?? 0), 2, '.', '')) ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="users.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-warning">Update User</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 6. Render Shared Footer
require_once __DIR__ . '/../includes/footer.php';
?>