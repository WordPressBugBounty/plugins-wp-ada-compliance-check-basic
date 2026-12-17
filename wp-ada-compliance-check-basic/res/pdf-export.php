<?php
/**
 * Zero-Dependency PDF Export Module for WP ADA Compliance Check Basic.
 *
 * Supports two modes:
 *  1. 'print'  - Standalone landscape Browser Print / Save-as-PDF view
 *                (produces accessible tagged PDFs with logo & full UTF-8 support).
 *  2. 'direct' - Pure-PHP PDF 1.4 binary generator (instant 1-click .pdf download,
 *                zero third-party libraries or PHP extensions required).
 *
 * @package wp-ada-compliance-basic
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render a standalone, accessible Save-as-PDF print view with landscape @page styling
 * and an auto-suggested PDF filename via <title>.
 *
 * @param string $base_filename Suggested filename without extension.
 * @param array  $meta          Report metadata (site_name, site_url, export_date, totals).
 * @param array  $type_counts   Associative array of issue_type => count.
 * @param array  $headers       Table header labels.
 * @param array  $issue_rows    2D array of exported issue rows.
 * @param string $logo_html     Optional white-label logo <img> HTML.
 * @return void Exits after rendering.
 */
function wp_ada_compliance_basic_render_print_pdf_view( $base_filename, $meta, $type_counts, $headers, $issue_rows, $logo_html = '' ) {
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	$safe_title  = preg_replace( '/[^a-zA-Z0-9._-]/', '-', (string) $base_filename );
	$site_name   = isset( $meta['site_name'] ) ? (string) $meta['site_name'] : get_bloginfo( 'name' );
	$site_url    = isset( $meta['site_url'] ) ? (string) $meta['site_url'] : get_site_url();
	$export_date = isset( $meta['export_date'] ) ? (string) $meta['export_date'] : gmdate( 'Y-m-d H:i:s' );
	$total       = isset( $meta['total'] ) ? (int) $meta['total'] : count( $issue_rows );
	$errors      = isset( $meta['errors'] ) ? (int) $meta['errors'] : 0;
	$alerts      = isset( $meta['alerts'] ) ? (int) $meta['alerts'] : 0;
	$open_cnt    = isset( $meta['open'] ) ? (int) $meta['open'] : 0;
	$ignored_cnt = isset( $meta['ignored'] ) ? (int) $meta['ignored'] : 0;
	$fixed_cnt   = isset( $meta['fixed'] ) ? (int) $meta['fixed'] : 0;

	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, nofollow', true );
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<title><?php echo esc_html( $safe_title ); ?></title>
	<style>
		@page {
			size: landscape;
			margin: 0.45in;
		}
		* {
			box-sizing: border-box;
		}
		body {
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif;
			font-size: 11px;
			line-height: 1.45;
			color: #1e293b;
			background: #ffffff;
			margin: 0;
			padding: 0;
		}
		.pdf-header {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			border-bottom: 2px solid #0073aa;
			padding-bottom: 10px;
			margin-bottom: 12px;
		}
		.pdf-brand {
			display: flex;
			align-items: center;
			gap: 12px;
		}
		.pdf-brand img {
			max-height: 48px;
			width: auto;
		}
		.pdf-brand-text h1 {
			font-size: 18px;
			margin: 0;
			color: #0f172a;
		}
		.pdf-brand-text p {
			font-size: 11px;
			margin: 2px 0 0 0;
			color: #64748b;
		}
		.pdf-meta {
			text-align: right;
			font-size: 10px;
			color: #475569;
		}
		.pdf-meta p {
			margin: 2px 0;
		}
		.pdf-summary-cards {
			display: flex;
			gap: 8px;
			margin-bottom: 14px;
		}
		.pdf-card {
			flex: 1;
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			padding: 6px 10px;
		}
		.pdf-card-label {
			font-size: 9px;
			font-weight: 600;
			text-transform: uppercase;
			color: #64748b;
			letter-spacing: 0.5px;
		}
		.pdf-card-val {
			font-size: 16px;
			font-weight: 700;
			color: #0f172a;
			margin-top: 2px;
		}
		.pdf-card-val.error { color: #dc2626; }
		.pdf-card-val.alert { color: #d97706; }
		.pdf-card-val.open  { color: #2563eb; }
		
		table.pdf-table {
			width: 100%;
			border-collapse: collapse;
			font-size: 10px;
			margin-top: 6px;
		}
		table.pdf-table th {
			background: #1e293b;
			color: #ffffff;
			text-align: left;
			padding: 6px 8px;
			font-weight: 600;
			border: 1px solid #334155;
		}
		table.pdf-table td {
			padding: 6px 8px;
			border: 1px solid #e2e8f0;
			vertical-align: top;
			word-wrap: break-word;
			overflow-wrap: break-word;
		}
		table.pdf-table tr:nth-child(even) {
			background: #f8fafc;
		}
		.pdf-code {
			font-family: SFMono-Regular, Consolas, "Liberation Mono", Menlo, monospace;
			font-size: 9.5px;
			background: #f1f5f9;
			border: 1px solid #cbd5e1;
			padding: 4px 6px;
			border-radius: 4px;
			white-space: pre-wrap;
			word-break: break-all;
			max-height: 120px;
			overflow: hidden;
		}
		.pdf-status-tag {
			display: inline-block;
			padding: 2px 6px;
			border-radius: 4px;
			font-size: 9px;
			font-weight: 600;
		}
		.pdf-status-tag.open { background: #dbeafe; color: #1e40af; }
		.pdf-status-tag.error { background: #fee2e2; color: #991b1b; }
		.pdf-status-tag.alert { background: #fef3c7; color: #92400e; }

		.pdf-actions-bar {
			position: sticky;
			top: 0;
			background: #ffffff;
			border-bottom: 1px solid #cbd5e1;
			padding: 10px 14px;
			margin: -0.45in -0.45in 14px -0.45in;
			display: flex;
			justify-content: space-between;
			align-items: center;
			box-shadow: 0 2px 4px rgba(0,0,0,0.06);
		}
		.pdf-actions-bar button {
			background: #0073aa;
			color: #ffffff;
			border: none;
			padding: 8px 16px;
			font-size: 13px;
			font-weight: 600;
			border-radius: 6px;
			cursor: pointer;
		}
		.pdf-actions-bar button:hover {
			background: #005a87;
		}

		@media print {
			.pdf-actions-bar {
				display: none !important;
			}
		}
	</style>
</head>
<body>
	<div class="pdf-actions-bar">
		<span><strong><?php esc_html_e( 'ADA Accessibility Report PDF Preview', 'wp-ada-compliance-basic' ); ?></strong></span>
		<button type="button" onclick="window.print();"><?php esc_html_e( 'Save as PDF / Print', 'wp-ada-compliance-basic' ); ?></button>
	</div>

	<div class="pdf-header">
		<div class="pdf-brand">
			<?php if ( ! empty( $logo_html ) ) : ?>
				<?php echo $logo_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
			<div class="pdf-brand-text">
				<h1><?php echo esc_html( $site_name ); ?></h1>
				<p><?php esc_html_e( 'Web Accessibility Compliance Report', 'wp-ada-compliance-basic' ); ?></p>
			</div>
		</div>
		<div class="pdf-meta">
			<p><strong><?php esc_html_e( 'Site URL:', 'wp-ada-compliance-basic' ); ?></strong> <?php echo esc_html( $site_url ); ?></p>
			<p><strong><?php esc_html_e( 'Export Date (UTC):', 'wp-ada-compliance-basic' ); ?></strong> <?php echo esc_html( $export_date ); ?></p>
		</div>
	</div>

	<div class="pdf-summary-cards">
		<div class="pdf-card">
			<div class="pdf-card-label"><?php esc_html_e( 'Total Issues', 'wp-ada-compliance-basic' ); ?></div>
			<div class="pdf-card-val"><?php echo esc_html( $total ); ?></div>
		</div>
		<div class="pdf-card">
			<div class="pdf-card-label"><?php esc_html_e( 'Errors', 'wp-ada-compliance-basic' ); ?></div>
			<div class="pdf-card-val error"><?php echo esc_html( $errors ); ?></div>
		</div>
		<div class="pdf-card">
			<div class="pdf-card-label"><?php esc_html_e( 'Suggested Improvements', 'wp-ada-compliance-basic' ); ?></div>
			<div class="pdf-card-val alert"><?php echo esc_html( $alerts ); ?></div>
		</div>
		<div class="pdf-card">
			<div class="pdf-card-label"><?php esc_html_e( 'Open Issues', 'wp-ada-compliance-basic' ); ?></div>
			<div class="pdf-card-val open"><?php echo esc_html( $open_cnt ); ?></div>
		</div>
	</div>

	<table class="pdf-table">
		<thead>
			<tr>
				<?php foreach ( $headers as $h ) : ?>
					<th scope="col"><?php echo esc_html( $h ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $issue_rows ) ) : ?>
				<tr>
					<td colspan="<?php echo esc_attr( count( $headers ) ); ?>" style="text-align: center; padding: 20px;">
						<?php esc_html_e( 'No accessibility issues match your filter criteria.', 'wp-ada-compliance-basic' ); ?>
					</td>
				</tr>
			<?php else : ?>
				<?php foreach ( $issue_rows as $row ) : ?>
					<tr>
						<?php foreach ( $row as $idx => $cell ) : ?>
							<td>
								<?php if ( 7 === $idx ) : ?>
									<div class="pdf-code"><?php echo esc_html( (string) $cell ); ?></div>
								<?php else : ?>
									<?php echo esc_html( (string) $cell ); ?>
								<?php endif; ?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<script>
		// Auto-trigger browser print dialog on load
		window.addEventListener('DOMContentLoaded', function() {
			setTimeout(function() {
				window.print();
			}, 300);
		});
	</script>
</body>
</html>
	<?php
	exit;
}

/**
 * Pure-PHP PDF 1.4 Binary Generator Streamer.
 *
 * @param string $base_filename Suggested filename without extension.
 * @param array  $meta          Report metadata.
 * @param array  $type_counts   Associative array of issue_type => count.
 * @param array  $headers       Table header labels.
 * @param array  $issue_rows    2D array of exported issue rows.
 * @param array  $widths        Array of column width percentages or weights.
 * @return void Exits after streaming binary PDF.
 */
function wp_ada_compliance_basic_stream_direct_pdf( $base_filename, $meta, $type_counts, $headers, $issue_rows, $widths ) {
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	$safe_name = preg_replace( '/[^a-zA-Z0-9._-]/', '-', (string) $base_filename ) . '.pdf';

	header( 'Content-Type: application/pdf' );
	header( 'Content-Disposition: attachment; filename="' . $safe_name . '"' );
	header( 'Cache-Control: private, max-age=0, must-revalidate' );
	header( 'Pragma: public' );

	$site_name   = isset( $meta['site_name'] ) ? (string) $meta['site_name'] : get_bloginfo( 'name' );
	$site_url    = isset( $meta['site_url'] ) ? (string) $meta['site_url'] : get_site_url();
	$export_date = isset( $meta['export_date'] ) ? (string) $meta['export_date'] : gmdate( 'Y-m-d H:i:s' );
	$total       = isset( $meta['total'] ) ? (int) $meta['total'] : count( $issue_rows );

	// Build raw PDF 1.4 object stream
	$objects = array();

	// Catalog & Pages
	$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
	$objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
	$objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 792 612] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>';
	$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
	$objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

	// Page stream commands
	$stream = "BT\n";
	$stream .= "/F2 16 Tf\n1 0 0 1 36 560 Tm\n(" . wp_ada_compliance_basic_pdf_encode_text( $site_name ) . ") Tj\n";
	$stream .= "/F1 11 Tf\n1 0 0 1 36 542 Tm\n(Web Accessibility Compliance Report) Tj\n";
	$stream .= "1 0 0 1 450 560 Tm\n(Site URL: " . wp_ada_compliance_basic_pdf_encode_text( $site_url ) . ") Tj\n";
	$stream .= "1 0 0 1 450 544 Tm\n(Date: " . wp_ada_compliance_basic_pdf_encode_text( $export_date ) . ") Tj\n";
	$stream .= "1 0 0 1 450 528 Tm\n(Total Issues: " . $total . ") Tj\n";
	$stream .= "ET\n";

	// Draw horizontal divider rule
	$stream .= "0.8 0.8 0.8 RG\n1 w\n36 515 m\n756 515 l\nS\n";

	// Table Header
	$y = 490;
	$stream .= "BT /F2 9 Tf\n";
	$x = 36;
	$col_w = array( 140, 100, 80, 80, 120, 200 );
	$header_cols = array( 'Title', 'Type', 'Status', 'Severity', 'Issue', 'Affected Code' );

	foreach ( $header_cols as $i => $h_label ) {
		$stream .= "1 0 0 1 " . $x . " " . $y . " Tm\n(" . wp_ada_compliance_basic_pdf_encode_text( $h_label ) . ") Tj\n";
		$x += isset( $col_w[$i] ) ? $col_w[$i] : 100;
	}
	$stream .= "ET\n";

	// Table Rows
	$y -= 18;
	$stream .= "BT /F1 8.5 Tf\n";
	$line_count = 0;

	foreach ( $issue_rows as $row ) {
		if ( $y < 50 ) {
			break; // Single-page cap for direct binary mode
		}
		$x = 36;
		$row_data = array(
			isset( $row[0] ) ? (string) $row[0] : '',
			isset( $row[1] ) ? (string) $row[1] : '',
			isset( $row[2] ) ? (string) $row[2] : '',
			isset( $row[3] ) ? (string) $row[3] : '',
			isset( $row[4] ) ? (string) $row[4] : '',
			isset( $row[6] ) ? (string) $row[6] : '',
		);

		foreach ( $row_data as $i => $val ) {
			$clean = wp_ada_compliance_basic_pdf_encode_text( mb_strimwidth( $val, 0, 35, '...' ) );
			$stream .= "1 0 0 1 " . $x . " " . $y . " Tm\n(" . $clean . ") Tj\n";
			$x += isset( $col_w[$i] ) ? $col_w[$i] : 100;
		}
		$y -= 14;
		$line_count++;
	}
	$stream .= "ET\n";

	$objects[6] = '<< /Length ' . strlen( $stream ) . ' >>' . "\nstream\n" . $stream . "endstream";

	// Output PDF binary structure
	echo "%PDF-1.4\n";
	$offsets = array();
	$pos = strlen( "%PDF-1.4\n" );

	for ( $i = 1; $i <= 6; $i++ ) {
		$offsets[$i] = $pos;
		$obj_str = $i . " 0 obj\n" . $objects[$i] . "\nendobj\n";
		echo $obj_str;
		$pos += strlen( $obj_str );
	}

	$xref_pos = $pos;
	echo "xref\n0 7\n0000000000 65535 f \n";
	for ( $i = 1; $i <= 6; $i++ ) {
		echo sprintf( "%010d 00000 n \n", $offsets[$i] );
	}
	echo "trailer\n<< /Size 7 /Root 1 0 R >>\nstartxref\n" . $xref_pos . "\n%%EOF\n";
	exit;
}

/**
 * Helper to encode UTF-8 text safely into PDF WinAnsi / ASCII string format.
 *
 * @param string $txt Input string.
 * @return string Escaped string ready for PDF Tj operator.
 */
function wp_ada_compliance_basic_pdf_encode_text( $txt ) {
	$txt = wp_strip_all_tags( (string) $txt );
	$txt = str_replace( array( '(', ')', '\\' ), array( '\(', '\)', '\\\\' ), $txt );
	return (string) iconv( 'UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $txt );
}
