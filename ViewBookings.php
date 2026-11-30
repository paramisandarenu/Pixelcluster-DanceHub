
<?php
session_start();

// ========================================
// 1. ADMIN SESSION PROTECTION
// ========================================

if (!isset($_SESSION["admin_logged_in"]) ||
    $_SESSION["admin_logged_in"] !== true) {

    header("Location: AdminLogin.php");
    exit();
}

require_once "db_connect.php";

// ========================================
// 2. UPDATE BOOKING STATUS
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["update_status"])) {

    $bookingId = (int)($_POST["booking_id"] ?? 0);
    $status = $_POST["status"] ?? "";

    $allowedStatuses = [
        "Pending",
        "Confirmed",
        "Cancelled"
    ];

    if ($bookingId > 0 &&
        in_array($status, $allowedStatuses, true)) {

        $stmt = $conn->prepare(
            "UPDATE bookings SET status = ? WHERE booking_id = ?"
        );

        $stmt->bind_param("si", $status, $bookingId);
        $stmt->execute();
        $stmt->close();

        header("Location: ViewBookings.php?updated=1");
        exit();
    }
}

// ========================================
// 3. RETRIEVE BOOKINGS
// ========================================

$sql = "SELECT * FROM bookings ORDER BY booking_date DESC";
$result = $conn->query($sql);

// ========================================
// 4. BOOKING STATISTICS
// ========================================

$statsSql = "SELECT
    COUNT(*) AS total,
    SUM(status = 'Pending') AS pending,
    SUM(status = 'Confirmed') AS confirmed,
    SUM(status = 'Cancelled') AS cancelled
    FROM bookings";

$statsResult = $conn->query($statsSql);
$stats = $statsResult->fetch_assoc();

$totalBookings = $stats['total'] ?? 0;
$pendingBookings = $stats['pending'] ?? 0;
$confirmedBookings = $stats['confirmed'] ?? 0;
$cancelledBookings = $stats['cancelled'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DanceHub - Admin Dashboard</title>

    <style>

        /* =================================
           1. GLOBAL STYLES
        ================================= */

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #F8F5FC;
            color: #241438;
        }

        /* =================================
           2. MAIN LAYOUT
        ================================= */

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* =================================
           3. SIDEBAR
        ================================= */

        .admin-sidebar {
            width: 250px;
            min-height: 100vh;
            background: linear-gradient(
                180deg,
                #170D2B,
                #382052,
                #241438
            );

            color: white;
            padding: 28px 18px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .admin-logo {
            text-align: center;
            padding-bottom: 25px;
            border-bottom: 1px solid rgba(255,255,255,0.15);
        }

        .logo-icon {
            width: 55px;
            height: 55px;
            background: #70469B;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 12px;
        }

        .admin-logo h2 {
            color: #F2C7E0;
            margin: 0;
            font-size: 23px;
        }

        .admin-logo p {
            color: #C5A5E8;
            font-size: 11px;
            letter-spacing: 2px;
            margin-top: 8px;
        }

        .sidebar-title {
            color: #BDA4D8;
            font-size: 11px;
            margin: 30px 12px 12px;
            letter-spacing: 2px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 14px;
            margin: 5px 0;
            border-radius: 10px;
            color: #F7F0FF;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #70469B;
            color: white;
        }

        .sidebar-link span {
            font-size: 20px;
            width: 25px;
            text-align: center;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 30px;
        }

        .sidebar-note {
            text-align: center;
            font-size: 11px;
            color: #C5A5E8;
            line-height: 1.6;
            padding: 15px 5px 0;
        }

        /* =================================
           4. MAIN CONTENT
        ================================= */

        .admin-main {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .content-container {
            max-width: 1450px;
            margin: 0 auto;
        }

        /* =================================
           5. TOP HEADER
        ================================= */

        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }

        .welcome-text h1 {
            color: #382052;
            font-size: 27px;
            margin: 0 0 8px;
        }

        .welcome-text p {
            color: #806D91;
            margin: 0;
            font-size: 14px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            padding: 10px 16px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(56,32,82,0.07);
        }

        .profile-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #E8DDF5;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 21px;
        }

        .profile-info strong {
            display: block;
            font-size: 13px;
            color: #382052;
        }

        .profile-info small {
            color: #8A789B;
            font-size: 11px;
        }

        /* =================================
           6. STATISTICS CARDS
        ================================= */

        .section-heading {
            color: #382052;
            font-size: 19px;
            margin: 30px 0 17px;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 22px 18px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 4px 16px rgba(56,32,82,0.06);
            border: 1px solid #EEE6F5;
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 22px rgba(56,32,82,0.12);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .stat-info h3 {
            margin: 0 0 7px;
            font-size: 13px;
            color: #806D91;
        }

        .stat-info p {
            margin: 0;
            font-size: 27px;
            font-weight: bold;
        }

        .total-card .stat-icon {
            background: #E8DDF5;
        }

        .total-card .stat-info p {
            color: #70469B;
        }

        .pending-card .stat-icon {
            background: #FFF0D1;
        }

        .pending-card .stat-info p {
            color: #C18424;
        }

        .confirmed-card .stat-icon {
            background: #DDF3E5;
        }

        .confirmed-card .stat-info p {
            color: #27864C;
        }

        .cancelled-card .stat-icon {
            background: #FCE2E8;
        }

        .cancelled-card .stat-info p {
            color: #C04460;
        }

        /* =================================
           7. BOOKING MANAGEMENT PANEL
        ================================= */

        .booking-panel {
            background: white;
            padding: 25px;
            border-radius: 17px;
            box-shadow: 0 4px 18px rgba(56,32,82,0.06);
            border: 1px solid #EEE6F5;
        }

        .booking-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .booking-heading h2 {
            margin: 0;
            color: #382052;
            font-size: 20px;
        }

        .count-label {
            background: #F1E9F8;
            color: #70469B;
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        /* =================================
           8. SEARCH BOX
        ================================= */

        .search-box {
            margin-bottom: 22px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 14px 18px;
            border: 1px solid #E4D9EF;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            background: #FCFAFE;
            transition: 0.3s;
        }

        .search-box input:focus {
            border-color: #9B6BCB;
            box-shadow: 0 0 7px rgba(112,70,155,0.15);
        }

        /* =================================
           9. BOOKING TABLE
        ================================= */

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 15px 13px;
            text-align: left;
            border-bottom: 1px solid #F0EAF5;
            font-size: 13px;
        }

        th {
            background: #382052;
            color: white;
            font-size: 12px;
            white-space: nowrap;
        }

        th:first-child {
            border-radius: 8px 0 0 0;
        }

        th:last-child {
            border-radius: 0 8px 0 0;
        }

        tbody tr {
            transition: 0.2s;
        }

        tbody tr:hover {
            background: #FAF6FE;
        }

        .empty {
            padding: 35px;
            text-align: center;
            color: #806D91;
        }

        /* =================================
           10. BOOKING STATUS
        ================================= */

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-pending {
            background: #FFF0D1;
            color: #946319;
        }

        .status-confirmed {
            background: #DDF3E5;
            color: #247541;
        }

        .status-cancelled {
            background: #FCE2E8;
            color: #B02D4A;
        }

        select {
            padding: 8px;
            border: 1px solid #DDD1EA;
            border-radius: 7px;
            background: white;
            color: #382052;
            outline: none;
        }

        td button {
            padding: 9px 13px;
            background: #70469B;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        td button:hover {
            background: #382052;
        }

        /* =================================
           11. UPDATE MESSAGE
        ================================= */

        .success-message {
            background: #E1F5E8;
            color: #247541;
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        /* =================================
           12. RESPONSIVE DESIGN
        ================================= */

        @media (max-width: 1100px) {
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 750px) {
            .admin-layout {
                flex-direction: column;
            }

            .admin-sidebar {
                width: 100%;
                min-height: auto;
                padding: 20px;
            }

            .sidebar-bottom {
                margin-top: 10px;
                padding-top: 10px;
            }

            .admin-main {
                padding: 18px;
            }

            .top-header {
                align-items: flex-start;
            }
        }

        @media (max-width: 500px) {
            .stats-container {
                grid-template-columns: 1fr;
            }

            .welcome-text h1 {
                font-size: 22px;
            }

            .booking-panel {
                padding: 15px;
            }
        }

        /* =================================
   FOOTER
================================= */

.footer {
    text-align: center;

    color: #9B8BA7;

    font-size: 12px;

    padding: 20px;
}

    

/* =============================================
   DANCEHUB ADMIN - SHARED SIDEBAR & FOOTER THEME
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
.sidebar-note small { color: #BFA8D5; font-size: 10px; }
.sidebar-decoration { color: #E9A6C8; font-size: 23px; }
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
    .admin-sidebar, .sidebar {
        width: 100%;
        min-height: auto;
        flex: 0 0 auto;
    }
    .sidebar-bottom { margin-top: 12px; padding-top: 12px; }
}

</style>

</head>

<body>

<div class="admin-layout">

    
<!-- =================================
     SIDEBAR
================================== -->

<aside class="admin-sidebar">

    <div class="admin-logo">

        <div class="logo-icon">💃</div>

        <h2>DanceHub</h2>

        <p>ADMIN PORTAL</p>

    </div>

    <p class="sidebar-title">MAIN MENU</p>

    <a href="#overview" class="sidebar-link active">
        <span>📊</span>
        Dashboard
    </a>

    <a href="#bookings" class="sidebar-link">
        <span>📅</span>
        Manage Bookings
    </a>

    <a href="ManageTeachers.php" class="sidebar-link">
        <span>👩‍🏫</span>
        Manage Teachers
    </a>

    <a href="ManageDanceStyles.php" class="sidebar-link">
            <span>💃</span> Dance Styles
        </a>

    <a href="ManageMessages.php" class="sidebar-link">
        <span>💌</span>
        Contact Messages
    </a>

    <p class="sidebar-title">ACCOUNT</p>

    <a href="index.html" class="sidebar-link">
    <span>🌐</span> Main Website
</a>

    <a href="AdminLogout.php" class="sidebar-link">
        <span>🚪</span>
        Logout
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



    <!-- =================================
         MAIN DASHBOARD
    ================================== -->

    <main class="admin-main">

        <div class="content-container">


            <!-- TOP HEADER -->

            <div class="top-header">

                <div class="welcome-text">

                    <h1>Welcome to DanceHub 👋</h1>

                    <p>Manage your dance classes and bookings from here.</p>

                </div>

                <div class="admin-profile">

                    <div class="profile-icon">👤</div>

                    <div class="profile-info">

                        <strong>
                            <?php echo htmlspecialchars($_SESSION["admin_username"] ?? "Administrator"); ?>
                        </strong>

                        <small>Administrator</small>

                    </div>

                </div>

            </div>


            <!-- DASHBOARD OVERVIEW -->

            <section id="overview">

                <h2 class="section-heading">
                    📊 Dashboard Overview
                </h2>

                <div class="stats-container">

                    <div class="stat-card total-card">

                        <div class="stat-icon">📋</div>

                        <div class="stat-info">

                            <h3>Total Bookings</h3>

                            <p><?php echo $totalBookings; ?></p>

                        </div>

                    </div>


                    <div class="stat-card pending-card">

                        <div class="stat-icon">⏳</div>

                        <div class="stat-info">

                            <h3>Pending Bookings</h3>

                            <p><?php echo $pendingBookings; ?></p>

                        </div>

                    </div>


                    <div class="stat-card confirmed-card">

                        <div class="stat-icon">✓</div>

                        <div class="stat-info">

                            <h3>Confirmed Bookings</h3>

                            <p><?php echo $confirmedBookings; ?></p>

                        </div>

                    </div>


                    <div class="stat-card cancelled-card">

                        <div class="stat-icon">✕</div>

                        <div class="stat-info">

                            <h3>Cancelled Bookings</h3>

                            <p><?php echo $cancelledBookings; ?></p>

                        </div>

                    </div>

                </div>

            </section>


            <!-- BOOKING MANAGEMENT -->

            <section id="bookings">

                <div class="booking-panel">

                    <div class="booking-heading">

                        <h2>📅 Booking Management</h2>

                        <span class="count-label">

                            <?php echo $totalBookings; ?> Bookings

                        </span>

                    </div>


                    <!-- SUCCESS MESSAGE -->

                    <?php if (isset($_GET["updated"])): ?>

                        <div class="success-message">
                            ✓ Booking status updated successfully!
                        </div>

                    <?php endif; ?>


                    <!-- SEARCH -->

                    <div class="search-box">

                        <input
                            type="text"
                            id="bookingSearch"
                            placeholder="🔍 Search by name, email, dance style or teacher..."
                        >

                    </div>


                    <!-- BOOKINGS TABLE -->

                    <div class="table-wrapper">

                        <table>

                            <thead>

                                <tr>

                                    <th>Booking ID</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Dance Style</th>
                                    <th>Teacher</th>
                                    <th>Preferred Date</th>
                                    <th>Booking Date</th>
                                    <th>Status</th>
                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php if ($result && $result->num_rows > 0): ?>

                                    <?php while ($row = $result->fetch_assoc()): ?>

                                        <tr>

                                            <td>
                                                <?php echo htmlspecialchars($row['booking_id']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['full_name']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['email']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['phone']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['dance_style']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['teacher']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['preferred_date']); ?>
                                            </td>

                                            <td>
                                                <?php echo htmlspecialchars($row['booking_date']); ?>
                                            </td>


                                            <!-- STATUS -->

                                            <td>

                                                <?php
                                                    $status = $row['status'];
                                                    $statusClass = strtolower($status);
                                                ?>

                                                <span class="status-badge status-<?php echo htmlspecialchars($statusClass); ?>">

                                                    <?php echo htmlspecialchars($status); ?>

                                                </span>

                                            </td>


                                            <!-- UPDATE STATUS -->

                                            <td>

                                                <form method="POST" action="ViewBookings.php">

                                                    <input
                                                        type="hidden"
                                                        name="booking_id"
                                                        value="<?php echo (int)$row['booking_id']; ?>"
                                                    >

                                                    <select name="status" required>

                                                        <option value="Pending"
                                                            <?php echo $row['status'] === 'Pending' ? 'selected' : ''; ?>>
                                                            Pending
                                                        </option>

                                                        <option value="Confirmed"
                                                            <?php echo $row['status'] === 'Confirmed' ? 'selected' : ''; ?>>
                                                            Confirmed
                                                        </option>

                                                        <option value="Cancelled"
                                                            <?php echo $row['status'] === 'Cancelled' ? 'selected' : ''; ?>>
                                                            Cancelled
                                                        </option>

                                                    </select>

                                                    <button type="submit" name="update_status">
                                                        Update
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>

                                        <td colspan="10" class="empty">

                                            No bookings found.

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </section>


        </div>
<!-- Footer -->

        <div class="footer">
            <strong>DanceHub Administration</strong>
            <br>
            <span>✦ Dance • Create • Inspire ✦</span>
            <br>
            <small>© 2026 DanceHub. All rights reserved.</small>
        </div>
    </main>

</div>


<!-- =================================
     BOOKING SEARCH JAVASCRIPT
================================== -->

<script>

    const searchInput = document.getElementById("bookingSearch");

    searchInput.addEventListener("keyup", function () {

        const searchValue = this.value.toLowerCase();

        const rows = document.querySelectorAll("tbody tr");

        rows.forEach(function (row) {

            const rowText = row.textContent.toLowerCase();

            if (rowText.includes(searchValue)) {

                row.style.display = "";

            } else {

                row.style.display = "none";

            }

        });

    });

</script>


</body>

</html>

<?php
$conn->close();
?>
