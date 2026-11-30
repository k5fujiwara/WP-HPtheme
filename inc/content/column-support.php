<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 学習コラムの分類 = 管理画面の投稿カテゴリー（キーはカテゴリースラッグ）
 * 'review-required' はカテゴリー未設定の記事用の受け皿（タブには出さない）
 */
function mytheme_get_learning_column_themes(): array {
    static $themes = null;
    if ( $themes !== null ) return $themes;

    // 既存カテゴリーの色。未知のカテゴリーには残りの色を順に割り当てる
    $known_classes = [
        'education'        => 'is-theme-education-learning',
        'programming'      => 'is-theme-ai-programming',
        'self-development' => 'is-theme-learning-work',
    ];
    $spare_classes = ['is-theme-information-data', 'is-theme-qualification-career'];

    $themes = [];
    $terms = get_terms([
        'taxonomy'   => 'category',
        'hide_empty' => false,
        'orderby'    => 'term_id',
        'order'      => 'ASC',
    ]);
    foreach ( is_array($terms) ? $terms : [] as $term ) {
        $slug = (string) $term->slug;
        if ( $slug === 'uncategorized' || (int) $term->term_id === 1 ) continue;
        $themes[$slug] = [
            'label'       => (string) $term->name,
            'class'       => $known_classes[$slug] ?? (array_shift($spare_classes) ?? 'is-theme-default'),
            'description' => trim(wp_strip_all_tags((string) $term->description)),
            'term_id'     => (int) $term->term_id,
        ];
    }

    $themes['review-required'] = [
        'label'       => '学習コラム',
        'class'       => 'is-theme-default',
        'description' => '',
        'term_id'     => 0,
    ];
    return $themes;
}

function mytheme_normalize_learning_column_theme($theme): string {
    $theme = sanitize_key((string) $theme);
    // 旧テーマ（タグから自動判定していた5分類）の URL をカテゴリーへ寄せる
    $aliases = [
        'education-learning'   => 'education',
        'ai-programming'       => 'programming',
        'information-data'     => 'programming',
        'info-data'            => 'programming',
        'qualification-career' => 'self-development',
        'learning-work'        => 'self-development',
    ];
    $themes = mytheme_get_learning_column_themes();
    if ( ! isset($themes[$theme]) && isset($aliases[$theme]) ) {
        $theme = $aliases[$theme];
    }
    return isset($themes[$theme]) ? $theme : '';
}

/**
 * 記事の表示カテゴリー（複数ある場合は1つ目）
 */
function mytheme_get_learning_column_theme_slug($post_id): string {
    $post_id = (int) $post_id;
    if ( $post_id <= 0 ) return 'review-required';

    $themes = mytheme_get_learning_column_themes();
    foreach ( (array) get_the_category($post_id) as $cat ) {
        $slug = isset($cat->slug) ? (string) $cat->slug : '';
        if ( $slug !== '' && $slug !== 'review-required' && isset($themes[$slug]) ) {
            return $slug;
        }
    }

    return 'review-required';
}

function mytheme_get_learning_column_theme_meta($post_id): array {
    $themes = mytheme_get_learning_column_themes();
    $slug = mytheme_get_learning_column_theme_slug($post_id);
    $meta = $themes[$slug] ?? $themes['review-required'];
    $meta['slug'] = $slug;
    return $meta;
}

function mytheme_get_learning_column_author_name($post_id = 0): string {
    return '藤原圭吾';
}

function mytheme_learning_column_modified_timestamp($post_id): int {
    $post_id = (int) $post_id;
    $explicit = trim((string) get_post_meta($post_id, '_mytheme_post_updated_at', true));
    if ( $explicit === '' ) return 0;

    $timestamp = strtotime($explicit);
    if ( ! $timestamp ) return 0;

    $published = (int) get_the_time('U', $post_id);
    if ( $published > 0 && gmdate('Y-m-d', $timestamp) === get_the_date('Y-m-d', $post_id) ) {
        return 0;
    }

    return (int) $timestamp;
}

function mytheme_learning_column_modified_date($post_id, string $format = ''): string {
    $timestamp = mytheme_learning_column_modified_timestamp($post_id);
    if ( $timestamp <= 0 ) return '';
    $format = $format !== '' ? $format : get_option('date_format');
    return wp_date($format, $timestamp);
}

function mytheme_learning_column_modified_datetime($post_id): string {
    $timestamp = mytheme_learning_column_modified_timestamp($post_id);
    return $timestamp > 0 ? wp_date(DATE_W3C, $timestamp) : '';
}

function mytheme_get_learning_column_legacy_category_theme_map(): array {
    $map = [];
    foreach ( array_keys(mytheme_get_learning_column_themes()) as $slug ) {
        if ( $slug !== 'review-required' ) $map[$slug] = $slug;
    }
    return $map;
}

/**
 * カテゴリーに属する公開記事ID（新しい順）。複数カテゴリーの記事はそれぞれに含まれる
 */
function mytheme_get_learning_column_theme_post_ids(string $theme): array {
    $theme = mytheme_normalize_learning_column_theme($theme);
    if ( $theme === '' || $theme === 'review-required' ) return [];

    $cache_key = 'mytheme_lc_theme_ids_v2_' . $theme;
    $cached = get_transient($cache_key);
    if ( is_array($cached) ) {
        return array_values(array_filter(array_map('intval', $cached)));
    }

    $ids = get_posts([
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'fields'                 => 'ids',
        'posts_per_page'         => -1,
        'orderby'                => 'date',
        'order'                  => 'DESC',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
        'tax_query'              => [
            [
                'taxonomy'         => 'category',
                'field'            => 'slug',
                'terms'            => [$theme],
                'include_children' => true,
            ],
        ],
    ]);
    $ids = array_values(array_filter(array_map('intval', (array) $ids)));

    set_transient($cache_key, $ids, 30 * MINUTE_IN_SECONDS);
    return $ids;
}

function mytheme_purge_learning_column_theme_cache($post_id = 0, $post = null, $update = false): void {
    if ( $post && isset($post->post_type) && $post->post_type !== 'post' ) return;
    foreach ( array_keys(mytheme_get_learning_column_themes()) as $theme ) {
        delete_transient('mytheme_lc_theme_ids_v2_' . $theme);
    }
}
add_action('save_post', 'mytheme_purge_learning_column_theme_cache', 10, 3);
add_action('deleted_post', 'mytheme_purge_learning_column_theme_cache');
add_action('created_category', 'mytheme_purge_learning_column_theme_cache');
add_action('edited_category', 'mytheme_purge_learning_column_theme_cache');
add_action('delete_category', 'mytheme_purge_learning_column_theme_cache');

function mytheme_parse_post_references($post_id): array {
    $raw = trim((string) get_post_meta((int) $post_id, '_mytheme_post_references', true));
    if ( $raw === '' ) return [];

    $items = json_decode($raw, true);
    if ( ! is_array($items) ) {
        $items = [];
        foreach ( preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line ) {
            $line = trim((string) $line);
            if ( $line === '' ) continue;
            $parts = array_map('trim', explode('|', $line));
            $items[] = [
                'title'        => $parts[0] ?? '',
                'url'          => $parts[1] ?? '',
                'organization' => $parts[2] ?? '',
            ];
        }
    }

    $normalized = [];
    foreach ( $items as $item ) {
        if ( ! is_array($item) ) continue;
        $title = trim((string) ($item['title'] ?? ''));
        $url = trim((string) ($item['url'] ?? ''));
        $organization = trim((string) ($item['organization'] ?? ''));
        if ( $title === '' || $url === '' ) continue;
        $normalized[] = [
            'title'        => $title,
            'url'          => esc_url_raw($url),
            'organization' => $organization,
        ];
    }

    return $normalized;
}

function mytheme_render_post_references($post_id): void {
    $references = mytheme_parse_post_references($post_id);
    if ( empty($references) ) return;
    ?>
    <section class="post-references" aria-labelledby="post-references-title">
        <h2 id="post-references-title" class="post-references__title">参考資料</h2>
        <ul class="post-references__list">
            <?php foreach ( $references as $ref ) : ?>
                <li class="post-references__item">
                    <?php if ( $ref['organization'] !== '' ) : ?>
                        <span class="post-references__org"><?php echo esc_html($ref['organization']); ?></span>
                    <?php endif; ?>
                    <a class="post-references__link" href="<?php echo esc_url($ref['url']); ?>" target="_blank" rel="noopener noreferrer external">
                        <?php echo esc_html($ref['title']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
}

function mytheme_render_learning_column_author_box(): void {
    $about_url = function_exists('mytheme_get_page_url_by_path')
        ? mytheme_get_page_url_by_path('about', home_url('/about/'))
        : home_url('/about/');
    ?>
    <section class="post-author-box" aria-labelledby="post-author-box-title">
        <p class="post-author-box__eyebrow">運営者</p>
        <h2 id="post-author-box-title" class="post-author-box__name">藤原圭吾</h2>
        <p class="post-author-box__text">教育・プログラミング・情報Ⅰ・AI活用などを中心に、実際に学び・試した内容をこのサイトに整理しています。</p>
        <div class="post-author-box__links">
            <a class="post-author-box__primary" href="<?php echo esc_url($about_url); ?>">詳しいプロフィール</a>
        </div>
        <div class="post-author-note">
            <p class="post-author-note__text">ここにあるのは整理した記事です。考えている途中や、現場で感じたことは note に書いています。</p>
            <a class="note-cta" href="<?php echo esc_url('https://note.com/k5fujiwara?utm_source=info-study&utm_medium=referral&utm_campaign=column_end'); ?>" target="_blank" rel="noopener noreferrer external">note を読む</a>
        </div>
    </section>
    <?php
}

function mytheme_register_learning_column_meta_fields(): void {
    register_post_meta('post', '_mytheme_post_updated_at', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'sanitize_callback' => 'sanitize_text_field',
        'auth_callback'     => function() {
            return current_user_can('edit_posts');
        },
    ]);
    register_post_meta('post', '_mytheme_post_references', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'sanitize_callback' => 'wp_kses_post',
        'auth_callback'     => function() {
            return current_user_can('edit_posts');
        },
    ]);
}
add_action('init', 'mytheme_register_learning_column_meta_fields');

/**
 * 学習コラム用のカテゴリを用意（冪等）
 * - 教育系 / プログラミング / 自己啓発
 * - 未分類（Uncategorized）を避けるため、デフォルトカテゴリも設定（未設定/初期値のみ）
 */
function mytheme_ensure_column_categories() {
    // Gutenberg/REST中に走ると「予期しないエラー」になり得るため、管理画面でのみ実行
    if ( function_exists('wp_doing_ajax') && wp_doing_ajax() ) return;
    if ( defined('REST_REQUEST') && REST_REQUEST ) return;
    if ( ! is_admin() ) return;
    if ( ! current_user_can('manage_categories') ) return;
    // 何度も走らせない（重い処理＋削除を含むため）
    if ( get_option('mytheme_column_categories_done') ) return;

    if ( ! function_exists('wp_insert_term') ) return;

    $cats = [
        [
            'name' => '教育・学習',
            'slug' => 'education',
        ],
        [
            'name' => 'AI・プログラミング',
            'slug' => 'programming',
        ],
        [
            'name' => '学習法・仕事術',
            'slug' => 'self-development',
        ],
    ];

    $created_ids = [];
    foreach ( $cats as $c ) {
        $slug = (string) $c['slug'];
        $name = (string) $c['name'];

        $term = get_term_by('slug', $slug, 'category');
        if ( $term && ! is_wp_error($term) ) {
            $created_ids[$slug] = (int) $term->term_id;
            continue;
        }

        $res = wp_insert_term($name, 'category', [
            'slug' => $slug,
        ]);
        if ( is_wp_error($res) ) continue;

        if ( isset($res['term_id']) ) {
            $created_ids[$slug] = (int) $res['term_id'];
        }
    }

    // デフォルトカテゴリが未分類（通常 term_id=1）のままなら、教育系に変更
    // 既に別カテゴリをデフォルトにしている場合は尊重する
    $default_cat = (int) get_option('default_category');
    if ( $default_cat === 1 && ! empty($created_ids['education']) ) {
        update_option('default_category', (int) $created_ids['education']);
    }

    // Uncategorized を「なし」にする
    // - 1) 既存投稿のカテゴリ付け替え（教育系へ）
    // - 2) デフォルトカテゴリが切り替わっていれば削除（可能なら）
    $uncat = get_term_by('slug', 'uncategorized', 'category');
    $education_id = ! empty($created_ids['education']) ? (int) $created_ids['education'] : 0;
    if ( $uncat && ! is_wp_error($uncat) && $education_id ) {
        $uncat_id = (int) $uncat->term_id;

        // Uncategorized が付いた投稿を教育系へ寄せる（重複は許可）
        $post_ids = get_posts([
            'post_type'      => 'post',
            'post_status'    => 'any',
            'fields'         => 'ids',
            'posts_per_page' => -1,
            'tax_query'      => [
                [
                    'taxonomy' => 'category',
                    'field'    => 'term_id',
                    'terms'    => [$uncat_id],
                ],
            ],
        ]);
        if ( is_array($post_ids) ) {
            foreach ( $post_ids as $pid ) {
                $pid = (int) $pid;
                if ( $pid <= 0 ) continue;
                // Uncategorized を外し、教育系を付ける
                wp_set_post_categories($pid, [$education_id], false);
            }
        }

        // デフォルトカテゴリが Uncategorized でなければ、Uncategorized を削除
        $default_cat = (int) get_option('default_category');
        if ( $default_cat !== $uncat_id ) {
            // 失敗してもサイト表示に影響しないように握りつぶす（管理画面で削除してもOK）
            if ( function_exists('wp_delete_term') ) {
                @wp_delete_term($uncat_id, 'category');
            }
        }
    }

    update_option('mytheme_column_categories_done', 1);
}

/**
 * 投稿カテゴリー名を新しい名前へ1回だけ変更（スラッグ＝URLは変えない）
 * 変更後に管理画面で付けた名前は上書きしない
 */
function mytheme_rename_column_categories_once(): void {
    if ( get_option('mytheme_column_categories_renamed_v1') ) return;

    $renames = [
        'education'        => ['from' => '教育系', 'to' => '教育・学習'],
        'programming'      => ['from' => 'プログラミング', 'to' => 'AI・プログラミング'],
        'self-development' => ['from' => '自己啓発', 'to' => '学習法・仕事術'],
    ];
    foreach ( $renames as $slug => $names ) {
        $term = get_term_by('slug', $slug, 'category');
        if ( ! $term || is_wp_error($term) || $term->name !== $names['from'] ) continue;
        wp_update_term((int) $term->term_id, 'category', ['name' => $names['to']]);
    }

    update_option('mytheme_column_categories_renamed_v1', 1);
}
add_action('init', 'mytheme_rename_column_categories_once', 20);
// サブタイトル機能はSEO必須ではないため撤去（必要なら後から復活可能）

/**
 * 辞書アーカイブURLを取得
 */
function mytheme_get_dictionary_archive_url(): string {
    $url = function_exists('get_post_type_archive_link')
        ? get_post_type_archive_link('dictionary')
        : '';

    if ( ! $url ) {
        $url = home_url('/dictionary/');
    }

    return (string) $url;
}

/**
 * 学習コラム導線ブロック（検索 + 辞書）を表示
 */
function mytheme_render_learning_column_toolbox(string $context = 'archive'): void {
    $context = $context === 'single' ? 'single' : 'archive';
    $dictionary_url = mytheme_get_dictionary_archive_url();

    if ( $context === 'single' ) {
        $eyebrow = 'Learning Tools';
        $summary_title = '記事を検索したい方はここから！';
        $search_title = '記事をキーワードで探す';
        $search_text = '関連記事や、今の内容に近いテーマをすぐに検索できます。';
        $search_hint = '例: AI / 情報Ⅰ / Python / 統計 / 資格 / 学習法';
        $dictionary_title = '辞書から理解を深める';
        $dictionary_text = '本文中で気になった概念やキーワードを、辞書ページで一覧から確認できます。';
        $dictionary_cta = '辞書を見る';
    } else {
        $eyebrow = 'Learning Tools';
        $summary_title = '記事を検索したい方はここから！';
        $search_title = '記事を検索する';
        $search_text = '読みたいテーマが決まっているときは、キーワード検索から始めるのが最短です。';
        $search_hint = '例: AI / 情報Ⅰ / Python / 統計 / 資格 / 学習法';
        $dictionary_title = '辞書からたどる';
        $dictionary_text = '学習コラムに登場する重要語句をまとめています。基礎から整理したいときに便利です。';
        $dictionary_cta = '辞書ページへ';
    }

    ob_start();
    get_search_form();
    $search_form = (string) ob_get_clean();
    ?>
    <section class="learning-column-toolbox learning-column-toolbox--<?php echo esc_attr($context); ?>" aria-label="学習コラムの検索と辞書導線">
        <details class="learning-column-toolbox__details">
            <summary class="learning-column-toolbox__summary">
                <span class="learning-column-toolbox__summary-eyebrow"><?php echo esc_html($eyebrow); ?></span>
                <h2 class="learning-column-toolbox__summary-title"><?php echo esc_html($summary_title); ?></h2>
                <span class="learning-column-toolbox__summary-toggle" aria-hidden="true">
                    <span class="learning-column-toolbox__summary-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"></path>
                        </svg>
                    </span>
                </span>
            </summary>

            <div class="learning-column-toolbox__content">
                <div class="learning-column-toolbox__grid">
                    <div class="learning-column-toolbox__search learning-column-toolbox__panel">
                        <div class="learning-column-toolbox__panel-head">
                            <span class="learning-column-toolbox__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="11" cy="11" r="7"></circle>
                                    <path d="m20 20-3.5-3.5"></path>
                                </svg>
                            </span>
                            <p class="learning-column-toolbox__label">記事を検索</p>
                        </div>
                        <p class="learning-column-toolbox__panel-text"><?php echo esc_html($search_text); ?></p>
                        <?php echo $search_form; ?>
                        <p class="learning-column-toolbox__search-hint"><?php echo esc_html($search_hint); ?></p>
                    </div>

                    <div class="learning-column-toolbox__dictionary learning-column-toolbox__panel learning-column-toolbox__panel--dictionary">
                        <div class="learning-column-toolbox__panel-head">
                            <span class="learning-column-toolbox__icon learning-column-toolbox__icon--dictionary" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15.5A2.5 2.5 0 0 0 17.5 16H4z"></path>
                                    <path d="M6.5 3v13"></path>
                                    <path d="M8.5 7H16"></path>
                                    <path d="M8.5 11H14"></path>
                                </svg>
                            </span>
                            <p class="learning-column-toolbox__label">辞書から探す</p>
                        </div>
                        <p class="learning-column-toolbox__panel-text"><?php echo esc_html($dictionary_text); ?></p>
                        <a class="learning-column-toolbox__card-link" href="<?php echo esc_url($dictionary_url); ?>">
                            <?php echo esc_html($dictionary_cta); ?>
                            <svg class="learning-column-toolbox__card-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </details>
    </section>
    <?php
}

/**
 * 目次（TOC）ショートコード
 * - 投稿本文の h2/h3 を抽出して自動生成
 * - 見出しにidが無ければ自動付与（the_content側で付与）
 */
function mytheme_toc_heading_id(string $text, array &$used): string {
    $text = trim(wp_strip_all_tags($text));
    $id = sanitize_title($text);
    if ( $id === '' ) {
        $id = 'h-' . substr(md5($text), 0, 10);
    }
    $base = $id;
    $i = 2;
    while ( isset($used[$id]) ) {
        $id = $base . '-' . $i;
        $i++;
    }
    $used[$id] = true;
    return $id;
}

function mytheme_shortcode_toc(): string {
    if ( ! is_singular('post') ) return '';
    $post_id = get_queried_object_id();
    if ( ! $post_id ) return '';

    $raw = (string) get_post_field('post_content', $post_id);
    if ( $raw === '' ) return '';

    if ( ! preg_match_all('/<h([2-3])([^>]*)>(.*?)<\/h\\1>/is', $raw, $m, PREG_SET_ORDER) ) {
        return '';
    }

    $used = [];
    $items = [];
    foreach ( $m as $h ) {
        $level = (int) $h[1];
        $attrs = (string) $h[2];
        $inner = (string) $h[3];
        $label = trim(wp_strip_all_tags($inner));
        if ( $label === '' ) continue;

        // 既に id がある場合はそれを尊重
        $id = '';
        if ( preg_match('/\\sid=(["\'])([^"\']+)\\1/i', $attrs, $mm) ) {
            $id = (string) $mm[2];
            $used[$id] = true;
        } else {
            $id = mytheme_toc_heading_id($label, $used);
        }

        $items[] = [
            'level' => $level,
            'id'    => $id,
            'label' => $label,
        ];
    }

    if ( count($items) < 2 ) return '';

    // デフォルトは「閉じる」。見たい人だけクリックで開く。
    $html = '<details class="mytheme-toc" data-mytheme-toc>';
    $html .= '<summary class="mytheme-toc__summary"><span class="mytheme-toc__summary-text">目次</span><span class="mytheme-toc__chevron" aria-hidden="true"></span></summary>';
    $html .= '<nav class="mytheme-toc__nav" aria-label="目次"><ul class="mytheme-toc__list">';
    foreach ( $items as $it ) {
        $li_class = $it['level'] === 3 ? ' class="mytheme-toc__item mytheme-toc__item--h3"' : ' class="mytheme-toc__item"';
        $html .= '<li' . $li_class . '><a class="mytheme-toc__link" href="#' . esc_attr($it['id']) . '">' . esc_html($it['label']) . '</a></li>';
    }
    $html .= '</ul></nav></details>';

    return $html;
}
add_shortcode('mytheme_toc', 'mytheme_shortcode_toc');

function mytheme_add_heading_ids_for_toc($content) {
    if ( is_admin() ) return $content;
    if ( ! is_singular('post') ) return $content;

    $used = [];
    return preg_replace_callback('/<h([2-3])([^>]*)>(.*?)<\/h\\1>/is', function($m) use (&$used) {
        $level = (string) $m[1];
        $attrs = (string) $m[2];
        $inner = (string) $m[3];

        // 既に id がある場合はそのまま
        if ( preg_match('/\\sid=(["\'])([^"\']+)\\1/i', $attrs, $mm) ) {
            $used[(string) $mm[2]] = true;
            return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
        }

        $label = trim(wp_strip_all_tags($inner));
        if ( $label === '' ) {
            return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
        }

        $id = mytheme_toc_heading_id($label, $used);
        return '<h' . $level . $attrs . ' id="' . esc_attr($id) . '">' . $inner . '</h' . $level . '>';
    }, $content);
}
add_filter('the_content', 'mytheme_add_heading_ids_for_toc', 15);

/**
 * 表の各セルに見出し名を持たせ、狭い画面では列を潰さず1項目ずつ読めるようにする
 */
function mytheme_add_table_header_labels($content) {
    if ( is_admin() || ! is_string($content) || stripos($content, '<table') === false ) {
        return $content;
    }

    return preg_replace_callback('/<table\b[^>]*>.*?<\/table>/is', 'mytheme_label_table_html', $content);
}
add_filter('the_content', 'mytheme_add_table_header_labels', 12);

function mytheme_label_table_html($matches) {
    $table_html = (string) $matches[0];
    if ( ! class_exists('DOMDocument') ) {
        return $table_html;
    }

    $previous = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $loaded = $doc->loadHTML(
        '<?xml encoding="UTF-8"><div id="mytheme-table-root">' . $table_html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    if ( ! $loaded ) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $table_html;
    }

    $root = $doc->getElementById('mytheme-table-root');
    $table = $root ? $root->getElementsByTagName('table')->item(0) : null;
    if ( ! $table ) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $table_html;
    }

    $header_row = null;
    $thead = $table->getElementsByTagName('thead')->item(0);
    if ( $thead ) {
        $header_row = $thead->getElementsByTagName('tr')->item(0);
    }
    if ( ! $header_row ) {
        foreach ( $table->getElementsByTagName('tr') as $row ) {
            $header_row = $row;
            break;
        }
    }
    if ( ! $header_row ) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $table_html;
    }

    $headers = [];
    $col = 0;
    foreach ( $header_row->childNodes as $cell ) {
        if ( ! $cell instanceof DOMElement || ! in_array($cell->nodeName, ['th', 'td'], true) ) {
            continue;
        }
        $span = (int) $cell->getAttribute('colspan');
        if ( $span < 1 ) {
            $span = 1;
        }
        $label = trim(preg_replace('/\s+/u', ' ', $cell->textContent));
        for ( $i = 0; $i < $span; $i++ ) {
            $headers[$col] = $label;
            $col++;
        }
    }
    if ( $headers === [] ) {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        return $table_html;
    }

    foreach ( $table->getElementsByTagName('tr') as $row ) {
        if ( $row === $header_row ) {
            continue;
        }
        if ( $row->parentNode && $row->parentNode->nodeName === 'thead' ) {
            continue;
        }
        $index = 0;
        foreach ( $row->childNodes as $cell ) {
            if ( ! $cell instanceof DOMElement || ! in_array($cell->nodeName, ['th', 'td'], true) ) {
                continue;
            }
            $span = (int) $cell->getAttribute('colspan');
            if ( $span < 1 ) {
                $span = 1;
            }
            $label = isset($headers[$index]) ? (string) $headers[$index] : '';
            if ( $label !== '' && ! $cell->hasAttribute('data-label') ) {
                $cell->setAttribute('data-label', $label);
            }
            $index += $span;
        }
    }

    $html = '';
    if ( $root ) {
        foreach ( $root->childNodes as $child ) {
            $html .= $doc->saveHTML($child);
        }
    }
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return $html !== '' ? $html : $table_html;
}

/**
 * 編集画面で指定した列幅を、公開ページの表へ渡す。
 * 幅はブロックの属性にだけ保存し、表のHTML自体はコアのままにする。
 */
function mytheme_render_table_column_widths($content, $block) {
    if ( ! is_string($content) || ($block['blockName'] ?? '') !== 'core/table' ) {
        return $content;
    }

    $widths = $block['attrs']['columnWidths'] ?? null;
    if ( ! is_array($widths) || count($widths) < 2 || count($widths) > 6 ) {
        return $content;
    }

    $vars = [];
    foreach ( array_values($widths) as $index => $width ) {
        if ( ! is_numeric($width) ) {
            return $content;
        }
        $n = (int) round((float) $width);
        if ( $n < 1 || $n > 100 ) {
            return $content;
        }
        $vars[] = '--mytheme-col-' . ($index + 1) . ':' . $n . '%';
    }

    if ( ! preg_match('/<figure\b[^>]*>/', $content, $match, PREG_OFFSET_CAPTURE) ) {
        return $content;
    }

    $tag = $match[0][0];
    $style = implode(';', $vars);
    if ( preg_match('/\sstyle=("|\')(.*?)\1/s', $tag, $style_match) ) {
        $merged = rtrim($style_match[2], " \t\n\r\0\x0B;");
        $merged = $merged === '' ? $style : $merged . ';' . $style;
        $tag = preg_replace('/\sstyle=("|\')(.*?)\1/s', ' style="' . esc_attr($merged) . '"', $tag, 1);
    } else {
        $tag = preg_replace('/<figure\b/', '<figure style="' . esc_attr($style) . '"', $tag, 1);
    }

    if ( preg_match('/\sclass=("|\')(.*?)\1/s', $tag, $class_match) ) {
        $classes = preg_split('/\s+/', trim($class_match[2])) ?: [];
        if ( ! in_array('mytheme-has-column-widths', $classes, true) ) {
            array_unshift($classes, 'mytheme-has-column-widths');
        }
        $tag = preg_replace('/\sclass=("|\')(.*?)\1/s', ' class="' . esc_attr(implode(' ', $classes)) . '"', $tag, 1);
    } else {
        $tag = preg_replace('/<figure\b/', '<figure class="mytheme-has-column-widths"', $tag, 1);
    }

    return substr_replace($content, $tag, $match[0][1], strlen($match[0][0]));
}
add_filter('render_block', 'mytheme_render_table_column_widths', 10, 2);

function mytheme_enqueue_table_column_editor() {
    $path = get_template_directory() . '/assets/js/table-columns.js';
    if ( ! is_file($path) ) {
        return;
    }

    wp_enqueue_script(
        'mytheme-table-columns',
        get_template_directory_uri() . '/assets/js/table-columns.js',
        ['wp-hooks', 'wp-blocks', 'wp-element', 'wp-compose', 'wp-block-editor', 'wp-components', 'wp-block-library'],
        (string) filemtime($path),
        false
    );

    $edit_post = wp_scripts()->query('wp-edit-post', 'registered');
    if ( $edit_post && ! in_array('mytheme-table-columns', $edit_post->deps, true) ) {
        $edit_post->deps[] = 'mytheme-table-columns';
    }
}
add_action('enqueue_block_editor_assets', 'mytheme_enqueue_table_column_editor');
