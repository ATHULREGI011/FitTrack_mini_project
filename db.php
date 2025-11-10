<?php
$conn = mysqli_connect("localhost", "root", "", "fitrack");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>