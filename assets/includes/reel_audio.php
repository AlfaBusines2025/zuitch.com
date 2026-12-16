<?php

function Wo_CanUseReelAudio()
{
    global $wo;
    if (empty($wo['loggedin']) || empty($wo['user'])) {
        return false;
    }
    $mode = isset($wo['config']['reel_audio_audience']) ? (string) $wo['config']['reel_audio_audience'] : 'super';
    $uid = 0;
    if (!empty($wo['user']['user_id'])) {
        $uid = (int) $wo['user']['user_id'];
    } elseif (!empty($wo['user']['id'])) {
        $uid = (int) $wo['user']['id'];
    }
    if ($mode === 'all') {
        return $uid > 0;
    }
    if ($mode === 'admin') {
        return function_exists('Wo_IsAdmin') && Wo_IsAdmin();
    }
    return $uid === 1;
}

function Wo_ReelSoundRowToArray($row)
{
    if (empty($row)) {
        return null;
    }
    if (is_object($row)) {
        $row = (array) $row;
    }
    if (!is_array($row) || empty($row['id'])) {
        return null;
    }
    return $row;
}

function Wo_ReelSoundById($id)
{
    global $db;
    $id = (int) $id;
    if ($id < 1 || !defined('T_REEL_SOUNDS')) {
        return null;
    }
    $db->where('id', $id);
    return Wo_ReelSoundRowToArray($db->getOne(T_REEL_SOUNDS));
}

function Wo_ReelSoundByExternalKey($key)
{
    global $db;
    $key = is_string($key) ? $key : '';
    if ($key === '' || !preg_match('/^[A-Za-z0-9_-]{6,64}$/', $key)) {
        return null;
    }
    $db->where('external_key', $key);
    return Wo_ReelSoundRowToArray($db->getOne(T_REEL_SOUNDS));
}

function Wo_ReelSoundCreate($data)
{
    global $db;
    $row = array(
        'title' => isset($data['title']) ? mb_substr(trim((string) $data['title']), 0, 180) : '',
        'file' => isset($data['file']) ? (string) $data['file'] : '',
        'storage' => 'local',
        'source' => (isset($data['source']) && $data['source'] === 'external') ? 'external' : 'upload',
        'external_key' => isset($data['external_key']) ? substr((string) $data['external_key'], 0, 64) : '',
        'user_id' => isset($data['user_id']) ? (int) $data['user_id'] : 0,
        'author_name' => isset($data['author_name']) ? mb_substr(trim((string) $data['author_name']), 0, 180) : '',
        'time' => time(),
    );
    if ($row['title'] === '') {
        $row['title'] = 'Audio';
    }
    if ($row['file'] === '') {
        return 0;
    }
    $id = $db->insert(T_REEL_SOUNDS, $row);
    return $id ? (int) $id : 0;
}

/**
 * URL de artwork para un sonido de reel (miniatura YouTube si es externo).
 *
 * @param array|null $sound
 * @return string
 */
function Wo_ReelSoundArtworkUrl($sound)
{
    if (empty($sound) || !is_array($sound)) {
        return '';
    }
    if (!empty($sound['source']) && $sound['source'] === 'external' && !empty($sound['external_key'])) {
        $key = (string) $sound['external_key'];
        if (preg_match('/^[A-Za-z0-9_-]{6,64}$/', $key)) {
            return 'https://i.ytimg.com/vi/' . $key . '/hqdefault.jpg';
        }
    }
    return '';
}

/**
 * Duración en segundos del archivo de audio del sonido (0 si no se puede leer).
 *
 * @param array|null $sound
 * @return float
 */
function Wo_ReelSoundDurationSeconds($sound)
{
    global $wo;
    if (empty($sound) || !is_array($sound) || empty($sound['file']) || !is_string($sound['file'])) {
        return 0.0;
    }
    $rel = $sound['file'];
    if (strpos($rel, 'upload/') !== false) {
        $rel = substr($rel, strpos($rel, 'upload/'));
        $rel = preg_replace('/\?.*$/', '', $rel);
    }
    $rel = ltrim(str_replace('\\', '/', $rel), '/');
    if ($rel === '' || strpos($rel, '..') !== false) {
        return 0.0;
    }
    $full = dirname(dirname(__DIR__)) . '/' . $rel;
    if (!is_file($full) || !is_readable($full)) {
        // fallback relative to httpdocs cwd
        $alt = getcwd() . '/' . $rel;
        if (is_file($alt) && is_readable($alt)) {
            $full = $alt;
        } else {
            return 0.0;
        }
    }
    $ffmpeg_b = !empty($wo['config']['ffmpeg_binary_file']) ? (string) $wo['config']['ffmpeg_binary_file'] : '';
    if ($ffmpeg_b === '') {
        return 0.0;
    }
    if ($ffmpeg_b[0] !== '/') {
        $ffmpeg_b = dirname(dirname(__DIR__)) . '/' . ltrim($ffmpeg_b, './');
    }
    if (!is_file($ffmpeg_b) && !is_executable($ffmpeg_b)) {
        $try = dirname(dirname(__DIR__)) . '/ffmpeg/ffmpeg';
        if (is_file($try)) {
            $ffmpeg_b = $try;
        }
    }
    $out = @shell_exec(escapeshellcmd($ffmpeg_b) . ' -i ' . escapeshellarg($full) . ' 2>&1');
    if (!is_string($out) || $out === '') {
        return 0.0;
    }
    if (!preg_match('/Duration:\s*(\d+):(\d+):(\d+(?:\.\d+)?)/', $out, $m)) {
        return 0.0;
    }
    $sec = ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (float) $m[3];
    return $sec > 0 ? $sec : 0.0;
}

/**
 * Formato mm:ss o h:mm:ss para duración de sonido.
 *
 * @param float $seconds
 * @return string
 */
function Wo_ReelSoundFormatDuration($seconds)
{
    $seconds = (float) $seconds;
    if ($seconds <= 0) {
        return '';
    }
    $total = (int) round($seconds);
    $h = (int) floor($total / 3600);
    $m = (int) floor(($total % 3600) / 60);
    $s = $total % 60;
    if ($h > 0) {
        return sprintf('%d:%02d:%02d', $h, $m, $s);
    }
    return sprintf('%d:%02d', $m, $s);
}

function Wo_ReelSoundCredit($sound)
{
    $name = '';
    $url = '';
    if (!empty($sound['source']) && $sound['source'] === 'upload' && !empty($sound['user_id'])) {
        $user = Wo_UserData((int) $sound['user_id']);
        if (!empty($user['user_id'])) {
            $name = !empty($user['name']) ? $user['name'] : $user['username'];
            $url = Wo_SeoLink('index.php?link1=timeline&u=' . $user['username']);
        }
    }
    if ($name === '' && !empty($sound['author_name'])) {
        $name = $sound['author_name'];
    }
    if ($name === '' && !empty($sound['title'])) {
        $name = $sound['title'];
    }
    return array('name' => $name, 'url' => $url);
}

function Wo_ReelSoundTopPosts($soundId, $limit = 30)
{
    global $sqlConnect;
    $soundId = (int) $soundId;
    $limit = (int) $limit;
    if ($soundId < 1) {
        return array();
    }
    if ($limit < 1 || $limit > 60) {
        $limit = 30;
    }
    $likes = T_LIKES;
    $posts = T_POSTS;
    $sql = "SELECT p.id,
            p.videoViews AS view_count,
            (SELECT COUNT(*) FROM {$likes} l WHERE l.post_id = p.id) AS like_count
            FROM {$posts} p
            WHERE p.reel_sound_id = {$soundId}
              AND p.is_reel = '1'
              AND p.active = '1'
              AND p.postPrivacy = '0'
            ORDER BY p.videoViews DESC, like_count DESC, p.id DESC
            LIMIT {$limit}";
    $query = mysqli_query($sqlConnect, $sql);
    $rows = array();
    if ($query) {
        while ($fetched = mysqli_fetch_assoc($query)) {
            $post = Wo_PostData($fetched['id']);
            if (!empty($post['id'])) {
                $post['reel_like_count'] = (int) $fetched['like_count'];
                $post['reel_view_count'] = (int) $fetched['view_count'];
                $rows[] = $post;
            }
        }
    }
    return $rows;
}

function Wo_ReelSoundRecent($limit = 20)
{
    global $db;
    $limit = (int) $limit;
    if ($limit < 1 || $limit > 40) {
        $limit = 20;
    }
    $db->orderBy('id', 'DESC');
    $rows = $db->get(T_REEL_SOUNDS, $limit);
    return is_array($rows) ? $rows : array();
}

function Wo_ReelAudioWorkerCall($path, $method = 'GET', $payload = null, $timeout = 20)
{
    global $wo;
    $base = isset($wo['config']['reel_audio_worker_url']) ? trim((string) $wo['config']['reel_audio_worker_url']) : '';
    $key = isset($wo['config']['reel_audio_worker_key']) ? (string) $wo['config']['reel_audio_worker_key'] : '';
    if ($base === '' || $key === '' || !function_exists('curl_init')) {
        return array('ok' => false, 'error' => 'La búsqueda no está disponible. Puedes cargar un audio.', 'status' => 0, 'body' => '', 'type' => '');
    }
    $url = rtrim($base, '/') . $path;
    $ch = curl_init($url);
    $headers = array('X-Reel-Key: ' . $key);
    $opts = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
    );
    if (strtoupper($method) === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = is_string($payload) ? $payload : json_encode($payload);
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    if (!is_string($body)) {
        return array('ok' => false, 'error' => 'No se pudo hablar con el servicio de audio.', 'status' => $status, 'body' => '', 'type' => $type);
    }
    return array('ok' => $status >= 200 && $status < 300, 'error' => '', 'status' => $status, 'body' => $body, 'type' => $type);
}

function Wo_ReelAudioStoreBytes($bytes, $filename = 'audio.mp3')
{
    global $wo;
    if (!is_string($bytes) || strlen($bytes) < 1024) {
        return '';
    }
    $dir = 'upload/sounds/' . date('Y') . '/' . date('m');
    if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
        return '';
    }
    $key = function_exists('Wo_GenerateKey') ? Wo_GenerateKey() : bin2hex(random_bytes(8));
    $dest = $dir . '/' . $key . '_' . date('d') . '_' . md5((string) microtime(true)) . '_soundFile.mp3';
    if (@file_put_contents($dest, $bytes) === false || !is_file($dest) || filesize($dest) < 1024) {
        @unlink($dest);
        return '';
    }
    @chmod($dest, 0644);
    if (
        !empty($wo['config']['amazone_s3']) ||
        !empty($wo['config']['wasabi_storage']) ||
        !empty($wo['config']['ftp_upload']) ||
        !empty($wo['config']['spaces']) ||
        !empty($wo['config']['cloud_upload']) ||
        !empty($wo['config']['backblaze_storage'])
    ) {
        if (function_exists('Wo_UploadToS3')) {
            Wo_UploadToS3($dest);
        }
    }
    return $dest;
}

function Wo_ReelAudioAttachToPost($postId, $soundId)
{
    global $db;
    $postId = (int) $postId;
    $soundId = (int) $soundId;
    if ($postId < 1 || $soundId < 1) {
        return false;
    }
    return (bool) $db->where('id', $postId)->update(T_POSTS, array('reel_sound_id' => $soundId));
}
