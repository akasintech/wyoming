<?php
// admin/llc-management.php
// Admin page for reviewing LLC submissions (approve/reject)
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../admin/admin-functions.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LLC Management</title>
    <link rel="stylesheet" href="admin.css">
    <script src="../assets/js/admin-llc.js" defer></script>
</head>

<body class="admin-body">
    <header class="admin-header">
        <h1>LLC Management</h1>
        <button class="logout-btn" onclick="window.location.href='../login.html'">Logout</button>
    </header>
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <main class="admin-main">
        <section>
            <table class="table" id="llc-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User Email</th>
                        <th>Status</th>
                        <th>Submitted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Rows will be injected via AJAX -->
                </tbody>
            </table>
        </section>
    </main>
    <!-- Rejection modal -->
    <div class="modal" id="reject-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Reject LLC</h2>
                <button class="modal-close" onclick="closeRejectModal()">&times;</button>
            </div>
            <form id="reject-form">
                <input type="hidden" name="llc_id" id="reject-llc-id">
                <label for="reason">Optional rejection reason:</label>
                <textarea name="reason" id="reason" placeholder="Enter reason (optional)"></textarea>
                <button type="submit" class="btn btn-danger">Send Rejection</button>
            </form>
        </div>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>

</html>
?>