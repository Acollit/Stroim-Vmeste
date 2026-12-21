<?php

defined( 'ABSPATH' ) || exit;

$variant = $args['variant'] ?? null;
$class   = 'benefits-panel';
if ( $variant ) {
	$class .= ' benefits-panel--' . $variant;
}
?>

<aside class="<?php echo esc_attr( $class ); ?>">
	<?php if ( 'legal' === $variant ) : ?>
		<h2 class="benefits-panel__title">После активации</h2>
		<div class="benefits-panel__list">
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Объекты и договоры</p>
					<p class="benefits-panel__item-desc">Заказы разложены по стройкам с номерами договоров</p>
				</div>
			</div>
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Счёт от менеджера</p>
					<p class="benefits-panel__item-desc">Выставляем в рабочее время, обычно за 15 минут</p>
				</div>
			</div>
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Отсрочка платежа</p>
					<p class="benefits-panel__item-desc">Условия обсуждаются под объём закупки</p>
				</div>
			</div>
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Несколько сотрудников</p>
					<p class="benefits-panel__item-desc">Доступ с разными правами от одной организации</p>
				</div>
			</div>
		</div>
	<?php else : ?>
		<h2 class="benefits-panel__title">Что даёт личный кабинет</h2>
		<div class="benefits-panel__list">
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">История заказов</p>
					<p class="benefits-panel__item-desc">Все отгрузки с составом, суммами и статусами</p>
				</div>
			</div>
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Повтор заказа в один клик</p>
					<p class="benefits-panel__item-desc">Тот же список материалов — без пересборки корзины</p>
				</div>
			</div>
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Избранное и сохранённые адреса</p>
					<p class="benefits-panel__item-desc">Не искать заново то, что уже подбирали</p>
				</div>
			</div>
			<div class="benefits-panel__item">
				<span class="benefits-panel__tick"></span>
				<div class="benefits-panel__item-text">
					<p class="benefits-panel__item-title">Ориентир по доставке</p>
					<p class="benefits-panel__item-desc">Видно, когда заказ будет готов к выдаче</p>
				</div>
			</div>
		</div>
		<?php if ( ! $variant ) : ?>
			<p class="benefits-panel__note">Юридическим лицам после регистрации нужен короткий этап подтверждения менеджером — обычно в течение рабочего дня.</p>
		<?php endif; ?>
	<?php endif; ?>
</aside>
