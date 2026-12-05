<?php
/**
 * Plantilla de archivo para Blog, Categorías/Etiquetas de Blog/Entradas y respaldo genérico.
 *
 * @package Clipnuvex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cnx_is_blog_archive = is_post_type_archive( 'blog' );
$cnx_is_blog_tax     = is_tax( array( 'categoria_blog', 'tag_blog' ) );
$cnx_is_article_view = ! is_post_type_archive( 'video' ) && ! is_tax( array( 'categoria_video', 'tag_video' ) );
$cnx_posts_orient    = function_exists( 'clipnuvex_option' ) ? (string) clipnuvex_option( 'post_card_orientation', 'wide' ) : 'wide';
$cnx_grid_classes    = 'cnx-grid';

if ( $cnx_is_article_view ) {
	$cnx_grid_classes .= ' cnx-grid--article-posts ' . ( 'wide' === $cnx_posts_orient ? 'cnx-grid--posts-wide' : 'cnx-grid--posts-poster' );
}

if ( $cnx_is_blog_archive ) {
	clipnuvex_breadcrumbs(
		array(
			array( 'label' => __( 'Inicio', 'clipnuvex' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Blog', 'clipnuvex' ) ),
		)
	);
} elseif ( $cnx_is_blog_tax ) {
	$term = get_queried_object();
	clipnuvex_breadcrumbs(
		array(
			array( 'label' => __( 'Inicio', 'clipnuvex' ), 'url' => home_url( '/' ) ),
			array( 'label' => __( 'Blog', 'clipnuvex' ), 'url' => get_post_type_archive_link( 'blog' ) ),
			array( 'label' => $term ? $term->name : '' ),
		)
	);
}
?>

<div class="cnx-view">
	<?php if ( have_posts() ) : ?>
		<div class="cnx-section-head">
			<h1>
				<?php
				if ( $cnx_is_blog_archive ) {
					esc_html_e( 'Blog', 'clipnuvex' );
				} elseif ( $cnx_is_blog_tax ) {
					single_term_title();
				} elseif ( is_archive() ) {
					the_archive_title();
				} else {
					echo esc_html( get_bloginfo( 'name' ) );
				}
				?>
			</h1>
		</div>
		<div class="<?php echo esc_attr( $cnx_grid_classes ); ?>">
			<?php
			$cnx_i = 0;
			while ( have_posts() ) :
				the_post();
				$cnx_i++;
				$cnx_card_args = array( 'index' => $cnx_i );
				if ( $cnx_is_article_view ) {
					$cnx_card_args['orientation'] = $cnx_posts_orient;
				}
				clipnuvex_card( get_the_ID(), 'poster', $cnx_card_args );
			endwhile;
			?>
		</div>
		<?php clipnuvex_pagination(); ?>
	<?php else : ?>
		<div class="cnx-noresults">
			<div class="cnx-noresults__title"><?php esc_html_e( 'No hay contenido todavía', 'clipnuvex' ); ?></div>
		</div>
	<?php endif; ?>
</div>

<?php if ( $cnx_is_article_view ) : ?>
<style id="cnx-archive-posts-grid-css">
body .cnx-grid--article-posts.cnx-grid--posts-wide .cnx-poster,
body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-wide .cnx-poster {
	aspect-ratio: 16 / 9 !important;
}
body .cnx-grid--article-posts.cnx-grid--posts-poster .cnx-poster,
body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-poster .cnx-poster {
	aspect-ratio: 2 / 3 !important;
}
body .cnx-grid--article-posts .cnx-poster__img,
body.cnx-cards-wide .cnx-grid--article-posts .cnx-poster__img {
	width: 100% !important;
	height: 100% !important;
	object-fit: cover !important;
}
@media (min-width: 1024px) {
	body .cnx-grid--article-posts.cnx-grid--posts-wide,
	body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-wide {
		grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
	}
	body .cnx-grid--article-posts.cnx-grid--posts-poster,
	body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-poster {
		grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
	}
}
@media (min-width: 1320px) {
	body .cnx-grid--article-posts.cnx-grid--posts-poster,
	body.cnx-cards-wide .cnx-grid--article-posts.cnx-grid--posts-poster {
		grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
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
get_footer();
