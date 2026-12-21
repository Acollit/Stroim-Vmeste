<?php

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_customer_login_form' );

$view = 'login';
if ( isset( $_POST['register'] ) || ( isset( $_GET['view'] ) && 'register' === $_GET['view'] ) ) {
	$view = 'register';
}

$is_legal_type = isset( $_POST['reg_account_type'] ) && 'legal' === $_POST['reg_account_type'];

$reg_value = function ( string $key ): string {
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? esc_attr( wp_unslash( $_POST[ $key ] ) ) : '';
};

?>

<div class="container">
<nav class="breadcrumbs" aria-label="Хлебные крошки">
	<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
	<span class="breadcrumbs__sep">/</span>
	<span class="breadcrumbs__current"><?php echo 'register' === $view ? 'Регистрация' : 'Вход'; ?></span>
</nav>

<?php wc_print_notices(); ?>

<div class="auth">
	<input class="visually-hidden" type="radio" name="auth-view" id="auth-view-login" <?php checked( 'login', $view ); ?>>
	<input class="visually-hidden" type="radio" name="auth-view" id="auth-view-register" <?php checked( 'register', $view ); ?>>

	<div class="auth-view auth-view--login">
		<div class="auth-card">
			<div class="auth-card__head">
				<h1 class="auth-card__title">Вход в личный кабинет</h1>
				<p class="auth-card__lead">Введите email и пароль</p>
			</div>

			<form class="woocommerce-form woocommerce-form-login login" method="post">
				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<div class="auth-card__fields">
					<div class="form-field">
						<label class="form-field__label" for="username">Email или логин</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="text" id="username" name="username" autocomplete="username" value="<?php echo $reg_value( 'username' ); ?>" required>
						</div>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="password">Пароль</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="password" id="password" name="password" autocomplete="current-password" required>
							<button class="form-field__toggle btn-reset" type="button" aria-label="Показать пароль">
								<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-eye-closed.svg' ) ); ?>" width="24" height="24" alt="">
							</button>
						</div>
					</div>
				</div>

				<?php do_action( 'woocommerce_login_form' ); ?>
				<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>

				<button class="auth-card__submit btn-reset" type="submit" name="login" value="Войти">Войти</button>

				<div class="auth-card__foot">
					<a class="auth-card__foot-link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Забыли пароль?</a>
					<div class="auth-card__foot-row">
						<span class="auth-card__foot-muted">Нет аккаунта?</span>
						<label class="auth-card__foot-link auth-card__foot-link--toggle" for="auth-view-register">Зарегистрироваться</label>
					</div>
				</div>

				<?php do_action( 'woocommerce_login_form_end' ); ?>
			</form>
		</div>

		<?php get_template_part( 'template-parts/auth-benefits' ); ?>
	</div>

	<div class="auth-view auth-view--register">
		<input class="visually-hidden checkout-option-input" type="radio" name="reg-type" id="reg-type-individual" <?php checked( false, $is_legal_type ); ?>>
		<input class="visually-hidden checkout-option-input" type="radio" name="reg-type" id="reg-type-legal" <?php checked( true, $is_legal_type ); ?>>

		<div class="auth-card">
			<div class="auth-card__head">
				<h1 class="auth-card__title">Регистрация</h1>
				<p class="auth-card__lead">Сначала выберите тип аккаунта — от этого зависят поля и условия оплаты.</p>
			</div>

			<form method="post" class="woocommerce-form woocommerce-form-register register">
				<?php do_action( 'woocommerce_register_form_start' ); ?>

				<div class="auth-card__type">
					<label class="checkout-option" for="reg-type-individual">
						<span class="checkout-option__radio"></span>
						<span class="checkout-option__text">
							<span class="checkout-option__name">Физическое лицо</span>
						</span>
					</label>
					<label class="checkout-option" for="reg-type-legal">
						<span class="checkout-option__radio"></span>
						<span class="checkout-option__text">
							<span class="checkout-option__name">Юридическое лицо</span>
						</span>
					</label>
				</div>

				<div class="auth-card__fields register-fields--individual">
					<div class="form-field">
						<label class="form-field__label" for="reg-name">Имя</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="text" id="reg-name" name="reg_name" placeholder="Андрей Марканич" value="<?php echo $reg_value( 'reg_name' ); ?>">
						</div>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-phone">Телефон</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="tel" id="reg-phone" name="reg_phone" placeholder="+7 920 340-12-08" value="<?php echo $reg_value( 'reg_phone' ); ?>">
						</div>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-email">Email</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="email" id="reg-email" name="reg_email_individual" autocomplete="email" placeholder="Нужен для входа и чеков" value="<?php echo $reg_value( 'reg_email_individual' ); ?>">
						</div>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-password">Пароль</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="password" id="reg-password" name="reg_password_individual" autocomplete="new-password">
							<button class="form-field__toggle btn-reset" type="button" aria-label="Показать пароль">
								<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-eye-closed.svg' ) ); ?>" width="24" height="24" alt="">
							</button>
						</div>
						<p class="form-field__hint">Минимум 8 символов, латиница и цифры</p>
					</div>
				</div>

				<div class="auth-card__fields register-fields--legal">
					<div class="form-field">
						<label class="form-field__label" for="reg-inn">ИНН организации</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="text" inputmode="numeric" id="reg-inn" name="reg_inn" placeholder="3702123456" value="<?php echo $reg_value( 'reg_inn' ); ?>">
						</div>
						<p class="form-field__hint">10 или 12 цифр — точные реквизиты по ИНН проверит и внесёт менеджер при активации</p>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-contact">Контактное лицо</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="text" id="reg-contact" name="reg_contact" placeholder="Петров Сергей Владимирович" value="<?php echo $reg_value( 'reg_contact' ); ?>">
						</div>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-company-phone">Телефон</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="tel" id="reg-company-phone" name="reg_company_phone" placeholder="+7 920 118-45-02" value="<?php echo $reg_value( 'reg_company_phone' ); ?>">
						</div>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-company-email">Email</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="email" id="reg-company-email" name="reg_email_legal" autocomplete="email" placeholder="sale@stroytrest.ru" value="<?php echo $reg_value( 'reg_email_legal' ); ?>">
						</div>
						<p class="form-field__hint">Сюда придут счета и закрывающие документы</p>
					</div>
					<div class="form-field">
						<label class="form-field__label" for="reg-company-password">Пароль</label>
						<div class="form-field__input-wrap">
							<input class="form-field__input" type="password" id="reg-company-password" name="reg_password_legal" autocomplete="new-password">
							<button class="form-field__toggle btn-reset" type="button" aria-label="Показать пароль">
								<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-eye-closed.svg' ) ); ?>" width="24" height="24" alt="">
							</button>
						</div>
						<p class="form-field__hint">Минимум 8 символов, латиница и цифры</p>
					</div>
				</div>

				<p class="auth-card__notice register-notice--legal">Аккаунт юрлица активирует менеджер после проверки реквизитов — обычно в течение рабочего дня. До активации можно смотреть каталог, но не оформлять счета.</p>

				<div class="auth-card__bottom">
					<div class="auth-card__agreement">
						<input class="auth-card__agreement-input" type="checkbox" id="reg-agreement" name="reg_agreement" value="1" <?php checked( empty( $_POST['register'] ) || ! empty( $_POST['reg_agreement'] ) ); ?>>
						<label class="auth-card__agreement-box" for="reg-agreement"></label>
						<label class="auth-card__agreement-text" for="reg-agreement">Согласен с политикой конфиденциальности и даю согласие на обработку персональных данных</label>
					</div>

					<input type="hidden" name="reg_account_type" value="individual" id="reg-account-type">
					<input type="hidden" name="email" id="reg-real-email">
					<input type="hidden" name="password" id="reg-real-password">

					<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>

					<button class="auth-card__submit btn-reset register-submit--individual" type="submit" name="register" value="Зарегистрироваться">Зарегистрироваться</button>
					<button class="auth-card__submit btn-reset register-submit--legal" type="submit" name="register" value="Отправить заявку">Отправить заявку на регистрацию</button>

					<div class="auth-card__foot-row auth-card__foot-row--center">
						<span class="auth-card__foot-muted">Уже есть аккаунт?</span>
						<label class="auth-card__foot-link auth-card__foot-link--toggle" for="auth-view-login">Войти</label>
					</div>
				</div>

				<?php do_action( 'woocommerce_register_form_end' ); ?>
			</form>
		</div>

		<?php get_template_part( 'template-parts/auth-benefits', null, [ 'variant' => 'individual' ] ); ?>
		<?php get_template_part( 'template-parts/auth-benefits', null, [ 'variant' => 'legal' ] ); ?>
	</div>
</div>
</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
