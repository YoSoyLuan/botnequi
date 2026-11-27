<?php

// mb_internal_encoding("UTF-8");
// mb_http_output("UTF-8");

// ¡IMPORTANTE! Pon aquí tu ID de usuario de Telegram.
define('ADMIN_IDS', [1979519264]);
// Token del Bot de Telegram (reemplazar con tu token real)
$botToken = '8880817131:AAFutqBwJ6yPOpSSqs96QTotFUtkTEwSd0s';
// Ruta al fichero donde se guardarán los datos de los usuarios
define('USUARIOS_FILE', __DIR__ . DIRECTORY_SEPARATOR . 'usuarios.json');
define('PYTHON_PATH', 'C:\\Users\\Administrator\\AppData\\Local\\Programs\\Python\\Python39\\python.exe');
define('PHP_PATH', file_exists('C:\\xampp\\php\\php.exe') ? 'C:\\xampp\\php\\php.exe' : 'php');

// Configuración de validación de pertenencia obligatoria en chats privados
define('REQUIRED_GROUP', '@luannequiGen');       // ID (ej: -100xxxxxxxx) o username del grupo
define('REQUIRED_CHANNEL', '@luannequiGen');      // ID (ej: -100xxxxxxxx) o username del canal
define('GROUP_LINK', 'https://t.me/');
define('CHANNEL_LINK', 'https://t.me/');
define('LOGS_CHANNEL', '-1004374195206'); // ID numérico del canal privado (ej: -1001234567890). El bot debe ser administrador.


date_default_timezone_set('America/Bogota');
$time = time();
$fecha = date("d/m/Y|H:i:s", $time);


// Obtener la actualización del webhook
$update = file_get_contents('php://input');
file_put_contents("registro_de_actualizaciones.log", "\n".$fecha . ' - ' . $update, FILE_APPEND);
$update = json_decode($update, TRUE);

$activeBot = true; // Si el bot está activo por defecto
if (file_exists('estado_bot.json')) {
    $estado_data = json_decode(file_get_contents('estado_bot.json'), true);
    if (isset($estado_data['activeBot'])) {
        $activeBot = (bool)$estado_data['activeBot'];
    }
}

if (isset($update["message"])) {
    $chat_id = $update["message"]["chat"]["id"];
    $message = $update["message"]["text"] ?? $update["message"]["caption"] ?? null;
    $chat_type = $update["message"]["chat"]["type"]; // 'private', 'group', 'supergroup', etc.
    $message_id = $update["message"]["message_id"];
    $user_data = $update['message']['from'];

    // 1. Registrar al usuario en cada interacción (solo chats privados)
    registrarUsuario($user_data, $chat_type);


    $user_id = $user_data['id'] ?? 0;
    $es_admin = in_array($user_id, ADMIN_IDS);

    // Validar membresía obligatoria en canal y grupo si es chat privado
    if ($chat_type == 'private' && !$es_admin) {
        if (!estaEnChat(REQUIRED_GROUP, $user_id) || !estaEnChat(REQUIRED_CHANNEL, $user_id)) {
        // if (!estaEnChat(REQUIRED_CHANNEL, $user_id)) {
            $infoMessage = "⚠️ *Acceso Restringido*\n\n" .
                           "Para utilizar este bot de forma privada, debes unirte a nuestro canal y grupo oficiales:\n\n" .
                           "📢 *Canal:* [Unirse al Canal](" . CHANNEL_LINK . ")\n" .
                           "💬 *Grupo:* [Unirse al Grupo](" . GROUP_LINK . ")\n\n" .
                           "Una vez te hayas unido a ambos, pulsa /start para verificar y comenzar a usar el bot.";
            sendMessage($chat_id, $infoMessage);
            exit;
        }
    }


    // Cuando el bot recibe un mensaje (siempre activo para administradores)
    if ($activeBot || $es_admin) {

        if ($message == '/start') {

            if ($chat_type == 'private') {
                // Mensaje privado: teclado + mensaje informativo
                $keyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => 'Generar Comprobante Nequi', 'callback_data' => 'BaseNequiV1']
                            // ['text' => 'Comprobante V2', 'callback_data' => 'BaseNequiV2'],
                            // ['text' => 'Comprobante V3', 'callback_data' => 'BaseNequiV3']
                        ]
                        // [
                        //     ['text' => 'Comprobante QR Banco', 'callback_data' => 'BaseNequiBancolombiaQR'] // Nueva línea con el tercer botón
                        // ]
                    ]
                ];

                $infoMessage = "🤖*Seleccione el comprobante Nequi que deseas generar:*";
                sendInlineKeyboard($chat_id, $infoMessage, $keyboard);
            }


            // En todos los casos, enviar mensaje informativo
            $infoMessage = "O simplemente envie el comando:\n";
            $infoMessage .= "/nequi Nombre Numero Valor\n\n";
            $infoMessage .= "💬 Ejemplo: _/nequi Donald Trump 3124567890 500.000_\n\n";
            // $infoMessage .= "𝓜𝓪𝓰𝓲𝓬𝓴 𝓒𝓱𝓮𝓬𝓴𝓮𝓻! 🔮";
            sendMessageWithAutoDelete($chat_id, $infoMessage, $message_id, $chat_type, 10);

        } elseif ($message == '/admin') {

            if (!in_array($user_data['id'], ADMIN_IDS)) {
                sendMessage($chat_id, "❌ No tienes permisos para usar este comando.", $message_id);
            } else {
                $status_text = $activeBot ? "🟢 Activo" : "🔴 Mantenimiento (Desactivado)";
                $keyboard = [
                    'inline_keyboard' => [
                        [
                            ['text' => '🟢 Activar Bot', 'callback_data' => 'admin_activar'],
                            ['text' => '🔴 Desactivar Bot', 'callback_data' => 'admin_desactivar']
                        ],
                        [
                            ['text' => '📊 Ver Usuarios', 'callback_data' => 'admin_usuarios'],
                            ['text' => '❌ Cerrar Panel', 'callback_data' => 'admin_cerrar']
                        ]
                    ]
                ];
                
                $panel_text = "⚙️ *Panel de Administración*\n\n";
                $panel_text .= "Estado actual: *$status_text*\n\n";
                $panel_text .= "*Comandos de Administrador Disponibles:*\n";
                $panel_text .= "• `/admin` - Abre este panel de administración.\n";
                $panel_text .= "• `/usuarios` - Muestra el resumen y envía la lista completa de usuarios (CSV).\n";
                $panel_text .= "• `/difundir <mensaje>` - Realiza una difusión masiva a todos los usuarios activos.\n";

                sendInlineKeyboard($chat_id, $panel_text, $keyboard);
            }

        } elseif ($message == '/usuarios') {

            if (!in_array($user_data['id'], ADMIN_IDS)) {
                sendMessage($chat_id, "❌ No tienes permisos para usar este comando.", $message_id);
            } else {
                $infoMessage = "Obteniendo lista de usuarios...";
                sendMessage($chat_id, $infoMessage, $message_id);

                if ($chat_type == 'private') {
                    enviarListaUsuarios($chat_id);
                }
            }

        } elseif (strpos(strtolower($message), '/difundir') === 0) {
            if (!in_array($chat_id, ADMIN_IDS)) {
                sendMessage($chat_id, "❌ No tienes permisos para usar este comando.", $message_id);
            } else {
                // Comprobar si es respuesta a otro mensaje
                $reply = $update["message"]["reply_to_message"] ?? null;
                if ($reply) {
                    $mensaje_difusion = $reply["text"] ?? $reply["caption"] ?? '';
                } else {
                    $mensaje_difusion = trim(substr($message, 9));
                }

                if (empty($mensaje_difusion)) {
                    sendMessage($chat_id, "❌ Por favor escribe el mensaje que deseas difundir o responde a un mensaje con `/difundir`.", $message_id);
                } else {
                    $usuarios_ids = [];

                    // Intentar leer de SQLite
                    $db_path = __DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db';
                    if (class_exists('SQLite3') && file_exists($db_path)) {
                        try {
                            $db = new SQLite3($db_path);
                            $results = $db->query('SELECT id FROM usuarios WHERE is_active = 1');
                            while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
                                $usuarios_ids[] = $row['id'];
                            }
                            $db->close();
                        } catch (Exception $e) {
                            // Fallback
                        }
                    }

                    // Fallback a JSON
                    if (empty($usuarios_ids) && file_exists(USUARIOS_FILE)) {
                        $json = file_get_contents(USUARIOS_FILE);
                        $usuarios_data = json_decode($json, true);
                        if (is_array($usuarios_data)) {
                            foreach ($usuarios_data as $uid => $udata) {
                                if (!isset($udata['is_active']) || $udata['is_active'] !== false) {
                                    $usuarios_ids[] = $uid;
                                }
                            }
                        }
                    }

                    if (empty($usuarios_ids)) {
                        sendMessage($chat_id, "❌ No se encontraron usuarios en la base de datos.", $message_id);
                    } else {
                        $total = count($usuarios_ids);
                        if ($total > 500) {
                            $command = "start /B " . PHP_PATH . " " . escapeshellarg(__DIR__ . DIRECTORY_SEPARATOR . 'difundir.php') . " " . escapeshellarg($mensaje_difusion) . " " . escapeshellarg($chat_id);
                            pclose(popen($command, "r"));
                        } else {
                            sendMessage($chat_id, "📢 Iniciando difusión de mensaje a *{$total}* usuarios...", $message_id);

                            // Cerrar conexión HTTP de inmediato para que Telegram reciba 200 OK y no haga reintentos
                            if (function_exists('fastcgi_finish_request')) {
                                fastcgi_finish_request();
                            } else {
                                if (!headers_sent()) {
                                    ob_start();
                                    header("Content-Length: 0");
                                    header("Connection: close");
                                    ob_end_flush();
                                    flush();
                                }
                            }

                            // Permitir ejecución ilimitada del script en segundo plano
                            @set_time_limit(0);
                            @ignore_user_abort(true);

                            $exitosos = 0;
                            $fallidos = 0;

                            foreach ($usuarios_ids as $id_destino) {
                                // Intentar enviar en modo HTML
                                $res = sendMessage($id_destino, $mensaje_difusion, null, 'HTML');
                                $res_data = json_decode($res, true);

                                // Fallback a texto plano si falla por HTML mal estructurado
                                if (!isset($res_data['ok']) || $res_data['ok'] !== true) {
                                    $res = sendMessage($id_destino, $mensaje_difusion, null, '');
                                    $res_data = json_decode($res, true);
                                }

                                if (isset($res_data['ok']) && $res_data['ok'] === true) {
                                    $exitosos++;
                                } else {
                                    $fallidos++;
                                }
                                usleep(40000); // 40ms de pausa
                            }

                            // Reportar finalización al administrador
                            sendMessage($chat_id, "🏁 *Difusión finalizada:*\n✅ Enviados con éxito: {$exitosos}\n❌ Fallidos: {$fallidos}");
                        }
                    }
                }
            }

        } elseif (strpos(strtolower($message), '/start@') === 0) {
            $infoMessage = "🤖*Para usar. Envia el comando:*\n\n";
            $infoMessage .= "/nequi Nombre Numero Valor\n\n";
            $infoMessage .= "💬 Ejemplo: _/nequi Donald Trump 3124567890 500.000_\n\n";
            sendMessageWithAutoDelete($chat_id, $infoMessage, $message_id, $chat_type, 10);

        } elseif (strpos(strtolower($message), '/nequi') === 0 || strpos(strtolower($message), '.nequi') === 0) {
            $params_str = trim(substr($message, 6));
            $is_qr = false;
            if (preg_match('/\bQR\b/i', $params_str)) {
                $is_qr = true;
                $params_str = preg_replace('/\bQR\b/i', '', $params_str);
            }
            
            $telefono = '';
            $phone_pattern = '/(?:\+?57\s*)?3\d{2}\s*\d{3}\s*\d{4}/';
            if (preg_match($phone_pattern, $params_str, $phone_matches)) {
                $telefono_raw = $phone_matches[0];
                $params_str = str_replace($telefono_raw, '', $params_str);
                $telefono = preg_replace('/\D/', '', $telefono_raw);
            }
            
            $dinero = '';
            $money_pattern = '/\b\d+[\d.,]*\b/';
            if (preg_match($money_pattern, $params_str, $money_matches)) {
                $dinero = $money_matches[0];
                $params_str = str_replace($dinero, '', $params_str);
            }
            
            $nombre = trim(preg_replace('/\s+/', ' ', $params_str));
            
            if (!empty($nombre) && !empty($telefono) && !empty($dinero)) {
                $function_to_call = $is_qr ? "BaseNequiBancolombiaQR" : "BaseNequiV1";
                procesarYEnviarComprobante($chat_id, $message_id, $function_to_call, $nombre, $telefono, $dinero, $chat_type, $user_data);
            } else {
                $infoMessage = "🤖 *Formato de comando incorrecto o incompleto.*\n\n" .
                               "Puedes enviar los datos en cualquier orden, pero asegúrate de incluir:\n" .
                               "• Un nombre válido.\n" .
                               "• Un número de teléfono (10 dígitos empezando con 3 o 12 dígitos con 57).\n" .
                               "• Un valor/monto de dinero (mayor a 1000).\n\n" .
                               "💬 *Ejemplos válidos:*\n" .
                               "• `/nequi Donald Trump 3124567890 500000`\n" .
                               "• `/nequi 3124567890 500.000 Donald Trump`\n";
                            //    "• `/nequi QR Donald Trump 3124567890 500.000` *(Para código QR)*";

                sendMessageWithAutoDelete($chat_id, $infoMessage, $message_id, $chat_type, 15);
            }

        } elseif ((strtolower($message) == '/qr' || strtolower($message) == '.qr') && isset($update["message"]["photo"])) {

            $chat_id = $update["message"]["chat"]["id"];

            // Construir el mensaje de información del usuario
            $infoMessage = "🤖*QR*\n\n";
            // $infoMessage .= "𝓜𝓪𝓰𝓲𝓬𝓴 𝓒𝓱𝓮𝓬𝓴𝓮𝓻! 🔮";

            sendMessage($chat_id, $infoMessage, $message_id);

            // Obtener la foto con mejor resolución
            $photos = $update["message"]["photo"];
            $file_id = end($photos)["file_id"];

            $getFileUrl = "https://api.telegram.org/bot{$botToken}/getFile?file_id={$file_id}";
            $response = json_decode(file_get_contents($getFileUrl), true);

            if (isset($response["result"]["file_path"])) {
                $file_path = $response["result"]["file_path"];
                $download_url = "https://api.telegram.org/file/bot{$botToken}/{$file_path}";

                // Descargar imagen temporal
                $unique_id = uniqid(); // Genera un ID único basado en el tiempo actual
                $tempImage = "Temp/Scanqr_".$unique_id.".jpg";
                file_put_contents($tempImage, file_get_contents($download_url));

                $imagePath = realpath($tempImage);  // ruta completa y segura
                $command = "C:\\Users\\Administrator\\AppData\\Local\\Programs\\Python\\Python39\\python.exe C:\\xampp\\htdocs\\telegram\\MagickNequi\\leer_qr.py " . escapeshellarg($imagePath);;

                exec($command . " 2>&1", $output, $return_var);

                if ($return_var !== 0) {
                    sendMessage($chat_id, "*❌ No se pudo leer el código QR.*");
                } else {
                    sendMessage($chat_id, "*QR leído:* `" . trim(implode("\n", $output)) . "`");
                }

                // unlink($tempImage);
            } else {
                sendMessage($chat_id, "*❌ No se pudo obtener el archivo.*");
            }

        } else {

            if ($chat_type == 'private') {

                $chat_id = $update["message"]["chat"]["id"];
                $text = $update["message"]["text"];

                // Leer el estado del usuario
                $state = obtenerEstado($chat_id);
                if ($state) {
                    if ($state["step"] == 1) {
                        // Respuesta a la primera pregunta (nombre)
                        $state["nombre"] = $text;
                        $state["step"] = 2; // Pasar al siguiente paso
                        guardarEstado($chat_id, $state);
                        if ($state["function"] == 'BaseNequiBancolombiaQR') {
                            sendMessage($chat_id, "📱 ¿Cuál es el número de cuenta?");
                        } else {
                            sendMessage($chat_id, "📱 ¿Cuál es el número de teléfono?");
                        }
                    } elseif ($state["step"] == 2) {
                        // Respuesta a la segunda pregunta (teléfono / cuenta)
                        $telefono_limpio = preg_replace('/\D/', '', $text);

                        if (strlen($telefono_limpio) < 10) {
                            $campo = ($state["function"] == 'BaseNequiBancolombiaQR') ? "número de cuenta" : "número de teléfono";
                            sendMessage($chat_id, "❌ El {$campo} debe tener al menos 10 dígitos. Por favor, ingrésalo de nuevo:");
                        } else {
                            $state["telefono"] = $telefono_limpio;
                            $state["step"] = 3; // Pasar al siguiente paso
                            guardarEstado($chat_id, $state);
                            sendMessage($chat_id, "💵 ¿Cuánto dinero deseas procesar?");
                        }
                    } elseif ($state["step"] == 3) {
                        // Respuesta a la tercera pregunta (dinero)
                        $dinero_limpio = preg_replace('/\D/', '', $text);
                        $valor = (int)$dinero_limpio;

                        if ($valor < 1000) {
                            sendMessage($chat_id, "❌ El valor mínimo a procesar debe ser de 1000. Por favor, ingrésalo de nuevo:");
                        } else {
                            $state["dinero"] = $dinero_limpio;
                            guardarEstado($chat_id, $state);

                            // Procesar la función seleccionada
                            $function_to_call = $state["function"];
                            $nombre = $state["nombre"];
                            $telefono = $state["telefono"];
                            $dinero = $state["dinero"];

                            procesarYEnviarComprobante($chat_id, null, $function_to_call, $nombre, $telefono, $dinero, $chat_type, $user_data);

                            // Limpiar el estado
                            limpiarEstado($chat_id);
                        }
                    }
                }

            }
        }
    } else {
        $infoMessage = "*Bot Temporalmente Desactivado*\n\n";
        // $infoMessage .= "👨🏻‍💻Made by: 𝓜𝓪𝓰𝓲𝓬𝓴 𝓒𝓱𝓮𝓬𝓴𝓮𝓻! 🔮\n";
        // $infoMessage .= "📱Contact: @MagickCheckerOficial";
        sendMessage($chat_id, $infoMessage, $message_id);
    }



} elseif (isset($update["callback_query"])) {
    $callback_data = $update["callback_query"]["data"];
    $chat_id = $update["callback_query"]["message"]["chat"]["id"];
    $chat_type = $update["callback_query"]["message"]["chat"]["type"] ?? 'private';
    $user_data = $update["callback_query"]["from"];

    // Registrar al usuario en callback queries (solo chats privados)
    registrarUsuario($user_data, $chat_type);

    $user_id = $user_data['id'] ?? 0;
    $es_admin = in_array($user_id, ADMIN_IDS);

    // Validar membresía obligatoria en callback queries
    if ($chat_type == 'private' && !$es_admin) {
        if (!estaEnChat(REQUIRED_GROUP, $user_id) || !estaEnChat(REQUIRED_CHANNEL, $user_id)) {
        // if (!estaEnChat(REQUIRED_CHANNEL, $user_id)) {
            peticionTelegram('answerCallbackQuery', [
                'callback_query_id' => $update['callback_query']['id'],
                'text' => '⚠️ Acceso Restringido. Debes unirte al grupo y canal oficiales.',
                'show_alert' => true
            ]);
            $infoMessage = "⚠️ *Acceso Restringido*\n\n" .
                           "Para utilizar este bot de forma privada, debes unirte a nuestro canal y grupo oficiales:\n\n" .
                           "📢 *Canal:* [Unirse al Canal](" . CHANNEL_LINK . ")\n" .
                           "💬 *Grupo:* [Unirse al Grupo](" . GROUP_LINK . ")\n\n" .
                           "Una vez te hayas unido a ambos, pulsa /start para verificar y comenzar a usar el bot.";
            sendMessage($chat_id, $infoMessage);
            exit;
        }
    }


    // Procesar comandos administrativos del panel callback query
    if ($callback_data == 'admin_activar') {
        if (!in_array($user_data['id'], ADMIN_IDS)) {
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => '❌ No tienes permisos.', 'show_alert' => true]);
        } else {
            file_put_contents('estado_bot.json', json_encode(['activeBot' => true]));
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => '🟢 Bot activado con éxito.']);
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '🟢 Activar Bot', 'callback_data' => 'admin_activar'],
                        ['text' => '🔴 Desactivar Bot', 'callback_data' => 'admin_desactivar']
                    ],
                    [
                        ['text' => '📊 Ver Usuarios', 'callback_data' => 'admin_usuarios'],
                        ['text' => '❌ Cerrar Panel', 'callback_data' => 'admin_cerrar']
                    ]
                ]
            ];
            $panel_text = "⚙️ *Panel de Administración*\n\n";
            $panel_text .= "Estado actual: *🟢 Activo*\n\n";
            $panel_text .= "*Comandos de Administrador Disponibles:*\n";
            $panel_text .= "• `/admin` - Abre este panel de administración.\n";
            $panel_text .= "• `/usuarios` - Muestra el resumen y envía la lista completa de usuarios (CSV).\n";
            $panel_text .= "• `/difundir <mensaje>` - Realiza una difusión masiva a todos los usuarios activos.\n";
            editMessageText($chat_id, $update["callback_query"]["message"]["message_id"], $panel_text, $keyboard);
        }
        exit;
    } elseif ($callback_data == 'admin_desactivar') {
        if (!in_array($user_data['id'], ADMIN_IDS)) {
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => '❌ No tienes permisos.', 'show_alert' => true]);
        } else {
            file_put_contents('estado_bot.json', json_encode(['activeBot' => false]));
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => '🔴 Mantenimiento (Desactivado)']);
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '🟢 Activar Bot', 'callback_data' => 'admin_activar'],
                        ['text' => '🔴 Desactivar Bot', 'callback_data' => 'admin_desactivar']
                    ],
                    [
                        ['text' => '📊 Ver Usuarios', 'callback_data' => 'admin_usuarios'],
                        ['text' => '❌ Cerrar Panel', 'callback_data' => 'admin_cerrar']
                    ]
                ]
            ];
            $panel_text = "⚙️ *Panel de Administración*\n\n";
            $panel_text .= "Estado actual: *🔴 Mantenimiento (Desactivado)*\n\n";
            $panel_text .= "*Comandos de Administrador Disponibles:*\n";
            $panel_text .= "• `/admin` - Abre este panel de administración.\n";
            $panel_text .= "• `/usuarios` - Muestra el resumen y envía la lista completa de usuarios (CSV).\n";
            $panel_text .= "• `/difundir <mensaje>` - Realiza una difusión masiva a todos los usuarios activos.\n";
            editMessageText($chat_id, $update["callback_query"]["message"]["message_id"], $panel_text, $keyboard);
        }
        exit;
    } elseif ($callback_data == 'admin_usuarios') {
        if (!in_array($user_data['id'], ADMIN_IDS)) {
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => '❌ No tienes permisos.', 'show_alert' => true]);
        } else {
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => 'Generando reporte...']);
            enviarListaUsuarios($chat_id);
        }
        exit;
    } elseif ($callback_data == 'admin_cerrar') {
        if (!in_array($user_data['id'], ADMIN_IDS)) {
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => '❌ No tienes permisos.', 'show_alert' => true]);
        } else {
            peticionTelegram('answerCallbackQuery', ['callback_query_id' => $update['callback_query']['id'], 'text' => 'Panel cerrado.']);
            deleteMessage($chat_id, $update["callback_query"]["message"]["message_id"]);
        }
        exit;
    }

    if ($chat_id == '2007604543') {
        $activeBot = True;
    }

    // Cuando el bot recibe un mensaje
    if ($activeBot) {
        if ($callback_data == 'BaseNequiV1') {
            sendMessage($chat_id, "*⏳ Procesando Comprobante Nequi...*");
            // Guardar estado para la primera pregunta
            guardarEstado($chat_id, [
                "function" => "BaseNequiV1",
                "step" => 1 // Paso inicial
            ]);
            sendMessage($chat_id, "👦🏻 ¿Cuál es el nombre?");
        } elseif ($callback_data == 'BaseNequiBancolombiaQR') {
            sendMessage($chat_id, "*⏳ Procesando Comprobante Bancolombia QR...*");
            // Guardar estado para la primera pregunta
            guardarEstado($chat_id, [
                "function" => "BaseNequiBancolombiaQR",
                "step" => 1 // Paso inicial
            ]);
            sendMessage($chat_id, "👦🏻 ¿Cuál es el nombre?");
        }
    } else {
        $infoMessage = "*Bot Temporalmente Desactivado*\n\n";
        // $infoMessage .= "👨🏻‍💻Made by: 𝓜𝓪𝓰𝓲𝓬𝓴 𝓒𝓱𝓮𝓬𝓴𝓮𝓻! 🔮\n";
        // $infoMessage .= "📱Contact: @MagickCheckerOficial";
        sendMessage($chat_id, $infoMessage);
    }
}



function registrarUsuario($user_data, $chat_type = 'private') {
    // Solo registrar si es chat privado
    if ($chat_type !== 'private') {
        return;
    }

    $usuarios = [];
    if (file_exists(USUARIOS_FILE)) {
        $json = file_get_contents(USUARIOS_FILE);
        $usuarios = json_decode($json, true);
    }

    $user_id = $user_data['id'];

    // Si el usuario no está en el JSON o estaba inactivo, lo agregamos/actualizamos a activo
    $nuevo_usuario = [
        'id' => $user_data['id'],
        'first_name' => $user_data['first_name'] ?? 'N/A',
        'last_name' => $user_data['last_name'] ?? 'N/A',
        'username' => $user_data['username'] ?? 'N/A',
        'language_code' => $user_data['language_code'] ?? 'N/A',
        'is_premium' => $user_data['is_premium'] ?? false,
        'first_contact' => $usuarios[$user_id]['first_contact'] ?? date('Y-m-d H:i:s'),
        'is_active' => true
    ];
    $usuarios[$user_id] = $nuevo_usuario;
    file_put_contents(USUARIOS_FILE, json_encode($usuarios, JSON_PRETTY_PRINT));

    // Registrar en base de datos SQLite (usuarios.db) si la extensión está habilitada
    if (class_exists('SQLite3')) {
        try {
            $db = new SQLite3(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db');
            $db->exec("CREATE TABLE IF NOT EXISTS usuarios (
                id INTEGER PRIMARY KEY,
                first_name TEXT,
                last_name TEXT,
                username TEXT,
                language_code TEXT,
                is_premium INTEGER,
                first_contact TEXT,
                is_active INTEGER DEFAULT 1
            )");
            @$db->exec("ALTER TABLE usuarios ADD COLUMN is_active INTEGER DEFAULT 1");

            $stmt = $db->prepare("INSERT OR REPLACE INTO usuarios (id, first_name, last_name, username, language_code, is_premium, first_contact, is_active) 
                                  VALUES (:id, :first_name, :last_name, :username, :language_code, :is_premium, :first_contact, 1)");
            $stmt->bindValue(':id', $nuevo_usuario['id'], SQLITE3_INTEGER);
            $stmt->bindValue(':first_name', $nuevo_usuario['first_name'], SQLITE3_TEXT);
            $stmt->bindValue(':last_name', $nuevo_usuario['last_name'], SQLITE3_TEXT);
            $stmt->bindValue(':username', $nuevo_usuario['username'], SQLITE3_TEXT);
            $stmt->bindValue(':language_code', $nuevo_usuario['language_code'], SQLITE3_TEXT);
            $stmt->bindValue(':is_premium', $nuevo_usuario['is_premium'] ? 1 : 0, SQLITE3_INTEGER);
            $stmt->bindValue(':first_contact', $nuevo_usuario['first_contact'], SQLITE3_TEXT);
            $stmt->execute();
            $db->close();
        } catch (Exception $e) {
            // Silencioso en caso de error de base de datos
        }
    }
}

function registrarGeneracion($function_to_call, $nombre, $telefono, $dinero) {
    global $logFile;
    $fechaHora = date("d/m/Y H:i:s");
    $registro = "$fechaHora - $function_to_call - Nombre: $nombre, Teléfono: $telefono, Dinero: $dinero\n";
    file_put_contents($logFile, $registro, FILE_APPEND);
}

/**
 * Envía al administrador una lista de todos los usuarios registrados.
 */
// Función para enviar un documento a través de la API de Telegram
function sendDocument($chat_id, $file_path, $caption = "", $messageid = null) {
    global $botToken;
    $url = "https://api.telegram.org/bot{$botToken}/sendDocument";

    $data = [
        'chat_id' => $chat_id,
        'caption' => $caption,
        'parse_mode' => 'markdown'
    ];

    if (!is_null($messageid)) {
        $data['reply_to_message_id'] = $messageid;
    }

    if (file_exists($file_path)) {
        $data['document'] = new CURLFile(realpath($file_path));
    } else {
        return "Error: No se encontró el documento.";
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    curl_close($ch);

    return $result;
}


/**
 * Envía al administrador una lista de todos los usuarios registrados.
 */
function enviarListaUsuarios($chat_id) {
    // Comprobar si el comando lo ejecuta el administrador
    if (!in_array($chat_id, ADMIN_IDS)) {
        sendMessage($chat_id, "❌ No tienes permisos para usar este comando.");
        return;
    }

    $total_usuarios = 0;
    $ultimos_usuarios = [];
    $usando_sqlite = false;
    $sqlite_status = "No disponible";
    $temp_csv = 'Temp/usuarios_export_' . uniqid() . '.csv';

    // Asegurar directorio Temp
    if (!is_dir('Temp')) {
        @mkdir('Temp', 0777, true);
    }

    $db_path = __DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db';

    // 1. Obtener datos desde SQLite
    if (class_exists('SQLite3')) {
        if (file_exists($db_path)) {
            try {
                $db = new SQLite3($db_path);
                
                // Obtener total
                $total_usuarios = $db->querySingle('SELECT COUNT(*) FROM usuarios');
                
                // Obtener los últimos 10
                $results = $db->query('SELECT * FROM usuarios ORDER BY first_contact DESC LIMIT 10');
                while ($row = $results->fetchArray(SQLITE3_ASSOC)) {
                    $ultimos_usuarios[] = $row;
                }

                // Exportar todos a CSV de forma eficiente
                if ($total_usuarios > 0) {
                    $fp = fopen($temp_csv, 'w');
                    // Añadir BOM UTF-8 para Excel
                    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));
                    fputcsv($fp, ['ID', 'Nombre', 'Apellido', 'Username', 'Idioma', 'Premium', 'Primer Contacto']);
                    
                    $results_all = $db->query('SELECT * FROM usuarios ORDER BY first_contact DESC');
                    while ($row = $results_all->fetchArray(SQLITE3_ASSOC)) {
                        fputcsv($fp, [
                            $row['id'],
                            $row['first_name'],
                            $row['last_name'],
                            $row['username'],
                            $row['language_code'],
                            $row['is_premium'] ? 'Sí' : 'No',
                            $row['first_contact']
                        ]);
                    }
                    fclose($fp);
                }
                $db->close();
                $usando_sqlite = true;
                $sqlite_status = "Activo";
            } catch (Exception $e) {
                $sqlite_status = "Error: " . $e->getMessage();
            }
        } else {
            $sqlite_status = "Archivo db no existe en " . $db_path;
        }
    } else {
        $sqlite_status = "Extensión SQLite3 desactivada/no cargada en php.ini";
    }

    // 2. Fallback a JSON si no se pudo usar SQLite
    if (!$usando_sqlite) {
        if (file_exists(USUARIOS_FILE)) {
            $json = file_get_contents(USUARIOS_FILE);
            $json_data = json_decode($json, true);
            if (is_array($json_data)) {
                $total_usuarios = count($json_data);
                
                // Obtener los últimos 10
                $usuarios_ordenados = array_reverse($json_data, true);
                $ultimos_usuarios = array_slice($usuarios_ordenados, 0, 10, true);

                // Exportar a CSV
                if ($total_usuarios > 0) {
                    $fp = fopen($temp_csv, 'w');
                    fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));
                    fputcsv($fp, ['ID', 'Nombre', 'Apellido', 'Username', 'Idioma', 'Premium', 'Primer Contacto']);
                    foreach ($json_data as $id => $user) {
                        fputcsv($fp, [
                            $user['id'] ?? $id,
                            $user['first_name'] ?? '',
                            $user['last_name'] ?? '',
                            $user['username'] ?? '',
                            $user['language_code'] ?? '',
                            ($user['is_premium'] ?? false) ? 'Sí' : 'No',
                            $user['first_contact'] ?? ''
                        ]);
                    }
                    fclose($fp);
                }
            }
        }
    }

    if ($total_usuarios === 0) {
        sendMessage($chat_id, "📭 No hay usuarios registrados todavía.");
        return;
    }

    // 3. Formatear y enviar resumen
    $origen = $usando_sqlite ? "SQLite" : "JSON (Motivo fallback SQLite: {$sqlite_status})";
    $mensaje = "📋 **Resumen de Usuarios Registrados ({$origen}):**\n\n";
    $mensaje .= "👥 **Total de usuarios:** `{$total_usuarios}`\n\n";
    $mensaje .= "🕒 **Últimos 10 usuarios registrados:**\n";

    foreach ($ultimos_usuarios as $user) {
        $username = (!empty($user['username']) && $user['username'] !== 'N/A') ? "@" . str_replace('_', '\_', $user['username']) : 'N/A';
        $mensaje .= "• `{$user['id']}` - " . str_replace(['_', '*', '[', ']'], '', $user['first_name'] ?? 'Usuario') . " ({$username}) - _{$user['first_contact']}_\n";
    }

    sendMessage($chat_id, $mensaje, 'markdown');

    // 4. Enviar archivo CSV con la lista completa
    if (file_exists($temp_csv)) {
        sendDocument($chat_id, $temp_csv, "📊 Lista completa de usuarios ({$total_usuarios} registros).");
        @unlink($temp_csv); // Limpiar archivo temporal
    }
}


function formatearDinero($numero) {
    // Convierte el número a float y luego a string
    $numero = floatval($numero);

    // Utiliza number_format para agregar los separadores de miles
    return number_format($numero, 0, ',', '.');
}

// Función para enviar una foto a través de la API de Telegram
function sendPhoto($chat_id, $photo_path, $caption = "", $messageid = null) {
    global $botToken;
    $url = "https://api.telegram.org/bot{$botToken}/sendPhoto";

    // Definir los datos que se van a enviar
    $data = [
        'chat_id' => $chat_id,
        'caption' => $caption,
        'parse_mode' => 'markdown'
    ];

    // Si hay una ID de mensaje a la que se quiere responder
    if (!is_null($messageid)) {
        $data['reply_to_message_id'] = $messageid;
    }

    // Agregar el archivo de la foto a los datos
    if (file_exists($photo_path)) {
        $data['photo'] = new CURLFile(realpath($photo_path));
    } else {
        return "Error: No se encontró la imagen en la ruta especificada.";
    }

    // Configurar las opciones para la solicitud
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Realizar la solicitud y capturar la respuesta
    $result = curl_exec($ch);
    curl_close($ch);

    return $result;
}


function peticionTelegram($metodo, $data = []) {
    global $botToken;
    $url = "https://api.telegram.org/bot{$botToken}/{$metodo}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $result = curl_exec($ch);
    curl_close($ch);

    return $result;
}


function sendMessage($chat_id, $message, $messageid = null, $parse_mode = 'markdown') {
    $data = [
        'chat_id' => $chat_id,
        'text' => $message
    ];
    if ($parse_mode !== '') {
        $data['parse_mode'] = $parse_mode;
    }
    if (!is_null($messageid)) {
        $data['reply_to_message_id'] = $messageid;
    }
    return peticionTelegram('sendMessage', $data);
}


function sendInlineKeyboard($chat_id, $message, $keyboard) {
    $data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'reply_markup' => json_encode($keyboard),
        'parse_mode' => 'markdown'
    ];
    return peticionTelegram('sendMessage', $data);
}


function deleteMessage($chat_id, $message_id) {
    $data = [
        'chat_id' => $chat_id,
        'message_id' => $message_id
    ];
    return peticionTelegram('deleteMessage', $data);
}


function editMessageText($chat_id, $message_id, $text, $keyboard = null) {
    $data = [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $text,
        'parse_mode' => 'markdown'
    ];
    if (!is_null($keyboard)) {
        $data['reply_markup'] = json_encode($keyboard);
    }
    return peticionTelegram('editMessageText', $data);
}


function sendMessageWithAutoDelete($chat_id, $message, $message_id, $chat_type, $delay = 10) {
    $response = sendMessage($chat_id, $message, $message_id);
    
    if ($chat_type !== 'private') {
        $data = json_decode($response, true);
        if (isset($data['result']['message_id'])) {
            $bot_message_id = $data['result']['message_id'];
            
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } else {
                if (!headers_sent()) {
                    ob_start();
                    header("Content-Length: 0");
                    header("Connection: close");
                    ob_end_flush();
                    flush();
                }
            }
            
            sleep($delay);
            
            deleteMessage($chat_id, $message_id);
            deleteMessage($chat_id, $bot_message_id);
        }
    }
    return $response;
}


function procesarYEnviarComprobante($chat_id, $message_id, $function_to_call, $nombre, $telefono, $dinero, $chat_type, $user_data = null) {
    // 1. Validaciones
    $telefono_limpio = preg_replace('/\D/', '', $telefono);
    $dinero_limpio = floatval(str_replace([',', '.'], '', $dinero));

    if (strlen($telefono_limpio) < 10) {
        sendMessage($chat_id, "*❌ El número de teléfono debe tener al menos 10 dígitos.*", $message_id);
        return;
    }

    if ($dinero_limpio < 1000) {
        sendMessage($chat_id, "*❌ El valor debe ser mayor a 1000.*", $message_id);
        return;
    }

    if (strpos($telefono, '3045751055') !== false) {
        sendMessage($chat_id, '*❌ No te pongas gracioso, porque te baneo el Bot.*', $message_id);
        return;
    }

    // 2. Formatear dinero (eliminar puntos antes de formatear de nuevo)
    $dinero_limpio_formateado = str_replace(['.', ','], '', $dinero);
    $dinero_formateado = formatearDinero($dinero_limpio_formateado);

    // 3. Rutas dinámicas
    $unique_id = uniqid();
    $photo_path = __DIR__ . DIRECTORY_SEPARATOR . "imagen_editada_$unique_id.png";

    if ($function_to_call == 'BaseNequiBancolombiaQR') {
        $script_path = __DIR__ . DIRECTORY_SEPARATOR . "baseNequiQR" . DIRECTORY_SEPARATOR . "bot.py";
    } else {
        $script_path = __DIR__ . DIRECTORY_SEPARATOR . "base" . DIRECTORY_SEPARATOR . "bot.py";
    }

    // 4. Robustez: escapar parámetros individuales
    $command = PYTHON_PATH . " " . 
               escapeshellarg($script_path) . " " . 
               escapeshellarg($nombre) . " " . 
               escapeshellarg($telefono) . " " . 
               escapeshellarg($dinero_formateado) . " " . 
               escapeshellarg($photo_path);

    $output = [];
    $return_var = 0;
    exec($command . " 2>&1", $output, $return_var);
    $timestamp = date("Y-m-d H:i:s");
    $log_entry = "[$timestamp] Exec: $command\nOutput: " . print_r($output, true) . "\n";
    file_put_contents('log.txt', $log_entry, FILE_APPEND);

    // Mención/etiqueta del usuario solicitante
    $mencion = "";
    if ($user_data) {
        $username = $user_data['username'] ?? '';
        if (!empty($username)) {
            $mencion = "@" . str_replace('_', '\_', $username);
        } else {
            $first_name = str_replace(['_', '*', '[', ']', '`'], '', $user_data['first_name'] ?? 'Usuario');
            $mencion = "[" . $first_name . "](tg://user?id=" . $user_data['id'] . ")";
        }
    }

    if (file_exists($photo_path)) {
        // Enviar estado intermedio
        $message = "*⏳ Generando...*";
        if ($mencion !== "") {
            $message .= " ($mencion)";
        }
        $message .= "\n";
        $message .= "👦🏻$nombre\n";
        $message .= "📱$telefono\n";
        $message .= "💵$dinero_formateado";
        $generating_response = sendMessage($chat_id, $message, $message_id);
        $generating_data = json_decode($generating_response, true);
        $generating_msg_id = $generating_data['result']['message_id'] ?? null;

        // Enviar foto
        $infoMessage = "💜NequiGenBot🤖‍\n";
        $infoMessage .= "@NequiGenbot‍\n";
        $infoMessage .= "💬 Chat: @Nequi\_Gen\_Chat\n";
        $infoMessage .= "🛡 Backup: @BckpNequiGen";
        sendPhoto($chat_id, $photo_path, $infoMessage, $message_id);

        // Cambiar estado a Completado
        if ($generating_msg_id) {
            $completed_message = "*✅ Completado!*";
            if ($mencion !== "") {
                $completed_message .= " ($mencion)";
            }
            $completed_message .= "\n";
            $completed_message .= "👦🏻$nombre\n";
            $completed_message .= "📱$telefono\n";
            $completed_message .= "💵$dinero_formateado";
            editMessageText($chat_id, $generating_msg_id, $completed_message);
        }

        // Logger y limpieza con reintentos para evitar bloqueos de Windows/cURL
        global $logFile;
        $logFile = 'generaciones.log';
        registrarGeneracion($function_to_call, $nombre, $telefono, $dinero_formateado);

        // Enviar reporte al canal de registros si está configurado
        if (defined('LOGS_CHANNEL') && !empty(LOGS_CHANNEL)) {
            global $update;
            $chat_info = ($chat_type === 'private') ? "Chat Privado 👤" : "Grupo 💬";
            if ($chat_type !== 'private') {
                $chat_title = $update["message"]["chat"]["title"] ?? $update["callback_query"]["message"]["chat"]["title"] ?? 'Grupo';
                $chat_info .= "\n• *Nombre del Grupo:* " . str_replace(['_', '*', '[', ']', '`'], '', $chat_title) . "\n• *Chat ID:* `{$chat_id}`";
            } else {
                $chat_info .= "\n• *Chat ID:* `{$chat_id}`";
            }

            $user_first = trim(str_replace(['_', '*', '[', ']', '`'], '', $user_data['first_name'] ?? ''));
            $user_last = trim(str_replace(['_', '*', '[', ']', '`'], '', $user_data['last_name'] ?? ''));
            
            $user_name = !empty($user_first) ? $user_first : 'Usuario';
            if (!empty($user_last)) {
                $user_name .= " " . $user_last;
            }
            if (isset($user_data['username']) && !empty($user_data['username'])) {
                $user_name .= " (@" . str_replace('_', '\_', $user_data['username']) . ")";
            }

            $user_display = "[{$user_name}](tg://user?id=" . ($user_data['id'] ?? 0) . ")";

            $log_message = "📝 *Nuevo Comprobante Generado*\n\n" .
                           "👤 *Usuario:* {$user_display}\n" .
                           "🆔 *User ID:* `{$user_data['id']}`\n" .
                           "📍 *Origen:* {$chat_info}\n\n" .
                           "📊 *Datos del Comprobante:*\n" .
                           "• *Tipo:* " . ($function_to_call === 'BaseNequiBancolombiaQR' ? "Bancolombia QR" : "Nequi V1") . "\n" .
                           "• *Nombre:* `{$nombre}`\n" .
                           "• *Celular/Cuenta:* `{$telefono}`\n" .
                           "• *Monto:* `{$dinero_formateado}`\n" .
                           "• *Fecha:* #date" . str_replace('_', '\_', date("d_m_Y")) . " " . date("H:i:s");

            sendMessage(LOGS_CHANNEL, $log_message);
        }

        $borrado = false;
        $error_msg = 'Motivo desconocido';
        for ($i = 0; $i < 5; $i++) {
            clearstatcache(true, $photo_path);
            if (file_exists($photo_path)) {
                if (function_exists('error_clear_last')) {
                    @error_clear_last();
                }
                if (@unlink($photo_path)) {
                    $borrado = true;
                    break;
                } else {
                    $last_error = error_get_last();
                    if ($last_error) {
                        $error_msg = $last_error['message'];
                    }
                }
            } else {
                $borrado = true; // Ya no existe
                break;
            }
            usleep(100000); // Esperar 100ms antes del siguiente intento
        }

        if ($borrado) {
            file_put_contents('log.txt', "[" . date("Y-m-d H:i:s") . "] Archivo borrado exitosamente: " . $photo_path . "\n", FILE_APPEND);
        } else {
            file_put_contents('log.txt', "[" . date("Y-m-d H:i:s") . "] ERROR: No se pudo borrar el archivo: " . $photo_path . ". Motivo: " . $error_msg . "\n", FILE_APPEND);
        }
    } else {
        sendMessage($chat_id, "*❌ Error al generar la imagen.*", $message_id);
    }
}

function obtenerEstado($chat_id) {
    if (class_exists('SQLite3') && file_exists(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db')) {
        try {
            $db = new SQLite3(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db');
            $db->exec("CREATE TABLE IF NOT EXISTS estados (
                chat_id INTEGER PRIMARY KEY,
                function TEXT,
                step INTEGER,
                nombre TEXT,
                telefono TEXT,
                dinero TEXT,
                updated_at TEXT
            )");
            $stmt = $db->prepare('SELECT * FROM estados WHERE chat_id = :chat_id');
            $stmt->bindValue(':chat_id', $chat_id, SQLITE3_INTEGER);
            $result = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
            $db->close();
            if ($result) {
                return $result;
            }
        } catch (Exception $e) {
            // Fallback
        }
    }

    // Fallback a JSON individual
    $file = __DIR__ . DIRECTORY_SEPARATOR . "user_state_$chat_id.json";
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true);
    }
    return null;
}

function guardarEstado($chat_id, $state) {
    if (class_exists('SQLite3') && file_exists(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db')) {
        try {
            $db = new SQLite3(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db');
            $db->exec("CREATE TABLE IF NOT EXISTS estados (
                chat_id INTEGER PRIMARY KEY,
                function TEXT,
                step INTEGER,
                nombre TEXT,
                telefono TEXT,
                dinero TEXT,
                updated_at TEXT
            )");
            $stmt = $db->prepare('INSERT OR REPLACE INTO estados (chat_id, function, step, nombre, telefono, dinero, updated_at) 
                                  VALUES (:chat_id, :function, :step, :nombre, :telefono, :dinero, :updated_at)');
            $stmt->bindValue(':chat_id', $chat_id, SQLITE3_INTEGER);
            $stmt->bindValue(':function', $state['function'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':step', $state['step'] ?? 0, SQLITE3_INTEGER);
            $stmt->bindValue(':nombre', $state['nombre'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':telefono', $state['telefono'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':dinero', $state['dinero'] ?? '', SQLITE3_TEXT);
            $stmt->bindValue(':updated_at', date('Y-m-d H:i:s'), SQLITE3_TEXT);
            $stmt->execute();
            $db->close();
            return true;
        } catch (Exception $e) {
            // Fallback
        }
    }

    // Fallback a JSON individual
    $file = __DIR__ . DIRECTORY_SEPARATOR . "user_state_$chat_id.json";
    return file_put_contents($file, json_encode($state));
}

function limpiarEstado($chat_id) {
    if (class_exists('SQLite3') && file_exists(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db')) {
        try {
            $db = new SQLite3(__DIR__ . DIRECTORY_SEPARATOR . 'usuarios.db');
            $stmt = $db->prepare('DELETE FROM estados WHERE chat_id = :chat_id');
            $stmt->bindValue(':chat_id', $chat_id, SQLITE3_INTEGER);
            $stmt->execute();
            $db->close();
        } catch (Exception $e) {
            // Fallback
        }
    }

    // Limpieza de archivo JSON si existiera
    $file = __DIR__ . DIRECTORY_SEPARATOR . "user_state_$chat_id.json";
    if (file_exists($file)) {
        @unlink($file);
    }
}

function estaEnChat($chat_target, $user_id) {
    if (in_array($user_id, ADMIN_IDS)) {
        return true;
    }
    $response = peticionTelegram('getChatMember', [
        'chat_id' => $chat_target,
        'user_id' => $user_id
    ]);
    $data = json_decode($response, true);
    if (isset($data['ok']) && $data['ok'] === true) {
        $status = $data['result']['status'] ?? '';
        return in_array($status, ['member', 'administrator', 'creator', 'restricted']);
    }
    return false;
}

?>
