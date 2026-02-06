<?php
include "../db.php";
$id=$_GET['id'];
$p=mysqli_fetch_assoc(mysqli_query($conn,
"SELECT * FROM projects WHERE id=$id"));

if(isset($_POST['update'])){
 $title=$_POST['title'];
 $desc=$_POST['description'];
 $status=$_POST['status'];

 mysqli_query($conn,
 "UPDATE projects SET 
 title='$title',
 description='$desc',
 status='$status'
 WHERE id=$id");

 header("Location: admin_projects.php");
}
?>

<form method="POST">
<input name="title" value="<?= $p['title'] ?>"><br>
<textarea name="description"><?= $p['description'] ?></textarea><br>

<select name="status">
<option value="active">Active</option>
<option value="inactive">Inactive</option>
</select><br>

<button name="update">Update</button>
</form>
