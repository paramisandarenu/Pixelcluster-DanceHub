
<?php

require_once "db_connect.php";

// Get dance style ID from URL
$style_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$style_id || $style_id < 1) {
    die("Invalid dance style.");
}

// Retrieve dance style information
$sql = "SELECT * FROM dance_styles
        WHERE style_id = ?
        AND status = 'Active'
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to load dance information.");
}

$stmt->bind_param("i", $style_id);
$stmt->execute();

$result = $stmt->get_result();
$dance = $result->fetch_assoc();

if (!$dance) {
    die("Dance style not found or unavailable.");
}

// Escape output
function safe($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$styleName = $dance['style_name'];
$image = basename($dance['image'] ?? "");

// Check whether the image exists in DanceImages
$imagePath = "DanceImages/" . $image;

if (!is_file(__DIR__ . "/" . $imagePath)) {
    // Use the original project folder for existing images
    $imagePath = $image;
}
$origin = $dance['origin'] ?? "";
$description = $dance['description'] ?? "";
$difficulty = $dance['difficulty_level'] ?? "";

$stmt->close();
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo safe($styleName); ?> | DanceHub</title>

    <link rel="stylesheet" href="Style.css?v=5">

    <style>

        body {
            background: #F8F5FC;
            color: #241438;
        }

        .details-container {
            max-width: 1050px;
            margin: 55px auto;
            padding: 35px;
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 10px 30px rgba(36, 20, 56, 0.12);
        }

        .details-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .details-heading h2 {
            color: #70469B;
            font-size: 34px;
        }

        .details-image {
            display: block;
            width: 100%;
            max-height: 430px;
            object-fit: cover;
            border-radius: 18px;
            margin-bottom: 30px;
        }

        .details-section {
            margin: 25px 0;
            padding: 22px;
            background: #F8F5FC;
            border-left: 5px solid #9B6BCB;
            border-radius: 12px;
        }

        .details-section h3 {
            color: #70469B;
            margin-bottom: 12px;
        }

        .details-section p {
            line-height: 1.8;
            color: #382052;
        }

        .difficulty {
            display: inline-block;
            padding: 9px 20px;
            background: #E8DDF5;
            color: #70469B;
            border-radius: 25px;
            font-weight: bold;
        }

        .details-buttons {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 35px;
        }

        .details-buttons a {
            display: inline-block;
            padding: 13px 27px;
            text-decoration: none;
            color: white;
            background: linear-gradient(135deg, #70469B, #9B6BCB);
            border-radius: 25px;
            font-weight: bold;
            transition: 0.3s;
        }

        .details-buttons a:hover {
            background: linear-gradient(135deg, #382052, #70469B);
            transform: translateY(-3px);
        }

        @media (max-width: 600px) {

            .details-container {
                margin: 25px 12px;
                padding: 20px;
            }

            .details-heading h2 {
                font-size: 26px;
            }

        }

    </style>

</head>

<body>

    <!-- NAVIGATION -->

    <nav class="navbar">

        <a href="Index.html">🏠 Home</a>

        <a href="about.html">About Us</a>

        <a href="Dance-choreography.php">💃 Dance Styles</a>

        <a href="Teachers.php">👩‍🏫 Teachers</a>

        <a href="Booking.php" class="nav-book-btn">Book Now</a>

        <a href="contact.html">✉️ Contact Us</a>

    </nav>


    <!-- HEADER -->

    <header>

        <div class="header-row">

            <div class="logo">PC</div>

            <div class="header-text">

                <h1>DanceHub</h1>

                <p>Discover Your Rhythm</p>

            </div>

        </div>

    </header>


    <!-- DANCE INFORMATION -->

    <main class="details-container">

        <div class="details-heading">

            <h2>💃 <?php echo safe($styleName); ?></h2>

            <p>Explore the beauty and movements of this dance style.</p>

        </div>


        <?php if (!empty($imagePath)): ?>

    <img
        src="<?php echo safe($imagePath); ?>"
        alt="<?php echo safe($styleName); ?>"
        class="details-image"
    >

<?php endif; ?>


        <div class="details-section">

            <h3>🌍 Origin</h3>

            <p>
                <?php echo $origin !== "" ? nl2br(safe($origin)) : "Origin information has not been added yet."; ?>
            </p>

        </div>


        <div class="details-section">

            <h3>✨ About This Dance</h3>

            <p>
                <?php echo $description !== "" ? nl2br(safe($description)) : "More information about this dance style will be available soon."; ?>
            </p>

        </div>


        <div class="details-section">

            <h3>🎯 Difficulty Level</h3>

            <span class="difficulty">

                <?php echo $difficulty !== "" ? safe($difficulty) : "Not specified"; ?>

            </span>

        </div>


        <div class="details-buttons">

            <a href="Booking.php?style_id=<?php echo (int)$style_id; ?>">
                📅 Book This Dance Class
            </a>

            <a href="Dance-choreography.php">
                💃 Explore Other Dance Styles
            </a>

        </div>

    </main>


    <!-- FOOTER -->

    <footer class="site-footer">

        <div class="footer-bottom">

            <p>© 2026 DanceHub. All Rights Reserved.</p>

            <p>Made with 💜 for everyone who loves dance.</p>

        </div>

    </footer>

</body>

</html>
