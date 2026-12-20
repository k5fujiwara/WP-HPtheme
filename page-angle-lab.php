<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$angle_lab_key = mytheme_angle_lab_page_key();
?>

<?php while ( have_posts() ) : the_post(); ?>
    <article <?php post_class('page-content al-page al-page--' . $angle_lab_key); ?>>
        <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
            <?php mytheme_breadcrumb(); ?>
        <?php endif; ?>

        <header class="page-header al-page__header">
            <h1 class="page-title"><?php the_title(); ?></h1>
        </header>

        <div class="page-body al-body">
            <?php
            if ( $angle_lab_key === 'privacy' ) {
                mytheme_angle_lab_render_privacy();
            } elseif ( $angle_lab_key === 'support' ) {
                mytheme_angle_lab_render_support();
            } else {
                mytheme_angle_lab_render_top();
            }
            ?>
        </div>
    </article>
<?php endwhile; ?>

<?php get_footer(); ?>
