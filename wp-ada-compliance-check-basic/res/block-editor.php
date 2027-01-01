<?php
/**
 * Support functions for block editor.
 *
 * @package wp-ada-compliance-basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register REST endpoint returning structured accessibility errors for the block editor.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'wp_ada_compliance_basic/v1',
			'/editorerrors/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => 'wp_ada_compliance_basic_get_editor_errors_rest',
				'permission_callback' => function ( $request ) {
					$post_id = absint( $request['id'] );
					if ( ! $post_id ) {
						return false;
					}
					return current_user_can( 'edit_post', $post_id );
				},
				'args'                => array(
					'id' => array(
						'required'          => true,
						'validate_callback' => function ( $param ) {
							return is_numeric( $param ) && absint( $param ) > 0;
						},
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}
);

/**
 * REST callback returning active accessibility issues for a post (Basic plugin).
 *
 * @param WP_REST_Request $request REST request object.
 * @return WP_REST_Response|WP_Error
 */
function wp_ada_compliance_basic_get_editor_errors_rest( $request ) {
	global $wpdb;

	$nonce = $request->get_header( 'X-WP-Nonce' );
	if ( empty( $nonce ) && isset( $_GET['_wpnonce'] ) ) {
		$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
	}
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error(
			'wp_ada_basic_invalid_nonce',
			__( 'Invalid security token. Please reload the editor and try again.', 'wp-ada-compliance-basic' ),
			array( 'status' => 403 )
		);
	}

	$post_id = absint( $request['id'] );
	$post    = get_post( $post_id );
	if ( ! $post ) {
		return new WP_Error(
			'wp_ada_basic_post_not_found',
			__( 'Post not found.', 'wp-ada-compliance-basic' ),
			array( 'status' => 404 )
		);
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return new WP_Error(
			'wp_ada_basic_forbidden',
			__( 'You do not have permission to view accessibility issues for this post.', 'wp-ada-compliance-basic' ),
			array( 'status' => 403 )
		);
	}

	$post_type  = $post->post_type;
	$table_name = $wpdb->prefix . 'wp_ada_compliance_basic';

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT id, errorcode, themeerror, `object`, examplecode FROM {$table_name} WHERE postid = %d AND `type` = %s AND ignre = 0 ORDER BY themeerror ASC, id ASC",
			$post_id,
			$post_type
		),
		ARRAY_A
	);

	$defs   = function_exists( 'wp_ada_compliance_basic_def' ) ? wp_ada_compliance_basic_def() : array();
	$errors = array();
	$counts = array(
		'total'     => 0,
		'error'     => 0,
		'suggested' => 0,
		'theme'     => 0,
	);

	if ( is_array( $rows ) ) {
		foreach ( $rows as $row ) {
			$code = isset( $row['errorcode'] ) ? sanitize_key( $row['errorcode'] ) : '';
			$def  = isset( $defs[ $code ] ) && is_array( $defs[ $code ] ) ? $defs[ $code ] : array();

			$display_error = isset( $def['DisplayError'] ) ? (string) $def['DisplayError'] : '';
			// In WP ADA Compliance: WPADAALERT = Suggested Improvement; WPADAWARNING = Error.
			if ( false !== strpos( $display_error, 'WPADAALERT' ) ) {
				$severity = 'suggested';
			} else {
				$severity = 'error';
			}

			$theme_score = isset( $row['themeerror'] ) ? (int) $row['themeerror'] : 0;
			$is_theme    = $theme_score >= 75;

			$title = '';
			if ( ! empty( $def['Settings'] ) ) {
				$title = wp_strip_all_tags( $def['Settings'] );
			} elseif ( $code ) {
				$title = ucwords( str_replace( '_', ' ', $code ) );
			} else {
				$title = __( 'Accessibility issue', 'wp-ada-compliance-basic' );
			}

			$description = '';
			if ( ! empty( $def['HelpINSTR'] ) ) {
				$description = wp_strip_all_tags( $def['HelpINSTR'] );
			} elseif ( ! empty( $def['StoredError'] ) ) {
				$description = wp_strip_all_tags( $def['StoredError'] );
			}

			$ref_label = ! empty( $def['Reference'] ) ? wp_strip_all_tags( $def['Reference'] ) : '';
			$ref_url   = ! empty( $def['ReferenceURL'] ) ? esc_url_raw( $def['ReferenceURL'] ) : '';

			$snippet = isset( $row['object'] ) ? (string) $row['object'] : '';
			if ( strlen( $snippet ) > 2000 ) {
				$snippet = substr( $snippet, 0, 2000 );
			}

			$errors[] = array(
				'id'            => absint( $row['id'] ),
				'errorcode'     => $code,
				'title'         => $title,
				'description'   => $description,
				'reference'     => $ref_label,
				'reference_url' => $ref_url,
				'severity'      => $severity,
				'themeerror'    => $theme_score,
				'is_theme'      => $is_theme,
				'locationnotes' => '',
				'attachmentid'  => 0,
				'object'        => $snippet,
			);

			$counts['total']++;
			$counts[ $severity ]++;
			if ( $is_theme ) {
				$counts['theme']++;
			}
		}
	}

	$report_nonce = wp_create_nonce( 'wp-ada-compliance-nonce' );
	$report_url   = add_query_arg(
		array(
			'page'     => 'ada_compliance/compliancereportbasic.php',
			'_wpnonce' => $report_nonce,
			'view'     => 1,
			'errorid'  => $post_id,
			'type'     => $post_type,
		),
		admin_url( 'admin.php' )
	);

	return rest_ensure_response(
		array(
			'post_id'    => $post_id,
			'post_type'  => $post_type,
			'counts'     => $counts,
			'errors'     => $errors,
			'report_url' => esc_url_raw( $report_url ),
			'checked_at' => current_time( 'mysql' ),
		)
	);
}

/**
 * Enqueue Block Editor sidebar & error marker assets.
 */
add_action(
	'enqueue_block_editor_assets',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! method_exists( $screen, 'is_block_editor' ) || ! $screen->is_block_editor() ) {
			return;
		}
		if ( isset( $screen->base ) && 'widgets' === $screen->base ) {
			return;
		}

		global $post;
		if ( ! $post || empty( $post->ID ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		$plugin_file = dirname( __DIR__ ) . '/wp-ada-compliance-basic.php';
		$js_path     = __DIR__ . '/block-editor.js';
		$css_path    = __DIR__ . '/block-editor.css';

		$js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0';
		$css_ver = file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0';

		wp_enqueue_style(
			'wp-ada-block-editor',
			plugins_url( 'res/block-editor.css', $plugin_file ),
			array(),
			$css_ver
		);

		wp_enqueue_script(
			'wp-ada-block-editor',
			plugins_url( 'res/block-editor.js', $plugin_file ),
			array(
				'wp-plugins',
				'wp-element',
				'wp-components',
				'wp-data',
				'wp-blocks',
				'wp-block-editor',
				'wp-editor',
				'wp-hooks',
				'wp-compose',
				'wp-i18n',
				'wp-api-fetch',
			),
			$js_ver,
			true
		);

		$report_nonce = wp_create_nonce( 'wp-ada-compliance-nonce' );
		$report_url   = add_query_arg(
			array(
				'page'     => 'ada_compliance/compliancereportbasic.php',
				'_wpnonce' => $report_nonce,
				'view'     => 1,
				'errorid'  => absint( $post->ID ),
				'type'     => $post->post_type,
			),
			admin_url( 'admin.php' )
		);

		$enablewave    = get_option( 'wp_ada_compliance_basic_enablewave', 'true' );
		$wave_url      = '';
		$validator_url = '';
		if ( 'true' === $enablewave ) {
			$preview_url   = add_query_arg( 'p', absint( $post->ID ), site_url( '/' ) );
			$wave_url      = 'https://wave.webaim.org/report#/' . rawurlencode( $preview_url );
			$validator_url = 'https://validator.w3.org/nu/?doc=' . rawurlencode( $preview_url );
		}

		wp_localize_script(
			'wp-ada-block-editor',
			'wpAdaBlockEditor',
			array(
				'postId'       => absint( $post->ID ),
				'postType'     => $post->post_type,
				'restUrl'      => esc_url_raw( rest_url( 'wp_ada_compliance_basic/v1/editorerrors/' . absint( $post->ID ) ) ),
				'nonce'        => wp_create_nonce( 'wp_rest' ),
				'reportUrl'    => esc_url_raw( $report_url ),
				'waveUrl'      => esc_url_raw( $wave_url ),
				'validatorUrl' => esc_url_raw( $validator_url ),
				'i18n'         => array(
					'sidebarTitle'      => __( 'ADA Compliance', 'wp-ada-compliance-basic' ),
					'panelTitle'        => __( 'Accessibility Issues', 'wp-ada-compliance-basic' ),
					'showMarkersLabel'  => __( 'Show error markers on blocks', 'wp-ada-compliance-basic' ),
					'refreshLabel'      => __( 'Refresh issues', 'wp-ada-compliance-basic' ),
					'loading'           => __( 'Loading accessibility issues…', 'wp-ada-compliance-basic' ),
					'loadError'         => __( 'Could not load accessibility issues. Please try refreshing.', 'wp-ada-compliance-basic' ),
					'noIssues'          => __( 'No active errors or suggested improvements found for this post.', 'wp-ada-compliance-basic' ),
					'inEditorHeading'   => __( 'Located in Editor', 'wp-ada-compliance-basic' ),
					'unmatchedHeading'  => __( 'Theme / Outside Editor', 'wp-ada-compliance-basic' ),
					'locateButton'      => __( 'Locate block', 'wp-ada-compliance-basic' ),
					'editedNote'        => __( 'Block edited — save post to re-check', 'wp-ada-compliance-basic' ),
					'unmatchedNote'     => __( 'Not matched to an editor block (may come from a dynamic block, pattern, shortcode, or theme template).', 'wp-ada-compliance-basic' ),
					'openReport'        => __( 'Open full report', 'wp-ada-compliance-basic' ),
					'opensNewWindow'    => __( '(opens in a new window)', 'wp-ada-compliance-basic' ),
					'severityError'     => __( 'Error', 'wp-ada-compliance-basic' ),
					'severitySuggested' => __( 'Suggested Improvement', 'wp-ada-compliance-basic' ),
					'countErrors'       => __( 'Errors', 'wp-ada-compliance-basic' ),
					'countSuggested'    => __( 'Suggested Improvements', 'wp-ada-compliance-basic' ),
					'codeSnippetLabel'  => __( 'HTML snippet:', 'wp-ada-compliance-basic' ),
					'updatedAnnounce'   => __( 'Accessibility issues updated.', 'wp-ada-compliance-basic' ),
					'badgeIssueSingle'  => __( 'issue', 'wp-ada-compliance-basic' ),
					'badgeIssuePlural'  => __( 'issues', 'wp-ada-compliance-basic' ),
					'badgeEdited'       => __( 'Edited — save to re-check', 'wp-ada-compliance-basic' ),
					'showMoreTemplate'  => __( 'Show %d more', 'wp-ada-compliance-basic' ),
					'showFewer'         => __( 'Show fewer', 'wp-ada-compliance-basic' ),
					'showIssuesAction'  => __( 'Show issues', 'wp-ada-compliance-basic' ),
					'errorSingular'     => __( 'error', 'wp-ada-compliance-basic' ),
					'errorPlural'       => __( 'errors', 'wp-ada-compliance-basic' ),
					'suggestedSingular' => __( 'suggested improvement', 'wp-ada-compliance-basic' ),
					'suggestedPlural'   => __( 'suggested improvements', 'wp-ada-compliance-basic' ),
					'foundSuffix'       => __( 'found.', 'wp-ada-compliance-basic' ),
					'evaluateWave'      => __( 'Evaluate with WAVE', 'wp-ada-compliance-basic' ),
					'validateHtml'      => __( 'Validate HTML', 'wp-ada-compliance-basic' ),
					'externalTools'     => __( 'External checks', 'wp-ada-compliance-basic' ),
				),
			)
		);
	}
);

/**
 * Also load marker CSS inside the Gutenberg editor iframe canvas (WP 6.3+).
 */
add_action(
	'enqueue_block_assets',
	function () {
		if ( ! is_admin() ) {
			return;
		}
		$plugin_file = dirname( __DIR__ ) . '/wp-ada-compliance-basic.php';
		$css_path    = __DIR__ . '/block-editor.css';
		$css_ver     = file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0';

		wp_enqueue_style(
			'wp-ada-block-editor-canvas',
			plugins_url( 'res/block-editor.css', $plugin_file ),
			array(),
			$css_ver
		);
	}
);

require_once __DIR__ . '/classic-editor.php';
require_once __DIR__ . '/basic-overlay.php';
