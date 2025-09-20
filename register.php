<?php
require 'db.php';
require 'helpers.php';
if(is_logged_in()) header('Location: dashboard.php');

$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if($name && $username && $email && $password){
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $stmt->execute([$username,$email]);
        if($stmt->fetch()) $error="Username or Email already exists";
        else{
            $pass_hashed = password_hash($password,PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users(name,username,email,password) VALUES(?,?,?,?)")
                ->execute([$name,$username,$email,$pass_hashed]);
            header('Location: index.php'); exit;
        }
    } else $error="All fields required";
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Register - College Notes</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login-container">
    <h2>Register</h2>
    <?php if($error) echo "<p class='error'>".e($error)."</p>"; ?>
    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required>
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Register</button>
        <p>Already registered? <a href="index.php">Login here</a></p>
    </form>
</div>
</body>
</html>
