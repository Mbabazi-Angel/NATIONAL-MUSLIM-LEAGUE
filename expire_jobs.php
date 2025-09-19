<?php
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("
        UPDATE jobs 
        SET is_active = 0 
        WHERE expiry_date <= NOW() AND is_active = 1
    ");
    $stmt->execute();

    echo "Expired jobs updated successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>