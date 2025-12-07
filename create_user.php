<?php
// (delete after use)
require_once 'db.php';
$conn = db_connect();
$username = 'teacher1';
$password = 'Teacher@123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$display = 'Teacher 1';
$stmt = $conn->prepare('INSERT INTO users (username,password_hash,display_name) VALUES (?,?,?)');
$stmt->bind_param('sss', $username, $hash, $display);
$stmt->execute();
echo 'User created';
$stmt->close();
$conn->close();
