<?php

$attribute_filters = $args['attribute_filters'] ?? [];
$selected_tax       = $args['selected_tax'] ?? [];
?>
<?php foreach ( $attribute_filters as $filter ) : ?>
	<div class="filters__group" data-accordion>
		<button class="filters__head btn-reset" type="button" data-accordion-btn aria-expanded="false">
			<?php echo esc_html( $filter['label'] ); ?>
			<i class="filters__head-rule" aria-hidden="true"></i>
			<img class="filters__chevron" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-chevron-down.svg' ) ); ?>" width="14" height="14" alt="">
		</button>
		<div class="filters__body" data-accordion-body>
			<?php if ( $filter['is_color'] ) : ?>
				<div class="filters__colors">
					<?php foreach ( $filter['options'] as $option ) : ?>
						<label class="filters__color" style="--swatch: <?php echo esc_attr( starter_get_swatch_color( $option['term_id'] ) ); ?>">
							<input class="filters__color-input" type="checkbox" name="pa[<?php echo esc_attr( $filter['key'] ); ?>][]" value="<?php echo esc_attr( $option['value'] ); ?>" <?php checked( in_array( $option['value'], $selected_tax[ $filter['key'] ] ?? [], true ) ); ?>>
							<span class="filters__color-ring" aria-hidden="true"></span>
							<span class="visually-hidden"><?php echo esc_html( $option['label'] ); ?> (<?php echo esc_html( $option['count'] ); ?>)</span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<?php foreach ( $filter['options'] as $option ) :
					$field_name = 'pa[' . $filter['key'] . '][]';
					$is_checked = in_array( $option['value'], $selected_tax[ $filter['key'] ] ?? [], true );
					?>
					<label class="checkbox">
						<input class="checkbox__input" type="checkbox" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo esc_attr( $option['value'] ); ?>" <?php checked( $is_checked ); ?>>
						<span class="checkbox__box"></span>
						<span class="checkbox__label"><?php echo esc_html( $option['label'] ); ?></span>
						<span class="checkbox__count"><?php echo esc_html( $option['count'] ); ?></span>
					</label>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
<?php endforeach; ?>
