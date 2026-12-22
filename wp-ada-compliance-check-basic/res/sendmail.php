<?php
/**
 * EMAIL FUNCTIONS
 */

if ( ! defined( 'ABSPATH' ) ) {
	die;
}
/**
 * Cron function to send notifications of new issues
 */
function wp_ada_compliance_basic_send_email_notifications() {
	$notification_email = get_option( 'wp_ada_compliance_basic_notification_email', '' );

	$emailaddresses = explode( ',', $notification_email );
	foreach ( $emailaddresses as $key => $email ) {
		if ( '' != $email ) {
			$headers  = array( 'Content-Type: text/html; charset=UTF-8' );
			$blogname = get_bloginfo( 'name' );
			$subject  = esc_html( $blogname );
			$subject .= __( ' Web Accessibility Report', 'wp-ada-compliance-basic' );

			$body = wp_ada_compliance_basic_create_email_report( $email );
			if ( '' != $body ) {
				wp_mail( $email, $subject, $body, $headers );
			}
		}
	}
}

