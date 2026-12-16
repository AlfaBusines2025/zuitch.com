<?php
if ($f == 'reel_audio') {
    if (empty($wo['loggedin']) || !Wo_CanUseReelAudio()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status' => 400, 'error' => 'No disponible'));
        exit();
    }

    if ($s == 'file') {
        $soundId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if (isset($_POST['id'])) {
            $soundId = (int) $_POST['id'];
        }
        $row = Wo_ReelSoundById($soundId);
        if (empty($row['id']) || empty($row['file'])) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(404);
            echo json_encode(array('status' => 404, 'error' => 'Audio no encontrado.'));
            exit();
        }
        $rel = str_replace('\\', '/', (string) $row['file']);
        $rel = ltrim($rel, '/');
        if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, 'upload/sounds/') !== 0) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode(array('status' => 400, 'error' => 'Archivo no válido.'));
            exit();
        }
        $local = $rel;
        $bytes = '';
        $length = 0;
        if (is_file($local) && is_readable($local)) {
            $length = (int) filesize($local);
            if ($length < 1) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(404);
                echo json_encode(array('status' => 404, 'error' => 'Audio vacío.'));
                exit();
            }
            header('Content-Type: audio/mpeg');
            header('Content-Length: ' . $length);
            header('Cache-Control: private, max-age=3600');
            header('X-Content-Type-Options: nosniff');
            readfile($local);
            exit();
        }
        $remote = Wo_GetMedia($rel);
        if (!empty($remote) && function_exists('curl_init')) {
            $ch = curl_init($remote);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_CONNECTTIMEOUT => 8,
            ));
            $bytes = curl_exec($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($bytes) && $http >= 200 && $http < 300 && strlen($bytes) > 1024) {
                $length = strlen($bytes);
                header('Content-Type: audio/mpeg');
                header('Content-Length: ' . $length);
                header('Cache-Control: private, max-age=3600');
                header('X-Content-Type-Options: nosniff');
                echo $bytes;
                exit();
            }
        }
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(404);
        echo json_encode(array('status' => 404, 'error' => 'No se pudo leer el audio.'));
        exit();
    }

    header('Content-Type: application/json; charset=utf-8');

    if ($s == 'search') {
        $q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        if (isset($_POST['q'])) {
            $q = trim((string) $_POST['q']);
        }
        $res = Wo_ReelAudioWorkerCall('/search?q=' . rawurlencode($q), 'GET', null, 18);
        $json = json_decode($res['body'], true);
        if (empty($res['ok']) || !is_array($json)) {
            $message = 'No se pudo buscar en este momento. Puedes cargar un audio.';
            if (is_array($json) && !empty($json['error'])) {
                $message = (string) $json['error'];
            }
            echo json_encode(array('status' => 400, 'error' => $message, 'results' => array()));
            exit();
        }
        $results = array();
        if (!empty($json['results']) && is_array($json['results'])) {
            foreach ($json['results'] as $row) {
                if (!is_array($row) || empty($row['key'])) {
                    continue;
                }
                $seconds = isset($row['seconds']) ? (int) $row['seconds'] : 0;
                if ($seconds > 600 || !empty($row['long'])) {
                    continue;
                }
                $thumb = isset($row['thumb']) ? (string) $row['thumb'] : '';
                if ($thumb === '' || !preg_match('#^https?://#i', $thumb)) {
                    $thumb = 'https://i.ytimg.com/vi/' . rawurlencode((string) $row['key']) . '/mqdefault.jpg';
                }
                $key = (string) $row['key'];
                $soundId = 0;
                $existing = Wo_ReelSoundByExternalKey($key);
                if (!empty($existing['id']) && !empty($existing['file'])) {
                    $local = ltrim(str_replace('\\', '/', (string) $existing['file']), '/');
                    if ($local !== '' && is_file($local)) {
                        $soundId = (int) $existing['id'];
                    }
                }
                $results[] = array(
                    'key' => $key,
                    'title' => isset($row['title']) ? (string) $row['title'] : 'Audio',
                    'author' => isset($row['author']) ? (string) $row['author'] : '',
                    'duration' => isset($row['duration']) ? (string) $row['duration'] : '',
                    'thumb' => $thumb,
                    'seconds' => $seconds,
                    'sound_id' => $soundId,
                    'ready' => $soundId > 0,
                );
            }
        }
        echo json_encode(array(
            'status' => !empty($json['ok']) ? 200 : 400,
            'error' => !empty($json['error']) ? (string) $json['error'] : '',
            'results' => $results,
        ));
        exit();
    }

    if ($s == 'saved') {
        $rows = Wo_ReelSoundRecent(24);
        $list = array();
        foreach ($rows as $row) {
            if (is_object($row)) {
                $row = (array) $row;
            }
            if (!is_array($row) || empty($row['id'])) {
                continue;
            }
            $credit = Wo_ReelSoundCredit($row);
            $list[] = array(
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'author' => $credit['name'],
                'url' => Wo_GetMedia($row['file']),
                'key' => !empty($row['external_key']) ? (string) $row['external_key'] : '',
            );
        }
        echo json_encode(array('status' => 200, 'results' => $list));
        exit();
    }

    if ($s == 'prepare') {
        $key = isset($_POST['key']) ? (string) $_POST['key'] : '';
        $title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
        $author = isset($_POST['author']) ? trim((string) $_POST['author']) : '';
        if (!preg_match('/^[A-Za-z0-9_-]{6,64}$/', $key)) {
            echo json_encode(array('status' => 400, 'error' => 'Audio no válido.'));
            exit();
        }
        $existing = Wo_ReelSoundByExternalKey($key);
        if (!empty($existing['id']) && !empty($existing['file'])) {
            $local = ltrim(str_replace('\\', '/', (string) $existing['file']), '/');
            if ($local !== '' && is_file($local) && filesize($local) > 1024) {
                $credit = Wo_ReelSoundCredit($existing);
                echo json_encode(array(
                    'status' => 200,
                    'sound_id' => (int) $existing['id'],
                    'title' => (string) $existing['title'],
                    'author' => $credit['name'],
                    'url' => Wo_GetMedia($existing['file']),
                    'cached' => 1,
                ));
                exit();
            }
            // Registro huérfano (sin archivo): seguir al worker para regenerar.
        }
        $res = Wo_ReelAudioWorkerCall('/prepare', 'POST', array(
            'key' => $key,
            'title' => $title,
            'author' => $author,
        ), 90);
        if (empty($res['ok']) || strpos($res['type'], 'audio') === false) {
            $message = 'No se pudo preparar ese audio. Prueba otro o carga un archivo.';
            $decoded = json_decode($res['body'], true);
            if (is_array($decoded) && !empty($decoded['error'])) {
                $message = (string) $decoded['error'];
            }
            echo json_encode(array('status' => 400, 'error' => $message));
            exit();
        }
        $file = Wo_ReelAudioStoreBytes($res['body'], 'audio-' . $key . '.mp3');
        if ($file === '') {
            echo json_encode(array('status' => 400, 'error' => 'No se pudo guardar el audio.'));
            exit();
        }
        if ($title === '') {
            $title = 'Audio';
        }
        $soundId = Wo_ReelSoundCreate(array(
            'title' => $title,
            'file' => $file,
            'source' => 'external',
            'external_key' => $key,
            'user_id' => 0,
            'author_name' => $author,
        ));
        if ($soundId < 1) {
            echo json_encode(array('status' => 400, 'error' => 'No se pudo registrar el audio.'));
            exit();
        }
        echo json_encode(array(
            'status' => 200,
            'sound_id' => $soundId,
            'title' => $title,
            'author' => $author,
            'url' => Wo_GetMedia($file),
        ));
        exit();
    }

    echo json_encode(array('status' => 400, 'error' => 'Petición no válida'));
    exit();
}
