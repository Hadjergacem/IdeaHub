
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../login.html");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: ../login.html?error=invalid");
    exit;
}

$sql = "SELECT * FROM users WHERE email = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$email]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user["password_hash"])) {
    header("Location: ../login.html?error=invalid");
    exit;
}

if ($user["role"] !== "admin" && $user["role"] !== "member") {
    header("Location: ../login.html?error=invalid");
    exit;
}

session_regenerate_id(true);

$_SESSION["user_id"] = $user["id"];
$_SESSION["username"] = $user["username"];
$_SESSION["role"] = $user["role"];

if ($user["role"] === "admin") {
    header("Location: ../admin/dashboard.php");
    exit;
}

header("Location: ../member/dashboard.php");
exit;
