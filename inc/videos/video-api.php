<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * YouTube Data API v3 でチャンネルの全公開動画を取得する。
 * RSSフィードは最新15件しか返さないため、APIキーがあるときはこちらを使う。
 * 1回の同期で使うクォータは 動画50件ごとに約3ユニット（1日の無料枠は10,000）。
 */

const MYTHEME_VIDEOS_API_KEY_OPTION = 'mytheme_videos_api_key';
const MYTHEME_VIDEOS_API_BASE       = 'https://www.googleapis.com/youtube/v3/';
const MYTHEME_VIDEOS_API_MAX_PAGES  = 20;

function mytheme_videos_api_key(): string {
    if ( defined('MYTHEME_YOUTUBE_API_KEY') && is_string(MYTHEME_YOUTUBE_API_KEY) ) {
        return trim(MYTHEME_YOUTUBE_API_KEY);
    }
    return trim((string) get_option(MYTHEME_VIDEOS_API_KEY_OPTION, ''));
}

function mytheme_videos_api_key_is_constant(): bool {
    return defined('MYTHEME_YOUTUBE_API_KEY') && is_string(MYTHEME_YOUTUBE_API_KEY) && trim(MYTHEME_YOUTUBE_API_KEY) !== '';
}

function mytheme_videos_is_valid_api_key(string $key): bool {
    return (bool) preg_match('/^[A-Za-z0-9_-]{20,100}$/', $key);
}

/**
 * @return array|WP_Error 応答JSON。404 は $allow_404 のとき null を返す。
 */
function mytheme_videos_api_request(string $endpoint, array $params, string $key, bool $allow_404 = false) {
    $url = add_query_arg(array_map('rawurlencode', $params + ['key' => $key]), MYTHEME_VIDEOS_API_BASE . $endpoint);
    $response = wp_remote_get($url, [
        'timeout'             => 10,
        'redirection'         => 0,
        'limit_response_size' => MYTHEME_VIDEOS_MAX_BYTES,
        'headers'             => ['Accept' => 'application/json'],
    ]);
    if ( is_wp_error($response) ) {
        return new WP_Error('api_http', 'YouTube API 通信エラー: ' . $response->get_error_message());
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $data = json_decode((string) wp_remote_retrieve_body($response), true);
    if ( $code === 404 && $allow_404 ) return null;
    if ( $code !== 200 || ! is_array($data) ) {
        $reason = is_array($data) ? (string) ($data['error']['errors'][0]['reason'] ?? '') : '';
        $detail = is_array($data) ? (string) ($data['error']['message'] ?? '') : '';
        $hints = [
            'keyInvalid'         => 'APIキーが正しくありません。',
            'quotaExceeded'      => '1日のAPI利用上限に達しました。翌日（太平洋時間0時）に回復します。',
            'accessNotConfigured' => 'Google Cloud で YouTube Data API v3 が有効になっていません。',
            'forbidden'          => 'APIキーの制限設定でこのサーバーからの利用が拒否されています。',
            'ipRefererBlocked'   => 'APIキーの制限（ウェブサイト/IP）でこのサーバーからの利用が拒否されています。',
        ];
        $message = 'YouTube API が HTTP ' . $code . ' を返しました。';
        if ( isset($hints[$reason]) ) {
            $message .= $hints[$reason];
        } elseif ( $detail !== '' ) {
            $message .= mb_substr(wp_strip_all_tags($detail), 0, 200);
        }
        return new WP_Error('api_status', $message);
    }
    return $data;
}

/**
 * プレイリストの動画IDをすべて集める。プレイリストが無いときは null。
 *
 * @return string[]|null|WP_Error
 */
function mytheme_videos_api_playlist_ids(string $playlist_id, string $key, bool $allow_404 = false) {
    $ids = [];
    $token = '';
    for ( $page = 0; $page < MYTHEME_VIDEOS_API_MAX_PAGES; $page++ ) {
        $params = ['part' => 'contentDetails', 'playlistId' => $playlist_id, 'maxResults' => '50'];
        if ( $token !== '' ) $params['pageToken'] = $token;

        $data = mytheme_videos_api_request('playlistItems', $params, $key, $allow_404);
        if ( $data === null || is_wp_error($data) ) return $data;

        foreach ( (array) ($data['items'] ?? []) as $item ) {
            $video_id = (string) ($item['contentDetails']['videoId'] ?? '');
            if ( mytheme_videos_is_valid_id($video_id) ) $ids[$video_id] = true;
        }
        $token = (string) ($data['nextPageToken'] ?? '');
        if ( $token === '' ) break;
    }
    return array_keys($ids);
}

function mytheme_videos_iso_duration_seconds(string $duration): int {
    if ( ! preg_match('/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', $duration, $m) ) return 0;
    return ((int) ($m[1] ?? 0)) * 86400 + ((int) ($m[2] ?? 0)) * 3600 + ((int) ($m[3] ?? 0)) * 60 + (int) ($m[4] ?? 0);
}

/**
 * チャンネルの公開動画を新しい順で返す（mytheme_videos_parse_feed() と同じ形）。
 *
 * @return array|WP_Error
 */
function mytheme_videos_fetch_api_videos(string $channel_id, string $key) {
    if ( ! preg_match('/^UC[A-Za-z0-9_-]{22}$/', $channel_id) ) {
        return new WP_Error('api_channel', 'Channel ID の形式が正しくありません。');
    }
    $suffix = substr($channel_id, 2);

    $ids = mytheme_videos_api_playlist_ids('UU' . $suffix, $key);
    if ( is_wp_error($ids) ) return $ids;
    if ( ! $ids ) return [];

    // UUSH はチャンネルのShortsだけを集めた自動プレイリスト。取得できないときは動画時間で補う。
    $shorts = mytheme_videos_api_playlist_ids('UUSH' . $suffix, $key, true);
    $shorts_set = is_array($shorts) ? array_flip($shorts) : null;

    $videos = [];
    foreach ( array_chunk($ids, 50) as $chunk ) {
        $data = mytheme_videos_api_request('videos', [
            'part'       => 'snippet,contentDetails,status',
            'id'         => implode(',', $chunk),
            'maxResults' => '50',
        ], $key);
        if ( is_wp_error($data) ) return $data;

        foreach ( (array) ($data['items'] ?? []) as $item ) {
            $video_id = (string) ($item['id'] ?? '');
            $snippet = (array) ($item['snippet'] ?? []);
            if ( ! mytheme_videos_is_valid_id($video_id) || (string) ($snippet['channelId'] ?? '') !== $channel_id ) continue;
            if ( (string) ($item['status']['privacyStatus'] ?? '') !== 'public' ) continue;
            if ( in_array((string) ($snippet['liveBroadcastContent'] ?? 'none'), ['live', 'upcoming'], true) ) continue;

            $seconds = mytheme_videos_iso_duration_seconds((string) ($item['contentDetails']['duration'] ?? ''));
            if ( $shorts_set !== null && isset($shorts_set[$video_id]) ) {
                $type = 'shorts';
            } elseif ( $seconds > 180 ) {
                $type = 'standard';
            } else {
                $type = 'unknown';
            }

            $thumbnail = '';
            foreach ( ['maxres', 'standard', 'high', 'medium', 'default'] as $size ) {
                $candidate = (string) ($snippet['thumbnails'][$size]['url'] ?? '');
                if ( preg_match('#^https://i[0-9]?\.ytimg\.com/vi/' . preg_quote($video_id, '#') . '/[A-Za-z0-9_]+\.jpg$#', $candidate) ) {
                    $thumbnail = $candidate;
                    break;
                }
            }

            $published = strtotime((string) ($snippet['publishedAt'] ?? ''));
            $videos[] = [
                'video_id'      => $video_id,
                'channel_id'    => $channel_id,
                'title'         => mb_substr(sanitize_text_field((string) ($snippet['title'] ?? '')), 0, 200),
                'description'   => mb_substr(sanitize_textarea_field((string) ($snippet['description'] ?? '')), 0, 5000),
                'published_at'  => $published ? gmdate('c', $published) : '',
                'updated_at'    => '',
                'thumbnail_url' => $thumbnail,
                'video_url'     => mytheme_videos_watch_url($video_id, $type === 'standard' ? 'standard' : 'shorts'),
                'video_type'    => $type,
                'duration'      => $seconds > 0 ? (string) $seconds : '',
            ];
        }
    }

    usort($videos, static function ($a, $b) {
        return strcmp((string) $b['published_at'], (string) $a['published_at']);
    });
    return $videos;
}
