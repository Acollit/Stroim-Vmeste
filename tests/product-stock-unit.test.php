<?php
require __DIR__ . '/../docker/theme/inc/helpers.php';

$cases = [
	[ 'за м² · 4 шт. в коробке', [], '', 'м²' ],
	[ '20,80 ₽ за кг', [], '', 'шт.' ],
	[ '', [ 'Керамогранит' ], '', 'м²' ],
	[ '', [ 'Штукатурка' ], '', 'шт.' ],
	[ 'за кг', [], '', 'кг' ],
	[ 'пог.м.', [], '', 'пог.м' ],
	[ '', [ 'Uncategorized' ], 'Керамогранит Мистери Гриджио серый', 'м²' ],
];

foreach ( $cases as [ $unit_label, $categories, $product_name, $expected ] ) {
	$actual = starter_product_stock_unit( $unit_label, $categories, $product_name );

	if ( $actual !== $expected ) {
		fwrite( STDERR, "Expected {$expected}, got {$actual}\n" );
		exit( 1 );
	}
}

echo count( $cases ) . " stock-unit cases passed\n";
