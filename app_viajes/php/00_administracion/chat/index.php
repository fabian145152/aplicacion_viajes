<?php
// 🔥 CORREGIDO: Ruta de funciones.php subiendo 3 niveles
include_once "../../../funciones/funciones.php";
protegerPagina([0, 1]);

$pdo = conexion();

// 🔥 CORREGIDO: Usamos nombre y apellido de tu tabla, y los unimos con un espacio
$sql = "SELECT uc.usuario_id as movil, CONCAT(c.nombre, ' ', c.apellido) as nombre_chofer 
        FROM usuarios_conectados uc
        LEFT JOIN choferes c ON uc.usuario_id = c.movil 
        ORDER BY uc.usuario_id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$conectados = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Chat - Móviles en Línea</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: #075e54;
            color: white;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h2 {
            margin: 0;
            font-size: 20px;
        }

        .btn-salir {
            background: #dc3545;
            color: white;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-salir:hover {
            background: #c82333;
        }

        .lista {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .lista li {
            border-bottom: 1px solid #eee;
        }

        .lista a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            transition: 0.2s;
        }

        .lista a:hover {
            background: #f9f9f9;
        }

        .info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .info .punto-verde {
            width: 10px;
            height: 10px;
            background: #28a745;
            border-radius: 50%;
            display: inline-block;
        }

        .info .texto p {
            margin: 0;
        }

        .info .texto .nombre {
            font-weight: bold;
            font-size: 16px;
        }

        .info .texto .movil {
            font-size: 13px;
            color: #666;
        }

        .vacio {
            padding: 30px;
            text-align: center;
            color: #888;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">
            <div class="header-left">
                <!-- 🔥 Flecha de volver modificada para intentar cerrar la pestaña -->
                <a href="javascript:void(0)" onclick="cerrarVentana()" style="color: white; text-decoration: none; font-size: 20px;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h2>Móviles en Línea</h2>
            </div>

            <!-- 🔥 Botón de salir modificado para intentar cerrar la pestaña -->
            <button onclick="cerrarVentana()" class="btn-salir">
                <i class="fas fa-sign-out-alt"></i> Salir
            </button>
        </div>

        <ul class="lista">
            <?php if (count($conectados) > 0): ?>
                <?php foreach ($conectados as $c): ?>
                    <li>
                        <a href="conversacion.php?movil=<?php echo $c['movil']; ?>&nombre=<?php echo urlencode($c['nombre_chofer'] ?? 'Chofer Desconocido'); ?>">
                            <div class="info">
                                <span class="punto-verde"></span>
                                <div class="texto">
                                    <p class="nombre"><?php echo htmlspecialchars($c['nombre_chofer'] ?? 'Chofer Desconocido'); ?></p>
                                    <p class="movil">Móvil: <?php echo $c['movil']; ?></p>
                                </div>
                            </div>
                            <i class="fas fa-comment-dots" style="color: #075e54; font-size: 20px;"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="vacio">
                    <i class="fas fa-user-slash" style="font-size: 40px; color: #ccc; margin-bottom: 10px;"></i>
                    <p>No hay móviles conectados al chat en este momento.</p>
                </li>
            <?php endif; ?>
        </ul>
    </div>

    <script>
        // Refresca la lista cada 10 segundos para ver si se conectan nuevos móviles
        setTimeout(function() {
            // Solo recarga si la ventana sigue abierta
            if (!document.hidden) {
                location.reload();
            }
        }, 10000);

        // 🔥 FUNCIÓN PARA CERRAR LA PESTAÑA O REDIRIGIR
        function cerrarVentana() {
            // Intentamos cerrar la ventana
            window.close();

            // Si el navegador bloquea el cierre (porque no fue abierta por JS), 
            // redirigimos al menú después de un pequeño tiempo
            setTimeout(function() {
                window.location.href = "../../inicio_0.php";
            }, 100);
        }
    </script>

</body>

</html>