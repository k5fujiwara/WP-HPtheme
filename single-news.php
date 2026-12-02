<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>

<?php while ( have_posts() ) : the_post(); ?>
    <?php
    $news_archive_url = get_post_type_archive_link('news');
    $display_title = mytheme_get_news_display_title(get_the_ID());
    $prev_news = get_previous_post();
    $next_news = get_next_post();

    ob_start();
    the_content();
    $news_content = mytheme_news_prepare_content((string) ob_get_clean());
    $news_link = $news_content['link'];
    $news_link_kicker = mytheme_get_news_primary_category_slug(get_the_ID()) === 'site-update' ? '公開ページ' : '関連ページ';
    ?>

    <article <?php post_class('page-content single-news-content'); ?>>
        <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
            <?php mytheme_breadcrumb(); ?>
        <?php endif; ?>

        <div class="news-single__card">
            <header class="page-header">
                <div class="news-single__meta">
                    <?php echo mytheme_get_news_category_badge_html(get_the_ID()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <time class="news-single__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('Y.m.d H:i')); ?></time>
                </div>
                <h1 class="page-title"><?php echo esc_html((string) $display_title); ?></h1>
            </header>

            <div class="page-body">
                <?php if ( has_post_thumbnail() ) : ?>
                    <figure class="news-single__thumbnail">
                        <?php the_post_thumbnail('large'); ?>
                    </figure>
                <?php endif; ?>

                <div class="news-single__body">
                    <?php echo $news_content['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>

                <?php if ( $news_link ) : ?>
                    <aside class="news-link-card" aria-label="<?php echo esc_attr($news_link_kicker); ?>">
                        <div class="news-link-card__text">
                            <p class="news-link-card__kicker"><?php echo esc_html($news_link_kicker); ?></p>
                            <p class="news-link-card__title"><?php echo esc_html($news_link['name']); ?><?php if ( $news_link['title'] !== '' ) : ?><span class="news-link-card__sub">（<?php echo esc_html($news_link['title']); ?>）</span><?php endif; ?></p>
                        </div>
                        <a class="news-link-card__btn" href="<?php echo esc_url($news_link['url']); ?>"><?php echo esc_html($news_link['name']); ?>を見る<span aria-hidden="true">→</span></a>
                    </aside>
                <?php endif; ?>

                <?php if ( $prev_news || $next_news ) : ?>
                    <nav class="post-nav news-post-nav<?php echo ( $prev_news && $next_news ) ? '' : ' news-post-nav--single'; ?>" aria-label="前後のお知らせ">
                        <?php if ( $prev_news ) : ?>
                            <a class="post-nav__item post-nav__item--prev" rel="prev" href="<?php echo esc_url(get_permalink($prev_news)); ?>">
                                <span class="post-nav__kicker">前のお知らせ</span>
                                <span class="post-nav__title"><?php echo esc_html((string) mytheme_get_news_display_title($prev_news->ID)); ?></span>
                            </a>
                        <?php endif; ?>

                        <?php if ( $next_news ) : ?>
                            <a class="post-nav__item post-nav__item--next" rel="next" href="<?php echo esc_url(get_permalink($next_news)); ?>">
                                <span class="post-nav__kicker">次のお知らせ</span>
                                <span class="post-nav__title"><?php echo esc_html((string) mytheme_get_news_display_title($next_news->ID)); ?></span>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>

        <?php if ( $news_archive_url ) : ?>
            <p class="news-single__back">
                <a class="news-single__back-link" href="<?php echo esc_url($news_archive_url); ?>"><span class="news-single__back-icon" aria-hidden="true"></span>お知らせ一覧を見る</a>
            </p>
        <?php endif; ?>
    </article>
<?php endwhile; ?>

<?php get_footer(); ?>
