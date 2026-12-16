<?php

/**
 * CLI: reencode live MP4 to CFR H.264 Main + AAC LC for Safari/WebKit/Fluid.
 * Prefers httpdocs/ffmpeg/ffmpeg (libx264). Falls back to video copy + AAC if needed.
 * Waits until the MP4 exists (socket/RTMP finalize runs after stoplive).
 *
 * Usage (from project httpdocs):
 *   php vy-livestream-audio-normalize-cli.php "upload/vy-streams-media/USER/streams/file.mp4"
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

chdir(__DIR__);

$rel = isset($argv[1]) ? trim($argv[1], " \t\n\r\0\x0B\"'") : '';
$rel = ltrim(str_replace('\\', '/', $rel), '/');
if ($rel === '' || substr(strtolower($rel), -4) !== '.mp4') {
    fwrite(STDERR, "usage: php vy-livestream-audio-normalize-cli.php upload/vy-streams-media/UID/streams/name.mp4\n");
    exit(1);
}

$iniFiles = glob(__DIR__ . '/assets/vaneayoung/LiveStream/ini/*.ini');
if (!$iniFiles) {
    fwrite(STDERR, "ini not found\n");
    exit(1);
}
$CONFIG = parse_ini_file($iniFiles[0]);
$br = isset($CONFIG['st__audioBitsPerSecond']) ? (int) $CONFIG['st__audioBitsPerSecond'] : 128000;
if ($br < 64000) {
    $br = 128000;
}

function vy_lv_cli_ffmpeg_ok($path)
{
    if (!is_string($path) || $path === '') {
        return false;
    }
    $o = [];
    $r = 1;
    @exec(escapeshellarg($path) . ' -version 2>/dev/null', $o, $r);

    return $r === 0 && !empty($o[0]) && stripos($o[0], 'ffmpeg') !== false;
}

function vy_lv_cli_has_libx264($path)
{
    if (!vy_lv_cli_ffmpeg_ok($path)) {
        return false;
    }
    $o = [];
    $r = 1;
    @exec(escapeshellarg($path) . ' -hide_banner -encoders 2>/dev/null', $o, $r);

    return $r === 0 && stripos(implode("\n", $o), 'libx264') !== false;
}

$bundled = __DIR__ . '/ffmpeg/ffmpeg';
$configured = !empty($CONFIG['st__ffmpeg_path']) ? $CONFIG['st__ffmpeg_path'] : '/usr/bin/ffmpeg';
$ffX264 = null;
$ffAny = null;
foreach ([$bundled, $configured, '/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg'] as $cand) {
    if (!vy_lv_cli_ffmpeg_ok($cand)) {
        continue;
    }
    if ($ffAny === null) {
        $ffAny = $cand;
    }
    if ($ffX264 === null && vy_lv_cli_has_libx264($cand)) {
        $ffX264 = $cand;
    }
}
$ff = $ffX264 !== null ? $ffX264 : $ffAny;
if ($ff === null) {
    fwrite(STDERR, "ffmpeg not found or not runnable\n");
    exit(1);
}

$root = __DIR__;
$in = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

$maxAttempts = 36;
$sleepSec = 5;

for ($t = 0; $t < $maxAttempts; $t++) {
    if (!is_file($in) || filesize($in) < 1024) {
        sleep($sleepSec);
        continue;
    }

    $tmp = $in . '.safari-aac.' . bin2hex(random_bytes(4)) . '.mp4';
    if ($ffX264 !== null) {
        $cmd =
            escapeshellarg($ffX264)
            . ' -y -fflags +genpts -i '
            . escapeshellarg($in)
            . ' -vf ' . escapeshellarg('fps=30,scale=trunc(iw/2)*2:trunc(ih/2)*2')
            . ' -c:v libx264 -preset veryfast -profile:v main -level 4.0 -pix_fmt yuv420p -g 60'
            . ' -c:a aac -profile:a aac_low -ar 48000 -ac 2 -b:a '
            . $br
            . ' -movflags +faststart -use_editlist 0 '
            . escapeshellarg($tmp)
            . ' 2>&1';
    } else {
        $cmd = sprintf(
            '%s -y -fflags +genpts -i %s -c:v copy -c:a aac -profile:a aac_low -ar 48000 -ac 2 -b:a %d -movflags +faststart -use_editlist 0 %s 2>&1',
            escapeshellarg($ff),
            escapeshellarg($in),
            $br,
            escapeshellarg($tmp)
        );
    }
    exec($cmd, $out, $ret);

    if ($ret === 0 && is_file($tmp) && filesize($tmp) > 1024) {
        if (@rename($tmp, $in)) {
            echo date('c'), " OK ", $rel, ($ffX264 !== null ? " (cfr)" : " (copy)"), "\n";
            exit(0);
        }
    }
    @unlink($tmp);
    sleep($sleepSec);
}

fwrite(STDERR, date('c') . " FAIL after waits: {$rel}\n");
exit(1);
