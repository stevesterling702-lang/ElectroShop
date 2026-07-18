<?php
$query = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ./products.php' . ($query !== '' ? '?' . $query : ''));
exit();
