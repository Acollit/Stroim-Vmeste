<?php

add_filter( 'robots_txt', function ( string $output, bool $public ): string {
	if ( ! $public ) {
		return $output;
	}

	$lines = [
		'User-agent: *',
		'Disallow: /wp-admin/',
		'Disallow: /cart/',
		'Disallow: /checkout/',
		'Disallow: /my-account/',
		'Disallow: /*?*add-to-cart=',
		'Disallow: /*?*orderby=',
		'Disallow: /*?*filter_',
		'Disallow: /*?*per_page=',
		'Disallow: /*?*paged=',
		'Disallow: /page/*/',
		'Allow: /wp-admin/admin-ajax.php',
		'',
		'Sitemap: ' . home_url( '/wp-sitemap.xml' ),
	];

	return implode( "\n", $lines ) . "\n";
}, 10, 2 );

add_action( 'wp_head', function (): void {
	$logo = get_theme_file_uri( 'dist/img/logo.svg' );
	$organization_id = home_url( '/#organization' );

	$weekdays = [ 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ];

	$stores = [
		[
			'name'   => 'Магазин и шоу-рум',
			'street' => 'ул. Рабфаковская, 17',
			'phone'  => '+7 985 674-17-21',
			'hours'  => [
				[ 'days' => $weekdays, 'opens' => '09:00', 'closes' => '18:00' ],
				[ 'days' => [ 'Saturday' ], 'opens' => '09:00', 'closes' => '16:00' ],
			],
		],
		[
			'name'   => 'База и отгрузка объёмов',
			'street' => 'пр-д Красных Зорь, 2а к 3',
			'phone'  => '+7 985 674-12-53',
			'hours'  => [
				[ 'days' => $weekdays, 'opens' => '08:00', 'closes' => '17:00' ],
				[ 'days' => [ 'Saturday' ], 'opens' => '09:00', 'closes' => '14:00' ],
			],
		],
	];

	$local_businesses = array_map( static function ( array $store ) use ( $logo, $organization_id ): array {
		return [
			'@context'          => 'https://schema.org',
			'@type'             => 'HardwareStore',
			'name'              => 'Строим вместе — ' . $store['name'],
			'image'             => $logo,
			'parentOrganization' => [ '@id' => $organization_id ],
			'telephone'         => $store['phone'],
			'openingHoursSpecification' => array_map( static function ( array $spec ): array {
				return [
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => $spec['days'],
					'opens'     => $spec['opens'],
					'closes'    => $spec['closes'],
				];
			}, $store['hours'] ),
			'address'   => [
				'@type'           => 'PostalAddress',
				'streetAddress'   => $store['street'],
				'addressLocality' => 'Иваново',
				'addressCountry'  => 'RU',
			],
		];
	}, $stores );

	foreach ( $local_businesses as $schema ) {
		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);
	}
} );

add_filter( 'wpseo_sitemap_entry', function ( $url, string $type, $post ) {
	if ( 'post' !== $type || ! ( $post instanceof WP_Post ) || 'product' !== $post->post_type ) {
		return $url;
	}

	if ( has_term( 'uncategorized', 'product_cat', $post ) ) {
		return false;
	}

	return $url;
}, 10, 3 );

add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', function ( array $excluded_ids ): array {
	$uncategorized = get_term_by( 'slug', 'uncategorized', 'product_cat' );

	if ( $uncategorized instanceof WP_Term ) {
		$excluded_ids[] = $uncategorized->term_id;
	}

	return $excluded_ids;
} );

add_action( 'init', function (): void {
	$uncategorized_where = static function ( $where, string $post_type ) {
		if ( 'product' !== $post_type ) {
			return $where;
		}

		global $wpdb;

		return ( is_string( $where ) ? $where : '' ) . "
			AND {$wpdb->posts}.ID NOT IN (
				SELECT tr.object_id FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				WHERE tt.taxonomy = 'product_cat' AND t.slug = 'uncategorized'
			)
		";
	};

	add_filter( 'wpseo_typecount_where', $uncategorized_where, 10, 2 );
	add_filter( 'wpseo_posts_where', $uncategorized_where, 10, 2 );
} );
