<?php

function starter_number_format( int $n ): string {
	return number_format( $n, 0, ',', ' ' );
}

function starter_plural_tovar( int $n ): string {
	$n  = $n % 100;
	$n1 = $n % 10;

	if ( $n > 10 && $n < 20 ) {
		return 'товаров';
	}

	if ( $n1 > 1 && $n1 < 5 ) {
		return 'товара';
	}

	if ( 1 === $n1 ) {
		return 'товар';
	}

	return 'товаров';
}

function starter_plural_pozitsiya( int $n ): string {
	$n  = $n % 100;
	$n1 = $n % 10;

	if ( $n > 10 && $n < 20 ) {
		return 'позиций';
	}

	if ( $n1 > 1 && $n1 < 5 ) {
		return 'позиции';
	}

	if ( 1 === $n1 ) {
		return 'позиция';
	}

	return 'позиций';
}

function starter_plural_otzyv( int $n ): string {
	$n  = $n % 100;
	$n1 = $n % 10;

	if ( $n > 10 && $n < 20 ) {
		return 'отзывов';
	}

	if ( $n1 > 1 && $n1 < 5 ) {
		return 'отзыва';
	}

	if ( 1 === $n1 ) {
		return 'отзыв';
	}

	return 'отзывов';
}

function starter_theme_image( string $file ): string {
	$file = ltrim( $file, '/' );
	if ( preg_match( '/\.(?:png|jpe?g|gif)$/i', $file ) ) {
		$webp = preg_replace( '/\.(?:png|jpe?g|gif)$/i', '.webp', $file );
		if ( is_readable( get_theme_file_path( 'dist/img/' . $webp ) ) ) {
			return get_theme_file_uri( 'dist/img/' . $webp );
		}
	}
	return get_theme_file_uri( 'dist/img/' . $file );
}

function starter_plural_minut( int $n ): string {
	$n  = $n % 100;
	$n1 = $n % 10;

	if ( $n > 10 && $n < 20 ) {
		return 'минут';
	}

	if ( $n1 > 1 && $n1 < 5 ) {
		return 'минуты';
	}

	if ( 1 === $n1 ) {
		return 'минута';
	}

	return 'минут';
}

function starter_product_stock_unit( string $unit_label, array $category_names = [], string $product_name = '' ): string {
	if ( preg_match( '/^за\s+([^·,;]+)/ui', trim( $unit_label ), $matches ) ) {
		$unit = trim( $matches[1] );
		$unit = preg_replace( '/\s+/u', ' ', $unit );

		if ( preg_match( '/^(?:м²|м2|кв\.?\s*м)$/ui', $unit ) ) {
			return 'м²';
		}

		if ( preg_match( '/^(?:пог\.?\s*м\.?)$/ui', $unit ) ) {
			return 'пог.м';
		}

		if ( preg_match( '/^м$/ui', $unit ) ) {
			return 'м';
		}

		if ( preg_match( '/^(?:кг|г|л|мл|т)$/ui', $unit ) ) {
			return $unit;
		}

		if ( preg_match( '/^(?:м³|м3)$/ui', $unit ) ) {
			return 'м³';
		}

		if ( preg_match( '/^рулон$/ui', $unit ) ) {
			return 'рулон';
		}

		if ( preg_match( '/^(?:упак\.?|упаковка|упаковку)$/ui', $unit ) ) {
			return 'уп.';
		}
	}

	$bare_unit = trim( $unit_label );

	if ( '' !== $bare_unit ) {
		if ( preg_match( '/^(?:м²|м2|кв\.?\s*м)$/ui', $bare_unit ) ) {
			return 'м²';
		}

		if ( preg_match( '/^(?:пог\.?\s*м\.?)$/ui', $bare_unit ) ) {
			return 'пог.м';
		}

		if ( preg_match( '/^м$/ui', $bare_unit ) ) {
			return 'м';
		}

		if ( preg_match( '/^(?:кг|г|л|мл|т)$/ui', $bare_unit ) ) {
			return $bare_unit;
		}

		if ( preg_match( '/^(?:м³|м3)$/ui', $bare_unit ) ) {
			return 'м³';
		}

		if ( preg_match( '/^рулон$/ui', $bare_unit ) ) {
			return 'рулон';
		}

		if ( preg_match( '/^(?:упак\.?|упаковка|упаковку)$/ui', $bare_unit ) ) {
			return 'уп.';
		}

		if ( preg_match( '/^(?:шт|штук|штука)$/ui', $bare_unit ) ) {
			return 'шт.';
		}
	}

	foreach ( array_merge( $category_names, [ $product_name ] ) as $category_name ) {
		if ( preg_match( '/плитк|керамогранит|ламинат|линолеум|ковролин/ui', $category_name ) ) {
			return 'м²';
		}
	}

	return 'шт.';
}

function starter_product_unit_code( string $unit_label, array $category_names = [], string $product_name = '' ): string {
	$unit = starter_product_stock_unit( $unit_label, $category_names, $product_name );
	$code = trim( (string) preg_replace( '/[.)\s]+$/u', '', $unit ) );

	return '' === $code ? 'шт' : $code;
}

function starter_rubric_meta( string $slug ): string {
	$term = get_term_by( 'slug', $slug, 'product_cat' );

	if ( ! $term || is_wp_error( $term ) ) {
		return starter_number_format( 0 ) . ' ' . starter_plural_tovar( 0 );
	}

	$term_ids   = get_term_children( $term->term_id, 'product_cat' );
	$term_ids   = is_wp_error( $term_ids ) ? [] : $term_ids;
	$term_ids[] = $term->term_id;

	$count = 0;
	foreach ( $term_ids as $term_id ) {
		$child = get_term( $term_id, 'product_cat' );
		if ( $child && ! is_wp_error( $child ) ) {
			$count += (int) $child->count;
		}
	}

	return starter_number_format( $count ) . ' ' . starter_plural_tovar( $count );
}

function starter_category_url( string $slug ): string {
	$term = get_term_by( 'slug', $slug, 'product_cat' );

	if ( ! $term || is_wp_error( $term ) ) {
		return starter_url( 'catalog' );
	}

	$link = get_term_link( $term );

	return is_wp_error( $link ) ? starter_url( 'catalog' ) : $link;
}
