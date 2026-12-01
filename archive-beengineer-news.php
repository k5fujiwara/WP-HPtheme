<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>

<article class="page-content beengineer-news-archive-page">
    <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
        <?php mytheme_breadcrumb(); ?>
    <?php endif; ?>

    <?php
    global $wp_query;

    $featured_post = null;
    $paged = max(1, (int) get_query_var('paged'));
    $student_works_url = 'https://beengineer-organization.github.io/vibecoding-gallery/';
    $filter_tabs = function_exists('mytheme_get_beengineer_news_filter_tabs') ? mytheme_get_beengineer_news_filter_tabs() : [];
    $selected_filter = function_exists('mytheme_get_beengineer_news_selected_filter') ? mytheme_get_beengineer_news_selected_filter() : '';
    $archive_url = (string) get_post_type_archive_link('beengineer-news');
    $list_anchor = 'be-news-list';
    $total_posts = (int) $wp_query->found_posts;
    $max_pages = max(1, (int) $wp_query->max_num_pages);

    if ( $paged === 1 && $selected_filter === '' && function_exists('mytheme_get_beengineer_news_featured_post_id') ) {
        $featured_post_id = mytheme_get_beengineer_news_featured_post_id();
        if ( $featured_post_id > 0 ) {
            $featured_post = get_post($featured_post_id);
        }
    }

    $render_card = static function ( WP_Post $post, string $variant = '' ) {
        $post_id = (int) $post->ID;
        $category = function_exists('mytheme_get_beengineer_news_primary_category_label')
            ? mytheme_get_beengineer_news_primary_category_label($post_id)
            : '';
        $category_slug = function_exists('mytheme_get_beengineer_news_primary_category_slug')
            ? mytheme_get_beengineer_news_primary_category_slug($post_id)
            : 'other';
        $excerpt = trim(wp_strip_all_tags(get_the_excerpt($post)));
        if ( mb_strlen($excerpt) > 90 ) {
            $excerpt = mb_substr($excerpt, 0, 89) . '…';
        }
        $classes = [
            'beengineer-news-list-item',
            'beengineer-news-list-item--cat-' . sanitize_html_class($category_slug),
        ];
        if ( $variant !== '' ) {
            $classes[] = 'beengineer-news-list-item--' . $variant;
        }
        ?>
        <article class="<?php echo esc_attr(implode(' ', $classes)); ?>">
            <a class="beengineer-news-list-item__link" href="<?php echo esc_url(get_permalink($post)); ?>">
                <div class="beengineer-news-list-item__thumb">
                    <?php if ( has_post_thumbnail($post) ) : ?>
                        <?php echo get_the_post_thumbnail($post, 'medium_large', ['class' => 'beengineer-news-list-item__image', 'loading' => $variant === 'featured' ? 'eager' : 'lazy']); ?>
                    <?php else : ?>
                        <div class="beengineer-news-list-item__placeholder" aria-hidden="true">
                            <span>BeEngineer</span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="beengineer-news-list-item__body">
                    <div class="beengineer-news-list-item__meta">
                        <?php if ( $category !== '' ) : ?>
                            <span class="beengineer-news-list-item__category"><?php echo esc_html($category); ?></span>
                        <?php endif; ?>
                        <time class="beengineer-news-list-item__date" datetime="<?php echo esc_attr(get_the_date('c', $post)); ?>">
                            <?php echo esc_html(get_the_date('Y.m.d', $post)); ?>
                        </time>
                    </div>

                    <h3 class="beengineer-news-list-item__title"><?php echo esc_html(get_the_title($post)); ?></h3>

                    <?php if ( $excerpt !== '' ) : ?>
                        <p class="beengineer-news-list-item__excerpt"><?php echo esc_html($excerpt); ?></p>
                    <?php endif; ?>

                    <?php if ( $variant === 'featured' ) : ?>
                        <span class="beengineer-news-list-item__more" aria-hidden="true">記事を読む →</span>
                    <?php endif; ?>
                </div>
            </a>
        </article>
        <?php
    };
    ?>

    <header class="page-header beengineer-news-archive__header">
        <div class="beengineer-news-archive__header-text">
            <p class="beengineer-news-archive__eyebrow">BeEngineer Journal</p>
            <h1 class="page-title">BeEngineer通信</h1>
            <p class="beengineer-news-archive__lead">教室の取り組み、教育の考え方、イベントの記録をまとめて発信します。</p>
        </div>
        <a class="beengineer-news-archive__works-link" href="<?php echo esc_url($student_works_url); ?>" target="_blank" rel="noopener noreferrer external">
            体験生の作品を見る<span class="screen-reader-text">（新しいタブで開きます）</span>
        </a>
    </header>

    <div class="page-body">
        <?php if ( $featured_post instanceof WP_Post ) : ?>
            <section class="beengineer-news-featured" aria-labelledby="be-news-featured-title">
                <div class="beengineer-news-section-head">
                    <h2 id="be-news-featured-title" class="beengineer-news-section-head__title">BeEngineerとは</h2>
                    <span class="beengineer-news-featured__badge">固定記事</span>
                </div>
                <?php $render_card($featured_post, 'featured'); ?>
            </section>
        <?php endif; ?>

        <section id="<?php echo esc_attr($list_anchor); ?>" class="beengineer-news-latest" aria-labelledby="be-news-latest-title">
            <div class="beengineer-news-section-head">
                <h2 id="be-news-latest-title" class="beengineer-news-section-head__title">最新の記事</h2>
                <p class="beengineer-news-latest__count">
                    全<?php echo esc_html(number_format_i18n($total_posts)); ?>件<span class="beengineer-news-latest__pages">（<?php echo esc_html($paged . ' / ' . $max_pages); ?>ページ）</span>
                </p>
            </div>

            <?php if ( ! empty($filter_tabs) ) : ?>
                <nav class="beengineer-news-tabs" aria-label="カテゴリで絞り込み">
                    <a class="beengineer-news-tabs__item" href="<?php echo esc_url($archive_url . '#' . $list_anchor); ?>"<?php echo $selected_filter === '' ? ' aria-current="page"' : ''; ?>>すべて</a>
                    <?php foreach ( $filter_tabs as $slug => $label ) : ?>
                        <a class="beengineer-news-tabs__item" href="<?php echo esc_url(add_query_arg('be_cat', $slug, $archive_url) . '#' . $list_anchor); ?>"<?php echo $selected_filter === $slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if ( have_posts() ) : ?>
                <div class="beengineer-news-archive__list">
                    <?php while ( have_posts() ) : the_post(); ?>
                        <?php $render_card(get_post()); ?>
                    <?php endwhile; ?>
                </div>

                <div class="pagination">
                    <?php the_posts_pagination([
                        'mid_size'           => 1,
                        'prev_text'          => '前へ',
                        'next_text'          => '次へ',
                        'screen_reader_text' => '記事一覧のページ送り',
                        'add_args'           => $selected_filter !== '' ? ['be_cat' => $selected_filter] : [],
                        'add_fragment'       => '#' . $list_anchor,
                    ]); ?>
                </div>
            <?php elseif ( $selected_filter !== '' ) : ?>
                <p class="beengineer-news-latest__empty">このカテゴリの記事はまだありません。</p>
            <?php elseif ( ! ( $featured_post instanceof WP_Post ) ) : ?>
                <p class="beengineer-news-latest__empty">BeEngineer通信はまだありません。</p>
            <?php endif; ?>
        </section>
    </div>
</article>

<?php get_footer(); ?>
