<?php
session_start();

// Protect the admin page
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: AdminLogin.php");
    exit();
}

require_once "db_connect.php";

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION["csrf_token"];
$success = "";
$error = "";

// Handle message actions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $postedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrfToken, $postedToken)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {
        $action = $_POST["action"] ?? "";
        $messageId = filter_var($_POST["message_id"] ?? "", FILTER_VALIDATE_INT);

        if (!$messageId || $messageId < 1) {
            $error = "Invalid message ID.";
        } elseif ($action === "mark_read") {
            $stmt = $conn->prepare(
                "UPDATE contact_messages SET status = 'Read' WHERE message_id = ?"
            );
            if ($stmt) {
                $stmt->bind_param("i", $messageId);
                if ($stmt->execute()) {
                    $success = "Message marked as read.";
                } else {
                    $error = "Unable to update the message.";
                }
                $stmt->close();
            } else {
                $error = "Unable to prepare the update request.";
            }
        } elseif ($action === "delete") {
            $stmt = $conn->prepare(
                "DELETE FROM contact_messages WHERE message_id = ?"
            );
            if ($stmt) {
                $stmt->bind_param("i", $messageId);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $success = "Message deleted successfully.";
                } else {
                    $error = "Message could not be deleted.";
                }
                $stmt->close();
            } else {
                $error = "Unable to prepare the delete request.";
            }
        } else {
            $error = "Invalid action.";
        }
    }
}

// Search messages
$search = trim($_GET["search"] ?? "");
if ($search !== "") {
    $searchPattern = "%" . $search . "%";
    $stmt = $conn->prepare(
        "SELECT * FROM contact_messages
         WHERE full_name LIKE ? OR email LIKE ?
         ORDER BY submitted_at DESC"
    );
    $stmt->bind_param("ss", $searchPattern, $searchPattern);
} else {
    $stmt = $conn->prepare(
        "SELECT * FROM contact_messages ORDER BY submitted_at DESC"
    );
}
$stmt->execute();
$result = $stmt->get_result();

// Dashboard counts
$totalResult = $conn->query("SELECT COUNT(*) AS total FROM contact_messages");
$totalMessages = (int)$totalResult->fetch_assoc()["total"];

$newResult = $conn->query(
    "SELECT COUNT(*) AS total FROM contact_messages WHERE status = 'New'"
);
$newMessages = (int)$newResult->fetch_assoc()["total"];

$readResult = $conn->query(
    "SELECT COUNT(*) AS total FROM contact_messages WHERE status = 'Read'"
);
$readMessages = (int)$readResult->fetch_assoc()["total"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Messages | DanceHub Admin</title>
    <link rel="stylesheet" href="Style.css?v=5">

    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #F8F5FC;
            color: #241438;
        }
        .admin-layout { display: flex; min-height: 100vh; }

        /* Shared DanceHub admin sidebar theme - matches ViewBookings.php */
        .admin-sidebar, .sidebar {
            width: 260px;
            min-height: 100vh;
            background: linear-gradient(180deg, #170D2B 0%, #241438 52%, #382052 100%);
            color: #F8F5FC;
            padding: 30px 20px;
            flex: 0 0 260px;
            display: flex;
            flex-direction: column;
        }
        .admin-logo {
            text-align: center;
            padding-bottom: 27px;
            margin-bottom: 25px;
            border-bottom: 1px solid rgba(232,221,245,.16);
        }
        .logo-icon {
            width: 62px;
            height: 62px;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
            background: linear-gradient(135deg, #70469B, #9B6BCB, #D779AC);
            color: white;
            font-size: 30px;
            box-shadow: 0 8px 22px rgba(215,121,172,.25);
        }
        .admin-logo h2 {
            color: #F8F5FC;
            font-size: 25px;
            letter-spacing: 1px;
            margin: 0 0 6px;
        }
        .admin-logo p {
            color: #C5A5E8;
            font-size: 10px;
            letter-spacing: 3px;
            margin: 0;
        }
        .sidebar-title {
            color: #A991C2;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 2px;
            margin: 13px 12px 13px;
        }
        .sidebar-link, .nav-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            margin: 0 0 8px;
            border: 1px solid transparent;
            border-radius: 11px;
            color: #E8DDF5;
            text-decoration: none;
            font-size: 14px;
            transition: all .25s ease;
        }
        .sidebar-link span, .nav-link span {
            min-width: 25px;
            text-align: center;
            font-size: 19px;
        }
        .sidebar-link:hover, .nav-link:hover {
            background: rgba(155,107,203,.18);
            border-color: rgba(197,165,232,.22);
            color: white;
            transform: translateX(4px);
        }
        .sidebar-link.active, .nav-link.active {
            background: linear-gradient(100deg, #70469B, #9B6BCB, #D779AC);
            color: white;
            box-shadow: 0 6px 18px rgba(112,70,155,.30);
        }
        .sidebar-bottom { margin-top: auto; padding-top: 28px; }
        .sidebar-note {
            text-align: center;
            padding: 17px 10px;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(232,221,245,.14);
            border-radius: 13px;
            color: #E8DDF5;
            font-size: 12px;
            line-height: 1.8;
        }
        .sidebar-note small { color: #BFA8D5; font-size: 10px; }
        .sidebar-decoration { color: #E9A6C8; font-size: 23px; }

        /* Main content */
        .main-content { flex: 1; min-width: 0; padding: 30px; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        .topbar h1 { color: #382052; margin: 0; font-size: 27px; }
        .topbar p { color: #806C91; margin: 7px 0 0; }
        .admin-profile {
            background: white;
            padding: 12px 18px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(56,32,82,.07);
            color: #70469B;
            font-weight: bold;
            font-size: 14px;
        }

        /* Statistics */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stats-card {
            background: white;
            padding: 23px;
            border-radius: 18px;
            box-shadow: 0 7px 22px rgba(56,32,82,.06);
            border: 1px solid #EEE5F5;
        }
        .stats-icon { font-size: 28px; margin-bottom: 12px; }
        .stats-card h2 { font-size: 28px; margin: 0; color: #382052; }
        .stats-card p { color: #806C91; margin: 8px 0 0; font-size: 14px; }

        /* Messages panel and search */
        .panel {
            background: white;
            padding: 25px;
            border-radius: 18px;
            box-shadow: 0 7px 22px rgba(56,32,82,.06);
            border: 1px solid #EEE5F5;
        }
        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .panel-header h2 { color: #382052; margin: 0; font-size: 21px; }
        .search-form { display: flex; gap: 10px; flex-wrap: wrap; }
        .search-form input {
            padding: 12px 15px;
            border: 1px solid #E3D7EF;
            border-radius: 10px;
            outline: none;
            min-width: 220px;
            font-size: 14px;
        }
        .search-form input:focus { border-color: #9B6BCB; box-shadow: 0 0 0 3px rgba(155,107,203,.12); }
        .search-btn {
            background: #70469B;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            cursor: pointer;
        }
        .clear-btn {
            display: inline-flex;
            align-items: center;
            padding: 12px 16px;
            background: #F1EAF8;
            color: #70469B;
            text-decoration: none;
            border-radius: 10px;
            font-size: 13px;
        }
        .alert { padding: 14px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #E8F8EE; color: #207A45; }
        .alert-error { background: #FCEBEC; color: #B42332; }

        /* Table */
        .table-wrapper { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 850px; }
        th {
            background: #F5EFFB;
            color: #382052;
            text-align: left;
            padding: 15px;
            font-size: 13px;
        }
        td { padding: 15px; border-bottom: 1px solid #F0E9F5; font-size: 13px; vertical-align: middle; }
        tr:hover td { background: #FCFAFE; }
        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-new { background: #FFF2D9; color: #A66A00; }
        .status-read { background: #E3F6E9; color: #267A43; }
        .action-form { display: flex; gap: 7px; flex-wrap: wrap; }
        .action-btn {
            border: none;
            padding: 8px 11px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }
        .read-btn { background: #E8DDF5; color: #70469B; }
        .delete-btn { background: #FCEBEC; color: #C03945; }
        .message-text { max-width: 240px; white-space: normal; overflow-wrap: anywhere; line-height: 1.5; }
        .empty-message { text-align: center; padding: 40px; color: #806C91; }

        /* Shared DanceHub administration footer - matches ViewBookings.php */
        .footer {
            margin-top: 34px;
            padding: 22px 18px;
            text-align: center;
            background: linear-gradient(100deg, #241438, #382052, #70469B);
            color: #E8DDF5;
            border: 1px solid rgba(155,107,203,.15);
            border-radius: 14px;
            font-size: 12px;
            line-height: 1.9;
            box-shadow: 0 6px 18px rgba(56,32,82,.12);
        }
        .footer span { color: #E9A6C8 !important; font-weight: bold; letter-spacing: 1px; }

        @media (max-width: 850px) {
            .admin-sidebar, .sidebar { width: 100%; min-height: auto; flex: 0 0 auto; }
            .admin-layout { flex-direction: column; }
            .sidebar-bottom { margin-top: 12px; padding-top: 12px; }
            .stats-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .main-content { padding: 18px; }
            .panel { padding: 17px; }
            .topbar h1 { font-size: 23px; }
            .search-form { width: 100%; }
            .search-form input { min-width: 0; flex: 1; width: 100%; }
        }
    </style>
</head>
<body>
<div class="admin-layout">

    <!-- SIDEBAR: shared design used in ViewBookings.php -->
    <aside class="admin-sidebar">
        <div class="admin-logo">
            <div class="logo-icon">💃</div>
            <h2>DanceHub</h2>
            <p>ADMIN PORTAL</p>
        </div>

        <p class="sidebar-title">MAIN MENU</p>
        <a href="ViewBookings.php#overview" class="sidebar-link">
            <span>📊</span> Dashboard
        </a>
        <a href="ViewBookings.php#bookings" class="sidebar-link">
            <span>📅</span> Manage Bookings
        </a>
        <a href="ManageTeachers.php" class="sidebar-link">
            <span>👩‍🏫</span> Manage Teachers
        </a>
        <a href="ManageDanceStyles.php" class="sidebar-link">
            <span>💃</span> Dance Styles
        </a>
        <a href="ManageMessages.php" class="sidebar-link active">
            <span>💌</span> Contact Messages
        </a>

        <p class="sidebar-title">ACCOUNT</p>
        <a href="Index.html" class="sidebar-link">
            <span>🌐</span> Main Website
        </a>
        <a href="AdminLogout.php" class="sidebar-link">
            <span>🚪</span> Logout
        </a>

        <div class="sidebar-bottom">
            <div class="sidebar-note">
                <div class="sidebar-decoration">✦</div>
                Dance • Create • Inspire
                <br>
                <small>DanceHub Administration</small>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="topbar">
            <div>
                <h1>Contact Messages 💌</h1>
                <p>Manage messages received from DanceHub visitors.</p>
            </div>
            <div class="admin-profile">
                👤 <?php echo e($_SESSION["admin_username"] ?? "Admin"); ?>
            </div>
        </div>

        <?php if ($success !== ""): ?>
            <div class="alert alert-success">💜 <?php echo e($success); ?></div>
        <?php endif; ?>
        <?php if ($error !== ""): ?>
            <div class="alert alert-error">⚠️ <?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stats-card">
                <div class="stats-icon">💌</div>
                <h2><?php echo $totalMessages; ?></h2>
                <p>Total Messages</p>
            </div>
            <div class="stats-card">
                <div class="stats-icon">📩</div>
                <h2><?php echo $newMessages; ?></h2>
                <p>New Messages</p>
            </div>
            <div class="stats-card">
                <div class="stats-icon">📖</div>
                <h2><?php echo $readMessages; ?></h2>
                <p>Read Messages</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>Customer Messages</h2>
                <form method="GET" action="ManageMessages.php" class="search-form">
                    <input
                        type="search"
                        name="search"
                        placeholder="Search name or email..."
                        value="<?php echo e($search); ?>"
                        aria-label="Search messages by customer name or email"
                    >
                    <button type="submit" class="search-btn">🔍 Search</button>
                    <a href="ManageMessages.php" class="clear-btn">Clear</a>
                </form>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo (int)$row["message_id"]; ?></td>
                                <td><strong><?php echo e($row["full_name"]); ?></strong></td>
                                <td><?php echo e($row["email"]); ?></td>
                                <td><div class="message-text"><?php echo nl2br(e($row["message"])); ?></div></td>
                                <td><?php echo e($row["submitted_at"]); ?></td>
                                <td>
                                    <?php if ($row["status"] === "Read"): ?>
                                        <span class="status status-read">✓ Read</span>
                                    <?php else: ?>
                                        <span class="status status-new">● New</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-form">
                                        <?php if ($row["status"] !== "Read"): ?>
                                            <form method="POST" action="ManageMessages.php<?php echo $search !== "" ? "?search=" . rawurlencode($search) : ""; ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <input type="hidden" name="message_id" value="<?php echo (int)$row["message_id"]; ?>">
                                                <input type="hidden" name="action" value="mark_read">
                                                <button type="submit" class="action-btn read-btn">✓ Mark Read</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="ManageMessages.php<?php echo $search !== "" ? "?search=" . rawurlencode($search) : ""; ?>"
                                              onsubmit="return confirm('Are you sure you want to delete this message?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <input type="hidden" name="message_id" value="<?php echo (int)$row["message_id"]; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="action-btn delete-btn">🗑 Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-message">💌 No contact messages found.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Footer: same purple gradient footer as ViewBookings.php -->
        <div class="footer">
            <strong>DanceHub Administration</strong>
            <br>
            <span>✦ Dance • Create • Inspire ✦</span>
            <br>
            <small>© 2026 DanceHub. All rights reserved.</small>
        </div>
    </main>
</div>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>
