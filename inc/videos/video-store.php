<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 取得した動画を保存するデータ専用の投稿タイプ。
 * 公開URL・アーカイブ・検索・サイトマップを持たせない（動画詳細ページは作らない）。
 * 表示・非表示は投稿ステータスで管理する（公開＝表示、下書き＝非表示）。
 */
function mytheme_videos_register_post_type() {
    register_post_type('k5_video', [
        'labels' => [
            'name'               => 'YouTube動画',
            'singular_name'      => 'YouTube動画',
            'edit_item'          => 'YouTube動画の表示設定',
            'search_items'       => '動画を検索',
            'not_found'          => '動画はまだ取得されていません',
            'not_found_in_trash' => 'ゴミ箱に動画はありません',
            'all_items'          => '取得済み動画',
            'menu_name'          => 'YouTube動画',
        ],
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => 'mytheme-youtube-sync',
        'show_in_nav_menus'   => false,
        'show_in_admin_bar'   => false,
        'show_in_rest'        => false,
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
        'supports'            => ['title'],
        'capability_type'     => 'post',
        'capabilities'        => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'        => true,
    ]);
}
add_action('init', 'mytheme_videos_register_post_type', 9);

const MYTHEME_VIDEOS_META = [
    'video_id'      => '_k5_video_id',
    'channel_id'    => '_k5_channel_id',
    'description'   => '_k5_description',
    'published_at'  => '_k5_published_at',
    'updated_at'    => '_k5_updated_at',
    'thumbnail_url' => '_k5_thumbnail_url',
    'video_url'     => '_k5_video_url',
    'video_type'    => '_k5_video_type',
    'duration'      => '_k5_duration',
    'synced_at'     => '_k5_synced_at',
];

// 管理者が設定する値。自動取得では上書きしない。
const MYTHEME_VIDEOS_ADMIN_META = [
    'type_override'   => '_k5_video_type_override',
    'related_post_id' => '_k5_related_post_id',
];

function mytheme_videos_find_post_id(string $video_id): int {
    if ( ! mytheme_videos_is_valid_id($video_id) ) return 0;

    $ids = get_posts([
        'post_type'              => 'k5_video',
        'post_status'            => ['publish', 'draft', 'pending', 'private', 'trash'],
        'meta_key'               => MYTHEME_VIDEOS_META['video_id'],
        'meta_value'             => $video_id,
        'fields'                 => 'ids',
        'posts_per_page'         => 1,
        'no_found_rows'          => true,
        'suppress_filters'       => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ]);
    return $ids ? (int) $ids[0] : 0;
}

/**
 * フィード1件分を保存する。
 * 戻り値: 'inserted' / 'updated' / 'unchanged' / 'error'
 */
function mytheme_videos_upsert(array $video): string {
    $video_id = (string) ($video['video_id'] ?? '');
    if ( ! mytheme_videos_is_valid_id($video_id) ) return 'error';

    $now = gmdate('c');
    $meta = [
        'video_id'      => $video_id,
        'channel_id'    => (string) ($video['channel_id'] ?? ''),
        'description'   => (string) ($video['description'] ?? ''),
        'published_at'  => (string) ($video['published_at'] ?? ''),
        'updated_at'    => (string) ($video['updated_at'] ?? ''),
        'thumbnail_url' => (string) ($video['thumbnail_url'] ?? ''),
        'video_url'     => (string) ($video['video_url'] ?? ''),
        'video_type'    => (string) ($video['video_type'] ?? 'unknown'),
        'duration'      => (string) ($video['duration'] ?? ''),
    ];
    $title = (string) ($video['title'] ?? '');
    $published_ts = $meta['published_at'] !== '' ? strtotime($meta['published_at']) : false;
    $post_date_gmt = $published_ts ? gmdate('Y-m-d H:i:s', $published_ts) : gmdate('Y-m-d H:i:s');

    $post_id = mytheme_videos_find_post_id($video_id);

    if ( $post_id === 0 ) {
        $post_id = wp_insert_post([
            'post_type'     => 'k5_video',
            'post_status'   => 'publish',
            'post_title'    => wp_slash($title),
            'post_name'     => 'yt-' . strtolower($video_id),
            'post_date'     => get_date_from_gmt($post_date_gmt),
            'post_date_gmt' => $post_date_gmt,
            'post_content'  => '',
        ], true);
        if ( is_wp_error($post_id) || ! $post_id ) return 'error';

        foreach ( $meta as $key => $value ) {
            update_post_meta((int) $post_id, MYTHEME_VIDEOS_META[$key], wp_slash($value));
        }
        update_post_meta((int) $post_id, MYTHEME_VIDEOS_META['synced_at'], $now);
        return 'inserted';
    }

    $changed = false;
    $post = get_post($post_id);
    // 公開状態（表示・非表示）と管理者設定には触れない。
    $post_update = ['ID' => $post_id];
    if ( $title !== '' && $post && $post->post_title !== $title ) {
        $post_update['post_title'] = wp_slash($title);
    }
    if ( $post && $published_ts && $post->post_date_gmt !== $post_date_gmt ) {
        $post_update['post_date'] = get_date_from_gmt($post_date_gmt);
        $post_update['post_date_gmt'] = $post_date_gmt;
    }
    if ( count($post_update) > 1 ) {
        $result = wp_update_post($post_update, true);
        if ( is_wp_error($result) ) return 'error';
        $changed = true;
    }

    foreach ( $meta as $key => $value ) {
        $meta_key = MYTHEME_VIDEOS_META[$key];
        if ( $value === '' && in_array($key, ['description', 'thumbnail_url', 'updated_at', 'duration'], true) ) {
            continue;
        }
        // 取得元によって判定できないことがあるため、判定済みの種類を「未分類」で上書きしない。
        if ( in_array($key, ['video_type', 'video_url'], true) && $meta['video_type'] === 'unknown' ) {
            continue;
        }
        if ( (string) get_post_meta($post_id, $meta_key, true) !== $value ) {
            update_post_meta($post_id, $meta_key, wp_slash($value));
            $changed = true;
        }
    }
    update_post_meta($post_id, MYTHEME_VIDEOS_META['synced_at'], $now);

    return $changed ? 'updated' : 'unchanged';
}

/**
 * 表示に使う動画情報。種類は管理者の指定を優先する。
 */
function mytheme_videos_get(int $post_id): array {
    $video_id = (string) get_post_meta($post_id, MYTHEME_VIDEOS_META['video_id'], true);
    if ( ! mytheme_videos_is_valid_id($video_id) ) return [];

    $detected = (string) get_post_meta($post_id, MYTHEME_VIDEOS_META['video_type'], true);
    $override = (string) get_post_meta($post_id, MYTHEME_VIDEOS_ADMIN_META['type_override'], true);
    $type = in_array($override, ['shorts', 'standard'], true) ? $override : ($detected !== '' ? $detected : 'unknown');

    $feed_thumb = (string) get_post_meta($post_id, MYTHEME_VIDEOS_META['thumbnail_url'], true);
    $video_url = (string) get_post_meta($post_id, MYTHEME_VIDEOS_META['video_url'], true);

    return [
        'post_id'       => $post_id,
        'video_id'      => $video_id,
        'title'         => get_the_title($post_id),
        'published_at'  => (string) get_post_meta($post_id, MYTHEME_VIDEOS_META['published_at'], true),
        'type'          => $type,
        // フィードから分類できない動画は、現在の投稿方針に合わせて縦長で表示する。
        'layout'        => $type === 'standard' ? 'standard' : 'shorts',
        'thumbnail'     => mytheme_videos_display_thumbnail_url($video_id),
        'thumbnail_alt' => $feed_thumb !== '' ? $feed_thumb : mytheme_videos_fallback_thumbnail_url($video_id),
        'url'           => ( $override === '' && $video_url !== '' ) ? $video_url : mytheme_videos_watch_url($video_id, $type),
    ];
}

function mytheme_videos_query_args(array $args = []): array {
    return array_merge([
        'post_type'           => 'k5_video',
        'post_status'         => 'publish',
        'orderby'             => 'date',
        'order'               => 'DESC',
        'ignore_sticky_posts' => true,
        'suppress_filters'    => true,
    ], $args);
}

function mytheme_videos_get_latest(int $count): array {
    $args = mytheme_videos_query_args([
        'posts_per_page'         => $count,
        'no_found_rows'          => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false,
    ]);
    $query = function_exists('mytheme_get_cached_id_query')
        ? mytheme_get_cached_id_query('mytheme_videos_front_' . $count, $args, HOUR_IN_SECONDS)
        : new WP_Query($args);

    $videos = [];
    foreach ( (array) $query->posts as $post ) {
        $video = mytheme_videos_get((int) (is_object($post) ? $post->ID : $post));
        if ( $video ) $videos[] = $video;
    }
    return $videos;
}

function mytheme_videos_count(string $status = 'publish'): int {
    $counts = wp_count_posts('k5_video');
    if ( $status === 'all' ) {
        $total = 0;
        foreach ( ['publish', 'draft', 'pending', 'private'] as $key ) {
            $total += isset($counts->$key) ? (int) $counts->$key : 0;
        }
        return $total;
    }
    return isset($counts->$status) ? (int) $counts->$status : 0;
}

/**
 * 保存済み動画が変わったときに、表示用キャッシュとTOP・動画一覧のページキャッシュだけを更新する。
 */
function mytheme_videos_flush_display_cache(): void {
    delete_transient('mytheme_videos_front_' . (int) mytheme_videos_config_value('front_count'));

    $urls = [home_url('/'), mytheme_videos_page_url()];
    foreach ( $urls as $url ) {
        do_action('litespeed_purge_url', $url);
        if ( function_exists('rocket_clean_files') ) rocket_clean_files([$url]);
        if ( function_exists('w3tc_flush_url') ) w3tc_flush_url($url);
        if ( function_exists('wpsc_delete_url_cache') ) wpsc_delete_url_cache($url);
    }
    do_action('mytheme_videos_updated', $urls);
}

function mytheme_videos_flush_on_admin_change($post_id): void {
    // 同期中は1件ごとに消さず、同期の最後にまとめて更新する。
    if ( ! empty($GLOBALS['mytheme_videos_syncing']) ) return;
    if ( get_post_type($post_id) !== 'k5_video' || wp_is_post_revision($post_id) ) return;
    mytheme_videos_flush_display_cache();
}
add_action('save_post_k5_video', 'mytheme_videos_flush_on_admin_change');
add_action('trashed_post', 'mytheme_videos_flush_on_admin_change');
add_action('untrashed_post', 'mytheme_videos_flush_on_admin_change');
add_action('deleted_post', 'mytheme_videos_flush_on_admin_change');

/**
 * 動画一覧の固定ページを一度だけ作成（テンプレートは page-videos.php）。
 */
function mytheme_videos_ensure_page_once(): void {
    if ( ! is_admin() || wp_doing_ajax() ) return;
    if ( ! current_user_can('edit_pages') ) return;
    if ( get_option('mytheme_videos_page_seeded') ) return;

    $slug = (string) mytheme_videos_config_value('page_slug');
    if ( ! get_page_by_path($slug) ) {
        $page_id = wp_insert_post([
            'post_title'   => '動画で学ぶ',
            'post_name'    => $slug,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_content' => '',
        ], true);
        if ( is_wp_error($page_id) ) return;
    }
    update_option('mytheme_videos_page_seeded', 1, false);
}
add_action('admin_init', 'mytheme_videos_ensure_page_once', 20);
