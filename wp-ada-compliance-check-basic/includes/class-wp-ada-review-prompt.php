<?php
/**
 * Shared Review Prompt Module for WP ADA Compliance Basic & Pro.
 *
 * Manages a single shared option (`wp_ada_review_prompt_state`) so that
 * dismissing or snoozing the review prompt in Basic persists after upgrading
 * to Pro.
 *
 * @package WP_ADA_Compliance_Basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_ADA_Review_Prompt' ) ) {

	/**
	 * Lightweight, WCAG 2.2 AA accessible admin review prompt controller.
	 */
	class WP_ADA_Review_Prompt {

		/**
		 * Shared wp_options key used by both Basic and Pro.
		 */
		const OPTION_KEY = 'wp_ada_review_prompt_state';

		/**
		 * AJAX action name for snooze / dismiss updates.
		 */
		const AJAX_ACTION = 'wp_ada_review_prompt_action';

		/**
		 * Nonce action name.
		 */
		const NONCE_ACTION = 'wp_ada_review_prompt_nonce';

		/**
		 * Confirmed WordPress.org Basic repository review form URL.
		 */
		const REVIEW_URL = 'https://wordpress.org/support/plugin/wp-ada-compliance-check-basic/reviews/#new-post';

		/**
		 * Minimum days after install before showing the prompt.
		 */
		const INSTALL_BUFFER_DAYS = 3;

		/**
		 * Duration (in days) to snooze when "Maybe later" is clicked.
		 */
		const SNOOZE_DAYS = 14;

		/**
		 * Minimum baseline issues required for the percent_resolved trigger.
		 */
		const MIN_INITIAL_ISSUES = 3;

		/**
		 * Minimum percentage resolved required for the percent_resolved trigger.
		 */
		const MIN_PERCENT_RESOLVED = 50;

		/**
		 * Minimum absolute issues resolved required for the percent_resolved trigger.
		 */
		const MIN_ISSUES_RESOLVED = 3;

		/**
		 * Minimum clean scans required for the clean_site fallback trigger.
		 */
		const MIN_CLEAN_SCANS = 2;

		/**
		 * Minimum AI remediations required for the Pro ai_fixes trigger.
		 */
		const MIN_AI_FIXES = 5;

		/**
		 * Current plugin edition ('basic' or 'pro').
		 *
		 * @var string
		 */
		private static $edition = 'basic';

		/**
		 * Database table suffix (without $wpdb->prefix).
		 *
		 * @var string
		 */
		private static $table_suffix = 'wp_ada_compliance_basic';

		/**
		 * Translation text domain.
		 *
		 * @var string
		 */
		private static $text_domain = 'wp-ada-compliance-basic';

		/**
		 * Base URL to the plugin's includes directory (with trailing slash).
		 *
		 * @var string
		 */
		private static $asset_url = '';

		/**
		 * Base path to the plugin's includes directory (with trailing slash).
		 *
		 * @var string
		 */
		private static $asset_path = '';

		/**
		 * Guard to ensure hooks are registered only once.
		 *
		 * @var bool
		 */
		private static $initialized = false;

		/**
		 * Initialize the review prompt hooks and runtime configuration.
		 *
		 * @param array $config Configuration array (edition, table_suffix, text_domain, asset_url, asset_path).
		 * @return void
		 */
		public static function init( $config = array() ) {
			if ( isset( $config['edition'] ) && in_array( $config['edition'], array( 'basic', 'pro' ), true ) ) {
				self::$edition = $config['edition'];
			}
			if ( isset( $config['table_suffix'] ) && is_string( $config['table_suffix'] ) && '' !== $config['table_suffix'] ) {
				self::$table_suffix = sanitize_key( $config['table_suffix'] );
			}
			if ( isset( $config['text_domain'] ) && is_string( $config['text_domain'] ) && '' !== $config['text_domain'] ) {
				self::$text_domain = sanitize_key( $config['text_domain'] );
			}
			if ( isset( $config['asset_url'] ) && is_string( $config['asset_url'] ) ) {
				self::$asset_url = trailingslashit( $config['asset_url'] );
			}
			if ( isset( $config['asset_path'] ) && is_string( $config['asset_path'] ) ) {
				self::$asset_path = trailingslashit( $config['asset_path'] );
			}

			// Ensure installed_at is initialized on first run.
			self::get_state();

			if ( self::$initialized ) {
				return;
			}
			self::$initialized = true;

			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
			add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
			add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'handle_ajax_action' ) );
		}

		/**
		 * Ensure state option exists on plugin activation.
		 *
		 * @return void
		 */
		public static function on_activate() {
			self::get_state();
		}

		/**
		 * Return the default state structure.
		 *
		 * @return array
		 */
		public static function get_default_state() {
			return array(
				'installed_at'   => time(),
				'initial_issues' => 0,
				'ai_fixes_count' => 0,
				'clean_scans'    => 0,
				'status'         => 'pending',
				'snooze_until'   => 0,
				'trigger_reason' => '',
				'trigger_metric' => 0,
			);
		}

		/**
		 * Retrieve and normalize the shared review prompt state from wp_options.
		 *
		 * @return array
		 */
		public static function get_state() {
			$raw = get_option( self::OPTION_KEY, null );
			if ( ! is_array( $raw ) ) {
				$state = self::get_default_state();
				add_option( self::OPTION_KEY, $state, '', false );
				return $state;
			}

			$defaults = self::get_default_state();
			$state    = array(
				'installed_at'   => isset( $raw['installed_at'] ) ? absint( $raw['installed_at'] ) : $defaults['installed_at'],
				'initial_issues' => isset( $raw['initial_issues'] ) ? absint( $raw['initial_issues'] ) : 0,
				'ai_fixes_count' => isset( $raw['ai_fixes_count'] ) ? absint( $raw['ai_fixes_count'] ) : 0,
				'clean_scans'    => isset( $raw['clean_scans'] ) ? absint( $raw['clean_scans'] ) : 0,
				'status'         => isset( $raw['status'] ) && in_array( $raw['status'], array( 'pending', 'snoozed', 'dismissed' ), true ) ? $raw['status'] : 'pending',
				'snooze_until'   => isset( $raw['snooze_until'] ) ? absint( $raw['snooze_until'] ) : 0,
				'trigger_reason' => isset( $raw['trigger_reason'] ) && in_array( $raw['trigger_reason'], array( '', 'percent_resolved', 'ai_fixes', 'clean_site' ), true ) ? $raw['trigger_reason'] : '',
				'trigger_metric' => isset( $raw['trigger_metric'] ) ? absint( $raw['trigger_metric'] ) : 0,
			);

			if ( 0 === $state['installed_at'] ) {
				$state['installed_at'] = time();
				update_option( self::OPTION_KEY, $state, false );
			}

			return $state;
		}

		/**
		 * Persist the shared review prompt state.
		 *
		 * @param array $state Normalized state array.
		 * @return void
		 */
		private static function save_state( $state ) {
			update_option( self::OPTION_KEY, $state, false );
		}

		/**
		 * Count current open (non-ignored) accessibility issues in the plugin table.
		 *
		 * @return int
		 */
		public static function get_open_issues_count() {
			global $wpdb;

			$allowed_tables = array( 'wp_ada_compliance', 'wp_ada_compliance_basic' );
			if ( ! in_array( self::$table_suffix, $allowed_tables, true ) ) {
				return 0;
			}

			$table = $wpdb->prefix . self::$table_suffix;
			$count = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . $table . ' WHERE ignre = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					0
				)
			);

			return null === $count ? 0 : absint( $count );
		}

		/**
		 * Record a completed scan and evaluate baseline / resolution / clean-site triggers.
		 *
		 * @param int|null $current_open_issues Optional precomputed open issue count.
		 * @return void
		 */
		public static function record_scan_complete( $current_open_issues = null ) {
			$state = self::get_state();
			if ( 'dismissed' === $state['status'] ) {
				return;
			}

			if ( null === $current_open_issues ) {
				$current_open_issues = self::get_open_issues_count();
			} else {
				$current_open_issues = absint( $current_open_issues );
			}

			if ( 0 === $state['initial_issues'] ) {
				if ( $current_open_issues > 0 ) {
					$state['initial_issues'] = $current_open_issues;
				} else {
					$state['clean_scans']++;
				}
			}

			$state = self::evaluate_progress_triggers( $state, $current_open_issues );
			self::save_state( $state );
		}

		/**
		 * Re-evaluate resolution progress after a user resolves or ignores an issue.
		 *
		 * @param int|null $current_open_issues Optional precomputed open issue count.
		 * @return void
		 */
		public static function evaluate_after_issue_change( $current_open_issues = null ) {
			$state = self::get_state();
			if ( 'dismissed' === $state['status'] ) {
				return;
			}

			if ( null === $current_open_issues ) {
				$current_open_issues = self::get_open_issues_count();
			} else {
				$current_open_issues = absint( $current_open_issues );
			}

			$state = self::evaluate_progress_triggers( $state, $current_open_issues );
			self::save_state( $state );
		}

		/**
		 * Increment the cumulative AI remediation counter (Pro) and check trigger milestone.
		 *
		 * @param int $increment Number of AI fixes applied (default 1).
		 * @return void
		 */
		public static function record_ai_fix( $increment = 1 ) {
			$state = self::get_state();
			if ( 'dismissed' === $state['status'] ) {
				return;
			}

			$increment = max( 1, absint( $increment ) );
			$state['ai_fixes_count'] += $increment;

			if ( $state['ai_fixes_count'] >= self::MIN_AI_FIXES ) {
				$state['trigger_reason'] = 'ai_fixes';
				$state['trigger_metric'] = $state['ai_fixes_count'];
			}

			self::save_state( $state );
		}

		/**
		 * Calculate the percentage of scanned items that currently have open issues.
		 * Matches the dashboard.php formula: (items with open issues / total scanned items) * 100.
		 *
		 * @return float|null Percentage (0-100), or null if total scanned items cannot be determined.
		 */
		public static function get_site_issue_percent() {
			global $wpdb;

			$allowed_tables = array( 'wp_ada_compliance', 'wp_ada_compliance_basic' );
			if ( ! in_array( self::$table_suffix, $allowed_tables, true ) ) {
				return null;
			}

			$total_scanned = 0;
			if ( 'wp_ada_compliance_basic' === self::$table_suffix && function_exists( 'wp_ada_compliance_basic_count_total_scan_records' ) ) {
				$total_scanned = min( 50, absint( wp_ada_compliance_basic_count_total_scan_records() ) );
			} elseif ( 'wp_ada_compliance' === self::$table_suffix && function_exists( 'wp_ada_compliance_count_total_scan_records' ) ) {
				$total_scanned = absint( wp_ada_compliance_count_total_scan_records() );
			}

			if ( $total_scanned <= 0 ) {
				return null;
			}

			$table             = $wpdb->prefix . self::$table_suffix;
			$items_with_issues = (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(DISTINCT postid) FROM ' . $table . ' WHERE ignre = %d', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
					0
				)
			);

			return ( $items_with_issues / $total_scanned ) * 100;
		}

		/**
		 * Evaluate percent_resolved and clean_site trigger conditions against current state.
		 * Uses the dashboard.php site issue percentage: triggers only when < 10% of scanned items have open issues.
		 *
		 * @param array $state               Current review prompt state.
		 * @param int   $current_open_issues Current open issue count.
		 * @return array Updated state array.
		 */
		private static function evaluate_progress_triggers( $state, $current_open_issues ) {
			// Do not overwrite an active ai_fixes milestone with a fallback reason.
			if ( 'ai_fixes' === $state['trigger_reason'] && $state['ai_fixes_count'] >= self::MIN_AI_FIXES ) {
				return $state;
			}

			$initial  = absint( $state['initial_issues'] );
			$site_pct = self::get_site_issue_percent();

			if ( null !== $site_pct && $site_pct < 10 ) {
				if ( 0 === $current_open_issues && 0 === $initial && $state['clean_scans'] >= self::MIN_CLEAN_SCANS ) {
					$state['trigger_reason'] = 'clean_site';
					$state['trigger_metric'] = $state['clean_scans'];
				} else {
					$state['trigger_reason'] = 'percent_resolved';
					$state['trigger_metric'] = (int) max( 1, min( 100, round( 100 - $site_pct ) ) );
				}
			} elseif ( null !== $site_pct && $site_pct >= 10 && 'percent_resolved' === $state['trigger_reason'] ) {
				$state['trigger_reason'] = '';
				$state['trigger_metric'] = 0;
			} elseif ( 0 === $initial && $state['clean_scans'] >= self::MIN_CLEAN_SCANS ) {
				$state['trigger_reason'] = 'clean_site';
				$state['trigger_metric'] = $state['clean_scans'];
			}

			return $state;
		}

		/**
		 * Determine whether the current admin request is a WP ADA Compliance screen.
		 *
		 * Never renders on the global WordPress dashboard or inside thickbox iframes.
		 *
		 * @return bool
		 */
		public static function is_plugin_admin_screen() {
			if ( ! is_admin() || wp_doing_ajax() ) {
				return false;
			}

			// Do not render inside report/thickbox iframes.
			if ( isset( $_GET['iframe'] ) || isset( $_GET['TB_iframe'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return false;
			}

			$allowed_slugs = array(
				'ada_compliance/compliancereport.php',
				'ada_compliance/compliancereferencereport.php',
				'ada_compliance/links.php',
				'wp-ada-compliance-admin',
				'ada_compliance/compliancereportbasic.php',
				'ada_compliance/compliancereferencereportbasic.php',
				'wp-ada-compliance-basic-admin',
			);

			if ( isset( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$page = sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( in_array( $page, $allowed_slugs, true ) ) {
					return true;
				}
			}

			if ( function_exists( 'get_current_screen' ) ) {
				$screen = get_current_screen();
				if ( $screen && isset( $screen->id ) ) {
					foreach ( $allowed_slugs as $slug ) {
						if ( false !== strpos( $screen->id, $slug ) ) {
							return true;
						}
					}
				}
			}

			return false;
		}

		/**
		 * Determine whether the review prompt should be displayed right now.
		 *
		 * @param array|null $state Optional state override.
		 * @return bool
		 */
		public static function should_display( $state = null ) {
			if ( ! current_user_can( 'edit_pages' ) ) {
				return false;
			}

			if ( ! self::is_plugin_admin_screen() ) {
				return false;
			}

			if ( null === $state ) {
				$state = self::get_state();
			}

			// Guardrail 1: permanently dismissed.
			if ( 'dismissed' === $state['status'] ) {
				return false;
			}

			// Guardrail 2: currently snoozed.
			if ( 'snoozed' === $state['status'] && time() < $state['snooze_until'] ) {
				return false;
			}

			// Guardrail 3: 3-day install buffer.
			if ( ( time() - $state['installed_at'] ) < ( self::INSTALL_BUFFER_DAYS * DAY_IN_SECONDS ) ) {
				return false;
			}

			// Guardrail 4: must have a qualified trigger reason.
			if ( empty( $state['trigger_reason'] ) || $state['trigger_metric'] <= 0 ) {
				return false;
			}

			// Guardrail 5: for percent_resolved, re-check live dashboard percentage (< 10% of scanned items with issues).
			if ( 'percent_resolved' === $state['trigger_reason'] ) {
				$site_pct = self::get_site_issue_percent();
				if ( null === $site_pct || $site_pct >= 10 ) {
					return false;
				}
			}

			return true;
		}

		/**
		 * Enqueue the lightweight review prompt stylesheet and script on eligible screens.
		 *
		 * @return void
		 */
		public static function enqueue_assets() {
			if ( ! self::should_display() ) {
				return;
			}

			$css_file = self::$asset_path . 'review-prompt.css';
			$js_file  = self::$asset_path . 'review-prompt.js';
			$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : '1.0.0';
			$js_ver   = file_exists( $js_file ) ? (string) filemtime( $js_file ) : '1.0.0';

			wp_enqueue_style(
				'wp-ada-review-prompt',
				self::$asset_url . 'review-prompt.css',
				array(),
				$css_ver
			);

			wp_enqueue_script(
				'wp-ada-review-prompt',
				self::$asset_url . 'review-prompt.js',
				array(),
				$js_ver,
				true
			);

			wp_localize_script(
				'wp-ada-review-prompt',
				'wpAdaReviewPrompt',
				array(
					'ajaxUrl'         => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
					'action'          => self::AJAX_ACTION,
					'nonce'           => wp_create_nonce( self::NONCE_ACTION ),
					'snoozedMessage'  => self::translate( 'Review reminder snoozed for 14 days.' ),
					'dismissMessage'  => self::translate( 'Review prompt dismissed.' ),
					'errorMessage'    => self::translate( 'Could not save your preference. Please try again.' ),
				)
			);
		}

		/**
		 * Build the dynamic success-moment copy based on trigger reason and metric.
		 *
		 * @param array $state Review prompt state.
		 * @return string
		 */
		private static function get_message( $state ) {
			$metric = absint( $state['trigger_metric'] );

			if ( 'ai_fixes' === $state['trigger_reason'] ) {
				/* translators: %d: number of accessibility issues resolved with AI */
				return sprintf( self::translate( 'Awesome work! WP ADA Compliance just helped you resolve %d accessibility issues with AI 🎉' ), $metric );
			}

			if ( 'percent_resolved' === $state['trigger_reason'] ) {
				/* translators: %d: percentage of accessibility issues resolved */
				return sprintf( self::translate( "Awesome work! You've resolved %d%% of the accessibility issues found on your site 🎉" ), $metric );
			}

			if ( 'clean_site' === $state['trigger_reason'] ) {
				/* translators: %d: number of clean scans with zero issues */
				return sprintf( self::translate( 'Your site passed %d accessibility scans with 0 issues found! 🎉' ), $metric );
			}

			return '';
		}

		/**
		 * Translate a string using the active plugin's text domain.
		 *
		 * @param string $text Source string.
		 * @return string
		 */
		private static function translate( $text ) {
			if ( 'wp-ada-compliance-basic' === self::$text_domain ) {
				return __( $text, 'wp-ada-compliance-basic' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			}
			return __( $text, 'wp-ada-compliance' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		}

		/**
		 * Render the accessible review prompt notice on eligible plugin admin screens.
		 *
		 * @return void
		 */
		public static function render_notice() {
			$state = self::get_state();
			if ( ! self::should_display( $state ) ) {
				return;
			}

			$message = self::get_message( $state );
			if ( '' === $message ) {
				return;
			}
			?>
			<div id="wp-ada-review-prompt" class="wp-ada-review-prompt printhidden" role="region" aria-label="<?php echo esc_attr( self::translate( 'WP ADA Compliance review request' ) ); ?>">
				<div class="wp-ada-review-prompt__body">
					<p class="wp-ada-review-prompt__message"><?php echo esc_html( $message ); ?></p>
					<p class="wp-ada-review-prompt__subtext"><?php echo esc_html( self::translate( 'If WP ADA Compliance is helping your team, would you take 30 seconds to share a quick review on WordPress.org?' ) ); ?></p>
					<div class="wp-ada-review-prompt__actions">
						<a href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer" class="wp-ada-review-prompt__btn wp-ada-review-prompt__btn--primary" data-wp-ada-review-action="dismiss" data-wp-ada-review-keep-open="1">
							<?php echo esc_html( self::translate( 'Leave a review' ) ); ?>
							<span class="screen-reader-text"> <?php echo esc_html( self::translate( '(opens in a new tab)' ) ); ?></span>
						</a>
						<button type="button" class="wp-ada-review-prompt__btn wp-ada-review-prompt__btn--secondary" data-wp-ada-review-action="snooze">
							<?php echo esc_html( self::translate( 'Maybe later' ) ); ?>
						</button>
						<button type="button" class="wp-ada-review-prompt__btn wp-ada-review-prompt__btn--link" data-wp-ada-review-action="dismiss">
							<?php echo esc_html( self::translate( 'Already did' ) ); ?>
						</button>
					</div>
				</div>
				<button type="button" class="wp-ada-review-prompt__close" data-wp-ada-review-action="dismiss" aria-label="<?php echo esc_attr( self::translate( 'Dismiss review prompt permanently' ) ); ?>">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div id="wp-ada-review-prompt-status" class="screen-reader-text" role="status" aria-live="polite"></div>
			<?php
		}

		/**
		 * Handle AJAX snooze and dismiss actions securely via POST.
		 *
		 * @return void
		 */
		public static function handle_ajax_action() {
			$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
			if ( 'POST' !== $request_method ) {
				wp_send_json_error( array( 'message' => self::translate( 'Method not allowed.' ) ), 405 );
			}

			check_ajax_referer( self::NONCE_ACTION, 'nonce' );

			if ( ! current_user_can( 'edit_pages' ) ) {
				wp_send_json_error( array( 'message' => self::translate( 'Insufficient permissions.' ) ), 403 );
			}

			$prompt_action = isset( $_POST['prompt_action'] ) ? sanitize_key( wp_unslash( $_POST['prompt_action'] ) ) : '';
			if ( ! in_array( $prompt_action, array( 'snooze', 'dismiss' ), true ) ) {
				wp_send_json_error( array( 'message' => self::translate( 'Invalid action.' ) ), 400 );
			}

			$state = self::get_state();

			if ( 'snooze' === $prompt_action ) {
				$state['status']       = 'snoozed';
				$state['snooze_until'] = time() + ( self::SNOOZE_DAYS * DAY_IN_SECONDS );
			} else {
				$state['status']       = 'dismissed';
				$state['snooze_until'] = 0;
			}

			self::save_state( $state );

			wp_send_json_success(
				array(
					'status'       => $state['status'],
					'snooze_until' => $state['snooze_until'],
				)
			);
		}
	}
}
