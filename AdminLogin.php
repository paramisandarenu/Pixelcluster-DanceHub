
<?php
session_start();

require_once "db_connect.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT admin_id, password_hash FROM admins WHERE username = ?"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $stmt->bind_result($adminId, $storedHash);

    if ($stmt->fetch() && password_verify($password, $storedHash)) {

        session_regenerate_id(true);

        $_SESSION["admin_logged_in"] = true;
        $_SESSION["admin_id"] = $adminId;
        $_SESSION["admin_username"] = $username;

        $stmt->close();
        $conn->close();

        header("Location: ViewBookings.php");
        exit();

    } else {
        $error = "Invalid username or password.";
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>DanceHub | Admin Login</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: Arial, sans-serif;

    background:
        radial-gradient(circle at 15% 20%, #70469B 0%, transparent 35%),
        radial-gradient(circle at 85% 80%, #9B6BCB 0%, transparent 35%),
        linear-gradient(135deg, #170D2B, #241438, #382052);

    padding: 20px;
}

/* Background decorative circles */

body::before,
body::after {
    content: "";
    position: fixed;
    border-radius: 50%;
    background: rgba(232, 221, 245, 0.07);
    pointer-events: none;
}

body::before {
    width: 250px;
    height: 250px;
    top: -80px;
    left: -70px;
}

body::after {
    width: 320px;
    height: 320px;
    bottom: -120px;
    right: -100px;
}

/* Login card */

.login-container {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 440px;
    padding: 42px 38px;

    background: rgba(248, 245, 252, 0.98);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: 22px;

    box-shadow: 0 20px 60px rgba(0,0,0,0.35);
}

/* Logo */

.logo {
    text-align: center;
    font-size: 34px;
    font-weight: bold;
    letter-spacing: 1px;

    background: linear-gradient(90deg, #70469B, #D779AC);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;

    margin-bottom: 8px;
}

.logo-icon {
    text-align: center;
    font-size: 35px;
    margin-bottom: 12px;
}

.subtitle {
    text-align: center;
    color: #806D92;
    font-size: 13px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 32px;
}

/* Heading */

h2 {
    text-align: center;
    color: #241438;
    font-size: 25px;
    margin-bottom: 10px;
}

.description {
    text-align: center;
    color: #897C96;
    font-size: 14px;
    margin-bottom: 30px;
    line-height: 1.5;
}

/* Form */

label {
    display: block;
    margin-bottom: 9px;
    font-size: 14px;
    font-weight: bold;
    color: #382052;
}

.input-group {
    position: relative;
    margin-bottom: 22px;
}

input {
    width: 100%;
    padding: 14px 15px;

    background: #FFFFFF;
    border: 1px solid #DED1EB;
    border-radius: 10px;

    font-size: 14px;
    color: #241438;

    transition: 0.3s;
}

input::placeholder {
    color: #B1A4BE;
}

input:focus {
    outline: none;
    border-color: #9B6BCB;
    box-shadow: 0 0 0 4px rgba(155,107,203,0.13);
}

/* Login button */

button {
    width: 100%;
    padding: 15px;
    margin-top: 5px;

    border: none;
    border-radius: 10px;

    background: linear-gradient(100deg, #70469B, #9B6BCB, #D779AC);
    color: white;

    font-size: 16px;
    font-weight: bold;
    letter-spacing: 0.5px;

    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(112,70,155,0.3);
}

/* Error message */

.error {
    padding: 13px;
    margin-bottom: 22px;

    background: #FCE8F0;
    color: #A12B5B;

    border: 1px solid #F1BBD0;
    border-radius: 9px;

    text-align: center;
    font-size: 14px;
}

/* Footer */

.footer {
    margin-top: 28px;
    padding-top: 20px;

    border-top: 1px solid #E9DFF1;

    text-align: center;
    color: #998BA5;
    font-size: 12px;
}

.footer span {
    display: block;
    margin-top: 7px;
    color: #9B6BCB;
    font-weight: bold;
}

/* Responsive */

@media (max-width: 480px) {

    .login-container {
        padding: 32px 23px;
    }

    .logo {
        font-size: 30px;
    }

    h2 {
        font-size: 23px;
    }
}

/* Password visibility */

.password-wrapper {
    position: relative;
    width: 100%;
}

.password-wrapper input {
    padding-right: 48px;
}

.toggle-password {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 19px;
    color: #70469B;
    user-select: none;
}

.toggle-password:hover {
    color: #D779AC;
}

</style>
</head>

<body>

<div class="login-container">

    <div class="logo-icon">✦</div>

    <div class="logo">DanceHub</div>

    <div class="subtitle">
        Admin Management Portal
    </div>

    <h2>Welcome Back!</h2>

    <p class="description">
        Sign in to manage your DanceHub platform.
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label for="username">Username</label>

<div class="input-group">
    <input
        type="text"
        id="username"
        name="username"
        placeholder="Enter admin username"
        autocomplete="username"
        required
    >
</div>

        <label for="password">Password</label>

        <div class="input-group">
            <div class="password-wrapper">
    <input
        type="password"
        id="password"
        name="password"
        placeholder="Enter admin password"
        autocomplete="current-password"
        required
    >

    <span class="toggle-password" onclick="togglePassword()">
        <span id="eyeIcon">👁</span>
    </span>
        </div>
    </div>

        <button type="submit">
            ✧ &nbsp; Sign In to Dashboard
        </button>

    </form>

    <div class="footer">
        © 2026 DanceHub. All Rights Reserved.
        <span>✦ Dance • Create • Inspire ✦</span>
    </div>

</div>

<script>
function togglePassword() {

    const passwordInput = document.getElementById("password");
    const eyeIcon = document.getElementById("eyeIcon");

    if (passwordInput.type === "password") {

        passwordInput.type = "text";
        eyeIcon.textContent = "🙈";

    } else {

        passwordInput.type = "password";
        eyeIcon.textContent = "👁";

    }
}
</script>
</body>
</html>
