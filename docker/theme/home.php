<?php

get_header();

$categories    = get_categories( [ 'hide_empty' => true ] );
$is_first_page = ! is_paged();
$selected_topic = isset( $_GET['topic'] ) && is_string( $_GET['topic'] ) ? sanitize_title( wp_unslash( $_GET['topic'] ) ) : '';
?>

<div class="container" data-blog-filter-wrap<?php echo $selected_topic ? ' data-blog-server-filtered' : ''; ?>>
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Блог</span>
	</nav>

	<div class="blog-head">
		<h1 class="blog-head__title">Блог</h1>
		<p class="blog-head__lead">Как выбрать, как посчитать и как не переплатить. Пишем то, что сами объясняем покупателям в зале.</p>

		<?php if ( $categories ) : ?>
			<div class="blog-head__topics">
				<div class="chips">
					<a class="chips__item<?php echo $selected_topic ? '' : ' chips__item--active'; ?>" href="<?php echo esc_url( starter_url( 'blog' ) ); ?>" data-blog-filter="">Все статьи</a>
					<?php foreach ( $categories as $cat ) : ?>
						<a class="chips__item<?php echo $selected_topic === $cat->slug ? ' chips__item--active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'topic', $cat->slug, starter_url( 'blog' ) ) ); ?>" data-blog-filter="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( have_posts() ) : ?>

		<?php
		$show_featured = $is_first_page && ! $selected_topic;

		if ( $show_featured ) :
			the_post();
			$cats     = get_the_category();
			$read_min = starter_reading_time( get_the_ID() );
			?>
			<a class="featured-article" href="<?php the_permalink(); ?>" data-blog-article data-categories="<?php echo esc_attr( implode( ',', wp_list_pluck( $cats, 'slug' ) ) ); ?>">
				<div class="featured-article__cover">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'large' ); ?>
					<?php else : ?>
						<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/blog-door.svg' ) ); ?>" width="86" height="156" alt="" loading="lazy">
					<?php endif; ?>
				</div>
				<div class="featured-article__body">
					<span class="featured-article__badge">Читают чаще всего</span>
					<h2 class="featured-article__title"><?php the_title(); ?></h2>
					<p class="featured-article__text"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<div class="featured-article__meta">
						<span><?php echo esc_html( get_the_date() ); ?></span>
						<span class="featured-article__meta-sep">·</span>
						<span><?php echo esc_html( $read_min . ' ' . starter_plural_minut( $read_min ) ); ?></span>
						<?php if ( $cats ) : ?>
							<span class="featured-article__meta-sep">·</span>
							<span class="featured-article__meta-category"><?php echo esc_html( $cats[0]->name ); ?></span>
						<?php endif; ?>
					</div>
				</div>
			</a>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="article-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					$cats = get_the_category();
					?>
					<a class="article-card" href="<?php the_permalink(); ?>" data-blog-article data-categories="<?php echo esc_attr( implode( ',', wp_list_pluck( $cats, 'slug' ) ) ); ?>">
						<div class="article-card__cover">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium_large' ); ?>
							<?php endif; ?>
						</div>
						<div class="article-card__body">
							<h3 class="article-card__title"><?php the_title(); ?></h3>
							<p class="article-card__text"><?php echo esc_html( get_the_excerpt() ); ?></p>
							<div class="article-card__meta">
								<?php if ( $cats ) : ?>
									<span class="article-card__meta-category"><?php echo esc_html( $cats[0]->name ); ?></span>
									<span class="article-card__meta-sep">·</span>
								<?php endif; ?>
								<span><?php echo esc_html( starter_reading_time( get_the_ID() ) ); ?> мин</span>
							</div>
						</div>
					</a>
				<?php endwhile; ?>
			</div>
		<?php endif; ?>

		<?php
		global $wp_query;
		$current = max( 1, (int) get_query_var( 'paged' ) );
		if ( $wp_query->max_num_pages > 1 ) :
			?>
			<nav class="pagination pagination--blog" aria-label="Страницы блога" data-blog-pagination>
				<?php if ( $current > 1 ) : ?>
					<a class="pagination__item" href="<?php echo esc_url( $selected_topic ? add_query_arg( 'topic', $selected_topic, get_pagenum_link( $current - 1 ) ) : get_pagenum_link( $current - 1 ) ); ?>" aria-label="Предыдущая страница">←</a>
				<?php endif; ?>
				<?php for ( $p = 1; $p <= $wp_query->max_num_pages; $p++ ) :
					$page_url = get_pagenum_link( $p );
					if ( $selected_topic ) {
						$page_url = add_query_arg( 'topic', $selected_topic, $page_url );
					}
					?>
					<a class="pagination__item<?php echo $p === $current ? ' pagination__item--active' : ''; ?>" href="<?php echo esc_url( $page_url ); ?>" <?php echo $p === $current ? 'aria-current="page"' : ''; ?>><?php echo (int) $p; ?></a>
				<?php endfor; ?>
				<?php if ( $current < $wp_query->max_num_pages ) : ?>
					<a class="pagination__item" href="<?php echo esc_url( $selected_topic ? add_query_arg( 'topic', $selected_topic, get_pagenum_link( $current + 1 ) ) : get_pagenum_link( $current + 1 ) ); ?>" aria-label="Следующая страница">→</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<p class="account-empty">Пока нет ни одной статьи.</p>
	<?php endif; ?>
	<p class="account-empty" data-blog-empty hidden>В этой теме пока нет статей.</p>
</div>

<?php get_footer(); ?>
