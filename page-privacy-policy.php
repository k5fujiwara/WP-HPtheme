<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require_once get_template_directory() . '/inc/content/legal/privacy-policy.php';
get_header();
mytheme_render_privacy_policy_page();
get_footer();
