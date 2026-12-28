<?php
require_once "db.php";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirmPassword = $_POST["confirm_password"];
    $major = trim($_POST["major"]);
if (strlen($password) < 8) {
    die("كلمة المرور أقل من 8 أحرف!");
}
if ($password !== $confirmPassword){
    die("تأكيد كلمة المرور غير مطابقه لكلمة المرور!");
}
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
try {
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, major) VALUES (?, ?, ?, ?)");
    $stmt->execute([$fullName, $email, $passwordHash, $major]);
    echo"تم انشاء حساب بنجاح!";
} catch (PDOException $e) {
    die("فشل انشاء حساب: " . $e->getMessage());
}
}