<?php
$host = 'sql210.infinityfree.com';
$user = 'if0_43767402';
$pass = 'WfBMX96uXT';
$db   = 'if0_43767402_pictniq'; // ganti sesuai nama persis di "List of MySQL Databases"
$port = 3306;

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
  http_response_code(500);
  die('Koneksi DB gagal: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');
```[cite: 6, 7]

