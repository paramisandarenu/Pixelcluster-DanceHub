
<?php
require_once "db_connect.php";

// ========================================
// SAFE OUTPUT
// ========================================

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// ========================================
// FIND TEACHER PHOTO
// ========================================

function getTeacherPhoto($imagePath, $teacherId) {

    $extensions = ["jpg", "jpeg", "png", "webp"];

    $possiblePaths = [];

    // 1. New uploaded image: filename saved in database
    if (!empty($imagePath)) {

        $imagePath = str_replace("\\", "/", trim($imagePath));
        $imagePath = basename($imagePath);

        $possiblePaths[] = "TeacherImages/" . $imagePath;

        // Also check main project folder
        $possiblePaths[] = $imagePath;
    }

    // 2. Existing teacher images in main folder
    foreach ($extensions as $extension) {
        $possiblePaths[] = "teacher" . $teacherId . "." . $extension;
    }

    // 3. Existing teacher images in TeacherImages folder
    foreach ($extensions as $extension) {
        $possiblePaths[] = "TeacherImages/teacher" . $teacherId . "." . $extension;
    }

    // 4. Return first existing image
    foreach ($possiblePaths as $path) {

        $fullPath = __DIR__ . "/" . $path;

        if (is_file($fullPath)) {
            return $path;
        }
    }

    return null;
}
// ========================================
// FETCH TEACHERS AND DANCE STYLES
// ========================================

$sql = "
    SELECT
        t.teacher_id,
        t.teacher_name,
        t.image,
        t.qualification,
        t.experience,
        t.description,
        d.style_id,
        d.style_name

    FROM teachers t

    LEFT JOIN dance_style_teachers dst
        ON t.teacher_id = dst.teacher_id

    LEFT JOIN dance_styles d
        ON dst.style_id = d.style_id
        AND d.status = 'Active'

    ORDER BY t.teacher_id ASC, d.style_name ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load teachers: " . e($conn->error));
}

// ========================================
// GROUP TEACHERS AND THEIR STYLES
// ========================================

$teachers = [];

while ($row = $result->fetch_assoc()) {

    $teacherId = $row["teacher_id"];

    if (!isset($teachers[$teacherId])) {

        $teachers[$teacherId] = [
            "teacher_id" => $teacherId,
            "teacher_name" => $row["teacher_name"],
            "image" => $row["image"],
            "qualification" => $row["qualification"],
            "experience" => $row["experience"],
            "description" => $row["description"],
            "styles" => []
        ];
    }

    if (!empty($row["style_id"])) {

        $teachers[$teacherId]["styles"][] = [
            "style_id" => $row["style_id"],
            "style_name" => $row["style_name"]
        ];
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Professional Teachers | DanceHub</title>

    <meta name="description"
        content="Meet the professional dance teachers at DanceHub and book your favourite dance class.">

    <link rel="stylesheet" href="Style.css?v=4">

    <style>

/* ========================================
   HEADER
======================================== */

.header-row {
    gap: 400px;
}


/* ========================================
   INTRODUCTION
======================================== */

.teachers-intro {
    text-align: center;
    margin: 35px auto;
    max-width: 850px;
}

.teachers-intro h2 {
    color: #382052;
    font-size: 30px;
    margin-bottom: 15px;
}

.teachers-intro p {
    color: #62536F;
    line-height: 1.8;
    font-size: 16px;
}


/* ========================================
   TEACHER GRID
======================================== */

.dance-box-container {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 30px;
    width: 100%;
    max-width: 1150px;
    margin: 40px auto;
    align-items: stretch;
}


/* ========================================
   TEACHER CARD
======================================== */

.teacher-card {
    display: flex !important;
    flex-direction: column;
    align-items: center;
    text-align: center;

    background: linear-gradient(
        145deg,
        #FFFFFF,
        #F3EAFB
    );

    border: 1px solid #E8DDF5;
    border-radius: 24px;

    padding: 28px 20px;
    margin: 0 !important;

    min-width: 0;
    overflow: hidden;

    box-shadow: 0 8px 25px rgba(36, 20, 56, 0.10);

    transition: all 0.35s ease;
}

.teacher-card:hover {
    transform: translateY(-9px);
    box-shadow: 0 18px 38px rgba(112, 70, 155, 0.22);
    border-color: #C5A5E8;
}


/* ========================================
   TEACHER PHOTO
======================================== */

.teacher-left {
    width: 100%;
    display: flex;
    justify-content: center;
    margin-bottom: 18px;
}

.teacher-photo,
.teacher-avatar {
    width: 165px;
    height: 165px;

    border-radius: 50%;
    object-fit: cover;

    border: 6px solid #E8DDF5;

    box-shadow: 0 7px 20px rgba(56, 32, 82, 0.18);
}

.teacher-photo {
    display: block;
}

.teacher-avatar {
    background: linear-gradient(
        135deg,
        #70469B,
        #9B6BCB,
        #D779AC
    );

    color: white;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 42px;
    font-weight: bold;
}


/* ========================================
   TEACHER INFORMATION
======================================== */

.teacher-right {
    width: 100%;
    text-align: center;
}

.teacher-right h3 {
    color: #382052;
    font-size: 21px;
    margin: 8px 0 12px;
}

.teacher-role {
    display: inline-block;
    background: #382052;
    color: white !important;

    padding: 7px 15px;
    border-radius: 20px;

    font-size: 12px !important;
    font-weight: bold;
    letter-spacing: 0.5px;
}

.teacher-right p {
    color: #51405F;
    line-height: 1.7;
    margin: 10px 0;
    font-size: 14px;
}

.teacher-right strong {
    color: #382052;
}


/* ========================================
   DANCE STYLE LABELS
======================================== */

.teacher-style-list {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 8px;
    margin: 15px 0;
}

.teacher-style-item {
    background: #E8DDF5;
    color: #382052;

    padding: 8px 13px;
    border-radius: 20px;

    font-size: 12px;
    font-weight: bold;
}


/* ========================================
   BOOKING BUTTONS
======================================== */

.teacher-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    width: 100%;
    margin-top: 20px;
}

.teacher-actions a {
    display: block;

    background: linear-gradient(
        135deg,
        #70469B,
        #9B6BCB
    );

    color: white;

    padding: 12px 15px;
    border-radius: 25px;

    text-decoration: none;
    font-size: 13px;
    font-weight: bold;

    transition: all 0.3s ease;
}

.teacher-actions a:hover {
    background: linear-gradient(
        135deg,
        #382052,
        #70469B
    );

    transform: scale(1.04);
}


/* ========================================
   NO TEACHERS
======================================== */

.no-teachers {
    grid-column: 1 / -1;
    text-align: center;
    padding: 45px 25px;

    background: linear-gradient(
        135deg,
        #E8DDF5,
        #F8F5FC
    );

    border-radius: 20px;
    color: #382052;
}

.no-teachers h3 {
    margin-bottom: 12px;
}


/* ========================================
   BOOKING BANNER
======================================== */

.banner-btn.book {
    text-align: center;
    margin: 45px auto;
}


/* ========================================
   RESPONSIVE DESIGN
======================================== */

@media (max-width: 950px) {

    .dance-box-container {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .header-row {
        gap: 30px;
    }

}

@media (max-width: 600px) {

    .dance-box-container {
        grid-template-columns: 1fr;
        padding: 0 10px;
    }

    .teacher-card {
        padding: 25px 18px;
    }

    .teachers-intro h2 {
        font-size: 24px;
    }

    .teacher-photo,
    .teacher-avatar {
        width: 145px;
        height: 145px;
    }

}

    </style>

</head>

<body>


<!-- ========================================
     NAVIGATION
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

            <h1>Professional Dance Teachers</h1>

            <p>Meet the experts and book your class today!</p>

        </div>

    </div>

</header>


<!-- ========================================
     MAIN CONTENT
======================================== -->

<main class="content">


<section class="teachers-intro">

    <h2>✨ Meet Our Professional Dance Teachers</h2>

    <p>
        Every great dancer has a great teacher.
        Meet our passionate instructors, explore their
        dance specialities and discover the joy of dancing
        with DanceHub.
    </p>

</section>


<!-- ========================================
     TEACHER CARDS
======================================== -->

<div class="dance-box-container">

<?php if (count($teachers) > 0): ?>

    <?php foreach ($teachers as $teacher): ?>

        <?php
            $photo = getTeacherPhoto(
                $teacher["image"],
                $teacher["teacher_id"]
            );
        ?>

        <div class="teacher-card">


            <!-- TEACHER PHOTO -->

            <div class="teacher-left">

                <?php if ($photo): ?>

                    <img
                        src="<?php echo e($photo); ?>?v=<?php echo filemtime(__DIR__ . '/' . $photo); ?>"
                        alt="<?php echo e($teacher["teacher_name"]); ?>"
                        class="teacher-photo"
                        loading="lazy"
                    >

                <?php else: ?>

                    <div class="teacher-avatar">

                        <?php

                            $nameParts = explode(
                                " ",
                                trim($teacher["teacher_name"])
                            );

                            $initials = "";

                            foreach ($nameParts as $part) {

                                if ($part !== "") {
                                    $initials .= strtoupper(
                                        substr($part, 0, 1)
                                    );
                                }
                            }

                            echo e(substr($initials, 0, 2));

                        ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- TEACHER DETAILS -->

            <div class="teacher-right">

                <p class="teacher-role">
                    💜 DANCE INSTRUCTOR
                </p>

                <h3>
                    <?php echo e($teacher["teacher_name"]); ?>
                </h3>


                <!-- DANCE STYLES -->

                <p>
                    <strong>💃 Dance Specialities</strong>
                </p>

                <?php if (count($teacher["styles"]) > 0): ?>

                    <div class="teacher-style-list">

                        <?php foreach ($teacher["styles"] as $style): ?>

                            <span class="teacher-style-item">
                                <?php echo e($style["style_name"]); ?>
                            </span>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p>No dance styles assigned yet.</p>

                <?php endif; ?>


                <!-- QUALIFICATION -->

                <?php if (!empty($teacher["qualification"])): ?>

                    <p>
                        🎓 <strong>Qualification</strong><br>
                        <?php echo e($teacher["qualification"]); ?>
                    </p>

                <?php endif; ?>


                <!-- EXPERIENCE -->

                <?php if (
                    $teacher["experience"] !== null &&
                    $teacher["experience"] !== ""
                ): ?>

                    <p>
                        ⭐ <strong>Experience</strong><br>

                        <?php

                            $experience = trim(
                                (string)$teacher["experience"]
                            );

                            if (is_numeric($experience)) {
                                echo e($experience . " Years");
                            } else {
                                echo e($experience);
                            }

                        ?>

                    </p>

                <?php endif; ?>


                <!-- DESCRIPTION -->

                <?php if (!empty($teacher["description"])): ?>

                    <p class="teacher-description">
                        <?php
                            echo nl2br(e($teacher["description"]));
                        ?>
                    </p>

                <?php endif; ?>


                <!-- BOOKING BUTTONS -->

                <?php if (count($teacher["styles"]) > 0): ?>

                    <div class="teacher-actions">

                        <?php foreach ($teacher["styles"] as $style): ?>

                            <a href="Booking.php?style_id=<?php echo (int)$style["style_id"]; ?>&teacher_id=<?php echo (int)$teacher["teacher_id"]; ?>">

                                📘 Book <?php echo e($style["style_name"]); ?>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="no-teachers">

        <h3>👩‍🏫 No Teachers Available Yet</h3>

        <p>
            Our dance teachers will appear here
            once they are added through the administration panel.
        </p>

    </div>

<?php endif; ?>

</div>


<!-- BOOKING BANNER -->

<div class="banner-btn book">

    <a href="Booking.php">
        📘 Book Your Class
    </a>

</div>


<!-- BACK BUTTON -->

<section>

    <button onclick="history.back()">
        ⬅ Back
    </button>

</section>


</main>


<!-- ========================================
     FOOTER
======================================== -->

<footer class="site-footer">

    <div class="footer-container">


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


        <div class="footer-column">

            <h3>Explore</h3>

            <a href="index.html">🏠 Home</a>
            <a href="about.html">✨ About Us</a>
            <a href="Dance-choreography.php">💃 Dance Styles</a>
            <a href="Teachers.php">👩‍🏫 Our Teachers</a>
            <a href="Booking.php">📅 Book a Class</a>

        </div>


        <div class="footer-column">

            <h3>Help & Support</h3>

            <a href="help.html">❓ Help Center</a>
            <a href="settings.html">⚙️ Settings</a>
            <a href="troubleshoot.html">🛠️ Troubleshooting</a>
            <a href="contact.html">✉️ Contact Us</a>

        </div>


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


    <div class="footer-bottom">

        <p>© 2026 DanceHub. All Rights Reserved.</p>

        <p>Made with 💜 for everyone who loves dance.</p>

    </div>

</footer>


</body>
</html>
