<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * YouTube公式Atomフィードから動画を取得して保存する。
 * 外部通信は定期実行（WP-Cron）と管理者の手動取得だけで行い、ページ表示時には行わない。
 *
 * fetch_feed()（SimplePie）は使わない。SimplePieのキャッシュ時間はサイト全体のフィード取得と共通で、
 * 1時間間隔に合わせて変えると他のRSS取得にも影響するため。
 */

const MYTHEME_VIDEOS_CRON_HOOK  = 'k5_youtube_sync_event';
const MYTHEME_VIDEOS_STATUS_KEY = 'mytheme_videos_sync_status';
const MYTHEME_VIDEOS_LOCK_KEY   = 'mytheme_videos_sync_lock';
const MYTHEME_VIDEOS_LOCK_TTL   = 300;
const MYTHEME_VIDEOS_MAX_BYTES  = 2097152;

function mytheme_videos_fetch_feed_body(string $url) {
    $response = wp_remote_get($url, [
        'timeout'             => 10,
        'redirection'         => 2,
        'limit_response_size' => MYTHEME_VIDEOS_MAX_BYTES,
        'headers'             => ['Accept' => 'application/atom+xml, application/xml;q=0.9'],
    ]);
    if ( is_wp_error($response) ) {
        return new WP_Error('http', '通信エラー: ' . $response->get_error_message());
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ( $code !== 200 ) {
        return new WP_Error('http_status', 'YouTubeが HTTP ' . $code . ' を返しました。');
    }
    $body = (string) wp_remote_retrieve_body($response);
    if ( trim($body) === '' ) {
        return new WP_Error('empty', 'フィードの中身が空でした。');
    }
    return $body;
}

/**
 * Atom XML を動画データの配列にする。対象チャンネル以外の動画や不正なIDは捨てる。
 */
function mytheme_videos_parse_feed(string $xml, string $channel_id) {
    if ( ! function_exists('simplexml_load_string') ) {
        return new WP_Error('xml', 'サーバーでSimpleXMLが使えません。');
    }
    if ( stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false ) {
        return new WP_Error('xml', 'フィードに許可していないXML宣言が含まれています。');
    }

    $previous = libxml_use_internal_errors(true);
    $feed = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    if ( ! $feed instanceof SimpleXMLElement || $feed->getName() !== 'feed' ) {
        return new WP_Error('xml', 'フィードのXMLを解析できませんでした。');
    }

    $ns = [
        'atom'  => 'http://www.w3.org/2005/Atom',
        'yt'    => 'http://www.youtube.com/xml/schemas/2015',
        'media' => 'http://search.yahoo.com/mrss/',
    ];

    $videos = [];
    foreach ( $feed->children($ns['atom'])->entry as $entry ) {
        $yt = $entry->children($ns['yt']);
        $video_id = trim((string) $yt->videoId);
        $entry_channel = trim((string) $yt->channelId);
        if ( ! mytheme_videos_is_valid_id($video_id) || $entry_channel !== $channel_id ) {
            continue;
        }

        $atom = $entry->children($ns['atom']);
        $link = '';
        foreach ( $atom->link as $l ) {
            $attrs = $l->attributes();
            if ( (string) $attrs['rel'] === 'alternate' ) {
                $link = (string) $attrs['href'];
                break;
            }
        }

        // フィードのリンクが /shorts/ のときだけ Shorts と判定する（動画時間では判定しない）。
        $link_path = (string) wp_parse_url($link, PHP_URL_PATH);
        $link_host = strtolower((string) wp_parse_url($link, PHP_URL_HOST));
        $is_youtube_link = in_array($link_host, ['www.youtube.com', 'youtube.com'], true);
        $type = ( $is_youtube_link && $link_path === '/shorts/' . $video_id ) ? 'shorts' : 'unknown';

        $media = $entry->children($ns['media'])->group;
        $description = '';
        $thumbnail = '';
        if ( $media ) {
            $media_children = $media->children($ns['media']);
            $description = (string) $media_children->description;
            if ( $media_children->thumbnail ) {
                $thumb_attrs = $media_children->thumbnail->attributes();
                $thumbnail = (string) $thumb_attrs['url'];
            }
        }
        if ( ! preg_match('#^https://i[0-9]?\.ytimg\.com/vi/' . preg_quote($video_id, '#') . '/[A-Za-z0-9_]+\.jpg$#', $thumbnail) ) {
            $thumbnail = '';
        }

        $published = strtotime((string) $atom->published);
        $updated = strtotime((string) $atom->updated);

        $videos[] = [
            'video_id'      => $video_id,
            'channel_id'    => $entry_channel,
            'title'         => mb_substr(sanitize_text_field((string) $atom->title), 0, 200),
            'description'   => mb_substr(sanitize_textarea_field($description), 0, 5000),
            'published_at'  => $published ? gmdate('c', $published) : '',
            'updated_at'    => $updated ? gmdate('c', $updated) : '',
            'thumbnail_url' => $thumbnail,
            'video_url'     => mytheme_videos_watch_url($video_id, $type === 'shorts' ? 'shorts' : 'standard'),
            'video_type'    => $type,
        ];
    }

    return $videos;
}

function mytheme_videos_get_status(): array {
    $status = get_option(MYTHEME_VIDEOS_STATUS_KEY, []);
    return is_array($status) ? $status : [];
}

function mytheme_videos_record_status(array $patch, string $log_message = '', string $level = 'info'): void {
    $status = array_merge(mytheme_videos_get_status(), $patch);
    if ( $log_message !== '' ) {
        $log = isset($status['log']) && is_array($status['log']) ? $status['log'] : [];
        array_unshift($log, ['time' => time(), 'level' => $level, 'message' => $log_message]);
        $status['log'] = array_slice($log, 0, 20);
        if ( $level === 'error' && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG ) {
            error_log('[k5 youtube sync] ' . $log_message);
        }
    }
    update_option(MYTHEME_VIDEOS_STATUS_KEY, $status, false);
}

function mytheme_videos_acquire_lock(): bool {
    if ( add_option(MYTHEME_VIDEOS_LOCK_KEY, time(), '', false) ) {
        return true;
    }
    $locked_at = (int) get_option(MYTHEME_VIDEOS_LOCK_KEY, 0);
    if ( $locked_at > 0 && time() - $locked_at > MYTHEME_VIDEOS_LOCK_TTL ) {
        // 途中で止まった実行のロックだけを解除する。
        delete_option(MYTHEME_VIDEOS_LOCK_KEY);
        return add_option(MYTHEME_VIDEOS_LOCK_KEY, time(), '', false);
    }
    return false;
}

function mytheme_videos_release_lock(): void {
    delete_option(MYTHEME_VIDEOS_LOCK_KEY);
}

/**
 * 同期本体。失敗しても保存済みの動画には一切手を付けない。
 */
function mytheme_videos_sync(string $trigger = 'cron'): array {
    if ( ! mytheme_videos_acquire_lock() ) {
        return ['result' => 'skipped', 'message' => '別の取得処理が実行中のため、今回はスキップしました。'];
    }

    $config = mytheme_videos_config();
    mytheme_videos_record_status(['last_attempt' => time(), 'last_trigger' => $trigger]);

    try {
        $source = 'RSSフィード';
        $api_error = '';
        $api_key = mytheme_videos_api_key();
        $videos = null;
        if ( $api_key !== '' ) {
            $videos = mytheme_videos_fetch_api_videos((string) $config['channel_id'], $api_key);
            if ( is_wp_error($videos) ) {
                // APIが使えないときも新着だけは取り込めるよう、RSSで続ける。
                $api_error = $videos->get_error_message();
                $videos = null;
            } else {
                $source = 'YouTube API';
            }
        }
        if ( $videos === null ) {
            $body = mytheme_videos_fetch_feed_body((string) $config['feed_url']);
            $videos = is_wp_error($body) ? $body : mytheme_videos_parse_feed($body, (string) $config['channel_id']);
        }
        if ( $api_error !== '' ) {
            mytheme_videos_record_status([], $api_error . '（RSSフィードで取得を続けます）', 'error');
        }

        if ( is_wp_error($videos) ) {
            $message = $videos->get_error_message();
            mytheme_videos_record_status([
                'last_result'  => 'error',
                'last_message' => $message,
                'fail_count'   => (int) (mytheme_videos_get_status()['fail_count'] ?? 0) + 1,
            ], $message, 'error');
            return ['result' => 'error', 'message' => $message];
        }

        if ( empty($videos) ) {
            $message = 'フィードに対象チャンネルの動画が0件でした。保存済みの動画はそのまま残しています。';
            mytheme_videos_record_status([
                'last_result'  => 'warning',
                'last_message' => $message,
                'fail_count'   => (int) (mytheme_videos_get_status()['fail_count'] ?? 0) + 1,
            ], $message, 'warning');
            return ['result' => 'warning', 'message' => $message];
        }

        $GLOBALS['mytheme_videos_syncing'] = true;
        $counts = ['inserted' => 0, 'updated' => 0, 'unchanged' => 0, 'error' => 0];
        foreach ( $videos as $video ) {
            $outcome = mytheme_videos_upsert($video);
            $counts[$outcome] = ($counts[$outcome] ?? 0) + 1;
        }
        $GLOBALS['mytheme_videos_syncing'] = false;

        if ( $counts['inserted'] > 0 || $counts['updated'] > 0 ) {
            mytheme_videos_flush_display_cache();
        }

        $message = sprintf(
            '%s%d件を確認：新規%d件・更新%d件・変更なし%d件%s',
            $source,
            count($videos),
            $counts['inserted'],
            $counts['updated'],
            $counts['unchanged'],
            $counts['error'] > 0 ? '・保存失敗' . $counts['error'] . '件' : ''
        );
        if ( $api_error !== '' ) {
            $message .= '（YouTube APIでの取得に失敗したため、RSSフィードの最新15件だけを確認しました）';
        }
        $result = ( $counts['error'] > 0 || $api_error !== '' ) ? 'warning' : 'success';
        mytheme_videos_record_status([
            'last_result'     => $result,
            'last_message'    => $message,
            'last_success'    => time(),
            'last_counts'     => $counts,
            'latest_video_id' => (string) $videos[0]['video_id'],
            'latest_title'    => (string) $videos[0]['title'],
            'fail_count'      => 0,
        ], $message, $result === 'success' ? 'info' : 'warning');

        return ['result' => $result, 'message' => $message, 'counts' => $counts];
    } catch ( Throwable $e ) {
        $GLOBALS['mytheme_videos_syncing'] = false;
        $message = '取得処理で例外が発生しました: ' . $e->getMessage();
        mytheme_videos_record_status([
            'last_result'  => 'error',
            'last_message' => $message,
            'fail_count'   => (int) (mytheme_videos_get_status()['fail_count'] ?? 0) + 1,
        ], $message, 'error');
        return ['result' => 'error', 'message' => $message];
    } finally {
        mytheme_videos_release_lock();
    }
}

function mytheme_videos_run_cron(): void {
    mytheme_videos_sync('cron');
}
add_action(MYTHEME_VIDEOS_CRON_HOOK, 'mytheme_videos_run_cron');

/**
 * テーマは手動アップロードで更新するため、有効化フックに頼らず毎リクエストで登録を確認する。
 * wp_next_scheduled() は自動読み込み済みの cron オプションを読むだけなので軽い。
 */
function mytheme_videos_ensure_schedule(): void {
    if ( ! wp_next_scheduled(MYTHEME_VIDEOS_CRON_HOOK) ) {
        // 同時アクセスで2回登録されても同じ時刻・同じキーになるよう、次の毎時5分に揃える。
        $next = (int) (floor(time() / HOUR_IN_SECONDS) * HOUR_IN_SECONDS) + 5 * MINUTE_IN_SECONDS;
        if ( $next <= time() ) $next += HOUR_IN_SECONDS;
        wp_schedule_event($next, 'hourly', MYTHEME_VIDEOS_CRON_HOOK);
    }
}
add_action('init', 'mytheme_videos_ensure_schedule', 20);

function mytheme_videos_clear_schedule(): void {
    wp_clear_scheduled_hook(MYTHEME_VIDEOS_CRON_HOOK);
}
add_action('switch_theme', 'mytheme_videos_clear_schedule');
