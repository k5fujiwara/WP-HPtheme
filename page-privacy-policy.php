<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require_once get_template_directory() . '/inc/content/legal/privacy-policy.php';
get_header();
$privacy_dates = mytheme_privacy_policy_dates();
?>

<?php while ( have_posts() ) : the_post(); ?>
    <article <?php post_class('page-content privacy-page'); ?>>
        <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
            <?php mytheme_breadcrumb(); ?>
        <?php endif; ?>

        <header class="page-header privacy-page__header">
            <h1 class="page-title"><?php the_title(); ?></h1>
            <p class="privacy-page__dates">制定日：<?php echo esc_html($privacy_dates['established']); ?>　最終更新日：<?php echo esc_html($privacy_dates['updated']); ?></p>
            <p class="privacy-page__lead">当サイト（「<?php echo esc_html(get_bloginfo('name')); ?>」、以下「当サイト」）は、個人情報の保護に最大限配慮し、以下のとおりプライバシーポリシーを定めます。</p>
        </header>

        <div class="privacy-page__body">
            <?php mytheme_render_privacy_policy_page(); ?>
        </div>
    </article>
<?php endwhile; ?>

<?php get_footer(); ?>
