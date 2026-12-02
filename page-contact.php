<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require_once get_template_directory() . '/inc/content/legal/contact.php';
get_header();
?>

<?php while ( have_posts() ) : the_post(); ?>
    <article <?php post_class('page-content contact-page'); ?>>
        <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
            <?php mytheme_breadcrumb(); ?>
        <?php endif; ?>

        <header class="page-header contact-page__header">
            <h1 class="page-title"><?php the_title(); ?></h1>
            <p class="contact-page__lead">
                <span class="contact-only-pc">当サイト（「<?php echo esc_html(get_bloginfo('name')); ?>」）へのご質問、学習コラムや開発作品に関するご連絡は、以下のフォームよりお願いいたします。</span>
                <span class="contact-only-sp">当サイトへのご質問・ご連絡は以下よりお願いいたします。内容確認後、メールにて返信します（数日お時間をいただく場合があります）。</span>
            </p>
        </header>

        <div class="contact-page__body">
            <?php mytheme_render_contact_page(); ?>
        </div>
    </article>
<?php endwhile; ?>

<?php get_footer(); ?>
