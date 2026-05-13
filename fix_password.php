<?php
// /fix_password.php
require_once __DIR__ . '/includes/config.php';

$username = 'riyan';
$new_password = 'amoffice@137137';
$hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
$stmt->bind_param("ss", $hashed_password, $username);

if ($stmt->execute()) {
    echo "Password for 'riyan' has been successfully reset to: amoffice@137137<br>";
    echo "<a href='index.php'>Go to Login</a>";
} else {
    echo "Error updating password: " . $conn->error;
}
?>
