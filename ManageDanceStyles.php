
<?php
session_start();

require_once "db_connect.php";

// Protect the admin page
if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: AdminLogin.php");
    exit();
}

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } else {

        $action = $_POST["action"] ?? "";

        
        // ADD DANCE STYLE
if ($action === "add") {

    $style_name = trim($_POST["style_name"] ?? "");
    $origin = trim($_POST["origin"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $difficulty = $_POST["difficulty_level"] ?? "";

    $image = "";

    $allowed_levels = ["Beginner", "Intermediate", "Advanced"];

    if (
        $style_name === "" ||
        !in_array($difficulty, $allowed_levels, true)
    ) {
        $error = "Please enter a dance style name and select a valid difficulty level.";

    } elseif (
        strlen($style_name) > 100 ||
        strlen($origin) > 150
    ) {
        $error = "The dance style name or origin is too long.";

    } elseif (
        !isset($_FILES["image"]) ||
        $_FILES["image"]["error"] !== UPLOAD_ERR_OK
    ) {
        $error = "Please select a dance style image.";

    } else {

        $uploadDir = __DIR__ . "/DanceImages/";

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        $fileType = mime_content_type($_FILES["image"]["tmp_name"]);

        if (!isset($allowedTypes[$fileType])) {

            $error = "Only JPG, PNG and WEBP images are allowed.";

        } elseif ($_FILES["image"]["size"] > 5 * 1024 * 1024) {

            $error = "Image size must be less than 5 MB.";

        } else {

            $extension = $allowedTypes[$fileType];

            $image = "dance_" . bin2hex(random_bytes(8)) . "." . $extension;

            if (!move_uploaded_file(
                $_FILES["image"]["tmp_name"],
                $uploadDir . $image
            )) {

                $error = "Unable to upload the dance style image.";

            } else {

                $stmt = $conn->prepare(
                    "INSERT INTO dance_styles
                    (style_name, origin, description, difficulty_level, image)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssss",
                    $style_name,
                    $origin,
                    $description,
                    $difficulty,
                    $image
                );

                if ($stmt->execute()) {

                    header("Location: ManageDanceStyles.php?added=1");
                    exit();

                } else {

                    unlink($uploadDir . $image);

                    if ($stmt->errno === 1062) {
                        $error = "This dance style already exists.";
                    } else {
                        $error = "Unable to add the dance style.";
                    }
                }

                $stmt->close();
            }
        }
    }
}

        // EDIT DANCE STYLE
elseif ($action === "edit") {

    $style_id = (int)($_POST["style_id"] ?? 0);

    $style_name = trim($_POST["style_name"] ?? "");
    $origin = trim($_POST["origin"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $difficulty = $_POST["difficulty_level"] ?? "";
    $status = $_POST["status"] ?? "";

    $allowed_levels = ["Beginner", "Intermediate", "Advanced"];
    $allowed_statuses = ["Active", "Inactive"];

    $uploadDir = __DIR__ . "/DanceImages/";

    // Get the existing image
    $existingStmt = $conn->prepare(
        "SELECT image FROM dance_styles WHERE style_id = ?"
    );

    $existingStmt->bind_param("i", $style_id);
    $existingStmt->execute();

    $existingResult = $existingStmt->get_result();
    $existingStyle = $existingResult->fetch_assoc();

    $existingStmt->close();

    if (
        $style_id < 1 ||
        !$existingStyle ||
        $style_name === "" ||
        !in_array($difficulty, $allowed_levels, true) ||
        !in_array($status, $allowed_statuses, true)
    ) {

        $error = "Please enter valid dance style information.";

    } elseif (
        strlen($style_name) > 100 ||
        strlen($origin) > 150
    ) {

        $error = "One or more fields exceed the allowed length.";

    } else {

        // Keep the existing image by default
        $image = $existingStyle["image"];
        $newImage = "";

        // Check whether a replacement image was selected
        if (
            isset($_FILES["image"]) &&
            $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {

                $error = "There was a problem uploading the image.";

            } else {

                $fileSize = $_FILES["image"]["size"];
                $tmpFile = $_FILES["image"]["tmp_name"];

                $allowedTypes = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $fileType = $fileInfo->file($tmpFile);

                if (!isset($allowedTypes[$fileType])) {

                    $error = "Only JPG, PNG and WEBP images are allowed.";

                } elseif ($fileSize > 5 * 1024 * 1024) {

                    $error = "Image size must be less than 5 MB.";

                } else {

                    $extension = $allowedTypes[$fileType];

                    $newImage = "dance_" . bin2hex(random_bytes(8)) . "." . $extension;

                    if (move_uploaded_file($tmpFile, $uploadDir . $newImage)) {

                        $image = $newImage;

                    } else {

                        $error = "Unable to upload the replacement image.";
                    }
                }
            }
        }

        // Update database if there are no errors
        if ($error === "") {

            $stmt = $conn->prepare(
                "UPDATE dance_styles
                 SET style_name = ?,
                     origin = ?,
                     description = ?,
                     difficulty_level = ?,
                     image = ?,
                     status = ?
                 WHERE style_id = ?"
            );

            $stmt->bind_param(
                "ssssssi",
                $style_name,
                $origin,
                $description,
                $difficulty,
                $image,
                $status,
                $style_id
            );

            if ($stmt->execute()) {

                // Delete the previous uploaded image after successful update
                if (
                    $newImage !== "" &&
                    !empty($existingStyle["image"])
                ) {

                    $oldImage = basename($existingStyle["image"]);
                    $oldImagePath = $uploadDir . $oldImage;

                    if (is_file($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }

                $stmt->close();

                header("Location: ManageDanceStyles.php?edited=1");
                exit();

            } else {

                // Remove newly uploaded image if database update fails
                if ($newImage !== "" && is_file($uploadDir . $newImage)) {
                    unlink($uploadDir . $newImage);
                }

                if ($stmt->errno === 1062) {
                    $error = "Another dance style already uses this name.";
                } else {
                    $error = "Unable to edit the dance style.";
                }

                $stmt->close();
            }
        }
    }
}

        // DELETE DANCE STYLE
        elseif ($action === "delete") {

            $style_id = (int)($_POST["style_id"] ?? 0);

            if ($style_id > 0) {

                $stmt = $conn->prepare(
                    "DELETE FROM dance_styles WHERE style_id = ?"
                );

                $stmt->bind_param("i", $style_id);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    header("Location: ManageDanceStyles.php?deleted=1");
                    exit();
                } else {
                    $error = "Unable to delete this dance style.";
                }

                $stmt->close();
            }
        }

        // CHANGE STATUS
        elseif ($action === "status") {

            $style_id = (int)($_POST["style_id"] ?? 0);
            $new_status = $_POST["new_status"] ?? "";

            if ($style_id > 0 && in_array($new_status, ["Active", "Inactive"], true)) {

                $stmt = $conn->prepare(
                    "UPDATE dance_styles SET status = ? WHERE style_id = ?"
                );

                $stmt->bind_param("si", $new_status, $style_id);

                if ($stmt->execute()) {
                    header("Location: ManageDanceStyles.php?updated=1");
                    exit();
                } else {
                    $error = "Unable to update the dance style.";
                }

                $stmt->close();
            }
        }
    }
}

// Success messages
if (isset($_GET["added"])) {
    $message = "Dance style added successfully!";
    } elseif (isset($_GET["edited"])) {
    $message = "Dance style updated successfully!";
} elseif (isset($_GET["deleted"])) {
    $message = "Dance style deleted successfully!";
} elseif (isset($_GET["updated"])) {
    $message = "Dance style status updated successfully!";
}

// Search
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $search_value = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT * FROM dance_styles
         WHERE style_name LIKE ? OR origin LIKE ?
         ORDER BY style_id DESC"
    );

    $stmt->bind_param("ss", $search_value, $search_value);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT * FROM dance_styles ORDER BY style_id DESC"
    );
}



// GET SELECTED DANCE STYLE FOR EDITING
$editStyle = null;

if (isset($_GET["edit"])) {

    $edit_id = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

    if ($edit_id && $edit_id > 0) {

        $editStmt = $conn->prepare(
            "SELECT * FROM dance_styles WHERE style_id = ? LIMIT 1"
        );

        $editStmt->bind_param("i", $edit_id);
        $editStmt->execute();

        $editResult = $editStmt->get_result();
        $editStyle = $editResult->fetch_assoc();

        $editStmt->close();
    }
}

// Dashboard counts
$total_result = $conn->query("SELECT COUNT(*) AS total FROM dance_styles");
$total_styles = $total_result->fetch_assoc()["total"];

$active_result = $conn->query(
    "SELECT COUNT(*) AS total FROM dance_styles WHERE status = 'Active'"
);
$active_styles = $active_result->fetch_assoc()["total"];

$inactive_result = $conn->query(
    "SELECT COUNT(*) AS total FROM dance_styles WHERE status = 'Inactive'"
);
$inactive_styles = $inactive_result->fetch_assoc()["total"];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Dance Styles | DanceHub</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #F8F5FC;
    color: #241438;
}

.admin-layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 260px;
    background: linear-gradient(180deg, #170D2B, #382052);
    color: white;
    padding: 28px 18px;
    flex-shrink: 0;
}

.sidebar-logo {
    text-align: center;
    margin-bottom: 40px;
}

.sidebar-logo h2 {
    color: #E9A6C8;
    font-size: 25px;
}

.sidebar-logo p {
    color: #C5A5E8;
    font-size: 12px;
    margin-top: 7px;
}

.sidebar-title {
    color: #C5A5E8;
    font-size: 11px;
    letter-spacing: 2px;
    margin: 25px 12px 12px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    margin-bottom: 8px;
    color: #E8DDF5;
    text-decoration: none;
    border-radius: 10px;
    font-size: 14px;
    line-height: 1.3;
    transition: 0.3s;
}

.nav-link:hover,
.nav-link.active {
    background: #70469B;
    color: white;
}

.nav-icon {
    min-width: 25px;
    text-align: center;
    font-size: 19px;
    flex-shrink: 0;
}

/* MAIN CONTENT */

.main-content {
    flex: 1;
    padding: 30px;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.topbar h1 {
    color: #382052;
    font-size: 27px;
}

.admin-profile {
    background: white;
    padding: 11px 18px;
    border-radius: 25px;
    box-shadow: 0 4px 12px rgba(45,20,65,0.07);
    color: #70469B;
    font-size: 14px;
}

/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 5px 18px rgba(45,20,65,0.06);
    border-left: 5px solid #9B6BCB;
}

.stat-card span {
    font-size: 25px;
}

.stat-card p {
    color: #756783;
    margin-top: 12px;
    font-size: 14px;
}

.stat-card h2 {
    color: #382052;
    margin-top: 8px;
    font-size: 27px;
}

/* MESSAGES */

.success-message,
.error-message {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success-message {
    background: #E4F6E9;
    color: #236B38;
}

.error-message {
    background: #FCE8EA;
    color: #A52B3B;
}

/* ADD FORM */

.content-card {
    background: white;
    border-radius: 17px;
    padding: 25px;
    margin-bottom: 28px;
    box-shadow: 0 5px 18px rgba(45,20,65,0.06);
}

.content-card h2 {
    color: #382052;
    margin-bottom: 20px;
    font-size: 21px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 13px;
    font-weight: bold;
    color: #59456B;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 12px;
    border: 1px solid #DCCCEB;
    border-radius: 9px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    outline: none;
    background: #FCFAFE;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #9B6BCB;
    box-shadow: 0 0 0 3px rgba(155,107,203,0.12);
}

.form-group textarea {
    resize: vertical;
    min-height: 95px;
}

.primary-btn {
    background: linear-gradient(120deg, #70469B, #9B6BCB);
    color: white;
    padding: 12px 23px;
    border: none;
    border-radius: 9px;
    cursor: pointer;
    font-weight: bold;
    margin-top: 20px;
    transition: 0.3s;
}

.primary-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 12px rgba(112,70,155,0.25);
}

/* SEARCH */

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
}

.search-form input {
    flex: 1;
    min-width: 0;
    padding: 12px;
    border: 1px solid #DCCCEB;
    border-radius: 9px;
    outline: none;
}

.search-form button {
    background: #382052;
    color: white;
    padding: 11px 20px;
    border: none;
    border-radius: 9px;
    cursor: pointer;
}

.search-form a {
    display: flex;
    align-items: center;
    color: #70469B;
    text-decoration: none;
    font-size: 13px;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #F0E6FA;
    color: #382052;
    padding: 14px 12px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 14px 12px;
    border-bottom: 1px solid #EEE7F4;
    font-size: 13px;
    color: #59456B;
    vertical-align: middle;
}

tr:hover td {
    background: #FCFAFE;
}

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.status.active {
    background: #E4F6E9;
    color: #236B38;
}

.status.inactive {
    background: #FCE8EA;
    color: #A52B3B;
}

.action-form {
    display: inline-block;
    margin: 3px;
}

.action-btn {
    border: none;
    padding: 7px 10px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 12px;
}

.toggle-btn {
    background: #F0E6FA;
    color: #70469B;
}

.delete-btn {
    background: #FCE8EA;
    color: #A52B3B;
}

.empty-message {
    text-align: center;
    padding: 30px;
    color: #756783;
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .sidebar {
        width: 210px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 650px) {
    .admin-layout {
        display: block;
    }

    .sidebar {
        width: 100%;
    }

    .main-content {
        padding: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full-width {
        grid-column: auto;
    }
}


/* =============================================
   SIDEBAR AND FOOTER - SAME DESIGN AS VIEWBOOKINGS
============================================= */
.admin-sidebar,
.sidebar {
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

.sidebar-link,
.nav-link {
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
    line-height: 1.3;
    transition: all .25s ease;
}

.sidebar-link span,
.nav-link span {
    min-width: 25px;
    text-align: center;
    font-size: 19px;
}

.sidebar-link:hover,
.nav-link:hover {
    background: rgba(155,107,203,.18);
    border-color: rgba(197,165,232,.22);
    color: white;
    transform: translateX(4px);
}

.sidebar-link.active,
.nav-link.active {
    background: linear-gradient(100deg, #70469B, #9B6BCB, #D779AC);
    color: white;
    box-shadow: 0 6px 18px rgba(112,70,155,.30);
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 28px;
}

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

.sidebar-note small {
    color: #BFA8D5;
    font-size: 10px;
}

.sidebar-decoration {
    color: #E9A6C8;
    font-size: 23px;
}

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

.footer span {
    color: #E9A6C8 !important;
    font-weight: bold;
    letter-spacing: 1px;
}

@media (max-width: 850px) {
    .admin-layout {
        flex-direction: column;
    }

    .admin-sidebar,
    .sidebar {
        width: 100%;
        min-height: auto;
        flex: 0 0 auto;
    }

    .sidebar-bottom {
        margin-top: 12px;
        padding-top: 12px;
    }
}


/* IMAGE PREVIEW */

.image-preview-box {
    width: 100%;
    max-width: 260px;
    height: 160px;
    margin-top: 10px;
    border: 2px dashed #C5A5E8;
    border-radius: 14px;
    background: linear-gradient(135deg, #F8F5FC, #E8DDF5);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    overflow: hidden;
    position: relative;
    color: #70469B;
    font-size: 13px;
    text-align: center;
    padding: 12px;
}

.image-preview-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 10px;
    display: none;
}

.image-preview-box span {
    line-height: 1.6;
}

/* EDIT AND CANCEL BUTTONS */

.edit-btn {
    display: inline-block;
    background: #E8DDF5;
    color: #70469B;
    padding: 9px 15px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    margin-right: 5px;
    border: none;
    cursor: pointer;
}

.edit-btn:hover {
    background: #C5A5E8;
    color: #241438;
}

.cancel-btn {
    display: inline-block;
    background: #F3E8EF;
    color: #9B4776;
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    margin-left: 10px;
}

.cancel-btn:hover {
    background: #E9A6C8;
    color: #241438;
}
</style>
</head>

<body>

<div class="admin-layout">

    <!-- SIDEBAR - MATCHED WITH VIEWBOOKINGS.PHP -->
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

        <a href="ManageDanceStyles.php" class="sidebar-link active">
            <span>💃</span> Dance Styles
        </a>

        <a href="ManageMessages.php" class="sidebar-link">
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
            <h1>💃 Manage Dance Styles</h1>

            <div class="admin-profile">
                👤 Welcome, <?= e($_SESSION["admin_username"] ?? "Admin") ?>
            </div>
        </div>

        <?php if ($message !== ""): ?>
            <div class="success-message">
                ✓ <?= e($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error-message">
                ⚠️ <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <span>💃</span>
                <p>Total Dance Styles</p>
                <h2><?= (int)$total_styles ?></h2>
            </div>

            <div class="stat-card">
                <span>✅</span>
                <p>Active Styles</p>
                <h2><?= (int)$active_styles ?></h2>
            </div>

            <div class="stat-card">
                <span>⏸️</span>
                <p>Inactive Styles</p>
                <h2><?= (int)$inactive_styles ?></h2>
            </div>

        </section>

<!-- EDIT DANCE STYLE -->
<?php if ($editStyle): ?>

<section class="content-card">

    <h2>✏️ Edit Dance Style</h2>

    <form method="POST"
      action="ManageDanceStyles.php"
      enctype="multipart/form-data">

        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION["csrf_token"]) ?>">

        <input type="hidden" name="action" value="edit">

        <input type="hidden" name="style_id"
               value="<?= (int)$editStyle["style_id"] ?>">

        <div class="form-grid">

            <div class="form-group">
                <label>Dance Style Name *</label>
                <input type="text" name="style_name"
                       value="<?= e($editStyle["style_name"]) ?>"
                       maxlength="100" required>
            </div>

            <div class="form-group">
                <label>Origin</label>
                <input type="text" name="origin"
                       value="<?= e($editStyle["origin"]) ?>"
                       maxlength="150">
            </div>

            <div class="form-group">
                <label>Difficulty Level *</label>
                <select name="difficulty_level" required>
                    <option value="Beginner" <?= $editStyle["difficulty_level"] === "Beginner" ? "selected" : "" ?>>Beginner</option>
                    <option value="Intermediate" <?= $editStyle["difficulty_level"] === "Intermediate" ? "selected" : "" ?>>Intermediate</option>
                    <option value="Advanced" <?= $editStyle["difficulty_level"] === "Advanced" ? "selected" : "" ?>>Advanced</option>
                </select>
            </div>

            <div class="form-group">
    <label>🖼️ Replace Dance Style Image</label>

    <input type="file"
           name="image"
           accept=".jpg,.jpeg,.png,.webp">

    <small>
        Leave empty to keep the current image.
    </small>

    <p>Current image: <?= e($editStyle["image"] ?? "") ?></p>
</div>

            <div class="form-group">
                <label>Status *</label>
                <select name="status" required>
                    <option value="Active" <?= $editStyle["status"] === "Active" ? "selected" : "" ?>>Active</option>
                    <option value="Inactive" <?= $editStyle["status"] === "Inactive" ? "selected" : "" ?>>Inactive</option>
                </select>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4"><?= e($editStyle["description"] ?? "") ?></textarea>
            </div>

        </div>

        <button type="submit" class="submit-btn">
            💾 Update Dance Style
        </button>

        <a href="ManageDanceStyles.php" class="cancel-btn">
            Cancel
        </a>

    </form>

</section>

<?php endif; ?>

        <!-- ADD DANCE STYLE -->
        <section class="content-card">

            <h2>➕ Add New Dance Style</h2>

            <form method="POST" action="ManageDanceStyles.php" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION["csrf_token"]) ?>">

                <input type="hidden" name="action" value="add">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Dance Style Name *</label>
                        <input type="text" name="style_name"
                               placeholder="Enter dance style name"
                               maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label>Origin</label>
                        <input type="text" name="origin"
                               placeholder="Enter country or region"
                               maxlength="150">
                    </div>

                    <div class="form-group">
                        <label>Difficulty Level *</label>
                        <select name="difficulty_level" required>
                            <option value="">Select difficulty</option>
                            <option value="Beginner">Beginner</option>
                            <option value="Intermediate">Intermediate</option>
                            <option value="Advanced">Advanced</option>
                        </select>
                    </div>



<div class="form-group">
    <label>🖼️ Dance Style Image *</label>

    <input type="file"
           name="image"
           id="imageFilename"
           accept=".jpg,.jpeg,.png,.webp"
           required>

    <div class="image-preview-box">
        <img id="imagePreview" src="" alt="Dance style image preview">

        <span id="imagePlaceholder">
            🖼️ Selected image preview will appear here
        </span>
    </div>
</div>



                    <div class="form-group full-width">
                        <label>Description</label>
                        <textarea name="description"
                                  placeholder="Write a short description..."></textarea>
                    </div>

                </div>

                <button type="submit" class="primary-btn">
                    ➕ Add Dance Style
                </button>

            </form>

        </section>

        <!-- DANCE STYLE LIST -->
        <section class="content-card">

            <h2>📋 Dance Styles List</h2>

            <form method="GET" action="ManageDanceStyles.php" class="search-form">

                <input type="search" name="search"
                       placeholder="Search by dance style or origin..."
                       aria-label="Search dance styles"
                       value="<?= e($search) ?>">

                <button type="submit">🔍 Search</button>

                <a href="ManageDanceStyles.php">Reset</a>

            </form>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Dance Style</th>
                            <th>Origin</th>
                            <th>Difficulty</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($style = $result->fetch_assoc()): ?>

                            <tr>

                                <td><?= (int)$style["style_id"] ?></td>

                                <td><strong><?= e($style["style_name"]) ?></strong></td>

                                <td><?= e($style["origin"]) ?></td>

                                <td><?= e($style["difficulty_level"]) ?></td>

                                <td>
                                    <span class="status <?= strtolower(e($style["status"])) ?>">
                                        <?= e($style["status"]) ?>
                                    </span>
                                </td>

                                <td>

                                    <form method="POST" class="action-form">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="style_id"
                                               value="<?= (int)$style["style_id"] ?>">

                                        <?php if ($style["status"] === "Active"): ?>
                                            <input type="hidden" name="new_status" value="Inactive">
                                            <button type="submit" class="action-btn toggle-btn">
                                                ⏸️ Deactivate
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="new_status" value="Active">
                                            <button type="submit" class="action-btn toggle-btn">
                                                ✅ Activate
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <form method="POST" class="action-form"
                                          onsubmit="return confirm('Are you sure you want to delete this dance style?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="style_id"
                                               value="<?= (int)$style["style_id"] ?>">

                                    <a href="ManageDanceStyles.php?edit=<?= (int)$style['style_id'] ?>"
   class="action-btn edit-btn">
    ✏️ Edit
</a>
                                        <button type="submit" class="action-btn delete-btn">
                                            🗑️ Delete
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-message">
                                No dance styles found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- FOOTER - SAME DESIGN AS VIEWBOOKINGS.PHP -->
        <div class="footer">
            <strong>DanceHub Administration</strong>
            <br>
            <span>✦ Dance • Create • Inspire ✦</span>
            <br>
            <small>© 2026 DanceHub. All rights reserved.</small>
        </div>

    </main>

</div>


<script>
const imageInput = document.getElementById("imageFilename");
const imagePreview = document.getElementById("imagePreview");
const imagePlaceholder = document.getElementById("imagePlaceholder");

if (imageInput && imagePreview && imagePlaceholder) {

    imageInput.addEventListener("change", function () {

        const file = this.files[0];

        if (!file) {
            imagePreview.style.display = "none";
            imagePreview.src = "";
            imagePlaceholder.style.display = "block";
            imagePlaceholder.textContent = "🖼️ Image preview will appear here";
            return;
        }

        const allowedTypes = ["image/jpeg", "image/png", "image/webp"];

        if (!allowedTypes.includes(file.type)) {
            alert("Please select a JPG, PNG or WEBP image.");

            this.value = "";
            imagePreview.style.display = "none";
            imagePlaceholder.style.display = "block";
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert("Image size must be less than 5 MB.");

            this.value = "";
            imagePreview.style.display = "none";
            imagePlaceholder.style.display = "block";
            return;
        }

        const imageURL = URL.createObjectURL(file);

        imagePreview.src = imageURL;
        imagePreview.style.display = "block";
        imagePlaceholder.style.display = "none";
    });
}
</script>

</body>
</html>

<?php
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
$conn->close();
?>
