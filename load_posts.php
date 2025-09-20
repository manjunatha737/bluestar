<?php
require 'db.php';
require 'helpers.php';
if(!is_logged_in()) exit;

$offset = (int)($_GET['offset'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, u.name, u.username 
                       FROM posts p 
                       JOIN users u ON u.id=p.user_id 
                       ORDER BY p.created_at DESC 
                       LIMIT 10 OFFSET ?");
$stmt->execute([$offset]);
$posts = $stmt->fetchAll();

foreach($posts as $p): ?>
<div class="post-card">
    <div class="title"><?= e($p['title']) ?></div>
    <?php if($p['address']): ?><div class="muted"><?= e($p['address']) ?></div><?php endif; ?>
    <div class="description"><?= e($p['description']) ?></div>

    <?php if($p['file_type'] == 'image'): ?>
        <img src="<?= e($p['file_path']) ?>" alt="">
    <?php elseif($p['file_type'] == 'video'): ?>
        <video controls><source src="<?= e($p['file_path']) ?>" type="video/mp4"></video>
    <?php else: ?>
        <a href="<?= e($p['file_path']) ?>" target="_blank">Download PDF</a>
    <?php endif; ?>

    <div class="actions">
        <button class="like-btn" data-post="<?= $p['id'] ?>">Like</button>
    </div>

    <form class="comment-form" data-post="<?= $p['id'] ?>">
        <textarea name="comment" placeholder="Write a comment..."></textarea>
        <button type="submit">Comment</button>
    </form>
    <div class="comments"></div>

    <?php if($p['user_id'] == current_user()['id']): ?>
        <div style="margin-top:5px;">
            <a href="edit_post.php?id=<?= $p['id'] ?>">Edit</a> |
            <a href="delete_post.php?id=<?= $p['id'] ?>" onclick="return confirm('Delete post?')">Delete</a>
        </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
