<?php



defined( 'ABSPATH' ) || exit;

add_action( 'acf/init', function (): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$front_page_location = [ [ [ 'param' => 'page_type', 'operator' => '==', 'value' => 'front_page' ] ] ];

	acf_add_local_field_group( [
		'key'      => 'group_starter_front_hero',
		'title'    => 'Главная — Hero (верхний баннер)',
		'fields'   => [
			[
				'key'   => 'field_starter_front_hero_kicker',
				'label' => 'Надпись над заголовком',
				'name'  => 'front_hero_kicker',
				'type'  => 'text',
			],
			[
				'key'   => 'field_starter_front_hero_title',
				'label' => 'Заголовок',
				'name'  => 'front_hero_title',
				'type'  => 'text',
			],
			[
				'key'   => 'field_starter_front_hero_text',
				'label' => 'Текст',
				'name'  => 'front_hero_text',
				'type'  => 'textarea',
				'rows'  => 2,
			],
			[
				'key'   => 'field_starter_front_hero_btn',
				'label' => 'Текст кнопки',
				'name'  => 'front_hero_btn',
				'type'  => 'text',
			],
		],
		'location' => $front_page_location,
		'menu_order' => 1,
	] );

	acf_add_local_field_group( [
		'key'      => 'group_starter_front_doors',
		'title'    => 'Главная — Карточки «Физлицам / Юрлицам»',
		'fields'   => [
			[
				'key'        => 'field_starter_front_doors_personal',
				'label'      => 'Карточка «Физическим лицам»',
				'name'       => 'front_doors_personal',
				'type'       => 'group',
				'sub_fields' => [
					[ 'key' => 'field_starter_front_doors_personal_label', 'label' => 'Подпись', 'name' => 'label', 'type' => 'text' ],
					[ 'key' => 'field_starter_front_doors_personal_title', 'label' => 'Заголовок', 'name' => 'title', 'type' => 'text' ],
					[ 'key' => 'field_starter_front_doors_personal_text', 'label' => 'Текст', 'name' => 'text', 'type' => 'textarea', 'rows' => 2 ],
					[ 'key' => 'field_starter_front_doors_personal_link', 'label' => 'Текст ссылки', 'name' => 'link_text', 'type' => 'text' ],
				],
			],
			[
				'key'        => 'field_starter_front_doors_business',
				'label'      => 'Карточка «Юридическим лицам»',
				'name'       => 'front_doors_business',
				'type'       => 'group',
				'sub_fields' => [
					[ 'key' => 'field_starter_front_doors_business_label', 'label' => 'Подпись', 'name' => 'label', 'type' => 'text' ],
					[ 'key' => 'field_starter_front_doors_business_title', 'label' => 'Заголовок', 'name' => 'title', 'type' => 'text' ],
					[ 'key' => 'field_starter_front_doors_business_text', 'label' => 'Текст', 'name' => 'text', 'type' => 'textarea', 'rows' => 2 ],
					[ 'key' => 'field_starter_front_doors_business_link', 'label' => 'Текст ссылки', 'name' => 'link_text', 'type' => 'text' ],
				],
			],
		],
		'location'   => $front_page_location,
		'menu_order' => 2,
	] );

	$benefit_fields = [];
	for ( $i = 1; $i <= 4; $i++ ) {
		$benefit_fields[] = [
			'key'        => "field_starter_front_benefit_{$i}",
			'label'      => "Преимущество {$i}",
			'name'       => "benefit_{$i}",
			'type'       => 'group',
			'sub_fields' => [
				[ 'key' => "field_starter_front_benefit_{$i}_title", 'label' => 'Заголовок', 'name' => 'title', 'type' => 'text' ],
				[ 'key' => "field_starter_front_benefit_{$i}_desc", 'label' => 'Описание', 'name' => 'desc', 'type' => 'text' ],
			],
		];
	}

	acf_add_local_field_group( [
		'key'        => 'group_starter_front_benefits',
		'title'      => 'Главная — Полоса преимуществ',
		'fields'     => $benefit_fields,
		'location'   => $front_page_location,
		'menu_order' => 3,
	] );

	acf_add_local_field_group( [
		'key'      => 'group_starter_front_promo',
		'title'    => 'Главная — Промо-карточка «Скидка для юрлиц»',
		'fields'   => [
			[ 'key' => 'field_starter_front_promo_label', 'label' => 'Подпись', 'name' => 'front_promo_label', 'type' => 'text' ],
			[ 'key' => 'field_starter_front_promo_title', 'label' => 'Заголовок', 'name' => 'front_promo_title', 'type' => 'text' ],
			[ 'key' => 'field_starter_front_promo_text', 'label' => 'Текст', 'name' => 'front_promo_text', 'type' => 'textarea', 'rows' => 2 ],
			[ 'key' => 'field_starter_front_promo_btn', 'label' => 'Текст кнопки', 'name' => 'front_promo_btn', 'type' => 'text' ],
			[
				'key'          => 'field_starter_front_promo_btn_link',
				'label'        => 'Ссылка кнопки',
				'name'         => 'front_promo_btn_link',
				'type'         => 'text',
				'instructions' => 'Обычный адрес (https://...) — кнопка ведёт на страницу. Якорная ссылка вида #callback-modal — кнопка откроет всплывающее окно с этим id вместо перехода (например, #callback-modal открывает форму обратного звонка). Если оставить пустым, используется стандартный адрес страницы «Юрлицам».',
			],
		],
		'location'   => $front_page_location,
		'menu_order' => 4,
	] );

	acf_add_local_field_group( [
		'key'      => 'group_starter_front_about',
		'title'    => 'Главная — Блок «О компании»',
		'fields'   => [
			[ 'key' => 'field_starter_front_about_title', 'label' => 'Заголовок', 'name' => 'front_about_title', 'type' => 'text' ],
			[
				'key'          => 'field_starter_front_about_text',
				'label'        => 'Текст',
				'name'         => 'front_about_text',
				'type'         => 'textarea',
				'instructions' => 'Каждый абзац — с новой строки.',
				'rows'         => 6,
			],
			[ 'key' => 'field_starter_front_about_btn', 'label' => 'Текст кнопки', 'name' => 'front_about_btn', 'type' => 'text' ],
			[ 'key' => 'field_starter_front_about_stat_year', 'label' => 'Год основания', 'name' => 'front_about_stat_year', 'type' => 'text' ],
			[ 'key' => 'field_starter_front_about_stat_stores', 'label' => 'Складов в городе', 'name' => 'front_about_stat_stores', 'type' => 'text' ],
			[ 'key' => 'field_starter_front_about_stat_brands', 'label' => 'Брендов-поставщиков', 'name' => 'front_about_stat_brands', 'type' => 'text' ],
		],
		'location'   => $front_page_location,
		'menu_order' => 5,
	] );
} );



function starter_front_field( string $name, $default = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $default;
	}

	$front_page_id = (int) get_option( 'page_on_front' );

	if ( ! $front_page_id ) {
		return $default;
	}

	$value = get_field( $name, $front_page_id );

	return ( '' === $value || null === $value || false === $value ) ? $default : $value;
}
