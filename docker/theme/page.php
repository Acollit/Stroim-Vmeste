<?php

get_header();



$is_woocommerce_page = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );

if ( $is_woocommerce_page ) :
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
else :
	?>
	<div class="container">
		<nav class="breadcrumbs" aria-label="Хлебные крошки">
			<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
			<span class="breadcrumbs__sep">/</span>
			<span class="breadcrumbs__current"><?php the_title(); ?></span>
		</nav>

		<?php
		while ( have_posts() ) :
			the_post();
			the_title( '<h1 class="page-title">', '</h1>' );
			the_content();
		endwhile;
		?>
	</div>
	<?php
endif;

get_footer();
