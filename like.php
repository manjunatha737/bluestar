<?php
require 'db.php';
require 'helpers.php';
header('Content-Type: application/json');

if(!is_logged_in()){
    echo json_encode(['success'=>false,'message'=>'Not logged in']);
    exit;
}

$user = current_user();

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_id'])){
    $post_id = (int)$_POST['post_id'];

    // Check if post exists
    $stmt = $pdo->prepare("SELECT id FROM posts WHERE id=?");
    $stmt->execute([$post_id]);
    if(!$stmt->fetch()){
        echo json_encode(['success'=>false,'message'=>'Post not found']);
        exit;
    }

    // Check if user already liked
    $stmt = $pdo->prepare("SELECT id FROM likes WHERE post_id=? AND user_id=?");
    $stmt->execute([$post_id, $user['id']]);
    $liked = $stmt->fetch();

    if($liked){
        // Unlike
        $stmt = $pdo->prepare("DELETE FROM likes WHERE id=?");
        $stmt->execute([$liked['id']]);
        $user_liked = false;
    } else {
        // Like
        $stmt = $pdo->prepare("INSERT INTO likes (post_id,user_id) VALUES (?,?)");
        $stmt->execute([$post_id, $user['id']]);
        $user_liked = true;
    }

    // Count total likes
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM likes WHERE post_id=?");
    $stmt->execute([$post_id]);
    $like_count = $stmt->fetch()['total'];

    echo json_encode([
        'success' => true,
        'likes' => $like_count,
        'user_liked' => $user_liked
    ]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Invalid request']);
exit;
