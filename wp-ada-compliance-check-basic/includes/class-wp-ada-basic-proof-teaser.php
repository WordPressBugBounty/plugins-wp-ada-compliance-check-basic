<?php
/**
 * Proof of Compliance & Audit Trail Teaser Page (Basic Edition).
 *
 * @package WP_ADA_Compliance_Basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_ADA_Basic_Proof_Teaser' ) ) {

	/**
	 * Renders a clean, WCAG 2.2 AA Pro upgrade preview for Proof of Compliance.
	 */
	class WP_ADA_Basic_Proof_Teaser {

		/**
		 * Admin submenu slug.
		 */
		const PAGE_SLUG = 'ada_compliance/audit-trail-preview.php';

		/**
		 * Register submenu page.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		}

		/**
		 * Add Audit Trail (Pro) submenu link under Web Accessibility Basic.
		 *
		 * @return void
		 */
		public static function register_menu() {
			if ( ! current_user_can( 'edit_pages' ) ) {
				return;
			}
			add_submenu_page(
				'ada_compliance/compliancereportbasic.php',
				__( 'Audit Trail & Proof (Pro)', 'wp-ada-compliance-basic' ),
				__( 'Audit Trail & Proof', 'wp-ada-compliance-basic' ),
				'edit_pages',
				self::PAGE_SLUG,
				array( __CLASS__, 'render_page' )
			);
		}

		/**
		 * Render the teaser card.
		 *
		 * @return void
		 */
		public static function render_page() {
			if ( ! current_user_can( 'edit_pages' ) ) {
				wp_die( esc_html__( 'Insufficient permissions.', 'wp-ada-compliance-basic' ) );
			}
			?>
			<div class="wrap" style="max-width:960px; margin:20px 20px 32px 2px; color:#1d2327;">
				<h1 style="margin:0 0 8px; font-size:24px; line-height:1.3;"><?php esc_html_e( 'Audit Trail & Proof of Compliance', 'wp-ada-compliance-basic' ); ?></h1>
				<p style="margin:0 0 20px; font-size:14px; color:#334155;">
					<?php esc_html_e( 'Need documentation you can hand to a client or legal team? Upgrade to WP ADA Compliance Check Pro to unlock persistent, timestamped compliance history.', 'wp-ada-compliance-basic' ); ?>
				</p>

				<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 2px 6px rgba(15,23,42,0.05); overflow:hidden;">
					<div style="padding:14px 20px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; gap:12px;">
						<h2 style="margin:0; font-size:16px; color:#1d2327;"><?php esc_html_e( 'Included in WP ADA Compliance Check Pro', 'wp-ada-compliance-basic' ); ?></h2>
						<span style="display:inline-block; padding:2px 10px; border-radius:999px; background:#1d5c8f; color:#ffffff; font-size:11px; font-weight:700; letter-spacing:0.04em;"><?php esc_html_e( 'PRO', 'wp-ada-compliance-basic' ); ?></span>
					</div>
					<div style="padding:20px;">
						<ul style="margin:0 0 20px; padding-left:20px; font-size:14px; line-height:1.8; color:#1e293b;">
							<li><strong><?php esc_html_e( 'Timestamped Audit Log:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Tracks every scan (including per-type breakdown, Content Filters status &amp; scan time), ignored issue, restored item, AI code fix, AI alt-text generation, and PDF remediation in your site\'s local timezone.', 'wp-ada-compliance-basic' ); ?></li>
							<li><strong><?php esc_html_e( 'Full Scan History &amp; Compliance Score Trend:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Saves each scan\'s exact scope and settings with scope-matched progress deltas (↓ fewer / ↑ more), a 1-click "Use this scope again" button, an accessible score tooltip, and a visual trend chart.', 'wp-ada-compliance-basic' ); ?></li>
							<li><strong><?php esc_html_e( 'Target Standard &amp; Justified Ignores Governance:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Clearly displays your active WCAG standard with a direct link to Settings → Rules, and optionally requires written justification whenever a team member ignores an issue.', 'wp-ada-compliance-basic' ); ?></li>
							<li><strong><?php esc_html_e( 'CSV Export &amp; Executive Compliance Packet (PDF):', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Generate white-label, print-ready lawyer/client compliance packets and filtered CSV audit exports with one click.', 'wp-ada-compliance-basic' ); ?></li>
							<li><strong><?php esc_html_e( 'Guided Manual &amp; Screen Reader Checks Sign-Off:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Track reviewer attestations in collapsible groups with a progress bar, status filters, 4 dedicated Screen Reader checks (NVDA, VoiceOver, JAWS, Keyboard &amp; Focus Flow), automated "Likely N/A" clues, one-click Pass / N/A / In Progress buttons, file evidence attachments, and Ask AI testing guidance.', 'wp-ada-compliance-basic' ); ?></li>
							<li><strong><?php esc_html_e( 'Living Accessibility Statement Generator:', 'wp-ada-compliance-basic' ); ?></strong> <?php esc_html_e( 'Publish an editable Accessibility Statement powered by [wp_ada_compliance_statement] with customizable placeholders and an auto-updating last-audited date.', 'wp-ada-compliance-basic' ); ?></li>
						</ul>
						<?php
						$preview_img_path = dirname( __DIR__ ) . '/assets/manual-checks-preview.png';
						if ( file_exists( $preview_img_path ) ) :
							$preview_img_url = plugins_url( 'assets/manual-checks-preview.png', dirname( __DIR__ ) . '/wp-ada-compliance-basic.php' );
							?>
							<figure style="margin:0 0 20px; padding:12px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px;">
								<a href="<?php echo esc_url( $preview_img_url ); ?>" target="_blank" rel="noopener noreferrer" style="display:block;">
									<img src="<?php echo esc_url( $preview_img_url ); ?>" alt="<?php esc_attr_e( 'Preview of WP ADA Compliance Check Pro Manual and Screen Reader Checks Sign-Off screen featuring NVDA and VoiceOver checks, Ask AI guidance, notes, and file attachment controls.', 'wp-ada-compliance-basic' ); ?>" style="width:100%; height:auto; display:block; border:1px solid #e2e8f0; border-radius:4px;" />
									<span class="screen-reader-text"> <?php esc_html_e( '(opens full-size preview in a new tab)', 'wp-ada-compliance-basic' ); ?></span>
								</a>
								<figcaption style="margin-top:8px; font-size:13px; color:#334155;">
									<?php esc_html_e( 'Preview: Guided Manual & Screen Reader Checks Sign-Off included in Pro (no paid add-ons required).', 'wp-ada-compliance-basic' ); ?>
								</figcaption>
							</figure>
						<?php endif; ?>
						<div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
							<a href="<?php echo esc_url( 'https://www.wpadacompliance.com/free-trial/' ); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; justify-content:center; min-height:40px; padding:6px 18px; border-radius:6px; background:#1d5c8f; border:1px solid #15466e; color:#ffffff; font-size:14px; font-weight:600; text-decoration:none;">
								<?php esc_html_e( 'Start 5-Day Free Trial (No Card Required)', 'wp-ada-compliance-basic' ); ?>
								<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wp-ada-compliance-basic' ); ?></span>
							</a>
							<a href="<?php echo esc_url( 'https://www.wpadacompliance.com/' ); ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex; align-items:center; justify-content:center; min-height:40px; padding:6px 18px; border-radius:6px; background:#ffffff; border:1px solid #1d5c8f; color:#1d5c8f; font-size:14px; font-weight:600; text-decoration:none;">
								<?php esc_html_e( 'Upgrade to Pro', 'wp-ada-compliance-basic' ); ?>
								<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wp-ada-compliance-basic' ); ?></span>
							</a>
						</div>
					</div>
				</div>
			</div>
			<?php
		}
	}
}
