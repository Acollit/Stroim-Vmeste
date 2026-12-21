<?php

defined( 'ABSPATH' ) || exit;

add_filter(
	'edi_log_handle',
	function ( $handled, $handler, $timestamp, string $level, string $message, array $context ) {
		wc_get_logger()->log( $level, $message, array_merge( $context, [ 'source' => 'edi' ] ) );

		return true;
	},
	10,
	6
);
