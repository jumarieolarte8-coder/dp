<?php
// 1. Session & Auth Guards
session_start();

require_once __DIR__ . "/../includes/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// 2. Fetch Users
$sql = "SELECT * FROM users ORDER BY id ASC";
$result = mysqli_query($conn, $sql);

// 3. Render Shared Header
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Users</h2>

        <a href="add_user.php" class="btn btn-success">
         Add User
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Cash Balance (₱)</th>
                    <th>Created At</th>
                    <th width="180">Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <?php 
                        // Normalize role and fallback to 'customer' if empty
                        $role = !empty($row['role']) ? strtolower($row['role']) : 'customer'; 
                        $cashBalance = (float)($row['cash_balance'] ?? 0.00);
                    ?>
                    <tr>
                        <td><?= $row['id']; ?></td>
                        <td><?= htmlspecialchars($row['first_name']); ?></td>
                        <td><?= htmlspecialchars($row['last_name']); ?></td>
                        <td><?= htmlspecialchars($row['email']); ?></td>
                        <td>
                            <span class="badge <?= ($role === 'admin') ? 'bg-danger' : 'bg-primary'; ?>">
                                <?= ucfirst(htmlspecialchars($role)); ?>
                            </span>
                        </td>
                        <td class="fw-bold text-success">
                            ₱<?= number_format($cashBalance, 2); ?>
                        </td>
                        <td><?= htmlspecialchars($row['created_at'] ?? 'N/A'); ?></td>
                        <td>
                            <a href="edit_user.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-sm">
                                Edit
                            </a>
                            <a href="delete_user.php?id=<?= $row['id']; ?>"
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Are you sure you want to delete this user?');">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        No users found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a href="dashboard.php" class="btn btn-secondary mt-3">
     Back to Dashboard
    </a>

</div>

<?php
// 4. Render Shared Footer
require_once __DIR__ . '/../includes/footer.php';
?>