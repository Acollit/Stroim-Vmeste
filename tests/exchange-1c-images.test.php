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
function wp_mkdir_p( string $dir ): bool { return true; }
function starter_1c_log( string $event, string $status, string $message = '', int $created = 0, int $updated = 0 ): void {}

$test_meta     = [];
$test_deleted  = [];

function get_post_meta( int $id, string $key, bool $single = false ) {
	global $test_meta;
	return $test_meta[ $id ][ $key ] ?? '';
}

function wp_delete_attachment( int $id, bool $force = false ) {
	global $test_deleted, $test_meta;
	$test_deleted[] = $id;
	unset( $test_meta[ $id ] );
	return true;
}

class WC_Product {}

class Test_Product extends WC_Product {
	private int $id;
	private int $image_id;
	private array $gallery;

	public function __construct( int $id, int $image_id, array $gallery ) {
		$this->id       = $id;
		$this->image_id = $image_id;
		$this->gallery  = $gallery;
	}

	public function get_id(): int { return $this->id; }
	public function get_image_id(): int { return $this->image_id; }
	public function get_gallery_image_ids(): array { return $this->gallery; }
	public function set_image_id( int $id ): void { $this->image_id = $id; }
	public function set_gallery_image_ids( array $ids ): void { $this->gallery = $ids; }
}

require __DIR__ . '/../docker/theme/inc/helpers.php';
require __DIR__ . '/../docker/theme/inc/exchange-1c.php';

function check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		fwrite( STDERR, "FAIL: {$message}\n" );
		exit( 1 );
	}
}

/* main=A, gallery=B,C,manual. 1С теперь шлёт только B и D. */
$test_meta = [
	11 => [ '_starter_1c_source_path' => 'import_files/a.jpg' ],
	12 => [ '_starter_1c_source_path' => 'import_files/b.jpg' ],
	13 => [ '_starter_1c_source_path' => 'import_files/c.jpg' ],
	14 => [], // ручная картинка
];
$product = new Test_Product( 100, 11, [ 12, 13, 14 ] );

$removed = starter_1c_replace_product_images( $product, [ 'import_files/b.jpg', 'import_files/d.jpg' ] );

check( 3 === $removed, 'Obsolete 1С images and manual image must be removed when 1С has images' );
check( [ 11, 13, 14 ] === $test_deleted, 'All images absent in 1С must be deleted' );
check( 12 === $product->get_image_id(), 'Remaining image must be promoted to featured' );
check( [] === $product->get_gallery_image_ids(), 'Promoted image must not stay in gallery' );

/* Пустая выгрузка картинок удаляет только картинки 1С, ручную оставляет. */
$test_meta    = [
	21 => [ '_starter_1c_source_path' => 'import_files/x.jpg' ],
	22 => [],
];
$test_deleted = [];
$product      = new Test_Product( 200, 21, [ 22 ] );

$removed = starter_1c_replace_product_images( $product, [] );

check( 1 === $removed, 'Obsolete 1С image must be removed on empty image list' );
check( [ 21 ] === $test_deleted, 'Manual image must never be deleted' );
check( 22 === $product->get_image_id(), 'Manual image must become featured after 1С image is removed' );
check( [] === $product->get_gallery_image_ids(), 'Promoted manual image must not stay in gallery' );

/* Неполный архив: новые картинки не прикрепились — старые не удаляем. */
$test_meta    = [
	31 => [ '_starter_1c_source_path' => 'import_files/old.jpg' ],
];
$test_deleted = [];
$product      = new Test_Product( 300, 31, [] );

$removed = starter_1c_replace_product_images( $product, [ 'import_files/new.jpg' ], 0 );

check( 0 === $removed, 'Nothing must be removed when no new image could be attached' );
check( [] === $test_deleted, 'Existing image must survive an incomplete 1С archive' );
check( 31 === $product->get_image_id(), 'Main image must be kept' );

echo "Exchange image replacement cases passed\n";
