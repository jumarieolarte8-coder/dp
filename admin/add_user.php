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

$errors      = [];
$firstName   = '';
$lastName    = '';
$email       = '';
$role        = 'customer'; // Defaulting to customer per your system layout
$cashBalance = 0.00;

// 2. Handle Form Submission (INSERT)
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
        $errors[] = "Please provide a valid initial cash balance.";
    }

    // Basic Validation
    if (empty($firstName)) { $errors[] = "First name is required."; }
    if (empty($lastName))  { $errors[] = "Last name is required."; }
    if (empty($email))     { $errors[] = "Email address is required."; }
    if (empty($password))  { $errors[] = "Password is required."; }

    if (empty($errors)) {
        // Check if email already exists
        $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($checkStmt, "s", $email);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_store_result($checkStmt);

        if (mysqli_stmt_num_rows($checkStmt) > 0) {
            $errors[] = "An account with this email address already exists.";
            mysqli_stmt_close($checkStmt);
        } else {
            mysqli_stmt_close($checkStmt);

            // Hash password securely
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user including cash_balance
            $insertStmt = mysqli_prepare($conn, "INSERT INTO users (first_name, last_name, email, password, role, cash_balance) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($insertStmt, "sssssd", $firstName, $lastName, $email, $hashedPassword, $role, $cashBalance);

            if (mysqli_stmt_execute($insertStmt)) {
                mysqli_stmt_close($insertStmt);
                header("Location: users.php?msg=added");
                exit();
            } else {
                $errors[] = "Database insertion failed: " . mysqli_error($conn);
                mysqli_stmt_close($insertStmt);
            }
        }
    }
}

// 3. Render Shared Header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow border-0">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-3">
                    <h4 class="mb-0 h5 fw-bold">+ Add New User Account</h4>
                    <a href="users.php" class="btn btn-light btn-sm text-success fw-semibold">&larr; Back to Users</a>
                </div>
                <div class="card-body p-4">

                    <!-- Error Messages -->
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="add_user.php" method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="first_name" class="form-label fw-semibold">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                       value="<?= htmlspecialchars($firstName) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="last_name" class="form-label fw-semibold">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                       value="<?= htmlspecialchars($lastName) ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= htmlspecialchars($email) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="role" class="form-label fw-semibold">Role</label>
                                <select class="form-select" id="role" name="role">
                                    <option value="customer" <?= ($role === 'customer') ? 'selected' : '' ?>>Customer</option>
                                    <option value="admin" <?= ($role === 'admin') ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label for="cash_balance" class="form-label fw-semibold">Initial Cash Deposit (₱)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold text-success">₱</span>
                                    <input type="number" step="0.01" min="0" class="form-control" id="cash_balance" name="cash_balance" 
                                           value="<?= htmlspecialchars(number_format((float)$cashBalance, 2, '.', '')) ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                            <a href="users.php" class="btn btn-outline-secondary px-4">Cancel</a>
                            <button type="submit" class="btn btn-success px-4">Create User</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 4. Render Shared Footer
require_once __DIR__ . '/../includes/footer.php';
?>