<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * いま開いているページの共有用URL
 */
function mytheme_get_share_page_url(): string {
    if ( is_singular() ) {
        $permalink = get_permalink();
        if ( is_string( $permalink ) && $permalink !== '' ) {
            return $permalink;
        }
    }

    if ( is_front_page() ) {
        return home_url( '/' );
    }

    if ( is_home() ) {
        $posts_page_id = (int) get_option( 'page_for_posts' );
        if ( $posts_page_id > 0 ) {
            $url = get_permalink( $posts_page_id );
            if ( is_string( $url ) && $url !== '' ) {
                return $url;
            }
        }
        return home_url( '/' );
    }

    global $wp;
    $request = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
    if ( $request !== '' ) {
        return home_url( user_trailingslashit( $request ) );
    }

    if ( ! empty( $_SERVER['HTTP_HOST'] ) && isset( $_SERVER['REQUEST_URI'] ) ) {
        $scheme = is_ssl() ? 'https://' : 'http://';
        return $scheme . $_SERVER['HTTP_HOST'] . strtok( (string) $_SERVER['REQUEST_URI'], '#' );
    }

    return home_url( '/' );
}

/**
 * いま開いているページの共有テキスト
 */
function mytheme_get_share_page_text(): string {
    if ( is_singular() ) {
        $title = get_the_title();
        if ( is_string( $title ) && $title !== '' ) {
            return wp_strip_all_tags( $title );
        }
    }

    $document_title = wp_get_document_title();
    if ( is_string( $document_title ) && $document_title !== '' ) {
        return wp_strip_all_tags( $document_title );
    }

    return (string) get_bloginfo( 'name' );
}

/**
 * LINE Social Plugins の共有URL（PC/スマホ両対応）
 */
function mytheme_build_line_share_url( string $url = '', string $text = '' ): string {
    $url  = $url !== '' ? $url : mytheme_get_share_page_url();
    $text = $text !== '' ? $text : mytheme_get_share_page_text();
    $message = trim( $text . "\n" . $url );

    // スマホはLINEアプリの送信画面を開く。line.me/R をPCで使うと url が空のまま公式のログイン画面へ飛ぶ。
    if ( function_exists( 'wp_is_mobile' ) && wp_is_mobile() ) {
        return 'https://line.me/R/msg/text/?' . rawurlencode( $message );
    }

    return add_query_arg(
        [
            'url' => $url,
        ],
        'https://social-plugins.line.me/lineit/share'
    );
}

/**
 * SNSシェアボタンを表示（コンテンツ内用）
 */
function mytheme_sns_share_buttons() {
    $url = mytheme_get_share_page_url();
    $title = mytheme_get_share_page_text();

    $twitter_url = add_query_arg(
        [
            'url'  => $url,
            'text' => $title,
        ],
        'https://twitter.com/intent/tweet'
    );
    $facebook_url = add_query_arg( [ 'u' => $url ], 'https://www.facebook.com/sharer/sharer.php' );
    $line_url = mytheme_build_line_share_url( $url, $title );

    ?>
    <div class="sns-share">
        <span class="sns-share-label">シェア：</span>
        <div class="sns-share-buttons">
            <a href="<?php echo esc_url($twitter_url); ?>" 
               class="sns-share-btn twitter" 
               target="_blank" 
               rel="noopener noreferrer"
               aria-label="Xでシェア">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                </svg>
            </a>
            
            <a href="<?php echo esc_url($facebook_url); ?>" 
               class="sns-share-btn facebook" 
               target="_blank" 
               rel="noopener noreferrer"
               aria-label="Facebookでシェア">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
            </a>
            
            <a href="<?php echo esc_url($line_url); ?>" 
               class="sns-share-btn line" 
               target="_blank" 
               rel="noopener noreferrer"
               aria-label="LINEでシェア">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>
                </svg>
            </a>
        </div>
    </div>
    <?php
}

/**
 * ヘッダーメニュー用のSNSシェアドロップダウンを表示
 */
function mytheme_header_sns_share_menu() {
    $url = mytheme_get_share_page_url();
    $title = mytheme_get_share_page_text();

    $twitter_url = add_query_arg(
        [
            'url'  => $url,
            'text' => $title,
        ],
        'https://twitter.com/intent/tweet'
    );
    $facebook_url = add_query_arg( [ 'u' => $url ], 'https://www.facebook.com/sharer/sharer.php' );
    $line_url = mytheme_build_line_share_url( $url, $title );

    echo '<div class="sns-share-menu-wrapper">' .
         '<button class="sns-share-menu-toggle" aria-expanded="false" aria-label="シェアする">' .
         '<svg class="sns-share-menu-toggle__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' .
         '<circle cx="18" cy="5" r="3"></circle>' .
         '<circle cx="6" cy="12" r="3"></circle>' .
         '<circle cx="18" cy="19" r="3"></circle>' .
         '<line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>' .
         '<line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>' .
         '</svg>' .
         '<span>シェアする</span>' .
         '</button>' .
         '<div class="sns-share-dropdown">' .
         '<a href="' . esc_url($twitter_url) . '" class="sns-share-dropdown-item twitter" target="_blank" rel="noopener noreferrer">' .
         '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">' .
         '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>' .
         '</svg>' .
         '<span class="sns-share-dropdown-item__text">X (Twitter)</span>' .
         '</a>' .
         '<a href="' . esc_url($facebook_url) . '" class="sns-share-dropdown-item facebook" target="_blank" rel="noopener noreferrer">' .
         '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">' .
         '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>' .
         '</svg>' .
         '<span class="sns-share-dropdown-item__text">Facebook</span>' .
         '</a>' .
         '<a href="' . esc_url($line_url) . '" class="sns-share-dropdown-item line" target="_blank" rel="noopener noreferrer">' .
         '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor">' .
         '<path d="M19.365 9.863c.349 0 .63.285.63.631 0 .345-.281.63-.63.63H17.61v1.125h1.755c.349 0 .63.283.63.63 0 .344-.281.629-.63.629h-2.386c-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63h2.386c.346 0 .627.285.627.63 0 .349-.281.63-.63.63H17.61v1.125h1.755zm-3.855 3.016c0 .27-.174.51-.432.596-.064.021-.133.031-.199.031-.211 0-.391-.09-.51-.25l-2.443-3.317v2.94c0 .344-.279.629-.631.629-.346 0-.626-.285-.626-.629V8.108c0-.27.173-.51.43-.595.06-.023.136-.033.194-.033.195 0 .375.104.495.254l2.462 3.33V8.108c0-.345.282-.63.63-.63.345 0 .63.285.63.63v4.771zm-5.741 0c0 .344-.282.629-.631.629-.345 0-.627-.285-.627-.629V8.108c0-.345.282-.63.63-.63.346 0 .628.285.628.63v4.771zm-2.466.629H4.917c-.345 0-.63-.285-.63-.629V8.108c0-.345.285-.63.63-.63.348 0 .63.285.63.63v4.141h1.756c.348 0 .629.283.629.63 0 .344-.282.629-.629.629M24 10.314C24 4.943 18.615.572 12 .572S0 4.943 0 10.314c0 4.811 4.27 8.842 10.035 9.608.391.082.923.258 1.058.59.12.301.079.766.038 1.08l-.164 1.02c-.045.301-.24 1.186 1.049.645 1.291-.539 6.916-4.078 9.436-6.975C23.176 14.393 24 12.458 24 10.314"/>' .
         '</svg>' .
         '<span class="sns-share-dropdown-item__text">LINE</span>' .
         '</a>' .
         '</div>' .
         '</div>';
}

/**
 * ヘッダー用の汎用ドロップダウンメニューを表示
 */
function mytheme_render_header_dropdown_menu($args = []) {
    $defaults = [
        'label'          => '',
        'aria_label'     => '',
        'items'          => [],
        'wrapper_class'  => '',
        'button_class'   => '',
        'is_current'     => false,
    ];
    $args = wp_parse_args($args, $defaults);

    $label = trim((string) $args['label']);
    $items = is_array($args['items']) ? $args['items'] : [];
    if ( $label === '' || empty($items) ) {
        return;
    }

    $wrapper_classes = ['sns-share-menu-wrapper', 'site-nav__dropdown'];
    if ( $args['wrapper_class'] !== '' ) {
        $wrapper_classes[] = (string) $args['wrapper_class'];
    }
    if ( ! empty($args['is_current']) ) {
        $wrapper_classes[] = 'site-nav__dropdown--current';
    }

    $button_classes = ['sns-share-menu-toggle', 'site-nav__action-toggle'];
    if ( $args['button_class'] !== '' ) {
        $button_classes[] = (string) $args['button_class'];
    }

    echo '<div class="' . esc_attr(implode(' ', $wrapper_classes)) . '">';
    echo '<button type="button" class="' . esc_attr(implode(' ', $button_classes)) . '" aria-expanded="false" aria-label="' . esc_attr((string) ($args['aria_label'] ?: $label . 'メニュー')) . '">';
    echo '<span>' . esc_html($label) . '</span>';
    echo '<svg class="site-nav__action-caret" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>';
    echo '</button>';
    echo '<div class="sns-share-dropdown site-nav__dropdown-panel">';

    foreach ( $items as $item ) {
        $item_label = isset($item['label']) ? trim((string) $item['label']) : '';
        $item_url = isset($item['url']) ? (string) $item['url'] : '';
        if ( $item_label === '' || $item_url === '' ) {
            continue;
        }

        $item_classes = ['sns-share-dropdown-item', 'site-nav__dropdown-item'];
        if ( ! empty($item['is_external']) ) {
            $item_classes[] = 'site-nav__dropdown-item--external';
        }
        if ( ! empty($item['is_current']) ) {
            $item_classes[] = 'site-nav__dropdown-item--current';
        }

        $target = ! empty($item['is_external']) ? ' target="_blank"' : '';
        $rel = ! empty($item['is_external']) ? ' rel="noopener noreferrer external"' : '';

        echo '<a href="' . esc_url($item_url) . '" class="' . esc_attr(implode(' ', $item_classes)) . '"' . $target . $rel . '>';
        echo '<span class="sns-share-dropdown-item__text">' . esc_html($item_label) . '</span>';
        echo '</a>';
    }

    echo '</div></div>';
}

/**
 * ヘッダー（ナビ）に「SNS」ドロップダウンを表示（アカウントへのリンク）
 */
function mytheme_header_sns_links_menu() {
    $links = [
        [
            'key'   => 'youtube',
            'label' => 'YouTube',
            'url'   => 'https://www.youtube.com/channel/UCneL0l9RfNdLdBJXvc0UZYQ',
            'icon'  => '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6z"/></svg>',
        ],
        [
            'key'   => 'instagram',
            'label' => 'Instagram',
            'url'   => 'https://www.instagram.com/k5.fujisawa.shonan/',
            'icon'  => '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm10 2H7a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3zm-5 3.5A5.5 5.5 0 1 1 6.5 13 5.5 5.5 0 0 1 12 7.5zm0 2A3.5 3.5 0 1 0 15.5 13 3.5 3.5 0 0 0 12 9.5zm6.25-2.6a1.1 1.1 0 1 1-1.1-1.1 1.1 1.1 0 0 1 1.1 1.1z"/></svg>',
        ],
        [
            'key'   => 'twitter',
            'label' => 'X (Twitter)',
            'url'   => 'https://x.com/K5fujisawa',
            'icon'  => '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>',
        ],
        [
            'key'   => 'tiktok',
            'label' => 'TikTok',
            'url'   => 'https://www.tiktok.com/@k5fujiwara',
            'icon'  => '<svg class="sns-share-dropdown-item__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 2h-3.4v13.4a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.4 6.3V8.6a8 8 0 0 0 4.7 1.5V6.7a4.7 4.7 0 0 1-4.7-4.7z"/></svg>',
        ],
    ];

    echo '<div class="sns-share-menu-wrapper sns-links-menu-wrapper">' .
         '<button class="sns-share-menu-toggle sns-links-menu-toggle" aria-expanded="false" aria-label="SNSメニュー">' .
         // アカウント/フォロー系のアイコン（シェア用と区別）
         '<svg class="sns-share-menu-toggle__icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
         '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>' .
         '<circle cx="12" cy="7" r="4"></circle>' .
         '</svg>' .
         '<span>SNS</span>' .
         '</button>' .
         '<div class="sns-share-dropdown">';

    foreach ( $links as $l ) {
        $key = $l['key'];
        $url = $l['url'];
        $label = $l['label'];
        $icon = $l['icon'];
        echo '<a href="' . esc_url($url) . '" class="sns-share-dropdown-item ' . esc_attr($key) . '" target="_blank" rel="noopener noreferrer">' .
             $icon .
             '<span class="sns-share-dropdown-item__text">' . esc_html($label) . '</span>' .
             '</a>';
    }

    echo '</div></div>';
}

/**
 * ヘッダー（ナビ）に「更新情報」ドロップダウンを表示
 */
function mytheme_header_updates_menu() {
    $news_url = function_exists('get_post_type_archive_link')
        ? get_post_type_archive_link('news')
        : '';
    if ( ! $news_url ) {
        $news_url = home_url('/news/');
    }

    mytheme_render_header_dropdown_menu([
        'label'      => '更新情報',
        'aria_label' => '更新情報メニュー',
        'is_current' => is_post_type_archive('news') || is_singular('news'),
        'items'      => [
            [
                'label'      => 'お知らせ',
                'url'        => $news_url,
                'is_current' => is_post_type_archive('news') || is_singular('news'),
            ],
        ],
    ]);
}

/**
 * ヘッダー（ナビ）に「発信」ドロップダウンを表示
 */
function mytheme_header_channels_menu() {
    mytheme_render_header_dropdown_menu([
        'label'      => '発信',
        'aria_label' => '外部発信メニュー',
        'items'      => [
            [
                'label'       => 'note',
                'url'         => 'https://note.com/k5fujiwara',
                'is_external' => true,
            ],
            [
                'label'       => 'YouTube',
                'url'         => 'https://www.youtube.com/channel/UCneL0l9RfNdLdBJXvc0UZYQ',
                'is_external' => true,
            ],
        ],
    ]);
}
