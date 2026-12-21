<?php

defined( 'ABSPATH' ) || exit;
?>
<script>window.starterAccountPage = 'b2b-objects';</script>

<div class="account-panel__hint-block">В 1С заказ привязан к номеру договора — объектов там нет. На сайте договор связан с объектом, чтобы вы видели, к какой стройке относится каждая отгрузка.</div>

<div class="account-panel__actions">
	<button class="b2b-header__btn btn-reset" type="button">
		<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-plus.svg' ) ); ?>" width="15" height="15" alt="">
		Создать объект
	</button>
</div>

<div class="object-list"></div>
