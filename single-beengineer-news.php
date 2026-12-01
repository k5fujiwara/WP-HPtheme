<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>

<?php while ( have_posts() ) : the_post(); ?>
    <?php
    $post_id = (int) get_the_ID();
    $archive_url = get_post_type_archive_link('beengineer-news');
    $category = function_exists('mytheme_get_beengineer_news_primary_category_label')
        ? mytheme_get_beengineer_news_primary_category_label($post_id)
        : '';
    $prev_post = get_previous_post();
    $next_post = get_next_post();

    ob_start();
    the_content();
    $content_html = (string) ob_get_clean();
    $prepared = function_exists('mytheme_beengineer_news_prepare_content')
        ? mytheme_beengineer_news_prepare_content($content_html)
        : ['html' => $content_html, 'toc' => [], 'cta_url' => 'https://be-engineer.tech/'];
    $toc_items = count($prepared['toc']) >= 2 ? $prepared['toc'] : [];

    $about_url = function_exists('mytheme_get_page_url_by_path')
        ? mytheme_get_page_url_by_path('about', home_url('/about/'))
        : home_url('/about/');
    $profile_image = function_exists('mytheme_get_profile_image_url') ? mytheme_get_profile_image_url() : '';

    $render_toc_list = static function ( array $items ) {
        ?>
        <ol class="beengineer-news-toc__list">
            <?php foreach ( $items as $item ) : ?>
                <li class="beengineer-news-toc__item">
                    <a class="beengineer-news-toc__link" href="#<?php echo esc_attr($item['id']); ?>"><?php echo esc_html($item['label']); ?></a>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php
    };
    ?>

    <article <?php post_class('page-content single-beengineer-news-content'); ?>>
        <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
            <?php mytheme_breadcrumb(); ?>
        <?php endif; ?>

        <header class="page-header beengineer-news-single__hero">
            <p class="beengineer-news-single__meta">
                <?php if ( $category !== '' ) : ?>
                    <span class="beengineer-news-single__category"><?php echo esc_html($category); ?></span>
                <?php endif; ?>
                <time class="beengineer-news-single__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('Y.m.d')); ?></time>
                <span class="beengineer-news-single__eyebrow">BeEngineer Journal</span>
            </p>
            <h1 class="page-title"><?php the_title(); ?></h1>
        </header>

        <div class="beengineer-news-single__layout<?php echo empty($toc_items) ? ' beengineer-news-single__layout--no-toc' : ''; ?>">
            <div class="page-body beengineer-news-single__body">
                <?php if ( has_post_thumbnail() ) : ?>
                    <figure class="beengineer-news-single__thumbnail">
                        <?php the_post_thumbnail('large'); ?>
                    </figure>
                <?php endif; ?>

                <?php if ( ! empty($toc_items) ) : ?>
                    <details class="beengineer-news-toc beengineer-news-toc--inline">
                        <summary class="beengineer-news-toc__summary">この記事の目次</summary>
                        <nav class="beengineer-news-toc__nav" aria-label="この記事の目次">
                            <?php $render_toc_list($toc_items); ?>
                        </nav>
                    </details>
                <?php endif; ?>

                <div class="beengineer-news-single__content">
                    <?php echo $prepared['html']; // the_content() の出力 ?>
                </div>

                <aside class="beengineer-news-single__cta" aria-label="BeEngineerの授業・体験会">
                    <div class="beengineer-news-single__cta-text">
                        <p class="beengineer-news-single__cta-title">BeEngineerの授業・体験会について</p>
                        <p class="beengineer-news-single__cta-lead">カリキュラムや無料体験のお申し込みは公式サイトからご案内しています。</p>
                    </div>
                    <a class="beengineer-news-cta" href="<?php echo esc_url($prepared['cta_url']); ?>" target="_blank" rel="noopener noreferrer external">BeEngineer公式サイト<span class="screen-reader-text">（新しいタブで開きます）</span></a>
                </aside>
            </div>

            <aside class="beengineer-news-single__side" aria-label="記事の補足情報">
                <?php if ( ! empty($toc_items) ) : ?>
                    <nav class="beengineer-news-toc beengineer-news-toc--side" aria-labelledby="be-news-toc-title">
                        <p id="be-news-toc-title" class="beengineer-news-side__title">この記事の目次</p>
                        <?php $render_toc_list($toc_items); ?>
                    </nav>
                <?php endif; ?>

                <section class="beengineer-news-author" aria-labelledby="be-news-author-title">
                    <p id="be-news-author-title" class="beengineer-news-side__title">書いた人</p>
                    <div class="beengineer-news-author__head">
                        <?php if ( $profile_image !== '' ) : ?>
                            <img class="beengineer-news-author__image" src="<?php echo esc_url($profile_image); ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div>
                            <p class="beengineer-news-author__name">藤原 圭吾（K5）</p>
                            <p class="beengineer-news-author__role">BeEngineer 梅田校責任者</p>
                        </div>
                    </div>
                    <p class="beengineer-news-author__text">塾講師として小学生から浪人生まで指導し、校舎責任者も経験。現在はBeEngineer梅田校で中高生にプログラミングを教えています。</p>
                    <a class="beengineer-news-author__link" href="<?php echo esc_url($about_url); ?>">プロフィールを見る</a>
                </section>
            </aside>
        </div>

        <?php if ( $prev_post || $next_post ) : ?>
            <nav class="post-nav beengineer-news-post-nav<?php echo ( $prev_post && $next_post ) ? '' : ' beengineer-news-post-nav--single'; ?>" aria-label="前後のBeEngineer通信">
                <?php if ( $prev_post ) : ?>
                    <a class="post-nav__item post-nav__item--prev" rel="prev" href="<?php echo esc_url(get_permalink($prev_post)); ?>">
                        <span class="post-nav__kicker">前の記事</span>
                        <span class="post-nav__title"><?php echo esc_html(get_the_title($prev_post)); ?></span>
                    </a>
                <?php endif; ?>

                <?php if ( $next_post ) : ?>
                    <a class="post-nav__item post-nav__item--next" rel="next" href="<?php echo esc_url(get_permalink($next_post)); ?>">
                        <span class="post-nav__kicker">次の記事</span>
                        <span class="post-nav__title"><?php echo esc_html(get_the_title($next_post)); ?></span>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <?php if ( $archive_url ) : ?>
            <p class="beengineer-news-single__back">
                <a class="work-link" href="<?php echo esc_url($archive_url); ?>">BeEngineer通信一覧へ戻る</a>
            </p>
        <?php endif; ?>
    </article>
<?php endwhile; ?>

<?php get_footer(); ?>
