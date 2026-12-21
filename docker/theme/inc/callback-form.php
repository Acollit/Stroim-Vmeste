<?php



add_filter( 'wpcf7_autop_or_not', '__return_false' );

const STARTER_CALLBACK_FORM_TITLE = 'Обратный звонок';
const STARTER_CALLBACK_FORM_OPTION = 'starter_callback_form_id';

add_action( 'init', function (): void {
	if ( ! function_exists( 'wpcf7_save_contact_form' ) || ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}

	$form_id = absint( get_option( STARTER_CALLBACK_FORM_OPTION ) );

	if ( $form_id && 'wpcf7_contact_form' === get_post_type( $form_id ) ) {
		return;
	}

	foreach ( WPCF7_ContactForm::find() as $contact_form ) {
		if ( STARTER_CALLBACK_FORM_TITLE === $contact_form->title() ) {
			update_option( STARTER_CALLBACK_FORM_OPTION, $contact_form->id() );
			return;
		}
	}

	$template = WPCF7_ContactForm::get_template( [
		'title'  => STARTER_CALLBACK_FORM_TITLE,
		'locale' => 'ru_RU',
	] );
	$properties = $template->get_properties();
	$mail       = $properties['mail'];
	$mail['recipient'] = '[_site_admin_email]';
	$mail['subject']   = '[_site_title] — заявка на обратный звонок';
	$mail['body']      = "Заявка на обратный звонок\nИмя: [your-name]\nТелефон: [your-phone]";

	$form = sprintf(
		'<label class="modal__field"><span class="modal__label">Ваше имя</span>[text* your-name class:modal__input autocomplete:name placeholder "Как к вам обращаться"]</label>
<label class="modal__field"><span class="modal__label">Телефон</span>[tel* your-phone class:modal__input autocomplete:tel placeholder "+7 (___) ___-__-__"]</label>
[acceptance privacy-consent class:callback-modal__consent-input]Согласен на обработку персональных данных по <a href="%1$s">политике конфиденциальности</a>[/acceptance]
[submit class:btn class:btn--red class:callback-modal__submit "Жду звонка"]',
		esc_url( starter_url( 'privacy' ) )
	);

	$contact_form = wpcf7_save_contact_form( [
		'title'  => STARTER_CALLBACK_FORM_TITLE,
		'locale' => 'ru_RU',
		'form'   => $form,
		'mail'   => $mail,
	] );

	if ( ! $contact_form || ! $contact_form->id() ) {
		error_log( 'Unable to create the callback Contact Form 7 form.' );
		return;
	}

	update_option( STARTER_CALLBACK_FORM_OPTION, $contact_form->id() );
}, 20 );

function starter_callback_form_id(): int {
	$form_id = absint( get_option( STARTER_CALLBACK_FORM_OPTION ) );

	return $form_id && 'wpcf7_contact_form' === get_post_type( $form_id ) ? $form_id : 0;
}
