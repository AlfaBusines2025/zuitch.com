<?php
/**
 * One-shot: re-encode reel postFile variants stuck on H.264 High 4:4:4 Predictive
 * (WhatsApp / many mobiles: black video, audio only).
 *
 * Usage:
 *   php tools/repair_reel_h444_encode.php
 *   php tools/repair_reel_h444_encode.php --ids=53419,53420,53421,53422,53425
 *   php tools/repair_reel_h444_encode.php --user=158
 *   php tools/repair_reel_h444_encode.php --dry-run
 */
$root = dirname(__DIR__);
chdir($root);
require_once $root . '/assets/init.php';

$opts = array(
    'ids' => '',
    'user' => '158',
    'dry-run' => false,
);
foreach ($argv as $i => $arg) {
    if ($i === 0) {
        continue;
    }
    if ($arg === '--dry-run') {
        $opts['dry-run'] = true;
        continue;
    }
    if (strpos($arg, '--ids=') === 0) {
        $opts['ids'] = substr($arg, 6);
        continue;
    }
    if (strpos($arg, '--user=') === 0) {
        $opts['user'] = substr($arg, 7);
        continue;
    }
}

$ffmpeg_b = !empty($wo['config']['ffmpeg_binary_file']) ? (string) $wo['config']['ffmpeg_binary_file'] : '';
$ffprobe_guess = $ffmpeg_b !== '' ? preg_replace('/ffmpeg(\.exe)?$/i', 'ffprobe$1', $ffmpeg_b) : '';
// Prefer system binaries when bundled relative paths lack a working ffprobe pair.
if ($ffmpeg_b === '' || !is_file($ffmpeg_b) || ($ffprobe_guess !== '' && !is_file($ffprobe_guess))) {
    $ffmpeg_b = is_file('/usr/bin/ffmpeg') ? '/usr/bin/ffmpeg' : 'ffmpeg';
}
$ffprobe_b = preg_replace('/ffmpeg(\.exe)?$/i', 'ffprobe$1', $ffmpeg_b);
if (!is_file($ffprobe_b)) {
    $ffprobe_b = is_file('/usr/bin/ffprobe') ? '/usr/bin/ffprobe' : 'ffprobe';
}
echo "ffmpeg={$ffmpeg_b} ffprobe={$ffprobe_b}\n";
$preset = !empty($wo['config']['convert_speed']) ? (string) $wo['config']['convert_speed'] : 'medium';
$compat = function_exists('Wo_ReelFfmpegMp4CompatOpts') ? Wo_ReelFfmpegMp4CompatOpts() : ' -pix_fmt yuv420p -profile:v main -level 4.0 -movflags +faststart ';

function repair_probe_profile($ffprobe_b, $path) {
    if (!is_file($path)) {
        return '';
    }
    $out = shell_exec(escapeshellcmd($ffprobe_b) . ' -v error -select_streams v:0 -show_entries stream=profile -of default=nw=1:nk=1 ' . escapeshellarg($path) . ' 2>/dev/null');
    return is_string($out) ? trim($out) : '';
}

function repair_is_bad_profile($profile) {
    return (stripos($profile, '4:4:4') !== false || stripos($profile, '444') !== false);
}

$ids = array();
if ($opts['ids'] !== '') {
    foreach (explode(',', $opts['ids']) as $part) {
        $id = (int) trim($part);
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
} else {
    $uid = (int) $opts['user'];
    // Prioritize Aldo's recent Dec reels, then any of his reels with local 240p.
    $default_ids = array(53419, 53420, 53421, 53422, 53425, 53401, 53396);
    foreach ($default_ids as $id) {
        $ids[$id] = $id;
    }
    $q = mysqli_query($sqlConnect, "SELECT id FROM " . T_POSTS . " WHERE user_id = {$uid} AND is_reel = 1 ORDER BY id DESC LIMIT 40");
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $id = (int) $row['id'];
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
    }
}

if (empty($ids)) {
    echo "No post ids to process.\n";
    exit(1);
}

$repaired = 0;
$skipped = 0;
$failed = 0;

foreach ($ids as $post_id) {
    $post_id = (int) $post_id;
    $q = mysqli_query($sqlConnect, "SELECT id, user_id, postFile, is_reel FROM " . T_POSTS . " WHERE id = {$post_id} LIMIT 1");
    $post = $q ? mysqli_fetch_assoc($q) : null;
    if (empty($post) || (int) $post['is_reel'] !== 1 || empty($post['postFile'])) {
        echo "[{$post_id}] skip: not a reel or missing postFile\n";
        $skipped++;
        continue;
    }

    $rel = ltrim(str_replace('\\', '/', (string) $post['postFile']), '/');
    if (strpos($rel, 'upload/') === false) {
        echo "[{$post_id}] skip: unexpected path {$rel}\n";
        $skipped++;
        continue;
    }
    $full_240 = $root . '/' . $rel;
    $profile = repair_probe_profile($ffprobe_b, $full_240);
    if ($profile === '') {
        echo "[{$post_id}] skip: cannot probe {$rel}\n";
        $skipped++;
        continue;
    }
    if (!repair_is_bad_profile($profile)) {
        echo "[{$post_id}] ok already: profile={$profile}\n";
        $skipped++;
        continue;
    }

    echo "[{$post_id}] BAD profile={$profile} file={$rel}\n";

    $base = $rel;
    if (strpos($base, '_video') !== false) {
        $base = substr($base, 0, strpos($base, '_video'));
    }
    $master_rel = $base . '_video.mp4';
    $master_full = $root . '/' . $master_rel;
    $src = is_file($master_full) && filesize($master_full) > 128 ? $master_full : $full_240;
    $src_label = ($src === $master_full) ? $master_rel : $rel;
    echo "[{$post_id}] source={$src_label}\n";

    $user_name = '';
    $uid = (int) $post['user_id'];
    if ($uid > 0 && function_exists('Wo_UserData')) {
        $u = Wo_UserData($uid);
        if (!empty($u['name'])) {
            $user_name = (string) $u['name'];
        } elseif (!empty($u['username'])) {
            $user_name = (string) $u['username'];
        }
    }

    if ($opts['dry-run']) {
        echo "[{$post_id}] dry-run: would re-encode with watermark=" . ($user_name !== '' ? 'yes' : 'no') . "\n";
        $skipped++;
        continue;
    }

    $tmp_dir = sys_get_temp_dir();
    $tmp_wm = $tmp_dir . '/zuitch_repair_' . $post_id . '_wm.mp4';
    $tmp_out = $tmp_dir . '/zuitch_repair_' . $post_id . '_240.mp4';
    @unlink($tmp_wm);
    @unlink($tmp_out);

    $encode_in = $src;
    if ($user_name !== '' && function_exists('Wo_ReelApplyUserWatermark')) {
        $ok_wm = Wo_ReelApplyUserWatermark($ffmpeg_b, $src, $tmp_wm, $user_name);
        if ($ok_wm && is_file($tmp_wm) && filesize($tmp_wm) > 128) {
            $encode_in = $tmp_wm;
            echo "[{$post_id}] watermark applied\n";
        } else {
            echo "[{$post_id}] watermark skipped (failed), encoding from source\n";
        }
    }

    $cmd = escapeshellcmd($ffmpeg_b)
        . ' -y -i ' . escapeshellarg($encode_in)
        . ' -vcodec libx264 -preset ' . escapeshellarg($preset)
        . ' -filter:v scale=426:-2 -crf 26'
        . $compat
        . ' -c:a aac -b:a 128k -ar 44100'
        . ' ' . escapeshellarg($tmp_out)
        . ' 2>&1';
    $log = shell_exec($cmd);
    if (!is_file($tmp_out) || filesize($tmp_out) < 128) {
        echo "[{$post_id}] FAIL encode\n";
        if (is_string($log) && $log !== '') {
            echo substr($log, -800) . "\n";
        }
        @unlink($tmp_wm);
        @unlink($tmp_out);
        $failed++;
        continue;
    }

    $new_profile = repair_probe_profile($ffprobe_b, $tmp_out);
    if (repair_is_bad_profile($new_profile) || $new_profile === '') {
        echo "[{$post_id}] FAIL still bad profile after encode: {$new_profile}\n";
        @unlink($tmp_wm);
        @unlink($tmp_out);
        $failed++;
        continue;
    }

    $bak = $full_240 . '.h444bak.' . date('YmdHis');
    if (is_file($full_240)) {
        @rename($full_240, $bak);
    }
    if (!@rename($tmp_out, $full_240)) {
        if (!@copy($tmp_out, $full_240)) {
            echo "[{$post_id}] FAIL replace file\n";
            if (is_file($bak)) {
                @rename($bak, $full_240);
            }
            @unlink($tmp_wm);
            @unlink($tmp_out);
            $failed++;
            continue;
        }
        @unlink($tmp_out);
    }
    @unlink($tmp_wm);

    // Keep postFile as 240p path; ensure flag.
    mysqli_query($sqlConnect, "UPDATE " . T_POSTS . " SET `240p` = 1 WHERE id = {$post_id}");

    echo "[{$post_id}] repaired profile={$new_profile} bak=" . basename($bak) . "\n";
    $repaired++;
}

echo "done repaired={$repaired} skipped={$skipped} failed={$failed}\n";
exit($failed > 0 ? 2 : 0);
