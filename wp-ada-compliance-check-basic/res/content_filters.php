<?php
/**
 * Basic Content Filters (Auto-Fixes) for WP ADA Compliance Check Basic.
 *
 * All filters default to 'false' (disabled) and are toggled individually
 * under Settings -> Content Filters.
 *
 * @package WP_ADA_Compliance_Check_Basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether any Basic DOM-based content filter is enabled.
 *
 * @return bool
 */
function wp_ada_compliance_basic_has_active_dom_filter() {
	$options = array(
		'wp_ada_compliance_basic_add_lang_dir',
		'wp_ada_compliance_basic_remove_tabindex',
		'wp_ada_compliance_basic_remove_title_attrs',
		'wp_ada_compliance_basic_make_viewport_scalable',
		'wp_ada_compliance_basic_add_skip_link',
		'wp_ada_compliance_basic_label_comment_form',
		'wp_ada_compliance_basic_label_search_form',
		'wp_ada_compliance_basic_add_focus_outline',
	);

	foreach ( $options as $opt ) {
		if ( 'true' === get_option( $opt, 'false' ) ) {
			return true;
		}
	}

	$new_window = get_option( 'wp_ada_compliance_basic_new_window_links', 'false' );
	if ( 'remove' === $new_window || 'addtitle' === $new_window ) {
		return true;
	}

	return false;
}

/**
 * Start output buffering on the front end when at least one Basic DOM filter is enabled.
 */
function wp_ada_compliance_basic_buffer_start() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() ) {
		return;
	}
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}
	if ( ! wp_ada_compliance_basic_has_active_dom_filter() ) {
		return;
	}

	ob_start( 'wp_ada_compliance_basic_filter_buffer_callback' );
}
add_action( 'template_redirect', 'wp_ada_compliance_basic_buffer_start', 1 );

/**
 * Flush output buffer on shutdown if active.
 */
function wp_ada_compliance_basic_buffer_end() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_feed() ) {
		return;
	}
	if ( ob_get_level() > 0 && wp_ada_compliance_basic_has_active_dom_filter() ) {
		@ob_end_flush(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
}
add_action( 'shutdown', 'wp_ada_compliance_basic_buffer_end', 0 );

/**
 * Output buffer callback that runs enabled Basic DOM filters.
 *
 * @param string $buffer Full HTML response buffer.
 * @return string
 */
function wp_ada_compliance_basic_filter_buffer_callback( $buffer ) {
	if ( '' === $buffer || false === stripos( $buffer, '<html' ) ) {
		return $buffer;
	}

	// Skip visual page builders.
	if ( class_exists( 'FLBuilderModel' ) && FLBuilderModel::is_builder_active() ) {
		return $buffer;
	}
	if ( isset( $_GET['et_fb'] ) || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $buffer;
	}

	// Skip non-HTML responses when finfo is available.
	if ( function_exists( 'finfo_open' ) ) {
		$finfo = new finfo( FILEINFO_MIME );
		if ( false === strpos( (string) $finfo->buffer( $buffer ), 'text/html' ) ) {
			return $buffer;
		}
	}

	if ( ! function_exists( 'str_get_html' ) ) {
		return $buffer;
	}

	$dom = str_get_html( $buffer, null, null, null, false );
	if ( false === $dom || is_null( $dom ) ) {
		return $buffer;
	}

	$dom = wp_ada_compliance_basic_add_lang_dir_attributes( $dom );
	$dom = wp_ada_compliance_basic_make_viewport_scalable( $dom );
	$dom = wp_ada_compliance_basic_remove_tabindex( $dom );
	$dom = wp_ada_compliance_basic_remove_redundant_title_attrs( $dom );
	$dom = wp_ada_compliance_basic_handle_new_window_links( $dom );
	$dom = wp_ada_compliance_basic_correct_visual_focus_inline( $dom );
	$dom = wp_ada_compliance_basic_label_comment_form( $dom );
	$dom = wp_ada_compliance_basic_label_search_form( $dom );
	$dom = wp_ada_compliance_basic_add_skip_link( $dom );

	$output = $dom->save();
	$dom->clear();
	unset( $dom );

	return $output;
}

/**
 * 1. Add missing lang and dir attributes to the <html> tag.
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_add_lang_dir_attributes( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_add_lang_dir', 'false' ) ) {
		return $dom;
	}

	$langcode = get_option( 'wp_ada_compliance_basic_language_code', '' );
	if ( '' === trim( (string) $langcode ) ) {
		$langcode = get_locale();
	}

	$html_nodes = $dom->find( 'html' );
	foreach ( $html_nodes as $html ) {
		if ( '' === trim( (string) $html->getAttribute( 'lang' ) ) && '' === trim( (string) $html->getAttribute( 'xml:lang' ) ) ) {
			$html->setAttribute( 'lang', esc_attr( $langcode ) );
		}
		if ( '' === trim( (string) $html->getAttribute( 'dir' ) ) ) {
			$html->setAttribute( 'dir', is_rtl() ? 'rtl' : 'ltr' );
		}
	}

	return $dom;
}

/**
 * 2. Make <meta name="viewport"> scalable (remove user-scalable=no/0 and maximum-scale < 2).
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_make_viewport_scalable( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_make_viewport_scalable', 'false' ) ) {
		return $dom;
	}

	$metas = $dom->find( 'meta[name=viewport]' );
	foreach ( $metas as $meta ) {
		$content = (string) $meta->getAttribute( 'content' );
		if ( '' === $content ) {
			continue;
		}
		$parts     = array_map( 'trim', explode( ',', $content ) );
		$new_parts = array();
		foreach ( $parts as $part ) {
			if ( '' === $part ) {
				continue;
			}
			if ( preg_match( '/^user-scalable\s*=\s*(no|0)$/i', $part ) ) {
				continue;
			}
			if ( preg_match( '/^maximum-scale\s*=\s*([0-9]*\.?[0-9]+)$/i', $part, $m ) ) {
				if ( (float) $m[1] < 2.0 ) {
					continue;
				}
			}
			$new_parts[] = $part;
		}
		$meta->setAttribute( 'content', implode( ', ', $new_parts ) );
	}

	return $dom;
}

/**
 * 3. Remove positive tabindex attributes (tabindex > 0).
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_remove_tabindex( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_remove_tabindex', 'false' ) ) {
		return $dom;
	}

	$elements = $dom->find( '[tabindex]' );
	foreach ( $elements as $el ) {
		$val = trim( (string) $el->getAttribute( 'tabindex' ) );
		if ( is_numeric( $val ) && (int) $val > 0 ) {
			$el->removeAttribute( 'tabindex' );
		}
	}

	return $dom;
}

/**
 * 4. Remove title attributes from elements that already have a preferred accessible name.
 *
 * Keeps title when it is the only accessible name (e.g., empty icon links or iframes
 * without aria-label/aria-labelledby).
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_remove_redundant_title_attrs( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_remove_title_attrs', 'false' ) ) {
		return $dom;
	}

	// Collect all input IDs that have an explicit <label for="...">.
	$labeled_ids = array();
	foreach ( $dom->find( 'label[for]' ) as $label ) {
		$for = trim( (string) $label->getAttribute( 'for' ) );
		if ( '' !== $for && '' !== trim( wp_strip_all_tags( $label->innertext ) ) ) {
			$labeled_ids[ $for ] = true;
		}
	}

	$elements = $dom->find( '[title]' );
	foreach ( $elements as $el ) {
		$tag = strtolower( $el->tag );

		// Always skip <title> element itself or <abbr>/<dfn>.
		if ( in_array( $tag, array( 'html', 'head', 'meta', 'link', 'abbr', 'dfn' ), true ) ) {
			continue;
		}

		// Preserve new-window / new-tab warnings on links.
		if ( 'a' === $tag ) {
			$title_val = (string) $el->getAttribute( 'title' );
			if ( false !== stripos( $title_val, 'new window' ) || false !== stripos( $title_val, 'new tab' ) ) {
				continue;
			}
		}

		// Any element with aria-label or aria-labelledby already has a preferred accessible name.
		$aria_label      = trim( (string) $el->getAttribute( 'aria-label' ) );
		$aria_labelledby = trim( (string) $el->getAttribute( 'aria-labelledby' ) );
		if ( '' !== $aria_label || '' !== $aria_labelledby ) {
			$el->removeAttribute( 'title' );
			continue;
		}

		// Images with non-empty alt attribute.
		if ( 'img' === $tag ) {
			if ( '' !== trim( (string) $el->getAttribute( 'alt' ) ) ) {
				$el->removeAttribute( 'title' );
			}
			continue;
		}

		// Form controls with an explicit <label for="..."> or button value.
		if ( in_array( $tag, array( 'input', 'select', 'textarea' ), true ) ) {
			$id   = trim( (string) $el->getAttribute( 'id' ) );
			$type = strtolower( trim( (string) $el->getAttribute( 'type' ) ) );
			if ( ( '' !== $id && isset( $labeled_ids[ $id ] ) )
				|| ( 'input' === $tag && in_array( $type, array( 'submit', 'reset', 'button' ), true ) && '' !== trim( (string) $el->getAttribute( 'value' ) ) )
			) {
				$el->removeAttribute( 'title' );
			}
			continue;
		}

		// Links, buttons, headings, and other text elements with visible text or child img alt.
		$text = trim( (string) $el->plaintext );
		if ( '' !== $text ) {
			$el->removeAttribute( 'title' );
			continue;
		}

		if ( 'a' === $tag || 'button' === $tag ) {
			$child_imgs = $el->find( 'img[alt]' );
			foreach ( $child_imgs as $cimg ) {
				if ( '' !== trim( (string) $cimg->getAttribute( 'alt' ) ) ) {
					$el->removeAttribute( 'title' );
					break;
				}
			}
		}
	}

	return $dom;
}

/**
 * 5. Handle links opening in a new window ('remove' to block, 'addtitle' to warn).
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_handle_new_window_links( $dom ) {
	$mode = get_option( 'wp_ada_compliance_basic_new_window_links', 'false' );
	if ( 'remove' !== $mode && 'addtitle' !== $mode ) {
		return $dom;
	}

	$links = $dom->find( 'a[target]' );
	foreach ( $links as $link ) {
		if ( '_blank' !== strtolower( trim( (string) $link->getAttribute( 'target' ) ) ) ) {
			continue;
		}

		if ( 'remove' === $mode ) {
			$link->removeAttribute( 'target' );
			continue;
		}

		// addtitle mode: only add when not already communicated.
		$plaintext  = (string) $link->plaintext;
		$title      = (string) $link->getAttribute( 'title' );
		$aria_label = (string) $link->getAttribute( 'aria-label' );
		if ( false !== stripos( $plaintext, 'new window' )
			|| false !== stripos( $plaintext, 'new tab' )
			|| false !== stripos( $title, 'new window' )
			|| false !== stripos( $title, 'new tab' )
			|| false !== stripos( $aria_label, 'new window' )
			|| false !== stripos( $aria_label, 'new tab' )
		) {
			continue;
		}

		$notice = __( '(opens in a new window)', 'wp-ada-compliance-basic' );
		if ( '' !== trim( $title ) ) {
			$link->setAttribute( 'title', esc_attr( trim( $title ) . ' ' . $notice ) );
		} else {
			$link->setAttribute( 'title', esc_attr( $notice ) );
		}
	}

	return $dom;
}

/**
 * 6. Remove inline outline: none / 0 styles when focus outline fix is enabled.
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_correct_visual_focus_inline( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_add_focus_outline', 'false' ) ) {
		return $dom;
	}

	$elements = $dom->find( 'a, input, button, textarea, select, iframe, area, details' );
	foreach ( $elements as $el ) {
		$style = (string) $el->getAttribute( 'style' );
		if ( '' === $style || false === stripos( $style, 'outline' ) ) {
			continue;
		}
		$new_style = preg_replace( '/outline\s*:\s*(none|0)(\s*!important)?\s*;?/i', '', $style );
		$new_style = trim( (string) $new_style );
		if ( '' === $new_style ) {
			$el->removeAttribute( 'style' );
		} else {
			$el->setAttribute( 'style', $new_style );
		}
	}

	return $dom;
}

/**
 * 7. Label the WordPress comment form landmark when missing.
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_label_comment_form( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_label_comment_form', 'false' ) ) {
		return $dom;
	}

	$forms = $dom->find( 'form[id=commentform]' );
	foreach ( $forms as $form ) {
		if ( '' === trim( (string) $form->getAttribute( 'aria-label' ) )
			&& '' === trim( (string) $form->getAttribute( 'aria-labelledby' ) )
			&& '' === trim( (string) $form->getAttribute( 'aria-describedby' ) )
		) {
			$form->setAttribute( 'aria-label', esc_attr__( 'Comments', 'wp-ada-compliance-basic' ) );
		}
	}

	return $dom;
}

/**
 * Tag core search forms so DOM labeling reliably finds them.
 *
 * @param string $form Search form HTML.
 * @return string
 */
function wp_ada_compliance_basic_filter_search_form_markup( $form ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_label_search_form', 'false' ) ) {
		return $form;
	}
	if ( false === strpos( $form, 'data-wpadaid="searchform"' ) ) {
		$form = str_replace( '<form', '<form data-wpadaid="searchform"', $form );
	}
	return $form;
}
add_filter( 'get_search_form', 'wp_ada_compliance_basic_filter_search_form_markup' );

/**
 * 8. Label WordPress search form landmarks and inputs when missing.
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_label_search_form( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_label_search_form', 'false' ) ) {
		return $dom;
	}

	$forms = $dom->find( 'form[id=searchform], form[data-wpadaid=searchform], form[role=search], form.search-form' );
	foreach ( $forms as $form ) {
		if ( '' === trim( (string) $form->getAttribute( 'aria-label' ) )
			&& '' === trim( (string) $form->getAttribute( 'aria-labelledby' ) )
			&& '' === trim( (string) $form->getAttribute( 'aria-describedby' ) )
		) {
			$form->setAttribute( 'aria-label', esc_attr__( 'Website Search', 'wp-ada-compliance-basic' ) );
		}

		// Ensure the search text input itself has an accessible name fallback.
		$inputs = $form->find( 'input[type=search], input[name=s]' );
		foreach ( $inputs as $input ) {
			if ( '' !== trim( (string) $input->getAttribute( 'aria-label' ) )
				|| '' !== trim( (string) $input->getAttribute( 'aria-labelledby' ) )
			) {
				continue;
			}
			$id = trim( (string) $input->getAttribute( 'id' ) );
			if ( '' !== $id && count( $form->find( 'label[for=' . $id . ']' ) ) > 0 ) {
				continue;
			}
			$input->setAttribute( 'aria-label', esc_attr__( 'Search', 'wp-ada-compliance-basic' ) );
		}
	}

	return $dom;
}

/**
 * 9. Add a single fixed skip link ("Skip to main content") in Basic.
 *    (Custom link text and multiple skip links are Pro features.)
 *
 * @param simple_html_dom $dom Parsed DOM.
 * @return simple_html_dom
 */
function wp_ada_compliance_basic_add_skip_link( $dom ) {
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_add_skip_link', 'false' ) ) {
		return $dom;
	}

	// Skip if a skip link already exists as the first anchor.
	$first_link = $dom->find( 'a', 0 );
	if ( $first_link ) {
		$first_text = strtolower( trim( (string) $first_link->plaintext ) );
		if ( false !== strpos( $first_text, 'skip to content' ) || false !== strpos( $first_text, 'skip to main content' ) ) {
			return $dom;
		}
	}

	$target_id = '';
	$selectors = array( 'main[id]', '[role=main][id]', '#main', '#maincontent', '#content', '#primary', '#inner-wrap' );
	foreach ( $selectors as $selector ) {
		$found = $dom->find( $selector );
		if ( 1 === count( $found ) ) {
			$candidate_id = trim( (string) $found[0]->getAttribute( 'id' ) );
			if ( '' !== $candidate_id ) {
				if ( '' === trim( (string) $found[0]->getAttribute( 'tabindex' ) ) ) {
					$found[0]->setAttribute( 'tabindex', '-1' );
				}
				$target_id = $candidate_id;
				break;
			}
		}
	}

	if ( '' === $target_id ) {
		return $dom;
	}

	$body = $dom->find( 'body', 0 );
	if ( ! is_null( $body ) ) {
		$skip_html       = '<a href="#' . esc_attr( $target_id ) . '" class="wp-ada-compliance-basic-skip-link">' . esc_html__( 'Skip to main content', 'wp-ada-compliance-basic' ) . '</a>';
		$body->innertext = $skip_html . $body->innertext;
	}

	return $dom;
}

/**
 * 10 & 11. Enqueue optional front-end CSS for skip link, focus outline, and link underline.
 */
function wp_ada_compliance_basic_filter_inline_styles() {
	if ( is_admin() ) {
		return;
	}

	$css = '';

	if ( 'true' === get_option( 'wp_ada_compliance_basic_add_skip_link', 'false' ) ) {
		$css .= '
.wp-ada-compliance-basic-skip-link {
	position: absolute;
	left: -9999px;
	top: 0;
	z-index: 100000;
	background: #0f172a;
	color: #ffffff;
	padding: 12px 18px;
	font-size: 16px;
	text-decoration: underline;
	border-radius: 0 0 6px 0;
}
.wp-ada-compliance-basic-skip-link:focus,
.wp-ada-compliance-basic-skip-link:focus-visible {
	position: fixed;
	left: 8px;
	top: 8px;
	outline: 3px solid #facc15;
	outline-offset: 2px;
}';
	}

	if ( 'true' === get_option( 'wp_ada_compliance_basic_force_link_underline', 'false' ) ) {
		$css .= '
:where(p, li, td, th, dd, blockquote, article, .entry-content) a:not(.btn):not(.button):not(.wp-block-button__link):not([role="button"]) {
	text-decoration: underline !important;
	text-underline-offset: 2px;
}';
	}

	if ( 'true' === get_option( 'wp_ada_compliance_basic_add_focus_outline', 'false' ) ) {
		$css .= '
a:focus-visible,
button:focus-visible,
input:focus-visible,
textarea:focus-visible,
select:focus-visible,
iframe:focus-visible,
details:focus-visible,
summary:focus-visible,
[tabindex]:not([tabindex="-1"]):focus-visible {
	outline: 2px solid #1d4ed8 !important;
	outline-offset: 2px !important;
}';
	}

	if ( '' !== $css ) {
		wp_add_inline_style( 'wp-ada-compliance-styles', $css );
	}
}
add_action( 'wp_enqueue_scripts', 'wp_ada_compliance_basic_filter_inline_styles', 20 );

/**
 * Force WordPress to display search.php when an empty search query is submitted.
 *
 * @param WP_Query $query Main query instance.
 */
function wp_ada_compliance_basic_handle_empty_search( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( 'true' !== get_option( 'wp_ada_compliance_basic_handle_empty_search', 'false' ) ) {
		return;
	}
	if ( isset( $_GET['s'] ) && '' === trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query->is_search = true;
		$query->is_home   = false;
		$query->set( 'post__in', array( 0 ) );
	}
}
add_action( 'pre_get_posts', 'wp_ada_compliance_basic_handle_empty_search' );
