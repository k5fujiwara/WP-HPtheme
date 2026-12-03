<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$per_page = (int) mytheme_videos_config_value('per_page');
$paged = max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
$videos_query = new WP_Query(mytheme_videos_query_args([
    'posts_per_page'         => $per_page,
    'paged'                  => $paged,
    'update_post_meta_cache' => true,
    'update_post_term_cache' => false,
]));
$channel_url = (string) mytheme_videos_config_value('channel_url');
$position = ($paged - 1) * $per_page;
?>

<article class="page-content k5v-page">
    <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
        <?php mytheme_breadcrumb(); ?>
    <?php endif; ?>

    <header class="page-header k5v-page__header">
        <h1 class="page-title">動画で学ぶ</h1>
        <p class="k5v-page__lead">数学・情報Ⅰ・プログラミングの「なぜ？」を、短い動画で解説しています。すべて30秒未満の動画です。図形の動きやクイズを通して、公式やアルゴリズム、技術の仕組みを確かめてみてください。</p>
        <p class="k5v-page__channel">
            <a class="home-textlink" href="<?php echo esc_url($channel_url); ?>" target="_blank" rel="noopener noreferrer external">YouTubeチャンネル「<?php echo esc_html((string) mytheme_videos_config_value('channel_name')); ?>」を見る</a>
        </p>
    </header>

    <div class="page-body">
        <?php if ( $videos_query->have_posts() ) : ?>
            <p class="k5v-page__count">全<?php echo esc_html(number_format_i18n((int) $videos_query->found_posts)); ?>本<?php echo $videos_query->max_num_pages > 1 ? esc_html('（' . $paged . ' / ' . $videos_query->max_num_pages . 'ページ）') : ''; ?></p>
            <ul class="k5v-grid" aria-label="学習動画の一覧">
                <?php foreach ( $videos_query->posts as $post_item ) : ?>
                    <?php
                    $video = mytheme_videos_get((int) $post_item->ID);
                    if ( ! $video ) continue;
                    $position++;
                    mytheme_videos_render_card($video, 'video_list', $position);
                    ?>
                <?php endforeach; ?>
            </ul>

            <?php if ( $videos_query->max_num_pages > 1 ) : ?>
                <nav class="navigation pagination" aria-label="動画一覧のページ">
                    <div class="nav-links">
                        <?php
                        echo paginate_links([
                            'base'      => trailingslashit(mytheme_videos_page_url()) . '%_%',
                            'format'    => 'page/%#%/',
                            'current'   => $paged,
                            'total'     => (int) $videos_query->max_num_pages,
                            'prev_text' => '前へ',
                            'next_text' => '次へ',
                        ]);
                        ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php else : ?>
            <p class="k5v-page__empty">動画は準備中です。<a href="<?php echo esc_url($channel_url); ?>" target="_blank" rel="noopener noreferrer external">YouTubeチャンネル</a>で公開している動画をご覧ください。</p>
        <?php endif; ?>
        <?php wp_reset_postdata(); ?>
    </div>
</article>

<?php get_footer(); ?>
