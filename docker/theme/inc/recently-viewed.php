<?php

const STARTER_RECENTLY_VIEWED_COOKIE = 'starter_recently_viewed';
const STARTER_RECENTLY_VIEWED_MAX    = 6;

function starter_track_recently_viewed( int $product_id ): void {
	if ( headers_sent() ) {
		return;
	}

	$ids = starter_get_recently_viewed_ids();
	$ids = array_values( array_diff( $ids, [ $product_id ] ) );
	array_unshift( $ids, $product_id );
	$ids = array_slice( $ids, 0, STARTER_RECENTLY_VIEWED_MAX );

	setcookie( STARTER_RECENTLY_VIEWED_COOKIE, implode( ',', $ids ), time() + 30 * DAY_IN_SECONDS, '/' );
}

function starter_get_recently_viewed_ids( int $exclude = 0 ): array {
	if ( empty( $_COOKIE[ STARTER_RECENTLY_VIEWED_COOKIE ] ) ) {
		return [];
	}

	$ids = array_filter( array_map( 'absint', explode( ',', (string) $_COOKIE[ STARTER_RECENTLY_VIEWED_COOKIE ] ) ) );

	if ( $exclude ) {
		$ids = array_diff( $ids, [ $exclude ] );
	}

	return array_values( $ids );
}
