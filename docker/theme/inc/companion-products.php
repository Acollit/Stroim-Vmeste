<?php

defined( 'ABSPATH' ) || exit;

function starter_companion_product_rules(): array {
	return [
		[
			'main'       => [ 'гипсокартон и пгп', 'гипсокартон' ],
			'companions' => [ 'профиль для гкл и комплектующие', 'подвес прямой', 'саморезы по металлу и гипсокартону', 'перчатки', 'ножницы по металлу', 'саморез пресшайба', 'просекатель', 'серпянка', 'шпатлевка для швов', 'соединитель краб' ],
		],
		[
			'main'       => [ 'плитка тротуарная и бордюры', 'плитка тротуарная' ],
			'companions' => [ 'геотекстиль', 'киянка резиновая', 'бордюр тротуарный', 'пескобетон', 'перчатки хлопчатобумажные', 'сетки, пленки и рулонные мат-ы' ],
		],
		[
			'main'       => [ 'двери и фурнитура', 'двери межкомнатные', 'дверь межкомнатная', 'двери входные металлические', 'дверь входная', 'дверь мет' ],
			'companions' => [ 'дверная фурнитура', 'ручка', 'фиксатор', 'добор', 'наличники', 'стопор дверной', 'герметики, пена и клеи', 'анкерные болты', 'замок', 'петли', 'перчатки' ],
		],
		[
			'main'       => [ 'панели стеновые', 'панели пвх и комплектующие', 'панель пвх', 'пвх панель', 'пвх-панель' ],
			'companions' => [ 'клей жидкие гвозди', 'пистолет для клея', 'профиль для гкл и комплектующие', 'угол внутренний', 'угол наружный', 'крепеж' ],
		],
		[
			'main'       => [ 'розетки и выключатели', 'розетка', 'выключатель' ],
			'companions' => [ 'подрозетник', 'коронка алмазная', 'зажим', 'изолента', 'кабель', 'отвертка шлицевая', 'отвертка крестовая', 'клемма', 'wago', 'индикаторная отвертка' ],
		],
		[
			'main'       => [ 'электротовары', 'провода и кабели', 'гофротруба', 'кабель-канал' ],
			'companions' => [ 'нож строительный', 'изолента', 'кабель', 'дюбель-гвоздь', 'держатель-клипса для труб', 'распределительная коробка', 'хомут', 'перчатки' ],
		],
		[
			'main'       => [ 'перфоратор' ],
			'companions' => [ 'сверла', 'перчатки', 'очки защитные', 'респиратор', 'рулетка', 'маркер строительный', 'карандаш строительный' ],
		],
		[
			'main'       => [ 'ушм', 'болгарка' ],
			'companions' => [ 'диски,биты', 'диск по металлу', 'перчатки', 'очки защитные', 'респиратор', 'диск алмазный по камню', 'чашка шлифовальная алмазная' ],
		],
		[
			'main'       => [ 'циркулярная пила' ],
			'companions' => [ 'перчатки', 'очки защитные', 'пильный диск', 'карандаш строительный', 'угольник', 'респиратор', 'рулетка' ],
		],
		[
			'main'       => [ 'плитка пвх', 'кварц-винил', 'кварцвинил' ],
			'companions' => [ 'крепеж', 'плинтус пвх', 'киянка', 'подложка', 'нож', 'перчатки', 'рулетка' ],
		],
		[
			'main'       => [ 'ламинат' ],
			'companions' => [ 'угольник', 'наколенники', 'крепеж', 'плинтус пвх', 'киянка', 'подложка', 'нож', 'перчатки', 'рулетка' ],
		],
		[
			'main'       => [ 'плитка и керамогранит', 'плитка', 'керамогранит' ],
			'companions' => [ 'наколенники', 'инструмент для плиточных работ', 'свп (система выравнивания плитки)', 'крестики', 'затирка', 'перчатки', 'рулетка', 'шпатель для затирок', 'губка для удаления затирки', 'диск алмазный' ],
		],
		[
			'main'       => [ 'герметики, пена и клеи', 'пена', 'герметик' ],
			'companions' => [ 'очиститель монтажной пены', 'укрывная пленка', 'пистолет для герметика', 'перчатки', 'малярный', 'пистолет для монтажной пены', 'обезжириватель' ],
		],
		[
			'main'       => [ 'лакокрасочная продукция', 'краска', 'краски' ],
			'companions' => [ 'малярный', 'кисть', 'валик малярный', 'бюгель', 'кювета для краски', 'перчатки', 'коллеровка', 'шпатлевка', 'пленка укрывная' ],
		],
		[
			'main'       => [ 'обои' ],
			'companions' => [ 'шпатель', 'клей обойный', 'нож для обоев', 'кисть', 'перчатки', 'валик малярный', 'валик прижимной' ],
		],
	];
}

function starter_match_companion_rule( string $category_name ): ?array {
	$haystack = mb_strtolower( $category_name );

	foreach ( starter_companion_product_rules() as $rule ) {
		foreach ( $rule['main'] as $needle ) {
			if ( false !== mb_strpos( $haystack, mb_strtolower( $needle ) ) ) {
				return $rule;
			}
		}
	}

	return null;
}

function starter_find_companion_products( string $keyword, array $exclude_ids, int $limit ): array {
	$found = [];

	$terms = get_terms( [
		'taxonomy'   => 'product_cat',
		'name__like' => $keyword,
		'hide_empty' => true,
		'fields'     => 'ids',
	] );

	if ( ! is_wp_error( $terms ) && $terms ) {
		$by_category = wc_get_products( [
			'product_category_id' => $terms,
			'exclude'             => $exclude_ids,
			'limit'               => $limit,
			'status'              => 'publish',
			'orderby'             => 'none',
		] );

		foreach ( $by_category as $product ) {
			$found[ $product->get_id() ] = $product;
		}
	}

	if ( count( $found ) < $limit ) {
		$by_name = wc_get_products( [
			's'       => $keyword,
			'exclude' => array_merge( $exclude_ids, array_keys( $found ) ),
			'limit'   => $limit - count( $found ),
			'status'  => 'publish',
		] );

		foreach ( $by_name as $product ) {
			$found[ $product->get_id() ] = $product;
		}
	}

	return array_values( $found );
}

function starter_get_companion_products( WC_Product $product, int $limit = 6 ): array {

	$rule = starter_match_companion_rule( $product->get_name() );

	if ( ! $rule ) {
		$categories = wc_get_product_terms( $product->get_id(), 'product_cat', [ 'orderby' => 'parent' ] );

		foreach ( $categories as $category ) {
			$rule = starter_match_companion_rule( $category->name );
			if ( $rule ) {
				break;
			}
		}
	}

	if ( ! $rule ) {
		return [];
	}

	$exclude_ids = [ $product->get_id() ];
	$found       = [];

	foreach ( $rule['companions'] as $keyword ) {
		if ( count( $found ) >= $limit ) {
			break;
		}

		$matches = starter_find_companion_products( $keyword, $exclude_ids, $limit - count( $found ) );

		foreach ( $matches as $match ) {
			$found[ $match->get_id() ] = $match;
			$exclude_ids[]             = $match->get_id();
		}
	}

	return array_values( $found );
}
