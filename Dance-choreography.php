<?php

require_once "db_connect.php";

// Retrieve active dance styles from the database
$sql = "SELECT * FROM dance_styles
        WHERE status = 'Active'
        ORDER BY style_id ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load dance styles: " . $conn->error);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dance Types & Choreography | DanceHub</title>

    <link rel="stylesheet" href="Style.css?v=4">

    <style>
        .header-row {
            gap: 450px;
        }
    </style>
</head>

<body>

    <!-- NAVIGATION BAR -->

    <nav class="navbar">

        <a href="index.html">🏠 Home</a>

        <a href="about.html">About Us</a>

        <a href="Dance-choreography.php">💃 Dance Styles</a>

        <a href="Teachers.php">👩‍🏫 Teachers</a>

        <a href="booking.php" class="nav-book-btn">Book Now</a>

        <a href="contact.html">✉️ Contact Us</a>

    </nav>


    <!-- HEADER -->

    <header>

        <div class="header-row">

            <div class="logo">PC</div>

            <div class="header-text">

                <h1>DanceHub</h1>

                <p>Your Gateway to Dance Knowledge</p>

            </div>

        </div>

    </header>


    <!-- MAIN CONTENT -->

    <main class="content">

        <!-- INTRODUCTION -->

        <section class="intro">

            <h2>Dance Types & Choreography</h2>

            <img src="Image2.jpg"
                 alt="Dance photo"
                 class="banner-img">


            <h3>Dance Choreography: Learn How Routines Are Created</h3>

            <p>
                Dance choreography is the art of designing and arranging
                movements to match music, rhythm, and emotion. Choreographers
                create sequences, formations, and expressions that tell a
                story or communicate a feeling through movement.
            </p>

            <p>
                Understanding choreography helps dancers develop
                coordination, musicality, and expression. Before exploring
                specific dance styles, learning the principles of choreography
                gives you a foundation to appreciate how different dance
                types are structured and performed.
            </p>

            <ul>
                <li>How movements and steps are combined into sequences</li>
                <li>Using rhythm, timing, and music to guide choreography</li>
                <li>Expressing emotions and storytelling through dance</li>
                <li>Formations and synchronization for group performances</li>
            </ul>


            <h3>Dance Types: Explore Styles and Movements</h3>

            <p>
                DanceHub features a wide variety of dance styles, ranging
                from traditional Sri Lankan dances to modern global forms.
                Each style has unique steps, movements, rhythm, and
                performance style.
            </p>

            <p>
                On this page, you can explore the different dance types
                and click on each to learn more about its history,
                choreography, and teachers. Whether you are a beginner
                or an advanced dancer, this page guides you to the style
                that fits your interests.
            </p>

            <ul>
                <li>Explore Sri Lankan traditional dances</li>
                <li>Discover modern and contemporary styles like hip-hop, ballroom, and K-pop</li>
                <li>Learn about the unique characteristics of each dance type</li>
                <li>Watch example videos and meet teachers for each style</li>
            </ul>

        </section>


        
<!-- DYNAMIC DANCE STYLE CARDS -->

<h2>Select a Dance Type</h2>

<section class="dance-box-container">

    <?php

    // Links to the individual dance style pages
    $dancePages = [
        'Sri Lankan Traditional Dance' => 'Srilankan-traditional-dance.html',
        'Ballroom Dance' => 'Ballroom.html',
        'Bollywood Dance' => 'Bollywood-dance.html',
        'Contemporary Dance' => 'Contemporary.html',
        'Hip Hop Dance' => 'Hip-Hop.html',
        'K-pop Dance' => 'K-Pop-dance.html',
        'Modern Dance' => 'Modern-dance.html',
        'Tap Dance' => 'Tap-dance.html',
        'Salsa Dance' => 'Salsa-dance.html'
    ];

    // Display each active dance style
    while ($dance = $result->fetch_assoc()) {

        $styleName = $dance['style_name'];

        

        $image = basename($dance['image'] ?? '');

$description = htmlspecialchars(
    $dance['description'] ?? '',
    ENT_QUOTES,
    'UTF-8'
);

// Check whether the image exists in DanceImages
$imagePath = "DanceImages/" . $image;

if (!is_file(__DIR__ . "/" . $imagePath)) {
    // Use the original main project folder for existing images
    $imagePath = $image;
}

$imagePath = htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8');
        $pageLink = $dancePages[$styleName]
    ?? "Dance-Details.php?id=" . (int)$dance['style_id'];
        ?>

        <div class="dance-box">

            <?php if (!empty($image)): ?>

    <img
    src="<?php echo $imagePath; ?>"
    alt="<?php echo htmlspecialchars($styleName, ENT_QUOTES, 'UTF-8'); ?>"
>

<?php endif; ?>

            <h3>
                <?php echo htmlspecialchars($styleName, ENT_QUOTES, 'UTF-8'); ?>
            </h3>

            <p>
                <?php echo $description; ?>
            </p>

            <a href="<?php echo htmlspecialchars($pageLink, ENT_QUOTES, 'UTF-8'); ?>"
               class="view-btn">
                View <?php echo htmlspecialchars($styleName, ENT_QUOTES, 'UTF-8'); ?>
            </a>

        </div>

        <?php
    }
    ?>

</section>



        <!-- TEACHERS AND BOOKING -->

        <section>

            <h2>Learn Dancing from Experienced Teachers</h2>

            <p>
                Explore dancing styles in depth and learn from experienced
                teachers. Book a class to experience the beauty of these dances.
            </p>

            <div class="banner-btn meet">

                <a href="Teachers.php">
                    👩‍🏫 Meet Your Teacher
                </a>

            </div>

            <div class="banner-btn book">

                <a href="Booking.php">
                    📘 Book Your Class
                </a>

            </div>

        </section>


        <!-- BACK BUTTON -->

        <br>

        <section>

            <button onclick="history.back()">⬅ Back</button>

        </section>

    </main>


    <!-- CREATIVE FOOTER - SAME AS INDEX.HTML -->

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


            <!-- QUICK LINKS -->

            <div class="footer-column">

                <h3>Explore</h3>

                <a href="index.html">🏠 Home</a>

                <a href="about.html">✨ About Us</a>

                <a href="Dance-choreography.php">💃 Dance Styles</a>

                <a href="Teachers.php">👩‍🏫 Our Teachers</a>

                <a href="Booking.php">📅 Book a Class</a>

            </div>


            <!-- SUPPORT LINKS -->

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
