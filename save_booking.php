
<?php

require_once "db_connect.php";

date_default_timezone_set("Asia/Colombo");

// Only accept form submissions
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: Booking.php");
    exit();
}

// Receive form data
$full_name = trim($_POST["full_name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$dance_style = trim($_POST["dance_style"] ?? "");
$teacher = trim($_POST["teacher"] ?? "");
$preferred_date = trim($_POST["preferred_date"] ?? "");
$message = trim($_POST["message"] ?? "");

// Validate customer information
if (
    $full_name === "" ||
    strlen($full_name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone) ||
    strlen($phone) > 20 ||
    $dance_style === "" ||
    $teacher === "" ||
    strlen($dance_style) > 100 ||
    strlen($teacher) > 100 ||
    strlen($message) > 5000
) {
    die("Invalid booking information. Please go back and check your details.");
}

// Validate date
$date = DateTime::createFromFormat('!Y-m-d', $preferred_date);

if (
    !$date ||
    $date->format('Y-m-d') !== $preferred_date ||
    $preferred_date < date('Y-m-d')
) {
    die("Please select a valid booking date.");
}

// Check that the selected style is active
// and the selected teacher is assigned to that style
$checkSql = "
    SELECT t.teacher_id
    FROM dance_styles d
    INNER JOIN dance_style_teachers dst
        ON d.style_id = dst.style_id
    INNER JOIN teachers t
        ON dst.teacher_id = t.teacher_id
    WHERE d.style_name = ?
      AND d.status = 'Active'
      AND t.teacher_name = ?
    LIMIT 1
";

$checkStmt = $conn->prepare($checkSql);

if (!$checkStmt) {
    die("Unable to validate your booking. Please try again.");
}

$checkStmt->bind_param("ss", $dance_style, $teacher);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows !== 1) {
    $checkStmt->close();
    die("Invalid dance style or teacher selection. Please return to the booking page and try again.");
}

$checkStmt->close();

// Save booking using a prepared statement
$sql = "INSERT INTO bookings
        (full_name, email, phone, dance_style, teacher, preferred_date, message)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to process your booking. Please try again.");
}

$stmt->bind_param(
    "sssssss",
    $full_name,
    $email,
    $phone,
    $dance_style,
    $teacher,
    $preferred_date,
    $message
);

if ($stmt->execute()) {

    $booking_id = $stmt->insert_id;

    function safe($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Booking Successful | DanceHub</title>

        <link rel="stylesheet" href="Style.css?v=5">

        <style>

            .success-container {
                max-width: 600px;
                margin: 60px auto;
                padding: 35px;
                background: #ffffff;
                color: #241438;
                border-radius: 20px;
                text-align: center;
                box-shadow: 0 10px 30px rgba(23, 13, 43, 0.15);
            }

            .success-container h2 {
                color: #70469B;
                font-size: 28px;
            }

            .success-container p {
                color: #382052;
                font-size: 16px;
            }

            .success-icon {
                font-size: 65px;
                color: #70469B;
            }

            .booking-details {
                text-align: left;
                background: #F8F5FC;
                color: #241438;
                padding: 20px;
                border-radius: 12px;
                margin: 20px 0;
                line-height: 2;
            }

            .booking-details strong {
                color: #70469B;
            }

            .success-container a {
                display: inline-block;
                padding: 12px 25px;
                background: linear-gradient(135deg, #70469B, #9B6BCB);
                color: #ffffff !important;
                text-decoration: none;
                border-radius: 25px;
                margin: 10px 5px;
                transition: 0.3s;
            }

            .success-container a:hover {
                background: linear-gradient(135deg, #382052, #70469B);
                transform: translateY(-2px);
            }

        </style>

    </head>

    <body>

        <div class="success-container">

            <div class="success-icon">✓</div>

            <h2>Booking Successful!</h2>

            <p>
                Thank you, <?php echo safe($full_name); ?>!
                Your dance class booking has been submitted successfully.
            </p>

            <div class="booking-details">

                <strong>Booking ID:</strong>
                <?php echo $booking_id; ?><br>

                <strong>Dance Style:</strong>
                <?php echo safe($dance_style); ?><br>

                <strong>Teacher:</strong>
                <?php echo safe($teacher); ?><br>

                <strong>Preferred Date:</strong>
                <?php echo safe($preferred_date); ?><br>

                <strong>Email:</strong>
                <?php echo safe($email); ?>

            </div>

            <p>We look forward to seeing you at DanceHub!</p>

            <a href="Booking.php">Book Another Class</a>

            <a href="Index.html">Back to Home</a>

        </div>

    </body>

    </html>

    <?php

} else {

    echo "Sorry! Your booking could not be completed. Please try again.";

}

$stmt->close();
$conn->close();

?>
