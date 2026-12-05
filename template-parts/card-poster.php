<?php
/**
 * Tarjeta de vídeo o entrada — variante póster (2:3) / horizontal (16:9).
 *
 * @package Clipnuvex
 *
 * @var array $args ['data' => array de clipnuvex_get_video_data, 'orientation' => 'poster'|'wide'|null].
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d = isset( $args['data'] ) ? $args['data'] : array();
if ( empty( $d ) ) {
	return;
}

$rank            = isset( $args['rank'] ) ? $args['rank'] : '';
$cnx_index       = isset( $args['index'] ) ? (int) $args['index'] : 99;
$cnx_post_type   = isset( $d['post_type'] ) ? (string) $d['post_type'] : 'video';
$cnx_orientation = isset( $args['orientation'] ) ? $args['orientation'] : null;

// Si no se pasó orientación explícita y es una entrada/blog, usa su propio ajuste del panel
if ( null === $cnx_orientation && 'video' !== $cnx_post_type && function_exists( 'clipnuvex_option' ) ) {
	$cnx_orientation = (string) clipnuvex_option( 'post_card_orientation', 'wide' );
}

$cnx_spec = clipnuvex_card_spec( $cnx_orientation );
$cnx_img  = clipnuvex_card_image( $d['poster_id'], $cnx_orientation );

// Contador global de tarjetas con imagen para asegurar fetchpriority="high" en el LCP
static $cnx_rendered_imgs = 0;
if ( $cnx_img['url'] ) {
	$cnx_rendered_imgs++;
}

$cnx_is_lcp   = ( $cnx_img['url'] && $cnx_rendered_imgs <= 2 );
$cnx_is_eager = ( $cnx_index > 0 && $cnx_index <= 4 ) || $cnx_is_lcp;
?>
<a class="cnx-poster<?php echo 'video' !== $cnx_post_type ? ' cnx-poster--article' : ''; ?>" href="<?php echo esc_url( $d['permalink'] ); ?>" aria-label="<?php echo esc_attr( $d['title'] ); ?>">
	<?php if ( $cnx_img['url'] ) : ?>
		<img class="cnx-poster__img" src="<?php echo esc_url( $cnx_img['url'] ); ?>"
			alt="<?php echo esc_attr( $d['title'] ); ?>"
			<?php
			if ( $cnx_is_lcp ) {
				echo 'loading="eager" fetchpriority="high"';
			} elseif ( $cnx_is_eager ) {
				echo 'loading="eager"';
			} else {
				echo 'loading="lazy" fetchpriority="low"';
			}
			?>
			decoding="async" width="<?php echo (int) $cnx_spec['w']; ?>" height="<?php echo (int) $cnx_spec['h']; ?>"
			<?php
			if ( $cnx_img['srcset'] ) {
				printf( ' srcset="%s" sizes="%s"', esc_attr( $cnx_img['srcset'] ), esc_attr( $cnx_img['sizes'] ) );
			}
			?>
		>
	<?php endif; ?>
	<div class="cnx-skel" aria-hidden="true"></div>
	<div class="cnx-poster__shade" aria-hidden="true"></div>

	<?php if ( $d['category'] ) : ?>
		<span class="cnx-poster__badge"><?php echo esc_html( $d['category'] ); ?></span>
	<?php endif; ?>

	<?php if ( '' !== $rank ) : ?>
		<span class="cnx-poster__rank">#<?php echo esc_html( $rank ); ?></span>
	<?php endif; ?>

	<div class="cnx-poster__bottom">
		<span class="cnx-poster__title"><?php echo esc_html( $d['title'] ); ?></span>
		<?php if ( 'video' === $cnx_post_type ) : ?>
			<span class="cnx-poster__play" aria-hidden="true"></span>
		<?php endif; ?>
	</div>
</a>
