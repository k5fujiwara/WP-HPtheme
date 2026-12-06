<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 管理画面「YouTube連携」：同期状態の確認、手動取得、動画ごとの表示設定。
 */
function mytheme_videos_admin_menu(): void {
    add_menu_page(
        'YouTube連携',
        'YouTube連携',
        'manage_options',
        'mytheme-youtube-sync',
        'mytheme_videos_render_admin_page',
        'dashicons-video-alt2',
        26
    );
    add_submenu_page('mytheme-youtube-sync', 'YouTube連携の状態', '連携の状態', 'manage_options', 'mytheme-youtube-sync', 'mytheme_videos_render_admin_page');
}
add_action('admin_menu', 'mytheme_videos_admin_menu');

function mytheme_videos_format_time($timestamp): string {
    $timestamp = (int) $timestamp;
    return $timestamp > 0 ? wp_date('Y-m-d H:i:s', $timestamp) : '未実行';
}

function mytheme_videos_render_admin_page(): void {
    if ( ! current_user_can('manage_options') ) return;

    $config = mytheme_videos_config();
    $status = mytheme_videos_get_status();
    $next = wp_next_scheduled(MYTHEME_VIDEOS_CRON_HOOK);
    $notice = get_transient('mytheme_videos_notice_' . get_current_user_id());
    if ( $notice ) delete_transient('mytheme_videos_notice_' . get_current_user_id());

    $result_labels = ['success' => '成功', 'warning' => '注意', 'error' => '失敗', 'skipped' => 'スキップ'];
    $last_result = (string) ($status['last_result'] ?? '');
    $latest_id = (string) ($status['latest_video_id'] ?? '');
    $log = isset($status['log']) && is_array($status['log']) ? $status['log'] : [];
    ?>
    <div class="wrap">
        <h1>YouTube連携</h1>
        <p>YouTubeに公開した動画を1時間ごとに自動取得し、TOPの「動画で学ぶ」と<a href="<?php echo esc_url(mytheme_videos_page_url()); ?>" target="_blank" rel="noopener">動画一覧ページ</a>に表示します。通常は操作の必要はありません。</p>

        <?php if ( is_array($notice) ) : ?>
            <div class="notice notice-<?php echo esc_attr($notice['result'] === 'error' ? 'error' : ($notice['result'] === 'success' ? 'success' : 'warning')); ?> is-dismissible">
                <p><?php echo esc_html((string) $notice['message']); ?></p>
            </div>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:16px 0 24px;">
            <input type="hidden" name="action" value="mytheme_videos_sync_now">
            <?php wp_nonce_field('mytheme_videos_sync_now'); ?>
            <?php submit_button('YouTube動画を今すぐ取得', 'primary', 'submit', false); ?>
            <span class="description" style="margin-left:8px;">初回取得・動作確認・エラーからの復旧に使います。</span>
        </form>

        <h2>連携の状態</h2>
        <table class="widefat striped" style="max-width:960px;">
            <tbody>
                <tr><th style="width:200px;">YouTubeチャンネル</th><td><a href="<?php echo esc_url($config['channel_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($config['channel_name'] . '（' . $config['channel_url'] . '）'); ?></a></td></tr>
                <tr><th>Channel ID</th><td><code><?php echo esc_html($config['channel_id']); ?></code></td></tr>
                <tr><th>取得方法</th><td>
                    <?php if ( mytheme_videos_api_key() !== '' ) : ?>
                        YouTube API（チャンネルの全公開動画）<br><span class="description">APIで取得できないときは、RSSフィード（最新15件）で取得します。</span>
                    <?php else : ?>
                        RSSフィード（最新15件のみ）<code><?php echo esc_html($config['feed_url']); ?></code><br><span class="description">それより古い動画を取り込むには、下の「YouTube APIキー」を設定してください。</span>
                    <?php endif; ?>
                </td></tr>
                <tr><th>最終取得試行</th><td><?php echo esc_html(mytheme_videos_format_time($status['last_attempt'] ?? 0)); ?><?php echo ! empty($status['last_trigger']) ? esc_html('（' . ($status['last_trigger'] === 'manual' ? '手動' : '自動') . '）') : ''; ?></td></tr>
                <tr><th>最終正常取得</th><td><?php echo esc_html(mytheme_videos_format_time($status['last_success'] ?? 0)); ?></td></tr>
                <tr><th>次回取得予定</th><td>
                    <?php echo $next ? esc_html(wp_date('Y-m-d H:i:s', $next)) : '未登録（次のページ表示時に自動登録されます）'; ?>
                    <?php if ( defined('DISABLE_WP_CRON') && DISABLE_WP_CRON ) : ?>
                        <br><span class="description">DISABLE_WP_CRON が有効です。サーバーの cron から wp-cron.php を実行している場合のみ自動取得されます。</span>
                    <?php endif; ?>
                </td></tr>
                <tr><th>登録済み動画数</th><td><?php echo esc_html((string) mytheme_videos_count('all')); ?> 件（<a href="<?php echo esc_url(admin_url('edit.php?post_type=k5_video')); ?>">取得済み動画の一覧</a>）</td></tr>
                <tr><th>表示対象動画数</th><td><?php echo esc_html((string) mytheme_videos_count('publish')); ?> 件</td></tr>
                <tr><th>最新取得動画</th><td>
                    <?php if ( $latest_id !== '' ) : ?>
                        <?php echo esc_html((string) ($status['latest_title'] ?? '')); ?>（<code><?php echo esc_html($latest_id); ?></code>）
                    <?php else : ?>
                        なし
                    <?php endif; ?>
                </td></tr>
                <tr><th>最終取得結果</th><td>
                    <?php if ( $last_result !== '' ) : ?>
                        <strong><?php echo esc_html($result_labels[$last_result] ?? $last_result); ?></strong>：<?php echo esc_html((string) ($status['last_message'] ?? '')); ?>
                    <?php else : ?>
                        まだ取得していません
                    <?php endif; ?>
                </td></tr>
                <tr><th>連続失敗回数</th><td><?php echo esc_html((string) (int) ($status['fail_count'] ?? 0)); ?> 回</td></tr>
            </tbody>
        </table>

        <h2 style="margin-top:28px;">YouTube APIキー</h2>
        <p style="max-width:960px;">RSSフィードは最新15件しか返さないため、APIキーを設定するとYouTube Data API v3でチャンネルの全公開動画を取得し、公開日時・概要・動画の長さも正確に取り込みます。キーは無料で作成でき、1時間ごとの取得で使う量は無料枠の1%未満です。</p>
        <?php if ( mytheme_videos_api_key_is_constant() ) : ?>
            <p><strong>wp-config.php の MYTHEME_YOUTUBE_API_KEY で設定済みです。</strong></p>
        <?php else : ?>
            <?php $saved_key = mytheme_videos_api_key(); ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="mytheme_videos_save_api_key">
                <?php wp_nonce_field('mytheme_videos_save_api_key'); ?>
                <p>
                    <input type="password" name="k5_api_key" value="" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr($saved_key !== '' ? '設定済み（末尾 ' . substr($saved_key, -4) . '）' : 'AIza で始まるキー'); ?>">
                    <?php submit_button('保存して今すぐ取得', 'secondary', 'submit', false); ?>
                    <?php if ( $saved_key !== '' ) : ?>
                        <label style="margin-left:12px;"><input type="checkbox" name="k5_api_key_delete" value="1"> キーを削除してRSSフィードに戻す</label>
                    <?php endif; ?>
                </p>
            </form>
            <p class="description" style="max-width:960px;">キーの制限は「APIの制限：YouTube Data API v3」にしてください。「ウェブサイト」の制限を付けると、サーバーからの取得が拒否されます。</p>
        <?php endif; ?>

        <h2 style="margin-top:28px;">取得ログ（新しい順・最大20件）</h2>
        <?php if ( $log ) : ?>
            <table class="widefat striped" style="max-width:960px;">
                <thead><tr><th style="width:170px;">日時</th><th style="width:80px;">種別</th><th>内容</th></tr></thead>
                <tbody>
                <?php foreach ( $log as $row ) : ?>
                    <tr>
                        <td><?php echo esc_html(mytheme_videos_format_time($row['time'] ?? 0)); ?></td>
                        <td><?php echo esc_html(['info' => '情報', 'warning' => '注意', 'error' => 'エラー'][$row['level'] ?? 'info'] ?? ''); ?></td>
                        <td><?php echo esc_html((string) ($row['message'] ?? '')); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else : ?>
            <p>ログはまだありません。</p>
        <?php endif; ?>

        <h2 style="margin-top:28px;">表示の管理</h2>
        <ul style="list-style:disc;padding-left:20px;max-width:960px;">
            <li>非公開・削除した動画は「取得済み動画」の一覧で「非表示にする」を選ぶと、TOPと動画一覧から外れます。自動取得で表示に戻ることはありません。</li>
            <li>Shorts / 通常動画の分類は、各動画の編集画面で指定できます。指定しない場合は、フィードのリンクが /shorts/ の動画を Shorts と判定します。</li>
            <li>保存済みの動画は、フィードから消えても削除しません。</li>
        </ul>
    </div>
    <?php
}

function mytheme_videos_handle_sync_now(): void {
    if ( ! current_user_can('manage_options') ) {
        wp_die('権限がありません。', '', ['response' => 403]);
    }
    check_admin_referer('mytheme_videos_sync_now');

    $result = mytheme_videos_sync('manual');
    set_transient('mytheme_videos_notice_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('admin.php?page=mytheme-youtube-sync'));
    exit;
}
add_action('admin_post_mytheme_videos_sync_now', 'mytheme_videos_handle_sync_now');

function mytheme_videos_handle_save_api_key(): void {
    if ( ! current_user_can('manage_options') ) {
        wp_die('権限がありません。', '', ['response' => 403]);
    }
    check_admin_referer('mytheme_videos_save_api_key');

    $notice_key = 'mytheme_videos_notice_' . get_current_user_id();
    if ( ! empty($_POST['k5_api_key_delete']) ) {
        delete_option(MYTHEME_VIDEOS_API_KEY_OPTION);
        set_transient($notice_key, ['result' => 'success', 'message' => 'APIキーを削除しました。今後はRSSフィード（最新15件）で取得します。'], 5 * MINUTE_IN_SECONDS);
    } else {
        $key = isset($_POST['k5_api_key']) ? trim(sanitize_text_field(wp_unslash($_POST['k5_api_key']))) : '';
        if ( $key === '' ) {
            $result = mytheme_videos_sync('manual');
        } elseif ( ! mytheme_videos_is_valid_api_key($key) ) {
            $result = ['result' => 'error', 'message' => 'APIキーの形式が正しくありません。保存していません。'];
        } else {
            update_option(MYTHEME_VIDEOS_API_KEY_OPTION, $key, false);
            $result = mytheme_videos_sync('manual');
            $result['message'] = 'APIキーを保存しました。' . $result['message'];
        }
        set_transient($notice_key, $result, 5 * MINUTE_IN_SECONDS);
    }
    wp_safe_redirect(admin_url('admin.php?page=mytheme-youtube-sync'));
    exit;
}
add_action('admin_post_mytheme_videos_save_api_key', 'mytheme_videos_handle_save_api_key');

/* ----- 取得済み動画の一覧 ----- */

function mytheme_videos_admin_columns(array $columns): array {
    return [
        'cb'          => $columns['cb'] ?? '',
        'k5_thumb'    => 'サムネイル',
        'title'       => 'タイトル',
        'k5_type'     => '種類',
        'k5_visible'  => '表示',
        'k5_video_id' => '動画ID',
        'date'        => 'YouTube公開日時',
    ];
}
add_filter('manage_k5_video_posts_columns', 'mytheme_videos_admin_columns');

// 作成者は取得した経路（手動＝管理者、自動＝なし）で変わるだけなので、「所有」の絞り込みは出さない。
function mytheme_videos_admin_views(array $views): array {
    unset($views['mine']);
    return $views;
}
add_filter('views_edit-k5_video', 'mytheme_videos_admin_views');

function mytheme_videos_admin_column_content(string $column, int $post_id): void {
    $video = mytheme_videos_get($post_id);
    if ( ! $video ) return;

    switch ( $column ) {
        case 'k5_thumb':
            echo '<img src="' . esc_url($video['thumbnail_alt']) . '" alt="" width="80" height="60" loading="lazy" style="object-fit:cover;border-radius:4px;">';
            break;
        case 'k5_type':
            $labels = ['shorts' => 'Shorts', 'standard' => '通常動画', 'unknown' => '未分類'];
            $override = (string) get_post_meta($post_id, MYTHEME_VIDEOS_ADMIN_META['type_override'], true);
            echo esc_html($labels[$video['type']] ?? $video['type']);
            echo $override !== '' ? '<br><span class="description">手動指定</span>' : '<br><span class="description">自動判定</span>';
            break;
        case 'k5_visible':
            echo get_post_status($post_id) === 'publish' ? '表示中' : '<strong>非表示</strong>';
            break;
        case 'k5_video_id':
            echo '<a href="' . esc_url($video['url']) . '" target="_blank" rel="noopener noreferrer"><code>' . esc_html($video['video_id']) . '</code></a>';
            break;
    }
}
add_action('manage_k5_video_posts_custom_column', 'mytheme_videos_admin_column_content', 10, 2);

function mytheme_videos_row_actions(array $actions, WP_Post $post): array {
    if ( $post->post_type !== 'k5_video' ) return $actions;
    unset($actions['view'], $actions['inline hide-if-no-js']);
    if ( ! current_user_can('edit_post', $post->ID) || $post->post_status === 'trash' ) return $actions;

    $to_hide = $post->post_status === 'publish';
    $url = wp_nonce_url(
        admin_url('admin-post.php?action=mytheme_videos_toggle&post=' . (int) $post->ID),
        'mytheme_videos_toggle_' . (int) $post->ID
    );
    $actions['k5_toggle'] = '<a href="' . esc_url($url) . '">' . ($to_hide ? '非表示にする' : '表示する') . '</a>';
    return $actions;
}
add_filter('post_row_actions', 'mytheme_videos_row_actions', 10, 2);

function mytheme_videos_handle_toggle(): void {
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if ( $post_id <= 0 || get_post_type($post_id) !== 'k5_video' || ! current_user_can('edit_post', $post_id) ) {
        wp_die('権限がありません。', '', ['response' => 403]);
    }
    check_admin_referer('mytheme_videos_toggle_' . $post_id);

    $status = get_post_status($post_id) === 'publish' ? 'draft' : 'publish';
    wp_update_post(['ID' => $post_id, 'post_status' => $status]);
    wp_safe_redirect(wp_get_referer() ?: admin_url('edit.php?post_type=k5_video'));
    exit;
}
add_action('admin_post_mytheme_videos_toggle', 'mytheme_videos_handle_toggle');

/* ----- 動画ごとの設定（編集画面） ----- */

function mytheme_videos_add_meta_box(): void {
    add_meta_box('mytheme-videos-settings', '動画の設定', 'mytheme_videos_render_meta_box', 'k5_video', 'normal', 'high');
}
add_action('add_meta_boxes_k5_video', 'mytheme_videos_add_meta_box');

function mytheme_videos_render_meta_box(WP_Post $post): void {
    $video = mytheme_videos_get((int) $post->ID);
    $override = (string) get_post_meta($post->ID, MYTHEME_VIDEOS_ADMIN_META['type_override'], true);
    $detected = (string) get_post_meta($post->ID, MYTHEME_VIDEOS_META['video_type'], true);
    $related = (int) get_post_meta($post->ID, MYTHEME_VIDEOS_ADMIN_META['related_post_id'], true);
    $detected_labels = ['shorts' => 'Shorts', 'unknown' => '判定できず（未分類）'];
    wp_nonce_field('mytheme_videos_meta', 'mytheme_videos_meta_nonce');
    ?>
    <p class="description">タイトル・概要・サムネイルはYouTubeから自動取得し、取得のたびに最新の内容へ更新されます。ここで変更した設定は自動取得で上書きされません。表示・非表示は右の「公開状態」（公開＝表示、下書き＝非表示）で切り替えます。</p>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="k5_video_type_override">動画の種類</label></th>
            <td>
                <select id="k5_video_type_override" name="k5_video_type_override">
                    <option value="" <?php selected($override, ''); ?>>自動判定に従う（<?php echo esc_html($detected_labels[$detected] ?? '未分類'); ?>）</option>
                    <option value="shorts" <?php selected($override, 'shorts'); ?>>Shorts（縦長）</option>
                    <option value="standard" <?php selected($override, 'standard'); ?>>通常動画（横長）</option>
                </select>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="k5_related_post_id">関連記事の投稿ID</label></th>
            <td>
                <input type="number" min="0" id="k5_related_post_id" name="k5_related_post_id" value="<?php echo $related > 0 ? esc_attr((string) $related) : ''; ?>" class="small-text">
                <?php if ( $related > 0 && get_post_status($related) ) : ?>
                    <span class="description"><?php echo esc_html(get_the_title($related)); ?></span>
                <?php endif; ?>
                <p class="description">将来、動画と記事を結びつけるために使います（現在は表示に使っていません）。</p>
            </td>
        </tr>
        <?php if ( $video ) : ?>
        <tr>
            <th scope="row">YouTube</th>
            <td><a href="<?php echo esc_url($video['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($video['url']); ?></a></td>
        </tr>
        <tr>
            <th scope="row">取得日時</th>
            <td><?php echo esc_html((string) get_post_meta($post->ID, MYTHEME_VIDEOS_META['synced_at'], true)); ?></td>
        </tr>
        <tr>
            <th scope="row">概要</th>
            <td><div style="max-height:160px;overflow:auto;white-space:pre-wrap;background:#f6f7f7;padding:8px;"><?php echo esc_html((string) get_post_meta($post->ID, MYTHEME_VIDEOS_META['description'], true)); ?></div></td>
        </tr>
        <?php endif; ?>
    </table>
    <?php
}

function mytheme_videos_save_meta_box(int $post_id): void {
    if ( wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) ) return;
    if ( ! isset($_POST['mytheme_videos_meta_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mytheme_videos_meta_nonce'])), 'mytheme_videos_meta') ) return;
    if ( ! current_user_can('edit_post', $post_id) ) return;

    $override = isset($_POST['k5_video_type_override']) ? sanitize_key(wp_unslash($_POST['k5_video_type_override'])) : '';
    if ( in_array($override, ['shorts', 'standard'], true) ) {
        update_post_meta($post_id, MYTHEME_VIDEOS_ADMIN_META['type_override'], $override);
    } else {
        delete_post_meta($post_id, MYTHEME_VIDEOS_ADMIN_META['type_override']);
    }

    $related = isset($_POST['k5_related_post_id']) ? absint($_POST['k5_related_post_id']) : 0;
    if ( $related > 0 ) {
        update_post_meta($post_id, MYTHEME_VIDEOS_ADMIN_META['related_post_id'], $related);
    } else {
        delete_post_meta($post_id, MYTHEME_VIDEOS_ADMIN_META['related_post_id']);
    }
}
add_action('save_post_k5_video', 'mytheme_videos_save_meta_box', 5);
