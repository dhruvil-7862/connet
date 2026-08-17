<?php

include "db.php";


$id=$_POST['id'];

$name=$_POST['name'];

$email=$_POST['email'];

$mobile=$_POST['mobile'];



if($id=="")
{

$sql="INSERT INTO users(name,email,mobile)
VALUES('$name','$email','$mobile')";


}
else
{

$sql="UPDATE users SET

name='$name',
email='$email',
mobile='$mobile'

WHERE id=$id";


}



mysqli_query($conn,$sql);


?>