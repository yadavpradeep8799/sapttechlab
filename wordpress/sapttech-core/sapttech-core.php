<?php
/**
 * Plugin Name: SaptTech Core
 * Description: Case studies, contact leads, site details and old address redirects for the SaptTech Labs website.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: sapttech
 */
defined( 'ABSPATH' ) || exit;

require __DIR__ . '/inc/settings.php';
require __DIR__ . '/inc/case-studies.php';
require __DIR__ . '/inc/leads.php';
require __DIR__ . '/inc/page-options.php';
require __DIR__ . '/inc/redirects.php';

register_activation_hook( __FILE__, function () {
	sapttech_register_case_studies();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
