<?php
require 'db.php'; require 'helpers.php';
header('Content-Type: application/json');
if(!is_logged_in()) { echo json_encode(['success'=>false]); exit; }
$post_id=(int)($_POST['post_id']??0);
$comment=trim($_POST['comment']??'');
$user=current_user();
if($post_id && $comment){
    $stmt=$pdo->prepare("INSERT INTO comments(user_id,post_id,content) VALUES(?,?,?)");
    $stmt->execute([$user['id'],$post_id,$comment]);
    echo json_encode(['success'=>true,'comment'=>e($comment),'user'=>['name'=>$user['name']]]);
    exit;
}
echo json_encode(['success'=>false]);
