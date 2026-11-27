<?php
// include_once "../../../funciones/funciones.php"; // 🔥 COMENTAMOS ESTO
// protegerPagina([0, 1]); // 🔥 COMENTAMOS ESTO

// 🔥 Agregamos la conexión directa a la base de datos
// Ajustá los datos según tu configuración (usuario, contraseña, base)
$host = 'localhost';
$db   = 'app_viajes'; // Tu base de datos
$user = 'root';
$pass = 'belgrado'; // Si tenés contraseña en XAMPP, ponela acá

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode([]);
    exit;
}

$mi_id = isset($_GET['mi_id']) ? (int)$_GET['mi_id'] : 0;
$otro_id = isset($_GET['otro_id']) ? (int)$_GET['otro_id'] : 0;

if ($mi_id === 0 || $otro_id === 0) {
    echo json_encode([]);
    exit;
}

// Buscamos los mensajes donde yo soy el emisor y el otro el receptor, o viceversa
$sql = "SELECT emisor_id, mensaje, fecha 
        FROM mensajes 
        WHERE (emisor_id = :mi_id AND receptor_id = :otro_id) 
           OR (emisor_id = :otro_id AND receptor_id = :mi_id)
        ORDER BY fecha ASC";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(':mi_id', $mi_id, PDO::PARAM_INT);
$stmt->bindParam(':otro_id', $otro_id, PDO::PARAM_INT);
$stmt->execute();
$mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Devolvemos el JSON
header('Content-Type: application/json');
echo json_encode($mensajes);
?>