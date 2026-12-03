<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 動画カード・TOPの動画セクション・再生モーダルの描画と、動画用アセットの読み込み。
 * 初期表示ではサムネイルだけを出し、YouTubeの iframe はカードを押したときに videos.js が作る。
 */

function mytheme_videos_is_list_page(): bool {
    return is_page((string) mytheme_videos_config_value('page_slug'));
}

function mytheme_videos_render_card(array $video, string $placement, int $position): void {
    if ( empty($video['video_id']) ) return;

    $GLOBALS['mytheme_videos_needs_modal'] = true;
    $title = (string) $video['title'];
    $published = $video['published_at'] !== '' ? strtotime((string) $video['published_at']) : false;
    // 高解像度サムネイルが無い動画では、YouTubeはエラーではなく120×90の灰色画像を返す。
    $swap = "if(this.dataset.fallback&&(event.type==='error'||this.naturalWidth<=120)){this.src=this.dataset.fallback;this.removeAttribute('data-fallback');}";
    ?>
    <li class="k5v-card k5v-card--<?php echo esc_attr($video['layout']); ?>">
        <a class="k5v-card__link"
           href="<?php echo esc_url($video['url']); ?>"
           target="_blank" rel="noopener noreferrer"
           data-k5v-open
           data-video-id="<?php echo esc_attr($video['video_id']); ?>"
           data-video-type="<?php echo esc_attr($video['type']); ?>"
           data-video-layout="<?php echo esc_attr($video['layout']); ?>"
           data-video-title="<?php echo esc_attr($title); ?>"
           data-placement="<?php echo esc_attr($placement); ?>"
           data-position="<?php echo esc_attr((string) $position); ?>"
           aria-haspopup="dialog"
           title="<?php echo esc_attr($title); ?>">
            <span class="k5v-card__thumb">
                <img src="<?php echo esc_url($video['thumbnail']); ?>" alt="" width="1280" height="720" loading="lazy" decoding="async"
                     data-fallback="<?php echo esc_url($video['thumbnail_alt']); ?>"
                     onload="<?php echo esc_attr($swap); ?>" onerror="<?php echo esc_attr($swap); ?>">
                <span class="k5v-card__play" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M8 5.5v13l10.5-6.5L8 5.5Z"/></svg></span>
            </span>
            <span class="k5v-card__title"><?php echo esc_html($title); ?></span>
            <span class="screen-reader-text">（動画を再生）</span>
        </a>
        <?php if ( $published ) : ?>
            <time class="k5v-card__date" datetime="<?php echo esc_attr(gmdate('c', $published)); ?>"><?php echo esc_html(wp_date('Y.m.d', $published)); ?></time>
        <?php endif; ?>
    </li>
    <?php
}

function mytheme_videos_render_home_section(): void {
    $videos = mytheme_videos_get_latest((int) mytheme_videos_config_value('front_count'));
    if ( empty($videos) ) return;

    $list_url = mytheme_videos_page_url();
    $channel_url = (string) mytheme_videos_config_value('channel_url');
    ?>
    <!-- 動画で学ぶ（YouTubeから自動取得） -->
    <section class="home-section k5v-home" aria-labelledby="home-videos-title">
        <header class="home-head">
            <h2 id="home-videos-title" class="home-head__title">動画で学ぶ</h2>
        </header>
        <p class="home-section__lead">数学・情報Ⅰ・プログラミングの知識を、短い動画で分かりやすく。</p>
        <ul class="k5v-rail" aria-label="最新の学習動画">
            <?php foreach ( $videos as $i => $video ) : ?>
                <?php mytheme_videos_render_card($video, 'home', $i + 1); ?>
            <?php endforeach; ?>
        </ul>
        <?php if ( count($videos) > 1 ) : ?>
            <p class="k5v-swipe-hint" aria-hidden="true">横にスワイプして他の動画を見る</p>
        <?php endif; ?>
        <div class="k5v-cta">
            <a class="home-btn k5v-cta__main" href="<?php echo esc_url($list_url); ?>">動画一覧を見る</a>
            <a class="home-textlink k5v-cta__sub" href="<?php echo esc_url($channel_url); ?>" target="_blank" rel="noopener noreferrer external">YouTubeチャンネルを見る</a>
        </div>
    </section>
    <?php
}

function mytheme_videos_render_modal(): void {
    if ( empty($GLOBALS['mytheme_videos_needs_modal']) ) return;
    ?>
    <div class="k5v-modal" id="k5v-modal" hidden>
        <div class="k5v-modal__backdrop" data-k5v-close></div>
        <div class="k5v-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="k5v-modal-title" tabindex="-1">
            <div class="k5v-modal__head">
                <p class="k5v-modal__title" id="k5v-modal-title"></p>
                <button type="button" class="k5v-modal__close" data-k5v-close aria-label="動画を閉じる">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                </button>
            </div>
            <div class="k5v-modal__player" data-k5v-player></div>
            <p class="k5v-modal__foot">
                <a class="k5v-modal__youtube" data-k5v-youtube href="<?php echo esc_url((string) mytheme_videos_config_value('channel_url')); ?>" target="_blank" rel="noopener noreferrer external">YouTubeで見る</a>
                <span>再生できない場合は、YouTubeでご覧ください。</span>
            </p>
        </div>
    </div>
    <?php
}
add_action('wp_footer', 'mytheme_videos_render_modal', 5);

/**
 * 廃止した「学習おすすめ動画」（/youtube-learning/ ほか）の旧URLを動画一覧へ恒久転送する。
 * WordPressの404推測リダイレクトより先に処理するため優先度1。
 */
function mytheme_videos_redirect_retired_urls(): void {
    if ( ! is_404() ) return;

    $path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '', PHP_URL_PATH);
    $base = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ( $base !== '' && strpos($path, $base) === 0 ) {
        $path = substr($path, strlen($base));
    }

    if ( preg_match('#^/(youtube-learning|youtube-topic|youtube-channel)(/|$)#', $path) ) {
        wp_safe_redirect(mytheme_videos_page_url(), 301);
        exit;
    }
}
add_action('template_redirect', 'mytheme_videos_redirect_retired_urls', 1);

function mytheme_videos_enqueue_assets(): void {
    if ( is_admin() || ! ( is_front_page() || mytheme_videos_is_list_page() ) ) return;
    if ( ! function_exists('mytheme_get_theme_asset_rel_path') ) return;

    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();

    $css_rel = mytheme_get_theme_asset_rel_path('/assets/css/pages/videos', '.css');
    if ( file_exists($theme_dir . $css_rel) ) {
        wp_enqueue_style('mytheme-videos', $theme_uri . $css_rel, ['mytheme-main'], (string) filemtime($theme_dir . $css_rel));
    }

    $js_rel = mytheme_get_theme_asset_rel_path('/assets/js/videos', '.js');
    if ( file_exists($theme_dir . $js_rel) ) {
        wp_enqueue_script('mytheme-videos', $theme_uri . $js_rel, [], (string) filemtime($theme_dir . $js_rel), mytheme_script_loader_args());
    }
}
add_action('wp_enqueue_scripts', 'mytheme_videos_enqueue_assets', 20);
