<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/plain; charset=utf-8');

$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare("
    SELECT COLUMN_NAME, COLUMN_TYPE, CHARACTER_MAXIMUM_LENGTH
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'golf_courses'
    ORDER BY ORDINAL_POSITION
");
$stmt->execute();

echo "=== golf_courses schema ===\n\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo sprintf("%-25s %-20s %s\n", $row['COLUMN_NAME'], $row['COLUMN_TYPE'], $row['CHARACTER_MAXIMUM_LENGTH'] ?? '-');
}

// Also test mb_substr availability
echo "\n=== PHP Test ===\n";
echo "mb_substr available: " . (function_exists('mb_substr') ? 'YES' : 'NO') . "\n";
$test = "+420 123 456 789, +420 987 654 321, +420 111 222 333 ext. 456";
echo "Test string length: " . strlen($test) . "\n";
echo "After mb_substr(0,50): " . strlen(mb_substr($test, 0, 50)) . " = '" . mb_substr($test, 0, 50) . "'\n";
?>
