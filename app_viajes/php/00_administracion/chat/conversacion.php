<?php
// 🔥 Ajustá la ruta si es necesario (subimos 4 niveles por estar en 00_administracion/chat)
include_once "../../../funciones/funciones.php";

protegerPagina([0, 1]);

$id_usuario = $_SESSION['id_usuario'];
$nombre_operador = $_SESSION['nom_apellido'] ?? 'Operador';

// Capturamos el móvil y el nombre del chofer desde la URL
$movil_chofer = isset($_GET['movil']) ? $_GET['movil'] : '0';
$nombre_chofer = isset($_GET['nombre']) ? $_GET['nombre'] : 'Chofer Desconocido';

if ($movil_chofer == '0') {
    die("Error: No se seleccionó un móvil válido para chatear. Volvé al listado y hacé clic en 'Chatear' en un viaje específico.");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - Móvil <?php echo $movil_chofer; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #e5ddd5;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .chat-container {
            width: 100%;
            max-width: 500px;
            height: 90vh;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            background: #075e54;
            color: white;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-header i {
            font-size: 20px;
        }

        .chat-header .info h3 {
            font-size: 16px;
            margin-bottom: 2px;
        }

        .chat-header .info p {
            font-size: 12px;
            color: #d1d1d1;
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background-image: url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png');
            background-size: cover;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 75%;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            position: relative;
            word-wrap: break-word;
            display: flex;
            align-items: flex-end;
            gap: 5px;
        }

        .message.mio {
            align-self: flex-end;
            background: #dcf8c6;
            border-top-right-radius: 0;
        }

        .message.otro {
            align-self: flex-start;
            background: #fff;
            border-top-left-radius: 0;
        }

        /* 🔥 Estilos para los tildes */
        .tildes {
            font-size: 12px;
            margin-bottom: 2px;
        }

        .tilde-gris {
            color: #999;
        }

        .tilde-azul {
            color: #34B7F1;
        }

        .chat-input {
            background: #f0f0f0;
            padding: 10px;
            display: flex;
            gap: 10px;
        }

        .chat-input input {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 20px;
            outline: none;
            font-size: 14px;
        }

        .chat-input button {
            background: #075e54;
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            transition: 0.2s;
        }

        .chat-input button:hover {
            background: #128c7e;
        }

        .estado {
            font-size: 11px;
            text-align: center;
            color: #888;
            padding: 5px;
            background: #f9f9f9;
        }
    </style>
</head>

<body>

    <div class="chat-container">
        <div class="chat-header">
            <a href="index.php" style="color: white; text-decoration: none;"><i class="fas fa-arrow-left"></i></a>
            <div class="info">
                <h3>Móvil <?php echo $movil_chofer; ?> - <?php echo htmlspecialchars($nombre_chofer); ?></h3>
                <p id="estado-conexion">Conectando...</p>
            </div>
        </div>

        <div class="chat-messages" id="chat-messages">
            <!-- Acá se van a ir agregando los mensajes -->
        </div>

        <div class="chat-input">
            <input type="text" id="mensaje-input" placeholder="Escribí un mensaje..." autocomplete="off">
            <button onclick="enviarMensaje()"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>

    <script>
        // Configuración
        const miId = <?php echo $id_usuario; ?>;
        const otroId = parseInt("<?php echo $movil_chofer; ?>");
        const serverIp = "192.168.0.225";
        const puerto = 8080;

        let ws;
        const chatMessages = document.getElementById('chat-messages');
        const mensajeInput = document.getElementById('mensaje-input');
        const estadoConexion = document.getElementById('estado-conexion');

        // 🔥 1. OBJETO DE AUDIO PARA LA NOTIFICACIÓN
        const audioNotificacion = new Audio('notificacion.mp3');

        function conectarWebSocket() {
            ws = new WebSocket(`ws://${serverIp}:${puerto}`);

            ws.onopen = () => {
                estadoConexion.textContent = "En línea";
                estadoConexion.style.color = "#aef5af";
                ws.send(JSON.stringify({
                    accion: "identificarse",
                    usuario_id: miId
                }));
            };

            ws.onmessage = (event) => {
                console.log("📥 Mensaje recibido del servidor:", event.data); // 🔥 LOG

                const data = JSON.parse(event.data);

                if (data.tipo === 'nuevo_mensaje') {
                    if (data.emisor_id == otroId) {
                        agregarMensaje(data.mensaje, 'otro');

                        // 🔥 2. REPRODUCIR SONIDO AL RECIBIR
                        audioNotificacion.play().catch(e => console.log("Audio bloqueado por el navegador"));

                        // 🔥 Si recibo un mensaje, lo marco como leído
                        marcarComoLeido();
                    }
                }

                // 🔥 Si el chofer leyó mis mensajes, cambio los tildes a azul
                if (data.tipo === 'mensaje_leido') {
                    console.log("👀 El móvil leyó mis mensajes. Cambiando tildes a azul.");

                    // Buscamos todos los iconos de tilde gris y los pasamos a azul
                    const tildesGrises = document.querySelectorAll('.tilde-gris');
                    tildesGrises.forEach(t => {
                        t.classList.remove('tilde-gris');
                        t.classList.add('tilde-azul');
                    });
                }
            };

            ws.onclose = () => {
                estadoConexion.textContent = "Desconectado";
                estadoConexion.style.color = "#ff8a8a";
                setTimeout(conectarWebSocket, 3000);
            };

            ws.onerror = (error) => {
                console.error("Error en WebSocket:", error);
                estadoConexion.textContent = "Error de conexión";
            };
        }

        function enviarMensaje() {
            const texto = mensajeInput.value.trim();
            if (texto === "") return;

            if (!ws || ws.readyState !== WebSocket.OPEN) {
                console.error("❌ El WebSocket no está conectado.");
                alert("No estás conectado al servidor de chat. Revisá la CMD.");
                return;
            }

            // 🔥 LOG PARA VER QUE DATOS SE ENVIAN
            console.log("📤 Enviando mensaje:", {
                emisor: miId,
                receptor: otroId,
                texto: texto
            });

            ws.send(JSON.stringify({
                accion: "enviar_mensaje",
                emisor_id: miId,
                receptor_id: otroId,
                mensaje: texto
            }));

            agregarMensaje(texto, 'mio', false);
            mensajeInput.value = '';
        }

        // 🔥 Función para marcar como leído
        function marcarComoLeido() {
            if (ws && ws.readyState === WebSocket.OPEN) {
                ws.send(JSON.stringify({
                    accion: "marcar_leido",
                    emisor_id: otroId, // El móvil del chofer
                    receptor_id: miId // Yo, el operador
                }));
            }
        }

        function agregarMensaje(texto, tipo, leido = false) {
            const div = document.createElement('div');
            div.classList.add('message', tipo);

            if (tipo === 'mio') {
                // Si soy yo, agrego el texto y los tildes
                const spanTexto = document.createElement('span');
                spanTexto.textContent = texto;
                div.appendChild(spanTexto);

                const spanTildes = document.createElement('span');
                spanTildes.classList.add('tildes');
                spanTildes.innerHTML = '<i class="fas fa-check-double ' + (leido ? 'tilde-azul' : 'tilde-gris') + '"></i>';
                div.appendChild(spanTildes);
            } else {
                // Si es del otro, solo texto
                div.textContent = texto;
            }

            chatMessages.appendChild(div);
            chatMessages.scrollTop = chatMessages.scrollHeight; // Auto-scroll
        }

        // 🔥 3. CARGAR HISTORIAL AL INICIAR
        function cargarHistorial() {
            fetch(`historial.php?mi_id=${miId}&otro_id=${otroId}`)
                .then(response => response.json())
                .then(data => {
                    chatMessages.innerHTML = '';
                    data.forEach(msg => {
                        const tipo = msg.emisor_id == miId ? 'mio' : 'otro';
                        // msg.leido viene de la BD (1 o 0)
                        const estaLeido = msg.leido == 1;
                        agregarMensaje(msg.mensaje, tipo, estaLeido);
                    });
                    chatMessages.scrollTop = chatMessages.scrollHeight;

                    // Al abrir el chat, marco todo lo pendiente como leído
                    marcarComoLeido();
                })
                .catch(error => console.error("Error al cargar historial:", error));
        }

        // 🔥 4. DESBLOQUEAR EL AUDIO CON EL PRIMER CLIC
        document.body.addEventListener('click', function() {
            audioNotificacion.play().then(() => {
                audioNotificacion.pause();
                audioNotificacion.currentTime = 0;
            }).catch(e => {});
        }, {
            once: true
        });

        mensajeInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') enviarMensaje();
        });

        // Iniciar todo
        cargarHistorial();
        conectarWebSocket();
    </script>

</body>

</html>