<?php
require 'db.php';
require 'helpers.php';
if(!is_logged_in()) header('Location:index.php');
$user = current_user();

// Fetch posts with like/comment counts
$stmt = $pdo->prepare("
    SELECT p.*, u.name, u.username,
    (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) AS like_count,
    (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS comment_count,
    (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id AND l.user_id=?) AS user_liked
    FROM posts p
    JOIN users u ON u.id=p.user_id
    ORDER BY p.created_at DESC
");
$stmt->execute([$user['id']]);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Roboto',sans-serif;background:#f4f6f8;margin:0;color:#333;}
.topnav{display:flex;justify-content:space-between;align-items:center;background:#4CAF50;padding:15px 25px;color:#fff;border-radius:0 0 10px 10px;}
.topnav a{color:#fff;margin-left:15px;text-decoration:none;padding:5px 10px;border-radius:5px;}
.topnav a:hover{background:rgba(255,255,255,0.2);}
.container{width:95%;max-width:1200px;margin:20px auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;}
.post-card{background:#fff;border-radius:12px;padding:15px 20px;box-shadow:0 8px 20px rgba(0,0,0,0.1);display:flex;flex-direction:column;transition:0.3s;position:relative;}
.post-card:hover{transform:translateY(-5px);box-shadow:0 12px 28px rgba(0,0,0,0.15);}
.post-header{display:flex;align-items:center;margin-bottom:10px;}
.post-header .avatar{width:40px;height:40px;border-radius:50%;background:#ccc;margin-right:10px;}
.post-header .avatar img{width:100%;height:100%;object-fit:cover;}
.post-header .user-info{display:flex;flex-direction:column;}
.post-header .name{font-weight:600;font-size:14px;}
.post-header .username{font-size:12px;color:#888;}
.post-header .muted{font-size:10px;color:#aaa;}
.title{font-weight:700;font-size:16px;margin-bottom:5px;}
.muted{font-size:12px;color:#888;margin-bottom:5px;}
.description{font-size:14px;color:#555;margin-bottom:10px;}
.media{margin-bottom:15px;cursor:pointer;overflow:hidden;border-radius:10px;position:relative;}
.media img,.media video{width:100%;max-height:250px;object-fit:cover;transition:0.3s;}
.media:hover img,.media:hover video{transform:scale(1.05);}
.media .overlay{position:absolute;top:0;left:0;width:100%;height:100%;display:flex;justify-content:center;align-items:center;color:#fff;font-size:20px;font-weight:600;background:rgba(0,0,0,0.3);opacity:0;transition:0.3s;border-radius:10px;}
.media:hover .overlay{opacity:1;}
.actions{display:flex;gap:10px;margin-bottom:10px;position:relative;}
button.like-btn{padding:8px 12px;border:none;border-radius:8px;background:#4CAF50;color:#fff;font-weight:500;cursor:pointer;transition:0.2s;position:relative;}
button.like-btn.active{background:#388e3c;}
button.like-btn:hover{opacity:0.9;}
button.comment-btn{padding:8px 12px;border:none;border-radius:8px;background:#007bff;color:#fff;cursor:pointer;}
button.comment-btn:hover{opacity:0.9;}
.heart-pop{position:absolute;top:-10px;right:-10px;font-size:20px;color:#ff3b30;animation:heart-pop 0.5s ease forwards;}
@keyframes heart-pop{0%{transform:scale(1);opacity:1;}50%{transform:scale(1.8);opacity:1;}100%{transform:scale(1);opacity:0;}}
.floating-like{position:absolute;font-size:16px;color:#ff4d6d;animation:floatUp 1s forwards;pointer-events:none;font-weight:bold;}
@keyframes floatUp{0%{opacity:1; transform: translateY(0);}100%{opacity:0; transform: translateY(-30px);}}
.comment-form textarea{width:100%;padding:10px;border-radius:8px;border:1px solid #ccc;margin-bottom:5px;resize:vertical;}
.comment-form button{padding:8px 14px;border:none;border-radius:8px;background:#007bff;color:#fff;cursor:pointer;}
.comment-form button:hover{background:#0056b3;}
.comments{font-size:13px;color:#555;margin-top:5px;}
.comments div{opacity:0;animation:fadeIn 0.5s forwards;margin-bottom:5px;}
@keyframes fadeIn{0%{opacity:0;transform:translateY(-5px);}100%{opacity:1;transform:translateY(0);}}
.post-card .owner-actions{margin-top:10px;}
.post-card .owner-actions a{margin-right:10px;color:#007bff;text-decoration:none;font-size:13px;}
.post-card .owner-actions a:hover{text-decoration:underline;}
#lightbox{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.85);justify-content:center;align-items:center;z-index:1000;}
#lightbox img,#lightbox video{max-width:85%;max-height:85%;border-radius:10px;}
#lightbox video{outline:none;}
</style>
</head>
<body>

<div class="topnav">
    <span>College Notes Dashboard</span>
    <div>
        <a href="upload.php">Upload</a>
        <a href="message.php">Messages</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
<?php foreach($posts as $p): ?>
<div class="post-card" data-post="<?= $p['id'] ?>">
    <div class="post-header">
        <div class="avatar"><img src="avatar.png" alt=""></div>
        <div class="user-info">
            <span class="name"><?= e($p['name']) ?></span>
            <span class="username">@<?= e($p['username']) ?></span>
            <span class="muted"><?= date('d M Y H:i', strtotime($p['created_at'])) ?></span>
        </div>
    </div>
    <div class="title"><?= e($p['title']) ?></div>
    <?php if($p['address']): ?><div class="muted"><?= e($p['address']) ?></div><?php endif; ?>
    <div class="description"><?= e($p['description']) ?></div>

    <?php if($p['file_type']=='image'): ?>
        <div class="media" onclick="openLightbox('<?= e($p['file_path']) ?>','image')">
            <img loading="lazy" src="<?= e($p['file_path']) ?>">
            <div class="overlay">View</div>
        </div>
    <?php elseif($p['file_type']=='video'): ?>
        <div class="media" onclick="openLightbox('<?= e($p['file_path']) ?>','video')">
            <video loading="lazy"><source src="<?= e($p['file_path']) ?>" type="video/mp4"></video>
            <div class="overlay">Play</div>
        </div>
    <?php else: ?>
        <a href="<?= e($p['file_path']) ?>" target="_blank">Download PDF</a>
    <?php endif; ?>

    <div class="actions">
        <button class="like-btn <?= $p['user_liked'] ? 'active' : '' ?>" onclick="likePost(<?= $p['id'] ?>, this)">
            👍 Like <span class="like-count"><?= $p['like_count'] ?></span>
        </button>
        <button class="comment-btn"><?= $p['comment_count'] ?> 💬 Comments</button>
    </div>

    <form class="comment-form" onsubmit="submitComment(event, <?= $p['id'] ?>)">
        <textarea name="comment" placeholder="Write a comment..."></textarea>
        <button type="submit">Post</button>
    </form>
    <div class="comments"></div>

    <?php if($p['user_id']==$user['id']): ?>
    <div class="owner-actions">
        <a href="edit_post.php?id=<?= $p['id'] ?>">Edit</a>
        <a href="delete_post.php?id=<?= $p['id'] ?>" onclick="return confirm('Delete post?')">Delete</a>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>

<div id="lightbox" onclick="closeLightbox()"></div>

<script>
function openLightbox(src,type){
    const lb=document.getElementById('lightbox');
    lb.innerHTML=type==='image'? `<img src="${src}">` : `<video controls autoplay><source src="${src}" type="video/mp4"></video>`;
    lb.style.display='flex';
}
function closeLightbox(){document.getElementById('lightbox').style.display='none';document.getElementById('lightbox').innerHTML='';}

// LIKE AJAX + HEART + FLOATING +1
function likePost(postId, btn){
    fetch('like.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'post_id='+postId
    }).then(res=>res.json()).then(data=>{
        if(data.success){
            btn.querySelector('.like-count').textContent=data.likes;
            btn.classList.toggle('active', data.user_liked);

            if(data.user_liked){
                const heart=document.createElement('span');
                heart.classList.add('heart-pop'); heart.innerHTML='❤️';
                btn.appendChild(heart); setTimeout(()=>heart.remove(),500);

                const floatEl=document.createElement('span');
                floatEl.className='floating-like'; floatEl.textContent='+1';
                btn.appendChild(floatEl); setTimeout(()=>floatEl.remove(),1000);
            }
        }
    });
}

// COMMENT AJAX
function submitComment(e, postId){
    e.preventDefault();
    const form=document.querySelector(`.post-card[data-post='${postId}'] .comment-form`);
    const comment=form.comment.value.trim();
    if(!comment) return;

    fetch('comment.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'post_id='+postId+'&comment='+encodeURIComponent(comment)
    }).then(res=>res.json()).then(data=>{
        if(data.success){
            const commentsDiv=document.querySelector(`.post-card[data-post='${postId}'] .comments`);
            const newComment=document.createElement('div');
            newComment.textContent=data.username + ': ' + comment;
            commentsDiv.appendChild(newComment);
            form.reset();

            const countBtn=document.querySelector(`.post-card[data-post='${postId}'] .comment-btn`);
            countBtn.textContent = data.comments + ' 💬 Comments';
        }
    });
}
</script>

</body>
</html>
