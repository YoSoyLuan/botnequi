<?php
// difundir.php - Script para difusión masiva de mensajes vía CLI de manera robusta y optimizada

if (php_sapi_name() !== 'cli') {
    die("Este script solo puede ser ejecutado desde la línea de comandos (CLI).\n");
}

if ($argc < 2) {
    die("Uso: php difundir.php \"Tu mensaje de difusión\" [admin_chat_id]\n");
}

$mensaje_difusion = $argv[1];
$admin_chat_id = isset($argv[2]) ? $argv[2] : null;

// Cargar bot.php para extraer el token dinámicamente
$bot_php_content = file_get_contents(__DIR__ . '/bot.php');

if (preg_match('/\$botToken\s*=\s*[\'"]([^\'"]+)[\'"]/', $bot_php_content, $matches)) {
    $botToken = $matches[1];
} else {
    die("Error: No se pudo extraer la variable \$botToken del archivo bot.php.\n");
}

function sendTelegramMessage($token, $chat_id, $text) {
    $url = "https://api.telegram.org/bot{$token}/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'markdown'
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}

echo "--------------------------------------------------------\n";
echo "🔮 MagickNequi — Difusor de Mensajes Masivo (CLI Mode)\n";
echo "--------------------------------------------------------\n";
echo "Bot Token: " . substr($botToken, 0, 10) . "...\n";
echo "Mensaje: \"$mensaje_difusion\"\n\n";

$db_path = __DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db';
$usuarios_ids = [];
$usando_sqlite = false;
$db = null;
$usuarios_data = [];
$json_dirty = false;

// 1. Obtener los IDs activos de forma eficiente
if (class_exists('SQLite3') && file_exists($db_path)) {
    try {
        $db = new SQLite3($db_path);
        
        // Crear columna is_active si no existe
        @$db->exec("ALTER TABLE usuarios ADD COLUMN is_active INTEGER DEFAULT 1");
        
        $results = $db->query('SELECT id FROM usuarios WHERE is_active = 1');
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
            $usuarios_ids[] = $row['id'];
        }
        $usando_sqlite = true;
        echo "📂 Cargados " . count($usuarios_ids) . " usuarios ACTIVOS desde SQLite (usuarios.db).\n";
    } catch (Exception $e) {
        echo "⚠️ Error al leer de SQLite: " . $e->getMessage() . "\n";
        if ($db) {
            $db->close();
            $db = null;
        }
    }
}

$usuarios_json_path = __DIR__ . DIRECTORY_SEPARATOR . 'usuarios.json';
if (!$usando_sqlite) {
    if (file_exists($usuarios_json_path)) {
        echo "📂 Leyendo usuarios desde usuarios.json...\n";
        $json = file_get_contents($usuarios_json_path);
        $usuarios_data = json_decode($json, true);
        if (is_array($usuarios_data)) {
            foreach ($usuarios_data as $uid => $udata) {
                if (!isset($udata['is_active']) || $udata['is_active'] !== false) {
                    $usuarios_ids[] = $uid;
                }
            }
            echo "📂 Cargados " . count($usuarios_ids) . " usuarios ACTIVOS desde usuarios.json.\n";
        }
    }
}

$total = count($usuarios_ids);
if ($total === 0) {
    if ($admin_chat_id) {
        sendTelegramMessage($botToken, $admin_chat_id, "❌ Error: No hay usuarios activos registrados para hacer difusión.");
    }
    if ($db) $db->close();
    die("❌ Error: No hay usuarios activos registrados a los cuales difundir.\n");
}

if ($admin_chat_id) {
    sendTelegramMessage($botToken, $admin_chat_id, "🚀 *Difusión iniciada en segundo plano* para *{$total}* usuarios.\nTe avisaré por aquí cuando termine.");
}

echo "🚀 Iniciando proceso de difusión...\n";
echo "👉 Presiona [Ctrl + C] en la consola para abortar el proceso.\n\n";

$exitosos = 0;
$fallidos = 0;
$bloqueados = 0; // Usuarios que bloquearon al bot o eliminaron su cuenta
$inicio = time();

// Inicializar sesión cURL para reusar conexión TCP
$ch = curl_init();
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 12);

foreach ($usuarios_ids as $index => $id_destino) {
    $current_num = $index + 1;
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    
    $data = [
        'chat_id' => $id_destino,
        'text' => $mensaje_difusion,
        'parse_mode' => 'markdown'
    ];
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    
    $retry = true;
    $attempts = 0;
    
    while ($retry && $attempts < 3) {
        $attempts++;
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        if ($http_code == 200) {
            $res_data = json_decode($result, true);
            if (isset($res_data['ok']) && $res_data['ok'] === true) {
                $exitosos++;
            } else {
                $fallidos++;
            }
            $retry = false;
        } elseif ($http_code == 429) {
            // Telegram Rate Limit
            $res_data = json_decode($result, true);
            $retry_after = $res_data['parameters']['retry_after'] ?? 5;
            echo "\n⚠️ Rate Limit alcanzado por Telegram. Esperando {$retry_after} segundos...\n";
            sleep($retry_after);
            // Sigue en bucle para reintentar este mismo ID
        } elseif ($http_code == 403 || $http_code == 400) {
            // El usuario bloqueó al bot, borró su cuenta o el ID no es válido
            $bloqueados++;
            $retry = false;
            
            // Marcar como inactivo en la base de datos
            if ($usando_sqlite && $db) {
                try {
                    $db->exec("UPDATE usuarios SET is_active = 0 WHERE id = " . (int)$id_destino);
                } catch (Exception $e) {}
            } else {
                if (isset($usuarios_data[$id_destino])) {
                    $usuarios_data[$id_destino]['is_active'] = false;
                    $json_dirty = true;
                }
            }
        } else {
            // Error de red temporal, pausar un momento antes de reintentar
            usleep(500000); // 0.5s
        }
    }
    
    // Guardar el JSON periódicamente cada 100 bloqueados para evitar pérdida de progreso
    if ($json_dirty && $bloqueados % 100 === 0) {
        file_put_contents($usuarios_json_path, json_encode($usuarios_data, JSON_PRETTY_PRINT));
        $json_dirty = false;
    }
    
    // Calcular tiempos estimados de finalización
    $tiempo_transcurrido = time() - $inicio;
    $tiempo_estimado_restante = 0;
    if ($current_num > 0 && $tiempo_transcurrido > 0) {
        $tiempo_estimado_restante = round((($total - $current_num) * ($tiempo_transcurrido / $current_num)));
    }
    
    $min_trans = floor($tiempo_transcurrido / 60);
    $seg_trans = $tiempo_transcurrido % 60;
    $min_rest = floor($tiempo_estimado_restante / 60);
    $seg_rest = $tiempo_estimado_restante % 60;
    $porcentaje = round(($current_num / $total) * 100, 1);
    
    // Imprimir línea de progreso interactiva
    printf("\rProgreso: %d/%d (%0.1f%%) | Éxitos: %d | Fallidos: %d | Bloqueados: %d | Tiempo: %02d:%02d (Restan: %02d:%02d)", 
        $current_num, $total, $porcentaje, $exitosos, $fallidos, $bloqueados, 
        $min_trans, $seg_trans, $min_rest, $seg_rest);
    
    // Pausa para no sobrepasar el límite global de Telegram (máximo 30 peticiones por segundo)
    usleep(35000);
}

curl_close($ch);

// Cerrar base de datos SQLite si estaba abierta
if ($usando_sqlite && $db) {
    $db->close();
}

// Guardar JSON al finalizar
if ($json_dirty) {
    file_put_contents($usuarios_json_path, json_encode($usuarios_data, JSON_PRETTY_PRINT));
}

$duracion = time() - $inicio;
$minutos = floor($duracion / 60);
$segundos = $duracion % 60;

echo "\n\n--------------------------------------------------------\n";
echo "🏁 ¡Difusión Completada con Éxito!\n";
echo "--------------------------------------------------------\n";
echo "📊 Estadísticas finales:\n";
echo "✅ Mensajes recibidos con éxito: $exitosos\n";
echo "🚫 Bot bloqueado por usuarios/Inactivos: $bloqueados\n";
echo "❌ Errores de envío de API/Red: $fallidos\n";
echo "⏱️ Tiempo total empleado: {$minutos}m {$segundos}s\n";
echo "--------------------------------------------------------\n";

if ($admin_chat_id) {
    $reporte = "🏁 *¡Difusión finalizada!*\n\n";
    $reporte .= "👥 *Total usuarios procesados:* `{$total}`\n";
    $reporte .= "✅ *Enviados con éxito:* `{$exitosos}`\n";
    $reporte .= "🚫 *Bloqueados/Inactivos:* `{$bloqueados}`\n";
    $reporte .= "❌ *Errores:* `{$fallidos}`\n";
    $reporte .= "⏱️ *Tiempo total:* `{$minutos}m {$segundos}s`";
    sendTelegramMessage($botToken, $admin_chat_id, $reporte);
}
