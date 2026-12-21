<?php

const STARTER_B2B_FORM_TITLE  = 'B2B заявка';
const STARTER_B2B_FORM_OPTION = 'starter_b2b_form_id';

const STARTER_B2B_FORM_VERSION = 2;
const STARTER_B2B_FORM_VERSION_OPTION = 'starter_b2b_form_version';

add_action( 'init', function (): void {
	if ( ! function_exists( 'wpcf7_save_contact_form' ) || ! class_exists( 'WPCF7_ContactForm' ) ) {
		return;
	}

	$form_id = absint( get_option( STARTER_B2B_FORM_OPTION ) );

	if ( $form_id && 'wpcf7_contact_form' === get_post_type( $form_id ) ) {
		if ( (int) get_option( STARTER_B2B_FORM_VERSION_OPTION ) === STARTER_B2B_FORM_VERSION ) {
			return;
		}

		starter_b2b_apply_form_definition( $form_id );
		update_option( STARTER_B2B_FORM_VERSION_OPTION, STARTER_B2B_FORM_VERSION );
		return;
	}

	foreach ( WPCF7_ContactForm::find() as $contact_form ) {
		if ( STARTER_B2B_FORM_TITLE === $contact_form->title() ) {
			update_option( STARTER_B2B_FORM_OPTION, $contact_form->id() );
			starter_b2b_apply_form_definition( $contact_form->id() );
			update_option( STARTER_B2B_FORM_VERSION_OPTION, STARTER_B2B_FORM_VERSION );
			return;
		}
	}

	$contact_form = starter_b2b_create_form();

	if ( ! $contact_form || ! $contact_form->id() ) {
		error_log( 'Unable to create the B2B Contact Form 7 form.' );
		return;
	}

	update_option( STARTER_B2B_FORM_OPTION, $contact_form->id() );
	update_option( STARTER_B2B_FORM_VERSION_OPTION, STARTER_B2B_FORM_VERSION );
}, 20 );

function starter_b2b_form_definition(): array {
	$template   = WPCF7_ContactForm::get_template( [
		'title'  => STARTER_B2B_FORM_TITLE,
		'locale' => 'ru_RU',
	] );
	$properties = $template->get_properties();
	$mail       = $properties['mail'];

	$mail['recipient'] = '[_site_admin_email]';
	$mail['subject']   = '[_site_title] — заявка B2B — [your-name]';
	$mail['body']      = "Имя: [your-name]\nТелефон: [your-phone]\nКомпания/ИНН: [your-company]";

	$form = '<p class="b2b-form__hint">Перезвоним в течение рабочего дня.</p>

<div class="b2b-form__field">
	<label class="b2b-form__label" for="b2b-name">Имя *</label>
	[text* your-name id:b2b-name class:b2b-form__input autocomplete:name placeholder "Как к вам обращаться"]
</div>
<div class="b2b-form__field">
	<label class="b2b-form__label" for="b2b-phone">Телефон *</label>
	[tel* your-phone id:b2b-phone class:b2b-form__input autocomplete:tel placeholder "+7 (___) ___-__-__"]
</div>
<div class="b2b-form__field">
	<label class="b2b-form__label" for="b2b-company">Компания или ИНН</label>
	[text your-company id:b2b-company class:b2b-form__input placeholder "Необязательно"]
</div>

[submit class:b2b-form__submit class:btn-reset "Отправить заявку"]

<label class="b2b-form__consent">
	[acceptance consent class:b2b-form__consent-input]Согласен на обработку персональных данных[/acceptance]
</label>';

	return [ 'form' => $form, 'mail' => $mail ];
}

function starter_b2b_create_form(): ?WPCF7_ContactForm {
	$definition = starter_b2b_form_definition();

	return wpcf7_save_contact_form( [
		'title'  => STARTER_B2B_FORM_TITLE,
		'locale' => 'ru_RU',
		'form'   => $definition['form'],
		'mail'   => $definition['mail'],
	] );
}

function starter_b2b_apply_form_definition( int $form_id ): void {
	$contact_form = WPCF7_ContactForm::get_instance( $form_id );

	if ( ! $contact_form ) {
		return;
	}

	$definition = starter_b2b_form_definition();

	$contact_form->set_properties( [ 'form' => $definition['form'], 'mail' => $definition['mail'] ] );
	$contact_form->save();
}

function starter_b2b_form_id(): int {
	$form_id = absint( get_option( STARTER_B2B_FORM_OPTION ) );

	return $form_id && 'wpcf7_contact_form' === get_post_type( $form_id ) ? $form_id : 0;
}

add_action( 'wpcf7_before_send_mail', function ( WPCF7_ContactForm $contact_form ): void {
	if ( STARTER_B2B_FORM_TITLE !== $contact_form->title() ) {
		return;
	}

	$submission = WPCF7_Submission::get_instance();

	if ( ! $submission ) {
		return;
	}

	$data    = $submission->get_posted_data();
	$name    = sanitize_text_field( $data['your-name'] ?? '' );
	$phone   = sanitize_text_field( $data['your-phone'] ?? '' );
	$company = sanitize_text_field( $data['your-company'] ?? '' );

	if ( '' === $name || '' === $phone ) {
		return;
	}

	$lead_id = wp_insert_post( [
		'post_type'   => 'b2b_lead',
		'post_title'  => $name . ' · ' . $phone,
		'post_status' => 'publish',
	] );

	if ( $lead_id && ! is_wp_error( $lead_id ) ) {
		update_post_meta( $lead_id, 'phone', $phone );
		update_post_meta( $lead_id, 'company', $company );
	}
} );
