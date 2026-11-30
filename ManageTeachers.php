
<?php
session_start();

if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: AdminLogin.php");
    exit();
}

require_once "db_connect.php";

$conn->set_charset("utf8mb4");

$success = "";
$error = "";

$uploadDir = __DIR__ . "/TeacherImages/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// =====================================
// SECURITY AND HELPER FUNCTIONS
// =====================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function uploadTeacherImage($field, $required, $uploadDir, &$error) {

    if (!isset($_FILES[$field]) ||
        $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {

        if ($required) {
            $error = "Please select a teacher photo.";
        }

        return null;
    }

    $file = $_FILES[$field];

    if ($file["error"] !== UPLOAD_ERR_OK) {
        $error = "There was a problem uploading the teacher photo.";
        return null;
    }

    if ($file["size"] > 5 * 1024 * 1024) {
        $error = "Teacher photo must be smaller than 5 MB.";
        return null;
    }

    $imageInfo = @getimagesize($file["tmp_name"]);

    if ($imageInfo === false) {
        $error = "Please select a valid image.";
        return null;
    }

    $allowedTypes = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    $mimeType = $imageInfo["mime"] ?? "";

    if (!isset($allowedTypes[$mimeType])) {
        $error = "Only JPG, PNG and WEBP images are allowed.";
        return null;
    }

    $extension = $allowedTypes[$mimeType];

    $filename = "teacher_" . bin2hex(random_bytes(12)) . "." . $extension;

    if (!move_uploaded_file(
        $file["tmp_name"],
        $uploadDir . $filename
    )) {
        $error = "Unable to save the teacher photo.";
        return null;
    }

    return $filename;
}

function deleteTeacherImage($filename, $uploadDir) {

    if (empty($filename)) {
        return;
    }

    $filename = basename($filename);
    $path = $uploadDir . $filename;

    if (is_file($path)) {
        unlink($path);
    }
}

// =====================================
// FETCH ACTIVE DANCE STYLES
// =====================================

$styles = [];
$stylesById = [];

$styleResult = $conn->query(
    "SELECT style_id, style_name
     FROM dance_styles
     WHERE status = 'Active'
     ORDER BY style_name ASC"
);

if (!$styleResult) {
    die("Unable to retrieve dance styles.");
}

while ($style = $styleResult->fetch_assoc()) {
    $styles[] = $style;
    $stylesById[(int)$style["style_id"]] = $style["style_name"];
}

// =====================================
// HANDLE FORM SUBMISSIONS
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Validate CSRF token
    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {

        $error = "Invalid form submission. Please refresh the page.";

    } else {

        $action = $_POST["action"] ?? "";

        // =====================================
        // ADD TEACHER
        // =====================================

        if ($action === "add") {

            $teacherName = trim($_POST["teacher_name"] ?? "");
            $qualification = trim($_POST["qualification"] ?? "");
            $experience = trim($_POST["experience"] ?? "");
            $description = trim($_POST["description"] ?? "");

            $selectedStyles = $_POST["dance_styles"] ?? [];

            if (!is_array($selectedStyles)) {
                $selectedStyles = [];
            }

            $selectedStyles = array_values(array_unique(
                array_filter(
                    array_map("intval", $selectedStyles),
                    function ($id) {
                        return $id > 0;
                    }
                )
            ));

            if ($teacherName === "" || empty($selectedStyles)) {

                $error = "Please enter the teacher name and select at least one dance style.";

            } elseif (
                strlen($teacherName) > 100 ||
                strlen($qualification) > 255 ||
                strlen($experience) > 100
            ) {

                $error = "One or more fields exceed the allowed length.";

            } else {

                // Validate selected active styles
                foreach ($selectedStyles as $styleId) {
                    if (!isset($stylesById[$styleId])) {
                        $error = "Please select valid active dance styles.";
                        break;
                    }
                }

                if ($error === "") {

                    $image = uploadTeacherImage(
                        "teacher_image",
                        false,
                        $uploadDir,
                        $error
                    );

                    if ($error === "") {

                        $firstStyleName = $stylesById[$selectedStyles[0]];

                        $conn->begin_transaction();

                        try {

                            $stmt = $conn->prepare(
                                "INSERT INTO teachers
                                (teacher_name, dance_style, qualification,
                                 experience, description, image)
                                 VALUES (?, ?, ?, ?, ?, ?)"
                            );

                            $stmt->bind_param(
                                "ssssss",
                                $teacherName,
                                $firstStyleName,
                                $qualification,
                                $experience,
                                $description,
                                $image
                            );

                            if (!$stmt->execute()) {
                                throw new Exception("Unable to add teacher.");
                            }

                            $teacherId = $conn->insert_id;
                            $stmt->close();

                            $assignment = $conn->prepare(
                                "INSERT INTO dance_style_teachers
                                (teacher_id, style_id)
                                VALUES (?, ?)"
                            );

                            foreach ($selectedStyles as $styleId) {

                                $assignment->bind_param(
                                    "ii",
                                    $teacherId,
                                    $styleId
                                );

                                if (!$assignment->execute()) {
                                    throw new Exception("Unable to save assignments.");
                                }
                            }

                            $assignment->close();

                            $conn->commit();

                            header("Location: ManageTeachers.php?added=1");
                            exit();

                        } catch (Exception $ex) {

                            $conn->rollback();

                            if ($image !== null) {
                                deleteTeacherImage($image, $uploadDir);
                            }

                            $error = "Unable to add teacher. Please try again.";
                        }
                    }
                }
            }
        }

        // =====================================
        // EDIT TEACHER
        // =====================================

        elseif ($action === "edit") {

            $teacherId = (int)($_POST["teacher_id"] ?? 0);

            $teacherName = trim($_POST["teacher_name"] ?? "");
            $qualification = trim($_POST["qualification"] ?? "");
            $experience = trim($_POST["experience"] ?? "");
            $description = trim($_POST["description"] ?? "");

            $selectedStyles = $_POST["dance_styles"] ?? [];

            if (!is_array($selectedStyles)) {
                $selectedStyles = [];
            }

            $selectedStyles = array_values(array_unique(
                array_filter(
                    array_map("intval", $selectedStyles),
                    function ($id) {
                        return $id > 0;
                    }
                )
            ));

            if (
                $teacherId < 1 ||
                $teacherName === "" ||
                empty($selectedStyles)
            ) {

                $error = "Please enter the teacher name and select at least one dance style.";

            } elseif (
                strlen($teacherName) > 100 ||
                strlen($qualification) > 255 ||
                strlen($experience) > 100
            ) {

                $error = "One or more fields exceed the allowed length.";

            } else {

                $existingStmt = $conn->prepare(
                    "SELECT image FROM teachers WHERE teacher_id = ?"
                );

                $existingStmt->bind_param("i", $teacherId);
                $existingStmt->execute();

                $existingResult = $existingStmt->get_result();
                $existingTeacher = $existingResult->fetch_assoc();

                $existingStmt->close();

                if (!$existingTeacher) {

                    $error = "Teacher not found.";

                } else {

                    foreach ($selectedStyles as $styleId) {
                        if (!isset($stylesById[$styleId])) {
                            $error = "Please select valid active dance styles.";
                            break;
                        }
                    }

                    if ($error === "") {

                        $newImage = uploadTeacherImage(
                            "teacher_image",
                            false,
                            $uploadDir,
                            $error
                        );

                        if ($error === "") {

                            // Keep existing image unless a new one was uploaded
                            $image = $newImage !== null
                                ? $newImage
                                : $existingTeacher["image"];

                            $firstStyleName = $stylesById[$selectedStyles[0]];

                            $conn->begin_transaction();

                            try {

                                $stmt = $conn->prepare(
                                    "UPDATE teachers
                                     SET teacher_name = ?,
                                         dance_style = ?,
                                         qualification = ?,
                                         experience = ?,
                                         description = ?,
                                         image = ?
                                     WHERE teacher_id = ?"
                                );

                                $stmt->bind_param(
                                    "ssssssi",
                                    $teacherName,
                                    $firstStyleName,
                                    $qualification,
                                    $experience,
                                    $description,
                                    $image,
                                    $teacherId
                                );

                                if (!$stmt->execute()) {
                                    throw new Exception("Unable to update teacher.");
                                }

                                $stmt->close();

                                // Replace all style assignments
                                $deleteAssignments = $conn->prepare(
                                    "DELETE FROM dance_style_teachers
                                     WHERE teacher_id = ?"
                                );

                                $deleteAssignments->bind_param("i", $teacherId);

                                if (!$deleteAssignments->execute()) {
                                    throw new Exception("Unable to update assignments.");
                                }

                                $deleteAssignments->close();

                                $assignment = $conn->prepare(
                                    "INSERT INTO dance_style_teachers
                                    (teacher_id, style_id)
                                    VALUES (?, ?)"
                                );

                                foreach ($selectedStyles as $styleId) {

                                    $assignment->bind_param(
                                        "ii",
                                        $teacherId,
                                        $styleId
                                    );

                                    if (!$assignment->execute()) {
                                        throw new Exception("Unable to save assignments.");
                                    }
                                }

                                $assignment->close();

                                $conn->commit();

                                // Remove old image only after successful update
                                if ($newImage !== null) {
                                    deleteTeacherImage(
                                        $existingTeacher["image"],
                                        $uploadDir
                                    );
                                }

                                header("Location: ManageTeachers.php?edited=1");
                                exit();

                            } catch (Exception $ex) {

                                $conn->rollback();

                                if ($newImage !== null) {
                                    deleteTeacherImage($newImage, $uploadDir);
                                }

                                $error = "Unable to update teacher. Please try again.";
                            }
                        }
                    }
                }
            }
        }

        // =====================================
        // DELETE TEACHER
        // =====================================

        elseif ($action === "delete") {

            $teacherId = (int)($_POST["teacher_id"] ?? 0);

            if ($teacherId < 1) {

                $error = "Invalid teacher selected.";

            } else {

                $imageStmt = $conn->prepare(
                    "SELECT image FROM teachers WHERE teacher_id = ?"
                );

                $imageStmt->bind_param("i", $teacherId);
                $imageStmt->execute();

                $imageResult = $imageStmt->get_result();
                $teacherToDelete = $imageResult->fetch_assoc();

                $imageStmt->close();

                $stmt = $conn->prepare(
                    "DELETE FROM teachers WHERE teacher_id = ?"
                );

                $stmt->bind_param("i", $teacherId);

                if ($stmt->execute() && $stmt->affected_rows > 0) {

                    if ($teacherToDelete) {
                        deleteTeacherImage(
                            $teacherToDelete["image"],
                            $uploadDir
                        );
                    }

                    header("Location: ManageTeachers.php?deleted=1");
                    exit();

                } else {

                    $error = "Teacher could not be deleted.";
                }

                $stmt->close();
            }
        }
    }
}

// =====================================
// SUCCESS MESSAGES
// =====================================

if (isset($_GET["added"])) {
    $success = "Teacher added successfully!";
} elseif (isset($_GET["edited"])) {
    $success = "Teacher updated successfully!";
} elseif (isset($_GET["deleted"])) {
    $success = "Teacher deleted successfully!";
}

// =====================================
// LOAD SELECTED TEACHER FOR EDITING
// =====================================

$editTeacher = null;
$editStyleIds = [];

if (isset($_GET["edit"])) {

    $editId = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {

        $editStmt = $conn->prepare(
            "SELECT * FROM teachers WHERE teacher_id = ?"
        );

        $editStmt->bind_param("i", $editId);
        $editStmt->execute();

        $editResult = $editStmt->get_result();
        $editTeacher = $editResult->fetch_assoc();

        $editStmt->close();

        if ($editTeacher) {

            $assignmentStmt = $conn->prepare(
                "SELECT style_id
                 FROM dance_style_teachers
                 WHERE teacher_id = ?"
            );

            $assignmentStmt->bind_param("i", $editId);
            $assignmentStmt->execute();

            $assignmentResult = $assignmentStmt->get_result();

            while ($row = $assignmentResult->fetch_assoc()) {
                $editStyleIds[] = (int)$row["style_id"];
            }

            $assignmentStmt->close();
        }
    }
}

// =====================================
// FETCH TEACHERS
// =====================================

$teachers = $conn->query(
    "SELECT
        t.teacher_id,
        t.teacher_name,
        t.qualification,
        t.experience,
        t.description,
        t.image,
        GROUP_CONCAT(
            DISTINCT d.style_name
            ORDER BY d.style_name
            SEPARATOR ', '
        ) AS assigned_styles
     FROM teachers t
     LEFT JOIN dance_style_teachers dst
        ON t.teacher_id = dst.teacher_id
     LEFT JOIN dance_styles d
        ON dst.style_id = d.style_id
     GROUP BY
        t.teacher_id,
        t.teacher_name,
        t.qualification,
        t.experience,
        t.description,
        t.image
     ORDER BY t.teacher_id DESC"
);

if (!$teachers) {
    die("Unable to retrieve teacher records.");
}

$totalTeachers = $teachers->num_rows;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>DanceHub | Manage Teachers</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #F8F5FC;
    color: #241438;
}

.dashboard {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR */

.sidebar {
    width: 260px;
    min-height: 100vh;
    background: linear-gradient(180deg, #170D2B, #241438, #382052);
    padding: 30px 20px;
    color: white;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.admin-logo {
    text-align: center;
    padding-bottom: 28px;
    border-bottom: 1px solid rgba(232,221,245,.15);
    margin-bottom: 28px;
}

.logo-icon {
    width: 62px;
    height: 62px;
    margin: 0 auto 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 20px;
    background: linear-gradient(135deg, #70469B, #D779AC);
    font-size: 30px;
}

.admin-logo h2 {
    color: #F8F5FC;
    font-size: 25px;
    margin-bottom: 6px;
}

.admin-logo p {
    color: #C5A5E8;
    font-size: 10px;
    letter-spacing: 3px;
}

.sidebar-title {
    color: #A991C2;
    font-size: 10px;
    font-weight: bold;
    letter-spacing: 2px;
    margin: 12px 12px 14px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 14px 15px;
    margin-bottom: 9px;
    border-radius: 11px;
    text-decoration: none;
    color: #E8DDF5;
    font-size: 14px;
    transition: .3s;
    border: 1px solid transparent;
}

.nav-icon {
    width: 27px;
    text-align: center;
    font-size: 19px;
}

.sidebar-link:hover {
    background: rgba(155,107,203,.18);
    border-color: rgba(197,165,232,.2);
    color: white;
    transform: translateX(4px);
}

.sidebar-link.active {
    background: linear-gradient(100deg, #70469B, #9B6BCB, #D779AC);
    color: white;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 30px;
}

.sidebar-note {
    text-align: center;
    padding: 18px 10px;
    background: rgba(255,255,255,.07);
    border: 1px solid rgba(232,221,245,.12);
    border-radius: 12px;
    color: #E8DDF5;
    font-size: 12px;
    line-height: 1.8;
}

.sidebar-decoration {
    color: #E9A6C8;
    font-size: 23px;
}

.sidebar-note small {
    color: #BFA8D5;
    font-size: 10px;
}

/* MAIN CONTENT */

.main-content {
    flex: 1;
    min-width: 0;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    color: #382052;
    font-size: 27px;
}

.admin-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    padding: 12px 18px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(56,32,82,.08);
    color: #70469B;
    font-weight: bold;
}

/* STATISTICS */

.stats-card {
    background: linear-gradient(120deg, #70469B, #9B6BCB, #D779AC);
    color: white;
    padding: 25px;
    border-radius: 15px;
    max-width: 300px;
    margin-bottom: 30px;
    box-shadow: 0 8px 20px rgba(112,70,155,.18);
}

.stats-title {
    font-size: 14px;
}

.stats-card .number {
    font-size: 34px;
    font-weight: bold;
    margin-top: 12px;
}

/* PANELS */

.panel {
    background: white;
    padding: 27px;
    border-radius: 16px;
    margin-bottom: 28px;
    box-shadow: 0 4px 18px rgba(56,32,82,.07);
}

.panel-heading {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #382052;
    margin-bottom: 22px;
    font-size: 20px;
}

/* FORMS */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    font-size: 13px;
    font-weight: bold;
    color: #503866;
    margin-bottom: 8px;
}

input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #DED1EB;
    border-radius: 9px;
    font-size: 14px;
    font-family: Arial, sans-serif;
    background: #FCFAFE;
    color: #241438;
}

input:focus, textarea:focus {
    outline: none;
    border-color: #9B6BCB;
    box-shadow: 0 0 0 3px rgba(155,107,203,.12);
}

textarea {
    resize: vertical;
    min-height: 90px;
}

small {
    color: #806D91;
    font-size: 12px;
    line-height: 1.6;
    margin-top: 7px;
}

/* IMAGE PREVIEW */

.image-preview-box {
    margin-top: 12px;
    width: 180px;
    height: 180px;
    border: 2px dashed #C5A5E8;
    border-radius: 15px;
    background: #F8F3FC;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    text-align: center;
    padding: 10px;
    color: #806D91;
    font-size: 12px;
}

.image-preview-box img {
    display: none;
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 11px;
}

.current-photo {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 13px;
    border: 3px solid #E8DDF5;
    margin-top: 10px;
}

/* DANCE STYLE SELECTION */

.style-selection {
    background: #FCFAFE;
    border: 1px solid #E4D9EF;
    border-radius: 12px;
    padding: 17px;
}

.style-selection p {
    color: #806D91;
    font-size: 12px;
    margin-bottom: 14px;
}

.style-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
}

.style-option {
    display: flex;
    align-items: center;
    gap: 10px;
    background: white;
    border: 1px solid #E7DDF0;
    border-radius: 9px;
    padding: 11px;
    cursor: pointer;
    font-size: 13px;
    color: #503866;
    transition: .2s;
}

.style-option:hover {
    border-color: #9B6BCB;
    background: #F8F3FC;
}

.style-option input {
    width: 17px;
    height: 17px;
    accent-color: #70469B;
    flex-shrink: 0;
}

/* BUTTONS */

.add-button {
    margin-top: 20px;
    padding: 13px 24px;
    background: linear-gradient(100deg, #70469B, #9B6BCB);
    color: white;
    border: none;
    border-radius: 9px;
    font-weight: bold;
    cursor: pointer;
    transition: .3s;
}

.add-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(112,70,155,.2);
}

.edit-button {
    display: inline-block;
    background: #E8DDF5;
    color: #70469B;
    padding: 9px 13px;
    border-radius: 7px;
    font-weight: bold;
    text-decoration: none;
    font-size: 12px;
}

.edit-button:hover {
    background: #C5A5E8;
}

.delete-button {
    background: #FCE8F0;
    color: #B83262;
    border: none;
    padding: 9px 13px;
    border-radius: 7px;
    font-weight: bold;
    cursor: pointer;
}

.delete-button:hover {
    background: #F5CDDC;
}

.cancel-button {
    display: inline-block;
    margin: 20px 0 0 10px;
    padding: 13px 20px;
    background: #F3E8EF;
    color: #9B4776;
    text-decoration: none;
    border-radius: 9px;
    font-weight: bold;
}

/* MESSAGES */

.message {
    padding: 13px;
    border-radius: 9px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success {
    background: #E5F7EC;
    color: #237345;
}

.error {
    background: #FCE8F0;
    color: #A12B5B;
}

/* SEARCH */

.teacher-search-box {
    position: relative;
    margin-bottom: 20px;
}

.teacher-search-box input {
    padding: 14px 18px;
    border: 1px solid #E4D9EF;
    border-radius: 10px;
}

/* TABLE */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th {
    background: #F1E9F8;
    color: #503866;
    text-align: left;
    padding: 14px;
    font-size: 13px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #EEE7F3;
    font-size: 13px;
    color: #594B65;
    vertical-align: middle;
}

tr:hover td {
    background: #FCFAFE;
}

.teacher-thumbnail {
    width: 58px;
    height: 58px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #E8DDF5;
}

.no-photo {
    width: 58px;
    height: 58px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #F1E9F8;
    border-radius: 12px;
    font-size: 24px;
}

.style-tag {
    display: inline-block;
    background: #F1E9F8;
    color: #70469B;
    padding: 6px 10px;
    margin: 3px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.action-buttons {
    display: flex;
    gap: 7px;
    align-items: center;
}

/* FOOTER */

.footer {
    margin-top: 34px;
    padding: 22px 18px;
    text-align: center;
    background: linear-gradient(100deg, #241438, #382052, #70469B);
    color: #E8DDF5;
    border-radius: 14px;
    font-size: 12px;
    line-height: 1.9;
}

.footer span {
    color: #E9A6C8;
    font-weight: bold;
    letter-spacing: 1px;
}

/* RESPONSIVE */

@media (max-width: 850px) {

    .dashboard {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
    }

    .main-content {
        padding: 20px;
    }
}

@media (max-width: 550px) {

    .form-grid,
    .style-options {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .panel {
        padding: 18px;
    }

    .action-buttons {
        flex-direction: column;
        align-items: flex-start;
    }
}

</style>

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="admin-logo">
            <div class="logo-icon">💃</div>
            <h2>DanceHub</h2>
            <p>ADMIN PORTAL</p>
        </div>

        <p class="sidebar-title">MAIN MENU</p>

        <a href="ViewBookings.php" class="sidebar-link">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>

        <a href="ViewBookings.php#bookings" class="sidebar-link">
            <span class="nav-icon">📅</span>
            <span>Manage Bookings</span>
        </a>

        <a href="ManageTeachers.php" class="sidebar-link active">
            <span class="nav-icon">👩‍🏫</span>
            <span>Manage Teachers</span>
        </a>

        <a href="ManageDanceStyles.php" class="sidebar-link">
            <span class="nav-icon">💃</span>
            <span>Dance Styles</span>
        </a>

        <a href="ManageMessages.php" class="sidebar-link">
            <span class="nav-icon">💌</span>
            <span>Contact Messages</span>
        </a>

        <p class="sidebar-title">ACCOUNT</p>

        <a href="index.html" class="sidebar-link">
            <span class="nav-icon">🌐</span>
            <span>Main Website</span>
        </a>

        <a href="AdminLogout.php" class="sidebar-link">
            <span class="nav-icon">🚪</span>
            <span>Logout</span>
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

            <h1>Manage Teachers ✦</h1>

            <div class="admin-profile">
                <span>♙</span>
                <span><?= e($_SESSION["admin_username"] ?? "Administrator") ?></span>
            </div>

        </div>


        <!-- STATISTICS -->

        <div class="stats-card">

            <div class="stats-title">
                💃 &nbsp; Total Dance Teachers
            </div>

            <div class="number">
                <?= $totalTeachers ?>
            </div>

            <div style="font-size:12px; margin-top:8px;">
                Registered DanceHub Instructors
            </div>

        </div>


        <!-- MESSAGES -->

        <?php if ($success !== ""): ?>

            <div class="message success">
                ✓ &nbsp; <?= e($success) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="message error">
                ⚠ &nbsp; <?= e($error) ?>
            </div>

        <?php endif; ?>


        <!-- EDIT TEACHER -->

        <?php if ($editTeacher): ?>

        <section class="panel">

            <h2 class="panel-heading">
                ✏️ &nbsp; Edit Teacher
            </h2>

            <form method="POST"
                  action="ManageTeachers.php"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($_SESSION["csrf_token"]) ?>">

                <input type="hidden"
                       name="action"
                       value="edit">

                <input type="hidden"
                       name="teacher_id"
                       value="<?= (int)$editTeacher["teacher_id"] ?>">

                <div class="form-grid">

                    <div class="form-group">

                        <label>Teacher Name *</label>

                        <input type="text"
                               name="teacher_name"
                               value="<?= e($editTeacher["teacher_name"]) ?>"
                               maxlength="100"
                               required>

                    </div>

                    <div class="form-group">

                        <label>Qualification</label>

                        <input type="text"
                               name="qualification"
                               value="<?= e($editTeacher["qualification"]) ?>"
                               maxlength="255">

                    </div>

                    <div class="form-group">

                        <label>Experience</label>

                        <input type="text"
                               name="experience"
                               value="<?= e($editTeacher["experience"]) ?>"
                               maxlength="100">

                    </div>

                    <div class="form-group">

                        <label>Replace Teacher Photo</label>

                        <input type="file"
                               name="teacher_image"
                               id="editTeacherImage"
                               accept=".jpg,.jpeg,.png,.webp">

                        <small>
                            Leave empty to keep the current photo.
                            JPG, PNG or WEBP. Maximum 5 MB.
                        </small>

                        <?php if (!empty($editTeacher["image"])): ?>

                            <p style="margin-top:12px;">
                                Current photo:
                            </p>

                            <img
                                class="current-photo"
                                src="TeacherImages/<?= e(basename($editTeacher["image"])) ?>"
                                alt="Current teacher photo"
                            >

                        <?php else: ?>

                            <p style="margin-top:12px;">
                                No photo uploaded yet.
                            </p>

                        <?php endif; ?>

                        <div class="image-preview-box">

                            <img id="editImagePreview"
                                 src=""
                                 alt="New teacher photo preview">

                            <span id="editImagePlaceholder">
                                🖼️ New photo preview
                            </span>

                        </div>

                    </div>

                    <div class="form-group full">

                        <label>Assign Dance Styles *</label>

                        <div class="style-selection">

                            <p>
                                Select one or more dance styles for this teacher.
                            </p>

                            <div class="style-options">

                                <?php foreach ($styles as $style): ?>

                                    <label class="style-option">

                                        <input
                                            type="checkbox"
                                            name="dance_styles[]"
                                            value="<?= (int)$style["style_id"] ?>"
                                            <?= in_array(
                                                (int)$style["style_id"],
                                                $editStyleIds,
                                                true
                                            ) ? "checked" : "" ?>
                                        >

                                        <span><?= e($style["style_name"]) ?></span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>

                    <div class="form-group full">

                        <label>Description</label>

                        <textarea name="description"
                                  placeholder="Write a short teacher description..."><?= e($editTeacher["description"]) ?></textarea>

                    </div>

                </div>

                <button type="submit" class="add-button">
                    💾 Update Teacher
                </button>

                <a href="ManageTeachers.php" class="cancel-button">
                    Cancel
                </a>

            </form>

        </section>

        <?php endif; ?>


        <!-- ADD TEACHER -->

        <section class="panel">

            <h2 class="panel-heading">
                ✧ &nbsp; Add New Teacher
            </h2>

            <form method="POST"
                  action="ManageTeachers.php"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($_SESSION["csrf_token"]) ?>">

                <input type="hidden"
                       name="action"
                       value="add">

                <div class="form-grid">

                    <div class="form-group">

                        <label for="teacher_name">
                            Teacher Name *
                        </label>

                        <input
                            type="text"
                            id="teacher_name"
                            name="teacher_name"
                            placeholder="Enter teacher name"
                            maxlength="100"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="qualification">
                            Qualification
                        </label>

                        <input
                            type="text"
                            id="qualification"
                            name="qualification"
                            placeholder="Enter qualification"
                            maxlength="255"
                        >

                    </div>

                    <div class="form-group">

                        <label for="experience">
                            Experience
                        </label>

                        <input
                            type="text"
                            id="experience"
                            name="experience"
                            placeholder="Example: 5 years"
                            maxlength="100"
                        >

                    </div>

                    <div class="form-group">

                        <label>🖼️ Teacher Profile Photo</label>

                        <input
                            type="file"
                            name="teacher_image"
                            id="teacherImage"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small>
                            JPG, PNG or WEBP. Maximum 5 MB.
                        </small>

                        <div class="image-preview-box">

                            <img id="teacherImagePreview"
                                 src=""
                                 alt="Teacher photo preview">

                            <span id="teacherImagePlaceholder">
                                🖼️ Selected photo preview
                            </span>

                        </div>

                    </div>

                    <div class="form-group full">

                        <label>💃 Assign Dance Styles *</label>

                        <div class="style-selection">

                            <p>
                                Select one or more dance styles for this teacher.
                            </p>

                            <div class="style-options">

                                <?php foreach ($styles as $style): ?>

                                    <label class="style-option">

                                        <input
                                            type="checkbox"
                                            name="dance_styles[]"
                                            value="<?= (int)$style["style_id"] ?>"
                                        >

                                        <span><?= e($style["style_name"]) ?></span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    </div>

                    <div class="form-group full">

                        <label for="description">
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            placeholder="Write a short teacher description..."
                        ></textarea>

                    </div>

                </div>

                <button type="submit" class="add-button">
                    + &nbsp; Add Teacher
                </button>

            </form>

        </section>


        <!-- TEACHER INFORMATION -->

        <section class="panel">

            <h2 class="panel-heading">
                ♟ &nbsp; Teacher Information
            </h2>

            <div class="teacher-search-box">

                <input
                    type="search"
                    id="teacherSearch"
                    placeholder="Search by teacher name, dance style, qualification or experience..."
                    aria-label="Search teachers"
                >

            </div>

            <div class="table-wrapper">

                <table id="teacherTable">

                    <thead>

                        <tr>
                            <th>ID</th>
                            <th>Photo</th>
                            <th>Teacher Name</th>
                            <th>Dance Styles</th>
                            <th>Qualification</th>
                            <th>Experience</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($totalTeachers > 0): ?>

                        <?php while ($teacher = $teachers->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= (int)$teacher["teacher_id"] ?>
                                </td>

                                <td>

                                    <?php if (!empty($teacher["image"])): ?>

                                        <img
                                            class="teacher-thumbnail"
                                            src="TeacherImages/<?= e(basename($teacher["image"])) ?>"
                                            alt="<?= e($teacher["teacher_name"]) ?>"
                                        >

                                    <?php else: ?>

                                        <div class="no-photo">👩‍🏫</div>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= e($teacher["teacher_name"]) ?>
                                </td>

                                <td>

                                    <?php
                                    $assignedStyles = $teacher["assigned_styles"] ?? "";

                                    if ($assignedStyles !== ""):

                                        $styleNames = explode(", ", $assignedStyles);

                                        foreach ($styleNames as $styleName):
                                    ?>

                                            <span class="style-tag">
                                                <?= e($styleName) ?>
                                            </span>

                                    <?php
                                        endforeach;

                                    else:
                                    ?>

                                        <span style="color:#A12B5B;">
                                            No styles assigned
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= e($teacher["qualification"] ?: "—") ?>
                                </td>

                                <td>
                                    <?= e($teacher["experience"] ?: "—") ?>
                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <a
                                            href="ManageTeachers.php?edit=<?= (int)$teacher["teacher_id"] ?>"
                                            class="edit-button"
                                        >
                                            ✏️ Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="ManageTeachers.php"
                                            onsubmit="return confirm('Are you sure you want to delete this teacher?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION["csrf_token"]) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="teacher_id"
                                                value="<?= (int)$teacher["teacher_id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="delete-button"
                                            >
                                                🗑 Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" style="text-align:center;">
                                No teachers found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <tr id="noTeacherMatches" style="display:none;">
                        <td colspan="7"
                            style="text-align:center; padding:22px;">
                            No matching teachers found.
                        </td>
                    </tr>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- FOOTER -->

        <div class="footer">

            <strong>DanceHub Administration</strong>

            <br>

            <span>✦ Dance • Create • Inspire ✦</span>

            <br>

            <small>© 2026 DanceHub. All rights reserved.</small>

        </div>

    </main>

</div>


<!-- IMAGE PREVIEW AND SEARCH -->

<script>

function setupImagePreview(inputId, previewId, placeholderId) {

    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    const placeholder = document.getElementById(placeholderId);

    if (!input || !preview || !placeholder) {
        return;
    }

    let currentURL = null;

    input.addEventListener("change", function () {

        const file = this.files[0];

        if (currentURL) {
            URL.revokeObjectURL(currentURL);
            currentURL = null;
        }

        if (!file) {

            preview.style.display = "none";
            preview.src = "";

            placeholder.style.display = "block";

            return;
        }

        const allowedTypes = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (!allowedTypes.includes(file.type)) {

            alert("Please select a JPG, PNG or WEBP image.");

            this.value = "";
            preview.style.display = "none";
            placeholder.style.display = "block";

            return;
        }

        if (file.size > 5 * 1024 * 1024) {

            alert("Image size must be smaller than 5 MB.");

            this.value = "";
            preview.style.display = "none";
            placeholder.style.display = "block";

            return;
        }

        currentURL = URL.createObjectURL(file);

        preview.src = currentURL;
        preview.style.display = "block";

        placeholder.style.display = "none";

    });
}

setupImagePreview(
    "teacherImage",
    "teacherImagePreview",
    "teacherImagePlaceholder"
);

setupImagePreview(
    "editTeacherImage",
    "editImagePreview",
    "editImagePlaceholder"
);


// TEACHER SEARCH

document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("teacherSearch");
    const table = document.getElementById("teacherTable");
    const noMatches = document.getElementById("noTeacherMatches");

    if (!searchInput || !table) return;

    searchInput.addEventListener("input", function () {

        const searchValue = this.value.trim().toLowerCase();

        const rows = table.querySelectorAll(
            "tbody tr:not(#noTeacherMatches)"
        );

        let visibleCount = 0;

        rows.forEach(function (row) {

            const matches = row.textContent
                .toLowerCase()
                .includes(searchValue);

            row.style.display = matches ? "" : "none";

            if (matches && row.cells.length > 1) {
                visibleCount++;
            }

        });

        if (noMatches) {

            noMatches.style.display =
                visibleCount === 0 && rows.length > 0
                    ? ""
                    : "none";
        }

    });

});

</script>

</body>
</html>

<?php
$conn->close();
?>
