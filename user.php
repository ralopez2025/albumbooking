<?php
session_start();
require 'config.php';

// ✅ Optional: Only allow admin to view this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// ✅ Fetch all users
$result = $conn->query("
    SELECT id, name, email, contact, Sname AS studio_name, address
    FROM users
    ORDER BY id ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Users</title>
    <link rel="stylesheet" href="users.css"> <!-- External CSS -->
</head>
<body>
    <div class="container">
        <h2>👤 Registered Users</h2>
        <a href="admin.php" class="back-btn">⬅ Back to Dashboard</a>

        <table class="users-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Studio</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['contact'] ?? "-"); ?></td>
                            <td><?php echo htmlspecialchars($row['studio_name'] ?? "-"); ?></td>
                            <td><?php echo htmlspecialchars($row['address'] ?? "-"); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
