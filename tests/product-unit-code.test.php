<?php
require __DIR__ . '/../docker/theme/inc/helpers.php';

$cases = [
	[ 'за м² · 4 шт. в коробке', [], '', 'м²' ],
	[ '20,80 ₽ за кг', [], '', 'шт' ],
	[ '', [ 'Керамогранит' ], '', 'м²' ],
	[ '', [ 'Штукатурка' ], '', 'шт' ],
	[ 'за кг', [], '', 'кг' ],
	[ '', [ 'Uncategorized' ], 'Керамогранит Мистери Гриджио серый', 'м²' ],
	[ 'за полотно', [], '', 'шт' ],
	[ 'пог.м.', [], '', 'пог.м' ],
	[ 'м²', [], '', 'м²' ],
	[ 'шт', [], '', 'шт' ],
	[ 'кг', [], '', 'кг' ],
];

foreach ( $cases as [ $unit_label, $categories, $product_name, $expected ] ) {
	$actual = starter_product_unit_code( $unit_label, $categories, $product_name );

	if ( $actual !== $expected ) {
		fwrite( STDERR, "Expected {$expected}, got {$actual}\n" );
		exit( 1 );
	}
}

echo count( $cases ) . " unit-code cases passed\n";
