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

$currentAdminId = (int)$_SESSION['user_id'];

// 2. Validate Target User ID
$targetId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?? filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$targetId) {
    header("Location: users.php");
    exit();
}

// 3. Prevent Self-Deletion
if ($targetId === $currentAdminId) {
    header("Location: users.php?error=self_delete");
    exit();
}

$error = '';

// 4. Handle Deletion Confirmation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $stmtDel = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");

    if ($stmtDel) {
        mysqli_stmt_bind_param($stmtDel, "i", $targetId);
        if (mysqli_stmt_execute($stmtDel)) {
            mysqli_stmt_close($stmtDel);
            header("Location: users.php?msg=deleted");
            exit();
        } else {
            $error = "Failed to delete user: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmtDel);
    } else {
        $error = "Database error: " . mysqli_error($conn);
    }
}

// 5. Fetch Target User Information for Display
$stmtFetch = mysqli_prepare($conn, "SELECT id, first_name, last_name, email, role, cash_balance FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmtFetch, "i", $targetId);
mysqli_stmt_execute($stmtFetch);
$userToDelete = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtFetch));
mysqli_stmt_close($stmtFetch);

if (!$userToDelete) {
    header("Location: users.php");
    exit();
}

// 6. Render Shared Header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 border-top border-4 border-danger">
                <div class="card-body p-4 text-center">
                    
                    <div class="text-danger mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="bi bi-exclamation-triangle-fill" viewBox="0 0 16 16">
                          <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                        </svg>
                    </div>

                    <h1 class="h4 fw-bold text-dark mb-2">Confirm Account Deletion</h1>
                    <p class="text-muted small mb-4">Are you sure you want to permanently delete this user? This action cannot be undone.</p>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger py-2 small mb-3"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <!-- Target Details Box -->
                    <div class="bg-light p-3 rounded text-start mb-4 border">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">User ID:</span>
                            <span class="fw-bold small">#<?= $userToDelete['id'] ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Name:</span>
                            <span class="fw-bold small"><?= htmlspecialchars($userToDelete['first_name'] . ' ' . $userToDelete['last_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Email:</span>
                            <span class="fw-bold small"><?= htmlspecialchars($userToDelete['email']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Role:</span>
                            <span class="badge <?= (strtolower($userToDelete['role']) === 'admin') ? 'bg-danger' : 'bg-primary'; ?>">
                                <?= strtoupper(htmlspecialchars($userToDelete['role'])) ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted small">Cash Balance:</span>
                            <span class="fw-bold text-success small">₱<?= number_format((float)($userToDelete['cash_balance'] ?? 0), 2) ?></span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <form action="delete_user.php?id=<?= $userToDelete['id'] ?>" method="POST" class="d-flex gap-2">
                        <input type="hidden" name="id" value="<?= $userToDelete['id'] ?>">
                        <a href="users.php" class="btn btn-outline-secondary w-50 py-2">Cancel</a>
                        <button type="submit" name="confirm_delete" class="btn btn-danger w-50 py-2">Delete User</button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 7. Render Shared Footer
require_once __DIR__ . '/../includes/footer.php';
?>