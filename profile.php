<?php
require 'db.php';
require 'helpers.php';
if(!is_logged_in()) header('Location:index.php');
$user = current_user();
$error = '';
$success = '';

// Load or create profile
$stmt = $pdo->prepare("SELECT * FROM profiles WHERE user_id=?");
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();
if(!$profile){
    $stmt = $pdo->prepare("INSERT INTO profiles (user_id) VALUES (?)");
    $stmt->execute([$user['id']]);
    $profile_id = $pdo->lastInsertId();
    $stmt = $pdo->prepare("SELECT * FROM profiles WHERE id=?");
    $stmt->execute([$profile_id]);
    $profile = $stmt->fetch();
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name']);
    $bio = trim($_POST['bio']);
    $profile_photo = $profile['profile_photo'];

    if(isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK){
        $fileTmp = $_FILES['profile_photo']['tmp_name'];
        $fileName = uniqid() . '_' . $_FILES['profile_photo']['name'];
        $targetDir = 'uploads/profiles/';
        if(!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        if(move_uploaded_file($fileTmp, $targetDir.$fileName)){
            $profile_photo = $targetDir.$fileName;
        } else {
            $error = 'Failed to upload photo';
        }
    }

    $stmt = $pdo->prepare("UPDATE profiles SET name=?, bio=?, profile_photo=? WHERE user_id=?");
    if($stmt->execute([$name, $bio, $profile_photo, $user['id']])){
        $success = 'Profile updated successfully!';
        $profile['name'] = $name;
        $profile['bio'] = $bio;
        $profile['profile_photo'] = $profile_photo;
    } else {
        $error = 'Database error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Roboto',sans-serif;background:#f0f2f5;margin:0;padding:0;display:flex;justify-content:center;align-items:center;min-height:100vh;}
.container{background:#fff;width:400px;border-radius:15px;box-shadow:0 12px 30px rgba(0,0,0,0.15);padding:25px;transition:0.3s;}
.container:hover{box-shadow:0 18px 40px rgba(0,0,0,0.2);}
h2{text-align:center;margin-bottom:20px;color:#333;}
.profile-photo{width:120px;height:120px;border-radius:50%;object-fit:cover;margin:0 auto 15px;border:3px solid #4CAF50;transition:0.3s;}
.profile-photo:hover{transform:scale(1.05);}
label{display:block;margin:10px 0 5px;font-weight:500;color:#555;}
input[type="text"], textarea{width:100%;padding:10px;border-radius:8px;border:1px solid #ccc;font-size:14px;margin-bottom:10px;transition:0.3s;}
input[type="text"]:focus, textarea:focus{border-color:#4CAF50;outline:none;box-shadow:0 0 5px rgba(76,175,80,0.3);}
input[type="file"]{margin-top:5px;}
button{width:100%;padding:12px;border:none;border-radius:8px;background:#4CAF50;color:#fff;cursor:pointer;font-weight:500;font-size:15px;transition:0.3s;}
button:hover{background:#388e3c;box-shadow:0 4px 12px rgba(0,0,0,0.2);}
.success{color:green;margin-top:10px;text-align:center;font-weight:500;}
.error{color:red;margin-top:10px;text-align:center;font-weight:500;}
</style>
</head>
<body>

<div class="container">
<h2>My Profile</h2>
<?php if($success) echo "<p class='success'>{$success}</p>"; ?>
<?php if($error) echo "<p class='error'>{$error}</p>"; ?>

<form method="post" enctype="multipart/form-data">
    <img id="profilePreview" src="<?= e($profile['profile_photo'] ?: 'uploads/profiles/default.png') ?>" alt="Profile Photo" class="profile-photo">
    
    <label for="profile_photo">Change Photo</label>
    <input type="file" name="profile_photo" accept="image/*" onchange="previewPhoto(event)">

    <label for="name">Name</label>
    <input type="text" name="name" value="<?= e($profile['name']) ?>" required>

    <label for="bio">Bio</label>
    <textarea name="bio" rows="4"><?= e($profile['bio']) ?></textarea>

    <button type="submit">Save Changes</button>
</form>
</div>

<script>
// Live photo preview
function previewPhoto(event){
    const reader = new FileReader();
    reader.onload = function(){
        document.getElementById('profilePreview').src = reader.result;
    }
    reader.readAsDataURL(event.target.files[0]);
}
</script>

</body>
</html>
