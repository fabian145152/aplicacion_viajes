<?php
require __DIR__ . '/vendor/autoload.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

class ChatServer implements MessageComponentInterface
{
    protected $clients;
    protected $db;

    public function __construct()
    {
        $this->clients = new \SplObjectStorage;

        // Conexión a tu MySQL (ajustá los datos)
        $this->db = new mysqli("localhost", "root", "belgrado", "app_viajes");
        if ($this->db->connect_error) {
            die("Error de conexión: " . $this->db->connect_error);
        }
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients->attach($conn);
        echo "Nueva conexión: ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        $data = json_decode($msg, true);

        if (!$data || !isset($data['accion'])) {
            return;
        }

        // ACCIÓN 1: El cliente se identifica al conectarse
        if ($data['accion'] === 'identificarse') {
            $usuarioId = (int)$data['usuario_id'];

            $stmt = $this->db->prepare("INSERT INTO usuarios_conectados (usuario_id, resource_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE resource_id = ?");
            $stmt->bind_param("iii", $usuarioId, $from->resourceId, $from->resourceId);
            $stmt->execute();
            $stmt->close();

            echo "🟢 Usuario/Móvil $usuarioId identificado con conexión {$from->resourceId}\n";
            return;
        }

        // ACCIÓN 2: Ping para mantener la conexión viva
        if ($data['accion'] === 'ping') {
            return; // Solo con recibirlo sabemos que está vivo
        }

        // ACCIÓN 3: El cliente envía un mensaje de chat
        if ($data['accion'] === 'enviar_mensaje') {
            $emisorId = (int)$data['emisor_id'];
            $receptorId = (int)$data['receptor_id'];
            $texto = $this->db->real_escape_string($data['mensaje']);

            // Guardar en la tabla mensajes (con leido = 0 por defecto)
            $sql = "INSERT INTO mensajes (emisor_id, receptor_id, mensaje, leido) VALUES ($emisorId, $receptorId, '$texto', 0)";
            if (!$this->db->query($sql)) {
                echo "❌ Error al guardar: " . $this->db->error . "\n";
                return;
            }

            // Buscar la conexión del receptor para enviarle el mensaje
            $stmt = $this->db->prepare("SELECT resource_id FROM usuarios_conectados WHERE usuario_id = ?");
            $stmt->bind_param("i", $receptorId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                $receptorResourceId = (int)$row['resource_id'];

                foreach ($this->clients as $client) {
                    if ($client->resourceId == $receptorResourceId) {
                        $payload = json_encode([
                            'tipo' => 'nuevo_mensaje',
                            'emisor_id' => $emisorId,
                            'mensaje' => $data['mensaje']
                        ]);
                        $client->send($payload);
                        break;
                    }
                }
            }
            $stmt->close();
        }

        // 🔥 ACCIÓN 4: Marcar mensajes como leídos
        if ($data['accion'] === 'marcar_leido') {
            $emisorId = (int)$data['emisor_id'];   // El que envió (el operador/PC)
            $receptorId = (int)$data['receptor_id']; // El que lee (el móvil/celular)

            echo "👀 Recibida notificación de lectura: Emisor $emisorId -> Receptor $receptorId\n";

            // 1. Actualizamos en la base de datos
            $sql = "UPDATE mensajes SET leido = 1 WHERE emisor_id = $emisorId AND receptor_id = $receptorId AND leido = 0";
            $this->db->query($sql);

            // 2. Buscamos la conexión del emisor para avisarle que fue leído
            $stmt = $this->db->prepare("SELECT resource_id FROM usuarios_conectados WHERE usuario_id = ?");
            $stmt->bind_param("i", $emisorId);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                $emisorResourceId = (int)$row['resource_id'];
                echo "🔍 Buscando conexión del emisor $emisorId (Resource: $emisorResourceId)\n";

                foreach ($this->clients as $client) {
                    if ($client->resourceId == $emisorResourceId) {
                        // Le avisamos a la PC que el mensaje fue leído
                        $client->send(json_encode([
                            'tipo' => 'mensaje_leido',
                            'receptor_id' => $receptorId
                        ]));
                        echo "✅ Aviso de leído enviado a la conexión {$client->resourceId}\n";
                        break;
                    }
                }
            } else {
                echo "⚠️ El emisor $emisorId no está conectado, no se pudo avisar.\n";
            }
            $stmt->close();
            return;
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);

        $stmt = $this->db->prepare("DELETE FROM usuarios_conectados WHERE resource_id = ?");
        $stmt->bind_param("i", $conn->resourceId);
        $stmt->execute();
        $stmt->close();

        echo "🔴 Conexión {$conn->resourceId} cerrada\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        echo "❌ Error en conexión {$conn->resourceId}: {$e->getMessage()}\n";
        $conn->close();
    }
}

// Iniciar el servidor en el puerto 8080
$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new ChatServer()
        )
    ),
    8080
);

echo "🚀 Servidor WebSocket corriendo en ws://0.0.0.0:8080\n";
$server->run();
