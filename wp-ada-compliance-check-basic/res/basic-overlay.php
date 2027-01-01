<?php
/**
 * Lightweight read-only front-end accessibility overlay for WP ADA Compliance Check Basic.
 * Only loads for logged-in users who can edit the current post/page.
 *
 * @package wp-ada-compliance-basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine if the Basic front-end overlay should load on the current request.
 *
 * @return int Post ID if eligible, 0 otherwise.
 */
function wp_ada_compliance_basic_overlay_post_id() {
	if ( is_admin() || ! is_singular() || ! is_user_logged_in() ) {
		return 0;
	}
	$post_id = get_queried_object_id();
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		return 0;
	}
	$post_type  = get_post_type( $post_id );
	$post_types = get_option( 'wp_ada_compliance_basic_posttypes', array( 'page', 'post' ) );
	if ( ! is_array( $post_types ) || ! in_array( $post_type, $post_types, true ) ) {
		return 0;
	}
	return absint( $post_id );
}

/**
 * Render the compact toggle button and docked read-only overlay drawer in wp_footer.
 */
add_action(
	'wp_footer',
	function () {
		$post_id = wp_ada_compliance_basic_overlay_post_id();
		if ( ! $post_id ) {
			return;
		}

		$rest_url = esc_url_raw( rest_url( 'wp_ada_compliance_basic/v1/editorerrors/' . $post_id ) );
		$nonce    = wp_create_nonce( 'wp_rest' );
		$edit_url = get_edit_post_link( $post_id, 'raw' );
		?>
		<style id="wp-ada-basic-overlay-styles">
			#wp-ada-basic-overlay-toggle {
				position: fixed;
				bottom: 20px;
				right: 20px;
				z-index: 999990;
				display: inline-flex;
				align-items: center;
				gap: 8px;
				min-height: 40px;
				padding: 8px 14px;
				border: 1px solid rgba(255, 255, 255, 0.14);
				border-radius: 999px;
				background: #0f172a;
				color: #ffffff;
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
				font-size: 13px;
				font-weight: 600;
				line-height: 1;
				cursor: pointer;
				box-shadow: 0 6px 18px rgba(15, 23, 42, 0.24);
				transition: background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
			}
			#wp-ada-basic-overlay-toggle:hover {
				background: #1e293b;
				transform: translateY(-1px);
				box-shadow: 0 8px 22px rgba(15, 23, 42, 0.3);
			}
			#wp-ada-basic-overlay-toggle svg {
				flex-shrink: 0;
				display: block;
			}
			.wp-ada-basic-ov-badge {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				min-width: 20px;
				height: 20px;
				padding: 0 6px;
				border-radius: 999px;
				background: #005700;
				color: #ffffff;
				font-size: 11px;
				font-weight: 700;
				line-height: 1;
			}
			.wp-ada-basic-ov-badge[hidden] {
				display: none !important;
			}
			.wp-ada-basic-ov-badge.has-errors {
				background: #9b1c1c;
			}
			.wp-ada-basic-ov-badge.has-suggested {
				background: #1e429f;
			}
			#wp-ada-basic-overlay-toggle:focus-visible,
			#wp-ada-basic-overlay-drawer button:focus-visible,
			#wp-ada-basic-overlay-drawer a:focus-visible {
				outline: 2px solid #1d4ed8;
				outline-offset: 2px;
			}
			#wp-ada-basic-overlay-drawer {
				position: fixed;
				top: 0;
				right: 0;
				bottom: 0;
				width: 360px;
				max-width: 100vw;
				z-index: 999995;
				background: #ffffff;
				border-left: 2px solid #cbd5e1;
				box-shadow: -4px 0 16px rgba(15, 23, 42, 0.14);
				display: none;
				flex-direction: column;
				font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
				color: #0f172a;
				font-size: 13px;
				line-height: 1.4;
			}
			body.admin-bar #wp-ada-basic-overlay-drawer {
				top: 32px;
			}
			#wp-ada-basic-overlay-drawer.is-open {
				display: flex;
			}
			.wp-ada-basic-ov-header {
				display: flex;
				align-items: center;
				justify-content: space-between;
				padding: 10px 12px;
				border-bottom: 1px solid #e2e8f0;
				background: #ffffff;
			}
			.wp-ada-basic-ov-header h2 {
				margin: 0;
				font-size: 15px;
				font-weight: 700;
				color: #0f172a;
			}
			.wp-ada-basic-ov-close {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				width: 32px;
				height: 32px;
				padding: 0;
				line-height: 1;
				border: 1px solid #cbd5e1;
				border-radius: 6px;
				background: #ffffff;
				color: #0f172a;
				font-size: 20px;
				font-weight: 600;
				cursor: pointer;
			}
			.wp-ada-basic-ov-close:hover {
				background: #1e293b !important;
				color: #ffffff !important;
				border-color: #0f172a !important;
			}
			.wp-ada-basic-ov-body {
				flex: 1;
				overflow-y: auto;
				padding: 12px;
			}
			.wp-ada-basic-ov-grid {
				display: grid;
				grid-template-columns: repeat(2, 1fr);
				gap: 8px;
				margin-bottom: 10px;
			}
			.wp-ada-basic-ov-stat {
				display: flex;
				flex-direction: column;
				align-items: center;
				padding: 8px 6px;
				border: 1px solid #cbd5e1;
				border-radius: 6px;
				background: #f8fafc;
				font-size: 12px;
				font-weight: 600;
			}
			.wp-ada-basic-ov-stat strong {
				font-size: 20px;
				line-height: 1.2;
			}
			.wp-ada-basic-ov-stat-error {
				border-top: 3px solid #9b1c1c;
			}
			.wp-ada-basic-ov-stat-suggested {
				border-top: 3px solid #1e429f;
			}
			.wp-ada-basic-ov-filters {
				display: flex;
				gap: 6px;
				flex-wrap: wrap;
				margin-bottom: 10px;
			}
			.wp-ada-basic-ov-filter {
				min-height: 28px;
				padding: 4px 10px;
				border: 1px solid #64748b;
				border-radius: 5px;
				background: #ffffff;
				color: #0f172a;
				font-size: 12px;
				font-weight: 600;
				cursor: pointer;
			}
			.wp-ada-basic-ov-filter[aria-pressed="true"] {
				background: #0f172a;
				border-color: #0f172a;
				color: #ffffff;
			}
			.wp-ada-basic-ov-list {
				list-style: none;
				margin: 0;
				padding: 0;
				display: flex;
				flex-direction: column;
				gap: 8px;
			}
			.wp-ada-basic-ov-card {
				padding: 9px 10px;
				border: 1px solid #cbd5e1;
				border-left: 4px solid #9b1c1c;
				border-radius: 4px;
				background: #ffffff;
			}
			.wp-ada-basic-ov-card.is-suggested {
				border-left-color: #1e429f;
			}
			.wp-ada-basic-ov-pill {
				display: inline-block;
				padding: 2px 6px;
				border-radius: 3px;
				background: #9b1c1c;
				color: #ffffff;
				font-size: 11px;
				font-weight: 600;
				margin-bottom: 4px;
			}
			.wp-ada-basic-ov-card.is-suggested .wp-ada-basic-ov-pill {
				background: #1e429f;
			}
			.wp-ada-basic-ov-title {
				margin: 0 0 6px;
				font-size: 12.5px;
				font-weight: 600;
				color: #0f172a;
			}
			.wp-ada-basic-ov-actions {
				display: flex;
				flex-wrap: wrap;
				gap: 6px;
				align-items: center;
			}
			.wp-ada-basic-ov-btn,
			.wp-ada-basic-ov-link {
				min-height: 26px;
				padding: 3px 8px;
				border-radius: 4px;
				font-size: 11.5px;
				font-weight: 600;
				cursor: pointer;
				text-decoration: none;
				display: inline-flex;
				align-items: center;
			}
			.wp-ada-basic-ov-btn {
				border: 1px solid #64748b;
				background: #f1f5f9;
				color: #0f172a;
			}
			.wp-ada-basic-ov-btn:hover {
				background: #1e293b;
				color: #ffffff;
			}
			.wp-ada-basic-ov-link {
				border: 1px solid #1d4ed8;
				background: #eff6ff;
				color: #1e40af;
			}
			.wp-ada-basic-ov-link:hover {
				background: #1d4ed8;
				color: #ffffff;
			}
			.wp-ada-basic-ov-footer {
				padding: 10px 12px;
				border-top: 1px solid #e2e8f0;
				background: #f8fafc;
				font-size: 12px;
			}
			.wp-ada-basic-ov-highlight {
				outline: 3px solid #9b1c1c !important;
				outline-offset: 3px !important;
			}
			.wp-ada-basic-ov-highlight.is-suggested {
				outline-color: #1e429f !important;
			}
			.wp-ada-basic-ov-sr {
				position: absolute;
				width: 1px;
				height: 1px;
				overflow: hidden;
				clip: rect(0, 0, 0, 0);
				white-space: nowrap;
			}
		</style>
		<button type="button" id="wp-ada-basic-overlay-toggle" aria-expanded="false" aria-controls="wp-ada-basic-overlay-drawer">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<circle cx="12" cy="12" r="10"></circle>
				<circle cx="12" cy="7.5" r="1.2" fill="currentColor" stroke="none"></circle>
				<path d="M8 10.5h8"></path>
				<path d="M12 10.5v4"></path>
				<path d="M9.5 17.5L12 14.5l2.5 3"></path>
			</svg>
			<span class="wp-ada-basic-ov-toggle-label"><?php esc_html_e( 'ADA Check', 'wp-ada-compliance-basic' ); ?></span>
			<span class="wp-ada-basic-ov-badge" id="wp-ada-basic-ov-badge" hidden="hidden"></span>
		</button>
		<aside id="wp-ada-basic-overlay-drawer" role="region" aria-label="<?php esc_attr_e( 'Accessibility Report', 'wp-ada-compliance-basic' ); ?>">
			<div class="wp-ada-basic-ov-header">
				<h2><?php esc_html_e( 'Accessibility Report', 'wp-ada-compliance-basic' ); ?></h2>
				<button type="button" class="wp-ada-basic-ov-close" aria-label="<?php esc_attr_e( 'Close accessibility report', 'wp-ada-compliance-basic' ); ?>">×</button>
			</div>
			<div id="wp-ada-basic-ov-live" class="wp-ada-basic-ov-sr" role="status" aria-live="polite"></div>
			<div class="wp-ada-basic-ov-body" id="wp-ada-basic-ov-body">
				<p><?php esc_html_e( 'Loading issues…', 'wp-ada-compliance-basic' ); ?></p>
			</div>
			<div class="wp-ada-basic-ov-footer" id="wp-ada-basic-ov-footer"></div>
		</aside>
		<script>
		(function() {
			var restUrl = <?php echo wp_json_encode( $rest_url ); ?>;
			var nonce = <?php echo wp_json_encode( $nonce ); ?>;
			var editUrl = <?php echo $edit_url ? wp_json_encode( esc_url_raw( $edit_url ) ) : '""'; ?>;
			var loaded = false;
			var state = { errors: [], counts: { total: 0, error: 0, suggested: 0 }, reportUrl: '', filter: 'all' };

			var toggleBtn = document.getElementById('wp-ada-basic-overlay-toggle');
			var drawer = document.getElementById('wp-ada-basic-overlay-drawer');
			var closeBtn = drawer ? drawer.querySelector('.wp-ada-basic-ov-close') : null;
			var bodyEl = document.getElementById('wp-ada-basic-ov-body');
			var footerEl = document.getElementById('wp-ada-basic-ov-footer');
			var liveEl = document.getElementById('wp-ada-basic-ov-live');

			if (!toggleBtn || !drawer || !bodyEl) {
				return;
			}

			function make(tag, attrs, text) {
				var n = document.createElement(tag);
				if (attrs) {
					Object.keys(attrs).forEach(function(k) {
						if (k === 'className') { n.className = attrs[k]; }
						else { n.setAttribute(k, attrs[k]); }
					});
				}
				if (text !== undefined && text !== null) {
					n.textContent = text;
				}
				return n;
			}

			function findElementForError(err) {
				if (!err || !err.object || err.is_theme) { return null; }
				try {
					var doc = new window.DOMParser().parseFromString('<div>' + err.object + '</div>', 'text/html');
					var node = doc.body.firstChild ? doc.body.firstChild.firstElementChild : null;
					if (node) {
						var id = node.getAttribute('id');
						if (id) {
							var byId = document.getElementById(id);
							if (byId && !drawer.contains(byId)) { return byId; }
						}
						var src = node.getAttribute('src');
						if (src) {
							var bySrc = document.querySelector('[src*="' + src.split('?')[0].split('/').pop().replace(/"/g, '') + '"]');
							if (bySrc && !drawer.contains(bySrc)) { return bySrc; }
						}
						var href = node.getAttribute('href');
						if (href && href !== '#') {
							var byHref = document.querySelector('a[href="' + href.replace(/"/g, '') + '"]');
							if (byHref && !drawer.contains(byHref)) { return byHref; }
						}
					}
					var snippetText = (doc.body.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
					if (snippetText.length >= 4) {
						var candidates = document.querySelectorAll('a,button,h1,h2,h3,h4,h5,h6,p,li,label,th,td');
						for (var i = 0; i < candidates.length; i++) {
							var el = candidates[i];
							if (drawer.contains(el)) { continue; }
							var t = (el.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
							if (t && t.indexOf(snippetText.substring(0, 60)) !== -1) {
								return el;
							}
						}
					}
				} catch (e) {}
				return null;
			}

			function highlightElement(err) {
				document.querySelectorAll('.wp-ada-basic-ov-highlight').forEach(function(n) {
					n.classList.remove('wp-ada-basic-ov-highlight', 'is-suggested');
				});
				var target = findElementForError(err);
				if (target) {
					target.classList.add('wp-ada-basic-ov-highlight');
					if (err.severity === 'suggested') {
						target.classList.add('is-suggested');
					}
					target.scrollIntoView({ behavior: 'smooth', block: 'center' });
					if (liveEl) { liveEl.textContent = <?php echo wp_json_encode( __( 'Located element on page.', 'wp-ada-compliance-basic' ) ); ?>; }
				} else if (liveEl) {
					liveEl.textContent = <?php echo wp_json_encode( __( 'Element not found on this page.', 'wp-ada-compliance-basic' ) ); ?>;
				}
			}

			function render() {
				bodyEl.textContent = '';

				var grid = make('div', { className: 'wp-ada-basic-ov-grid' });
				var errStat = make('div', { className: 'wp-ada-basic-ov-stat wp-ada-basic-ov-stat-error' });
				errStat.appendChild(make('strong', null, String(state.counts.error || 0)));
				errStat.appendChild(make('span', null, '✕ ' + <?php echo wp_json_encode( __( 'Errors', 'wp-ada-compliance-basic' ) ); ?>));
				var sugStat = make('div', { className: 'wp-ada-basic-ov-stat wp-ada-basic-ov-stat-suggested' });
				sugStat.appendChild(make('strong', null, String(state.counts.suggested || 0)));
				sugStat.appendChild(make('span', null, 'ℹ ' + <?php echo wp_json_encode( __( 'Suggested Improvements', 'wp-ada-compliance-basic' ) ); ?>));
				grid.appendChild(errStat);
				grid.appendChild(sugStat);
				bodyEl.appendChild(grid);

				var filters = make('div', { className: 'wp-ada-basic-ov-filters', role: 'group', 'aria-label': <?php echo wp_json_encode( __( 'Filter issues', 'wp-ada-compliance-basic' ) ); ?> });
				[
					{ key: 'all', label: <?php echo wp_json_encode( __( 'All', 'wp-ada-compliance-basic' ) ); ?> },
					{ key: 'error', label: <?php echo wp_json_encode( __( 'Errors', 'wp-ada-compliance-basic' ) ); ?> },
					{ key: 'suggested', label: <?php echo wp_json_encode( __( 'Suggested Improvements', 'wp-ada-compliance-basic' ) ); ?> }
				].forEach(function(f) {
					var b = make('button', {
						type: 'button',
						className: 'wp-ada-basic-ov-filter',
						'aria-pressed': state.filter === f.key ? 'true' : 'false'
					}, f.label);
					b.addEventListener('click', function() {
						state.filter = f.key;
						render();
					});
					filters.appendChild(b);
				});
				bodyEl.appendChild(filters);

				var items = state.errors.filter(function(err) {
					if (state.filter === 'all') { return true; }
					return err.severity === state.filter;
				});

				if (!items.length) {
					bodyEl.appendChild(make('p', null, <?php echo wp_json_encode( __( 'No matching issues found for this page.', 'wp-ada-compliance-basic' ) ); ?>));
				} else {
					var list = make('ul', { className: 'wp-ada-basic-ov-list' });
					items.forEach(function(err) {
						var isSug = err.severity === 'suggested';
						var card = make('li', { className: 'wp-ada-basic-ov-card' + (isSug ? ' is-suggested' : '') });
						card.appendChild(make('span', { className: 'wp-ada-basic-ov-pill' }, isSug ? 'ℹ ' + <?php echo wp_json_encode( __( 'Suggested Improvement', 'wp-ada-compliance-basic' ) ); ?> : '✕ ' + <?php echo wp_json_encode( __( 'Error', 'wp-ada-compliance-basic' ) ); ?>));
						card.appendChild(make('p', { className: 'wp-ada-basic-ov-title' }, err.title || ''));
						var actions = make('div', { className: 'wp-ada-basic-ov-actions' });
						if (!err.is_theme) {
							var locBtn = make('button', { type: 'button', className: 'wp-ada-basic-ov-btn' }, <?php echo wp_json_encode( __( 'Locate', 'wp-ada-compliance-basic' ) ); ?>);
							locBtn.addEventListener('click', function() { highlightElement(err); });
							actions.appendChild(locBtn);
						}
						if (editUrl) {
							var sep = editUrl.indexOf('?') !== -1 ? '&' : '?';
							var editLink = make('a', {
								className: 'wp-ada-basic-ov-link',
								href: editUrl + sep + 'wpada_error_id=' + encodeURIComponent(err.id),
								target: '_blank',
								rel: 'noopener noreferrer'
							}, <?php echo wp_json_encode( __( 'Edit in WP', 'wp-ada-compliance-basic' ) ); ?>);
							actions.appendChild(editLink);
						}
						card.appendChild(actions);
						list.appendChild(card);
					});
					bodyEl.appendChild(list);
				}

				if (footerEl) {
					footerEl.textContent = '';
					if (state.reportUrl) {
						footerEl.appendChild(make('a', {
							href: state.reportUrl,
							target: '_blank',
							rel: 'noopener noreferrer',
							className: 'wp-ada-basic-ov-link'
						}, <?php echo wp_json_encode( __( 'Open full report', 'wp-ada-compliance-basic' ) ); ?>));
					}
					var upg = make('p', { style: 'margin:8px 0 0;font-size:11.5px;line-height:1.4;color:#334155;' });
					upg.appendChild(make('strong', null, <?php echo wp_json_encode( __( 'Pro:', 'wp-ada-compliance-basic' ) ); ?> + ' '));
					upg.appendChild(document.createTextNode(<?php echo wp_json_encode( __( 'Adds live dynamic scanning, code viewer, contrast/structure/ARIA markers, Ask AI fixes, ignore controls, and unlimited full-site scans. ', 'wp-ada-compliance-basic' ) ); ?>));
					upg.appendChild(make('a', {
						href: 'https://www.wpadacompliance.com/',
						target: '_blank',
						rel: 'noopener noreferrer',
						style: 'color:#1d4ed8;font-weight:600;'
					}, <?php echo wp_json_encode( __( 'Learn more', 'wp-ada-compliance-basic' ) ); ?>));
					footerEl.appendChild(upg);
				}
			}

			function loadIssues() {
				if (loaded) { return; }
				loaded = true;
				var sep = restUrl.indexOf('?') !== -1 ? '&' : '?';
				window.fetch(restUrl + sep + '_wpnonce=' + encodeURIComponent(nonce), {
					credentials: 'same-origin',
					headers: { 'X-WP-Nonce': nonce, Accept: 'application/json' }
				})
					.then(function(r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
					.then(function(data) {
						state.errors = Array.isArray(data.errors) ? data.errors : [];
						state.counts = data.counts || { total: 0, error: 0, suggested: 0 };
						state.reportUrl = data.report_url || '';
						var badgeEl = document.getElementById('wp-ada-basic-ov-badge');
						if (badgeEl) {
							var errCnt = Number(state.counts.error || 0);
							var sugCnt = Number(state.counts.suggested || 0);
							var totalCnt = Number(state.counts.total || 0);
							badgeEl.classList.remove('has-errors', 'has-suggested');
							if (errCnt > 0) {
								badgeEl.classList.add('has-errors');
								badgeEl.textContent = String(totalCnt);
							} else if (sugCnt > 0) {
								badgeEl.classList.add('has-suggested');
								badgeEl.textContent = String(totalCnt);
							} else {
								badgeEl.textContent = '0';
							}
							badgeEl.hidden = false;
						}
						render();
					})
					.catch(function() {
						bodyEl.textContent = <?php echo wp_json_encode( __( 'Could not load accessibility issues.', 'wp-ada-compliance-basic' ) ); ?>;
					});
			}

			toggleBtn.addEventListener('click', function() {
				var open = drawer.classList.toggle('is-open');
				toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
				if (open) { loadIssues(); if (closeBtn) { closeBtn.focus(); } }
			});

			if (closeBtn) {
				closeBtn.addEventListener('click', function() {
					drawer.classList.remove('is-open');
					toggleBtn.setAttribute('aria-expanded', 'false');
					toggleBtn.focus();
				});
			}

			document.addEventListener('keydown', function(e) {
				if (e.key === 'Escape' && drawer.classList.contains('is-open')) {
					drawer.classList.remove('is-open');
					toggleBtn.setAttribute('aria-expanded', 'false');
					toggleBtn.focus();
				}
			});

			// Pre-load counts on page load so the badge shows the accurate color and count immediately.
			loadIssues();
		})();
		</script>
		<?php
	},
	99
);
