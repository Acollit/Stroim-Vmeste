<?php

defined( 'ABSPATH' ) || exit;

const STARTER_TAG_TILES_POSITIONS = [
	'none'   => 'Не показывать',
	'top'    => 'Сверху страницы (над товарами)',
	'bottom' => 'Снизу страницы (под товарами)',
	'both'   => 'Сверху и снизу',
];

const STARTER_TAG_TILES_SLOTS = 6;

function starter_tag_tile_sub_fields( int $index ): array {
	return [
		[
			'key'      => "field_starter_tag_tile_{$index}_title",
			'label'    => 'Заголовок',
			'name'     => 'title',
			'type'     => 'text',
		],
		[
			'key'          => "field_starter_tag_tile_{$index}_lines",
			'label'        => 'Описание',
			'name'         => 'lines',
			'type'         => 'textarea',
			'instructions' => 'До 3 строк, каждая с новой строки.',
			'rows'         => 3,
		],
		[
			'key'   => "field_starter_tag_tile_{$index}_meta",
			'label' => 'Подпись снизу',
			'name'  => 'meta',
			'type'  => 'text',
		],
		[
			'key'   => "field_starter_tag_tile_{$index}_url",
			'label' => 'Ссылка',
			'name'  => 'url',
			'type'  => 'url',
		],
	];
}

add_action( 'acf/init', function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$fields = [
		[
			'key'           => 'field_starter_tag_tiles_position',
			'label'         => 'Где показывать плитку',
			'name'          => 'tag_tiles_position',
			'type'          => 'select',
			'instructions'  => 'Блок виден только на странице этой категории каталога.',
			'choices'       => STARTER_TAG_TILES_POSITIONS,
			'default_value' => 'none',
			'allow_null'    => 0,
			'ui'            => 1,
		],
	];

	for ( $i = 1; $i <= STARTER_TAG_TILES_SLOTS; $i++ ) {
		$fields[] = [
			'key'               => "field_starter_tag_tile_{$i}",
			'label'             => "Плитка {$i}",
			'name'              => "tile_{$i}",
			'type'              => 'group',
			'instructions'      => 1 === $i ? 'Заполните заголовок и ссылку — пустые плитки не показываются.' : '',
			'conditional_logic' => [
				[
					[
						'field'    => 'field_starter_tag_tiles_position',
						'operator' => '!=',
						'value'    => 'none',
					],
				],
			],
			'sub_fields'        => starter_tag_tile_sub_fields( $i ),
		];
	}

	acf_add_local_field_group( [
		'key'      => 'group_starter_tag_tiles',
		'title'    => 'Плитка тегов',
		'fields'   => $fields,
		'location' => [
			[
				[
					'param'    => 'taxonomy',
					'operator' => '==',
					'value'    => 'product_cat',
				],
			],
		],
	] );
} );

function starter_render_tag_tiles( WP_Term $term, string $slot ): void {
	if ( ! function_exists( 'get_field' ) ) {
		return;
	}

	$position = get_field( 'tag_tiles_position', $term ) ?: 'none';

	if ( 'none' === $position || ( 'both' !== $position && $position !== $slot ) ) {
		return;
	}

	$tiles = [];

	for ( $i = 1; $i <= STARTER_TAG_TILES_SLOTS; $i++ ) {
		$tile = get_field( "tile_{$i}", $term );

		if ( ! empty( $tile['title'] ) && ! empty( $tile['url'] ) ) {
			$tiles[] = $tile;
		}
	}

	if ( ! $tiles ) {
		return;
	}
	?>
	<div class="tag-tiles tag-tiles--<?php echo esc_attr( $slot ); ?>">
		<div class="rubrics">
			<?php foreach ( $tiles as $tile ) :
				$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) ( $tile['lines'] ?? '' ) ) ) );
				?>
				<a class="rubrics__card" href="<?php echo esc_url( $tile['url'] ); ?>">
					<i class="rubrics__brick" aria-hidden="true"></i>
					<h3 class="rubrics__title"><?php echo esc_html( $tile['title'] ); ?></h3>
					<?php if ( $lines ) : ?>
						<p class="rubrics__line"><?php echo wp_kses_post( implode( '<br>', array_map( 'esc_html', array_slice( $lines, 0, 3 ) ) ) ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $tile['meta'] ) ) : ?>
						<p class="rubrics__meta"><?php echo esc_html( $tile['meta'] ); ?></p>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
