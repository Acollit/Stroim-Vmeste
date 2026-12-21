<?php
/**
 * Сопоставление спарсенных названий товаров с товарами WooCommerce по имени
 * (fuzzy match) — в исходных CSV нет артикулов, только url/name/category/
 * images/attributes, поэтому точный SKU-match невозможен.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Сокращения/варианты написания, которые на разных сайтах-источниках
 * обозначают одно и то же — приводим к единой канонической форме, иначе
 * "фр.10-20" и "фракции 10-20" не пересекаются ни одним словом.
 *
 * @var array<string,string>
 */
const STARTER_PU_SYNONYMS = [
	'фр'    => 'фракция',
	'фр-я'  => 'фракция',
	'фракц' => 'фракция',
	'уп'    => 'упаковка',
	'шт'    => 'штука',
	'мешок' => 'меш',
	'меш'   => 'меш',
];

/**
 * Нормализует строку для сравнения: нижний регистр, без кавычек/HTML-сущностей,
 * без содержимого в скобках (упаковка/объём — обычно расходится между сайтами
 * и только мешает сравнению), без лишней пунктуации, схлопнутые пробелы.
 */
function starter_pu_normalize_text( string $text ): string {
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = mb_strtolower( $text, 'UTF-8' );
	$text = str_replace( 'ё', 'е', $text );
	// Фасовка/объём в скобках ("(0,05м3/меш)") — почти всегда расходится
	// между источниками и не относится к самому названию товара.
	$text = preg_replace( '/\([^)]*\)/u', ' ', $text );
	// Кавычки/спецсимволы — не несут смысловой нагрузки для сравнения названий.
	$text = preg_replace( '/[«»"\'`“”’]/u', ' ', $text );
	// Любой разделитель между числами (дефис, тире, "х"/"x") — в пробел, чтобы
	// "10-20" и "10–20" тalways давали одинаковые числовые токены "10" "20".
	$text = preg_replace( '/(?<=\d)\s*[-–—x×]\s*(?=\d)/u', ' ', $text );
	$text = preg_replace( '/[^a-z0-9а-я\s]/u', ' ', $text );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return trim( $text );
}

/**
 * Грубый стемминг для русских слов: обрезаем до первых 5 символов, чтобы
 * "фракция"/"фракции"/"фракций" или "керамзит"/"керамзита" считались одним
 * словом при сравнении. Числа и короткие слова не трогаем.
 */
function starter_pu_stem( string $token ): string {
	return mb_strlen( $token, 'UTF-8' ) > 5 ? mb_substr( $token, 0, 5, 'UTF-8' ) : $token;
}

/**
 * Токены от 3 символов (короче — обычно предлоги/окончания) плюс отдельно
 * стоящие числа любой длины: для стройматериалов "10" vs "20" (фракция,
 * толщина, литраж) — ключевой различитель, который нельзя терять.
 * Известные сокращения приводятся к канонической форме (см. STARTER_PU_SYNONYMS),
 * остальные слова грубо стеммятся, чтобы не ломаться на падежных окончаниях.
 *
 * @return string[]
 */
function starter_pu_tokenize( string $normalized ): array {
	$tokens = preg_split( '/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY );
	// Сначала раскрываем сокращения (многие короче 3 символов — "фр", "шт"),
	// потом уже отсеиваем короткий мусор, чтобы раскрытые слова не терялись.
	$tokens = array_map(
		static fn( $t ) => STARTER_PU_SYNONYMS[ $t ] ?? $t,
		$tokens
	);
	$tokens = array_filter(
		$tokens,
		static fn( $t ) => mb_strlen( $t, 'UTF-8' ) >= 3 || ctype_digit( $t )
	);
	$tokens = array_map(
		static fn( $t ) => ctype_digit( $t ) ? $t : starter_pu_stem( $t ),
		$tokens
	);
	return array_values( $tokens );
}

/**
 * Строит (один раз за процесс) индексы по всем товарам: нормализованное
 * название → post_id и слово → список post_id — чтобы не делать полный
 * перебор 20 000 товаров на каждое сравнение.
 *
 * @return array{by_title: array<string,int>, by_word: array<string,int[]>, titles: array<int,string>}
 */
function &starter_pu_product_index(): array {
	static $index = null;

	if ( null !== $index ) {
		return $index;
	}

	global $wpdb;

	$index = [
		'by_title' => [],
		'by_word'  => [],
		'titles'   => [],
	];

	$rows = $wpdb->get_results(
		"SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status IN ('publish','draft','pending','private')"
	);

	foreach ( $rows as $row ) {
		$id       = (int) $row->ID;
		$norm     = starter_pu_normalize_text( (string) $row->post_title );

		if ( '' === $norm ) {
			continue;
		}

		$index['titles'][ $id ] = $norm;

		if ( ! isset( $index['by_title'][ $norm ] ) ) {
			$index['by_title'][ $norm ] = $id;
		}

		foreach ( starter_pu_tokenize( $norm ) as $word ) {
			$index['by_word'][ $word ][] = $id;
		}
	}

	return $index;
}

/**
 * Сбрасывает индекс (на случай долгоживущего процесса/нескольких job-ов подряд).
 */
function starter_pu_reset_product_index(): void {
	$index = &starter_pu_product_index();
	$index = null; // phpcs:ignore -- пересоздастся при следующем вызове
}

/**
 * Ищет наиболее подходящий товар WooCommerce по спарсенному названию.
 * Возвращает null, если уверенного совпадения нет (порог ниже $min_score).
 *
 * @return array{id:int, score:float}|null
 */
function starter_pu_find_product_by_name( string $parsed_name, float $min_score = 0.58 ): ?array {
	$index = &starter_pu_product_index();
	$norm  = starter_pu_normalize_text( $parsed_name );

	if ( '' === $norm ) {
		return null;
	}

	// 1) Точное совпадение нормализованных названий — самый частый и самый надёжный случай.
	if ( isset( $index['by_title'][ $norm ] ) ) {
		return [ 'id' => $index['by_title'][ $norm ], 'score' => 1.0 ];
	}

	$needle_tokens = starter_pu_tokenize( $norm );

	if ( empty( $needle_tokens ) ) {
		return null;
	}

	// 2) Кандидаты — товары, у которых есть хотя бы одно общее слово с искомым названием.
	$candidate_hits = [];

	foreach ( $needle_tokens as $word ) {
		foreach ( $index['by_word'][ $word ] ?? [] as $pid ) {
			$candidate_hits[ $pid ] = ( $candidate_hits[ $pid ] ?? 0 ) + 1;
		}
	}

	if ( empty( $candidate_hits ) ) {
		return null;
	}

	// Чтобы не считать точное сходство по тысячам кандидатов на одно слово —
	// берём только тех, у кого есть хоть сколько-то значимых общих слов.
	// Порог занижен (не "половина слов запроса"): названия на сайте-источнике
	// часто длиннее каталожных на весь номер ГОСТа/класс ("... ГОСТ Р 56387-2018
	// класс С0"), и при длинном needle строгий порог отсекал бы верные кандидаты.
	$needle_count = count( $needle_tokens );
	arsort( $candidate_hits );
	$candidate_hits = array_filter( $candidate_hits, static fn( $hits ) => $hits >= max( 1, (int) ceil( min( $needle_count, 5 ) * 0.4 ) ) );
	$candidate_hits = array_slice( $candidate_hits, 0, 40, true );

	$best_id    = null;
	$best_score = 0.0;

	foreach ( array_keys( $candidate_hits ) as $pid ) {
		$candidate_norm   = $index['titles'][ $pid ] ?? '';
		$candidate_tokens = starter_pu_tokenize( $candidate_norm );

		if ( empty( $candidate_tokens ) ) {
			continue;
		}

		// Разные марки/классы с одинаковым буквенным префиксом ("М500" vs "М400",
		// "С0" vs "С1") — это разные товары, а не вариации названия одного и
		// того же; остальное сходство текста тут не должно перевесить.
		if ( starter_pu_has_grade_conflict( $needle_tokens, $candidate_tokens ) ) {
			continue;
		}

		// Голые числа (фракция "10-20" vs "5-10", размер, толщина) — если у
		// обеих сторон есть числовые токены и ни один набор не содержит
		// другой целиком, числа конфликтуют (не просто "у одной стороны
		// подробностей больше") — это разные товары.
		if ( starter_pu_has_digit_conflict( $needle_tokens, $candidate_tokens ) ) {
			continue;
		}

		$intersection = count( array_intersect( $needle_tokens, $candidate_tokens ) );
		$union        = count( array_unique( array_merge( $needle_tokens, $candidate_tokens ) ) );
		$jaccard      = $union > 0 ? $intersection / $union : 0.0;

		// Коэффициент включения (intersection / меньшее из множеств) — не
		// штрафует за то, что у одной из сторон название длиннее за счёт
		// технических подробностей (номер ГОСТа, "класс", единицы измерения
		// и т.п.), которых просто нет в более коротком каталожном названии.
		$min_size = min( count( $needle_tokens ), count( $candidate_tokens ) );
		$overlap  = $min_size > 0 ? $intersection / $min_size : 0.0;

		similar_text( $norm, $candidate_norm, $percent );
		$text_score = $percent / 100;

		// Включение (overlap) весит больше остальных: короткое каталожное
		// название почти всегда — подмножество более длинного/подробного
		// названия с сайта-источника (номер ГОСТа, класс, единицы измерения),
		// и наказывать за эту разницу в длине не нужно. Числовые/марочные
		// конфликты уже отсеяны выше — здесь остаётся сравнивать по смыслу.
		$score = ( $overlap * 0.6 ) + ( $jaccard * 0.15 ) + ( $text_score * 0.25 );

		if ( $score > $best_score ) {
			$best_score = $score;
			$best_id    = $pid;
		}
	}

	if ( null === $best_id || $best_score < $min_score ) {
		return null;
	}

	return [ 'id' => $best_id, 'score' => $best_score ];
}

/**
 * true, если у обеих сторон есть токен вида "буквы+цифры" с одинаковым
 * буквенным префиксом, но разными цифрами ("м500" / "м400", "с0" / "с1",
 * "д20" / "д0") — явный признак разных марок/классов одного семейства,
 * а не просто другого написания того же товара.
 *
 * @param string[] $tokens_a
 * @param string[] $tokens_b
 */
function starter_pu_has_grade_conflict( array $tokens_a, array $tokens_b ): bool {
	$signature = static function ( array $tokens ): array {
		$out = [];
		foreach ( $tokens as $t ) {
			if ( preg_match( '/^([a-zа-я]+)(\d+)$/u', $t, $m ) ) {
				$out[ $m[1] ][ $m[2] ] = true;
			}
		}
		return $out;
	};

	$sig_a = $signature( $tokens_a );
	$sig_b = $signature( $tokens_b );

	foreach ( $sig_a as $prefix => $nums ) {
		if ( isset( $sig_b[ $prefix ] ) && ! array_intersect_key( $nums, $sig_b[ $prefix ] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * true, если у обеих сторон есть "голые" числа (фракция, толщина, размер —
 * "10-20" vs "5-10", "600x600" vs "600x1200") и ни один набор чисел не
 * содержит другой целиком. Если у стороны просто нет чисел вовсе (например,
 * в коротком каталожном названии нет номера ГОСТа) — это не конфликт,
 * а нормальная асимметрия подробности названий.
 *
 * @param string[] $tokens_a
 * @param string[] $tokens_b
 */
function starter_pu_has_digit_conflict( array $tokens_a, array $tokens_b ): bool {
	$digits_a = array_values( array_filter( $tokens_a, 'ctype_digit' ) );
	$digits_b = array_values( array_filter( $tokens_b, 'ctype_digit' ) );

	if ( empty( $digits_a ) || empty( $digits_b ) ) {
		return false;
	}

	$a_in_b = ! array_diff( $digits_a, $digits_b );
	$b_in_a = ! array_diff( $digits_b, $digits_a );

	return ! $a_in_b && ! $b_in_a;
}
