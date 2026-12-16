<?php
@ini_set('session.cookie_httponly', 1);
@ini_set('session.use_only_cookies', 1);
$__zuitch_https =
    (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443');
if ($__zuitch_https) {
    @ini_set('session.cookie_secure', '1');
}
session_start();

/* --------- SISTEMA DE LOGGING DE CONEXIONES --------- */
// Cargar el sistema de logging para diagnóstico de conexiones
// Para activar/desactivar: editar assets/includes/connection_log_config.php
require_once(__DIR__ . '/includes/connection_logger.php');
// Ejecutar el logging de la conexión actual
if (function_exists('logConnection')) {
    logConnection();
}

/* --------- LOAD CORE --------- */
require_once('assets/libraries/DB/vendor/joshcam/mysqli-database-class/MySQL-Maria.php');
require_once('includes/cache.php');
require_once('includes/functions_general.php');
require_once('includes/tabels.php');
require_once('includes/user_activity_audit.php');
require_once('includes/functions_one.php');
require_once('includes/functions_two.php');
require_once('includes/functions_three.php');
require_once('includes/reel_audio.php');
require_once('includes/zuitch_cta.php');
if (file_exists(getcwd() . '/assets/vaneayoung/LiveStream/classes/class.LiveStream.php')) {
    require_once('vaneayoung/LiveStream/classes/class.LiveStream.php');
}

/* ============================================================
   AUTENTICACIÓN SILENCIOSA (WEBVIEW / ?access_token=)
   ============================================================ */

/* 0️⃣  Fallback: si la versión no trae Wo_UserIdFromAccessToken() */
if (!function_exists('Wo_UserIdFromAccessToken')) {
    function Wo_UserIdFromAccessToken($token)
    {
        global $sqlConnect;
        if (empty($token) || empty($sqlConnect)) {
            return 0;
        }
        $token = Wo_Secure($token);
        // App tokens live in Wo_AppsSessions.session_id (same as Wo_ValidateAccessToken).
        // PHP 8.1+ throws on bad SQL; never query a non-existent users.access_token column.
        try {
            $q = mysqli_query(
                $sqlConnect,
                "SELECT user_id FROM " . T_APP_SESSIONS . " WHERE `session_id` = '{$token}' LIMIT 1"
            );
            if ($q && mysqli_num_rows($q) == 1) {
                $f = mysqli_fetch_assoc($q);
                return !empty($f['user_id']) ? (int) $f['user_id'] : 0;
            }
        } catch (Throwable $e) {
            return 0;
        }
        return 0;
    }
}

/* 0.5  Peticiones del API nativo (/api/..., api-v2.php): el endpoint valida el
        access_token por su cuenta (api-v2.php). Crear aquí una sesión web por cada
        petición hacía un DELETE + INSERT en Wo_AppsSessions en cada llamada (la tabla
        llegó a >570k filas) y volvía lentísimo get_chats/search/agora. */
$__zuitch_req_path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
$__zuitch_req_path = is_string($__zuitch_req_path) ? strtolower($__zuitch_req_path) : '';
$__zuitch_native_api = (
    strpos($__zuitch_req_path, '/api/') === 0
    || strpos($__zuitch_req_path, '/api-v2.php') === 0
) && strpos($__zuitch_req_path, '/api/set-browser-cookie') !== 0;

/* 1️⃣  Si aún NO hay sesión */
if (empty($_SESSION['user_id']) && !$__zuitch_native_api) {

    /* 1.1  Buscar token: ?access_token=… o cookie */
    $mobile_token = '';
    if (!empty($_GET['access_token'])) {
        $mobile_token = $_GET['access_token'];
    } elseif (!empty($_COOKIE['access_token'])) {
        $mobile_token = $_COOKIE['access_token'];
    }

    /* 1.2  Validar token */
    if ($mobile_token) {
        $uid = Wo_UserIdFromAccessToken($mobile_token);
        if ($uid) {

            /* 1.3  Crear sesión y rellenar superglobales para ESTE request */
            $session             = Wo_CreateLoginSession($uid);
            $_SESSION['user_id'] = $session;
            $_COOKIE['user_id']  = $session;        // << clave para que WoWonder ya te vea logueado
            $_COOKIE['access_token'] = $mobile_token;

            /* 1.4  Propagar cookies al navegador */
            setcookie('user_id', $session, time() + (10 * 365 * 24 * 60 * 60), '/', '', true, true);
            setcookie('access_token', $mobile_token, time() + (10 * 365 * 24 * 60 * 60), '/', '', true, true);

            /* 1.5  Limpiar la URL solo en páginas webview — NUNCA en /api (rompe clientes nativos) */
            if (isset($_GET['access_token'])) {
                $req_path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
                $req_path = is_string($req_path) ? strtolower($req_path) : '';
                $is_api_path = (
                    strpos($req_path, '/api') === 0
                    || strpos($req_path, '/api-v2.php') !== false
                    || strpos($req_path, '/requests.php') !== false
                    || strpos($req_path, '/app_api') === 0
                );
                if (!$is_api_path) {
                    $clean = strtok($_SERVER['REQUEST_URI'], '?');
                    header('Location: ' . $clean);
                    exit;
                }
            }
        }
    }
}
/* ============================================================ */
