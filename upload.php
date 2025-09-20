<?php
require 'db.php'; 
require 'helpers.php';
if(!is_logged_in()) header('Location:index.php');

$user = current_user();
$error = ''; 
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(!validate_csrf($_POST['csrf'] ?? '')) die('CSRF invalid');

    $title = trim($_POST['title'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if(empty($title)) $error = "Title required";
    elseif(!isset($_FILES['file'])) $error = "File required";
    else {
        $file = $_FILES['file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','mp4','pdf'];

        if(!in_array($ext, $allowed)) $error = "Invalid file type";
        else {
            $type = 'pdf';
            if(in_array($ext,['jpg','jpeg','png','gif'])) $type = 'image';
            elseif($ext == 'mp4') $type = 'video';

            $newName = 'uploads/'.time().'_'.basename($file['name']);

            if(move_uploaded_file($file['tmp_name'], $newName)){
                $stmt = $pdo->prepare("INSERT INTO posts(user_id,title,address,description,file_path,file_type) VALUES(?,?,?,?,?,?)");
                if($stmt->execute([$user['id'],$title,$address,$description,$newName,$type])){
                    $success = "Uploaded successfully!";
                } else $error = "Database error.";
            } else $error = "Upload failed.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Upload Post</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Roboto',sans-serif;}
body{background:#f0f2f5;display:flex;justify-content:center;align-items:center;min-height:100vh;}
.container{background:#fff;width:420px;padding:35px 40px;border-radius:15px;box-shadow:0 15px 40px rgba(0,0,0,0.2);}
h2{text-align:center;color:#333;margin-bottom:25px;font-weight:700;}
input[type="text"],textarea,input[type="file"]{width:100%;padding:12px 15px;margin-bottom:15px;border:1px solid #ccc;border-radius:10px;font-size:14px;}
input[type="text"]:focus,textarea:focus,input[type="file"]:focus{outline:none;border-color:#4CAF50;box-shadow:0 0 5px rgba(76,175,80,0.5);}
textarea{resize:vertical;min-height:80px;}
button{width:100%;padding:12px;background:#4CAF50;color:#fff;border:none;border-radius:10px;font-size:16px;font-weight:500;cursor:pointer;transition:0.3s;}
button:hover{background:#45a049;transform:translateY(-2px);}
.success{color:green;text-align:center;margin-bottom:15px;font-weight:500;}
.error{color:red;text-align:center;margin-bottom:15px;font-weight:500;}
a{display:block;text-align:center;margin-top:20px;text-decoration:none;color:#333;font-weight:500;transition:color 0.3s;}
a:hover{color:#4CAF50;}
.preview{text-align:center;margin-bottom:15px;}
.preview img,.preview video{max-width:100%;border-radius:10px;margin-top:10px;}
</style>
</head>
<body>
<div class="container">
<h2>Upload Post</h2>

<?php if($error) echo "<p class='error'>".e($error)."</p>"; ?>

<?php if($success): ?>
<p class="success"><?= e($success) ?></p>
<!-- Notification sound -->
<audio id="notifSound" src="notification.mp3" preload="auto"></audio>
<script>
const audio = document.getElementById('notifSound');
audio.play(); // Play immediately

// Popup notification
const notif = document.createElement('div');
notif.textContent = "Upload successful!";
notif.style.position = "fixed";
notif.style.top = "20px";
notif.style.right = "20px";
notif.style.background = "#4CAF50";
notif.style.color = "#fff";
notif.style.padding = "10px 15px";
notif.style.borderRadius = "8px";
notif.style.boxShadow = "0 4px 10px rgba(0,0,0,0.2)";
notif.style.zIndex = 1000;
document.body.appendChild(notif);

setTimeout(() => {
    notif.remove();
    audio.pause();
    audio.currentTime = 0;
}, 3000);
</script>
<?php endif; ?>

<form id="uploadForm" method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= csrf_token() ?>">
<input type="text" name="title" placeholder="Title" required>
<input type="text" name="address" placeholder="Address (optional)">
<textarea name="description" placeholder="Description"></textarea>
<input type="file" name="file" id="fileInput" accept="image/*,video/*,.pdf" required>
<div class="preview" id="preview"></div>
<button type="submit">Upload</button>
</form>
<a href="dashboard.php">Back to Dashboard</a>
</div>

<script>
const fileInput=document.getElementById('fileInput');
const preview=document.getElementById('preview');

fileInput.addEventListener('change',function(){
    preview.innerHTML='';
    const file=this.files[0];
    if(!file) return;

    const type=file.type;
    if(type.startsWith('image/')){
        const img=document.createElement('img');
        img.style.maxHeight='300px';
        img.src=URL.createObjectURL(file);
        preview.appendChild(img);

        // Resize image using canvas before upload
        const reader=new FileReader();
        reader.onload=function(e){
            const image=new Image();
            image.onload=function(){
                const maxWidth=800;
                const maxHeight=600;
                let w=image.width;
                let h=image.height;
                if(w>maxWidth || h>maxHeight){
                    const ratio=Math.min(maxWidth/w,maxHeight/h);
                    w=w*ratio;
                    h=h*ratio;
                }
                const canvas=document.createElement('canvas');
                canvas.width=w;
                canvas.height=h;
                const ctx=canvas.getContext('2d');
                ctx.drawImage(image,0,0,w,h);
                canvas.toBlob(function(blob){
                    const dataTransfer=new DataTransfer();
                    dataTransfer.items.add(new File([blob],file.name,{type:file.type}));
                    fileInput.files=dataTransfer.files;
                },file.type,0.85);
            }
            image.src=e.target.result;
        }
        reader.readAsDataURL(file);
    } else if(type.startsWith('video/')){
        const video=document.createElement('video');
        video.src=URL.createObjectURL(file);
        video.controls=true;
        video.style.maxHeight='300px';
        preview.appendChild(video);
    } else if(type==='application/pdf'){
        preview.innerHTML='<p>PDF selected: '+file.name+'</p>';
    }
});
</script>
</body>
</html>
