<?php

get_header();

while ( have_posts() ) :
	the_post();

	$cats     = get_the_category();
	$read_min = starter_reading_time( get_the_ID() );

	$content   = apply_filters( 'the_content', get_the_content() );
	$toc       = [];
	$content   = preg_replace_callback(
		'/<h2>(.*?)<\/h2>/i',
		function ( $m ) use ( &$toc ) {
			$slug         = sanitize_title( wp_strip_all_tags( $m[1] ) );
			$toc[ $slug ] = wp_strip_all_tags( $m[1] );

			return '<h2 id="' . esc_attr( $slug ) . '">' . $m[1] . '</h2>';
		},
		$content
	);
	?>

	<div class="container">
		<nav class="breadcrumbs" aria-label="Хлебные крошки">
			<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
			<span class="breadcrumbs__sep">/</span>
			<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'blog' ) ); ?>">Блог</a>
			<?php if ( $cats ) : ?>
				<span class="breadcrumbs__sep">/</span>
				<a class="breadcrumbs__link" href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"><?php echo esc_html( $cats[0]->name ); ?></a>
			<?php endif; ?>
			<span class="breadcrumbs__sep">/</span>
			<span class="breadcrumbs__current"><?php the_title(); ?></span>
		</nav>

		<div class="article-layout">
			<article class="article">
				<h1 class="article__title"><?php the_title(); ?></h1>
				<div class="article__meta">
					<span><?php echo esc_html( get_the_date() ); ?></span>
					<span class="article__meta-sep">·</span>
					<span><?php echo esc_html( $read_min . ' ' . starter_plural_minut( $read_min ) ); ?> чтения</span>
					<span class="article__meta-sep">·</span>
					<span><?php the_author(); ?></span>
				</div>

				<?php if ( has_post_thumbnail() ) : ?>
					<div class="article__cover">
						<?php the_post_thumbnail( 'large' ); ?>
					</div>
				<?php endif; ?>

				<div class="article__content">
					<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- уже прошло полный конвейер 'the_content' (контент пишут только админы сайта). ?>
				</div>
			</article>

			<aside class="article-sidebar">
				<?php if ( $toc ) : ?>
					<div class="article-sidebar__block">
						<p class="article-sidebar__label">Содержание</p>
						<nav class="article-sidebar__toc">
							<?php foreach ( $toc as $slug => $label ) : ?>
								<a class="article-sidebar__toc-link" href="#<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></a>
							<?php endforeach; ?>
						</nav>
					</div>
				<?php endif; ?>

				<?php if ( $categories = get_categories( [ 'hide_empty' => true ] ) ) : ?>
					<div class="article-sidebar__block article-sidebar__block--bordered">
						<p class="article-sidebar__label">Темы</p>
						<div class="article-sidebar__topics">
							<?php foreach ( $categories as $cat ) : ?>
								<a class="article-sidebar__topic" href="<?php echo esc_url( add_query_arg( 'topic', $cat->slug, starter_url( 'blog' ) ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<div class="article-sidebar__cta">
					<p class="article-sidebar__cta-title">Не уверены в выборе?</p>
					<p class="article-sidebar__cta-text">Привезите замеры в шоу-рум на Рабфаковской — подберём комплект за 15 минут.</p>
					<a class="article-sidebar__cta-btn" href="tel:+79856741253">Позвонить</a>
				</div>
			</aside>
		</div>
	</div>

<?php endwhile; ?>

<?php get_footer(); ?>
