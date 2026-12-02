<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

global $wp_query;
$news_archive_url = get_post_type_archive_link('news') ?: home_url('/news/');
$news_tabs = mytheme_get_news_filter_tabs();
$news_selected = mytheme_get_news_selected_filter();
?>

<article class="page-content news-archive-page">
    <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
        <?php mytheme_breadcrumb(); ?>
    <?php endif; ?>

    <header class="page-header news-archive-page__header">
        <h1 class="page-title">お知らせ</h1>
        <div class="news-archive-page__intro">
            <p class="news-archive-page__lead">サイトの改善履歴、新機能・ページの公開情報、書籍出版などのお知らせをまとめています。</p>
            <p class="news-archive-page__count">全<?php echo esc_html(number_format_i18n((int) $wp_query->found_posts)); ?>件</p>
        </div>
    </header>

    <div class="page-body">
        <?php if ( count($news_tabs) > 1 ) : ?>
            <nav class="news-tabs" aria-label="お知らせのカテゴリ">
                <a class="news-tabs__item<?php echo $news_selected === '' ? ' is-active' : ''; ?>" href="<?php echo esc_url($news_archive_url); ?>"<?php echo $news_selected === '' ? ' aria-current="page"' : ''; ?>>すべて</a>
                <?php foreach ( $news_tabs as $slug => $label ) : ?>
                    <a class="news-tabs__item<?php echo $news_selected === $slug ? ' is-active' : ''; ?>" href="<?php echo esc_url(add_query_arg('news_cat', $slug, $news_archive_url)); ?>"<?php echo $news_selected === $slug ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ( have_posts() ) : ?>
            <ul class="news-archive-list">
                <?php
                mytheme_render_news_list_items($wp_query, [
                    'item_class'    => 'news-archive-item',
                    'link_class'    => 'news-archive-item__link',
                    'date_class'    => 'news-archive-item__date',
                    'title_class'   => 'news-archive-item__title',
                    'date_format'   => 'Y.m.d',
                    'date_position' => 'left',
                ]);
                wp_reset_postdata();
                ?>
            </ul>

            <div class="pagination">
                <?php
                the_posts_pagination([
                    'prev_text' => '前へ',
                    'next_text' => '次へ',
                    'add_args'  => $news_selected !== '' ? ['news_cat' => $news_selected] : false,
                ]);
                ?>
            </div>
        <?php else : ?>
            <p class="news-archive-page__empty">お知らせはまだありません。</p>
        <?php endif; ?>
    </div>
</article>

<?php get_footer(); ?>
