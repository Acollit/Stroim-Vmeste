<?php

define( 'ABSPATH', __DIR__ );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

function add_action(): void {}
function add_filter(): void {}
function sanitize_file_name( string $filename ): string {
	return preg_replace( '/[^A-Za-z0-9._-]/', '', $filename );
}
function set_transient( string $key, $value, int $expiration = 0 ): bool { return true; }
function get_transient( string $key ) { return false; }
function delete_transient( string $key ): bool { return true; }
function wp_date( string $format ): string { return '2026-12-09T10:00:00'; }
function wp_generate_uuid4(): string { return 'generated-guid'; }
function wc_get_orders(): array { return []; }
function wc_get_order( int $order_id ) { return null; }
function wp_mkdir_p( string $dir ): bool {
	return is_dir( $dir ) || mkdir( $dir, 0777, true );
}
function starter_1c_log( string $event, string $status, string $message = '', int $created = 0, int $updated = 0 ): void {}

require __DIR__ . '/../docker/theme/inc/helpers.php';
require __DIR__ . '/../docker/theme/inc/exchange-1c.php';

function check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

$dir = sys_get_temp_dir() . '/starter-1c-zip-' . bin2hex( random_bytes( 6 ) );
mkdir( $dir . '/import_files/ab', 0777, true );

$archive = $dir . '/import_files.zip';
$zip     = new ZipArchive();
check( true === $zip->open( $archive, ZipArchive::CREATE ), 'Cannot create test zip' );
$zip->addFromString( 'import0_1.xml', '<КоммерческаяИнформация/>' );
$zip->addFromString( 'import_files/ab/abc.jpg', 'JPEGDATA' );
$zip->addFromString( '../evil.php', '<?php echo 1;' );
$zip->addFromString( 'notes.txt', 'ignored' );
$zip->close();

starter_1c_unpack_archives( $dir );

check( is_file( $dir . '/import0_1.xml' ), 'XML must be extracted from zip' );
check( 'JPEGDATA' === file_get_contents( $dir . '/import_files/ab/abc.jpg' ), 'Image must keep its relative path' );
check( ! is_file( $dir . '/evil.php' ), 'PHP files from zip must be skipped' );
check( ! is_file( $dir . '/notes.txt' ), 'Disallowed extensions must be skipped' );
check( ! is_file( $archive ), 'Extracted zip must be removed' );

unlink( $dir . '/import0_1.xml' );
unlink( $dir . '/import_files/ab/abc.jpg' );
rmdir( $dir . '/import_files/ab' );
rmdir( $dir . '/import_files' );
rmdir( $dir );

echo "Exchange ZIP cases passed\n";
