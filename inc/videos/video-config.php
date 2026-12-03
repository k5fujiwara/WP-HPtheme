<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 自分のYouTubeチャンネル連携（動画で学ぶ）の設定値。
 * チャンネルを変えるときはここだけを書き換える。
 */
function mytheme_videos_config(): array {
    return [
        'channel_id'   => 'UCneL0l9RfNdLdBJXvc0UZYQ',
        'channel_name' => '塾講師K5の学習準備室',
        'channel_url'  => 'https://www.youtube.com/@k5.fujisawa',
        'feed_url'     => 'https://www.youtube.com/feeds/videos.xml?channel_id=UCneL0l9RfNdLdBJXvc0UZYQ',
        'page_slug'    => 'videos',
        'per_page'     => 12,
        'front_count'  => 3,
    ];
}

function mytheme_videos_config_value(string $key) {
    $config = mytheme_videos_config();
    return $config[$key] ?? '';
}

function mytheme_videos_is_valid_id($video_id): bool {
    return is_string($video_id) && (bool) preg_match('/^[A-Za-z0-9_-]{11}$/', $video_id);
}

function mytheme_videos_watch_url(string $video_id, string $type = 'unknown'): string {
    if ( ! mytheme_videos_is_valid_id($video_id) ) return '';
    return $type === 'standard'
        ? 'https://www.youtube.com/watch?v=' . $video_id
        : 'https://www.youtube.com/shorts/' . $video_id;
}

/**
 * Shorts のサムネイルは 16:9 の中央に縦長フレームが入っているため、
 * 中央を 9:16 で切り抜けば文字を欠かさず表示できる。
 */
function mytheme_videos_display_thumbnail_url(string $video_id): string {
    return mytheme_videos_is_valid_id($video_id) ? 'https://i.ytimg.com/vi/' . $video_id . '/hq720.jpg' : '';
}

function mytheme_videos_fallback_thumbnail_url(string $video_id): string {
    return mytheme_videos_is_valid_id($video_id) ? 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg' : '';
}

function mytheme_videos_page_url(): string {
    $slug = (string) mytheme_videos_config_value('page_slug');
    return function_exists('mytheme_get_page_url_by_path')
        ? (string) mytheme_get_page_url_by_path($slug, home_url('/' . $slug . '/'))
        : home_url('/' . $slug . '/');
}
