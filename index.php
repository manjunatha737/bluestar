<?php
require 'db.php';
require 'helpers.php';
if(is_logged_in()) header('Location: dashboard.php');

$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if($user && password_verify($password,$user['password'])){
        $_SESSION['user'] = $user;
        header('Location: dashboard.php'); exit;
    } else $error = "Invalid credentials";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - College Notes</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body{
    margin:0;
    font-family:'Roboto',sans-serif;
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background: linear-gradient(135deg, #ff9a9e, #00f2fe, #a8ff78);
    background-size: 600% 600%;
    animation: gradientBG 15s ease infinite;
}
@keyframes gradientBG {
    0%{background-position:0% 50%;}
    50%{background-position:100% 50%;}
    100%{background-position:0% 50%;}
}

.login-container{
    background: rgba(255,255,255,0.95);
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
    width: 350px;
    text-align:center;
    transition: transform 0.3s;
}
.login-container:hover{
    transform: translateY(-5px);
}
.login-container h2{
    margin-bottom: 20px;
    color: #333;
}
.login-container input{
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border-radius: 10px;
    border: 1px solid #ccc;
    font-size: 14px;
}
.login-container button{
    width: 100%;
    padding: 12px;
    margin-top: 10px;
    background: linear-gradient(90deg, #ff9a9e, #00f2fe, #a8ff78);
    border: none;
    border-radius: 10px;
    color: #fff;
    font-weight: 500;
    font-size: 16px;
    cursor: pointer;
    transition: opacity 0.3s;
}
.login-container button:hover{
    opacity: 0.9;
}
.login-container .error{
    color: #e74c3c;
    font-size: 14px;
    margin-bottom: 10px;
}
.login-container a{
    color: #4CAF50;
    text-decoration:none;
}
.login-container a:hover{text-decoration:underline;}
</style>
</head>
<body>
<div class="login-container">
    <h2>Login</h2>
    <?php if($error) echo "<p class='error'>".e($error)."</p>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
        <p>No account? <a href="register.php">Register here</a></p>
    </form>
</div>
</body>
</html>
