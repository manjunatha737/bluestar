<?php
require 'db.php';
require 'helpers.php';
if(!is_logged_in()) header('Location:index.php');
$user = current_user();
$me_id = $user['id'];

// Handle send
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!validate_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');
    $receiver_id = (int)($_POST['receiver_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    if($receiver_id && $message){
        $stmt = $pdo->prepare("INSERT INTO messages(sender_id,receiver_id,message,created_at) VALUES(?,?,?,NOW())");
        $stmt->execute([$me_id,$receiver_id,$message]);
    }
}

// All users except me
$stmt = $pdo->prepare("SELECT id,name,username FROM users WHERE id!=?");
$stmt->execute([$me_id]);
$users = $stmt->fetchAll();

// Selected user
$receiver_id = (int)($_GET['user'] ?? 0);

// Conversation
$messages=[];
if($receiver_id){
    $stmt=$pdo->prepare("SELECT m.*, u.name,u.username 
        FROM messages m 
        JOIN users u ON u.id=m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?)
           OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.created_at ASC");
    $stmt->execute([$me_id,$receiver_id,$receiver_id,$me_id]);
    $messages=$stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Messages</title>
<style>
body{margin:0;font-family:system-ui;background:#f5f5f5;height:100vh;display:flex}
.sidebar{width:250px;background:#fff;border-right:1px solid #ddd;padding:15px;overflow:auto}
.sidebar h2{margin:0 0 10px;font-size:18px}
.user-link{display:block;padding:10px;margin-bottom:5px;border-radius:8px;text-decoration:none;color:#333}
.user-link:hover{background:#eee}
.chat{flex:1;display:flex;flex-direction:column}
.chat-header{padding:15px;background:#fff;border-bottom:1px solid #ddd;font-weight:600}
.messages{flex:1;overflow-y:auto;padding:15px;display:flex;flex-direction:column}
.bubble{max-width:70%;padding:10px 14px;margin:6px 0;border-radius:18px;line-height:1.3}
.bubble.me{align-self:flex-end;background:#007aff;color:#fff;border-bottom-right-radius:4px}
.bubble.other{align-self:flex-start;background:#e5e5ea;color:#000;border-bottom-left-radius:4px}
.input-bar{display:flex;padding:12px;background:#fff;border-top:1px solid #ddd}
.input-bar textarea{flex:1;resize:none;padding:10px;border-radius:18px;border:1px solid #ccc;font-size:14px}
.input-bar button{margin-left:10px;padding:10px 16px;border:none;border-radius:18px;background:#007aff;color:#fff;font-weight:600;cursor:pointer}
</style>
</head>
<body>
<div class="sidebar">
  <h2>Chats</h2>
  <?php foreach($users as $u): ?>
    <a class="user-link" href="?user=<?= $u['id'] ?>">
      <?= e($u['name'])." (@".e($u['username']).")" ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="chat">
  <div class="chat-header">
    <?php
      if($receiver_id){
        $ruser=array_filter($users,fn($x)=>$x['id']==$receiver_id);
        $ruser=$ruser?array_values($ruser)[0]:null;
        echo $ruser? e($ruser['name'].' (@'.$ruser['username'].')'):"Select a user";
      } else echo "Select a user";
    ?>
  </div>
  <div class="messages">
    <?php foreach($messages as $m): ?>
      <div class="bubble <?= $m['sender_id']==$me_id?'me':'other' ?>">
        <?= nl2br(e($m['message'])) ?>
        <div style="font-size:11px;opacity:0.7;margin-top:4px">
          <?= $m['created_at'] ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if($receiver_id): ?>
  <form class="input-bar" method="POST">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="receiver_id" value="<?= $receiver_id ?>">
    <textarea name="message" placeholder="Type a message..."></textarea>
    <button type="submit">Send</button>
  </form>
  <?php endif; ?>
</div>
</body>
</html>
