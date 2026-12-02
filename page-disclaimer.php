<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require_once get_template_directory() . '/inc/content/legal/disclaimer.php';
get_header();
mytheme_render_disclaimer_page();
get_footer();
