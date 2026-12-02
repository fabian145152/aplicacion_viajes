<?php
// Definimos el valor por defecto (por si el archivo no existe)
$minutos = 60;

$config_file = __DIR__ . '/min_diferido_config.php';

if (file_exists($config_file)) {
    include $config_file;
    // 🔥 Leemos la VARIABLE $MIN_DIFERIDO, no la constante
    if (isset($MIN_DIFERIDO)) {
        $minutos = $MIN_DIFERIDO;
    }
}

header('Content-Type: application/json');
echo json_encode(['minutos' => (int)$minutos]);
