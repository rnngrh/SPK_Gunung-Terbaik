<?php
     require 'config/database.php';
     $username='admin';  $pass=password_hash('admin123', PASSWORD_DEFAULT);

     $conn->query("INSERT INTO users (username,password,role) VALUES('$username','$pass','admin')");
     echo 'done';
?>