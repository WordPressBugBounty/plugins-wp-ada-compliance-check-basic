<?php
/**
 * Support functions for Classic Editor accessibility error markers (Basic plugin).
 *
 * @package wp-ada-compliance-basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether the current admin screen is the Classic Editor for a post.
 *
 * @param WP_Screen|null $screen Optional screen object.
 * @return bool
 */
function wp_ada_compliance_basic_is_classic_editor_screen( $screen = null ) {
	if ( ! $screen && function_exists( 'get_current_screen' ) ) {
		$screen = get_current_screen();
	}
	if ( ! $screen || ! in_array( $screen->base, array( 'post' ), true ) ) {
		return false;
	}
	if ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
		return false;
	}
	if ( empty( $screen->post_type ) || ! post_type_supports( $screen->post_type, 'editor' ) ) {
		return false;
	}
	return true;
}

/**
 * Register the ADA Compliance side meta box in the Classic Editor.
 *
 * @param string  $post_type Post type slug.
 * @param WP_Post $post      Current post object.
 */
add_action(
	'add_meta_boxes',
	function ( $post_type, $post ) {
		if ( ! $post || empty( $post->ID ) ) {
			return;
		}
		if ( ! wp_ada_compliance_basic_is_classic_editor_screen() ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		add_meta_box(
			'wp-ada-compliance-classic-markers',
			__( 'ADA Compliance', 'wp-ada-compliance-basic' ),
			'wp_ada_compliance_basic_render_classic_meta_box',
			$post_type,
			'side',
			'default'
		);
	},
	20,
	2
);

/**
 * Render the mount container for the Classic Editor ADA Compliance meta box.
 *
 * @param WP_Post $post Current post object.
 */
function wp_ada_compliance_basic_render_classic_meta_box( $post ) {
	if ( ! $post || empty( $post->ID ) || ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	echo '<div id="wp-ada-classic-metabox-root" class="wp-ada-classic-root">';
	echo '<p class="wp-ada-loading">' . esc_html__( 'Loading accessibility issues…', 'wp-ada-compliance-basic' ) . '</p>';
	echo '</div>';
}

/**
 * Enqueue Classic Editor meta box script and shared marker styles.
 *
 * @param string $hook Current admin page hook.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		if ( ! wp_ada_compliance_basic_is_classic_editor_screen() ) {
			return;
		}

		global $post;
		if ( ! $post || empty( $post->ID ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		$plugin_file = dirname( __DIR__ ) . '/wp-ada-compliance-basic.php';
		$js_path     = __DIR__ . '/classic-editor.js';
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
			'wp-ada-classic-editor',
			plugins_url( 'res/classic-editor.js', $plugin_file ),
			array(),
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
			'wp-ada-classic-editor',
			'wpAdaClassicEditor',
			array(
				'postId'       => absint( $post->ID ),
				'postType'     => $post->post_type,
				'restUrl'      => esc_url_raw( rest_url( 'wp_ada_compliance_basic/v1/editorerrors/' . absint( $post->ID ) ) ),
				'nonce'        => wp_create_nonce( 'wp_rest' ),
				'reportUrl'    => esc_url_raw( $report_url ),
				'waveUrl'      => esc_url_raw( $wave_url ),
				'validatorUrl' => esc_url_raw( $validator_url ),
				'i18n'         => array(
					'metaboxTitle'      => __( 'ADA Compliance', 'wp-ada-compliance-basic' ),
					'panelTitle'        => __( 'Accessibility Issues', 'wp-ada-compliance-basic' ),
					'showMarkersLabel'  => __( 'Show error markers in editor', 'wp-ada-compliance-basic' ),
					'refreshLabel'      => __( 'Refresh issues', 'wp-ada-compliance-basic' ),
					'loading'           => __( 'Loading accessibility issues…', 'wp-ada-compliance-basic' ),
					'loadError'         => __( 'Could not load accessibility issues. Please try refreshing.', 'wp-ada-compliance-basic' ),
					'noIssues'          => __( 'No active errors or suggested improvements found for this post.', 'wp-ada-compliance-basic' ),
					'inEditorHeading'   => __( 'Located in Editor', 'wp-ada-compliance-basic' ),
					'unmatchedHeading'  => __( 'Theme / Outside Editor', 'wp-ada-compliance-basic' ),
					'locateButton'      => __( 'Locate in editor', 'wp-ada-compliance-basic' ),
					'editedNote'        => __( 'Content edited — save post to re-check', 'wp-ada-compliance-basic' ),
					'unmatchedNote'     => __( 'Not matched in editor content (may come from a shortcode, widget, or theme template).', 'wp-ada-compliance-basic' ),
					'openReport'        => __( 'Open full report', 'wp-ada-compliance-basic' ),
					'opensNewWindow'    => __( '(opens in a new window)', 'wp-ada-compliance-basic' ),
					'severityError'     => __( 'Error', 'wp-ada-compliance-basic' ),
					'severitySuggested' => __( 'Suggested Improvement', 'wp-ada-compliance-basic' ),
					'countErrors'       => __( 'Errors', 'wp-ada-compliance-basic' ),
					'countSuggested'    => __( 'Suggested Improvements', 'wp-ada-compliance-basic' ),
					'codeSnippetLabel'  => __( 'HTML snippet:', 'wp-ada-compliance-basic' ),
					'updatedAnnounce'   => __( 'Accessibility issues updated.', 'wp-ada-compliance-basic' ),
					'locatedAnnounce'   => __( 'Located issue in editor.', 'wp-ada-compliance-basic' ),
					'notFoundTextTab'   => __( 'Could not find exact snippet in Text view.', 'wp-ada-compliance-basic' ),
					'showMoreTemplate'  => __( 'Show %d more', 'wp-ada-compliance-basic' ),
					'showFewer'         => __( 'Show fewer', 'wp-ada-compliance-basic' ),
					'evaluateWave'      => __( 'Evaluate with WAVE', 'wp-ada-compliance-basic' ),
					'validateHtml'      => __( 'Validate HTML', 'wp-ada-compliance-basic' ),
					'externalTools'     => __( 'External checks', 'wp-ada-compliance-basic' ),
				),
			)
		);
	}
);

/**
 * Defense-in-depth safeguard: strip any runtime Classic Editor marker classes or
 * data attributes if a form submission occurs before TinyMCE cleanup runs.
 *
 * @param array $data An array of slashed, sanitized, and processed post data.
 * @return array
 */
add_filter(
	'wp_insert_post_data',
	function ( $data ) {
		if ( empty( $data['post_content'] ) || false === strpos( $data['post_content'], 'wp-ada-classic-' ) ) {
			return $data;
		}

		$content = wp_unslash( $data['post_content'] );
		$content = preg_replace( '/\s+data-wp-ada-classic-[a-z0-9-]+="[^"]*"/i', '', $content );
		$content = preg_replace( "/\s+data-wp-ada-classic-[a-z0-9-]+='[^']*'/i", '', $content );
		$content = preg_replace( '/\bwp-ada-classic-(?:marker|active|severity-(?:error|suggested|stale))\b\s*/i', '', $content );
		$content = preg_replace( '/\s+class=(["\'])\s*\1/i', '', $content );

		$data['post_content'] = wp_slash( $content );
		return $data;
	},
	5
);
