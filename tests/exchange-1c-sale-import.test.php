<?php

define( 'ABSPATH', __DIR__ );

function add_action(): void {}
function add_filter(): void {}
function sanitize_file_name( string $filename ): string {
	return preg_replace( '/[^A-Za-z0-9._-]/', '', $filename );
}

$exchange_logs = [];
function starter_1c_log( string $event, string $status, string $message = '', int $created = 0, int $updated = 0 ): void {
	global $exchange_logs;
	$exchange_logs[] = compact( 'event', 'status', 'message' );
}

require __DIR__ . '/../docker/theme/inc/exchange-1c.php';

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}

$session_dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'starter-1c-test-' . bin2hex( random_bytes( 6 ) );
mkdir( $session_dir );
file_put_contents( $session_dir . DIRECTORY_SEPARATOR . 'orders-test.xml', '<КоммерческаяИнформация/>' );

$import_response = starter_1c_handle_sale_import_file( 'orders-test.xml', $session_dir );
assert_same( 'success', $import_response, 'The one-way sale exchange should acknowledge a valid return file.' );
assert_same( 'import', $exchange_logs[0]['event'], 'The ignored reverse import must be logged.' );
assert_same( true, strpos( $exchange_logs[0]['message'], 'не применяется' ) !== false, 'The log must state that reverse import is disabled.' );

$missing_file_rejected = false;
try {
	starter_1c_handle_sale_import_file( 'orders-missing.xml', $session_dir );
} catch ( RuntimeException $e ) {
	$missing_file_rejected = true;
}
assert_same( true, $missing_file_rejected, 'The handler must reject missing files rather than report success.' );

unlink( $session_dir . DIRECTORY_SEPARATOR . 'orders-test.xml' );
rmdir( $session_dir );

echo "One-way order exchange cases passed\n";
