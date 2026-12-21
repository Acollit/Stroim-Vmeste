<?php



defined( 'ABSPATH' ) || exit;

global $product;

if ( ! comments_open() ) {
	return;
}

$review_count  = (int) $product->get_review_count();
$average       = (float) $product->get_average_rating();
$rating_counts = $product->get_rating_counts();
$average_round = (int) round( $average );

$reviews = get_comments(
	[
		'post_id' => $product->get_id(),
		'status'  => 'approve',
		'parent'  => 0,
		'orderby' => 'comment_date_gmt',
		'order'   => 'DESC',
	]
);

$replies_count = 0;
$photo_count   = 0;

foreach ( $reviews as $review ) {
	if ( get_comments( [ 'parent' => $review->comment_ID, 'status' => 'approve', 'count' => true ] ) ) {
		++$replies_count;
	}

	if ( get_comment_meta( $review->comment_ID, 'wc_review_images', true ) ) {
		++$photo_count;
	}
}


$visible_limit = 5;
$hidden_count  = max( 0, count( $reviews ) - $visible_limit );
?>
<div class="review-summary">
	<div class="review-summary__score">
		<p class="review-summary__value"><?php echo esc_html( number_format_i18n( $average, 1 ) ); ?></p>
		<p class="review-stars">
			<?php for ( $star = 1; $star <= 5; $star++ ) : ?>
				<span class="<?php echo $star <= $average_round ? 'review-stars__on' : 'review-stars__off'; ?>">★</span>
			<?php endfor; ?>
		</p>
		<p class="review-summary__count">
			<?php echo esc_html( number_format_i18n( $review_count ) . ' ' . starter_plural_otzyv( $review_count ) ); ?>
			<?php if ( $photo_count ) : ?>
				· <?php echo esc_html( number_format_i18n( $photo_count ) ); ?> с фото
			<?php endif; ?>
		</p>
	</div>

	<div class="review-summary__bars">
		<?php
		for ( $star = 5; $star >= 1; $star-- ) :
			$star_count = isset( $rating_counts[ $star ] ) ? (int) $rating_counts[ $star ] : 0;
			$percent    = $review_count ? (int) round( $star_count / $review_count * 100 ) : 0;
			?>
			<div class="review-bar">
				<span class="review-bar__label"><?php echo esc_html( $star ); ?> ★</span>
				<span class="review-bar__track"><span class="review-bar__fill" style="width: <?php echo esc_attr( $percent ); ?>%;"></span></span>
				<span class="review-bar__count"><?php echo esc_html( number_format_i18n( $star_count ) ); ?></span>
			</div>
		<?php endfor; ?>
	</div>

	<div class="review-summary__cta">
		<button class="btn btn--red" type="button" data-review-toggle="review_form_wrapper">Написать отзыв</button>
		<p class="review-summary__hint">Отзыв можно оставить после покупки этого товара.</p>
	</div>
</div>

<div class="review-filters">
	<button class="review-filters__chip review-filters__chip--active btn-reset" type="button">Все отзывы</button>
	<?php if ( $photo_count ) : ?>
		<button class="review-filters__chip btn-reset" type="button">С фото · <?php echo esc_html( number_format_i18n( $photo_count ) ); ?></button>
	<?php endif; ?>
	<?php if ( ! empty( $rating_counts[5] ) ) : ?>
		<button class="review-filters__chip btn-reset" type="button">5 звёзд · <?php echo esc_html( number_format_i18n( (int) $rating_counts[5] ) ); ?></button>
	<?php endif; ?>
	<?php if ( $replies_count ) : ?>
		<button class="review-filters__chip btn-reset" type="button">С ответом магазина</button>
	<?php endif; ?>
	<span class="review-filters__spacer"></span>
	<button class="review-sort btn-reset" type="button">
		Сначала новые
		<i class="review-sort__arrow" aria-hidden="true"></i>
	</button>
</div>

<div class="review-list">
	<?php if ( ! $reviews ) : ?>
		<p class="review-list__empty">Пока нет отзывов — станьте первым, кто расскажет о товаре.</p>
	<?php else : ?>
		<?php
		foreach ( $reviews as $index => $review ) :
			$rating   = (int) get_comment_meta( $review->comment_ID, 'rating', true );
			$rating   = $rating ? $rating : 5;
			$verified = get_option( 'woocommerce_review_rating_verification_label' ) === 'yes' && wc_customer_bought_product( $review->comment_author_email, $review->user_id, $product->get_id() );

			$name_parts = preg_split( '/\s+/u', trim( (string) $review->comment_author ) ) ?: [];
			$initials   = '';
			foreach ( array_slice( $name_parts, 0, 2 ) as $part ) {
				$part = trim( (string) $part );
				if ( '' === $part ) {
					continue;
				}
				$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
			}

			$replies   = get_comments( [ 'parent' => $review->comment_ID, 'status' => 'approve' ] );
			$is_hidden = $index >= $visible_limit;
			?>
			<article class="review-card<?php echo $is_hidden ? ' is-hidden' : ''; ?>">
				<div class="review-card__head">
					<div class="review-card__avatar"><?php echo esc_html( $initials ); ?></div>
					<div class="review-card__who">
						<p class="review-card__name"><?php echo esc_html( $review->comment_author ); ?></p>
						<?php if ( $verified ) : ?>
							<p class="review-card__meta">покупка подтверждена</p>
						<?php endif; ?>
					</div>
					<div class="review-card__rating">
						<p class="review-stars">
							<span class="review-stars__on"><?php echo esc_html( str_repeat( '★', $rating ) ); ?></span><span class="review-stars__off"><?php echo esc_html( str_repeat( '★', 5 - $rating ) ); ?></span>
						</p>
						<p class="review-card__date"><?php echo esc_html( get_comment_date( 'j F Y', $review ) ); ?></p>
					</div>
				</div>

				<div class="review-card__text"><?php echo wp_kses_post( get_comment_text( $review ) ); ?></div>

				<?php foreach ( $replies as $reply ) : ?>
					<div class="review-card__reply">
						<p class="review-card__reply-title">Строим вместе — ответ магазина</p>
						<p class="review-card__reply-text"><?php echo wp_kses_post( get_comment_text( $reply ) ); ?></p>
					</div>
				<?php endforeach; ?>

				<div class="review-card__helpful">
					<span class="review-card__helpful-label">Отзыв полезен?</span>
					<button class="review-card__helpful-btn btn-reset" type="button">Да</button>
					<button class="review-card__helpful-btn btn-reset" type="button">Нет</button>
				</div>
			</article>
		<?php endforeach; ?>
	<?php endif; ?>
</div>

<?php if ( $hidden_count ) : ?>
	<div class="review-more">
		<button class="btn btn--outline-dark" type="button" data-review-more>Показать ещё <?php echo esc_html( number_format_i18n( $hidden_count ) . ' ' . starter_plural_otzyv( $hidden_count ) ); ?></button>
	</div>
<?php endif; ?>

<?php

if ( get_option( 'woocommerce_review_rating_verification_required' ) === 'no' || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) :
	?>
	<div id="review_form_wrapper" class="review-form is-hidden">
		<div id="review_form">
			<?php
			$commenter    = wp_get_current_commenter();
			$comment_form = [
				'title_reply'         => esc_html__( 'Оставить отзыв', 'starter' ),
				'title_reply_to'      => esc_html__( 'Ответить %s', 'starter' ),
				'title_reply_before'  => '<p id="reply-title" class="review-form__title">',
				'title_reply_after'   => '</p>',
				'comment_notes_after' => '',
				'label_submit'        => esc_html__( 'Отправить отзыв', 'starter' ),
				'class_submit'        => 'btn btn--red',
				'logged_in_as'        => '',
				'comment_field'       => '',
			];

			$name_email_required = (bool) get_option( 'require_name_email', 1 );
			$fields              = [
				'author' => [
					'label'        => esc_html__( 'Имя', 'starter' ),
					'type'         => 'text',
					'value'        => $commenter['comment_author'],
					'required'     => $name_email_required,
					'autocomplete' => 'name',
				],
				'email'  => [
					'label'        => esc_html__( 'Email', 'starter' ),
					'type'         => 'email',
					'value'        => $commenter['comment_author_email'],
					'required'     => $name_email_required,
					'autocomplete' => 'email',
				],
			];

			$comment_form['fields'] = [];

			foreach ( $fields as $key => $field ) {
				$field_html  = '<p class="comment-form-' . esc_attr( $key ) . '">';
				$field_html .= '<label for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] );

				if ( $field['required'] ) {
					$field_html .= '&nbsp;<span class="required">*</span>';
				}

				$field_html .= '</label><input id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" type="' . esc_attr( $field['type'] ) . '" autocomplete="' . esc_attr( $field['autocomplete'] ) . '" value="' . esc_attr( $field['value'] ) . '" size="30" ' . ( $field['required'] ? 'required' : '' ) . ' /></p>';

				$comment_form['fields'][ $key ] = $field_html;
			}

			$account_page_url = wc_get_page_permalink( 'myaccount' );
			if ( $account_page_url ) {
				$comment_form['must_log_in'] = '<p class="must-log-in">' . sprintf( esc_html__( 'Чтобы оставить отзыв, %1$sвойдите%2$s.', 'starter' ), '<a href="' . esc_url( $account_page_url ) . '">', '</a>' ) . '</p>';
			}

			if ( wc_review_ratings_enabled() ) {
				$comment_form['comment_field'] = '<div class="comment-form-rating"><label for="rating" id="comment-form-rating-label">' . esc_html__( 'Ваша оценка', 'starter' ) . ( wc_review_ratings_required() ? '&nbsp;<span class="required">*</span>' : '' ) . '</label><select name="rating" id="rating" required>
					<option value="">' . esc_html__( 'Оцените…', 'starter' ) . '</option>
					<option value="5">' . esc_html__( 'Отлично', 'starter' ) . '</option>
					<option value="4">' . esc_html__( 'Хорошо', 'starter' ) . '</option>
					<option value="3">' . esc_html__( 'Средне', 'starter' ) . '</option>
					<option value="2">' . esc_html__( 'Так себе', 'starter' ) . '</option>
					<option value="1">' . esc_html__( 'Плохо', 'starter' ) . '</option>
				</select></div>';
			}

			$comment_form['comment_field'] .= '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Ваш отзыв', 'starter' ) . '&nbsp;<span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" required></textarea></p>';

			comment_form( apply_filters( 'woocommerce_product_review_comment_form_args', $comment_form ) );
			?>
		</div>
	</div>
<?php else : ?>
	<p class="review-form__verification">Только авторизованные покупатели, которые приобрели этот товар, могут оставить отзыв.</p>
<?php endif; ?>
