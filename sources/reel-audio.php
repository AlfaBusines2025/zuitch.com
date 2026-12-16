<?php
$id = !empty($_GET['id']) ? (int) $_GET['id'] : 0;
$sound = function_exists('Wo_ReelSoundById') ? Wo_ReelSoundById($id) : array();
if (empty($sound['id'])) {
    header('Location: ' . $wo['config']['site_url']);
    exit();
}

$wo['reel_sound'] = $sound;
$wo['reel_sound_credit'] = function_exists('Wo_ReelSoundCredit') ? Wo_ReelSoundCredit($sound) : array('name' => '', 'url' => '');
$wo['reel_sound_posts'] = function_exists('Wo_ReelSoundTopPosts') ? Wo_ReelSoundTopPosts($sound['id'], 30) : array();
$wo['reel_sound_can_use'] = function_exists('Wo_CanUseReelAudio') && Wo_CanUseReelAudio();
$wo['description'] = $sound['title'];
$wo['keywords'] = $wo['config']['siteKeywords'];
$wo['title'] = $sound['title'];
$wo['page'] = 'reel-audio';
$wo['content'] = Wo_LoadPage('reels/audio');
