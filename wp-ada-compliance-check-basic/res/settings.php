<?php
/**
 * Plugin - WP ADA Compliance Check
 * functions to display admin setting pages and process related actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	die;
}
/**
 * Add the admin settings
 */
function wp_ada_compliance_basic_admin_init() {

	add_settings_section( 'wp_ada_compliance_basic_scantypes', __( 'Content To Monitor', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_scantypetext', 'wp_ada_compliance_basic' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_posttypes',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_posttypes',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_posttypes', '', 'wp_ada_compliance_basic_settings_posttypes', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_scantypes' );

	add_settings_section( 'wp_ada_compliance_basic_filters', __( 'Content Filters', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_filtertext', 'wp_ada_compliance_basic' );

	$basic_toggle_filters = array(
		'wp_ada_compliance_basic_add_lang_dir'           => 'wp_ada_compliance_basic_settings_add_lang_dir',
		'wp_ada_compliance_basic_remove_tabindex'        => 'wp_ada_compliance_basic_settings_remove_tabindex',
		'wp_ada_compliance_basic_remove_title_attrs'     => 'wp_ada_compliance_basic_settings_remove_title_attrs',
		'wp_ada_compliance_basic_force_link_underline'   => 'wp_ada_compliance_basic_settings_force_link_underline',
		'wp_ada_compliance_basic_make_viewport_scalable' => 'wp_ada_compliance_basic_settings_make_viewport_scalable',
		'wp_ada_compliance_basic_add_skip_link'          => 'wp_ada_compliance_basic_settings_add_skip_link',
		'wp_ada_compliance_basic_label_comment_form'     => 'wp_ada_compliance_basic_settings_label_comment_form',
		'wp_ada_compliance_basic_label_search_form'      => 'wp_ada_compliance_basic_settings_label_search_form',
		'wp_ada_compliance_basic_add_focus_outline'      => 'wp_ada_compliance_basic_settings_add_focus_outline',
		'wp_ada_compliance_basic_handle_empty_search'    => 'wp_ada_compliance_basic_settings_handle_empty_search',
	);

	foreach ( $basic_toggle_filters as $option_key => $callback ) {
		register_setting(
			'wp_ada_compliance_basic_options',
			$option_key,
			array(
				'type'              => 'string',
				'default'           => 'false',
				'sanitize_callback' => 'wp_ada_compliance_basic_validate_true_default_false',
			)
		);
		add_settings_field( $option_key, '', $callback, 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_filters' );
	}

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_new_window_links',
		array(
			'type'              => 'string',
			'default'           => 'false',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_new_window_links',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_new_window_links', '', 'wp_ada_compliance_basic_settings_new_window_links', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_filters' );

	register_setting( 'wp_ada_compliance_basic_options', 'wp_ada_compliance_basic_filter_content' );
	add_settings_field( 'wp_ada_compliance_basic_filter_content', '', 'wp_ada_compliance_basic_settings_filter_content', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_filters' );

	add_settings_section( 'wp_ada_compliance_basic_notify', __( 'Scan & Notification - (PRO)', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_notifications', 'wp_ada_compliance_basic' );

	register_setting( 'wp_ada_compliance_basic_options', 'wp_ada_compliance_basic_full_scan_post_count' );
	add_settings_field( 'wp_ada_compliance_basic_full_scan_post_count', '', 'wp_ada_compliance_basic_settings_full_scan_post_count', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_notify' );

	add_settings_section( 'wp_ada_compliance_basic_scan_rules', __( 'Scan Rules', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_scan_rule_text', 'wp_ada_compliance_basic' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_scan_rules',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_scan_rules',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_scan_rules', '', 'wp_ada_compliance_basic_settings_scan_rules', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_scan_rules' );

	add_settings_section( 'wp_ada_compliance_basic_ai', __( 'AI Assistant - (PRO)', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_ai_text', 'wp_ada_compliance_basic' );

	register_setting( 'wp_ada_compliance_basic_options', 'wp_ada_compliance_basic_use_ai_assistant' );
	add_settings_field( 'wp_ada_compliance_basic_use_ai_assistant', '', 'wp_ada_compliance_basic_settings_use_ai_assistant', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_ai' );

	add_settings_section( 'wp_ada_compliance_basic_widget', __( 'Widget - (PRO)', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_widget_text', 'wp_ada_compliance_basic' );

	register_setting( 'wp_ada_compliance_basic_options', 'wp_ada_compliance_basic_use_accessibility_widget' );
	add_settings_field( 'wp_ada_compliance_basic_use_accessibility_widget', '', 'wp_ada_compliance_basic_settings_use_accessibility_widget', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_widget' );

	add_settings_section( 'wp_ada_compliance_basic_browser_extension', __( 'Browser Extension - (PRO)', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_browser_extension_text', 'wp_ada_compliance_basic' );

	register_setting( 'wp_ada_compliance_basic_options', 'wp_ada_compliance_basic_use_browser_extension' );
	add_settings_field( 'wp_ada_compliance_basic_use_browser_extension', '', 'wp_ada_compliance_basic_settings_use_browser_extension', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_browser_extension' );

	

	add_settings_section( 'wp_ada_compliance_basic_main', __( 'Misc Settings', 'wp-ada-compliance-basic' ), 'wp_ada_compliance_basic_text', 'wp_ada_compliance_basic' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_errors_per_page',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_errors_per_page',
		)
	);
	add_settings_field( 'wp_ada_compliance_errors_per_page', '', 'wp_ada_compliance_basic_settings_errors_per_page', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_attachmenttitles',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_true_default_false',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_attachmenttitles', '', 'wp_ada_compliance_basic_settings_attachmenttitles', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_settingsusers',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_settingsusers',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_settingsusers', '', 'wp_ada_compliance_basic_settings_settingsusers', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_language_code',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_language_code',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_language_code', '', 'wp_ada_compliance_basic_settings_language_code', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_foreground_color',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_foreground_color',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_foreground_color', '', 'wp_ada_compliance_basic_settings_foreground_color', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_background_color',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_background_color',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_background_color', '', 'wp_ada_compliance_basic_settings_background_color', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_starting_h_level',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_starting_h_level',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_starting_h_level', '', 'wp_ada_compliance_basic_settings_starting_h_level', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_enablewave',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_false_default_true',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_enablewave', '', 'wp_ada_compliance_basic_settings_enablewave', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );

	register_setting(
		'wp_ada_compliance_basic_options',
		'wp_ada_compliance_basic_retain_settings',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'wp_ada_compliance_basic_validate_true_default_false',
		)
	);
	add_settings_field( 'wp_ada_compliance_basic_retain_settings', '', 'wp_ada_compliance_basic_settings_retain_settings', 'wp_ada_compliance_basic', 'wp_ada_compliance_basic_main' );
}

/**
 * Instructions for notification settings
 */
function wp_ada_compliance_basic_notifications() {
}
/**
 * Instructions for misc settings
 */
function wp_ada_compliance_basic_text() {
	echo '<div class="wp-ada-tab-banner" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px;">';
	echo '<div style="display: flex; align-items: center; gap: 14px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-sliders-h" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 19px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Misc Settings', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #64748b; font-size: 13.5px;">' . esc_html__( 'General options including pagination, role capabilities, default contrast colors, and heading structure.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';
	echo '</div>';
}

/**
 * Scan rule section
 */
function wp_ada_compliance_basic_scan_rule_text() {
	echo '<div class="wp-ada-tab-banner" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px;">';
	echo '<div style="display: flex; align-items: center; gap: 14px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-tasks" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 19px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Scan Rules', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #64748b; font-size: 13.5px;">' . esc_html__( 'Select the accessibility guidelines and error rules evaluated during content scans.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';
	echo '</div>';
}

/**
 * Widget section text goes here
 */
function wp_ada_compliance_basic_widget_text() {
}

/**
 * Browser Extension section text goes here
 */
function wp_ada_compliance_basic_browser_extension_text() {
}

/**
 * AI Assistant section text
 */
function wp_ada_compliance_basic_ai_text() {
	echo '<p class="ada_compliance_settings_text">';
	esc_html_e( 'AccessiBot AI automated code remediation, image alt text generation, and in-WordPress PDF/UA remediation features are available exclusively in the full version (with 10 starter credits included).', 'wp-ada-compliance-basic' );
	echo '</p>';
}

/**
 * Display AI Assistant & PDF Remediation settings marketing pitch
 */
function wp_ada_compliance_basic_settings_use_ai_assistant() {
	echo '<div class="wp-ada-ai-pitch-wrapper" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 28px; margin-bottom: 24px;">';

	echo '<div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-robot" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 20px; color: #0f172a; font-weight: 700;">' . esc_html__( 'AccessiBot AI & Automated PDF Remediation', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #475569; font-size: 14px;">' . esc_html__( 'One pay-as-you-go credit balance powers 1-click AI code fixes, alt text generation, PDF/UA scanning, full PDF remediation, and HTML5 conversion in Pro.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';

	echo '<p class="adamarketingtext" style="font-size: 14.5px; line-height: 1.6; color: #334155; margin-bottom: 24px;">';
	esc_html_e( 'Upgrade to WP ADA Compliance Check Pro to unlock AccessiBot AI and built-in PDF remediation—with 10 starter credits included (enough for up to 100 AI lookups). Analyze complex WCAG 2.1/2.2 AA code snippets, get drop-in replacement code with a single click, and remediate untagged PDFs without leaving WordPress.', 'wp-ada-compliance-basic' );
	echo '</p>';

	echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin-bottom: 24px;">';

	// Feature 1
	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-magic" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( '1-Click AI Code Remediation', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'AccessiBot generates Before/After WCAG 2.2 AA replacement code and applies supported fixes directly inside your compliance reports.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	// Feature 2
	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-image" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'AI Alt Text Generator', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Drafts clear, context-aware alternative text for images in your Media Library and PDFs while preserving existing author-written alt text.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	// Feature 3
	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-life-ring" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'In-Report AI Guidance', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Click the AccessiBot icon next to any error for plain-English explanations and step-by-step developer remediation instructions.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	// Feature 4
	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-file-pdf" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Automated PDF/UA Remediation', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Automatically tags headings (H1-H6), paragraphs, lists, reading order, AI alt text, and semantic TH/TD data tables directly inside WordPress.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	// Feature 5
	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-file-code" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'PDF to Accessible HTML5', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Converts inaccessible PDFs into clean, semantic WCAG-compliant HTML5 (or a Draft WordPress page) while keeping your original file intact.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	// Feature 6
	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-search" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Automated PDF/UA Scanning', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Runs an instant structural defect audit on any PDF—regardless of page count—to pinpoint issues before or after remediation.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '</div>'; // end grid

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-left: 4px solid #0073aa; border-radius: 6px; padding: 16px 20px; margin-bottom: 24px;">';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 15px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Simple Pay-As-You-Go Pricing ($1.00 / Credit — No Subscription)', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0 0 8px 0; font-size: 13px; color: #334155;">' . esc_html__( 'New Pro accounts include 10 starter credits. Credits are only deducted after successful processing:', 'wp-ada-compliance-basic' ) . '</p>';
	echo '<ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #1e293b; line-height: 1.65;">';
	echo '<li><strong>' . esc_html__( '$0.10 (0.10 credits)', 'wp-ada-compliance-basic' ) . '</strong> ' . esc_html__( 'per AccessiBot AI lookup and 1-click fix guidance', 'wp-ada-compliance-basic' ) . '</li>';
	echo '<li><strong>' . esc_html__( '$0.50 (0.50 credits)', 'wp-ada-compliance-basic' ) . '</strong> ' . esc_html__( 'per PDF/UA validation scan (flat rate, any page count)', 'wp-ada-compliance-basic' ) . '</li>';
	echo '<li><strong>' . esc_html__( '$0.50 (0.50 credits)', 'wp-ada-compliance-basic' ) . '</strong> ' . esc_html__( 'per PDF conversion to accessible HTML5 (flat rate, any page count)', 'wp-ada-compliance-basic' ) . '</li>';
	echo '<li><strong>' . esc_html__( '$0.95 (0.95 credits)', 'wp-ada-compliance-basic' ) . '</strong> ' . esc_html__( 'per page for full automated PDF remediation', 'wp-ada-compliance-basic' ) . '</li>';
	echo '</ul>';
	echo '<p style="margin: 10px 0 0 0; font-size: 13px;"><a href="https://www.wpadacompliance.com/pdf-remediation/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Learn more about AccessiBot AI & Automated PDF Remediation', 'wp-ada-compliance-basic' ) . '</a></p>';
	echo '</div>';

	echo '<div style="text-align: center; margin-top: 10px;">';
	echo '<a href="https://www.wpadacompliance.com" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard" style="font-size: 15px; padding: 12px 28px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;"><i class="fas fa-rocket" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Full Version to Unlock AI & PDF Features', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '</div>';

	echo '</div>'; // end wrapper
}



/**
 * Filter section text goes here
 */
function wp_ada_compliance_basic_filtertext() {
	echo '<p class="ada_compliance_settings_text">';
	esc_html_e( 'Basic includes 11 free, opt-in automated Content Filters below. Upgrade to the full version to unlock 37 additional auto-fixes (48 total).', 'wp-ada-compliance-basic' );
	echo '</p>';
}

/**
 * Validate Basic new-window links option ('false', 'remove', or 'addtitle').
 *
 * @param string $value Submitted value.
 * @return string
 */
function wp_ada_compliance_basic_validate_new_window_links( $value ) {
	$value   = sanitize_key( (string) $value );
	$allowed = array( 'false', 'remove', 'addtitle' );
	return in_array( $value, $allowed, true ) ? $value : 'false';
}

/**
 * Helper to render an accessible Yes/No radio fieldset for Basic content filters.
 *
 * @param string $option_key Option name.
 * @param string $label      Setting title/legend.
 * @param string $help       Optional help description.
 */
function wp_ada_compliance_basic_render_filter_toggle( $option_key, $label, $help = '' ) {
	$value   = get_option( $option_key, 'false' );
	$desc_id = $option_key . '_desc';
	echo '<fieldset class="wp-ada-basic-filter-field" style="margin-bottom: 16px; padding: 14px 16px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px;">';
	echo '<legend style="font-weight: 600; color: #0f172a; padding: 0 6px;">' . esc_html( $label ) . '</legend>';
	if ( '' !== $help ) {
		echo '<p id="' . esc_attr( $desc_id ) . '" style="margin: 4px 0 10px 0; font-size: 13px; color: #475569;">' . esc_html( $help ) . '</p>';
	}
	$describedby = '' !== $help ? ' aria-describedby="' . esc_attr( $desc_id ) . '"' : '';
	echo '<div style="display: flex; flex-wrap: wrap; gap: 18px; align-items: center;">';
	echo '<span style="display: inline-flex; align-items: center; gap: 6px; min-height: 24px;"><input type="radio" name="' . esc_attr( $option_key ) . '" id="' . esc_attr( $option_key ) . '_true" value="true"' . checked( 'true', $value, false ) . $describedby . ' /><label for="' . esc_attr( $option_key ) . '_true">' . esc_html__( 'On', 'wp-ada-compliance-basic' ) . '</label></span>';
	echo '<span style="display: inline-flex; align-items: center; gap: 6px; min-height: 24px;"><input type="radio" name="' . esc_attr( $option_key ) . '" id="' . esc_attr( $option_key ) . '_false" value="false"' . checked( 'false', $value, false ) . $describedby . ' /><label for="' . esc_attr( $option_key ) . '_false">' . esc_html__( 'Off', 'wp-ada-compliance-basic' ) . '</label></span>';
	echo '</div>';
	echo '</fieldset>';
}

function wp_ada_compliance_basic_settings_add_lang_dir() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_add_lang_dir',
		__( 'Add "lang" & "dir" Attributes', 'wp-ada-compliance-basic' ),
		__( 'When missing, add language ("lang") and text direction ("dir") attributes to the &lt;html&gt; tag. Language code can be customized under the Misc Settings tab.', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_remove_tabindex() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_remove_tabindex',
		__( 'Remove Positive Tab Index', 'wp-ada-compliance-basic' ),
		__( 'Remove tabindex attributes with values greater than 0 so keyboard navigation follows the natural DOM order.', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_remove_title_attrs() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_remove_title_attrs',
		__( 'Remove Redundant Title Attributes', 'wp-ada-compliance-basic' ),
		__( 'Remove title attributes from elements that already have a preferred accessible name (visible text, alt text, aria-label, aria-labelledby, or associated form label). Preserves title when it is the only accessible name.', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_force_link_underline() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_force_link_underline',
		__( 'Force Link Underline', 'wp-ada-compliance-basic' ),
		__( 'Force underlines on content links (excluding buttons) so links are distinguishable without relying on color alone (WCAG 1.4.1).', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_make_viewport_scalable() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_make_viewport_scalable',
		__( 'Make Viewport Scalable', 'wp-ada-compliance-basic' ),
		__( 'Remove user-scalable=no/0 and maximum-scale values below 2 from the viewport meta tag so users can zoom pages (WCAG 1.4.4).', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_new_window_links() {
	$value = get_option( 'wp_ada_compliance_basic_new_window_links', 'false' );
	echo '<fieldset class="wp-ada-basic-filter-field" style="margin-bottom: 16px; padding: 14px 16px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px;">';
	echo '<legend style="font-weight: 600; color: #0f172a; padding: 0 6px;">' . esc_html__( 'Links Opening in a New Window', 'wp-ada-compliance-basic' ) . '</legend>';
	echo '<p id="wp_ada_compliance_basic_new_window_links_desc" style="margin: 4px 0 10px 0; font-size: 13px; color: #475569;">' . esc_html__( 'Choose whether to block links from opening in a new window/tab, add a "(opens in a new window)" title warning, or leave them unchanged. Upgrade to Pro for screen-reader spans, visual icons, and hover warnings.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '<div style="display: flex; flex-wrap: wrap; gap: 18px; align-items: center;">';
	echo '<span style="display: inline-flex; align-items: center; gap: 6px; min-height: 24px;"><input type="radio" name="wp_ada_compliance_basic_new_window_links" id="wp_ada_compliance_basic_new_window_links_false" value="false"' . checked( 'false', $value, false ) . ' aria-describedby="wp_ada_compliance_basic_new_window_links_desc" /><label for="wp_ada_compliance_basic_new_window_links_false">' . esc_html__( 'Off (Do nothing)', 'wp-ada-compliance-basic' ) . '</label></span>';
	echo '<span style="display: inline-flex; align-items: center; gap: 6px; min-height: 24px;"><input type="radio" name="wp_ada_compliance_basic_new_window_links" id="wp_ada_compliance_basic_new_window_links_remove" value="remove"' . checked( 'remove', $value, false ) . ' aria-describedby="wp_ada_compliance_basic_new_window_links_desc" /><label for="wp_ada_compliance_basic_new_window_links_remove">' . esc_html__( 'Block (remove target="_blank")', 'wp-ada-compliance-basic' ) . '</label></span>';
	echo '<span style="display: inline-flex; align-items: center; gap: 6px; min-height: 24px;"><input type="radio" name="wp_ada_compliance_basic_new_window_links" id="wp_ada_compliance_basic_new_window_links_addtitle" value="addtitle"' . checked( 'addtitle', $value, false ) . ' aria-describedby="wp_ada_compliance_basic_new_window_links_desc" /><label for="wp_ada_compliance_basic_new_window_links_addtitle">' . esc_html__( 'Add title warning', 'wp-ada-compliance-basic' ) . '</label></span>';
	echo '</div>';
	echo '</fieldset>';
}

function wp_ada_compliance_basic_settings_add_skip_link() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_add_skip_link',
		__( 'Add Skip Link', 'wp-ada-compliance-basic' ),
		__( 'Automatically add a "Skip to main content" link at the top of the page when missing and a unique main landmark ID is found. Custom skip link text and multiple skip links are available in Pro.', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_label_comment_form() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_label_comment_form',
		__( 'Label Comment Form', 'wp-ada-compliance-basic' ),
		__( 'Add aria-label="Comments" to the WordPress comment form (#commentform) when no label attribute is present.', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_label_search_form() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_label_search_form',
		__( 'Label Search Form', 'wp-ada-compliance-basic' ),
		__( 'Add aria-label="Website Search" to WordPress search forms and ensure the search input has an accessible name fallback when missing.', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_add_focus_outline() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_add_focus_outline',
		__( 'Add Focus Outline', 'wp-ada-compliance-basic' ),
		__( 'Remove inline outline: none/0 rules and apply a high-contrast :focus-visible outline to interactive elements (WCAG 2.4.7).', 'wp-ada-compliance-basic' )
	);
}

function wp_ada_compliance_basic_settings_handle_empty_search() {
	wp_ada_compliance_basic_render_filter_toggle(
		'wp_ada_compliance_basic_handle_empty_search',
		__( 'Handle Empty Search Queries', 'wp-ada-compliance-basic' ),
		__( 'When a search is submitted with an empty query, force WordPress to display the active theme\'s search results template (search.php) so users receive a meaningful response.', 'wp-ada-compliance-basic' )
	);
}

/**
 * Filter database content (Pro upgrade comparison card)
 */
function wp_ada_compliance_basic_settings_filter_content() {
	echo '<div class="wp-ada-ai-pitch-wrapper" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 28px; margin-top: 24px; margin-bottom: 24px;">';

	echo '<div style="display: flex; align-items: center; gap: 14px; margin-bottom: 16px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-filter" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 20px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Additional Automated Fixes Included in Pro', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #475569; font-size: 14px;">' . esc_html__( 'Basic includes 11 essential auto-fixes above. Upgrade to WP ADA Compliance Check Pro to unlock all 37 additional built-in fixes below (48 total) plus AccessiBot AI remediation with 10 starter credits included.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';

	$pro_fix_groups = array(
		__( 'Links, Documents &amp; Navigation', 'wp-ada-compliance-basic' ) => array(
			__( 'Block PDF uploads in the Media Library (with Admin bypass)', 'wp-ada-compliance-basic' ),
			__( 'Add file size &amp; type to document links (PDF, DOC, XLS, etc.)', 'wp-ada-compliance-basic' ),
			__( 'Advanced new-window warning modes (screen-reader spans, visual icons, hover warnings)', 'wp-ada-compliance-basic' ),
			__( 'Remove empty links from page content', 'wp-ada-compliance-basic' ),
			__( 'Add aria-label with post title to archive "read more" links', 'wp-ada-compliance-basic' ),
			__( 'Convert non-redundant title attributes to aria-label on links', 'wp-ada-compliance-basic' ),
			__( 'Remove redundant aria-label attributes from links', 'wp-ada-compliance-basic' ),
			__( 'Convert unlinked email addresses to mailto: links', 'wp-ada-compliance-basic' ),
			__( 'Add notices to links that open dialogs or modals', 'wp-ada-compliance-basic' ),
			__( 'Correct navigation menus with incorrect markup', 'wp-ada-compliance-basic' ),
		),
		__( 'Images, Media &amp; Tables', 'wp-ada-compliance-basic' ) => array(
			__( 'Remove links from images linked to themselves', 'wp-ada-compliance-basic' ),
			__( 'Remove redundant alt text from images', 'wp-ada-compliance-basic' ),
			__( 'Remove phrases like "image of" or "photo of" from image alt text', 'wp-ada-compliance-basic' ),
			__( 'Remove redundant aria-label attributes from images', 'wp-ada-compliance-basic' ),
			__( 'Fix alt text on spacer images (Advanced WP Columns plugin)', 'wp-ada-compliance-basic' ),
			__( 'Remove empty tables from page content', 'wp-ada-compliance-basic' ),
			__( 'Add missing title attributes to &lt;iframe&gt; elements', 'wp-ada-compliance-basic' ),
			__( 'Remove autoplay parameters from embedded audio elements', 'wp-ada-compliance-basic' ),
			__( 'Remove autoplay parameters from embedded video elements', 'wp-ada-compliance-basic' ),
			__( 'Add a pause button to FlexSlider slideshows', 'wp-ada-compliance-basic' ),
		),
		__( 'Structure, Typography &amp; Keyboard', 'wp-ada-compliance-basic' ) => array(
			__( 'Add fallback &lt;title&gt; tag when a page title is missing or empty', 'wp-ada-compliance-basic' ),
			__( 'Custom skip link text &amp; multiple skip links', 'wp-ada-compliance-basic' ),
			__( 'Fix focus behavior on skip link target elements', 'wp-ada-compliance-basic' ),
			__( 'Add or correct ARIA landmark labeling', 'wp-ada-compliance-basic' ),
			__( 'Remove empty heading tags from page content', 'wp-ada-compliance-basic' ),
			__( 'Convert absolute font sizes to relative sizes (% or em)', 'wp-ada-compliance-basic' ),
			__( 'Convert justified text to left/right aligned', 'wp-ada-compliance-basic' ),
			__( 'Add role/tabindex and onkeypress handlers to click-only elements', 'wp-ada-compliance-basic' ),
		),
		__( 'Icons, Elementor &amp; Third-Party Plugins', 'wp-ada-compliance-basic' ) => array(
			__( 'Add aria-hidden="true" to decorative Font Awesome icons', 'wp-ada-compliance-basic' ),
			__( 'Fix accessibility on Font Awesome icons inside links', 'wp-ada-compliance-basic' ),
			__( 'Fix radio groups &amp; CAPTCHA fields (Visual Form Builder plugin)', 'wp-ada-compliance-basic' ),
			__( 'Fix empty &amp; adjacent identical links in Elementor Icon widget', 'wp-ada-compliance-basic' ),
			__( 'Fix empty &amp; adjacent identical links in Elementor Image Box widget', 'wp-ada-compliance-basic' ),
			__( 'Fix Elementor Table of Contents widget accessibility', 'wp-ada-compliance-basic' ),
			__( 'Fix Elementor Toggle &amp; Accordion widget accessibility', 'wp-ada-compliance-basic' ),
			__( 'Stop autoplay on Elementor Image Carousel widget', 'wp-ada-compliance-basic' ),
			__( 'Fix modified anchor behavior (Elementor &amp; OceanWP)', 'wp-ada-compliance-basic' ),
		),
	);

	echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 18px; margin-bottom: 24px;">';
	foreach ( $pro_fix_groups as $group_title => $items ) {
		echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px 18px;">';
		echo '<h3 style="margin: 0 0 10px 0; font-size: 15px; color: #0f172a; font-weight: 700; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px;">' . esc_html( html_entity_decode( $group_title, ENT_QUOTES, 'UTF-8' ) ) . '</h3>';
		echo '<ul style="margin: 0; padding-left: 18px; color: #1e293b; font-size: 13.5px; line-height: 1.65;">';
		foreach ( $items as $item ) {
			echo '<li style="margin-bottom: 4px;">' . esc_html( html_entity_decode( $item, ENT_QUOTES, 'UTF-8' ) ) . '</li>';
		}
		echo '</ul>';
		echo '</div>';
	}
	echo '</div>';

	echo '<p class="adamarketingtext" style="font-size: 14px; line-height: 1.6; color: #334155; margin-bottom: 20px;">';
	esc_html_e( 'Upgrade to WP ADA Compliance Check Pro for real-time content filters that automatically correct common WCAG issues on the fly without modifying your original database content.', 'wp-ada-compliance-basic' );
	echo ' <a href="https://www.wpadacompliance.com/wp-ada-compliance-check-plugin/will-the-wp-ada-compliance-plugin-correct-all-the-issues-on-my-website/" target="_blank" rel="noopener noreferrer">';
	esc_html_e( 'View a complete list of issues corrected automatically', 'wp-ada-compliance-basic' );
	echo '</a> ';
	esc_html_e( 'or refer to our ', 'wp-ada-compliance-basic' );
	echo '<a href="https://www.wpadacompliance.com/version-comparison/" target="_blank" rel="noopener noreferrer">';
	esc_html_e( 'version comparison tool', 'wp-ada-compliance-basic' );
	echo '</a>.';
	echo '</p>';

	echo '<div style="text-align: center; margin-top: 20px;">';
	echo '<a href="https://www.wpadacompliance.com/wp-ada-compliance-check-plugin/how-do-i-install-the-wp-ada-compliance-plugin/" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard" style="font-size: 15px; padding: 12px 28px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;"><i class="fas fa-rocket" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Full Version to Unlock All Content Filters', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '</div>';

	echo '</div>'; // end wrapper
}

/**
 * Display accessibility widget settings
 */
function wp_ada_compliance_basic_settings_use_accessibility_widget() {
	echo '<div class="wp-ada-ai-pitch-wrapper" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 24px;">';

	echo '<div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-universal-access" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 20px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Frontend Web Accessibility Widget', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #64748b; font-size: 14px;">' . esc_html__( 'Empower site visitors with interactive accessibility controls and compliance statement features in WP ADA Compliance Check Pro.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';

	echo '<p class="adamarketingtext" style="font-size: 14.5px; line-height: 1.6; color: #334155; margin-bottom: 24px;">';
	esc_html_e( 'Upgrade to WP ADA Compliance Check Pro to enable the frontend Web Accessibility Widget. Displayed discretely on your site, the widget provides visitors with an immediate accessibility statement, a feedback problem reporting tool, and dynamic viewing enhancements.', 'wp-ada-compliance-basic' );
	echo '</p>';

	echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 28px;">';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-sliders-h" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'User Preference Controls', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Allows visitors to adjust text size, switch high contrast modes, highlight links, and modify line spacing dynamically in real time.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-file-contract" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Accessibility Statement', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Displays your official commitment to web accessibility and WCAG 2.2 AA compliance directly within the widget overlay.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-envelope-open-text" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Direct Problem Reporting', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Includes a simple contact form allowing users with disabilities to report barrier issues directly to your compliance team.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '</div>'; // end grid

	echo '<h2 style="font-size: 18px; color: #0f172a; margin: 24px 0 16px 0; font-weight: 700;">' . esc_html__( 'Accessibility Widget Preview:', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; text-align: center; margin-bottom: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<img src="' . esc_url_raw( plugin_dir_url( __FILE__ ) ) . '/widget.png" style="max-width: 360px; width: 100%; height: auto; border-radius: 8px;" alt="' . esc_attr__( 'Web Accessibility Widget', 'wp-ada-compliance-basic' ) . '">';
	echo '</div>';

	echo '<div style="text-align: center; margin-top: 10px;">';
	echo '<a href="https://www.wpadacompliance.com/wp-ada-compliance-check-plugin/how-do-i-install-the-wp-ada-compliance-plugin/" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard" style="font-size: 15px; padding: 12px 28px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;"><i class="fas fa-rocket" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Full Version to Unlock Accessibility Widget', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '</div>';

	echo '</div>'; // end wrapper
}

/**
 * Display accessibility browser extension settings
 */
function wp_ada_compliance_basic_settings_use_browser_extension() {
	echo '<div class="wp-ada-ai-pitch-wrapper" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 24px;">';

	echo '<div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-puzzle-piece" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 20px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Visual Accessibility Browser Extension', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #64748b; font-size: 14px;">' . esc_html__( 'Visually inspect, highlight, and debug on-page errors in real time with WP ADA Compliance Check Pro.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';

	echo '<p style="font-size: 14.5px; line-height: 1.6; color: #334155; margin-bottom: 20px;">';
	esc_html_e( 'Basic already includes a lightweight read-only front-end ADA Check button for logged-in editors (live color-coded issue badge, filter chips, Locate, and Edit in WP). Upgrade to WP ADA Compliance Check Pro to unlock the full interactive drawer with visual overlays, AccessiBot AI, Heading Outline, Broken Link Checker, Structure Tag Inspection, and Ignore/Code actions right on your live pages.', 'wp-ada-compliance-basic' );
	echo '</p>';

	echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 28px;">';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-eye" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Visual Error Markers', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Draws clear visual highlight boxes around non-compliant images, form controls, links, and contrast violations on live pages.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-sitemap" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Structure Tag Inspection', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Outlines HTML5 landmarks, heading levels (H1-H6), and skip navigation targets to audit DOM hierarchy at a glance.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-code" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Built-In Code Viewer', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Open the live code inspector to view exact line numbers, raw source snippets, and recommended WCAG fixes.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '</div>'; // end grid

	echo '<h2 style="font-size: 18px; color: #0f172a; margin: 24px 0 16px 0; font-weight: 700;">' . esc_html__( 'Browser Extension Previews:', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 28px;">';
	echo '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);"><img src="' . esc_url_raw( plugin_dir_url( __FILE__ ) ) . '/structure_tags.png" style="max-width: 100%; height: auto; border-radius: 6px;" alt="' . esc_attr__( 'Structure Tag Markers', 'wp-ada-compliance-basic' ) . '"></div>';
	echo '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);"><img src="' . esc_url_raw( plugin_dir_url( __FILE__ ) ) . '/page_errors.png" style="max-width: 100%; height: auto; border-radius: 6px;" alt="' . esc_attr__( 'Overlay Errors', 'wp-ada-compliance-basic' ) . '"></div>';
	echo '</div>';

	echo '<div style="display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 14px; margin-top: 20px;">';
	echo '<a href="https://www.wpadacompliance.com/" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard" style="font-size: 15px; padding: 12px 28px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;"><i class="fas fa-rocket" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Pro', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '<a href="https://www.wpadacompliance.com/free-trial/" target="_blank" rel="noopener noreferrer" style="font-size: 14px; font-weight: 600; color: #1d4ed8; text-decoration: underline;">';
	esc_html_e( 'Start 5-day free trial', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '</div>';

	echo '</div>'; // end wrapper
}

/**
 * Display scan and notification option text
 */
function wp_ada_compliance_basic_settings_full_scan_post_count() {
	echo '<div class="wp-ada-ai-pitch-wrapper" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 24px;">';

	echo '<div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-clock" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 20px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Automated Background Scans & Password Protection', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #64748b; font-size: 14px;">' . esc_html__( 'Continuous 24/7 accessibility monitoring and protected content scanning in WP ADA Compliance Check Pro.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';

	echo '<p class="adamarketingtext" style="font-size: 14.5px; line-height: 1.6; color: #334155; margin-bottom: 24px;">';
	esc_html_e( 'Upgrade to WP ADA Compliance Check Pro to unlock automated background scans and password-protected website scanning. Automatically monitor your site for compliance issues while offline, receive detailed email reports, and scan private staging environments or member areas.', 'wp-ada-compliance-basic' );
	echo '</p>';

	echo '<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 28px;">';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-sync" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Automated Cron Monitoring', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Schedules automated background scans at custom intervals to catch new issues as soon as content is published.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-envelope" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Email Error Notifications', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Sends immediate or daily digest summary reports directly to your admin or compliance team inbox.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<div style="color: #0073aa; font-size: 20px; margin-bottom: 8px;"><i class="fas fa-key" aria-hidden="true"></i></div>';
	echo '<h3 style="margin: 0 0 8px 0; font-size: 16px; color: #0f172a; font-weight: 600;">' . esc_html__( 'Password Protected Scanning', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p style="margin: 0; font-size: 13px; color: #475569; line-height: 1.5;">' . esc_html__( 'Supports WordPress login authentication and Apache Basic Auth to scan private portals, intranets, and staging sites.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';

	echo '</div>'; // end grid

	echo '<h2 style="font-size: 18px; color: #0f172a; margin: 24px 0 16px 0; font-weight: 700;">' . esc_html__( 'Automated Scan & Security Settings Previews:', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 28px;">';
	echo '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);"><img src="' . esc_url_raw( plugin_dir_url( __FILE__ ) ) . '/autosettings.png" style="max-width: 100%; height: auto; border-radius: 6px;" alt="' . esc_attr__( 'Automatic Scan Settings', 'wp-ada-compliance-basic' ) . '"></div>';
	echo '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);"><img src="' . esc_url_raw( plugin_dir_url( __FILE__ ) ) . '/passwordprotected.png" style="max-width: 100%; height: auto; border-radius: 6px;" alt="' . esc_attr__( 'Password Protected Settings', 'wp-ada-compliance-basic' ) . '"></div>';
	echo '</div>';

	echo '<div style="text-align: center; margin-top: 20px;">';
	echo '<a href="https://www.wpadacompliance.com/wp-ada-compliance-check-plugin/how-do-i-install-the-wp-ada-compliance-plugin/" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard" style="font-size: 15px; padding: 12px 28px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;"><i class="fas fa-rocket" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Full Version to Unlock Automated Scans', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '</div>';

	echo '</div>'; // end wrapper
}


/**
 * Scan type section text goes here
 */
function wp_ada_compliance_basic_scantypetext() {
	wp_ada_compliance_basic_purge_records();
	echo '<div class="wp-ada-tab-banner" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 24px;">';
	echo '<div style="display: flex; align-items: center; gap: 14px;">';
	echo '<div style="background: linear-gradient(135deg, #0073aa 0%, #005177 100%); color: #fff; width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);"><i class="fas fa-desktop" aria-hidden="true"></i></div>';
	echo '<div>';
	echo '<h2 style="margin: 0; font-size: 19px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Content To Monitor', 'wp-ada-compliance-basic' ) . '</h2>';
	echo '<p style="margin: 4px 0 0 0; color: #64748b; font-size: 13.5px;">' . esc_html__( 'Choose the post types and content evaluated for WCAG 2.2 web accessibility compliance.', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
	echo '</div>';
	echo '</div>';
}

/**
 * Number of errors per page to display
 */
function wp_ada_compliance_basic_settings_errors_per_page() {
	$errors = get_option( 'wp_ada_compliance_basic_errors_per_page', '15' );
	echo '<p>';
	echo '<label for="wp_ada_compliance_basic_errors_per_page">';
	esc_html_e( 'Number of errors to display on report page: ', 'wp-ada-compliance-basic' );
	echo '</label>';
	echo '<br />';
	echo '<input type="text" size="25" name="wp_ada_compliance_basic_errors_per_page" id="wp_ada_compliance_basic_errors_per_page" value="' . esc_attr( $errors ) . '" />';
	echo '</p>';
}


/**
 * Display settings to remove linking of images to file
 */
function wp_ada_compliance_basic_settings_starting_h_level() {

	$starting_h_level = get_option( 'wp_ada_compliance_basic_starting_h_level', 'h2' );

	echo '<fieldset>';
	echo '<legend>';
	esc_html_e( 'The page title should always be wrapped in H1 elements and be displayed at the top of each page with the exception of the home page which may have the title of your website inside H1 elements. Most WordPress themes are designed to place the page title automatically. If your theme does not place the page title and it is instead entered manually using the WordPress editor this option should be changed to H1.', 'wp-ada-compliance-basic' );
	echo '</legend>';
	echo '<br />';
	esc_html_e( 'Starting heading level in your WordPress page editor (normally H2): ', 'wp-ada-compliance-basic' );
	echo '<br />';
	echo '<input type="radio" name="wp_ada_compliance_basic_starting_h_level" id="wp_ada_compliance_basic_starting_h_level_h1" value="h1" ';
	if ( 'h1' == $starting_h_level ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_starting_h_level_h1">';
	esc_html_e( 'H1', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '<input type="radio" name="wp_ada_compliance_basic_starting_h_level" id="wp_ada_compliance_basic_starting_h_level_h2" value="h2" ';
	if ( 'h2' == $starting_h_level ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_starting_h_level_h2">';
	esc_html_e( 'H2', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '</fieldset>';
}
/**
 * Enable wave evaluation tool
 */
function wp_ada_compliance_basic_settings_enablewave() {

	$enablewave = get_option( 'wp_ada_compliance_basic_enablewave', 'true' );

	echo '<fieldset>';
	echo '<legend>';
	esc_html_e( 'Enable external evaluation tools and validator links (i.e... WAVE Web Accessibility Evaluation Tool and W3C Validator)', 'wp-ada-compliance-basic' );
	echo '</legend>';
	echo '<br />';
	echo '<input type="radio" name="wp_ada_compliance_basic_enablewave" id="wp_ada_compliance_basic_enablewave_true" value="true" ';
	if ( 'true' == $enablewave ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_enablewave_true">';
	esc_html_e( 'Yes', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '<input type="radio" name="wp_ada_compliance_basic_enablewave" id="wp_ada_compliance_basic_enablewave_false" value="false" ';
	if ( 'false' == $enablewave ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_enablewave_false">';
	esc_html_e( 'No', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '</fieldset>';
}

/**
 * Retain settings when plugin is deleted
 */
function wp_ada_compliance_basic_settings_retain_settings() {

	$retain_settings = get_option( 'wp_ada_compliance_basic_retain_settings', 'false' );
	echo '<fieldset>';
	echo '<legend>';
	esc_html_e( 'When using the "Add Plugin" file uploader to apply plugin updates you will need to delete the old version before uploading the new one. This option allows you to retain plugin settings when the plugin is deleted.  When permanently removing the plugin this setting should be changed so the database and all associated settings are removed.', 'wp-ada-compliance-basic' );
	echo '</legend>';
	echo '<br />';
	echo '<input type="radio" name="wp_ada_compliance_basic_retain_settings" id="wp_ada_compliance_basic_retain_settings_true" value="true" ';
	if ( 'true' == $retain_settings ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_retain_settings_true">';
	esc_html_e( 'Retain settings when plugin is deleted.', 'wp-ada-compliance-basic' );
	echo '</label> <br />';
	echo '<input type="radio" name="wp_ada_compliance_basic_retain_settings" id="wp_ada_compliance_basic_retain_settings_false" value="false" ';
	if ( 'false' == $retain_settings ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_retain_settings_false">';
	esc_html_e( 'Remove settings when the plugin is deleted.', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '</fieldset>';
}

/**
 * Display errors settings autorized user list
 */
function wp_ada_compliance_basic_settings_settingsusers() {

	$settingsuser = get_option( 'wp_ada_compliance_basic_settingsusers', 'manage_options' );

	echo '<fieldset>';
	echo '<legend>';
	esc_html_e( 'Choose the minimum role that can modify plugin settings: ', 'wp-ada-compliance-basic' );
	echo '</legend>';
	echo '<br />';
	echo '<input type="radio" name="wp_ada_compliance_basic_settingsusers" id="wp_ada_compliance_basic_settingsusers_editor" value="edit_pages" ';
	if ( 'edit_pages' == $settingsuser ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_settingsusers_editor">';
	esc_html_e( 'Editors', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '<input type="radio" name="wp_ada_compliance_basic_settingsusers" id="wp_ada_compliance_basic_settingsusers_admin" value="manage_options" ';
	if ( 'manage_options' == $settingsuser || 'update_core' == $settingsuser ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_settingsusers_admin">';
	esc_html_e( 'Administrators', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '</fieldset>';
}

/**
 * Foreground color
 */
function wp_ada_compliance_basic_settings_foreground_color() {
	$foreground_color = get_option( 'wp_ada_compliance_basic_foreground_color', '#000000' );
	echo '<p>';
	esc_html_e( 'While checking for a contrast ratio of 4.5:1 between page text and the background color it is assumed that the foreground is set to black. Change this setting if the content area of your website uses a foreground color other than black. This setting does not apply to colors set in css files, rather only to text that is colored within the page editor.', 'wp-ada-compliance-basic' );
		// echo ' <i class="fas fa-plus-circle adanewitem"> '.__('new setting', 'wp-ada-compliance-basic').' </i>';
	echo '<br /><label for="wp_ada_compliance_basic_foreground_color">';
	esc_html_e( 'Content area foreground color:', 'wp-ada-compliance-basic' );
	echo '</label><br />';
	echo '<input type="text" size="25" name="wp_ada_compliance_basic_foreground_color" id="wp_ada_compliance_basic_foreground_color" value="' . esc_attr( $foreground_color ) . '" />';
	echo '</p>';
}

/**
 * Background color
 */
function wp_ada_compliance_basic_settings_background_color() {
	$background_color = get_option( 'wp_ada_compliance_basic_background_color', '#ffffff' );
	echo '<p>';
	esc_html_e( 'While checking for a contrast ratio of 4.5:1 between page text and the background color it is assumed that the background is set to white. Change this setting if the content area of your website uses a background color other than white. This setting does not apply to colors set in css files, rather only to text that is colored within the page editor.', 'wp-ada-compliance-basic' );
	echo '<br /><label for="wp_ada_compliance_basic_background_color">';
	esc_html_e( 'Content area background color:', 'wp-ada-compliance-basic' );
	echo '</label><br />';
	echo '<input type="text" size="25" name="wp_ada_compliance_basic_background_color" id="wp_ada_compliance_basic_background_color" value="' . esc_attr( $background_color ) . '" />';
	echo '</p>';
}

/**
 * Language code
 */
function wp_ada_compliance_basic_settings_language_code() {
	$languagecode = get_option( 'wp_ada_compliance_basic_language_code', 'en' );
	echo '<p>';
	echo '<label for="wp_ada_compliance_basic_language_code">';
	esc_html_e( 'Primary language code for the website: ', 'wp-ada-compliance-basic' );
	echo '(<a href="https://www.w3schools.com/tags/ref_language_codes.asp">';
	esc_html_e( 'Language Code Reference', 'wp-ada-compliance-basic' );
	echo '</a>)';
	echo '</label><br />';
	echo '<input type="text" size="25" name="wp_ada_compliance_basic_language_code" id="wp_ada_compliance_basic_language_code" value="' . esc_attr( $languagecode ) . '" />';
	echo '</p>';
}


/**
 * Include attachments in check title scan
 */
function wp_ada_compliance_basic_settings_attachmenttitles() {

	$attachmenttitles = get_option( 'wp_ada_compliance_basic_attachmenttitles', 'false' );

	echo '<fieldset>';
	echo '<legend>';
	esc_html_e( 'Include attachments when checking for duplicate or missing titles.', 'wp-ada-compliance-basic' );
				echo '<span class="adaAllGood">';
				esc_html_e( ' (Only necessary when your theme presents public facing attachment pages.)', 'wp-ada-compliance-basic' );
	echo '</span>';
	echo '</legend>';
	echo '<br />';
	echo '<input type="radio" name="wp_ada_compliance_basic_attachmenttitles" id="wp_ada_compliance_basic_attachmenttitles_yes" value="true" ';
	if ( 'true' == $attachmenttitles ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_attachmenttitles_yes">';
	esc_html_e( 'Yes', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '<input type="radio" name="wp_ada_compliance_basic_attachmenttitles" id="wp_ada_compliance_basic_attachmenttitles_no" value="false" ';
	if ( 'false' == $attachmenttitles ) {
		echo ' checked';
	}
	echo '><label for="wp_ada_compliance_basic_attachmenttitles_no">';
	esc_html_e( 'No', 'wp-ada-compliance-basic' );
	echo '</label> ';
	echo '</fieldset>';
}

/**
 * Display post types  field
 */
function wp_ada_compliance_basic_settings_posttypes() {
	$checked = get_option( 'wp_ada_compliance_basic_posttypes', array( 'page', 'post' ) );

	echo '<div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
	echo '<fieldset>';
	echo '<legend style="font-weight: 600; font-size: 15px; color: #0f172a; margin-bottom: 12px;">';
	esc_html_e( 'Choose the post types to be monitored: (Limited to 50 in the basic version)', 'wp-ada-compliance-basic' );
	echo '</legend>';

	global $wpdb;

	$public_types   = get_post_types( array( 'public' => true ), 'names' );
	$post_type_list = array_values( array_diff( $public_types, array( 'attachment' ) ) );

	foreach ( $post_type_list as $post_type ) {
		if ( post_type_supports( $post_type, 'editor' ) ) {

			echo '<p><label for="wp_ada_compliance_basic_posttypes_' . esc_attr( $post_type ) . '"><input id="wp_ada_compliance_basic_posttypes_' . esc_attr( $post_type ) . '" type="checkbox" class="posttypeselector" name="wp_ada_compliance_basic_posttypes[]" value="' . esc_attr( $post_type ) . '"';
			if ( is_array( $checked ) && in_array( $post_type, $checked ) ) {
				echo ' checked="checked"';
			}
			echo ' /> ' . esc_attr( $post_type ) . '</label></p>';
		}
	}
	echo '</fieldset>';
	echo '</div>';

	// Pro marketing pitch box matching design system
	echo '<div class="wp-ada-ai-pitch-wrapper" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; margin-bottom: 24px;">';
	echo '<h3 style="margin: 0 0 12px 0; font-size: 18px; color: #0f172a; font-weight: 700;">' . esc_html__( 'Unlock Full-Site Monitoring in WP ADA Compliance Check Pro', 'wp-ada-compliance-basic' ) . '</h3>';
	echo '<p class="adamarketingtext" style="font-size: 14px; line-height: 1.6; color: #334155; margin-bottom: 20px;">';
	esc_html_e( 'Upgrade to WP ADA Compliance Check Pro to remove the 50-item scan limit and enable full-site accessibility scanning. The Pro version scans unlimited posts, pages, and custom post types plus theme templates, widgets, shortcodes, CSS files, PDF documents, taxonomy archives, and external linked files across your entire domain.', 'wp-ada-compliance-basic' );
	echo '</p>';

	echo '<h4 style="font-size: 16px; color: #0f172a; margin: 20px 0 12px 0; font-weight: 600;">' . esc_html__( 'Content to Monitor Settings Preview in Pro:', 'wp-ada-compliance-basic' ) . '</h4>';
	echo '<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 20px;">';
	echo '<img src="' . esc_url_raw( plugin_dir_url( __FILE__ ) ) . '/content.png" style="max-width: 100%; height: auto; border-radius: 6px;" alt="' . esc_attr__( 'Content to Monitor Settings in Pro', 'wp-ada-compliance-basic' ) . '">';
	echo '</div>';

	echo '<div style="text-align: center; margin-top: 10px;">';
	echo '<a href="https://www.wpadacompliance.com/wp-ada-compliance-check-plugin/how-do-i-install-the-wp-ada-compliance-plugin/" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard" style="font-size: 15px; padding: 12px 28px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;"><i class="fas fa-rocket" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Full Version to Unlock Full-Site Scanning', 'wp-ada-compliance-basic' );
	echo '</a>';
	echo '</div>';

	echo '</div>'; // end pitch box
}

/**
 * Define scan rules
 */
function wp_ada_compliance_basic_settings_scan_rules() {
	$wp_ada_compliance_basic_def = wp_ada_compliance_basic_def();


	echo '<div class="adamarketingtext" style="background:#f8fafc; border:1px solid #cbd5e1; border-left:4px solid #b45309; border-radius:6px; padding:10px 14px; color:#1e293b; margin:0 0 14px 0; max-width:780px; line-height:1.5;">';
	esc_html_e( 'The basic plugin supports WCAG 2.2 Web Accessibility Standards, which is the current WCAG recommended standard. If your organization requires WCAG 2.1 or Section 508 compliance consider upgrading to the full version.', 'wp-ada-compliance-basic' );
	echo ' <a href="https://www.wpadacompliance.com/" target="_blank" rel="noopener noreferrer" style="color:#1d4ed8; font-weight:600; text-decoration:underline;">';
	esc_html_e( 'Learn more about the WP ADA Compliance Check plugin', 'wp-ada-compliance-basic' );
	echo '.</a>';
	echo '</div>';

	wp_ada_compliance_basic_set_scan_rule_options();

	$ignore_rules = get_option( 'wp_ada_compliance_basic_ignore_scan_rules', array() );
	echo '<fieldset>';
	echo '<legend style="font-weight:bold;">';
	esc_html_e( 'Choose the issues to look for while scanning content on your website.', 'wp-ada-compliance-basic' );
	echo '</legend>';

	echo '<div class="wp-ada-rules-filter-toolbar">';
	echo '<label for="wp-ada-rules-search-input"><i class="fas fa-search" aria-hidden="true"></i> ' . esc_html__( 'Filter Scan Rules', 'wp-ada-compliance-basic' ) . '</label>';
	echo '<input type="search" id="wp-ada-rules-search-input" placeholder="' . esc_attr__( 'Type to filter scan rules...', 'wp-ada-compliance-basic' ) . '" aria-describedby="wp-ada-rules-counter" />';
	echo '<div class="wp-ada-rules-actions">';
	echo '<button type="button" class="btnwpada btnwpada-primary wp-ada-rule-preset" data-preset="all">' . esc_html__( 'Select All', 'wp-ada-compliance-basic' ) . '</button> ';
	echo '<button type="button" class="btnwpada btnwpada-primary wp-ada-rule-preset" data-preset="clear">' . esc_html__( 'Clear All', 'wp-ada-compliance-basic' ) . '</button>';
	echo '</div>';
	echo '<span id="wp-ada-rules-counter" class="wp-ada-rules-counter" role="status" aria-live="polite"></span>';
	echo '</div>';

	echo '<div class="adaReferenceReport">';
	echo '<p class="wp_ada_error_key">';
		echo '<i class="fas fa-exclamation-circle" aria-hidden="true"></i> ';
		esc_html_e( 'SUGGESTED IMPROVEMENTS - if corrected, will enhance web accessibility, improve a user\'s experience or avoid the possibility of inaccessible content inadvertently being introduced into a website.', 'wp-ada-compliance-basic' );
				echo '<br /><br />';
		echo '<i class="fas fa-ban" aria-hidden="true"></i> ';
		esc_html_e( 'ERRORS - MUST BE corrected to ensure compliance with Section 508 or WCAG 2.2 LEVEL A/AA Web Accessibility Standards and ensure content is accessible to users with disabilities.', 'wp-ada-compliance-basic' );
		echo '</p>';
	if ( is_array( $wp_ada_compliance_basic_def ) ) {
		foreach ( $wp_ada_compliance_basic_def as $rows => $row ) {
			echo '<div class="adaReference">';
			echo '<input type="checkbox" class="wp_ada_scan_rules" name="wp_ada_compliance_basic_scan_rules[]" id="wp_ada_compliance_basic_scan_rules_' . esc_attr( $rows ) . '" value="' . esc_attr( $rows ) . '"';
			if ( ! in_array( $rows, $ignore_rules ) ) {
				echo ' checked="checked"';
			}
			echo '>';
			echo '<label for="wp_ada_compliance_basic_scan_rules_' . esc_attr( $rows ) . '">';
			if ( strstr( $row['DisplayError'], 'WPADAWARNING' ) ) {
				echo '<i class="fas fa-ban" aria-hidden="true"></i>';
			} elseif ( strstr( $row['DisplayError'], 'WPADAALERT' ) ) {
				echo '<i class="fas fa-exclamation-circle" aria-hidden="true"></i>';
			}
			if ( isset( $row['Settings'] ) && '' != $row['Settings'] ) {
				echo esc_html( $row['Settings'] );
			} else {
				echo esc_html( $row['StoredError'] );
			}
			if ( '' != $row['Reference'] ) {
				echo ' <a href="' . esc_url( $row['ReferenceURL'] ) . '" target="_blank" rel="noopener noreferrer" class="adaNewWindowInfo">' . esc_html( $row['Reference'] ) . ' <i class="fas fa-external-link-alt" aria-hidden="true"><span class="wp_ada_hidden">';
				esc_html_e( 'opens in a new window', 'wp-ada-compliance-basic' );
				echo '</span></i></a>';
			}
			echo '</label>';
			echo '</div>';
		}
	}
	echo '</div>';
	echo '</fieldset>';
}


/**
 * CREATE MENU LINKS AND PAGES
 */
function wp_ada_compliance_basic_admin_menu() {
	
	$settingsuser = get_option( 'wp_ada_compliance_basic_settingsusers', 'manage_options' );

	if ( '' == $settingsuser ) {
		$settingsuser = 'manage_options';
	}

	if ( current_user_can( 'edit_pages' ) ) {
		// web accessibility heading link.
		add_menu_page( __( 'WP ADA Compliance Report', 'wp-ada-compliance-basic' ), __( 'Web Accessibility Basic', 'wp-ada-compliance-basic' ), 'edit_pages', 'ada_compliance/compliancereportbasic.php', 'wp_ada_compliance_basic_report_page', 'dashicons-media-document', 10 );

		// error report link.
		add_submenu_page( 'ada_compliance/compliancereportbasic.php', __( 'Error Report', 'wp-ada-compliance-basic' ), __( 'Error Report', 'wp-ada-compliance-basic' ), 'edit_pages', 'ada_compliance/compliancereportbasic.php', 'wp_ada_compliance_basic_report_page' );

		// issue reference link.
		add_submenu_page( 'ada_compliance/compliancereportbasic.php', __( 'ADA Compliance Guidelines Reference', 'wp-ada-compliance-basic' ), __( 'Error References', 'wp-ada-compliance-basic' ), 'read', 'ada_compliance/compliancereferencereportbasic.php', 'wp_ada_compliance_basic_referencereport_page' );

		// settings link.
		add_submenu_page( 'ada_compliance/compliancereportbasic.php', __( 'Settings', 'wp-ada-compliance-basic' ), __( 'Settings', 'wp-ada-compliance-basic' ), $settingsuser, 'wp-ada-compliance-basic-admin', 'wp_ada_compliance_basic_settings_page' );

		// export report page (hidden from menu).
		add_submenu_page( '', __( 'Export Report', 'wp-ada-compliance-basic' ), __( 'Export Report', 'wp-ada-compliance-basic' ), 'edit_pages', 'ada_compliance/export-report.php', 'wp_ada_compliance_basic_export_report' );
	}
}
/**
 * Webaim validation link and other external links
 */
function wp_ada_compliance_basic_add_external_link_admin_submenu() {
	global $submenu;
	$nonce     = wp_create_nonce( 'wp-ada-compliance-nonce' );
	$permalink = get_site_url() . '/wp-admin/upload.php?mode=list&attachment-filter&attachment-filter=post_mime_type%3Aimage&m=0&accessibility-filter=viewall&filter_action=Filter&_wpnonce=' . esc_attr( $nonce );
	$submenu['ada_compliance/compliancereportbasic.php'][] = array( __( 'Image Accessibility Issues', 'wp-ada-compliance-basic' ), 'edit_pages', esc_url( $permalink ) );

	$enablewave = get_option( 'wp_ada_compliance_basic_enablewave', 'true' );
	if ( 'true' == $enablewave ) {
		$permalink = 'http://wave.webaim.org/report#/' . get_site_url();
		$submenu['ada_compliance/compliancereportbasic.php'][] = array( __( 'Evaluate with WAVE', 'wp-ada-compliance-basic' ), 'edit_pages', esc_url( $permalink ) );
	}

	$permalink = 'https://www.access-board.gov/ict/';
	$submenu['ada_compliance/compliancereportbasic.php'][] = array( __( 'Section 508 Reference', 'wp-ada-compliance-basic' ), 'edit_pages', esc_url( $permalink ) );

	$permalink = 'https://www.w3.org/WAI/WCAG22/quickref/';
	$submenu['ada_compliance/compliancereportbasic.php'][] = array( __( 'WCAG 2.2 Reference', 'wp-ada-compliance-basic' ), 'edit_pages', esc_url( $permalink ) );

	$permalink = 'https://www.alumnionlineservices.com/free-plugins/wp-ada-compliance-check-basic/';
	$submenu['ada_compliance/compliancereportbasic.php'][] = array( __( 'About this Plugin', 'wp-ada-compliance-basic' ), 'edit_pages', esc_url( $permalink ) );
}

/**
 * Add seeting link to menu
 **/
function wp_ada_compliance_basic_admin_add_page() {
	$settingsuser = get_option( 'wp_ada_compliance_basic_settingsusers', 'manage_options' );
	add_options_page( __( 'Web Accessibility Settings', 'wp-ada-compliance-basic' ), __( 'Web Accessibility Settings', 'wp-ada-compliance-basic' ), $settingsuser, 'wp-ada-compliance-basic-admin', 'wp_ada_compliance_basic_options_page' );
}
/**
 * Display the admin options page
 **/
function wp_ada_compliance_basic_options_page() {
		// reset data.

	if ( isset( $_REQUEST['purge'] ) && isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ) ) ) {
		update_option( 'wp_ada_compliance_basic_cron_count', 0 );
		update_option( 'wp_ada_compliance_basic_scan_increment', 0 );
		wp_ada_compliance_basic_purge();
		wp_ada_compliance_basic_admin_notices();

		echo '<p class="notice notice-success">';
		esc_html_e( 'Report data was purged', 'wp-ada-compliance-basic' );
		echo '</p>';
	}

	// reset settings.
	if ( isset( $_REQUEST['reset_settings'] ) && isset( $_REQUEST['_wpnonce'] ) && wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ) ) ) {
		wp_ada_compliance_basic_remove_options();

		echo '<p class="notice notice-success">';
		esc_html_e( 'Settings were reset to default', 'wp-ada-compliance-basic' );
		echo '</p>';
	}

	echo '<div class="wp-ada-compliance-settings-page">';
	echo '<h1>' . esc_html__( 'Web Accessibility Settings', 'wp-ada-compliance-basic' ) . '</h1>';
	echo '<div class="wp-ada-compliance-settings-page-buttonrow">';

	echo '<a href="' . esc_url( admin_url( 'admin.php?page=ada_compliance/compliancereportbasic.php' ) ) . '" class="btnwpada btnwpada-primary"><i class="fas fa-file-alt" aria-hidden="true"></i> ';
	esc_html_e( 'View Report', 'wp-ada-compliance-basic' );
	echo '</a> ';
	$purgeurl = wp_nonce_url( admin_url( 'admin.php?page=wp-ada-compliance-basic-admin&purge=1' ) );
	echo '<a href="' . esc_url( $purgeurl ) . '" onclick="return confirm(\'';
	esc_html_e( 'Are you sure you want to reset all error data?', 'wp-ada-compliance-basic' );
	echo '\')" class="btnwpada btnwpada-primary"><i class="fas fa-eraser" aria-hidden="true"></i> ';
	esc_html_e( 'Reset Report Data', 'wp-ada-compliance-basic' );
	echo '</a> ';

	// reset options.
	$settingsreseturl = wp_nonce_url( admin_url( 'admin.php?page=wp-ada-compliance-basic-admin&reset_settings=1' ) );
	echo '<a href="' . esc_url( $settingsreseturl ) . '" onclick="return confirm(\'';
	esc_html_e( 'Are you sure you want to reset plugin settings?', 'wp-ada-compliance-basic' );
	echo '\')" class="btnwpada btnwpada-primary"><i class="fas fa-cog" aria-hidden="true"></i> ';
	esc_html_e( 'Reset Settings', 'wp-ada-compliance-basic' );
	echo '</a> ';

	echo ' <a href="https://www.wpadacompliance.com/wp-ada-compliance-check-plugin/how-do-i-install-the-wp-ada-compliance-plugin/" target="_blank" rel="noopener noreferrer" class="btnwpada btnwpada-wizard"><i class="fas fa-key" aria-hidden="true"></i> ';
	esc_html_e( 'Upgrade to Full Version', 'wp-ada-compliance-basic' );
	echo '</a>';

	echo '</div>';

	// Cross-tab search bar.
	echo '<div class="wp-ada-settings-search-bar">';
	echo '<label for="wp-ada-settings-search-input"><i class="fas fa-search" aria-hidden="true"></i> ' . esc_html__( 'Search Settings', 'wp-ada-compliance-basic' ) . '</label>';
	echo '<input type="search" id="wp-ada-settings-search-input" placeholder="' . esc_attr__( 'Type to filter settings across all tabs...', 'wp-ada-compliance-basic' ) . '" aria-describedby="wp-ada-search-status" />';
	echo '<span id="wp-ada-search-status" class="screen-reader-text" role="status" aria-live="polite"></span>';
	echo '</div>';

	// display system requirement issues and additional setup.
	wp_ada_compliance_basic_check_server_requirements();
	echo '
<div>
<form action="options.php" method="post" id="ada_compliance_options">';
	settings_fields( 'wp_ada_compliance_basic_options' );
	wp_ada_compliance_basic_do_settings_sections_tabs( 'wp_ada_compliance_basic' );
	echo '<div class="wp-ada-sticky-savebar">
	<div class="wp-ada-sticky-savebar-inner">
	<span class="wp-ada-savebar-status" role="status" aria-live="polite"></span>
	<input id="adasettsingsave" name="Submit" type="submit" class="button button-primary button-large" value="';
	esc_html_e( 'Save Changes', 'wp-ada-compliance-basic' );
	echo '" />
	</div></div>
</form></div>';
	echo '<button type="button" id="adascrollbutton" aria-label="' . esc_attr__( 'Scroll to top', 'wp-ada-compliance-basic' ) . '"><i class="fas fa-chevron-up" aria-hidden="true"></i></button>';
	echo '</div>';
}
/**
 * Change default roll to edit settings
 */
function wp_ada_compliance_basic_set_role() {
	$settingsuser = get_option( 'wp_ada_compliance_basic_settingsusers', 'manage_options' );

	if ( '' == $settingsuser ) {
		return 'manage_options';
	}

	return $settingsuser;
}

// register endpoint to rescan a document.
add_action(
	'rest_api_init',
	function () {

		// register endpoint to scan a document using jquery.
		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/startscan',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_rest_start_scan',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},

			)
		);

		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/rescan',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_rest_start_single_scan',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},

			)
		);
	}
);

/**
 * Register endpoint to update report upon return
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/refreshreport',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_refresh_report_page',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},

			)
		);
	}
);

/**
 * Register endpoints to update ignore status
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/ignore',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_ignore',
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},

			)
		);
	}
);
/**
 * Ignore documents
 **/
function wp_ada_compliance_basic_ignore() {

	check_ajax_referer( 'wp_rest', '_wpnonce' );

	// ignore errors.
	if ( isset( $_GET['wpadaignore'] ) ) {
		$values    = explode( '_', sanitize_text_field( wp_unslash( $_GET['wpadaignore'] ) ) );
		$values[1] = (int) $values[1];
		$values[2] = (int) $values[2];

		if ( 0 == $values[2] ) {
			$setting = 1;
		}
		if ( 1 == $values[2] ) {
			$setting = 0;
		}
		if ( 2 == $values[2] ) {
			$setting = 1;
		}

		wp_ada_compliance_basic_jquery_ignore_error( $values[1], $setting );

		// remove records no longer being scanned.
		wp_ada_compliance_basic_purge_records();

		return $values[1];
	}

	if ( isset( $_GET['wpadaignorerule'] ) ) {

		$values = explode( '|', sanitize_text_field( wp_unslash( $_GET['wpadaignorerule'] ) ) );

		wp_ada_compliance_basic_ignore_scan_rule( $values[2] );

			// remove records no longer being scanned.
		wp_ada_compliance_basic_purge_records();

		return $values[2];

	}
}

/**
 * Do tabbed sections
 */
function wp_ada_compliance_basic_do_settings_sections_tabs( $page ) {

	global $wp_settings_sections, $wp_settings_fields;

	if ( ! isset( $wp_settings_sections[ $page ] ) ) :
		return;
	endif;

	echo '<div id="abb-tabs">';
	echo '<ul>';

	foreach ( (array) $wp_settings_sections[ $page ] as $section ) :

		if ( ! isset( $section['title'] ) ) {
			continue;
		}

		printf(
			'<li><a href="#%1$s">%2$s</a></li>',
			esc_attr( $section['id'] ),     /** %1$s - The ID of the tab */
			esc_attr( $section['title'] )   /** %2$s - The Title of the section */
		);

	endforeach;

	echo '</ul>';

	foreach ( (array) $wp_settings_sections[ $page ] as $section ) :

		printf(
			'<div id="%1$s">',
			esc_attr( $section['id'] )      /** %1$s - The ID of the tab */
		);

		if ( ! isset( $section['title'] ) ) {
			continue;
		}

		if ( $section['callback'] ) {
			call_user_func( $section['callback'], $section );
		}

		if ( ! isset( $wp_settings_fields ) || ! isset( $wp_settings_fields[ $page ] ) || ! isset( $wp_settings_fields[ $page ][ $section['id'] ] ) ) {
			continue;
		}

		echo '<div class="form-table">';
		wp_ada_compliance_basic_do_settings_fields( $page, $section['id'] );
		echo '</div>';

		echo '</div>';

	endforeach;

	echo '</div>';
}

/**
 * Display WordPress settings without table
 */
function wp_ada_compliance_basic_do_settings_fields( $page, $section ) {
	global $wp_settings_fields;

	if ( ! isset( $wp_settings_fields[ $page ][ $section ] ) ) {
		return;
	}

	foreach ( (array) $wp_settings_fields[ $page ][ $section ] as $field ) {
		$class = '';

		echo '<div ';
		if ( ! empty( $field['args']['class'] ) ) {
			echo ' class="' . esc_attr( $field['args']['class'] ) . esc_attr( $class ) . '"';
		} else {
			echo ' class="' . esc_attr( $class ) . '"';
		}

		echo '>';

		call_user_func( $field['callback'], $field['args'] );

		echo '</div>';
	}
}

/**
 * Add a settings link to Plugins screen.
 */
function wp_ada_compliance_basic_plugin_action_links( $links ) {
	global $wp_ada_compliance_basic_plugin_basename;
	$link = sprintf(
		'<a href="%s">%s</a>',
		esc_url( admin_url( 'admin.php?page=wp-ada-compliance-basic-admin' ) ),
		esc_html__( 'Settings', 'wp-ada-compliance-basic' )
	);

	array_unshift( $links, $link );

	return $links;
}
add_filter( 'plugin_action_links_' . $wp_ada_compliance_basic_plugin_basename, 'wp_ada_compliance_basic_plugin_action_links' );
