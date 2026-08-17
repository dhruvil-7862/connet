<?php

include "db.php";

if (isset($_POST['edit_id'])) {

    $id = $_POST['edit_id'];

    $sql = "SELECT * FROM users WHERE id=$id";
    $result = mysqli_query($conn, $sql);

    $row = mysqli_fetch_assoc($result);

    echo json_encode($row);
    exit();
}

// Display table
$sql = "SELECT * FROM users";
$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {

    echo "

<tr>

<td>".$row['id']."</td>

<td>".$row['name']."</td>

<td>".$row['email']."</td>

<td>".$row['mobile']."</td>

<td>

<button class='btn btn-warning'
onclick=\"editUser(".$row['id'].")\">
Edit
</button>

<button class='btn btn-danger'
onclick=\"deleteUser(".$row['id'].")\">
Delete
</button>

</td>

</tr>

";
}