<?php
/**
 * Plantilla de entrada individual para Blog (`blog`) y Entradas (`post`).
 * Usa la misma estructura de 2 columnas con barra lateral derecha y anuncios
 * que `single-video.php`. No imprime la imagen destacada dentro del post.
 * Respeta la orientación propia de Entradas (2:3 o 16:9) y 2 columnas en móvil.
 *
 * @package Clipnuvex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$cnx_id           = get_the_ID();
	$cnx_post_type    = get_post_type( $cnx_id );
	$is_blog_cpt      = ( 'blog' === $cnx_post_type );
	$cnx_posts_orient = function_exists( 'clipnuvex_option' ) ? (string) clipnuvex_option( 'post_card_orientation', 'wide' ) : 'wide';

	// Categoría y etiquetas según corresponda a Blog o Entradas
	$cat_tax = $is_blog_cpt ? 'categoria_blog' : 'category';
	$tag_tax = $is_blog_cpt ? 'tag_blog' : 'post_tag';

	$cnx_cats = get_the_terms( $cnx_id, $cat_tax );
	$cnx_cat  = ( $cnx_cats && ! is_wp_error( $cnx_cats ) ) ? $cnx_cats[0] : null;

	$cnx_tags = get_the_terms( $cnx_id, $tag_tax );
	$cnx_tags = ( $cnx_tags && ! is_wp_error( $cnx_tags ) ) ? $cnx_tags : array();

	// Migas de pan
	$crumbs = array(
		array( 'label' => '‹ ' . clipnuvex_text( 'txt_back' ), 'url' => '', 'back' => true ),
		array( 'label' => __( 'Inicio', 'clipnuvex' ), 'url' => home_url( '/' ) ),
	);
	if ( $is_blog_cpt ) {
		$blog_archive = get_post_type_archive_link( 'blog' );
		if ( $blog_archive ) {
			$crumbs[] = array( 'label' => __( 'Blog', 'clipnuvex' ), 'url' => $blog_archive );
		}
	}
	if ( $cnx_cat ) {
		$cat_link = get_term_link( $cnx_cat );
		if ( ! is_wp_error( $cat_link ) ) {
			$crumbs[] = array( 'label' => $cnx_cat->name, 'url' => $cat_link );
		}
	}
	$crumbs[] = array( 'label' => get_the_title() );

	clipnuvex_breadcrumbs( $crumbs );

	// Consulta de relacionados para la barra lateral y la sección inferior
	$cnx_rel_count = function_exists( 'clipnuvex_option' ) ? (int) clipnuvex_option( 'related_count', 6 ) : 6;
	$cnx_related   = new WP_Query(
		array(
			'post_type'              => $cnx_post_type,
			'posts_per_page'         => $cnx_rel_count,
			'post__not_in'           => array( $cnx_id ),
			'post_status'            => 'publish',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	// Si aún no hay suficientes artículos publicados, respalda con vídeos recientes
	if ( ! $cnx_related->have_posts() ) {
		$cnx_related = new WP_Query(
			array(
				'post_type'              => 'video',
				'posts_per_page'         => $cnx_rel_count,
				'post_status'            => 'publish',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
	}

	$cnx_grid_orient_class = ( 'wide' === $cnx_posts_orient ) ? 'cnx-grid--posts-wide' : 'cnx-grid--posts-poster';
	?>

	<article id="post-<?php the_ID(); ?>" <?php post_class( 'cnx-single' ); ?>>
		<div class="cnx-single__main">

			<?php if ( clipnuvex_ad_has_content( 'video_mobile_top' ) ) : ?>
			<div class="cnx-single__mobile-ad cnx-only-mobile">
				<?php clipnuvex_ad( 'video_mobile_top' ); ?>
			</div>
			<?php endif; ?>

			<div class="cnx-ficha">
				<div class="cnx-ficha__head">
					<div style="flex:1;min-width:240px;">
						<h1 class="cnx-ficha__title"><?php echo esc_html( get_the_title() ); ?></h1>
						<div class="cnx-ficha__meta">
							<span>
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							</span>
						</div>
					</div>
					<?php if ( $cnx_cat && ! is_wp_error( get_term_link( $cnx_cat ) ) ) : ?>
						<a class="cnx-ficha__cat" href="<?php echo esc_url( get_term_link( $cnx_cat ) ); ?>"><?php echo esc_html( $cnx_cat->name ); ?></a>
					<?php endif; ?>
				</div>

				<?php if ( clipnuvex_ad_has_content( 'video_mobile_strip' ) ) : ?>
				<div class="cnx-only-mobile-flex" style="margin:16px 0;">
					<?php clipnuvex_ad( 'video_mobile_strip' ); ?>
				</div>
				<?php endif; ?>

				<div class="cnx-page__content cnx-prose" style="margin-top:16px;">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<nav class="cnx-page__pages">' . esc_html__( 'Páginas:', 'clipnuvex' ) . ' ',
							'after'  => '</nav>',
						)
					);
					?>
				</div>

				<?php if ( $cnx_tags ) : ?>
					<div class="cnx-ficha__tags" style="margin-top:24px;">
						<span class="cnx-ficha__tags-label"><?php esc_html_e( 'Etiquetas', 'clipnuvex' ); ?></span>
						<?php foreach ( $cnx_tags as $tag ) : ?>
							<a class="cnx-tag" href="<?php echo esc_url( get_term_link( $tag ) ); ?>">#<?php echo esc_html( $tag->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<div class="cnx-ficha__actions" style="margin-top:20px;">
					<button class="cnx-btn cnx-btn--ghost" type="button" onclick="(function(){if(navigator.share){navigator.share({title:document.title,url:location.href}).catch(function(){});}else if(navigator.clipboard){navigator.clipboard.writeText(location.href).catch(function(){});}})();">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
						<?php echo esc_html( clipnuvex_text( 'txt_share' ) ); ?>
					</button>
				</div>
			</div>

			<?php if ( clipnuvex_ad_has_content( 'video_after' ) ) : ?>
			<div style="margin-top:22px;">
				<?php clipnuvex_ad( 'video_after' ); ?>
			</div>
			<?php endif; ?>

			<?php
			$cnx_show_related = ! function_exists( 'clipnuvex_is_on' ) || clipnuvex_is_on( 'show_related' );
			if ( $cnx_show_related && $cnx_related && $cnx_related->have_posts() ) :
				?>
				<section class="cnx-single__related">
					<div class="cnx-section-head">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
						<h2><?php echo esc_html( clipnuvex_text( 'txt_you_may' ) ); ?></h2>
					</div>
					<div class="cnx-grid cnx-grid--related cnx-grid--article-posts <?php echo esc_attr( $cnx_grid_orient_class ); ?>">
						<?php
						while ( $cnx_related->have_posts() ) :
							$cnx_related->the_post();
							clipnuvex_card(
								get_the_ID(),
								'poster',
								array( 'orientation' => $cnx_posts_orient )
							);
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</section>

				<style id="cnx-article-related-css">
				body .cnx-grid--article-posts.cnx-grid--posts-poster .cnx-poster,
				body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-poster .cnx-poster {
					aspect-ratio: 2 / 3 !important;
				}
				body .cnx-grid--article-posts.cnx-grid--posts-wide .cnx-poster,
				body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-wide .cnx-poster {
					aspect-ratio: 16 / 9 !important;
				}
				body .cnx-grid--article-posts .cnx-poster__img,
				body.cnx-cards-wide .cnx-grid--article-posts .cnx-poster__img {
					width: 100% !important;
					height: 100% !important;
					object-fit: cover !important;
				}
				@media (min-width: 1024px) {
					body .cnx-grid--article-posts.cnx-grid--posts-poster,
					body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-poster {
						grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
					}
					body .cnx-grid--article-posts.cnx-grid--posts-wide,
					body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-wide {
						grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
					}
				}
				@media (min-width: 768px) and (max-width: 1023px) {
					body .cnx-grid--article-posts.cnx-grid--posts-poster,
					body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-poster {
						grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
					}
					body .cnx-grid--article-posts.cnx-grid--posts-wide,
					body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-wide {
						grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
					}
				}
				@media (max-width: 767px) {
					body .cnx-grid--article-posts,
					body.cnx-cards-wide .cnx-grid--article-posts,
					body.cnx-cols-mobile-1 .cnx-grid--article-posts,
					body.cnx-cards-wide.cnx-cols-mobile-1 .cnx-grid--article-posts {
						grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
						gap: 12px !important;
					}
				}
				</style>
			<?php endif; ?>

			<?php
			if ( ( comments_open() || get_comments_number() ) && locate_template( 'comments.php' ) ) {
				comments_template();
			}
			?>
		</div>

		<?php if ( ! function_exists( 'clipnuvex_is_on' ) || clipnuvex_is_on( 'show_video_sidebar' ) ) : ?>
		<aside class="cnx-aside">
			<?php clipnuvex_ad( 'video_side_1' ); ?>

			<?php
			if ( $cnx_related && $cnx_related->have_posts() ) :
				$cnx_related->rewind_posts();
				?>
				<div class="cnx-aside__panel">
					<h2 class="cnx-aside__title"><?php echo esc_html( clipnuvex_text( 'txt_related' ) ); ?></h2>
					<div class="cnx-aside__list">
						<?php
						while ( $cnx_related->have_posts() ) :
							$cnx_related->the_post();
							clipnuvex_card( get_the_ID(), 'list' );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			<?php endif; ?>

			<?php clipnuvex_ad( 'video_side_2' ); ?>
		</aside>
		<?php endif; ?>
	</article>

	<?php
endwhile;

get_footer();
