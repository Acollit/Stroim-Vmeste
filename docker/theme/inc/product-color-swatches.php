<?php

defined( 'ABSPATH' ) || exit;

function starter_get_swatch_color( int $term_id ): string {
	$color = get_term_meta( $term_id, '_swatch_color', true );

	return $color ?: '#c7c2bb';
}

add_action( 'pa_color_add_form_fields', function (): void { ?>
	<div class="form-field">
		<label for="starter-swatch-color">Цвет свотча</label>
		<input type="color" id="starter-swatch-color" name="starter_swatch_color" value="#c7c2bb">
		<p>Кружок, которым термин показывается в выборе цвета на карточке товара.</p>
	</div>
<?php } );

add_action( 'pa_color_edit_form_fields', function ( WP_Term $term ): void {
	$color = starter_get_swatch_color( $term->term_id );
	?>
	<tr class="form-field">
		<th scope="row"><label for="starter-swatch-color">Цвет свотча</label></th>
		<td>
			<input type="color" id="starter-swatch-color" name="starter_swatch_color" value="<?php echo esc_attr( $color ); ?>">
			<p class="description">Кружок, которым термин показывается в выборе цвета на карточке товара.</p>
		</td>
	</tr>
	<?php
} );

add_action( 'created_pa_color', 'starter_save_swatch_color' );
add_action( 'edited_pa_color', 'starter_save_swatch_color' );

function starter_save_swatch_color( int $term_id ): void {
	if ( ! isset( $_POST['starter_swatch_color'] ) ) {
		return;
	}

	$color = sanitize_hex_color( wp_unslash( $_POST['starter_swatch_color'] ) );

	if ( $color ) {
		update_term_meta( $term_id, '_swatch_color', $color );
	}
}
