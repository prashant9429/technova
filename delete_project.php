<?php
include "../db.php";
session_start();
if(!isset($_SESSION['admin'])){ header("Location: ../admin/login.php"); }

$page = isset($_GET['page']) ? $_GET['page'] : 1;
$limit = 5;
$start = ($page-1)*$limit;

$data = mysqli_query($conn,
"SELECT * FROM projects LIMIT $start,$limit");
?>

<h2>All Projects</h2>

<table border="1">
<tr>
<th>Title</th>
<th>Status</th>
<th>Action</th>
</tr>

<?php while($p=mysqli_fetch_assoc($data)){ ?>
<tr>
<td><?= $p['title'] ?></td>
<td><?= $p['status'] ?></td>
<td>
<a href="edit_project.php?id=<?= $p['id'] ?>">Edit</a> |
<a href="delete_project.php?id=<?= $p['id'] ?>">Delete</a>
</td>
</tr>
<?php } ?>
</table>

<?php
$total=mysqli_fetch_row(mysqli_query($conn,
"SELECT COUNT(*) FROM projects"))[0];
$pages=ceil($total/$limit);
for($i=1;$i<=$pages;$i++){
 echo "<a href='?page=$i'> $i </a>";
}
?>
