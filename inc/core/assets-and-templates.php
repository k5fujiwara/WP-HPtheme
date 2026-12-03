<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// テンプレートファイルの検索パスにサブディレクトリを追加
function mytheme_add_template_paths($template) {
    // テンプレートが見つからない場合、templatesフォルダ内を検索
    if (!file_exists($template)) {
        $template_name = basename($template);
        $new_template = get_template_directory() . '/templates/projects/' . $template_name;
        if (file_exists($new_template)) {
            return $new_template;
        }
    }
    return $template;
}
add_filter('template_include', 'mytheme_add_template_paths', 99);

// ページテンプレートの読み込みパスを修正
function mytheme_locate_template($template) {
    // templates/ サブディレクトリのテンプレートを読み込み可能にする
    if (is_page()) {
        $page_template = get_post_meta(get_queried_object_id(), '_wp_page_template', true);
        if ($page_template && $page_template != 'default') {
            $template_file = get_template_directory() . '/' . $page_template;
            if (file_exists($template_file)) {
                return $template_file;
            }
        }
    }
    return $template;
}
add_filter('page_template', 'mytheme_locate_template', 99);

// CSS/JS 読み込み
function mytheme_script_loader_args(): array {
    return [
        'in_footer' => true,
        'strategy'  => 'defer',
    ];
}

function mytheme_get_theme_asset_rel_path($base_rel, $extension) {
    $theme_dir = get_template_directory();
    $base_rel  = '/' . ltrim($base_rel, '/');
    $normal_rel = $base_rel . $extension;
    $min_rel    = $base_rel . '.min' . $extension;
    $normal_path = $theme_dir . $normal_rel;
    $min_path    = $theme_dir . $min_rel;

    // CSS は npm run build:css で min を作るため、アップロードで時刻が揃っても min を優先する。
    // JS は min を作るビルドが無いので、min がソースより新しいときだけ使う。
    if ( file_exists($min_path) && file_exists($normal_path) ) {
        $min_time    = filemtime($min_path);
        $normal_time = filemtime($normal_path);
        if ( $extension === '.css' ? $min_time >= $normal_time : $min_time > $normal_time ) {
            return $min_rel;
        }
    }
    if ( file_exists($min_path) && ! file_exists($normal_path) ) {
        return $min_rel;
    }

    return $normal_rel;
}

function mytheme_assets() {
    $theme_version = wp_get_theme()->get('Version');
    $theme_dir = get_template_directory();

    if ( function_exists('mytheme_is_quiz_page') && mytheme_is_quiz_page() ) {
        $sq_css_rel  = mytheme_get_theme_asset_rel_path(is_page('science-quiz') ? '/assets/css/pages/science-quiz-app' : '/assets/css/pages/science-quiz', '.css');
        $sq_css_path = $theme_dir . $sq_css_rel;
        if ( file_exists($sq_css_path) ) {
            $sq_css_ver = (string) filemtime($sq_css_path);
            wp_enqueue_style('mytheme-science-quiz', get_template_directory_uri() . $sq_css_rel, [], $sq_css_ver);
        }

        if ( is_page('japanese-quiz') ) {
            $jq_css_rel  = mytheme_get_theme_asset_rel_path('/assets/css/pages/japanese-quiz', '.css');
            $jq_css_path = $theme_dir . $jq_css_rel;
            if ( file_exists($jq_css_path) ) {
                $jq_css_ver = (string) filemtime($jq_css_path);
                wp_enqueue_style('mytheme-japanese-quiz', get_template_directory_uri() . $jq_css_rel, ['mytheme-science-quiz'], $jq_css_ver);
            }
        }

        $sq_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/science-quiz', '.js');
        $sq_js_path = $theme_dir . $sq_js_rel;
        if ( file_exists($sq_js_path) ) {
            $sq_js_ver = (string) filemtime($sq_js_path);
            wp_enqueue_script('mytheme-science-quiz', get_template_directory_uri() . $sq_js_rel, [], $sq_js_ver, mytheme_script_loader_args());
            $quiz_object = is_page('japanese-quiz') ? 'mythemeQuiz' : 'mythemeScienceQuiz';
            $quiz_rest = is_page('japanese-quiz') ? 'japanese-quiz/' : 'science-quiz/';
            wp_localize_script('mytheme-science-quiz', $quiz_object, [
                'rest'  => rest_url('mytheme/v1/' . $quiz_rest),
                'nonce' => wp_create_nonce('wp_rest'),
                'unitSpacer' => ! is_page('japanese-quiz'),
                'sounds' => [
                    'ok' => get_template_directory_uri() . '/assets/audio/quiz-correct.mp3',
                    'ng' => get_template_directory_uri() . '/assets/audio/quiz-incorrect.mp3',
                ],
            ]);
        }
        return;
    }

    if ( function_exists('mytheme_is_it1_page') && mytheme_is_it1_page() ) {
        return;
    }
    
    // ===== メインCSS読み込み =====
    $main_css_rel  = mytheme_get_theme_asset_rel_path('/assets/css/main', '.css');
    $main_css_path = $theme_dir . $main_css_rel;
    $main_css_ver  = file_exists($main_css_path) ? (string) filemtime($main_css_path) : $theme_version;
    wp_enqueue_style('mytheme-main', get_template_directory_uri() . $main_css_rel, [], $main_css_ver);

    // 学習コラム（一覧）だけに必要なCSS（未使用CSS削減）
    if ( ! is_front_page() && ( is_page('learning-column') || is_home() || is_search() || is_category() || is_tag() || is_tax() || is_singular('post') || is_post_type_archive('dictionary') ) ) {
        $lc_css_rel  = mytheme_get_theme_asset_rel_path('/assets/css/pages/learning-column', '.css');
        $lc_css_path = $theme_dir . $lc_css_rel;
        if ( file_exists($lc_css_path) ) {
            $lc_css_ver = (string) filemtime($lc_css_path);
            wp_enqueue_style('mytheme-learning-column', get_template_directory_uri() . $lc_css_rel, ['mytheme-main'], $lc_css_ver);
        }
    }

    // 辞書アーカイブ専用CSS
    if ( is_post_type_archive('dictionary') ) {
        $dic_css_rel  = mytheme_get_theme_asset_rel_path('/assets/css/pages/dictionary', '.css');
        $dic_css_path = $theme_dir . $dic_css_rel;
        if ( file_exists($dic_css_path) ) {
            $dic_css_ver = (string) filemtime($dic_css_path);
            wp_enqueue_style('mytheme-dictionary', get_template_directory_uri() . $dic_css_rel, ['mytheme-main'], $dic_css_ver);
        }
    }

    if ( is_post_type_archive('beengineer-news') || is_singular('beengineer-news') ) {
        $be_news_css_rel  = mytheme_get_theme_asset_rel_path('/assets/css/pages/beengineer-news', '.css');
        $be_news_css_path = $theme_dir . $be_news_css_rel;
        if ( file_exists($be_news_css_path) ) {
            $be_news_css_ver = (string) filemtime($be_news_css_path);
            wp_enqueue_style('mytheme-beengineer-news', get_template_directory_uri() . $be_news_css_rel, ['mytheme-main'], $be_news_css_ver);
        }
    }

    if ( is_post_type_archive('youtube_learning') || is_singular('youtube_learning') ) {
        $yt_css_rel  = mytheme_get_theme_asset_rel_path('/assets/css/pages/youtube-learning', '.css');
        $yt_css_path = $theme_dir . $yt_css_rel;
        if ( file_exists($yt_css_path) ) {
            $yt_css_ver = (string) filemtime($yt_css_path);
            wp_enqueue_style('mytheme-youtube-learning', get_template_directory_uri() . $yt_css_rel, ['mytheme-main'], $yt_css_ver);
        }

        $yt_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/youtube-learning', '.js');
        $yt_js_path = $theme_dir . $yt_js_rel;
        if ( file_exists($yt_js_path) ) {
            $yt_js_ver = (string) filemtime($yt_js_path);
            wp_enqueue_script('mytheme-youtube-learning', get_template_directory_uri() . $yt_js_rel, [], $yt_js_ver, mytheme_script_loader_args());
        }
    }

    // NOTE: footer.css は main.css に統合済みのため、追加読み込みしない（重複CSS削減）
    
    $main_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/main', '.js');
    $main_js_path = $theme_dir . $main_js_rel;
    $main_js_ver  = file_exists($main_js_path) ? (string) filemtime($main_js_path) : $theme_version;
    wp_enqueue_script('mytheme-main-js', get_template_directory_uri() . $main_js_rel, [], $main_js_ver, mytheme_script_loader_args());

    // トップ・自己紹介・開発作品だけの小さな動き（スクロール表示・連動ハイライト・カウントアップ・タブ絞り込み・折りたたみ）
    if ( is_front_page() || is_page(['about', 'works']) || is_singular('work') ) {
        $ix_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/interactions', '.js');
        $ix_js_path = $theme_dir . $ix_js_rel;
        if ( file_exists($ix_js_path) ) {
            wp_enqueue_script('mytheme-interactions', get_template_directory_uri() . $ix_js_rel, [], (string) filemtime($ix_js_path), mytheme_script_loader_args());
        }
    }

    // 学習コラム（一覧）だけに必要なJS（未使用JS削減）
    if ( is_page('learning-column') || is_home() ) {
        $lc_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/learning-column', '.js');
        $lc_js_path = $theme_dir . $lc_js_rel;
        if ( file_exists($lc_js_path) ) {
            $lc_js_ver = (string) filemtime($lc_js_path);
            wp_enqueue_script('mytheme-learning-column', get_template_directory_uri() . $lc_js_rel, [], $lc_js_ver, mytheme_script_loader_args());
        }
    }

    // お問い合わせフォーム（入力チェック・ページ内送信）
    if ( is_page('contact') ) {
        $cf_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/contact-form', '.js');
        $cf_js_path = $theme_dir . $cf_js_rel;
        if ( file_exists($cf_js_path) ) {
            wp_enqueue_script('mytheme-contact-form', get_template_directory_uri() . $cf_js_rel, [], (string) filemtime($cf_js_path), mytheme_script_loader_args());
        }
    }

    // 辞書アーカイブ専用JS（モーダル）
    if ( is_post_type_archive('dictionary') ) {
        $dic_js_rel  = mytheme_get_theme_asset_rel_path('/assets/js/dictionary', '.js');
        $dic_js_path = $theme_dir . $dic_js_rel;
        if ( file_exists($dic_js_path) ) {
            $dic_js_ver = (string) filemtime($dic_js_path);
            wp_enqueue_script('mytheme-dictionary', get_template_directory_uri() . $dic_js_rel, [], $dic_js_ver, mytheme_script_loader_args());
        }
    }
}
add_action('wp_enqueue_scripts', 'mytheme_assets');

/**
 * 初期描画用の Critical CSS は header.php にインライン済みのため、
 * テーマCSSは render-blocking を外す。
 */
function mytheme_async_page_styles($html, $handle, $href, $media) {
    if ( is_admin() ) {
        return $html;
    }

    if ( ! in_array($handle, ['mytheme-main', 'mytheme-learning-column', 'mytheme-dictionary', 'mytheme-beengineer-news', 'mytheme-youtube-learning'], true) ) {
        return $html;
    }

    $stylesheet_id = esc_attr($handle . '-css');
    $href_attr = esc_url($href);
    $media_attr = esc_attr($media ? $media : 'all');

    return '<link rel="preload" as="style" id="' . $stylesheet_id . '-preload" href="' . $href_attr . '" onload="this.onload=null;this.rel=\'stylesheet\'" media="' . $media_attr . '">' . "\n"
        . '<noscript><link rel="stylesheet" id="' . $stylesheet_id . '" href="' . $href_attr . '" media="' . $media_attr . '"></noscript>' . "\n";
}
// 非同期読み込みは CSS 到着時に全体が再レイアウトされ CLS（0.169）の原因になっていたため無効化。
// テーマCSSは通常の render-blocking で読み込む（minify済みで gzip 後は十分小さい）。
// add_filter('style_loader_tag', 'mytheme_async_page_styles', 10, 4);

/**
 * ナビゲーションメニューにBEMクラスを追加
 */
function mytheme_add_bem_classes_to_nav_menu($classes, $item, $args, $depth) {
    // メインメニューにのみ適用
    if (isset($args->theme_location) && $args->theme_location === 'primary') {
        // BEMクラスを追加（既存のWordPressクラスは保持）
        $classes[] = 'site-nav__item';
        
        // 現在のページの場合、Modifierクラスも追加
        if (in_array('current-menu-item', $classes) || 
            in_array('current_page_item', $classes) || 
            in_array('current-menu-ancestor', $classes)) {
            $classes[] = 'site-nav__item--current';
        }
    }
    return $classes;
}
add_filter('nav_menu_css_class', 'mytheme_add_bem_classes_to_nav_menu', 10, 4);

/**
 * ナビゲーションメニューのリンクにBEMクラスを追加
 */
function mytheme_add_bem_classes_to_nav_menu_link($atts, $item, $args, $depth) {
    // メインメニューにのみ適用
    if (isset($args->theme_location) && $args->theme_location === 'primary') {
        // 既存のクラスを保持しながらBEMクラスを追加
        $classes = isset($atts['class']) ? $atts['class'] . ' ' : '';
        $atts['class'] = $classes . 'site-nav__link';
    }
    return $atts;
}
add_filter('nav_menu_link_attributes', 'mytheme_add_bem_classes_to_nav_menu_link', 10, 4);
