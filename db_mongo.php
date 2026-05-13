<?php
require_once __DIR__ . '/vendor/autoload.php';

try {
    // Підключення до MongoDB (Docker)
    $client = new MongoDB\Client("mongodb://127.0.0.1:27017");
    
    // База даних та колекція завдань
    $db = $client->dbforlab; 
    $collection = $client->dbforlab->tasks;
} catch (Exception $e) {
    die("Помилка підключення до бази: " . $e->getMessage());
}
?>

