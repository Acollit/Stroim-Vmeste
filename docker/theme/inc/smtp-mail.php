<?php

add_action( 'phpmailer_init', function ( PHPMailer\PHPMailer\PHPMailer $phpmailer ): void {
	if ( ! defined( 'STARTER_SMTP_USER' ) || ! defined( 'STARTER_SMTP_PASS' ) || '' === STARTER_SMTP_PASS ) {
		return;
	}

	$phpmailer->isSMTP();
	$phpmailer->Host       = 'smtp.timeweb.ru';
	$phpmailer->Port       = 465;
	$phpmailer->SMTPSecure = 'ssl';
	$phpmailer->SMTPAuth   = true;
	$phpmailer->Username   = STARTER_SMTP_USER;
	$phpmailer->Password   = STARTER_SMTP_PASS;
	$phpmailer->CharSet    = 'UTF-8';
	$phpmailer->setFrom( STARTER_SMTP_USER, get_bloginfo( 'name' ) );
} );
