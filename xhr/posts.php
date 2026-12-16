<?php
if ($f == 'posts') {
    if ($s == 'fetch_url') {
        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $_POST["url"], $match)) {
            $youtube_video = Wo_Secure($match[1]);
            $api_request   = file_get_contents('https://www.googleapis.com/youtube/v3/videos?id=' . $youtube_video . '&key=' . $wo['config']['youtube_api_key'] . '&part=snippet,contentDetails,statistics,status');
            $thumbnail     = '';
            if (!empty($api_request)) {
                $json_decode = json_decode($api_request);
                if (!empty($json_decode->items[0]->snippet)) {
                    if (!empty($json_decode->items[0]->snippet->thumbnails->maxres->url)) {
                        $thumbnail = $json_decode->items[0]->snippet->thumbnails->maxres->url;
                    }
                    if (!empty($json_decode->items[0]->snippet->thumbnails->medium->url)) {
                        $thumbnail = $json_decode->items[0]->snippet->thumbnails->medium->url;
                    }
                    $info        = $json_decode->items[0]->snippet;
                    $title       = $info->title;
                    $description = $info->description;
                    if (!empty($json_decode->items[0]->snippet->tags)) {
                        if (is_array($json_decode->items[0]->snippet->tags)) {
                            foreach ($json_decode->items[0]->snippet->tags as $key => $tag) {
                                $tags_array[] = $tag;
                            }
                            $tags = implode(',', $tags_array);
                        }
                    }
                }
                $output = array(
                    'title' => $title,
                    'images' => array(
                        $thumbnail
                    ),
                    'content' => $description,
                    'url' => $_POST["url"]
                );
                echo json_encode($output);
                exit();
            }
        } elseif (preg_match("/(http|https):\/\/twitter\.com\/[a-zA-Z0-9_]+\/status\/[0-9]+/", $_POST['url'])) {
            $tweet_url   = Wo_Secure($_POST['url']);
            $tweeturl    = 'https://publish.twitter.com/oembed?url=' . $tweet_url;
            $api_request = @file_get_contents($tweeturl);
            $thumbnail   = '';
            if (!empty($api_request)) {
                $json_decode = json_decode($api_request);
                $title       = $json_decode->author_name;
                $description = $json_decode->html;
                $output      = array(
                    'title' => $title,
                    'images' => array(
                        $thumbnail
                    ),
                    'content' => $description,
                    'url' => $_POST["url"],
                    'tweet' => 'yes'
                );
                echo json_encode($output);
                exit();
            }
        } elseif (preg_match("/(http|https):\/\/www.tiktok\.com\/(.*)\/video\/(.*)+/", $_POST['url'])) {
            $tiktok_url  = Wo_Secure($_POST['url']);
            $tiktok_url  = 'https://www.tiktok.com/oembed?url=' . $tiktok_url;
            $api_request = @file_get_contents($tiktok_url);
            $thumbnail   = '';
            if (!empty($api_request)) {
                $json_decode = json_decode($api_request);
                $title       = $json_decode->author_name;
                $description = $json_decode->html;
                $output      = array(
                    'title' => $title,
                    'images' => array(
                        $thumbnail
                    ),
                    'content' => $description,
                    'url' => $_POST["url"],
                    'tweet' => 'yes'
                );
                echo json_encode($output);
                exit();
            }
        } elseif (preg_match("/^(http:\/\/|https:\/\/|www\.).*(\.mp4)$/", $_POST['url'])) {
            $thumbnail      = '';
            $title          = '';
            $description    = '';
            $wo['media']    = array(
                'storyId' => 0,
                'filename' => $_POST["url"],
                'video_thumb' => ''
            );
            $wo['wo_ad_id'] = '';
            $wo['rvad_con'] = '';
            $description    = Wo_LoadPage('players/fetched_video');
            $output         = array(
                'title' => $title,
                'images' => array(
                    $thumbnail
                ),
                'content' => $description,
                'url' => $_POST["url"],
                'mp4' => 'yes'
            );
            echo json_encode($output);
            exit();
        } elseif (preg_match('~facebook.com\/(.*)\/(?:t\.\d+/)?(\d+)~i', $_POST['url']) || preg_match('~fb.watch\/(.*)~', $_POST['url']) || preg_match('~(?:https://www.facebook.com\/watch\/\?v=)(.*)~', $_POST['url']) || preg_match('~(?:https://www.facebook.com\/watch\?v=)(.*)~', $_POST['url'])) {
            $output = array(
                'title' => '',
                'images' => array(),
                'content' => '',
                'url' => $_POST["url"],
                'facebook' => 'yes'
            );
            echo json_encode($output);
            exit();
        } else if (isset($_POST["url"])) {
            $page_title = '';
            $image_urls = array();
            $page_body  = '';
            $get_url    = $_POST["url"];
            $save       = IsSaveUrl($_POST["url"]);
            if ($save['status'] == 200) {
                if ($save['type'] == 'image') {
                    $get_image = getimagesize($get_url);
                    if (!empty($get_image)) {
                        $image_urls[] = $get_url;
                        $page_title   = 'Image';
                    }
                } elseif ($save['type'] == 'html') {
                    include_once("assets/libraries/simple_html_dom.inc.php");
                    $get_content = file_get_html($get_url);
                    foreach ($get_content->find('title') as $element) {
                        @$page_title = $element->plaintext;
                    }
                    if (empty($page_title)) {
                        $page_title = '';
                    }
                    @$page_body = $get_content->find("meta[name='description']", 0)->content;
                    $page_body = mb_substr($page_body, 0, 250, "utf-8");
                    if ($page_body === false) {
                        $page_body = '';
                    }
                    if (empty($page_body)) {
                        @$page_body = $get_content->find("meta[property='og:description']", 0)->content;
                        $page_body = mb_substr($page_body, 0, 250, "utf-8");
                        if ($page_body === false) {
                            $page_body = '';
                        }
                    }
                    $image_urls = array();
                    @$page_image = $get_content->find("meta[property='og:image']", 0)->content;
                    if (!empty($page_image)) {
                        if (preg_match('/[\w\-]+\.(jpg|png|gif|jpeg)/', $page_image)) {
                            $image_urls[] = $page_image;
                        }
                    } else {
                        foreach ($get_content->find('img') as $element) {
                            if (!preg_match('/blank.(.*)/i', $element->src)) {
                                if (preg_match('/[\w\-]+\.(jpg|png|gif|jpeg)/', $element->src)) {
                                    $image_urls[] = $element->src;
                                }
                            }
                        }
                    }
                }
            }
            $output = array(
                'title' => $page_title,
                'images' => $image_urls,
                'content' => $page_body,
                'url' => $_POST["url"]
            );
            echo json_encode($output);
            exit();
        }
    }
    if ($s == 'search_for_posts') {
        $html = '';
        if (!empty($_GET['search_query'])) {
            $search_data = Wo_SearchForPosts($_GET['id'], $_GET['search_query'], 20, $_GET['type']);
            if (count($search_data) == 0) {
                $html = Wo_LoadPage('story/filter-no-stories-found');
            } else {
                foreach ($search_data as $wo['story']) {
                    $html .= Wo_LoadPage('story/content');
                }
            }
            $data = array(
                'status' => 200,
                'html' => $html
            );
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'reel_tag_search') {
        header("Content-type: application/json; charset=utf-8");
        $resp = array('status' => 400, 'results' => array());
        if ($wo['loggedin'] == false) {
            echo json_encode($resp);
            exit();
        }
        $kind = isset($_POST['kind']) ? strtolower(trim((string) $_POST['kind'])) : '';
        $q    = isset($_POST['q']) ? trim((string) $_POST['q']) : '';
        $uid  = (int) $wo['user']['user_id'];
        global $sqlConnect;
        $results     = array();
        $suggestions = ($q === '');
        $like        = $q !== '' ? Wo_Secure($q) : '';
        if ($kind === 'user') {
            if ($suggestions) {
                $seen = array();
                $sqlm = mysqli_query($sqlConnect, "SELECT f1.`following_id` AS uid FROM " . T_FOLLOWERS . " f1 INNER JOIN " . T_FOLLOWERS . " f2 ON f2.`follower_id` = f1.`following_id` AND f2.`following_id` = {$uid} AND f2.`active` = '1' WHERE f1.`follower_id` = {$uid} AND f1.`active` = '1' ORDER BY f1.`time` DESC LIMIT 24");
                if ($sqlm && mysqli_num_rows($sqlm)) {
                    while ($r = mysqli_fetch_assoc($sqlm)) {
                        $oid = (int) $r['uid'];
                        if ($oid < 1 || isset($seen[$oid])) {
                            continue;
                        }
                        $seen[$oid] = true;
                        $u = Wo_UserData($oid);
                        if (!empty($u['user_id'])) {
                            $results[] = array(
                                'type'  => 'user',
                                'id'    => $oid,
                                'label' => $u['name'],
                                'img'   => $u['avatar'],
                            );
                        }
                        if (count($results) >= 18) {
                            break;
                        }
                    }
                }
                if (count($results) < 18) {
                    $sqlf = mysqli_query($sqlConnect, "SELECT `following_id` FROM " . T_FOLLOWERS . " WHERE `follower_id` = {$uid} AND `active` = '1' ORDER BY `time` DESC LIMIT 30");
                    if ($sqlf && mysqli_num_rows($sqlf)) {
                        while ($r = mysqli_fetch_assoc($sqlf)) {
                            $oid = (int) $r['following_id'];
                            if ($oid < 1 || $oid === $uid || isset($seen[$oid])) {
                                continue;
                            }
                            $seen[$oid] = true;
                            $u = Wo_UserData($oid);
                            if (!empty($u['user_id'])) {
                                $results[] = array(
                                    'type'  => 'user',
                                    'id'    => $oid,
                                    'label' => $u['name'],
                                    'img'   => $u['avatar'],
                                );
                            }
                            if (count($results) >= 18) {
                                break;
                            }
                        }
                    }
                }
            } else {
                $sug = Wo_GetFollowingSug(18, $q);
                if (is_array($sug)) {
                    foreach ($sug as $it) {
                        $uid_item = !empty($it['id']) ? (int) $it['id'] : 0;
                        if ($uid_item < 1 && !empty($it['username'])) {
                            $uid_item = (int) Wo_UserIdFromUsername($it['username']);
                        }
                        if ($uid_item < 1) {
                            continue;
                        }
                        $results[] = array(
                            'type'  => 'user',
                            'id'    => $uid_item,
                            'label' => isset($it['label']) ? $it['label'] : '',
                            'img'   => isset($it['img']) ? $it['img'] : '',
                        );
                    }
                }
            }
        } elseif ($kind === 'page') {
            if ($suggestions) {
                $sql = mysqli_query($sqlConnect, "SELECT `page_id` FROM " . T_PAGES . " WHERE `user_id` = {$uid} AND `active` = '1' ORDER BY `page_id` DESC LIMIT 18");
            } else {
                $sql = mysqli_query($sqlConnect, "SELECT `page_id` FROM " . T_PAGES . " WHERE `user_id` = {$uid} AND `active` = '1' AND (`page_title` LIKE '%{$like}%' OR `page_name` LIKE '%{$like}%') ORDER BY `page_id` DESC LIMIT 18");
            }
            if ($sql && mysqli_num_rows($sql)) {
                while ($r = mysqli_fetch_assoc($sql)) {
                    $pd = Wo_PageData($r['page_id']);
                    if (!empty($pd['page_id'])) {
                        $results[] = array(
                            'type'  => 'page',
                            'id'    => (int) $pd['page_id'],
                            'label' => $pd['name'],
                            'img'   => $pd['avatar'],
                        );
                    }
                }
            }
        } elseif ($kind === 'group') {
            if ($suggestions) {
                $sql = mysqli_query($sqlConnect, "SELECT g.`id` FROM " . T_GROUPS . " g INNER JOIN " . T_GROUP_MEMBERS . " gm ON g.`id` = gm.`group_id` WHERE gm.`user_id` = {$uid} AND gm.`active` = '1' AND g.`active` = '1' ORDER BY gm.`time` DESC LIMIT 18");
            } else {
                $sql = mysqli_query($sqlConnect, "SELECT g.`id` FROM " . T_GROUPS . " g INNER JOIN " . T_GROUP_MEMBERS . " gm ON g.`id` = gm.`group_id` WHERE gm.`user_id` = {$uid} AND gm.`active` = '1' AND g.`active` = '1' AND (g.`group_title` LIKE '%{$like}%' OR g.`group_name` LIKE '%{$like}%') ORDER BY g.`id` DESC LIMIT 18");
            }
            if ($sql && mysqli_num_rows($sql)) {
                while ($r = mysqli_fetch_assoc($sql)) {
                    $gd = Wo_GroupData($r['id']);
                    if (!empty($gd['id'])) {
                        $results[] = array(
                            'type'  => 'group',
                            'id'    => (int) $gd['id'],
                            'label' => $gd['name'],
                            'img'   => $gd['avatar'],
                        );
                    }
                }
            }
        } elseif ($kind === 'product') {
            $pf = array('user_id' => $uid, 'limit' => 18);
            if (!$suggestions) {
                $pf['keyword'] = $q;
            }
            $prods = Wo_GetProducts($pf);
            if (is_array($prods)) {
                foreach ($prods as $pr) {
                    if (empty($pr['id'])) {
                        continue;
                    }
                    $img = '';
                    if (!empty($pr['images']) && is_array($pr['images']) && !empty($pr['images'][0]['image'])) {
                        $img = Wo_GetMedia($pr['images'][0]['image']);
                    }
                    $results[] = array(
                        'type'  => 'product',
                        'id'    => (int) $pr['id'],
                        'label' => isset($pr['name']) ? $pr['name'] : '',
                        'img'   => $img,
                    );
                }
            }
        }
        $resp['status']  = 200;
        $resp['results'] = $results;
        if ($suggestions && $kind !== 'external') {
            $resp['suggestions'] = true;
        }
        echo json_encode($resp, JSON_UNESCAPED_UNICODE);
        exit();
    }
    if ($s == 'get_new_hashtag_posts') {
        $html = '';
        if (!empty($_GET['before_post_id']) && !empty($_GET['hashtagName'])) {
            $posts = Wo_GetHashtagPosts($_GET['hashtagName'], 0, 20, $_GET['before_post_id']);
            foreach ($posts as $wo['story']) {
                if (!empty($_GET['api'])) {
                    echo Wo_LoadPage('story/api-posts');
                } else {
                    echo Wo_LoadPage('story/content');
                }
            }
        }
        exit();
    }
    if ($s == 'download_reel') {
        $post_id = 0;
        if (!empty($_GET['post_id']) && is_numeric($_GET['post_id'])) {
            $post_id = (int) $_GET['post_id'];
        } elseif (!empty($_POST['post_id']) && is_numeric($_POST['post_id'])) {
            $post_id = (int) $_POST['post_id'];
        }
        if ($post_id < 1) {
            header('HTTP/1.1 400 Bad Request');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 400, 'errors' => 'missing_post_id'));
            exit();
        }
        $story = Wo_PostData($post_id);
        if (empty($story['id']) || empty($story['is_reel']) || (int) $story['is_reel'] !== 1) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 404, 'errors' => 'reel_not_found'));
            exit();
        }
        $viewer_id = 0;
        if (!empty($wo['loggedin']) && !empty($wo['user']['user_id'])) {
            $viewer_id = (int) $wo['user']['user_id'];
        } elseif (!empty($wo['loggedin']) && !empty($wo['user']['id'])) {
            $viewer_id = (int) $wo['user']['id'];
        }
        $is_owner = ($viewer_id > 0 && (int) $story['user_id'] === $viewer_id);
        $is_admin = (function_exists('Wo_IsAdmin') && Wo_IsAdmin()) || (function_exists('Wo_IsModerator') && Wo_IsModerator());
        $is_public = isset($story['postPrivacy']) && (string) $story['postPrivacy'] === '0';
        if (!$is_public && !$is_owner && !$is_admin) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 403, 'errors' => 'forbidden'));
            exit();
        }

        $rel = '';
        if (!empty($story['postFile']) && is_string($story['postFile'])) {
            $rel = $story['postFile'];
            // strip absolute media URLs back to relative upload path when possible
            if (strpos($rel, 'upload/') !== false) {
                $rel = substr($rel, strpos($rel, 'upload/'));
                $rel = preg_replace('/\?.*$/', '', $rel);
            }
        }
        if ($rel === '' || strpos($rel, '_video') === false) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 404, 'errors' => 'file_missing'));
            exit();
        }
        $explode_video = explode('_video', $rel);
        $base = $explode_video[0];
        $candidates = array();
        if (!empty($story['720p'])) {
            $candidates[] = $base . '_video_720p_converted.mp4';
        }
        if (!empty($story['480p'])) {
            $candidates[] = $base . '_video_480p_converted.mp4';
        }
        if (!empty($story['360p'])) {
            $candidates[] = $base . '_video_360p_converted.mp4';
        }
        if (!empty($story['240p'])) {
            $candidates[] = $base . '_video_240p_converted.mp4';
        }
        $candidates[] = $rel;
        $root = dirname(__DIR__);
        $full = '';
        foreach ($candidates as $cand) {
            $cand = ltrim(str_replace('\\', '/', (string) $cand), '/');
            if ($cand === '' || strpos($cand, '..') !== false) {
                continue;
            }
            $try = $root . '/' . $cand;
            if (is_file($try) && is_readable($try) && filesize($try) > 128) {
                $full = $try;
                break;
            }
        }
        if ($full === '') {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 404, 'errors' => 'local_file_missing'));
            exit();
        }

        $filename = 'zuitch-reel-' . $post_id . '.mp4';
        $size = (int) filesize($full);
        header('Content-Type: video/mp4');
        header('Content-Length: ' . $size);
        /* Solo filename= (sin filename*): URLUtil.guessFileName de Android falla con filename* y guarda "requests.php". */
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        if (function_exists('ob_get_level')) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
        }
        $fp = fopen($full, 'rb');
        if ($fp) {
            fpassthru($fp);
            fclose($fp);
        } else {
            readfile($full);
        }
        exit();
    }
    if ($s == 'download_reel_preview') {
        $data = array(
            'status' => 400,
            'errors' => $wo['lang']['error_please_try_again']
        );
        $debug = array(
            'stage' => 'start',
            'has_postVideo' => isset($_FILES['postVideo']['tmp_name']) ? !empty($_FILES['postVideo']['tmp_name']) : false,
            'postVideo_name' => isset($_FILES['postVideo']['name']) ? $_FILES['postVideo']['name'] : '',
            'postVideo_type' => isset($_FILES['postVideo']['type']) ? $_FILES['postVideo']['type'] : '',
            'postVideo_size' => isset($_FILES['postVideo']['size']) ? (int)$_FILES['postVideo']['size'] : 0
        );
        $want_debug = !empty($_POST['reel_debug']);
        if (Wo_CheckSession($hash_id) === false) {
            $debug['stage'] = 'session_failed';
            header("Content-type: application/json");
            if ($want_debug) { $data['debug'] = $debug; }
            echo json_encode($data);
            exit();
        }
        if ($wo['config']['ffmpeg_system'] != 'on') {
            $data['errors'] = 'FFMPEG no está habilitado.';
            $debug['stage'] = 'ffmpeg_off';
            header("Content-type: application/json");
            if ($want_debug) { $data['debug'] = $debug; }
            echo json_encode($data);
            exit();
        }
        if (empty($_FILES['postVideo']['tmp_name'])) {
            $data['errors'] = 'No se recibió el video.';
            $debug['stage'] = 'missing_postVideo';
            header("Content-type: application/json");
            if ($want_debug) { $data['debug'] = $debug; }
            echo json_encode($data);
            exit();
        }

        $video_file = '';
        $audio_file = '';
        $trim_start = (isset($_POST['reel_trim_start']) && is_numeric($_POST['reel_trim_start'])) ? (float) $_POST['reel_trim_start'] : 0.0;
        $trim_end   = (isset($_POST['reel_trim_end']) && is_numeric($_POST['reel_trim_end'])) ? (float) $_POST['reel_trim_end'] : 0.0;
        $overlay_text = Wo_ReelReelOverlayTextFromPost(isset($_POST['reel_text']) ? $_POST['reel_text'] : '');
        $texts_json = '';
        if (isset($_POST['reel_texts_json']) && is_string($_POST['reel_texts_json']) && strlen($_POST['reel_texts_json']) <= 65536) {
            $texts_json = $_POST['reel_texts_json'];
        }
        $text_x = (isset($_POST['reel_text_x']) && is_numeric($_POST['reel_text_x'])) ? (int) $_POST['reel_text_x'] : 0;
        $text_y = (isset($_POST['reel_text_y']) && is_numeric($_POST['reel_text_y'])) ? (int) $_POST['reel_text_y'] : 0;
        $stage_w = (isset($_POST['reel_stage_w']) && is_numeric($_POST['reel_stage_w'])) ? (int) $_POST['reel_stage_w'] : 1080;
        $stage_h = (isset($_POST['reel_stage_h']) && is_numeric($_POST['reel_stage_h'])) ? (int) $_POST['reel_stage_h'] : 1920;

        $mimeType = mime_content_type($_FILES['postVideo']['tmp_name']);
        $fileType = !empty($mimeType) ? explode('/', $mimeType)[0] : '';
        $uploadType = !empty($_FILES['postVideo']['type']) ? explode('/', $_FILES['postVideo']['type'])[0] : '';
        $ext = strtolower(pathinfo($_FILES['postVideo']['name'], PATHINFO_EXTENSION));
        $allowedVideoExt = array('mp4', 'mov', 'm4v', 'webm', 'mkv', 'avi', 'mpeg', 'mpg');
        // Para preview permitimos videos por MIME/tipo/extensión (incluye webm de MediaRecorder).
        if (($fileType !== 'video' && $uploadType !== 'video' && !in_array($ext, $allowedVideoExt)) || Wo_IsVideoNotAllowedMime($_FILES["postVideo"]["type"])) {
            $data['errors'] = $wo['lang']['file_not_supported'];
            $debug['stage'] = 'video_validation_failed';
            $debug['mimeType'] = $mimeType;
            $debug['fileType'] = $fileType;
            $debug['uploadType'] = $uploadType;
            $debug['ext'] = $ext;
            header("Content-type: application/json");
            if ($want_debug) { $data['debug'] = $debug; }
            echo json_encode($data);
            exit();
        }

        $fileInfo = array(
            'file' => $_FILES["postVideo"]["tmp_name"],
            'name' => $_FILES['postVideo']['name'],
            'size' => $_FILES["postVideo"]["size"],
            'type' => $_FILES["postVideo"]["type"],
            'is_video' => 1
        );
        $amazone_s3 = $wo['config']['amazone_s3'];
        $wasabi_storage = $wo['config']['wasabi_storage'];
        $backblaze_storage = $wo['config']['backblaze_storage'];
        $ftp_upload = $wo['config']['ftp_upload'];
        $spaces = $wo['config']['spaces'];
        $cloud_upload = $wo['config']['cloud_upload'];
        $wo['config']['amazone_s3'] = 0;
        $wo['config']['wasabi_storage'] = 0;
        $wo['config']['backblaze_storage'] = 0;
        $wo['config']['ftp_upload'] = 0;
        $wo['config']['spaces'] = 0;
        $wo['config']['cloud_upload'] = 0;
        $media = Wo_ShareFile($fileInfo);
        $wo['config']['amazone_s3'] = $amazone_s3;
        $wo['config']['wasabi_storage'] = $wasabi_storage;
        $wo['config']['backblaze_storage'] = $backblaze_storage;
        $wo['config']['ftp_upload'] = $ftp_upload;
        $wo['config']['spaces'] = $spaces;
        $wo['config']['cloud_upload'] = $cloud_upload;
        if (!empty($media['filename'])) {
            $video_file = $media['filename'];
        }
        $debug['video_temp_file'] = $video_file;

        if (function_exists('Wo_CanUseReelAudio') && Wo_CanUseReelAudio() && isset($_FILES['reel_audio']['name']) && !empty($_FILES['reel_audio']['name'])) {
            $fileInfo = array(
                'file'  => $_FILES["reel_audio"]["tmp_name"],
                'name'  => $_FILES['reel_audio']['name'],
                'size'  => $_FILES["reel_audio"]["size"],
                'type'  => $_FILES["reel_audio"]["type"],
                'types' => 'mp3,wav,m4a'
            );
            $media = Wo_ShareFile($fileInfo);
            if (!empty($media['filename'])) {
                $audio_file = $media['filename'];
            }
        }

        if (empty($video_file)) {
            $data['errors'] = $wo['lang']['error_please_try_again'];
            $debug['stage'] = 'video_upload_temp_failed';
            header("Content-type: application/json");
            if ($want_debug) { $data['debug'] = $debug; }
            echo json_encode($data);
            exit();
        }

        $render_debug = array();
        $preview_file = Wo_RenderReelPreview(array(
            'filename'      => $video_file,
            'trim_start'    => $trim_start,
            'trim_end'      => $trim_end,
            'overlay_text'  => $overlay_text,
            'texts_json'    => $texts_json,
            'overlay_audio' => $audio_file,
            'text_x'        => $text_x,
            'text_y'        => $text_y,
            'stage_w'       => $stage_w,
            'stage_h'       => $stage_h,
            'reel_audio_start' => (isset($_POST['reel_audio_start']) && is_numeric($_POST['reel_audio_start'])) ? (float) $_POST['reel_audio_start'] : 0,
            'reel_audio_duration' => (isset($_POST['reel_audio_duration']) && is_numeric($_POST['reel_audio_duration'])) ? (float) $_POST['reel_audio_duration'] : 0,
            'reel_music_volume' => (isset($_POST['reel_music_volume']) && is_numeric($_POST['reel_music_volume'])) ? (float) $_POST['reel_music_volume'] : 1,
            'reel_video_volume' => (isset($_POST['reel_video_volume']) && is_numeric($_POST['reel_video_volume'])) ? (float) $_POST['reel_video_volume'] : 1,
        ), $render_debug);
        $debug['render'] = $render_debug;

        if (!empty($preview_file)) {
            $preview_file = ltrim(str_replace('\\', '/', (string) $preview_file), '/');
            $dl_name = basename($preview_file);
            if ($dl_name === '' || stripos($dl_name, '.mp4') === false) {
                $dl_name = 'zuitch-reel-preview.mp4';
            }
            $dl_name = preg_replace('/[^a-zA-Z0-9._-]+/', '-', $dl_name);
            $dl_qs = http_build_query(array(
                'f' => 'posts',
                's' => 'download_reel_preview_file',
                'path' => $preview_file,
                'hash_id' => isset($_POST['hash_id']) ? (string) $_POST['hash_id'] : '',
            ));
            /* PATH_INFO .../requests.php/NOMBRE.mp4?... : Android usa el último segmento si ignora Content-Disposition. */
            $download_url = $wo['config']['site_url'] . '/requests.php/' . rawurlencode($dl_name) . '?' . $dl_qs;
            $data = array(
                'status' => 200,
                'url' => Wo_GetMedia($preview_file),
                'download_url' => $download_url,
                'filename' => $dl_name,
                'rel' => $preview_file,
            );
            $debug['stage'] = 'ok';
        } else {
            $data['errors'] = 'No se pudo generar el video preview.';
            $debug['stage'] = 'render_failed';
        }

        header("Content-type: application/json");
        if ($want_debug) { $data['debug'] = $debug; }
        echo json_encode($data);
        exit();
    }
    if ($s == 'download_reel_preview_file') {
        /* Same-origin attachment: fuerza carpeta Descargas en móviles (blob+a[download] falla en WebView). */
        if (Wo_CheckSession($hash_id) === false) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 403, 'errors' => 'session'));
            exit();
        }
        $rel = isset($_GET['path']) ? (string) $_GET['path'] : (isset($_POST['path']) ? (string) $_POST['path'] : '');
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        $rel = preg_replace('/\?.*$/', '', $rel);
        $ok_path = ($rel !== ''
            && strpos($rel, '..') === false
            && preg_match('#^upload/#', $rel)
            && preg_match('/_preview_.*\\.mp4$/i', $rel));
        $root = dirname(__DIR__);
        $full = $ok_path ? ($root . '/' . $rel) : '';
        if ($full === '' || !is_file($full) || !is_readable($full) || filesize($full) < 128) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: application/json');
            echo json_encode(array('status' => 404, 'errors' => 'preview_missing'));
            exit();
        }
        $filename = preg_replace('/[^a-zA-Z0-9._-]+/', '-', basename($rel));
        if ($filename === '' || stripos($filename, '.mp4') === false) {
            $filename = 'zuitch-reel-preview.mp4';
        }
        $size = (int) filesize($full);
        header('Content-Type: video/mp4');
        header('Content-Length: ' . $size);
        /* Solo filename= (sin filename*): Android URLUtil no parsea filename* y cae a "requests.php". */
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        if (function_exists('ob_get_level')) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
        }
        $fp = fopen($full, 'rb');
        if ($fp) {
            fpassthru($fp);
            fclose($fp);
        } else {
            readfile($full);
        }
        exit();
    }
    if ($s == 'insert_new_post') {
        $media                = '';
        $mediaFilename        = '';
        $post_photo           = '';
        $mediaName            = '';
        $video_thumb          = '';
        $html                 = '';
        $recipient_id         = 0;
        $page_id              = 0;
        $group_id             = 0;
        $event_id             = 0;
        $invalid_file         = false;
        $errors               = false;
        $ffmpeg_convert_video  = '';
        $image_array           = array();
        $blur                  = 0;
        $post_privacy          = 0;
        $wo['add_watermark']   = true;
        $videoTitle            = null;
        $is_reel               = 0;
        $reel_linked_sound_id  = 0;
        $wo['removeFromLocal'] = 0;

        // Opciones adicionales para el editor de Reels
        $reel_trim_start = 0;
        $reel_trim_end   = 0;
        $reel_text       = '';
        $reel_texts_json = '';
        $reel_text_x     = 0;
        $reel_text_y     = 0;
        $reel_stage_w    = 1080;
        $reel_stage_h    = 1920;
        $reel_audio_path = '';

        if (Wo_CheckSession($hash_id) === false) {
            return false;
            die();
        }
        if ($wo['config']['who_upload'] == 'pro' && $wo['user']['is_pro'] == 0 && !Wo_IsAdmin() && (!empty($_FILES['postFile']) || !empty($_FILES['postVideo']) || !empty($_FILES['postMusic']) || !empty($_FILES['postPhotos']) || !empty($_POST['postRecord']))) {
            $errors = $wo['lang']['please_upgrade_to_upload'];
            header("Content-type: application/json");
            echo json_encode(array(
                'status' => 400,
                'errors' => $errors
            ));
            exit();
        }
        if (!Wo_CheckIfUserCanPost($wo['config']['post_limit'])) {
            $errors = $wo['lang']['limit_exceeded'];
            header("Content-type: application/json");
            echo json_encode(array(
                'status' => 400,
                'errors' => $errors
            ));
            exit();
        }
        if (isset($_POST['recipient_id']) && !empty($_POST['recipient_id'])) {
            $recipient_id = Wo_Secure($_POST['recipient_id']);
        } else if (isset($_POST['event_id']) && !empty($_POST['event_id'])) {
            $event_id = Wo_Secure($_POST['event_id']);
        } else if (isset($_POST['page_id']) && !empty($_POST['page_id'])) {
            $page_id = Wo_Secure($_POST['page_id']);
        } else if (isset($_POST['group_id']) && !empty($_POST['group_id'])) {
            $group_id = Wo_Secure($_POST['group_id']);
            $group    = Wo_GroupData($group_id);
            if (!empty($group['id'])) {
                if ($group['privacy'] == 1) {
                    $_POST['postPrivacy'] = 0;
                } else if ($group['privacy'] == 2) {
                    $_POST['postPrivacy'] = 2;
                }
            }
        }

        if (isset($_POST['videoTitle']) && !empty($_POST['videoTitle'])) {
            $videoTitle = Wo_Secure($_POST['videoTitle']);
        }

        // Datos opcionales desde el editor de Reels
        if (isset($_POST['reel_trim_start']) && is_numeric($_POST['reel_trim_start']) && (float) $_POST['reel_trim_start'] >= 0) {
            $reel_trim_start = (float) $_POST['reel_trim_start'];
        }
        if (isset($_POST['reel_trim_end']) && is_numeric($_POST['reel_trim_end']) && (float) $_POST['reel_trim_end'] >= 0) {
            $reel_trim_end = (float) $_POST['reel_trim_end'];
        }
        if (isset($_POST['reel_text']) && $_POST['reel_text'] !== '') {
            $reel_text = Wo_ReelReelOverlayTextFromPost($_POST['reel_text']);
        }
        if (isset($_POST['reel_texts_json']) && is_string($_POST['reel_texts_json']) && strlen($_POST['reel_texts_json']) <= 65536) {
            $reel_texts_json = $_POST['reel_texts_json'];
        }
        if (isset($_POST['reel_text_x']) && is_numeric($_POST['reel_text_x'])) {
            $reel_text_x = (int) $_POST['reel_text_x'];
        }
        if (isset($_POST['reel_text_y']) && is_numeric($_POST['reel_text_y'])) {
            $reel_text_y = (int) $_POST['reel_text_y'];
        }
        if (isset($_POST['reel_stage_w']) && is_numeric($_POST['reel_stage_w']) && (int)$_POST['reel_stage_w'] > 0) {
            $reel_stage_w = (int) $_POST['reel_stage_w'];
        }
        if (isset($_POST['reel_stage_h']) && is_numeric($_POST['reel_stage_h']) && (int)$_POST['reel_stage_h'] > 0) {
            $reel_stage_h = (int) $_POST['reel_stage_h'];
        }
        if (isset($_FILES['postFile']['name'])) {
            if ($_FILES['postFile']['size'] > $wo['config']['maxUpload']) {
                $errors = str_replace('{file_size}', Wo_SizeUnits($wo['config']['maxUpload']), $wo['lang']['file_too_big']);
                header("Content-type: application/json");
                echo json_encode(array(
                    'status' => 400,
                    'errors' => $errors,
                    'invalid_file' => $invalid_file
                ));
                exit();
            } else if (Wo_IsFileAllowed($_FILES['postFile']['name']) == false) {
                $errors = $wo['lang']['file_not_supported'];
                header("Content-type: application/json");
                echo json_encode(array(
                    'status' => 400,
                    'errors' => $errors,
                    'invalid_file' => $invalid_file
                ));
                exit();
            } else {
                $fileInfo = array(
                    'file' => $_FILES["postFile"]["tmp_name"],
                    'name' => $_FILES['postFile']['name'],
                    'size' => $_FILES["postFile"]["size"],
                    'type' => $_FILES["postFile"]["type"]
                );
                $media    = Wo_ShareFile($fileInfo);
                if (!empty($media)) {
                    $mediaFilename = $media['filename'];
                    $mediaName     = $media['name'];
                }
                else{
                    $errors = $wo['lang']['file_not_supported'];
                    header("Content-type: application/json");
                    echo json_encode(array(
                        'status' => 400,
                        'errors' => $errors,
                        'invalid_file' => $invalid_file
                    ));
                    exit();
                }
            }
        }
        $not_video = true;
        if (isset($_FILES['postVideo']['name']) && empty($mediaFilename)) {
            $mimeType = mime_content_type($_FILES['postVideo']['tmp_name']);
            $fileType = explode('/', $mimeType)[0]; // video|image
            if ($fileType === 'video' && Wo_IsFfmpegFileAllowed($_FILES['postVideo']['name']) && !Wo_IsVideoNotAllowedMime($_FILES["postVideo"]["type"])) {
                $not_video = false;
            }
            if ($_FILES['postVideo']['size'] > $wo['config']['maxUpload']) {
                $errors = str_replace('{file_size}', Wo_SizeUnits($wo['config']['maxUpload']), $wo['lang']['file_too_big']);
            } else if (Wo_IsFileAllowed($_FILES['postVideo']['name']) == false && $wo['config']['ffmpeg_system'] != 'on') {
                $errors = $wo['lang']['file_not_supported'];
            } elseif ($wo['config']['ffmpeg_system'] == 'on' && $not_video) {
                $errors = $wo['lang']['file_not_supported'];
            } elseif (!$videoTitle) {
                $errors = $wo['lang']['title_required_for_video'];
            }
            else {
                $fileInfo = array(
                    'file' => $_FILES["postVideo"]["tmp_name"],
                    'name' => $_FILES['postVideo']['name'],
                    'size' => $_FILES["postVideo"]["size"],
                    'type' => $_FILES["postVideo"]["type"]
                );
                if ($wo['config']['ffmpeg_system'] != 'on') {
                    $fileInfo['types'] = 'mp4,m4v,webm,flv,mov,mpeg,mkv';
                }
                if ($wo['config']['ffmpeg_system'] == 'on') {
                    if ($not_video == false) {
                        $fileInfo['is_video'] = 1;
                    }
                    $amazone_s3                   = $wo['config']['amazone_s3'];
                    $wasabi_storage                   = $wo['config']['wasabi_storage'];
                    $backblaze_storage                   = $wo['config']['backblaze_storage'];
                    $ftp_upload                   = $wo['config']['ftp_upload'];
                    $spaces                       = $wo['config']['spaces'];
                    $cloud_upload                 = $wo['config']['cloud_upload'];
                    $wo['config']['amazone_s3']   = 0;
                    $wo['config']['wasabi_storage']   = 0;
                    $wo['config']['backblaze_storage']   = 0;
                    $wo['config']['ftp_upload']   = 0;
                    $wo['config']['spaces']       = 0;
                    $wo['config']['cloud_upload'] = 0;
                }
                $media = Wo_ShareFile($fileInfo);
                if ($wo['config']['ffmpeg_system'] == 'on') {
                    $wo['config']['amazone_s3']   = $amazone_s3;
                    $wo['config']['wasabi_storage']   = $wasabi_storage;
                    $wo['config']['backblaze_storage']   = $backblaze_storage;
                    $wo['config']['ftp_upload']   = $ftp_upload;
                    $wo['config']['spaces']       = $spaces;
                    $wo['config']['cloud_upload'] = $cloud_upload;
                }
                if (!empty($media)) {
                    $mediaFilename = $media['filename'];
                    $mediaName     = $media['name'];
                    if (!empty($mediaFilename) && $wo['config']['ffmpeg_system'] == 'on') {
                        $ffmpeg_convert_video = $mediaFilename;
                    }
                    $img_types = array(
                        'image/png',
                        'image/jpeg',
                        'image/jpg',
                        'image/gif'
                    );
                    if (!empty($_FILES['video_thumb']) && in_array($_FILES["video_thumb"]["type"], $img_types)) {
                        $fileInfo = array(
                            'file' => $_FILES["video_thumb"]["tmp_name"],
                            'name' => $_FILES['video_thumb']['name'],
                            'size' => $_FILES["video_thumb"]["size"],
                            'type' => $_FILES["video_thumb"]["type"],
                            'types' => 'jpeg,png,jpg,gif',
                            'crop' => array(
                                'width' => 525,
                                'height' => 295
                            )
                        );
                        if (!empty($_POST['postPrivacy']) && $_POST['postPrivacy'] == 6) {
                            $wo['removeFromLocal'] = 1;
                        }
                        $media    = Wo_ShareFile($fileInfo);
                        if (!empty($media)) {
                            $wo['filesToRemove'] = [$media['filename']];
                            $video_thumb = $media['filename'];
                        }
                    }
                }
                else{
                    $errors = $wo['lang']['file_not_supported'];
                    header("Content-type: application/json");
                    echo json_encode(array(
                        'status' => 400,
                        'errors' => $errors,
                        'invalid_file' => $invalid_file
                    ));
                    exit();
                }
            }
            if(isset($_POST['reels'])) {
                $is_reel = 1;
            }
        }
        // Audio de fondo exclusivo del editor de Reels
        $reelCanUseAudio = function_exists('Wo_CanUseReelAudio') && Wo_CanUseReelAudio();
        if ($reelCanUseAudio && !empty($_POST['reel_sound_id']) && is_numeric($_POST['reel_sound_id'])) {
            $picked = Wo_ReelSoundById((int) $_POST['reel_sound_id']);
            if (!empty($picked['id']) && !empty($picked['file'])) {
                $reel_audio_path = $picked['file'];
                $reel_linked_sound_id = (int) $picked['id'];
            }
        }
        if ($reelCanUseAudio && $reel_linked_sound_id === 0 && isset($_FILES['reel_audio']['name']) && !empty($_FILES['reel_audio']['name'])) {
            if ($_FILES['reel_audio']['size'] > $wo['config']['maxUpload']) {
                $errors = str_replace('{file_size}', Wo_SizeUnits($wo['config']['maxUpload']), $wo['lang']['file_too_big']);
            } else if (Wo_IsFileAllowed($_FILES['reel_audio']['name']) == false) {
                $errors = $wo['lang']['file_not_supported'];
            } else {
                $fileInfo = array(
                    'file'  => $_FILES["reel_audio"]["tmp_name"],
                    'name'  => $_FILES['reel_audio']['name'],
                    'size'  => $_FILES["reel_audio"]["size"],
                    'type'  => $_FILES["reel_audio"]["type"],
                    'types' => 'mp3,wav,m4a'
                );
                $media = Wo_ShareFile($fileInfo);
                if (!empty($media)) {
                    $reel_audio_path = $media['filename'];
                    $uploadTitle = pathinfo((string) $_FILES['reel_audio']['name'], PATHINFO_FILENAME);
                    $uploadTitle = trim(str_replace(array('_', '-'), ' ', $uploadTitle));
                    $reel_linked_sound_id = Wo_ReelSoundCreate(array(
                        'title' => $uploadTitle,
                        'file' => $media['filename'],
                        'source' => 'upload',
                        'user_id' => (int) $wo['user']['user_id'],
                        'author_name' => '',
                    ));
                }
            }
        }

        if (isset($_FILES['postMusic']['name']) && empty($mediaFilename)) {
            if ($_FILES['postMusic']['size'] > $wo['config']['maxUpload']) {
                $errors = str_replace('{file_size}', Wo_SizeUnits($wo['config']['maxUpload']), $wo['lang']['file_too_big']);
            } else if (Wo_IsFileAllowed($_FILES['postMusic']['name']) == false) {
                $errors = $wo['lang']['file_not_supported'];
            } else {
                $fileInfo = array(
                    'file' => $_FILES["postMusic"]["tmp_name"],
                    'name' => $_FILES['postMusic']['name'],
                    'size' => $_FILES["postMusic"]["size"],
                    'type' => $_FILES["postMusic"]["type"],
                    'types' => 'mp3,wav'
                );
                $media    = Wo_ShareFile($fileInfo);
                if (!empty($media)) {
                    $mediaFilename = $media['filename'];
                    $mediaName     = $media['name'];
                }
            }
        }
        $multi = 0;
        $wo['filesToRemove'] = [];
        if (isset($_FILES['postPhotos']['name']) && empty($mediaFilename) && empty($_POST['album_name'])) {
            if (count($_FILES['postPhotos']['name']) == 1) {
                if ($_FILES['postPhotos']['size'][0] > $wo['config']['maxUpload']) {
                    $errors = str_replace('{file_size}', Wo_SizeUnits($wo['config']['maxUpload']), $wo['lang']['file_too_big']);
                } else if (Wo_IsFileAllowed($_FILES['postPhotos']['name'][0]) == false) {
                    $errors = $wo['lang']['file_not_supported'];
                } else {
                    $fileInfo = array(
                        'file' => $_FILES["postPhotos"]["tmp_name"][0],
                        'name' => $_FILES['postPhotos']['name'][0],
                        'size' => $_FILES["postPhotos"]["size"][0],
                        'type' => $_FILES["postPhotos"]["type"][0]
                    );
                    if (!empty($_POST['postPrivacy']) && $_POST['postPrivacy'] == 6) {
                        $wo['removeFromLocal'] = 1;
                    }
                    $media    = Wo_ShareFile($fileInfo, 1);
                    if (!empty($media)) {
                        $wo['filesToRemove'][] = $media['filename'];
                        $image_file = Wo_GetMedia($media['filename']);
                        $upload     = true;
                        if ($wo['config']['adult_images'] == 1 && !detect_safe_search($image_file) && $wo['config']['adult_images_action'] == 1) {
                            $blur = 1;
                        } elseif ($wo['config']['adult_images'] == 1 && detect_safe_search($image_file) == false && $wo['config']['adult_images_action'] == 0) {
                            $errors = $wo['lang']['adult_image_file'];
                            $upload       = false;
                            @unlink($media['filename']);
                            Wo_DeleteFromToS3($media['filename']);
                        }
                        $mediaFilename = $media['filename'];
                        $mediaName     = $media['name'];
                    }
                }
            } else {
                $multi = 1;
            }
        }
        if (!empty($_FILES['postPhotos']) && !empty($_FILES['postMusic'])) {
            $multi = 1;
        }
        if (empty($_POST['postPrivacy'])) {
            $_POST['postPrivacy'] = 0;
        }
        $post_privacy  = 0;
        $privacy_array = array(
            '0',
            '1',
            '2',
            '3',
            '4',
            '6'
        );
        if ($wo['config']['website_mode'] == 'patreon' || $wo['config']['website_mode'] == 'linkedin') {
            $privacy_array[] = '5';
        }
        if (isset($_POST['postPrivacy'])) {
            if (in_array($_POST['postPrivacy'], $privacy_array)) {
                $post_privacy = $_POST['postPrivacy'];
            }
        }
        if ($wo['config']['shout_box_system'] != 1 && $post_privacy == 4) {
            $post_privacy = 0;
        }

        if ($wo['config']['monetization'] != 1 && $post_privacy == 6) {
            $post_privacy = 0;
        }

        if (empty($page_id)) {
            setcookie("post_privacy", $post_privacy, time() + (10 * 365 * 24 * 60 * 60));
        }
        $import_url_image = '';
        $url_link         = '';
        $url_content      = '';
        $url_title        = '';
        if (!empty($_POST['url_link']) && !empty($_POST['url_title']) && filter_var($_POST['url_link'], FILTER_VALIDATE_URL)) {
            $url_link  = $_POST['url_link'];
            $url_title = $_POST['url_title'];
            if (!empty($_POST['url_content'])) {
                $url_content = $_POST['url_content'];
            }
            if (!empty($_POST['url_image'])) {
                $import_url_image = @Wo_ImportImageFromUrl($_POST['url_image']);
            }
            if (preg_match("/(http|https):\/\/twitter\.com\/[a-zA-Z0-9_]+\/status\/[0-9]+/", $_POST['url_link'])) {
                $url_content      = '';
                $import_url_image = '';
                $url_title        = '';
                $tweet_url        = Wo_Secure($_POST['url_link']);
                $tweeturl         = 'https://publish.twitter.com/oembed?url=' . $tweet_url;
                $api_request      = @file_get_contents($tweeturl);
                if (!empty($api_request)) {
                    $json_decode = json_decode($api_request);
                    $url_title   = $json_decode->author_name;
                    $url_content = $json_decode->html;
                }
            } elseif (preg_match("/(http|https):\/\/www.tiktok\.com\/(.*)\/video\/(.*)+/", $_POST['url_link'])) {
                $tiktok_url       = Wo_Secure($_POST['url_link']);
                $tiktok_url       = 'https://www.tiktok.com/oembed?url=' . $tiktok_url;
                $api_request      = @file_get_contents($tiktok_url);
                $url_content      = '';
                $import_url_image = '';
                $url_title        = '';
                if (!empty($api_request)) {
                    $json_decode = json_decode($api_request);
                    $url_title   = $json_decode->author_name;
                    $url_content = $json_decode->html;
                }
            }
        }
        $post_text = '';
        $post_map  = '';
        if (!empty($_POST['postText']) && !ctype_space($_POST['postText'])) {
            $post_text = $_POST['postText'];
        }
        if (!empty($_POST['postMap'])) {
            $post_map = $_POST['postMap'];
        }
        $album_name = '';
        if (!empty($_POST['album_name'])) {
            $album_name = $_POST['album_name'];
        }
        if (!isset($_FILES['postPhotos']['name'])) {
            $album_name = '';
        }
        $traveling = '';
        $watching  = '';
        $playing   = '';
        $listening = '';
        $feeling   = '';
        if (!empty($_POST['feeling_type'])) {
            $array_types = array(
                'feelings',
                'traveling',
                'watching',
                'playing',
                'listening'
            );
            if (in_array($_POST['feeling_type'], $array_types)) {
                if ($_POST['feeling_type'] == 'feelings') {
                    if (!empty($_POST['feeling'])) {
                        if (array_key_exists($_POST['feeling'], $wo['feelingIcons'])) {
                            $feeling = $_POST['feeling'];
                        }
                    }
                } else if ($_POST['feeling_type'] == 'traveling') {
                    if (!empty($_POST['feeling'])) {
                        $traveling = $_POST['feeling'];
                    }
                } else if ($_POST['feeling_type'] == 'watching') {
                    if (!empty($_POST['feeling'])) {
                        $watching = $_POST['feeling'];
                    }
                } else if ($_POST['feeling_type'] == 'playing') {
                    if (!empty($_POST['feeling'])) {
                        $playing = $_POST['feeling'];
                    }
                } else if ($_POST['feeling_type'] == 'listening') {
                    if (!empty($_POST['feeling'])) {
                        $listening = $_POST['feeling'];
                    }
                }
            }
        }
        if (isset($_FILES['postPhotos']['name'])) {
            $allowed = array(
                'gif',
                'png',
                'jpg',
                'jpeg'
            );
            for ($i = 0; $i < count($_FILES['postPhotos']['name']); $i++) {
                $new_string = pathinfo($_FILES['postPhotos']['name'][$i]);
                if (!in_array(strtolower($new_string['extension']), $allowed)) {
                    $errors[] = $error_icon . $wo['lang']['please_check_details'];
                }
            }
        }
        if (!empty($_POST['answer']) && array_filter($_POST['answer'])) {
            if (!empty($_POST['postText'])) {
                foreach ($_POST['answer'] as $key => $value) {
                    if (empty($value) || ctype_space($value)) {
                        $errors = 'Answer #' . ($key + 1) . ' is empty.';
                    }
                }
            } else {
                $errors = 'Please write the question.';
            }
        }
        if (empty($errors) && $invalid_file == false) {
            $is_option = false;
            if (!empty($_POST['answer']) && array_filter($_POST['answer'])) {
                $is_option = true;
            }
            $post_active = 1;
            if ($wo['config']['post_approval'] == 1 && !Wo_IsAdmin()) {
                $post_active = 0;
            }

            $post_data                = array(
                 'user_id' => Wo_Secure($wo['user']['user_id']),
                'page_id' => Wo_Secure($page_id),
                'group_id' => Wo_Secure($group_id),
                'event_id' => Wo_Secure($event_id),
                'postText' => Wo_Secure($post_text,1),
                'recipient_id' => Wo_Secure($recipient_id),
                'postRecord' => Wo_Secure($_POST['postRecord']),
                'postFile' => Wo_Secure($mediaFilename, 0),
                'postFileName' => Wo_Secure($mediaName,1),
                'postMap' => Wo_Secure($post_map),
                'postPrivacy' => Wo_Secure($post_privacy),
                'postLinkTitle' => Wo_Secure($url_title,1),
                'videoTitle' => Wo_Secure($videoTitle,1),
                'postLinkContent' => Wo_Secure($url_content),
                'postLink' => Wo_Secure($url_link),
                'postLinkImage' => Wo_Secure($import_url_image, 0),
                'album_name' => Wo_Secure($album_name,1),
                'multi_image' => Wo_Secure($multi),
                'postFeeling' => Wo_Secure($feeling),
                'postListening' => Wo_Secure($listening),
                'postPlaying' => Wo_Secure($playing),
                'postWatching' => Wo_Secure($watching),
                'postTraveling' => Wo_Secure($traveling),
                'postFileThumb' => Wo_Secure($video_thumb),
                'time' => time(),
                'blur' => $blur,
                'multi_image_post' => 0,
                'active' => $post_active,
                'is_reel' => $is_reel
            );

            // Per-post CTAs (optional): only persist valid formats; no checkboxes
            $post_data['post_whatsapp'] = '';
            $post_data['post_email'] = '';
            $post_data['post_phone'] = '';
            $post_data['show_cta_whatsapp'] = 0;
            $post_data['show_cta_email'] = 0;
            $post_data['show_cta_call'] = 0;
            if (!empty($_POST['post_cta_whatsapp'])) {
                $wa_digits = preg_replace('/\D+/', '', $_POST['post_cta_whatsapp']);
                if (strlen($wa_digits) >= 8 && strlen($wa_digits) <= 15) {
                    $post_data['post_whatsapp'] = Wo_Secure($wa_digits);
                    $post_data['show_cta_whatsapp'] = 1;
                }
            }
            if (!empty($_POST['post_cta_email']) && filter_var(trim($_POST['post_cta_email']), FILTER_VALIDATE_EMAIL)) {
                $post_data['post_email'] = Wo_Secure(trim($_POST['post_cta_email']));
                $post_data['show_cta_email'] = 1;
            }
            if (!empty($_POST['post_cta_phone'])) {
                $tel = preg_replace('/[^\d+]/', '', $_POST['post_cta_phone']);
                $tel_digits = preg_replace('/\D+/', '', $tel);
                if (strlen($tel_digits) >= 7 && strlen($tel_digits) <= 15) {
                    $post_data['post_phone'] = Wo_Secure($tel);
                    $post_data['show_cta_call'] = 1;
                }
            }
            
            if ($post_privacy == 6) {
                $post_data['blur_url'] = $wo["userDefaultBlur"];
            }

            $post_data['ai_post'] = 0;
            if (($wo['config']['ai_post_system'] == 1 || $wo['config']['ai_image_system'] == 1) && !empty($_POST['ai_post']) && $_POST['ai_post'] == 'on') {
                $post_data['ai_post'] = 1;
            }
            $post_data['send_notify'] = '';
            if ($wo['config']['notify_new_post'] == 1) {
                if (!empty($wo['story']) && empty($wo['story']['page_id']) && empty($wo['story']['group_id']) && empty($wo['story']['event_id']) && $wo['story']['postPrivacy'] < 3) {
                    $post_data['send_notify'] = time();
                }
            }
            if (isset($_POST['postSticker']) && Wo_IsUrl($_POST['postSticker']) && empty($_FILES) && empty($_POST['postRecord'])) {
                $_POST['postSticker'] = preg_replace('/on[^<>=]+=[^<>]*/m', '', $_POST['postSticker']);
                $_POST['postSticker'] = preg_replace('/\((.*?)\)/m', '', $_POST['postSticker']);
                $_POST['postSticker'] = strip_tags($_POST['postSticker']);
                $re  = '/(http|https):\/\/(.*)\.giphy\.com\/media\/(.*)\/(.*)\.gif\?(.*)/';
                $str = $_POST['postSticker'];
                preg_match($re, $str, $matches, PREG_OFFSET_CAPTURE, 0);
                if (!empty($matches) && !empty($matches[2]) && !empty($matches[2][0]) && !empty($matches[3]) && !empty($matches[3][0]) && !empty($matches[4]) && !empty($matches[4][0])) {
                    $_POST['postSticker'] = "https://" . $matches[2][0] . ".giphy.com/media/" . $matches[3][0] . "/" . $matches[4][0] . ".gif";
                    $headers              = get_headers($_POST['postSticker'], 1);
                    if (strpos($headers['Content-Type'], 'image/') !== false) {
                        $post_data['postSticker'] = $_POST['postSticker'];
                    } else {
                        $errors = $wo['lang']['file_not_supported'];
                    }
                } else {
                    $errors = $wo['lang']['file_not_supported'];
                }
            } else if (empty($_FILES['postPhotos']) && preg_match_all('/https?:\/\/(?:[^\s]+)\.(?:png|jpg|gif|jpeg)/', $post_data['postText'], $matches)) {
                if (!empty($matches[0][0]) && Wo_IsUrl($matches[0][0])) {
                    $post_data['postPhoto'] = @Wo_ImportImageFromUrl($matches[0][0]);
                }
            }
            if ($is_reel == 1 && empty($errors) && !empty($_POST['reel_tags_json']) && is_string($_POST['reel_tags_json']) && strlen($_POST['reel_tags_json']) <= 32000) {
                $reel_tags_norm = Wo_ReelNormalizeTagsFromClientJson($_POST['reel_tags_json'], $wo['user']['user_id']);
                if (!empty($reel_tags_norm)) {
                    $post_data['postSticker'] = Wo_ReelStickerSqlValueForTags($reel_tags_norm);
                }
            }
            if (!empty($is_option)) {
                $post_data['poll_id'] = 1;
            }
            if (!empty($_POST['post_color']) && !empty($post_text) && empty($_POST['postRecord']) && empty($mediaFilename) && empty($mediaName) && empty($post_map) && empty($url_title) && empty($url_content) && empty($url_link) && empty($import_url_image) && empty($album_name) && empty($multi) && empty($video_thumb) && empty($post_data['postPhoto'])) {
                $post_data['color_id'] = Wo_Secure($_POST['post_color']);
            }
            if (!empty($ffmpeg_convert_video)) {
                $ffmpeg_b             = $wo['config']['ffmpeg_binary_file'];
                $video_file_full_path = dirname(__DIR__) . '/' . $ffmpeg_convert_video;
                $video_info           = shell_exec("$ffmpeg_b -i " . $video_file_full_path . " 2>&1");
                $re                   = '/[0-9]{3}+x[0-9]{3}/m';
                preg_match_all($re, $video_info, $min_str);
                $resolution = 0;
                if (!empty($min_str) && !empty($min_str[0]) && !empty($min_str[0][0])) {
                    $substr = substr($video_info, strpos($video_info, $min_str[0][0]) - 3, 15);
                    $re     = '/[0-9]+x[0-9]+/m';
                    preg_match_all($re, $substr, $resolutions);
                    if (!empty($resolutions) && !empty($resolutions[0]) && !empty($resolutions[0][0])) {
                        $resolution = substr($resolutions[0][0], 0, strpos($resolutions[0][0], 'x'));
                    }
                }
                $ret = array(
                    'status' => 300
                );
                if ($resolution >= 640 || $resolution == 0) {
                    $ret = array(
                        'status' => 300,
                        'update' => '1'
                    );
                }
                ob_end_clean();
                header("Content-Encoding: none");
                header("Connection: close");
                ignore_user_abort();
                ob_start();
                header('Content-Type: application/json');
                echo json_encode($ret);
                $size = ob_get_length();
                header("Content-Length: $size");
                ob_end_flush();
                flush();
                session_write_close();
                if (is_callable('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                if (is_callable('litespeed_finish_request')) {
                    litespeed_finish_request();
                }
                $id = FFMPEGUpload(array(
                    'filename'      => $ffmpeg_convert_video,
                    'video_thumb'   => $video_thumb,
                    'post_data'     => $post_data,
                    'trim_start'    => $reel_trim_start,
                    'trim_end'      => $reel_trim_end,
                    'overlay_text'  => $reel_text,
                    'texts_json'    => $reel_texts_json,
                    'overlay_audio' => $reel_audio_path,
                    'is_reel'       => $is_reel,
                    'text_x'        => $reel_text_x,
                    'text_y'        => $reel_text_y,
                    'stage_w'       => $reel_stage_w,
                    'stage_h'       => $reel_stage_h,
                    'reel_audio_start' => (isset($_POST['reel_audio_start']) && is_numeric($_POST['reel_audio_start'])) ? (float) $_POST['reel_audio_start'] : 0,
                    'reel_audio_duration' => (isset($_POST['reel_audio_duration']) && is_numeric($_POST['reel_audio_duration'])) ? (float) $_POST['reel_audio_duration'] : 0,
                    'reel_music_volume' => (isset($_POST['reel_music_volume']) && is_numeric($_POST['reel_music_volume'])) ? (float) $_POST['reel_music_volume'] : 1,
                    'reel_video_volume' => (isset($_POST['reel_video_volume']) && is_numeric($_POST['reel_video_volume'])) ? (float) $_POST['reel_video_volume'] : 1,
                ));
            } else {
                $id = Wo_RegisterPost($post_data);
            }
        } else {
            header("Content-type: application/json");
            echo json_encode(array(
                'status' => 400,
                'errors' => $errors,
                'invalid_file' => $invalid_file
            ));
            exit();
        }
        if (!empty($id)) {
            if ($is_reel == 1 && !empty($reel_linked_sound_id)) {
                Wo_ReelAudioAttachToPost($id, $reel_linked_sound_id);
            }
            if ($is_reel == 1) {
                $db->where('name','have_reels')->update(T_CONFIG,['value' => 1]);
                if (function_exists('Wo_RegisterUserAuditLog')) {
                    Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels', 'create', array(
                        'post_id' => (int) $id,
                        'meta' => array('source' => 'insert_new_post'),
                    ));
                }
            }
            Wo_CleanCache();
            Wo_UpdateUserDetails($wo['user'], true, false, false, true);
            if ($is_option == true) {
                foreach ($_POST['answer'] as $key => $value) {
                    $add_opition = Wo_AddOption($id, $value);
                }
            }
            if (isset($_FILES['postPhotos']['name'])) {
                if (count($_FILES['postPhotos']['name']) > 0) {
                    for ($i = 0; $i < count($_FILES['postPhotos']['name']); $i++) {
                        $fileInfo   = array(
                            'file' => $_FILES["postPhotos"]["tmp_name"][$i],
                            'name' => $_FILES['postPhotos']['name'][$i],
                            'size' => $_FILES["postPhotos"]["size"][$i],
                            'type' => $_FILES["postPhotos"]["type"][$i],
                            'types' => 'jpg,png,jpeg,gif'
                        );
                        $file       = Wo_ShareFile($fileInfo, 1);
                        $image_file = Wo_GetMedia($file['filename']);
                        if ($wo['config']['adult_images'] == 1 && !detect_safe_search($image_file) && $wo['config']['adult_images_action'] == 1) {
                            $blur = 1;
                        } elseif ($wo['config']['adult_images'] == 1 && detect_safe_search($image_file) == false && $wo['config']['adult_images_action'] == 0) {
                            $errors = $wo['lang']['adult_image_file'];
                            $errors     = $wo['lang']['adult_image_file'];
                            Wo_DeletePost($id);
                            @unlink($file['filename']);
                            Wo_DeleteFromToS3($file['filename']);
                            header("Content-type: application/json");
                            echo json_encode(array(
                                'status' => 400,
                                'errors' => $errors,
                                'invalid_file' => $invalid_file
                            ));
                            exit();
                        }
                        if (!empty($file)) {
                            $media_album                   = Wo_RegisterAlbumMedia($id, $file['filename']);
                            $post_data['multi_image']      = 0;
                            $post_data['multi_image_post'] = 1;
                            $post_data['album_name']       = '';
                            $post_data['postFile']         = $file['filename'];
                            $post_data['postFileName']     = $file['name'];
                            $post_data['active']           = $post_active;
                            $new_id                        = Wo_RegisterPost($post_data);
                            $media_album                   = Wo_RegisterAlbumMedia($new_id, $file['filename'], $id);
                        }
                    }
                }
            }
            if ($wo['config']['post_approval'] == 1 && !Wo_IsAdmin()) {
                $data = array(
                    'status' => 200,
                    'invalid_file' => 4,
                    'html' => ''
                );

                ob_end_clean();
                header("Content-Encoding: none");
                header("Connection: close");
                ignore_user_abort();
                ob_start();
                header('Content-Type: application/json');
                echo json_encode($data);
                $size = ob_get_length();
                header("Content-Length: $size");
                ob_end_flush();
                flush();
                session_write_close();
                if (is_callable('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                if (is_callable('litespeed_finish_request')) {
                    litespeed_finish_request();
                }

                if ($post_privacy == 6) {
                    $blur_url = $wo["userDefaultBlur"];
                    try {
                        if($video_thumb) {
                            $blur_url = blur_image($video_thumb);
                        }
                        if($mediaFilename && $not_video) {
                            $blur_url = blur_image($mediaFilename);
                        }
                    } catch (Exception $e) {}
                        
                    $db->where('post_id',$id)->update(T_POSTS,['blur_url' => $blur_url]);
                }
            } else {
                $wo['story'] = Wo_PostData($id);
                $html .= Wo_LoadPage('story/content');
                $data          = array(
                    'status' => 200,
                    'html' => $wo['story']['is_reel'] == 0  ? $html : "",
                    'invalid_file' => $invalid_file,
                    'post_count' => (!empty($wo['story']['publisher']['details']) ? $wo['story']['publisher']['details']['post_count'] : 0),
                    'mention' => array(),
                    'redirect_to' => $wo['story']['is_reel'] == 1 ?  'lightbox' : ""
                );
                $mention_regex = '/@([A-Za-z0-9_]+)/i';
                preg_match_all($mention_regex, $_POST['postText'], $matches);
                foreach ($matches[1] as $match) {
                    $match      = Wo_Secure($match);
                    $match_user = Wo_UserData(Wo_UserIdFromUsername($match));
                    if (isset($match_user['user_id'])) {
                        $data['mention'][] = $match_user['user_id'];
                    }
                }
                $data['send_notify'] = 'no';
                $data['post_id']     = $wo['story']['id'];
                if ($wo['config']['notify_new_post'] == 1) {
                    if (empty($wo['story']['page_id']) && empty($wo['story']['group_id']) && empty($wo['story']['event_id']) && $wo['story']['postPrivacy'] < 3) {
                        $data['send_notify'] = 'yes';
                    }
                }
                ob_end_clean();
                header("Content-Encoding: none");
                header("Connection: close");
                ignore_user_abort();
                ob_start();
                header('Content-Type: application/json');
                echo json_encode($data);
                $size = ob_get_length();
                header("Content-Length: $size");
                ob_end_flush();
                flush();
                session_write_close();
                if (is_callable('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                if (is_callable('litespeed_finish_request')) {
                    litespeed_finish_request();
                }
                if ($post_privacy == 6) {
                    $blur_url = $wo["userDefaultBlur"];
                    try {
                        if($video_thumb) {
                            $blur_url = blur_image($video_thumb);
                        }
                        if($mediaFilename && $not_video) {
                            $blur_url = blur_image($mediaFilename);
                        }
                    } catch (Exception $e) {}
                    $db->where('post_id',$id)->update(T_POSTS,['blur_url' => $blur_url]);
                }
                if ($wo['config']['notify_new_post'] == 1) {
                    if (empty($wo['story']['page_id']) && empty($wo['story']['group_id']) && empty($wo['story']['event_id']) && $wo['story']['postPrivacy'] < 3) {
                        $post_id = $wo['story']['id'];
                        $users   = Wo_GetFollowNotifyUsers($wo['user']['user_id']);
                        if (!empty($users)) {
                            foreach ($users as $key => $value) {
                                $notification_data_array = array(
                                    'recipient_id' => $value,
                                    'type' => 'new_post',
                                    'post_id' => $post_id,
                                    'url' => 'index.php?link1=post&id=' . $post_id
                                );
                                Wo_RegisterNotification($notification_data_array);
                            }
                        }
                    }
                }
                exit();
            }
        } else {
            if (empty($errors)) {
                $errors = str_replace('&#039;', "'", $wo['lang']['type_something_to_post']);
            }
            $data = array(
                'status' => 400,
                'invalid_file' => $invalid_file,
                'errors' => $errors,
            );
            if ($wo['config']['website_mode'] == 'askfm') {
                if (empty($_POST['postText'])) {
                    $errors       = $wo['lang']['question_can_not_empty'];
                    $invalid_file = false;
                }
                header("Content-type: application/json");
                echo json_encode(array(
                    'status' => 400,
                    'errors' => $errors,
                    'invalid_file' => $invalid_file
                ));
                exit();
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'send_notify' && Wo_CheckMainSession($hash_id) === true) {
        if (!empty($_POST['post_id']) && is_numeric($_POST['post_id']) && $_POST['post_id'] > 0) {
            ob_end_clean();
            header("Content-Encoding: none");
            header("Connection: close");
            ignore_user_abort();
            ob_start();
            header('Content-Type: application/json');
            echo json_encode(array(
                'status' => 200
            ));
            $size = ob_get_length();
            header("Content-Length: $size");
            ob_end_flush();
            flush();
            session_write_close();
            if (is_callable('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            if (is_callable('litespeed_finish_request')) {
                litespeed_finish_request();
            }
            $wo['story'] = $db->where('id', Wo_Secure($_POST['post_id']))->where('user_id', $wo['user']['id'])->getOne(T_POSTS);
            if ($wo['config']['notify_new_post'] == 1 && !empty($wo['story']->send_notify)) {
                if (empty($wo['story']->page_id) && empty($wo['story']->group_id) && empty($wo['story']->event_id) && $wo['story']->postPrivacy < 3) {
                    $post_id = $wo['story']->id;
                    $db->where('id', $post_id)->update(T_POSTS, array(
                        'send_notify' => ''
                    ));
                    $users = Wo_GetFollowNotifyUsers($wo['user']['user_id']);
                    if (!empty($users)) {
                        foreach ($users as $key => $value) {
                            $notification_data_array = array(
                                'recipient_id' => $value,
                                'type' => 'new_post',
                                'post_id' => $post_id,
                                'url' => 'index.php?link1=post&id=' . $post_id
                            );
                            Wo_RegisterNotification($notification_data_array);
                        }
                    }
                }
            }
        }
        $data = array(
            'status' => 200
        );
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_post' && Wo_CheckMainSession($hash_id) === true) {
        if (!empty($_GET['post_id'])) {
            $wo['story'] = $db->where('id', Wo_Secure($_GET['post_id']))->ArrayBuilder()->getOne(T_POSTS);
            $deleted = false;
            if (!empty($wo['story']['blog_id']) && $wo['story']['blog_id'] > 0) {
                if (Wo_DeleteMyBlog($wo['story']['blog_id'])) {
                    $deleted = true;
                }
            }else if (Wo_DeletePost($_GET['post_id']) === true) {
                $deleted = true;
            }
            if ($deleted == true) {
                if (!empty($wo['story'])) {
                    $text          = $wo['story']['postText'];
                    $hashtag_regex = '/(#\[([0-9]+)\])/i';
                    preg_match_all($hashtag_regex, $text, $matches);
                    $match_i = 0;
                    foreach ($matches[1] as $match) {
                        $hashkey = $matches[2][$match_i];
                        if (!empty($hashkey)) {
                            $db->where('id', $hashkey)->update(T_HASHTAGS, array(
                                'trend_use_num' => $db->dec(1)
                            ));
                        }
                        $match_i++;
                    }
                    if (!empty($wo['story']['is_reel']) && (int) $wo['story']['is_reel'] === 1
                        && function_exists('Wo_RegisterUserAuditLog')) {
                        Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels', 'delete', array(
                            'post_id' => (int) $wo['story']['id'],
                            'meta' => array(
                                'owner_id' => isset($wo['story']['user_id']) ? (int) $wo['story']['user_id'] : 0,
                            ),
                        ));
                    }
                }
                $wo['user_profile'] = Wo_UserData($wo['story']['user_id']);
                $user_data          = Wo_UpdateUserDetails($wo['story']['user_id'], true, false, true, true);
                Wo_CleanCache();
                $data = array(
                    'status' => 200,
                    'post_count' => $user_data['details']['post_count']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'report_comment' && Wo_CheckMainSession($hash_id) === true) {
        if (!empty($_GET['comment_id'])) {
            $post_data = array(
                'comment_id' => $_GET['comment_id']
            );
            if (Wo_ReportPost($post_data) == 'unreport') {
                $data = array(
                    'status' => 300,
                    'text' => $wo['lang']['comment_unreported']
                );
            } else {
                $data = array(
                    'status' => 200,
                    'text' => $wo['lang']['comment_reported']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'get_new_posts') {
        if (!empty($_GET['before_post_id']) && isset($_GET['user_id'])) {
            $html      = '';
            $postsData = array(
                'before_post_id' => $_GET['before_post_id'],
                'publisher_id' => $_GET['user_id'],
                'limit' => 20,
                'placement' => 'multi_image_post'
            );
            $posts     = Wo_GetPosts($postsData);
            foreach ($posts as $wo['story']) {
                if (!empty($_GET['api'])) {
                    echo Wo_LoadPage('story/api-posts');
                } else {
                    echo Wo_LoadPage('story/content');
                }
            }
        }
        exit();
    }
    if ($s == 'load_more_posts') {
        $html = '';
        if (!empty($_GET['filter_by_more']) && $_GET['filter_by_more'] == 'story' && isset($_GET['story_id']) && isset($_GET['user_id'])) {
            $args           = array();
            $args['offset'] = Wo_Secure($_GET['story_id']);
            if ($_GET['user_id'] > 0) {
                $args['user'] = Wo_Secure($_GET['user_id']);
            }
            foreach (Wo_GetStroies($args) as $wo['story']) {
                echo Wo_LoadPage('status/content');
            }
        } else if (!empty($_GET['filter_by_more']) && $_GET['filter_by_more'] == 'most_liked') {
            $most_liked_posts = Wo_GetPosts(array(
                'filter_by' => 'most_liked',
                'after_post_id' => Wo_Secure($_GET['after_post_id']),
                'placement' => 'multi_image_post'
            ));
            foreach ($most_liked_posts as $wo['story']) {
                if ($is_api == true) {
                    echo Wo_LoadPage('story/api-posts');
                } else {
                    echo sanitize_output(Wo_LoadPage('story/content'));
                }
            }
        } else if (!empty($_GET['filter_by_more']) && !empty($_GET['after_post_id'])) {
            $page_id  = 0;
            $group_id = 0;
            $user_id  = 0;
            $story_id = 0;
            $event_id = 0;
            $ad_id    = 0;
            if (!empty($_GET['page_id']) && $_GET['page_id'] > 0) {
                $page_id = Wo_Secure($_GET['page_id']);
            }
            if (!empty($_GET['group_id']) && $_GET['group_id'] > 0) {
                $group_id = Wo_Secure($_GET['group_id']);
            }
            if (!empty($_GET['user_id']) && $_GET['user_id'] > 0) {
                $user_id = Wo_Secure($_GET['user_id']);
            }
            if (!empty($_GET['event_id']) && $_GET['event_id'] > 0) {
                $event_id = Wo_Secure($_GET['event_id']);
            }
            if (isset($_GET['ad_id']) && is_numeric($_GET['ad_id']) && $_GET['ad_id'] > 0) {
                $ad_id = Wo_Secure($_GET['ad_id']);
            }
            if (isset($_GET['story_id']) && is_numeric($_GET['story_id']) && $_GET['story_id'] > 0) {
                $story_id = Wo_Secure($_GET['story_id']);
            }
            $postsData = array(
                'filter_by' => Wo_Secure($_GET['filter_by_more']),
                'limit' => 10,
                'publisher_id' => $user_id,
                'group_id' => $group_id,
                'page_id' => $page_id,
                'event_id' => $event_id,
                'after_post_id' => Wo_Secure($_GET['after_post_id']),
                'ad-id' => $ad_id,
                'story_id' => $story_id,
                'placement' => 'multi_image_post'
            );
            if (!$wo['loggedin']) {
                $postsData = array('filter_by' => 'all','publisher_id' => $user_id,'placement' => 'multi_image_post','after_post_id' => Wo_Secure($_GET['after_post_id']),'limit' => 10);
            }
            $get_posts = Wo_GetPosts($postsData);
            $is_api    = false;
            if (!empty($_GET['is_api'])) {
                $is_api = true;
            }
            if (!empty($_GET['posts_count']) && !empty($get_posts) && $is_api == false) {
                if ($_GET['posts_count'] > 9 && $_GET['posts_count'] < 15) {
                    echo Wo_GetAd('post_first', false);
                } else if ($_GET['posts_count'] > 20 && $_GET['posts_count'] < 28) {
                    echo Wo_GetAd('post_second', false);
                } else if ($_GET['posts_count'] > 29) {
                    echo Wo_GetAd('post_third', false);
                }
            }
            foreach ($get_posts as $wo['story']) {
                if ($is_api == true) {
                    echo Wo_LoadPage('story/api-posts');
                } else {
                    echo sanitize_output(Wo_LoadPage('story/content'));
                }
            }
        }
        exit();
    }
    if ($s == 'edit_post') {
        $_POST['text'] = trim($_POST['text']);
        if (!empty($_POST['post_id']) && is_numeric($_POST['post_id']) && (!empty($_POST['text']) || !empty($_FILES['images']))) {
            $post_id    = Wo_Secure($_POST['post_id']);
            $post       = $db->where('id', $post_id)->getOne(T_POSTS);
            $updatePost = '';
            if (!empty($post) && Wo_IsPostOnwer($post_id, $wo['user']['id'])) {
                $wo['no_mention'] = array();
                $mention_regex    = '/@\[([0-9]+)\]/i';
                preg_match_all($mention_regex, $post->postText, $matches);
                foreach ($matches[1] as $match) {
                    if (!empty($match)) {
                        $wo['no_mention'][] = $match;
                    }
                }
                if ($wo['config']['maxCharacters'] > 0) {
                    if ((mb_strlen($_POST['text']) - 10) > $wo['config']['maxCharacters']) {
                        header("Content-type: application/json");
                        echo json_encode($data);
                        exit();
                    }
                }
                $is_reel_caption = (!empty($post->is_reel) && (int) $post->is_reel === 1)
                    || (!empty($post->videoTitle) && empty($post->postText));
                if ($is_reel_caption && !empty($_POST['text'])) {
                    $reel_title = Wo_Secure($_POST['text'], 1);
                    $db->where('id', $post_id)->update(T_POSTS, array(
                        'videoTitle' => $reel_title
                    ));
                    $safe_title = htmlspecialchars($reel_title, ENT_QUOTES, 'UTF-8');
                    $updatePost = '<b data-translate-text="' . $post_id . '"> ' . $safe_title . '</b><br><span data-translate-text="' . $post_id . '"> </span>';
                } else {
                    $updatePost = Wo_UpdatePost(array(
                        'post_id' => $_POST['post_id'],
                        'text' => $_POST['text']
                    ));
                }
                // Optional contact CTAs: only persist valid formats (no checkboxes)
                $cta_whatsapp = '';
                $cta_email = '';
                $cta_phone = '';
                $show_cta_whatsapp = 0;
                $show_cta_email = 0;
                $show_cta_call = 0;
                if (!empty($_POST['post_cta_whatsapp'])) {
                    $wa_digits = preg_replace('/\D+/', '', $_POST['post_cta_whatsapp']);
                    if (strlen($wa_digits) >= 8 && strlen($wa_digits) <= 15) {
                        $cta_whatsapp = Wo_Secure($wa_digits);
                        $show_cta_whatsapp = 1;
                    }
                }
                if (!empty($_POST['post_cta_email']) && filter_var(trim($_POST['post_cta_email']), FILTER_VALIDATE_EMAIL)) {
                    $cta_email = Wo_Secure(trim($_POST['post_cta_email']));
                    $show_cta_email = 1;
                }
                if (!empty($_POST['post_cta_phone'])) {
                    $tel = preg_replace('/[^\d+]/', '', $_POST['post_cta_phone']);
                    $tel_digits = preg_replace('/\D+/', '', $tel);
                    if (strlen($tel_digits) >= 7 && strlen($tel_digits) <= 15) {
                        $cta_phone = Wo_Secure($tel);
                        $show_cta_call = 1;
                    }
                }
                $db->where('id', $post_id)->update(T_POSTS, array(
                    'post_whatsapp' => $cta_whatsapp,
                    'post_email' => $cta_email,
                    'post_phone' => $cta_phone,
                    'show_cta_whatsapp' => $show_cta_whatsapp,
                    'show_cta_email' => $show_cta_email,
                    'show_cta_call' => $show_cta_call
                ));
                if (!empty($_POST['text'])) {
                    $posts = $db->where('parent_id', $post_id)->get(T_ALBUMS_MEDIA);
                    if (!empty($posts)) {
                        foreach ($posts as $key => $value) {
                            Wo_UpdatePost(array(
                                'post_id' => $value->post_id,
                                'text' => $_POST['text']
                            ));
                        }
                    }
                }
                if (!empty($_POST['all_images']) && $_POST['all_images'] == 1) {
                    $image_count_ = $db->where('post_id', $post_id)->getValue(T_ALBUMS_MEDIA, 'COUNT(*)');
                    if ($image_count_ < 1 && !empty($post->postFile) && strpos($post->postFile, '_image') !== false) {
                        $explode2 = @end(explode('.', $post->postFile));
                        $explode3 = @explode('.', $post->postFile);
                        $media_2  = $explode3[0] . '_small.' . $explode2;
                        @unlink(trim($media_2));
                        Wo_DeleteFromToS3($media_2);
                        @unlink($post->postFile);
                        Wo_DeleteFromToS3($post->postFile);
                        $db->where('id', $post_id)->update(T_POSTS, array(
                            'multi_image' => '0',
                            'postFile' => '',
                            'multi_image_post' => 0
                        ));
                    } elseif ($image_count_ > 0) {
                        $query_two_2 = mysqli_query($sqlConnect, "SELECT * FROM " . T_ALBUMS_MEDIA . " WHERE `post_id` = '" . $post_id . "' ");
                        while ($fetched_data_s = mysqli_fetch_assoc($query_two_2)) {
                            $image_post = $db->where('parent_id', $post_id)->where('image', $fetched_data_s['image'])->get(T_ALBUMS_MEDIA);
                            if (!empty($image_post)) {
                                foreach ($image_post as $key => $value) {
                                    Wo_DeletePost($value->post_id);
                                }
                            }
                            $explode2 = @end(explode('.', $fetched_data_s['image']));
                            $explode3 = @explode('.', $fetched_data_s['image']);
                            $media_2  = $explode3[0] . '_small.' . $explode2;
                            @unlink(trim($media_2));
                            @unlink($fetched_data_s['image']);
                            $delete_from_s3 = Wo_DeleteFromToS3($media_2);
                            $delete_from_s3 = Wo_DeleteFromToS3($fetched_data_s['image']);
                            mysqli_query($sqlConnect, "DELETE FROM " . T_ALBUMS_MEDIA . " WHERE `id` = '" . $fetched_data_s['id'] . "' ");
                            $db->where('id', $post_id)->update(T_POSTS, array(
                                'multi_image' => '0',
                                'postFile' => '',
                                'multi_image_post' => 0
                            ));
                        }
                    }
                    $post           = $db->where('id', $post_id)->getOne(T_POSTS);
                    $data['reload'] = 'reload';
                }
                if (!empty($_FILES['images'])) {
                    if (isset($_FILES['images']['name'])) {
                        if (count($_FILES['images']['name']) > 0) {
                            for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                                $invalid_file = 0;
                                $fileInfo     = array(
                                    'file' => $_FILES["images"]["tmp_name"][$i],
                                    'name' => $_FILES['images']['name'][$i],
                                    'size' => $_FILES["images"]["size"][$i],
                                    'type' => $_FILES["images"]["type"][$i],
                                    'types' => 'jpg,png,jpeg,gif'
                                );
                                $file         = Wo_ShareFile($fileInfo, 1);
                                $image_file   = Wo_GetMedia($file['filename']);
                                if ($wo['config']['adult_images'] == 1 && !detect_safe_search($image_file) && $wo['config']['adult_images_action'] == 1) {
                                    $blur = 1;
                                } elseif ($wo['config']['adult_images'] == 1 && detect_safe_search($image_file) == false && $wo['config']['adult_images_action'] == 0) {
                                    $invalid_file = 3;
                                    $errors[]     = $error_icon . $wo['lang']['adult_image_file'];
                                    Wo_DeletePost($post_id);
                                    @unlink($file['filename']);
                                    Wo_DeleteFromToS3($file['filename']);
                                }
                                if (!empty($file) && $invalid_file == 0) {
                                    if (count($_FILES['images']['name']) == 1 && !empty($_POST['all_images']) && $_POST['all_images'] == 1) {
                                        $db->where('id', $post_id)->update(T_POSTS, array(
                                            'multi_image' => '0',
                                            'postFile' => $file['filename'],
                                            'postFileName' => $file['name'],
                                            'multi_image_post' => 0
                                        ));
                                    } else {
                                        $image_count = $db->where('post_id', $post_id)->getValue(T_ALBUMS_MEDIA, 'COUNT(*)');
                                        if (!empty($post->postFile) && $image_count < 1) {
                                            $post_data['multi_image']      = 0;
                                            $post_data['multi_image_post'] = 1;
                                            $post_data['album_name']       = '';
                                            $post_data['postFile']         = $post->postFile;
                                            $post_data['postFileName']     = $post->postFileName;
                                            $post_data['active']           = 1;
                                            $post_data['time']             = time();
                                            $new_id                        = Wo_RegisterPost($post_data);
                                            Wo_RegisterAlbumMedia($post_id, $post->postFile);
                                            $db->where('id', $post_id)->update(T_POSTS, array(
                                                'multi_image' => '1',
                                                'postFile' => '',
                                                'multi_image_post' => 0
                                            ));
                                            $post->postFile = '';
                                        }
                                        $post_data['multi_image']      = 0;
                                        $post_data['multi_image_post'] = 1;
                                        $post_data['album_name']       = '';
                                        $post_data['postFile']         = $file['filename'];
                                        $post_data['postFileName']     = $file['name'];
                                        $post_data['active']           = 1;
                                        $post_data['postPrivacy']      = 0;
                                        $post_data['time']             = time();
                                        $new_id                        = Wo_RegisterPost($post_data);
                                        $media_album                   = Wo_RegisterAlbumMedia($post_id, $file['filename']);
                                        $media_album                   = Wo_RegisterAlbumMedia($new_id, $file['filename'], $post_id);
                                    }
                                }
                            }
                        }
                    }
                    $data = array(
                        'status' => 200,
                        'html' => '',
                        'reload' => 'reload'
                    );
                } else {
                    $image_count = $db->where('post_id', $post_id)->getValue(T_ALBUMS_MEDIA, 'COUNT(*)');
                    if ($image_count == 1) {
                        $image = $db->where('post_id', $post_id)->getOne(T_ALBUMS_MEDIA);
                        $db->where('id', $post_id)->update(T_POSTS, array(
                            'multi_image' => '0',
                            'postFile' => $image->image,
                            'postFileName' => '',
                            'multi_image_post' => 0
                        ));
                    }
                }
            }
            if (!empty($updatePost)) {
                if (!empty($post)) {
                    $text          = $post->postText;
                    $hashtag_regex = '/(#\[([0-9]+)\])/i';
                    preg_match_all($hashtag_regex, $text, $matches);
                    $match_i = 0;
                    foreach ($matches[1] as $match) {
                        $hashkey = $matches[2][$match_i];
                        if (!empty($hashkey)) {
                            $db->where('id', $hashkey)->update(T_HASHTAGS, array(
                                'trend_use_num' => $db->dec(1)
                            ));
                        }
                        $match_i++;
                    }
                }
                Wo_CleanCache();
                $wo['story'] = Wo_PostData($post_id);
                $wo['cta_render_mode'] = 'stat';
                $cta_html = '';
                $cta_file = dirname(__DIR__) . '/themes/' . $wo['config']['theme'] . '/layout/story/includes/page-ctas.phtml';
                if (file_exists($cta_file)) {
                    ob_start();
                    include $cta_file;
                    $cta_html = ob_get_clean();
                }
                $data = array(
                    'status' => 200,
                    'html' => $updatePost,
                    'cta_html' => $cta_html
                );
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
                if (!empty($_FILES['images'])) {
                    $data['reload'] = 'reload';
                }
            }
        } elseif (!empty($_POST['post_id']) && is_numeric($_POST['post_id'])) {
            $post_id = Wo_Secure($_POST['post_id']);
            $post    = $db->where('id', $post_id)->getOne(T_POSTS);
            if (!empty($post) && Wo_IsPostOnwer($post_id, $wo['user']['id'])) {
                $image_count = $db->where('post_id', $post_id)->getValue(T_ALBUMS_MEDIA, 'COUNT(*)');
                if ($image_count == 1) {
                    $image = $db->where('post_id', $post_id)->getOne(T_ALBUMS_MEDIA);
                    $db->where('id', $post_id)->update(T_POSTS, array(
                        'multi_image' => '0',
                        'postFile' => $image->image,
                        'postFileName' => '',
                        'multi_image_post' => 0
                    ));
                    $data = array(
                        'status' => 200,
                        'html' => '',
                        'reload' => 'reload'
                    );
                }
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_post_image') {
        if (!empty($_POST['post_id'])) {
            $post_id     = Wo_Secure($_POST['post_id']);
            $post        = $db->where('id', $post_id)->getOne(T_POSTS);
            $image_count = $db->where('post_id', $post_id)->getValue(T_ALBUMS_MEDIA, 'COUNT(*)');
            if (!empty($post) && Wo_IsPostOnwer($post_id, $wo['user']['id'])) {
                if (!empty($_POST['image_id']) && is_numeric($_POST['image_id'])) {
                    $image_id = Wo_Secure($_POST['image_id']);
                    if ($image_count > 1) {
                        $query_two_2 = mysqli_query($sqlConnect, "SELECT * FROM " . T_ALBUMS_MEDIA . " WHERE `id` = '" . $image_id . "' AND `post_id` = '" . $post_id . "' ");
                        while ($fetched_data_s = mysqli_fetch_assoc($query_two_2)) {
                            $image_post = $db->where('parent_id', $post_id)->where('image', $fetched_data_s['image'])->getOne(T_ALBUMS_MEDIA);
                            if (!empty($image_post)) {
                                Wo_DeletePost($image_post->post_id);
                            }
                            $explode2 = @end(explode('.', $fetched_data_s['image']));
                            $explode3 = @explode('.', $fetched_data_s['image']);
                            $media_2  = $explode3[0] . '_small.' . $explode2;
                            @unlink(trim($media_2));
                            @unlink($fetched_data_s['image']);
                            $delete_from_s3 = Wo_DeleteFromToS3($media_2);
                            $delete_from_s3 = Wo_DeleteFromToS3($fetched_data_s['image']);
                            mysqli_query($sqlConnect, "DELETE FROM " . T_ALBUMS_MEDIA . " WHERE `id` = '" . $image_id . "' ");
                        }
                    }
                }
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == "update_post_privacy") {
        if (!empty($_GET['post_id']) && isset($_GET['privacy_type']) && Wo_CheckMainSession($hash_id) === true) {
            $updatePost = Wo_UpdatePostPrivacy(array(
                'post_id' => Wo_Secure($_GET['post_id']),
                'privacy_type' => Wo_Secure($_GET['privacy_type'])
            ));
            if (isset($updatePost)) {
                $data = array(
                    'status' => 200,
                    'privacy_type' => $updatePost
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_like') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            $like_result = Wo_AddLikes($_GET['post_id']);
            if ($like_result == 'unliked') {
                $data = array(
                    'status' => 300,
                    'likes' => Wo_CountLikes($_GET['post_id']),
                    'wonders' => Wo_CountWonders($_GET['post_id']),
                    'like_lang' => $wo['lang']['like']
                );
            } else {
                $data = array(
                    'status' => 200,
                    'likes' => Wo_CountLikes($_GET['post_id']),
                    'wonders' => Wo_CountWonders($_GET['post_id']),
                    'like_lang' => $wo['lang']['liked']
                );
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
            $data['dislike'] = 0;
            if ($wo['config']['second_post_button'] == 'dislike') {
                $data['dislike']              = 1;
                $data['default_lang_like']    = $wo['lang']['like'];
                $data['default_lang_dislike'] = $wo['lang']['dislike'];
            }
            if (function_exists('Wo_IsReelPostId') && Wo_IsReelPostId($_GET['post_id'])
                && function_exists('Wo_RegisterUserAuditLog')) {
                Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels',
                    ($like_result == 'unliked') ? 'unlike' : 'like',
                    array('post_id' => (int) $_GET['post_id'])
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_reaction') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_DeleteReactions($_GET['post_id'])) {
                $data = array(
                    'status' => 200,
                    'like_lang' => $wo['lang']['like'],
                    'reactions' => Wo_GetPostReactions($_GET['post_id'])
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_comment_reaction') {
        if (!empty($_GET['comment_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_DeleteCommentReactions($_GET['comment_id'])) {
                $data = array(
                    'status' => 200,
                    'reactions' => Wo_GetPostReactions($_GET['comment_id'], "comment")
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_replay_reaction') {
        if (!empty($_GET['replay_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_DeleteReplayReactions($_GET['replay_id'])) {
                $data = array(
                    'status' => 200,
                    'reactions' => Wo_GetPostReactions($_GET['replay_id'], "replay")
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_reaction') {
        if (!empty($_GET['post_id']) && !empty($_GET['reaction']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddReactions($_GET['post_id'], $_GET['reaction']) == 'reacted') {
                $data = array(
                    'status' => 200,
                    'reactions' => Wo_GetPostReactions($_GET['post_id']),
                    'like_lang' => $wo['lang']['liked']
                );
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
                if (function_exists('Wo_IsReelPostId') && Wo_IsReelPostId($_GET['post_id'])
                    && function_exists('Wo_RegisterUserAuditLog')) {
                    Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels', 'react', array(
                        'post_id' => (int) $_GET['post_id'],
                        'meta' => array('reaction' => (string) $_GET['reaction']),
                    ));
                }
            }
            $data['dislike'] = 0;
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_comment_reaction') {
        if (!empty($_GET['comment_id']) && !empty($_GET['reaction']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddCommentReactions($_GET['comment_id'], $_GET['reaction']) == 'reacted') {
                $data = array(
                    'status' => 200,
                    'reactions' => Wo_GetPostReactions($_GET['comment_id'], "comment"),
                    'like_lang' => $wo['lang']['liked']
                );
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
            $data['dislike'] = 0;
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_replay_reaction') {
        if (!empty($_GET['reply_id']) && !empty($_GET['reaction']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddReplayReactions($_GET['user_id'], $_GET['reply_id'], $_GET['reaction']) == 'reacted') {
                $data = array(
                    'status' => 200,
                    'reactions' => Wo_GetPostReactions($_GET['reply_id'], "replay"),
                    'like_lang' => $wo['lang']['liked']
                );
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
            $data['dislike'] = 0;
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_wonder') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddWonders($_GET['post_id']) == 'unwonder') {
                $data                = array(
                    'status' => 300,
                    'icon' => $wo['second_post_button_icon'],
                    'wonders' => Wo_CountWonders($_GET['post_id']),
                    'likes' => Wo_CountLikes($_GET['post_id'])
                );
                $data['wonder_lang'] = ($config['second_post_button'] == 'dislike') ? $wo['lang']['dislike'] : $wo['lang']['wonder'];
            } else {
                $data                = array(
                    'status' => 200,
                    'icon' => $wo['second_post_button_icon'],
                    'wonders' => Wo_CountWonders($_GET['post_id']),
                    'likes' => Wo_CountLikes($_GET['post_id'])
                );
                $data['wonder_lang'] = ($config['second_post_button'] == 'dislike') ? $wo['lang']['disliked'] : $wo['lang']['wondered'];
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
            $data['dislike'] = 0;
            if ($wo['config']['second_post_button'] == 'dislike') {
                $data['dislike']              = 1;
                $data['default_lang_like']    = $wo['lang']['like'];
                $data['default_lang_dislike'] = $wo['lang']['dislike'];
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_share') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            $share_result = Wo_AddShare($_GET['post_id']);
            if ($share_result == 'unshare') {
                $data = array(
                    'status' => 300,
                    'shares' => Wo_CountShares($_GET['post_id'])
                );
            } else {
                $data = array(
                    'status' => 200,
                    'shares' => Wo_CountShares($_GET['post_id'])
                );
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
            if (function_exists('Wo_IsReelPostId') && Wo_IsReelPostId($_GET['post_id'])
                && function_exists('Wo_RegisterUserAuditLog')) {
                Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels',
                    ($share_result == 'unshare') ? 'unshare' : 'share',
                    array('post_id' => (int) $_GET['post_id'])
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_comment') {
        if (!empty($_POST['post_id']) && isset($_POST['text'])) {
            $html    = '';
            $page_id = '';
            if (!empty($_POST['page_id'])) {
                $page_id = $_POST['page_id'];
            }
            $comment_image = '';
            if (!empty($_POST['comment_image'])) {
                if (isset($_SESSION['file']) && $_SESSION['file'] == $_POST['comment_image']) {
                    $comment_image = $_POST['comment_image'];
                    unset($_SESSION['file']);
                }
            }
            if (!empty($_POST['gif_url'])) {
                $comment_image = Wo_ImportImageFromUrl($_POST['gif_url']);
            }
            if (empty($comment_image) && empty($_POST['text']) && empty($_POST['audio-filename'])) {
                header("Content-type: application/json");
                echo json_encode($data);
                exit();
            }
            $text_comment = '';
            if (!empty($_POST['text']) && !ctype_space($_POST['text'])) {
                $text_comment = $_POST['text'];
            }
            $C_Data = array(
                'user_id' => Wo_Secure($wo['user']['user_id']),
                'page_id' => Wo_Secure($page_id),
                'post_id' => Wo_Secure($_POST['post_id']),
                'text' => Wo_Secure($_POST['text'],1),
                'c_file' => Wo_Secure($comment_image),
                'time' => time()
            );
            if (!empty($_POST['audio-filename']) && isset($_FILES["audio-blob"]["tmp_name"])) {
                $fileInfo         = array(
                    'file' => $_FILES["audio-blob"]["tmp_name"],
                    'name' => $_FILES['audio-blob']['name'],
                    'size' => $_FILES["audio-blob"]["size"],
                    'type' => $_FILES["audio-blob"]["type"],
                    'types' => 'mp3,wav'
                );
                $media            = Wo_ShareFile($fileInfo);
                $C_Data['record'] = $media['filename'];
            }
            $R_Comment     = Wo_RegisterPostComment($C_Data);
            $wo['comment'] = Wo_GetPostComment($R_Comment);
            $wo['story']   = Wo_PostData($_POST['post_id']);
            if (!empty($wo['comment'])) {
                if (!empty($wo['story']['is_reel']) && (int) $wo['story']['is_reel'] === 1
                    && function_exists('Wo_RegisterUserAuditLog')) {
                    Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels', 'comment', array(
                        'post_id' => (int) $_POST['post_id'],
                        'ref_id' => (int) $R_Comment,
                        'meta' => array('has_text' => !empty($text_comment) ? 1 : 0),
                    ));
                }
                $html          = Wo_LoadPage('comment/content');
                $data          = array(
                    'status' => 200,
                    'html' => $html,
                    'comments_num' => Wo_CountPostComment($_POST['post_id']),
                    'mention' => array()
                );
                $mention_regex = '/@([A-Za-z0-9_]+)/i';
                preg_match_all($mention_regex, $_POST['text'], $matches);
                foreach ($matches[1] as $match) {
                    $match      = Wo_Secure($match);
                    $match_user = Wo_UserData(Wo_UserIdFromUsername($match));
                    if (isset($match_user['user_id'])) {
                        $data['mention'][] = $match_user['user_id'];
                    }
                }
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_post_record') {
        $data = array(
            'status' => 500,
            "url" => null
        );
        if (!empty($_POST['audio-filename']) && isset($_FILES["audio-blob"]["tmp_name"])) {
            $fileInfo       = array(
                'file' => $_FILES["audio-blob"]["tmp_name"],
                'name' => $_FILES['audio-blob']['name'],
                'size' => $_FILES["audio-blob"]["size"],
                'type' => $_FILES["audio-blob"]["type"],
                'types' => 'mp3,wav'
            );
            $media          = Wo_ShareFile($fileInfo);
            $data['url']    = $media['filename'];
            $data['status'] = 200;
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_reply') {
        if (!empty($_POST['comment_id']) && isset($_POST['text']) && Wo_CheckMainSession($hash_id) === true) {
            $html    = '';
            $page_id = '';
            if (!empty($_POST['page_id'])) {
                $page_id = $_POST['page_id'];
            }
            $comment_image = '';
            if (!empty($_POST['comment_image'])) {
                if (isset($_SESSION['file']) && $_SESSION['file'] == $_POST['comment_image']) {
                    $comment_image = $_POST['comment_image'];
                    unset($_SESSION['file']);
                }
            }
            if (!empty($_POST['gif_url'])) {
                $comment_image = Wo_ImportImageFromUrl($_POST['gif_url']);
            }
            $C_Data      = array(
                'user_id' => Wo_Secure($wo['user']['user_id']),
                'page_id' => Wo_Secure($page_id),
                'comment_id' => Wo_Secure($_POST['comment_id']),
                'text' => Wo_Secure($_POST['text'],1),
                'c_file' => Wo_Secure($comment_image),
                'time' => time()
            );
            $R_Comment   = Wo_RegisterCommentReply($C_Data);
            $wo['reply'] = Wo_GetCommentReply($R_Comment);
            if (!empty($wo['reply'])) {
                $html          = Wo_LoadPage('comment/replies-content');
                $data          = array(
                    'status' => 200,
                    'html' => $html,
                    'replies_num' => Wo_CountCommentReplies($_POST['comment_id']),
                    'mention' => array()
                );
                $mention_regex = '/@([A-Za-z0-9_]+)/i';
                preg_match_all($mention_regex, $_POST['text'], $matches);
                foreach ($matches[1] as $match) {
                    $match      = Wo_Secure($match);
                    $match_user = Wo_UserData(Wo_UserIdFromUsername($match));
                    if (isset($match_user['user_id'])) {
                        $data['mention'][] = $match_user['user_id'];
                    }
                }
                if (Wo_CanSenEmails()) {
                    $data['can_send'] = 1;
                }
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'update-reply') {
        if (!empty($_POST['id']) && !empty($_POST['text']) && Wo_CheckMainSession($hash_id) === true) {
            $id           = Wo_Secure($_POST['id']);
            $data         = array(
                'status' => 304
            );
            $update_datau = array(
                'text' => Wo_Secure($_POST['text'],1)
            );
            if (Wo_UpdateCommentReply($id, $update_datau)) {
                $reply = Wo_GetCommentReply($id);
                $data  = array(
                    'status' => 200,
                    'text' => $reply['text'],
                    'orginal' => $reply['Orginaltext']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_comment') {
        if (!empty($_GET['comment_id']) && Wo_CheckMainSession($hash_id) === true) {
            Wo_RunInBackground(array(
                'status' => 200
            ));
            $query = mysqli_query($sqlConnect, "SELECT `post_id`, `user_id` FROM `" . T_COMMENTS . "` WHERE `id` = " . $_GET['comment_id']);
            if (mysqli_num_rows($query) > 0) {
                $fetched_data = mysqli_fetch_assoc($query);
                $post_id      = $fetched_data['post_id'];
                $user_id      = $fetched_data['user_id'];
            }
            $DeleteComment = Wo_DeletePostComment($_GET['comment_id']);
            if ($DeleteComment === true) {
                $data = array(
                    'status' => 200
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'delete_comment_reply') {
        if (!empty($_GET['reply_id']) && Wo_CheckMainSession($hash_id) === true) {
            $DeleteComment = Wo_DeletePostReplyComment($_GET['reply_id']);
            if ($DeleteComment === true) {
                $data = array(
                    'status' => 200
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'load_more_post_comments') {
        if (!empty($_GET['post_id'])) {
            $html        = '';
            $wo['story'] = Wo_PostData($_GET['post_id']);
            $offset      = 0;
            if (!empty($_GET['comment_id']) && is_numeric($_GET['comment_id']) && $_GET['comment_id'] > 0) {
                $offset = Wo_Secure($_GET['comment_id']);
            }
            $comments = Wo_GetPostComments($_GET['post_id'], 50, $offset);
            foreach ($comments as $wo['comment']) {
                $html .= Wo_LoadPage('comment/content');
            }
            $no_more = 0;
            if (count($comments) < 50) {
                $no_more = 1;
            }
            $data = array(
                'status' => 200,
                'html' => $html,
                'no_more' => $no_more
            );
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'load_more_comments') {
        if (!empty($_GET['post_id'])) {
            $html        = '';
            $wo['story'] = Wo_PostData($_GET['post_id']);
            foreach (Wo_GetPostComments($_GET['post_id'], Wo_CountPostComment($_GET['post_id'])) as $wo['comment']) {
                $html .= Wo_LoadPage('comment/content');
            }
            $data = array(
                'status' => 200,
                'html' => $html
            );
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'load_more_comments_sort') {
        if (!empty($_GET['post_id'])) {
            $html        = '';
            $wo['story'] = Wo_PostData($_GET['post_id']);
            if (!empty($wo['story'])) {
                foreach (Wo_GetPostCommentsSort($_GET['post_id'], Wo_CountPostComment($_GET['post_id']), $_GET['type']) as $wo['comment']) {
                    $html .= Wo_LoadPage('comment/content');
                }
            }
            $data = array(
                'status' => 200,
                'html' => $html
            );
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'load_more_replies') {
        if (!empty($_GET['comment_id'])) {
            $html = '';
            foreach (Wo_GetCommentReplies($_GET['comment_id'], Wo_CountCommentReplies($_GET['comment_id'])) as $wo['reply']) {
                $html .= Wo_LoadPage('comment/replies-content');
            }
            $data = array(
                'status' => 200,
                'html' => $html
            );
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'edit_comment') {
        if (!empty($_POST['comment_id']) && !empty($_POST['text']) && Wo_CheckMainSession($hash_id) === true) {
            $updateComment = Wo_UpdateComment(array(
                'comment_id' => $_POST['comment_id'],
                'text' => $_POST['text']
            ));
            if (!empty($updateComment)) {
                $data = array(
                    'status' => 200,
                    'html' => $updateComment
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_comment_like') {
        if (!empty($_POST['comment_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddCommentLikes($_POST['comment_id'], $_POST['comment_text']) == 'unliked') {
                $data = array(
                    'status' => 300,
                    'likes' => Wo_CountCommentLikes($_POST['comment_id'])
                );
            } else {
                $data = array(
                    'status' => 200,
                    'likes' => Wo_CountCommentLikes($_POST['comment_id'])
                );
            }
            $data['dislike'] = 0;
            if ($wo['config']['second_post_button'] == 'dislike') {
                $data['dislike']   = 1;
                $data['wonders_c'] = Wo_CountCommentWonders($_POST['comment_id']);
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_comment_wonder') {
        if (!empty($_POST['comment_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddCommentWonders($_POST['comment_id'], $_POST['comment_text']) == 'unwonder') {
                $data = array(
                    'status' => 300,
                    'icon' => $wo['second_post_button_icon'],
                    'wonders' => Wo_CountCommentWonders($_POST['comment_id'])
                );
            } else {
                $data = array(
                    'status' => 200,
                    'icon' => $wo['second_post_button_icon'],
                    'wonders' => Wo_CountCommentWonders($_POST['comment_id'])
                );
            }
            $data['dislike'] = 0;
            if ($wo['config']['second_post_button'] == 'dislike') {
                $data['dislike'] = 1;
                $data['likes_c'] = Wo_CountCommentLikes($_POST['comment_id']);
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_comment_reply_like') {
        if (!empty($_POST['reply_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddCommentReplyLikes($_POST['reply_id'], $_POST['comment_text']) == 'unliked') {
                $data = array(
                    'status' => 300,
                    'likes' => Wo_CountCommentReplyLikes($_POST['reply_id'])
                );
            } else {
                $data = array(
                    'status' => 200,
                    'likes' => Wo_CountCommentReplyLikes($_POST['reply_id'])
                );
            }
            $data['dislike'] = 0;
            if ($wo['config']['second_post_button'] == 'dislike') {
                $data['dislike']   = 1;
                $data['wonders_r'] = Wo_CountCommentReplyWonders($_POST['reply_id']);
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'register_comment_reply_wonder') {
        if (!empty($_POST['reply_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_AddCommentReplyWonders($_POST['reply_id'], $_POST['comment_text']) == 'unwonder') {
                $data = array(
                    'status' => 300,
                    'icon' => $wo['second_post_button_icon'],
                    'wonders' => Wo_CountCommentReplyWonders($_POST['reply_id'])
                );
            } else {
                $data = array(
                    'status' => 200,
                    'icon' => $wo['second_post_button_icon'],
                    'wonders' => Wo_CountCommentReplyWonders($_POST['reply_id'])
                );
            }
            $data['dislike'] = 0;
            if ($wo['config']['second_post_button'] == 'dislike') {
                $data['dislike'] = 1;
                $data['likes_r'] = Wo_CountCommentReplyLikes($_POST['reply_id']);
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'save_post') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            $post_data = array(
                'post_id' => $_GET['post_id']
            );
            if (Wo_SavePosts($post_data) == 'unsaved') {
                $data = array(
                    'status' => 300,
                    'text' => $wo['lang']['save_post'],
                    'des' => $wo['lang']['save_post_tx']
                );
            } else {
                $data = array(
                    'status' => 200,
                    'text' => $wo['lang']['unsave_post'],
                    'des' => $wo['lang']['unsave_post_tx']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'disable_comment') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            $type = 1;
            if (isset($_GET['type'])) {
                $types_array = array(
                    '0',
                    '1'
                );
                if (in_array($_GET['type'], $types_array)) {
                    $type = $_GET['type'];
                }
            }
            if (Wo_IsPostOnwer($_GET['post_id'], $wo['user']['user_id'])) {
                if ($type == 0) {
                    $db->where('id', Wo_Secure($_GET['post_id']))->update(T_POSTS, array(
                        'comments_status' => 1
                    ));
                    $data = array(
                        'status' => 300,
                        'text' => $wo['lang']['disable_comments']
                    );
                } else if ($type == 1) {
                    $db->where('id', Wo_Secure($_GET['post_id']))->update(T_POSTS, array(
                        'comments_status' => 0
                    ));
                    $data = array(
                        'status' => 200,
                        'text' => $wo['lang']['enable_comments']
                    );
                }
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'pin_post') {
        if (!empty($_GET['post_id']) && Wo_CheckMainSession($hash_id) === true) {
            $type = 'profile';
            $id   = 0;
            if (!empty($_GET['type'])) {
                $types_array = array(
                    'profile',
                    'page',
                    'group',
                    'event'
                );
                if (in_array($_GET['type'], $types_array)) {
                    $type = $_GET['type'];
                }
            }
            if (!empty($_GET['id']) && is_numeric($_GET['id'])) {
                $id = $_GET['id'];
            }
            if (Wo_PinPost($_GET['post_id'], $type, $id) == 'unpin') {
                $data = array(
                    'status' => 300,
                    'text' => $wo['lang']['pin_post']
                );
            } else {
                $data = array(
                    'status' => 200,
                    'text' => $wo['lang']['unpin_post']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'boost_post') {
        if (!empty($_GET['post_id']) && $wo['config']['pro'] == 1 && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_BoostPost($_GET['post_id']) == 'unboosted') {
                $data = array(
                    'status' => 300,
                    'text' => $wo['lang']['boost_post']
                );
            } else {
                $data = array(
                    'status' => 200,
                    'text' => $wo['lang']['unboost_post']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'mark_as_sold_post') {
        if (!empty($_GET['post_id']) && !empty($_GET['product_id']) && Wo_CheckMainSession($hash_id) === true) {
            if (Wo_MarkPostAsSold($_GET['post_id'], $_GET['product_id'])) {
                $data = array(
                    'status' => 200,
                    'text' => $wo['lang']['sold']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'report_post') {
        if (!empty($_GET['post_id'])) {
            $post_data = array(
                'post_id' => $_GET['post_id']
            );
            if (Wo_ReportPost($post_data) == 'unreport') {
                $data = array(
                    'status' => 300,
                    'text' => $wo['lang']['report_post']
                );
            } else {
                $data = array(
                    'status' => 200,
                    'text' => $wo['lang']['unreport_post']
                );
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'get_post_reacted') {
        if (!empty($_GET['post_id']) && !empty($_GET['col'])) {
            $data = array(
                'status' => 200,
                'html' => '',
                'title' => $wo['lang']['users_reacted_post']
            );
            if (!empty($_GET['type']) && !empty($wo['reactions_types'][$_GET['type']]) && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                $reactedUsers = Wo_GetPostReactionUsers($_GET['post_id'], $_GET['type'], 20, Wo_Secure($_GET['offset']), Wo_Secure($_GET['col']));
            } else {
                $reactedUsers = Wo_GetPostReactionUsers($_GET['post_id'], $_GET['type'], 20, 0, Wo_Secure($_GET['col']));
            }
            $post_info = array();
            if ($_GET['col'] == 'post') {
                $post_info = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_POSTS);
            } elseif ($_GET['col'] == 'comment') {
                $comment = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_COMMENTS);
                if (!empty($comment->post_id)) {
                    $post_info = $db->where('id', $comment->post_id)->getOne(T_POSTS);
                }
            } elseif ($_GET['col'] == 'replay') {
                $comment = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_COMMENTS_REPLIES);
                if (!empty($comment->comment_id)) {
                    $comment = $db->where('id', $comment->comment_id)->getOne(T_COMMENTS);
                    if (!empty($comment->post_id)) {
                        $post_info = $db->where('id', $comment->post_id)->getOne(T_POSTS);
                    }
                }
            }
            if (count($reactedUsers) > 0) {
                foreach ($reactedUsers as $wo['WondredLikedusers']) {
                    $wo['WondredLikedusers']['page_info'] = array();
                    if (!empty($post_info) && !empty($post_info->page_id)) {
                        $wo['WondredLikedusers']['page_info'] = Wo_PageData($post_info->page_id);
                    }
                    if (!empty($wo['WondredLikedusers']['page_info']) && !empty($post_info) && $post_info->page_id > 0 && $wo['WondredLikedusers']['page_info']['user_id'] == $wo['WondredLikedusers']['user_id']) {
                        $data['html'] .= Wo_LoadPage('story/page-post-likes');
                    } else {
                        $wo['WondredLikedusers']['anonymous'] = false;
                        if ($wo['config']['shout_box_system'] == 1 && !empty($post_info) && $post_info->postPrivacy == 4 && $wo['WondredLikedusers']['user_id'] == $post_info->user_id) {
                            $wo['WondredLikedusers']['anonymous'] = true;
                        }
                        $data['html'] .= Wo_LoadPage('story/post-likes-wonders');
                    }
                }
            } else {
                $data['message'] = $wo['lang']['no_reactions'];
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'get_post_likes') {
        if (!empty($_GET['post_id']) && !empty($_GET['table'])) {
            $data = array(
                'status' => 200,
                'html' => '',
                'title' => TextForMode('users_liked_post')
            );
            if ($_GET['table'] == 'post') {
                if (!empty($_GET['type']) && $_GET['type'] == 'like' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                    $likedUsers = Wo_GetPostLikes($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
                } else {
                    $likedUsers = Wo_GetPostLikes($_GET['post_id']);
                }
            } elseif ($_GET['table'] == 'comment') {
                if (!empty($_GET['type']) && $_GET['type'] == 'like' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                    $likedUsers = Wo_GetPostCommentLikes($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
                } else {
                    $likedUsers = Wo_GetPostCommentLikes($_GET['post_id']);
                }
                $data['title'] = TextForMode('users_liked_comment');
            } elseif ($_GET['table'] == 'reply') {
                if (!empty($_GET['type']) && $_GET['type'] == 'like' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                    $likedUsers = Wo_GetPostCommentReplyLikes($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
                } else {
                    $likedUsers = Wo_GetPostCommentReplyLikes($_GET['post_id']);
                }
                $data['title'] = $wo['lang']['users_liked_comment'];
            }
            if (count($likedUsers) > 0) {
                $post_info = array();
                if ($_GET['table'] == 'post') {
                    $post_info = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_POSTS);
                } elseif ($_GET['table'] == 'comment') {
                    $comment = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_COMMENTS);
                    if (!empty($comment->post_id)) {
                        $post_info = $db->where('id', $comment->post_id)->getOne(T_POSTS);
                    }
                } elseif ($_GET['table'] == 'reply') {
                    $comment = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_COMMENTS_REPLIES);
                    if (!empty($comment->comment_id)) {
                        $comment = $db->where('id', $comment->comment_id)->getOne(T_COMMENTS);
                        if (!empty($comment->post_id)) {
                            $post_info = $db->where('id', $comment->post_id)->getOne(T_POSTS);
                        }
                    }
                }
                foreach ($likedUsers as $wo['WondredLikedusers']) {
                    $wo['WondredLikedusers']['anonymous'] = false;
                    $wo['WondredLikedusers']['page_info'] = array();
                    if (!empty($post_info) && !empty($post_info->page_id)) {
                        $wo['WondredLikedusers']['page_info'] = Wo_PageData($post_info->page_id);
                    }
                    if (!empty($wo['WondredLikedusers']['page_info']) && !empty($post_info) && $post_info->page_id > 0 && $wo['WondredLikedusers']['page_info']['user_id'] == $wo['WondredLikedusers']['user_id']) {
                        $data['html'] .= Wo_LoadPage('story/page-post-likes');
                    } else {
                        $wo['WondredLikedusers']['anonymous'] = false;
                        if ($wo['config']['shout_box_system'] == 1 && !empty($post_info) && $post_info->postPrivacy == 4 && $wo['WondredLikedusers']['user_id'] == $post_info->user_id) {
                            $wo['WondredLikedusers']['anonymous'] = true;
                        }
                        $data['html'] .= Wo_LoadPage('story/post-likes-wonders');
                    }
                }
            } else {
                $data['message'] = $wo['lang']['no_likes'];
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'get_post_shared') {
        if (!empty($_GET['post_id'])) {
            $data = array(
                'status' => 200,
                'html' => '',
                'title' => TextForMode('users_shared_post')
            );
            if (!empty($_GET['type']) && $_GET['type'] == 'share' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                $sharedUsers = Wo_GetPostShared($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
            } else {
                $sharedUsers = Wo_GetPostShared($_GET['post_id']);
            }
            if (count($sharedUsers) > 0) {
                foreach ($sharedUsers as $wo['WondredLikedusers']) {
                    $data['html'] .= Wo_LoadPage('story/post-likes-wonders');
                }
            } else {
                $data['message'] = $wo['lang']['no_shared'];
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'get_post_wonders') {
        if (!empty($_GET['post_id']) && !empty($_GET['table'])) {
            $data = array(
                'status' => 200,
                'html' => '',
                'title' => $wo['lang']['users_wondered_post']
            );
            if ($_GET['table'] == 'post') {
                if (!empty($_GET['type']) && $_GET['type'] == 'wonder' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                    $WonderedUsers = Wo_GetPostWonders($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
                } else {
                    $WonderedUsers = Wo_GetPostWonders($_GET['post_id']);
                }
            } elseif ($_GET['table'] == 'comment') {
                if (!empty($_GET['type']) && $_GET['type'] == 'wonder' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                    $WonderedUsers = Wo_GetPostCommentWonders($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
                } else {
                    $WonderedUsers = Wo_GetPostCommentWonders($_GET['post_id']);
                }
                $data['title'] = $wo['lang']['users_wondered_comment'];
            } elseif ($_GET['table'] == 'reply') {
                if (!empty($_GET['type']) && $_GET['type'] == 'wonder' && !empty($_GET['offset']) && is_numeric($_GET['offset']) && $_GET['offset'] > 0) {
                    $WonderedUsers = Wo_GetPostCommentReplyWonders($_GET['post_id'], 20, Wo_Secure($_GET['offset']));
                } else {
                    $WonderedUsers = Wo_GetPostCommentReplyWonders($_GET['post_id']);
                }
                $data['title'] = $wo['lang']['users_wondered_comment'];
            }
            if (count($WonderedUsers) > 0) {
                $post_info = array();
                if ($_GET['table'] == 'post') {
                    $post_info = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_POSTS);
                } elseif ($_GET['table'] == 'comment') {
                    $comment = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_COMMENTS);
                    if (!empty($comment->post_id)) {
                        $post_info = $db->where('id', $comment->post_id)->getOne(T_POSTS);
                    }
                } elseif ($_GET['table'] == 'reply') {
                    $comment = $db->where('id', Wo_Secure($_GET['post_id']))->getOne(T_COMMENTS_REPLIES);
                    if (!empty($comment->comment_id)) {
                        $comment = $db->where('id', $comment->comment_id)->getOne(T_COMMENTS);
                        if (!empty($comment->post_id)) {
                            $post_info = $db->where('id', $comment->post_id)->getOne(T_POSTS);
                        }
                    }
                }
                foreach ($WonderedUsers as $wo['WondredLikedusers']) {
                    $wo['WondredLikedusers']['page_info'] = array();
                    if (!empty($post_info) && !empty($post_info->page_id)) {
                        $wo['WondredLikedusers']['page_info'] = Wo_PageData($post_info->page_id);
                    }
                    if (!empty($wo['WondredLikedusers']['page_info']) && !empty($post_info) && $post_info->page_id > 0 && $wo['WondredLikedusers']['page_info']['user_id'] == $wo['WondredLikedusers']['user_id']) {
                        $data['html'] .= Wo_LoadPage('story/page-post-likes');
                    } else {
                        $data['html'] .= Wo_LoadPage('story/post-likes-wonders');
                    }
                }
            } else {
                $data['message'] = ($config['second_post_button'] == 'dislike') ? $wo['lang']['no_dislikes'] : $wo['lang']['no_wonders'];
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'filter_posts') {
        if (!empty($_GET['filter_by']) && isset($_GET['id'])) {
            $html    = '';
            $options = array(
                'filter_by' => Wo_Secure($_GET['filter_by']),
                'placement' => 'multi_image_post'
            );
            if (!empty($_GET['type'])) {
                if ($_GET['type'] == 'page') {
                    $options['page_id'] = $_GET['id'];
                } else if ($_GET['type'] == 'profile') {
                    $options['publisher_id'] = $_GET['id'];
                } else if ($_GET['type'] == 'group') {
                    $options['group_id'] = $_GET['id'];
                } else if ($_GET['type'] == 'event') {
                    $options['event_id'] = $_GET['id'];
                }
            }
            $stories = Wo_GetPosts($options);
            if (count($stories) > 0) {
                foreach ($stories as $wo['story']) {
                    $html .= Wo_LoadPage('story/content');
                }
            } else {
                $html .= Wo_LoadPage('story/filter-no-stories-found');
            }
            $loadMoreText = '<i class="fa fa-chevron-circle-down progress-icon" data-icon="chevron-circle-down"></i> ' . $wo['lang']['load_more_posts'];
            if (empty($stories)) {
                $loadMoreText = $wo['lang']['no_more_posts'];
            }
            $data = array(
                'status' => 200,
                'html' => $html,
                'text' => $loadMoreText
            );
        }
        echo $html;
        exit();
    }
    if ($s == 'add-video-view' && isset($_GET['post_id']) && is_numeric($_GET['post_id'])) {
        $post_id    = Wo_Secure($_GET['post_id']);
        $data       = array(
            'status' => 300
        );
        $post_views = Wo_AddPostVideoView($post_id);
        if ($post_views && is_numeric($post_views)) {
            $data['status'] = 200;
            $data['views']  = $post_views;
            if (!empty($wo['loggedin']) && $wo['loggedin'] == true
                && function_exists('Wo_IsReelPostId') && Wo_IsReelPostId($post_id)
                && function_exists('Wo_RegisterUserAuditReelView')) {
                Wo_RegisterUserAuditReelView((int) $wo['user']['user_id'], (int) $post_id);
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'hide_post' && isset($_GET['post']) && is_numeric($_GET['post'])) {
        $data    = array(
            'status' => 304
        );
        $post_id = Wo_Secure($_GET['post']);
        if (Wo_HidePost($post_id)) {
            $data['status'] = 200;
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'share-post' && isset($_GET['id']) && is_numeric($_GET['id']) && isset($_GET['usr']) && is_numeric($_GET['usr'])) {
        $data    = array(
            'status' => 304
        );
        $post_id = Wo_Secure($_GET['id']);
        $owner   = Wo_Secure($_GET['usr']);
        if (Wo_SharePost($post_id, $owner)) {
            $data['status'] = 200;
            if (function_exists('Wo_IsReelPostId') && Wo_IsReelPostId($post_id)
                && function_exists('Wo_RegisterUserAuditLog')) {
                Wo_RegisterUserAuditLog((int) $wo['user']['user_id'], 'reels', 'share', array(
                    'post_id' => (int) $post_id,
                    'meta' => array('owner' => (int) $owner, 'via' => 'share-post'),
                ));
            }
        }
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
    if ($s == 'processing_video' && isset($_GET['post_id']) && !empty($_GET['post_id']) && is_numeric($_GET['post_id'])) {
        $data    = array(
            'status' => 200
        );
        $post_id = Wo_Secure($_GET['post_id']);
        $db->where('id', $post_id)->where('user_id', $wo['user']['id'])->update(T_POSTS, array(
            'processing' => 0
        ));
        header("Content-type: application/json");
        echo json_encode($data);
        exit();
    }
}
