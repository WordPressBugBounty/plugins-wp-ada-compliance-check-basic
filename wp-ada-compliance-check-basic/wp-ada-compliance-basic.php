<?php
/**
 * Plugin Name: WP ADA Compliance Check Basic
 * Description: Comply with SECTION 508 and WC3/WCAG Web Accessibility Standards. This easy to use plugin evaluates pages, posts, and custom post types for the most common issues as they are published. Upgrade to the full version to unlock unlimited full-site scans including theme files, widgets, menus, archives, PDFs, and media library images.
 * Version: 3.2.0.10
 * Plugin URI: https://wordpress.org/plugins/wp-ada-compliance-check-basic/
 * Author: AlumniOnline Web Services LLC
 * Author URI: https://www.wpadacompliance.com/
 * Text Domain: wp-ada-compliance-basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	die;
}

/**
 * PLUGIN INSTALLATION
*/
register_activation_hook( __FILE__, 'wp_ada_compliance_basic_on_activate' );
register_uninstall_hook( __FILE__, 'wp_ada_compliance_basic_uninstall' );

/**
 * IMPORT RESOURCES
 */

$wp_ada_compliance_basic_plugin_directory = __FILE__;
$wp_ada_compliance_basic_plugin_basename  = plugin_basename( __FILE__ );

// add simple dom support (need to over ride max file size, if clashes with another install of simple dom there the max file size will be dependednt upon that installation).
if ( ! defined( 'MAX_FILE_SIZE' ) ) {
	define( 'MAX_FILE_SIZE', 6000000 );
}
if ( ! class_exists( 'simple_html_dom' ) ) {
	require_once plugin_dir_path( __FILE__ ) . 'res/simplehtmldom/simple_html_dom.php';
}
require plugin_dir_path( __FILE__ ) . 'res/compliance_descriptions.php';
require plugin_dir_path( __FILE__ ) . 'res/installation.php';
require plugin_dir_path( __FILE__ ) . 'res/dashboard.php';
require plugin_dir_path( __FILE__ ) . 'res/security.php';
require plugin_dir_path( __FILE__ ) . 'res/settings.php';
require plugin_dir_path( __FILE__ ) . 'res/errors.php';
require plugin_dir_path( __FILE__ ) . 'res/purgedata.php';

add_action(
	'init',
	function () {
		$wp_ada_compliance_basic_def = wp_ada_compliance_basic_def();

		foreach ( $wp_ada_compliance_basic_def as $rows => $row ) {
			if ( file_exists( plugin_dir_path( __FILE__ ) . 'res/rules/' . $rows . '.php' ) ) {
				include plugin_dir_path( __FILE__ ) . 'res/rules/' . $rows . '.php';
			}
		}
	}
);

require plugin_dir_path( __FILE__ ) . 'res/content_validation.php';
require plugin_dir_path( __FILE__ ) . 'res/content_filters.php';
require plugin_dir_path( __FILE__ ) . 'res/reports.php';
require plugin_dir_path( __FILE__ ) . 'res/sendmail.php';
require plugin_dir_path( __FILE__ ) . 'res/content_posts.php';
require plugin_dir_path( __FILE__ ) . 'res/elementor_editor.php';
require plugin_dir_path( __FILE__ ) . 'res/beaverbuilder_editor.php';
require plugin_dir_path( __FILE__ ) . 'res/block-editor.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wp-ada-review-prompt.php';
WP_ADA_Review_Prompt::init(
	array(
		'edition'      => 'basic',
		'table_suffix' => 'wp_ada_compliance_basic',
		'text_domain'  => 'wp-ada-compliance-basic',
		'asset_url'    => plugin_dir_url( __FILE__ ) . 'includes/',
		'asset_path'   => plugin_dir_path( __FILE__ ) . 'includes/',
	)
);
require_once plugin_dir_path( __FILE__ ) . 'includes/class-wp-ada-basic-proof-teaser.php';
WP_ADA_Basic_Proof_Teaser::init();

/**
 * FILTERS AND ACTIONS
 */

add_action( 'admin_enqueue_scripts', 'wp_ada_compliance_basic_admin_scripts' ); // import admin css file.
add_action( 'wp_enqueue_scripts', 'wp_ada_compliance_basic_scripts' ); // import public css file.
add_action( 'add_meta_boxes', 'wp_ada_compliance_basic_report_meta_box' ); // works in gutenburg and classic editor.
add_action( 'admin_init', 'wp_ada_compliance_basic_admin_init' ); // create admin settings.
add_action( 'admin_init', 'wp_ada_compliance_basic_export_report' ); // export report endpoint.
add_action( 'wp_loaded', 'wp_ada_compliance_basic_preprocessing' ); // monitor and process actions.
add_filter( 'save_post', 'wp_ada_compliance_basic_validate_ada_post_compliance', 10, 2 ); // validate post content when saving.
add_action( 'admin_menu', 'wp_ada_compliance_basic_admin_add_page' ); // add admin page to menu.
add_action( 'admin_menu', 'wp_ada_compliance_basic_admin_menu' ); // add admin submenu links to menu.
add_action( 'admin_menu', 'wp_ada_compliance_basic_add_external_link_admin_submenu' ); // add additional links to menu.
add_action( 'update_option_wp_ada_compliance_basic_scan_rules', 'wp_ada_compliance_basic_update_scan_rule_ignore_options', 10, 2 ); // if scan rules change, update ignore settings.
add_action( 'wp_dashboard_setup', 'wp_ada_compliance_basic_dashboard_widgets' ); // add dashboard widget with stats.
add_filter( 'option_page_capability_wp_ada_compliance_basic_options', 'wp_ada_compliance_basic_set_role' ); // set capability for settings page.
add_action( 'admin_init', 'wp_ada_compliance_basic_check_version' ); // check version and update update database as required.
add_action( 'admin_init', 'wp_ada_compliance_basic_activation_redirect' ); // redirect once after fresh install.
add_action( 'admin_init', 'wp_ada_compliance_basic_handle_dismiss_notice' ); // dismiss one-time upgrade notice.
add_action( 'admin_notices', 'wp_ada_compliance_basic_admin_notices' ); // display messages / admin notices.
add_action( 'admin_notices', 'wp_ada_compliance_basic_new_filters_upgrade_notice' ); // one-time upgrade notice for new filters.

// add scan link to post and page list.
add_filter( 'post_row_actions', 'wp_ada_compliance_basic_add_post_editor_link', 10, 2 );
add_filter( 'page_row_actions', 'wp_ada_compliance_basic_add_post_editor_link', 10, 2 );

// delete error when post is trashed.
add_filter( 'pre_delete_post', 'wp_ada_compliance_basic_delete_post', 10, 3 );

// add admin body class for jquery and iframe.
add_filter( 'admin_body_class', 'wp_ada_compliance_basic_add_body_classes' );

// set WordPress option when importing content to disable scans during import.
add_action( 'import_start', 'wp_ada_compliance_basic_start_import' );
add_action( 'import_end', 'wp_ada_compliance_basic_end_import' );

/**
 * Manage requests and start processes
 **/
function wp_ada_compliance_basic_preprocessing() {

	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	if ( is_admin()
		&& ( strstr( $requesturi, 'page=ada_compliance' ) ||
			strstr( $requesturi, 'page=wp-ada-compliance-basic-admin' ) ||
			strstr( $requesturi, '/wp-admin/post.php' ) ||
			strstr( $requesturi, '/wp-admin/term.php' ) ) ) {

		// ensure import monitoring is disabled.
		wp_ada_compliance_basic_end_import();

		if ( ! session_id() ) {
			session_start();
		}
		// include thick box.
		add_thickbox();
	}
}
/**
 * Start rest scan
 **/
function wp_ada_compliance_basic_rest_start_scan() {

	check_ajax_referer( 'wp_rest', '_wpnonce' );

	wp_ada_compliance_basic_start_scan();
}
/**
 * Start scan
 **/
function wp_ada_compliance_basic_start_scan() {

	if ( isset( $_REQUEST['adacounter'] ) && isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ) ) ) {
		$adacount = (int) $_REQUEST['adacounter'];
	} else {
		$adacount = 0;
	}

	update_option( 'wp_ada_compliance_basic_rescan_required', 0 );

		wp_ada_compliance_basic_set_php_ini_settings();

		wp_ada_compliance_basic_purge_records();

		// scan post content in database.
		wp_ada_compliance_basic_scan_ada_compliance_post( $adacount );
}

/**
 * Rest single scan
 **/
function wp_ada_compliance_basic_rest_start_single_scan() {

	check_ajax_referer( 'wp_rest', '_wpnonce' );

	if ( isset( $_GET['wpadarescan'] ) ) {

		$values = explode( '|', sanitize_text_field( wp_unslash( $_GET['wpadarescan'] ) ) );

		$type   = $values[0];
		$postid = $values[1];

		wp_ada_compliance_basic_start_single_scan( $type, $postid );

	}
}

/**
 * Start single scan
 **/
function wp_ada_compliance_basic_start_single_scan( $type, $postid ) {
	wp_ada_compliance_basic_set_php_ini_settings();

	// enforce post type check.
	$post_types = get_option( 'wp_ada_compliance_basic_posttypes', array( 'page', 'post', 'attachment' ) );

	if ( ! in_array( $type, $post_types ) ) {
		return 0;
	}

	wp_ada_compliance_basic_validate_ada_post_compliance( $postid );
}

/**
 * Include css and scripts
 **/
function wp_ada_compliance_basic_scripts() {

	wp_register_style( 'wp-ada-compliance-styles', plugin_dir_url( __FILE__ ) . 'styles.css', array(), filemtime( plugin_dir_path( __FILE__ ) . 'styles.css' ) );
	wp_enqueue_style( 'wp-ada-compliance-styles' );
}

/**
 * Add admin body class for jquery and iframe
 **/
function wp_ada_compliance_basic_add_body_classes( $classes ) {
	if ( isset( $_SERVER['REQUEST_URI'] ) ) {
		$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		if ( is_admin() && strstr( $requesturi, 'page=ada_compliance/compliancereportbasic.php' ) && strstr( $requesturi, 'iframe=1' ) ) {
			$classes .= ' wpadaIframe ';
		}
	}
	return $classes;
}

/**
 * Include css and scripts for admin features
 **/
function wp_ada_compliance_basic_admin_scripts() {
	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );

	if ( is_admin() && ! strstr( $requesturi, 'theme-editor.php' ) && ! strstr( $requesturi, 'plugin-editor.php' ) && ! strstr( $requesturi, 'site-health.php' )
	&& ! strstr( $requesturi, 'admin-ajax.php' ) ) {

		wp_register_style( 'wp-ada-compliance-basic-styles', plugin_dir_url( __FILE__ ) . 'styles.css', array(), filemtime( plugin_dir_path( __FILE__ ) . 'styles.css' ) );
		wp_enqueue_style( 'wp-ada-compliance-basic-styles' );

		// font awesome.
		wp_register_style( 'wp-ada-compliance-basic-fontawesome-styles', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css', array(), '' );
		wp_enqueue_style( 'wp-ada-compliance-basic-fontawesome-styles' );

		// tabs for admin page.
		wp_enqueue_script( 'jquery-ui-tabs' );

		// scripts to use jquery to ignore.
		wp_register_script( 'wp-ada-compliance-basic-scripts', plugin_dir_url( __FILE__ ) . 'res/scripts.js', array( 'jquery' ), filemtime( plugin_dir_path( __FILE__ ) . 'res/scripts.js' ) );
		wp_enqueue_script( 'wp-ada-compliance-basic-scripts' );

		wp_localize_script(
			'wp-ada-compliance-basic-scripts',
			'wpadacompliancebasicVariables',
			array(
				'showsummary'         => '<i class="fas fa-toggle-off"></i> ' . __( 'Show Summary', 'wp-ada-compliance-basic' ),
				'hidesummary'         => '<i class="fas fa-toggle-on"></i> ' . __( 'Hide Summary', 'wp-ada-compliance-basic' ),
				'working'             => __( '<span class="adaworking">&nbsp;</span> Please wait while the report is being refreshed', 'wp-ada-compliance-basic' ),
				'inprogress'          => '<span class="adaworking">&nbsp;</span> ' . __( 'SCAN IN PROGRESS - Upgrade to the full version to scan your entire website. Full scans will identify issues in theme files, shortcodes, widgets, archives, linked pages and PDF files. The automatic scan feature will monitor your website for issues while you are offline and send detailed email reports. The full version has no limit on the number of pages or posts that may be scanned.', 'wp-ada-compliance-basic' ),
				'refresh'             => '<i class="far fa-check-circle" aria-hidden="true"></i> ' . __( 'The report data has been refreshed.', 'wp-ada-compliance-basic' ),
				'ignoreerror'         => '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . __( 'The selected item is now being ignored.', 'wp-ada-compliance-basic' ),
				'ignorestatus'        => '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . __( 'Ignore status has been saved.', 'wp-ada-compliance-basic' ),
				'recheck'             => '<i class="far fa-check-circle" aria-hidden="true"></i> ' . __( 'Scan is complete and error results have been updated. ', 'wp-ada-compliance-basic' ) . '<p class="adaRedText">' . __( ' The basic version is limited to 50 posts, pages, or custom post types during full scans and includes 31 fewer error checks. Upgrade to the full version to identify issues in theme files, custom fields, shortcodes, widgets and other parts of your website.', 'wp-ada-compliance-basic' ) . '</p>',
				'unignoreerror'       => '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . __( 'The selected item has been removed from the ignore list.', 'wp-ada-compliance-basic' ),
				'ignoreerrorthis'     => __( 'This Error', 'wp-ada-compliance-basic' ),
				'ignoreerrortitle'    => '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . __( 'Ignore this instance of the error.', 'wp-ada-compliance-basic' ),
				'unignoreerrortitle'  => '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . __( 'Remove ignore from this error instance.', 'wp-ada-compliance-basic' ),
				'ignorerule'          => '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . __( 'The selected rule is now being ignored. You may re-enable this rule under plugin settings.', 'wp-ada-compliance-basic' ),
				'ignoreruleconfirm'   => __( 'By continuing this error will be removed from the results and all future scans. You may re-enable this scan rule under plugin settings.', 'wp-ada-compliance-basic' ),
				'scanning'            => '<span class="adaworking">&nbsp;</span> ' . __( 'Scan in Progress...', 'wp-ada-compliance-basic' ),
				'scancompleteoverage' => '<i class="far fa-check-circle" aria-hidden="true"></i> ' . __( 'SCAN IS COMPLETE: Up to 50 of your site\'s items were scanned. The basic version is limited to 50 posts, pages, or custom post types during full scans and includes 31 fewer error checks. Upgrade to Pro for unlimited full-site scanning (themes, widgets, menus, archives, custom fields & PDFs), 48 automated fixes, AccessiBot AI remediation, timestamped compliance proof & scan history, and scheduled scans with white-label email reports.', 'wp-ada-compliance-basic' ),
				'scanstatus1'         => '<span class="adaworking">&nbsp;</span> ' . __( 'Scan in Progress... 5 posts or pages complete', 'wp-ada-compliance-basic' ),
				'scanstatus2'         => '<span class="adaworking">&nbsp;</span> ' . __( 'Scan in Progress... 10 posts or pages complete', 'wp-ada-compliance-basic' ),
				'scanstatusprefix'    => '<span class="adaworking">&nbsp;</span> ' . __( 'Scan in Progress... ', 'wp-ada-compliance-basic' ),
				'scanstatussuffix'    => __( ' of up to 50 posts or pages complete. ', 'wp-ada-compliance-basic' ) . '<a href="https://www.wpadacompliance.com/" target="_blank" rel="noopener noreferrer">' . __( 'Upgrade to Pro for unlimited full-site scanning', 'wp-ada-compliance-basic' ) . '</a>',

				'resturl'             => esc_url_raw( get_rest_url() ),
				'nonce'               => wp_create_nonce( 'wp_rest' ),
				'ajaxurl'             => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'dismissnonce'        => wp_create_nonce( 'wp_ada_basic_dismiss_nonce' ),
			)
		);

	}
}

/**
 * Display notices
 **/
function wp_ada_compliance_basic_admin_notices() {
	$allowed_html = array(
		'a'      => array(
			'href'   => array(),
			'target' => array(),
			'class'  => array(),
		),
		'p'      => array( 'class' => array() ),
		'span'   => array( 'class' => array() ),
		'i'      => array(
			'class'       => array(),
			'aria-hidden' => array(),
		),
		'strong' => array(),
		'br'     => array(),
		'h2'     => array(),
	);

	$my_ada_notices = '';

	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );

	if ( strstr( $requesturi, '/wp-admin/post.php' ) ) {

		global $post;
		if ( ! $post || empty( $post->ID ) ) {
			return;
		}

		$is_classic = function_exists( 'wp_ada_compliance_basic_is_classic_editor_screen' ) && wp_ada_compliance_basic_is_classic_editor_screen();

		if ( $is_classic ) {
			global $wpdb;
			$table_name = $wpdb->prefix . 'wp_ada_compliance_basic';
			$rows       = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT errorcode FROM {$table_name} WHERE postid = %d AND `type` = %s AND ignre = 0",
					absint( $post->ID ),
					$post->post_type
				),
				ARRAY_A
			);

			if ( ! empty( $rows ) ) {
				$defs            = function_exists( 'wp_ada_compliance_basic_def' ) ? wp_ada_compliance_basic_def() : array();
				$error_count     = 0;
				$suggested_count = 0;

				foreach ( $rows as $row ) {
					$code          = isset( $row['errorcode'] ) ? sanitize_key( $row['errorcode'] ) : '';
					$display_error = isset( $defs[ $code ]['DisplayError'] ) ? (string) $defs[ $code ]['DisplayError'] : '';
					if ( false !== strpos( $display_error, 'WPADAALERT' ) ) {
						$suggested_count++;
					} else {
						$error_count++;
					}
				}

				$parts = array();
				if ( $error_count > 0 ) {
					$parts[] = sprintf(
						/* translators: %d: number of accessibility errors */
						_n( '%d error', '%d errors', $error_count, 'wp-ada-compliance-basic' ),
						$error_count
					);
				}
				if ( $suggested_count > 0 ) {
					$parts[] = sprintf(
						/* translators: %d: number of suggested improvements */
						_n( '%d suggested improvement', '%d suggested improvements', $suggested_count, 'wp-ada-compliance-basic' ),
						$suggested_count
					);
				}

				$notice_class = $error_count > 0 ? 'notice notice-error' : 'notice notice-warning';
				$report_url   = add_query_arg(
					array(
						'page'     => 'ada_compliance/compliancereportbasic.php',
						'_wpnonce' => wp_create_nonce( 'wp-ada-compliance-nonce' ),
						'view'     => 1,
						'errorid'  => absint( $post->ID ),
						'type'     => $post->post_type,
					),
					admin_url( 'admin.php' )
				);

				echo '<div class="' . esc_attr( $notice_class ) . ' wp-ada-classic-top-notice" role="status">';
				echo '<p><strong>' . esc_html__( 'ADA Compliance:', 'wp-ada-compliance-basic' ) . '</strong> ';
				echo esc_html( implode( ' ' . __( 'and', 'wp-ada-compliance-basic' ) . ' ', $parts ) . ' ' . __( 'found.', 'wp-ada-compliance-basic' ) ) . ' ';
				echo '<a href="#wp-ada-compliance-classic-markers">' . esc_html__( 'Show issues', 'wp-ada-compliance-basic' ) . '</a> · ';
				echo '<a href="' . esc_url( $report_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open full report', 'wp-ada-compliance-basic' );
				echo '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new window)', 'wp-ada-compliance-basic' ) . '</span></a>';
				echo '</p>';
				echo '</div>';
			}
		} else {
			$my_ada_notices = wp_ada_compliance_basic_get_error_list_for_post( $post->ID, $post->post_type );

			if ( '' != $my_ada_notices ) {
				echo '<div class="adaError"><h2>';
				esc_html_e( 'Web Accessibility Compliance Issues:', 'wp-ada-compliance-basic' );
				echo '</h2>';
				echo '<p class="wp_ada_version_message">';
				esc_html_e( 'Upgrade to the full version to enable deep scans on the editor screen, to auto correct issues and enable many time saving features. ', 'wp-ada-compliance-basic' );
				echo '<a href="https://www.wpadacompliance.com/">';
				esc_html_e( 'Learn more or upgrade to unlock time saving features. ', 'wp-ada-compliance-basic' );
				echo '</a>';
				echo '</p>';
				echo wp_kses( $my_ada_notices, $allowed_html );
				echo '</div>';
			}
		}
	}
}

/**
 * Redirect once to the plugin Settings page after a fresh install/activation.
 */
function wp_ada_compliance_basic_activation_redirect() {
	if ( ! get_transient( 'wp_ada_compliance_basic_do_activation_redirect' ) ) {
		return;
	}
	delete_transient( 'wp_ada_compliance_basic_do_activation_redirect' );

	if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	wp_safe_redirect( admin_url( 'admin.php?page=wp-ada-compliance-basic-admin#wp_ada_compliance_basic_filters' ) );
	exit;
}

/**
 * Handle dismissal of the one-time upgrade notice for new Content Filters.
 */
function wp_ada_compliance_basic_handle_dismiss_notice() {
	if ( ! isset( $_POST['wp_ada_basic_dismiss_filters_notice'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'wp_ada_basic_dismiss_filters_notice_action', 'wp_ada_basic_dismiss_filters_nonce' );
	update_option( 'wp_ada_compliance_basic_show_filters_notice', '0' );
}

/**
 * Display a one-time admin notice after upgrade prompting users to enable the new Content Filters.
 */
function wp_ada_compliance_basic_new_filters_upgrade_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( '1' !== get_option( 'wp_ada_compliance_basic_show_filters_notice', '0' ) ) {
		return;
	}

	$settings_url = admin_url( 'admin.php?page=wp-ada-compliance-basic-admin#wp_ada_compliance_basic_filters' );
	echo '<div class="notice notice-info" role="status" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px;">';
	echo '<p style="margin: 0;"><strong>' . esc_html__( 'New in WP ADA Compliance Check Basic:', 'wp-ada-compliance-basic' ) . '</strong> ';
	esc_html_e( 'Free automated Content Filters are now available (including lang/dir attributes, skip link, focus outlines, link underlines, scalable viewport, new-window handling, and more). All new filters default to Off.', 'wp-ada-compliance-basic' );
	echo ' <a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Review and enable Content Filters', 'wp-ada-compliance-basic' ) . '</a></p>';
	echo '<form method="post" style="margin: 0;">';
	wp_nonce_field( 'wp_ada_basic_dismiss_filters_notice_action', 'wp_ada_basic_dismiss_filters_nonce' );
	echo '<button type="submit" name="wp_ada_basic_dismiss_filters_notice" value="1" class="button button-secondary">' . esc_html__( 'Dismiss', 'wp-ada-compliance-basic' ) . '</button>';
	echo '</form>';
	echo '</div>';
}

/**
 * Display html_validation notification
 */
function wp_ada_compliance_basic_html_validation_notification() {

	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );

	if ( ! strstr( $requesturi, 'page=ada_compliance' ) && ! strstr( $requesturi, 'page=wp-ada-compliance-basic-admin' ) && ! strstr( $requesturi, '/wp-admin/index.php' ) ) {
		return;
	}

	if ( ! wp_ada_compliance_basic_is_notice_active( 'notice-wpadabasichtmlvalidation-30' ) ) {
		return;
	}

	// html validation.
	if ( ! is_plugin_active( 'html-validation/html-validation.php' ) ) {
		echo '<div data-wp-ada-dismissible="notice-wpadabasichtmlvalidation-30" class="notice notice-error is-dismissible wp-ada-compliance-notification wp-ada-basic-dismissible-notice" >';
		esc_html_e( 'HTML code validation is an important part of ensuring ADA compliance of your website. Install the ', 'wp-ada-compliance-basic' );
		echo '<a href="https://www.alumnionlineservices.com/php-scripts/html-validation/">';
		esc_html_e( 'FREE HTML Validation plugin', 'wp-ada-compliance-basic' );
		echo '</a>';
		esc_html_e( ' to find and correct HTML code issues.', 'wp-ada-compliance-basic' );
		echo '</div>';
	}
}
add_action( 'admin_notices', 'wp_ada_compliance_basic_html_validation_notification' );

/**
 * Display notifications
 **/
function wp_ada_compliance_basic_notification() {

	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );

	if ( ! strstr( esc_url_raw( wp_unslash( $requesturi ) ), 'page=ada_compliance' ) ) {
		return;
	}

	if ( ! wp_ada_compliance_basic_is_notice_active( 'notice-wpadabasicfacebook-30' ) ) {
		return;
	}
	echo '<div data-wp-ada-dismissible="notice-wpadabasicfacebook-30" class="notice notice-error is-dismissible wp-ada-facebook-like wp-ada-basic-dismissible-notice" >';

	if ( 1 == get_option( 'wp_ada_compliance_basic_rescan_required', 0 ) ) {
		echo '<span style="font-weight:bold; ">';
		esc_html_e( 'A new version of WP ADA Compliance Basic has been installed. Please rescan your website to take advantage of the new features and compliance checks that were added. ', 'wp-ada-compliance-basic' );
		echo '</span> ';
	}

	esc_html_e( 'WP ADA Compliance Basic is limited to 50 posts, pages, or custom post types, includes 31 fewer error checks and will not scan your entire website. For archives, terms, theme files, and content outside of WordPress upgrade to the full version, use the WAVE web accessibility evaluation tool or our free single page scanner to identify issues.', 'wp-ada-compliance-basic' );

	echo '</div>';
}
add_action( 'admin_notices', 'wp_ada_compliance_basic_notification' );

/**
 * Add links to post/page list edit.php
 *
 * @param  mixed $actions the actions.
 * @param  mixed $post the post.
 */
function wp_ada_compliance_basic_add_post_editor_link( $actions, $post ) {
	if ( ! current_user_can( 'edit_pages' ) ) {
		return $actions;
	}

	$post_types = get_option( 'wp_ada_compliance_basic_posttypes', array( 'page', 'post', 'attachment' ) );
	if ( ! in_array( $post->post_type, $post_types ) ) {
		return $actions;
	}

	$title               = __( 'Scan for Web Accessibility Issues', 'wp-ada-compliance-basic' );
	$nonce               = wp_create_nonce( 'wp-ada-compliance-nonce' );
	$actions['scanpost'] = '<a href="' . esc_url( get_site_url() ) . '/wp-admin/admin.php?page=ada_compliance%2Fcompliancereportbasic.php&_wpnonce=' . esc_attr( $nonce ) . '&scansingle=1&startscan=1&postid=' . esc_attr( $post->ID ) . '&view=1&searchtitle=' . esc_attr( $post->ID ) . '&type=' . esc_attr( $post->post_type ) . '" title="' . esc_attr( $title ) . '" >' . __( 'Check For Issues', 'wp-ada-compliance-basic' ) . '</a>';

	$enablewave = get_option( 'wp_ada_compliance_basic_enablewave', 'true' );
	if ( 'true' == $enablewave ) {
		$actions['evaluatewavepost'] = '<a href="http://wave.webaim.org/report#/' . esc_url( site_url() ) . '/?p=' . esc_attr( $post->ID ) . '">' . __( 'Evaluate with Wave', 'wp-ada-compliance-basic' ) . '</a>';

		// if html validation plugin not installed.
		if ( ! array_key_exists( 'htmlvalidate', $actions ) ) {
			$actions['w3cvalidatepost'] = '<a href="https://validator.w3.org/nu/?doc=' . esc_url( site_url() ) . '/?p=' . esc_attr( $post->ID ) . '">' . __( 'Validate HTML', 'wp-ada-compliance-basic' ) . '</a>';
		}
	}

	return $actions;
}

/**
 * Remove startscan from paginate links
 *
 * @param  mixed $link the link.
 */
function wp_ada_compliance_basic_remove_query_args( $link ) {

	$link = filter_input( INPUT_GET, 'scansingle' ) ? remove_query_arg( 'scansingle', $link ) : $link;
	$link = filter_input( INPUT_GET, 'startscan' ) ? remove_query_arg( 'startscan', $link ) : $link;

	return $link;
}
add_filter( 'paginate_links', 'wp_ada_compliance_basic_remove_query_args' );

/**
 * Remove child nodes with simple dom
 *
 * @param  mixed $parent_node the parent node.
 */
function wp_ada_compliance_basic_simple_dom_remove_child( simple_html_dom_node $parent_node ) {
	$parent_node->innertext = '';
	$error                  = $parent_node->save();
	return $error;
}

/**
 * Check if is_admin or rest api for new editor
 *
 * @param  mixed $ignore_is_admin whether to ignore is admin.
 */
function wp_ada_compliance_basic_check_is_admin( $ignore_is_admin = 0 ) {
	if ( 0 == $ignore_is_admin && function_exists( 'is_admin' ) && is_admin() ) {
		return 1;
	}

	if ( isset( $_REQUEST['rest_route'] ) && ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ) ) ) ) {
		return;
	}

	$prefix = rest_get_url_prefix();
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST
			|| isset( $_REQUEST['rest_route'] )
				&& 0 === strpos( trim( sanitize_text_field( wp_unslash( $_REQUEST['rest_route'] ) ), '\\/' ), $prefix, 0 ) ) {
		return true;
	}

		// (#3)
		$rest_url    = wp_parse_url( site_url( $prefix ) );
		$current_url = wp_parse_url( add_query_arg( array() ) );

	if ( ! is_array( $current_url ) || ! is_array( $rest_url ) || ! array_key_exists( 'path', $current_url ) || ! array_key_exists( 'path', $rest_url ) ) {
		return false;
	}

		return 0 === strpos( $current_url['path'], $rest_url['path'], 0 );
}

/**
 * Support various editors guttenberg, beaver builder, elementor
 * Register endpoints to update button on editor screens
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/errorstatus/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_update_report_button',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
		// display error notice.
		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/displaynotice/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_admin_notices_editor',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
	}
);



/**
 *  Update button
 */
function wp_ada_compliance_basic_update_report_button( $data ) {

	check_ajax_referer( 'wp_rest', '_wpnonce' );

	$post = get_post( (int) $data['id'] );

	if ( wp_ada_compliance_basic_reported_errors_check( $post->ID, $post->post_type ) ) {
		$nonce   = wp_create_nonce( 'wp-ada-compliance-nonce' );
		$button  = '<a href="' . esc_url( get_site_url() ) . '/wp-admin/admin.php?page=ada_compliance/compliancereportbasic.php&_wpnonce=' . esc_attr( $nonce ) . '&view=1&errorid=' . esc_attr( $post->ID ) . '&type=' . esc_attr( $post->post_type ) . '&iframe=1&TB_iframe=true&width=900&height=550" class="thickbox btnwpada btnwpada-warning adareportlink">';
		$button .= __( 'Accessibility Report', 'wp-ada-compliance-basic' );
		$button .= '</a>';
	} else {
		$button = '<i class="fas fa-thumbs-up btnwpada" style="font-size: 200%; background-color: #005700; color: #fff; width: 100px; padding: 5px;" aria-hidden="true" title="' . __( 'No Issues', 'wp-ada-compliance-basic' ) . '"></i>';
	}

	return $button;
}

/**
 * Display error notice
 */
function wp_ada_compliance_basic_admin_notices_editor( $data ) {

	check_ajax_referer( 'wp_rest', '_wpnonce' );

	$post   = get_post( (int) $data['id'] );
	$notice = '';
	if ( wp_ada_compliance_basic_reported_errors_check( $post->ID, $post->post_type ) ) {
		$notice .= __( 'This page has one or more web accessibility problems. View the ', 'wp-ada-compliance-basic' );
		$nonce   = wp_create_nonce( 'wp-ada-compliance-nonce' );
		$notice .= '<a href="' . esc_url( get_site_url() ) . '/wp-admin/admin.php?page=ada_compliance/compliancereportbasic.php&_wpnonce=' . esc_attr( $nonce ) . '&view=1&errorid=' . esc_attr( $post->ID ) . '&type=' . esc_attr( $post->post_type ) . '&iframe=1&TB_iframe=true&width=900&height=550" class="thickbox adareportlink">';
		$notice .= __( 'Accessibility Report', 'wp-ada-compliance-basic' );
		$notice .= '</a>';
		$notice .= '<p class="wp_ada_version_message">';
		$notice .= __( 'Upgrade to the full version to enable deep scans on the editor screen, to auto correct issues and enable many time saving features. ', 'wp-ada-compliance-basic' );
		$notice .= '<a href="https://www.wpadacompliance.com/">';
		$notice .= __( 'Learn more or upgrade to unlock time saving features. ', 'wp-ada-compliance-basic' );
		$notice .= '</a>';
		$notice .= '</p>';
	}
	return $notice;
}

/**
 * Set max execution time and memory limit
 **/
function wp_ada_compliance_basic_set_php_ini_settings( $restart = 0 ) {

	if ( '1' == $restart ) {
		set_time_limit( 300 );
	}
	// set required php settings.
	if ( ini_get( 'max_execution_time' ) < 300 ) {
		ini_set( 'max_execution_time', 600 );
	}

	if ( wp_ada_compliance_basic_return_bytes( ini_get( 'memory_limit' ) ) < 536870912 ) {
		ini_set( 'memory_limit', '512M' );
	}
}

/**
 * Convert memory limit to bytes
 */
function wp_ada_compliance_basic_return_bytes( $val ) {
	$val  = trim( $val );
	$last = strtolower( $val[ strlen( $val ) - 1 ] );
	$val  = (int) $val;
	switch ( $last ) {

		case 'g':
			$val *= 1024;
		case 'm':
			$val *= 1024;
		case 'k':
			$val *= 1024;
	}
	return $val;
}


/**
 * Display promotion
 **/
function wp_ada_compliance_basic_promotions() {
	echo '<div class="wp-ada-basic-promo-bar printhidden">';
	echo '<div class="wp-ada-basic-promo-content">';
	echo '<span class="wp-ada-basic-promo-badge">' . esc_html__( 'PRO', 'wp-ada-compliance-basic' ) . '</span>';
	echo '<p class="wp-ada-basic-promo-text"><strong>' . esc_html__( 'Unlock full-site scanning & automated fixes:', 'wp-ada-compliance-basic' ) . '</strong> ' . esc_html__( 'Remove the 50-item scan limit, add 31 WCAG checks, scan themes & widgets, and unlock AccessiBot AI plus timestamped compliance proof & scan history.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '<div class="wp-ada-basic-promo-actions">';
	echo '<a href="' . esc_url( 'https://www.wpadacompliance.com/free-trial/' ) . '" class="wp-ada-basic-promo-cta wp-ada-basic-promo-cta--trial" target="_blank" rel="noopener noreferrer">';
	echo esc_html__( 'Start 5-Day Free Trial', 'wp-ada-compliance-basic' );
	echo '<span class="screen-reader-text"> (' . esc_html__( 'opens in a new tab', 'wp-ada-compliance-basic' ) . ')</span>';
	echo '</a>';
	echo '<a href="' . esc_url( 'https://www.wpadacompliance.com/' ) . '" class="wp-ada-basic-promo-cta" target="_blank" rel="noopener noreferrer">';
	echo esc_html__( 'Upgrade to Pro', 'wp-ada-compliance-basic' );
	echo ' <i class="fas fa-arrow-right" aria-hidden="true"></i>';
	echo '<span class="screen-reader-text"> (' . esc_html__( 'opens in a new tab', 'wp-ada-compliance-basic' ) . ')</span>';
	echo '</a>';
	echo '</div>';
	echo '</div>';
}

/**
 * Add screen reader commitment link
 */
function wp_ada_compliance_basic_committed_link() {
	echo '<a href="https://www.wpadacompliance.com" class="screen-reader-text" title="' . esc_html__( 'Click this link to learn more about the WP ADA Compliance plugin.', 'wp-ada-compliance-basic' ) . '">';
	esc_html_e( 'The owner of this website has made a commitment to accessibility and inclusion, please report any problems that you encounter using the contact form on this website. This site uses the WP ADA Compliance Check plugin to enhance accessibility.', 'wp-ada-compliance-basic' );
	echo '</a>';
}
add_action( 'wp_footer', 'wp_ada_compliance_basic_committed_link' );

/**
 * Return the allowlisted 30-day dismissible notice/modal keys.
 *
 * @return array
 */
function wp_ada_compliance_basic_get_dismissible_keys() {
	return array(
		'notice-wpadabasichtmlvalidation-30',
		'notice-wpadabasicfacebook-30',
		'notice-wpadabasicpropromo-30',
	);
}

/**
 * Check whether a 30-day dismissible notice or modal should be shown to the current user.
 *
 * @param string $notice_key Allowlisted notice key.
 * @return bool
 */
function wp_ada_compliance_basic_is_notice_active( $notice_key ) {
	$notice_key = sanitize_key( $notice_key );
	if ( ! in_array( $notice_key, wp_ada_compliance_basic_get_dismissible_keys(), true ) ) {
		return false;
	}

	$user_id = get_current_user_id();
	if ( $user_id <= 0 ) {
		return false;
	}

	$dismissed_at = get_user_meta( $user_id, 'wp_ada_basic_dismissed_' . $notice_key, true );
	if ( is_numeric( $dismissed_at ) && ( time() - (int) $dismissed_at ) < ( 30 * DAY_IN_SECONDS ) ) {
		return false;
	}

	return true;
}

/**
 * Persist a 30-day notice/modal dismissal for the current user via POST AJAX.
 */
function wp_ada_compliance_basic_dismiss_notice_ajax() {
	$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
	if ( 'POST' !== $request_method ) {
		wp_send_json_error( array( 'message' => __( 'Method not allowed.', 'wp-ada-compliance-basic' ) ), 405 );
	}

	check_ajax_referer( 'wp_ada_basic_dismiss_nonce', 'nonce' );

	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'wp-ada-compliance-basic' ) ), 403 );
	}

	$notice_key = isset( $_POST['notice_key'] ) ? sanitize_key( wp_unslash( $_POST['notice_key'] ) ) : '';
	if ( ! in_array( $notice_key, wp_ada_compliance_basic_get_dismissible_keys(), true ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid notice key.', 'wp-ada-compliance-basic' ) ), 400 );
	}

	update_user_meta( get_current_user_id(), 'wp_ada_basic_dismissed_' . $notice_key, time() );
	wp_send_json_success( array( 'dismissed' => $notice_key ) );
}
add_action( 'wp_ajax_wp_ada_basic_dismiss_notice', 'wp_ada_compliance_basic_dismiss_notice_ajax' );

/**
 * Render the once-a-month Pro & AccessiBot AI feature overview modal on plugin admin screens.
 */
function wp_ada_compliance_basic_render_pro_promo_modal() {
	if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	// Do not render inside thickbox/report iframes.
	if ( isset( $_GET['iframe'] ) || isset( $_GET['TB_iframe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	$requesturi = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	if ( ! strstr( $requesturi, 'page=ada_compliance' ) && ! strstr( $requesturi, 'page=wp-ada-compliance-basic-admin' ) ) {
		return;
	}

	if ( ! wp_ada_compliance_basic_is_notice_active( 'notice-wpadabasicpropromo-30' ) ) {
		return;
	}
	?>
	<div class="wp-ada-basic-ask-ai-modal wp-ada-basic-pro-promo-modal wp-ada-compliance-modal-wrapper printhidden" id="wp-ada-basic-pro-promo-modal" role="dialog" aria-modal="true" aria-labelledby="wp-ada-basic-pro-promo-title" aria-describedby="wp-ada-basic-pro-promo-subtitle" data-notice-key="notice-wpadabasicpropromo-30">
		<div class="wp-ada-compliance-modal-inner">
			<button type="button" class="wp-ada-compliance-modal-close wp-ada-pro-promo-dismiss" aria-label="<?php esc_attr_e( 'Close Pro features overview', 'wp-ada-compliance-basic' ); ?>">
				<i class="fas fa-times" aria-hidden="true"></i>
			</button>

			<div class="wp-ada-ai-modal-header">
				<div class="wp-ada-ai-modal-icon" aria-hidden="true"><i class="fas fa-rocket"></i></div>
				<div class="wp-ada-ai-modal-heading-group">
					<span class="wp-ada-ai-example-badge"><?php esc_html_e( 'WP ADA Compliance Check Pro', 'wp-ada-compliance-basic' ); ?></span>
					<h2 id="wp-ada-basic-pro-promo-title" class="wp-ada-ai-modal-title"><?php esc_html_e( 'Upgrade to Full-Site Accessibility & AccessiBot AI Remediation', 'wp-ada-compliance-basic' ); ?></h2>
					<p id="wp-ada-basic-pro-promo-subtitle" class="wp-ada-ai-modal-subtitle"><?php esc_html_e( 'You\'re using the Basic edition (limited to 50 posts/pages and core checks). Upgrade to Pro to scan your entire site, automate fixes, and unlock new AI tools.', 'wp-ada-compliance-basic' ); ?></p>
				</div>
			</div>

			<div class="accessibot-ai-modal-body">
				<section class="wp-ada-ai-pitch-card" aria-labelledby="wp-ada-pro-promo-ai-heading">
					<h3 id="wp-ada-pro-promo-ai-heading" class="wp-ada-ai-pitch-title"><?php esc_html_e( 'New AI-Powered Features (AccessiBot AI)', 'wp-ada-compliance-basic' ); ?></h3>
					<ul class="wp-ada-ai-pitch-features wp-ada-pro-promo-features">
						<li>
							<i class="fas fa-magic" aria-hidden="true"></i>
							<span><strong><?php esc_html_e( '1-Click AI Code Remediation:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Get tailored WCAG 2.2 AA guidance, Before/After code previews, and Apply Fix to Post directly inside your compliance reports (works with Gutenberg, Classic Editor, Elementor, and Beaver Builder).', 'wp-ada-compliance-basic' ); ?></span>
						</li>
						<li>
							<i class="fas fa-image" aria-hidden="true"></i>
							<span><strong><?php esc_html_e( 'AI Alt Text Generator:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Analyze Media Library and post images automatically to draft accurate, context-aware alternative text.', 'wp-ada-compliance-basic' ); ?></span>
						</li>
						<li>
							<i class="fas fa-file-pdf" aria-hidden="true"></i>
							<span><strong><?php esc_html_e( 'AI PDF Remediation & HTML Conversion:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Automatically flag untagged or missing-language PDFs in your Media Library and remediate them into tagged, accessible PDFs or convert them into accessible WordPress HTML pages in one click.', 'wp-ada-compliance-basic' ); ?></span>
						</li>
					</ul>
				</section>

				<section class="wp-ada-ai-example-card wp-ada-pro-promo-core-card" aria-labelledby="wp-ada-pro-promo-core-heading">
					<div class="wp-ada-ai-example-header">
						<h3 id="wp-ada-pro-promo-core-heading" class="wp-ada-ai-example-issue"><?php esc_html_e( 'Full-Site Scanning, Automation & Reporting (Pro)', 'wp-ada-compliance-basic' ); ?></h3>
					</div>
					<div class="wp-ada-ai-example-content">
						<ul class="wp-ada-ai-pitch-features wp-ada-pro-promo-features">
							<li>
								<i class="fas fa-globe" aria-hidden="true"></i>
								<span><strong><?php esc_html_e( 'Unlimited Full-Site Scanning:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Remove the 50-item limit to scan unlimited posts, pages, and custom post types plus theme files, widgets, menus, archives, taxonomies, custom fields, CSS, iframes, and PDFs.', 'wp-ada-compliance-basic' ); ?></span>
							</li>
							<li>
								<i class="fas fa-check-double" aria-hidden="true"></i>
								<span><strong><?php esc_html_e( 'Expanded WCAG 2.2 AA & Auto-Corrections:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Add 31 extra accessibility checks (83 total) and upgrade from 11 Basic auto-fixes to 48 built-in Pro fixes (PDF upload blocking, file size/type on links, missing page titles, custom skip links, landmarks, ARIA, and more).', 'wp-ada-compliance-basic' ); ?></span>
							</li>
							<li>
								<i class="fas fa-calendar-check" aria-hidden="true"></i>
								<span><strong><?php esc_html_e( 'Scheduled Scans & Exports:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Run automated recurring scans and export or email reports in PDF and Excel formats.', 'wp-ada-compliance-basic' ); ?></span>
							</li>
							<li>
								<i class="fas fa-universal-access" aria-hidden="true"></i>
								<span><strong><?php esc_html_e( 'Accessibility Widget & Link Inventory:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Offer visitors an accessible front-end toolbar and monitor PDFs and external links across your site.', 'wp-ada-compliance-basic' ); ?></span>
							</li>
						</ul>
					</div>
				</section>

				<div class="wp-ada-ai-pitch-actions wp-ada-pro-promo-actions">
					<a href="<?php echo esc_url( 'https://www.wpadacompliance.com/' ); ?>" target="_blank" rel="noopener noreferrer" class="wp-ada-ai-cta-primary">
						<i class="fas fa-rocket" aria-hidden="true"></i>
						<?php esc_html_e( 'Upgrade to Pro', 'wp-ada-compliance-basic' ); ?>
						<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wp-ada-compliance-basic' ); ?></span>
					</a>
					<a href="<?php echo esc_url( 'https://www.wpadacompliance.com/pdf-remediation/' ); ?>" target="_blank" rel="noopener noreferrer" class="wp-ada-ai-cta-secondary">
						<?php esc_html_e( 'Explore AI & PDF Remediation', 'wp-ada-compliance-basic' ); ?>
						<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wp-ada-compliance-basic' ); ?></span>
						<i class="fas fa-external-link-alt" aria-hidden="true"></i>
					</a>
					<button type="button" class="wp-ada-pro-promo-later-btn wp-ada-pro-promo-dismiss">
						<?php esc_html_e( 'Remind Me Next Month', 'wp-ada-compliance-basic' ); ?>
					</button>
				</div>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'admin_footer', 'wp_ada_compliance_basic_render_pro_promo_modal' );
