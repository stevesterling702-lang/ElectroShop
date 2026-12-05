<?php
/**
 * includes/db.php
 * Connexion MySQL. Les identifiants viennent de includes/config.php
 * (voir config.example.php). À défaut, les valeurs locales par défaut sont utilisées.
 */
$configFile = __DIR__ . '/config.php';
$config     = is_file($configFile) ? require $configFile : [];

$host     = $config['db_host']     ?? 'localhost';
$user     = $config['db_user']     ?? 'root';
$password = $config['db_password'] ?? '';
$database = $config['db_name']     ?? 'electro';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    http_response_code(500);
    error_log('ElectroShop - connexion MySQL impossible : ' . mysqli_connect_error());
    die('Erreur de connexion à la base de données. Vérifiez includes/config.php.');
}

mysqli_set_charset($conn, 'utf8mb4');
