<?php
require 'db.php';
require 'helpers.php';
header('Content-Type: application/json');
if(!is_logged_in()) exit;

$user = current_user();
$notifications = [];

// Likes
$stmt = $pdo->prepare("SELECT l.*, u.username, p.title 
    FROM likes l JOIN users u ON u.id=l.user_id 
    JOIN posts p ON p.id=l.post_id 
    WHERE p.user_id=? ORDER BY l.created_at DESC LIMIT 5");
$stmt->execute([$user['id']]);
while($row = $stmt->fetch()){
    $notifications[] = [
        'type'=>'like',
        'text'=> $row['username']." liked your post '".$row['title']."'",
        'time'=>$row['created_at']
    ];
}

// Comments
$stmt = $pdo->prepare("SELECT c.*, u.username, p.title 
    FROM comments c JOIN users u ON u.id=c.user_id 
    JOIN posts p ON p.id=c.post_id 
    WHERE p.user_id=? ORDER BY c.created_at DESC LIMIT 5");
$stmt->execute([$user['id']]);
while($row = $stmt->fetch()){
    $notifications[] = [
        'type'=>'comment',
        'text'=> $row['username']." commented on your post '".$row['title']."'",
        'time'=>$row['created_at']
    ];
}

// Messages
$stmt = $pdo->prepare("SELECT m.*, u.username FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.receiver_id=? ORDER BY m.created_at DESC LIMIT 5");
$stmt->execute([$user['id']]);
while($row = $stmt->fetch()){
    $notifications[] = [
        'type'=>'message',
        'text'=> $row['username']." sent you a message",
        'time'=>$row['created_at']
    ];
}

echo json_encode($notifications);
