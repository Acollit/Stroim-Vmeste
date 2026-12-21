<?php

function starter_reading_time( int $post_id ): int {
	$text = wp_strip_all_tags( get_post_field( 'post_content', $post_id ) );
	preg_match_all( '/[\p{L}\p{N}]+/u', $text, $matches );

	return max( 1, (int) ceil( count( $matches[0] ) / 180 ) );
}
