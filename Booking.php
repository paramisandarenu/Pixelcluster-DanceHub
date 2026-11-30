
<?php
require_once "db_connect.php";

// ========================================
// FETCH ACTIVE DANCE STYLES AND TEACHERS
// ========================================

$sql = "
    SELECT
        d.style_id,
        d.style_name,
        t.teacher_id,
        t.teacher_name
    FROM dance_styles d
    LEFT JOIN dance_style_teachers dst
        ON d.style_id = dst.style_id
    LEFT JOIN teachers t
        ON dst.teacher_id = t.teacher_id
    WHERE d.status = 'Active'
    ORDER BY d.style_id ASC, t.teacher_name ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load booking information: " . $conn->error);
}

$styles = [];
$teachersByStyle = [];

while ($row = $result->fetch_assoc()) {

    $styleId = (int)$row["style_id"];

    if (!isset($styles[$styleId])) {
        $styles[$styleId] = [
            "style_id" => $styleId,
            "style_name" => $row["style_name"]
        ];

        $teachersByStyle[$styleId] = [];
    }

    if (!empty($row["teacher_id"])) {
        $teachersByStyle[$styleId][] = [
            "teacher_id" => (int)$row["teacher_id"],
            "teacher_name" => $row["teacher_name"]
        ];
    }
}

// ========================================
// READ SELECTED STYLE AND TEACHER FROM URL
// ========================================

$selectedStyleId = isset($_GET["style_id"])
    ? (int)$_GET["style_id"]
    : 0;

$selectedTeacherId = isset($_GET["teacher_id"])
    ? (int)$_GET["teacher_id"]
    : 0;

// Confirm that the requested style exists
if (!isset($styles[$selectedStyleId])) {
    $selectedStyleId = 0;
    $selectedTeacherId = 0;
}

// Confirm that the teacher is assigned to that style
if ($selectedStyleId > 0 && $selectedTeacherId > 0) {

    $validTeacher = false;

    foreach ($teachersByStyle[$selectedStyleId] as $teacher) {

        if ($teacher["teacher_id"] === $selectedTeacherId) {
            $validTeacher = true;
            break;
        }
    }

    if (!$validTeacher) {
        $selectedTeacherId = 0;
    }
}

// Safe output helper
function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Booking Classes | DanceHub</title>

    <meta name="description"
        content="Book your favourite dance class at DanceHub.">

    <link rel="stylesheet" href="Style.css?v=4">

    <style>

        .header-row {
            gap: 430px;
        }

        #teacher:disabled {
            background-color: #eeeeee;
            cursor: not-allowed;
        }

        .booking-selection-message {
            background: #E8DDF5;
            color: #382052;
            border-left: 4px solid #9B6BCB;
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .booking-selection-message strong {
            color: #70469B;
        }

    </style>

</head>


<body>


<!-- ========================================
     NAVIGATION BAR
======================================== -->

<nav class="navbar">

    <a href="index.html">🏠 Home</a>

    <a href="about.html">About Us</a>

    <a href="Dance-choreography.php">💃 Dance Styles</a>

    <a href="Teachers.php">👩‍🏫 Teachers</a>

    <a href="Booking.php" class="nav-book-btn">Book Now</a>

    <a href="contact.html">✉️ Contact Us</a>

</nav>


<!-- ========================================
     HEADER
======================================== -->

<header>

    <div class="header-row">

        <div class="logo">PC</div>

        <div class="header-text">

            <h1>Book Your Dance Class</h1>

        </div>

    </div>

</header>


<!-- ========================================
     MAIN CONTENT
======================================== -->

<main class="content">


    <!-- BOOKING HERO SECTION -->

    <div class="booking-hero">

        <div class="booking-hero-icon">💃</div>

        <h1>Your Dance Journey Starts Here</h1>

        <p>
            Discover your rhythm, express your creativity, and learn
            from passionate dance instructors. Book your favourite
            dance class today!
        </p>

        <span class="hero-decoration">
            ✦ Dance • Create • Inspire ✦
        </span>

    </div>


    <!-- BOOKING FORM -->

    <div class="booking-container">

        <h2>Class Booking Form</h2>


        <?php if ($selectedStyleId > 0 && $selectedTeacherId > 0): ?>

            <div class="booking-selection-message">

                ✨ You selected a class with your chosen instructor.
                Your dance style and teacher have been selected automatically.

            </div>

        <?php endif; ?>


        <form id="bookingForm"
              method="POST"
              action="save_booking.php">


            <!-- FULL NAME -->

            <label for="full_name">Full Name :</label>

            <input
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Enter your name"
                required
            >


            <!-- EMAIL -->

            <label for="email">Email :</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                required
            >


            <!-- PHONE -->

            <label for="phone">Phone Number :</label>

            <input
                type="tel"
                id="phone"
                name="phone"
                placeholder="Enter your phone number"
                required
            >


            <!-- DANCE STYLE -->

            <label for="dance_style">Select Dance Style :</label>

            <select
                id="dance_style"
                name="dance_style"
                required
            >

                <option value="">-- Select Dance Style --</option>

                <?php foreach ($styles as $style): ?>

                    <option
                        value="<?php echo e($style["style_name"]); ?>"
                        data-style-id="<?php echo (int)$style["style_id"]; ?>"
                        <?php
                        echo ($selectedStyleId === (int)$style["style_id"])
                            ? "selected"
                            : "";
                        ?>
                    >

                        <?php echo e($style["style_name"]); ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <!-- TEACHER -->

            <label for="teacher">Select Teacher :</label>

            <select
                id="teacher"
                name="teacher"
                required
                disabled
            >

                <option value="">
                    -- Select a Dance Style First --
                </option>

            </select>


            <!-- PREFERRED DATE -->

            <label for="preferred_date">Preferred Date :</label>

            <input
                type="date"
                id="preferred_date"
                name="preferred_date"
                required
            >


            <!-- MESSAGE -->

            <label for="message">Message (Optional) :</label>

            <textarea
                id="message"
                name="message"
                placeholder="Any special request..."
            ></textarea>


            <!-- SUBMIT BUTTON -->

            <button type="submit" class="book">
                📘 Confirm Booking
            </button>


        </form>

    </div>


    <!-- BACK BUTTON -->

    <section>

        <button onclick="history.back()">⬅ Back</button>

    </section>


</main>


<!-- ========================================
     JAVASCRIPT
======================================== -->

<script>

// ========================================
// TEACHERS FROM DATABASE
// ========================================

const teachersByStyle = <?php
echo json_encode(
    $teachersByStyle,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);
?>;


const danceStyle = document.getElementById("dance_style");

const teacherSelect = document.getElementById("teacher");


// Selected teacher passed from Teachers.php
const requestedTeacherId = <?php echo (int)$selectedTeacherId; ?>;


// ========================================
// UPDATE TEACHERS WHEN STYLE CHANGES
// ========================================

function updateTeachers(selectedTeacher = 0) {

    const selectedOption = danceStyle.options[danceStyle.selectedIndex];

    const styleId = selectedOption
        ? selectedOption.dataset.styleId
        : "";

    teacherSelect.innerHTML = "";

    if (!styleId) {

        teacherSelect.disabled = true;

        teacherSelect.add(
            new Option("-- Select a Dance Style First --", "")
        );

        return;
    }

    const availableTeachers = teachersByStyle[styleId] || [];

    if (availableTeachers.length === 0) {

        teacherSelect.disabled = true;

        teacherSelect.add(
            new Option("-- No Teachers Available --", "")
        );

        return;
    }

    teacherSelect.disabled = false;

    teacherSelect.add(
        new Option("-- Select Teacher --", "")
    );

    availableTeachers.forEach(function(teacher) {

        const option = new Option(
            teacher.teacher_name,
            teacher.teacher_name
        );

        option.dataset.teacherId = teacher.teacher_id;

        if (
            Number(teacher.teacher_id) === Number(selectedTeacher)
        ) {
            option.selected = true;
        }

        teacherSelect.add(option);

    });

}


// ========================================
// STYLE CHANGE EVENT
// ========================================

danceStyle.addEventListener("change", function() {

    updateTeachers(0);

});


// ========================================
// LOAD INITIAL SELECTION
// ========================================

updateTeachers(requestedTeacherId);


// ========================================
// PREVENT PAST DATE SELECTION
// ========================================

const dateInput = document.getElementById("preferred_date");

const today = new Date();

const localDate = new Date(
    today.getTime() - today.getTimezoneOffset() * 60000
).toISOString().split("T")[0];

dateInput.min = localDate;


</script>


<!-- ========================================
     CREATIVE FOOTER
======================================== -->

<footer class="site-footer">

    <div class="footer-container">


        <!-- BRAND INFORMATION -->

        <div class="footer-column footer-brand">

            <h2>💃 DanceHub</h2>

            <p>
                Discover your rhythm, explore different dance styles
                and enjoy learning about the beauty of dance.
            </p>

            <p class="footer-tagline">
                ✦ Dance • Create • Inspire ✦
            </p>

        </div>


        <!-- EXPLORE LINKS -->

        <div class="footer-column">

            <h3>Explore</h3>

            <a href="index.html">🏠 Home</a>

            <a href="about.html">✨ About Us</a>

            <a href="Dance-choreography.php">💃 Dance Styles</a>

            <a href="Teachers.php">👩‍🏫 Our Teachers</a>

            <a href="Booking.php">📅 Book a Class</a>

        </div>


        <!-- HELP AND SUPPORT -->

        <div class="footer-column">

            <h3>Help & Support</h3>

            <a href="help.html">❓ Help Center</a>

            <a href="settings.html">⚙️ Settings</a>

            <a href="troubleshoot.html">🛠️ Troubleshooting</a>

            <a href="contact.html">✉️ Contact Us</a>

        </div>


        <!-- ADMINISTRATION -->

        <div class="footer-column">

            <h3>Administration</h3>

            <p>
                Manage DanceHub through the administrator portal.
            </p>

            <a href="AdminLogin.php" class="admin-link">
                🔐 Admin Portal →
            </a>

        </div>


    </div>


    <!-- FOOTER BOTTOM -->

    <div class="footer-bottom">

        <p>© 2026 DanceHub. All Rights Reserved.</p>

        <p>Made with 💜 for everyone who loves dance.</p>

    </div>

</footer>


</body>

</html>
