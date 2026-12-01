<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$works_page = mytheme_get_page_by_path_cached('works');
$works_url = $works_page ? get_permalink($works_page->ID) : home_url('/works/');
?>

<?php while ( have_posts() ) : the_post(); ?>
    <?php
    $post_id = (int) get_the_ID();
    $title = get_the_title($post_id);
    $image_alt = function_exists('mytheme_get_work_meta') ? mytheme_get_work_meta($post_id, '_mytheme_work_card_image_alt', $title) : $title;
    $image_id = function_exists('mytheme_get_work_meta') ? (int) mytheme_get_work_meta($post_id, '_mytheme_work_card_image_id', 0) : 0;
    $image_path = function_exists('mytheme_get_work_meta') ? mytheme_get_work_meta($post_id, '_mytheme_work_card_image_path') : '';
    $show_hero_image = ! function_exists('mytheme_get_work_meta') || mytheme_get_work_meta($post_id, '_mytheme_work_show_hero_image', '1') !== '0';
    $has_hero = $show_hero_image && ( $image_id > 0 || has_post_thumbnail($post_id) || $image_path !== '' );

    // 本文（入力欄から組み立てた詳細＋投稿本文）を、メイン列とサイドバーに振り分ける
    ob_start();
    if ( function_exists('mytheme_work_has_structured_detail') && mytheme_work_has_structured_detail($post_id) && function_exists('mytheme_render_work_structured_detail') ) {
        mytheme_render_work_structured_detail($post_id);
        if ( trim((string) get_the_content()) !== '' ) {
            the_content();
        }
    } else {
        the_content();
    }
    $body_html = (string) ob_get_clean();
    $layout = function_exists('mytheme_work_build_detail_layout')
        ? mytheme_work_build_detail_layout($body_html)
        : ['main' => $body_html, 'side' => [], 'thanks' => ''];

    // 上部のラベル・リード文・ボタン
    $presentation = function_exists('mytheme_get_work_presentation_meta') ? mytheme_get_work_presentation_meta($post_id) : [];
    $groups = function_exists('mytheme_get_work_category_groups') ? mytheme_get_work_category_groups() : [];
    $category_label = (string) ($groups[(string) ($presentation['category'] ?? '')]['title'] ?? '');
    $status_label = (string) ($presentation['status'] ?? '');
    $lead = function_exists('mytheme_get_work_meta') ? trim((string) mytheme_get_work_meta($post_id, '_mytheme_work_card_description')) : '';
    if ( $lead === '' && has_excerpt($post_id) ) {
        $lead = trim((string) get_the_excerpt($post_id));
    }

    $cta = [];
    if ( function_exists('mytheme_get_work_card_secondary_cta') ) {
        $demo_url = (string) mytheme_get_work_meta($post_id, '_mytheme_work_demo_url');
        $cta = mytheme_get_work_card_secondary_cta($post_id, '', $demo_url);
        $cta_url = (string) ($cta['url'] ?? '');
        if ( strpos($cta_url, '#') !== false && strpos($cta_url, 'http') !== 0 ) {
            // ページ内のデモ動画へのリンクは、そのセクションがあるときだけ出す
            $anchor = substr($cta_url, strpos($cta_url, '#') + 1);
            if ( $anchor === '' || strpos($layout['main'], 'id="' . $anchor . '"') === false ) {
                $cta = [];
            } else {
                $cta['url'] = '#' . $anchor;
            }
        }
    }
    ?>
    <article class="page-content project-detail project-detail--layout">
        <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
            <?php mytheme_breadcrumb(); ?>
        <?php endif; ?>

        <header class="project-head">
            <div class="project-head__main">
                <?php if ( $category_label !== '' || $status_label !== '' ) : ?>
                    <p class="project-head__meta">
                        <?php if ( $category_label !== '' ) : ?>
                            <span class="project-badge"><?php echo esc_html($category_label); ?></span>
                        <?php endif; ?>
                        <?php if ( $status_label !== '' ) : ?>
                            <span class="project-badge project-badge--status"><?php echo esc_html($status_label); ?></span>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <h1 class="page-title project-head__title"><?php the_title(); ?></h1>
                <?php if ( $lead !== '' ) : ?>
                    <p class="project-head__lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>
            </div>
            <div class="project-head__actions">
                <?php if ( ! empty($cta['url']) ) : ?>
                    <a class="project-btn project-btn--primary" href="<?php echo esc_url((string) $cta['url']); ?>"<?php echo ! empty($cta['is_external']) ? ' target="_blank" rel="noopener noreferrer external"' : ''; ?>>
                        <?php echo esc_html((string) $cta['label']); ?><?php if ( ! empty($cta['is_external']) ) : ?><span aria-hidden="true"> ↗</span><span class="screen-reader-text">（新しいタブで開きます）</span><?php endif; ?>
                    </a>
                <?php endif; ?>
                <a class="project-btn project-btn--ghost" href="<?php echo esc_url($works_url); ?>">← 一覧へ戻る</a>
            </div>
        </header>

        <?php
        ob_start();
        if ( function_exists('mytheme_render_work_gallery') ) {
            mytheme_render_work_gallery($post_id);
        }
        $gallery_html = trim((string) ob_get_clean());
        ?>
        <?php if ( $has_hero || $gallery_html !== '' ) : ?>
            <div class="project-visuals<?php echo $has_hero && $gallery_html !== '' ? ' project-visuals--split' : ''; ?>">
                <?php if ( $has_hero ) : ?>
                    <div class="project-hero">
                        <?php if ( $image_id > 0 && function_exists('mytheme_work_get_attachment_image_html') ) : ?>
                            <?php echo mytheme_work_get_attachment_image_html($image_id, 'project-hero__image', $image_alt, 'large', 'eager'); ?>
                        <?php elseif ( $image_path !== '' && function_exists('mytheme_picture_tag') ) : ?>
                            <?php echo mytheme_picture_tag($image_path, $image_alt, 'project-hero__image', 'eager'); ?>
                        <?php elseif ( has_post_thumbnail($post_id) ) : ?>
                            <?php echo get_the_post_thumbnail($post_id, 'large', ['class' => 'project-hero__image', 'alt' => $image_alt, 'loading' => 'eager', 'fetchpriority' => 'high']); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php echo $gallery_html; ?>
            </div>
        <?php endif; ?>

        <div class="project-layout<?php echo empty($layout['side']) && $layout['thanks'] === '' ? ' project-layout--single' : ''; ?>">
            <?php if ( ! empty($layout['side']) || $layout['thanks'] !== '' ) : ?>
                <aside class="project-side" aria-label="開発情報">
                    <?php foreach ( ['info', 'tech'] as $side_key ) : ?>
                        <?php if ( ! empty($layout['side'][$side_key]) ) echo $layout['side'][$side_key]; ?>
                    <?php endforeach; ?>
                    <?php echo $layout['thanks']; ?>
                </aside>
            <?php endif; ?>
            <div class="project-main">
                <?php echo $layout['main']; ?>
            </div>
        </div>

        <nav class="project-detail__back-link" aria-label="開発作品ナビゲーション">
            <a class="back-link__anchor" href="<?php echo esc_url($works_url); ?>">← 開発作品一覧に戻る</a>
        </nav>
    </article>
<?php endwhile; ?>

<?php get_footer(); ?>
