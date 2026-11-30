
<?php
session_start();

require_once "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: contact.html");
    exit();
}

$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$message = trim($_POST["message"] ?? "");

if ($name === "" || $email === "" || $message === "") {
    die("Please fill in all fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Please enter a valid email address.");
}

if (strlen($name) > 100 || strlen($email) > 150) {
    die("Name or email is too long.");
}

$stmt = $conn->prepare(
    "INSERT INTO contact_messages (full_name, email, message)
     VALUES (?, ?, ?)"
);

$stmt->bind_param("sss", $name, $email, $message);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();

    header("Location: contact.html?sent=success");
    exit();
} else {
    $stmt->close();
    $conn->close();

    die("Unable to send your message. Please try again.");
}
?>
