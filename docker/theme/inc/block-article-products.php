<?php
/**
 * Блок Гутенберга «Товары в статье» — подборка товаров с фото/ценой/кнопкой
 * «В корзину» для вставки в текст статьи блога (CommerceML-карточка, как
 * .article-promo в _article.scss).
 */

defined( 'ABSPATH' ) || exit;

// Своя категория, вынесенная самой первой в списке — чтобы блок
// «Товары в статье» был первым, что видит редактор при вставке блока.
add_filter( 'block_categories_all', function ( array $categories ): array {
	array_unshift(
		$categories,
		[
			'slug'  => 'starter',
			'title' => 'Строим вместе',
		]
	);

	return $categories;
} );

// Стили темы внутри редактора блоков — чтобы предпросмотр (ServerSideRender)
// карточек товаров в блоке выглядел так же, как на сайте.
add_action( 'after_setup_theme', function (): void {
	add_theme_support( 'editor-styles' );

	$manifest_file = get_theme_file_path( 'dist/.vite/manifest.json' );

	if ( ! file_exists( $manifest_file ) ) {
		return;
	}

	$manifest = json_decode( (string) file_get_contents( $manifest_file ), true );

	if ( ! is_array( $manifest ) ) {
		return;
	}

	$entry = null;
	foreach ( $manifest as $item ) {
		if ( ( $item['name'] ?? '' ) === 'main' ) {
			$entry = $item;
			break;
		}
	}

	foreach ( $entry['css'] ?? [] as $css ) {
		add_editor_style( 'dist/' . $css );
	}
} );

add_action( 'init', function (): void {
	$dir = __DIR__ . '/blocks/article-products';

	wp_register_script(
		'starter-article-products-editor',
		get_theme_file_uri( 'inc/blocks/article-products/index.js' ),
		[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-api-fetch', 'wp-i18n' ],
		(string) filemtime( $dir . '/index.js' ),
		true
	);

	register_block_type(
		$dir,
		[
			'render_callback' => function ( array $attributes ): string {
				ob_start();
				include __DIR__ . '/blocks/article-products/render.php';
				return (string) ob_get_clean();
			},
		]
	);
} );
