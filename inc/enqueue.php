<?php
/**
 * Encolado de estilos, scripts y fuentes.
 *
 * @package Clipnuvex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Encola los assets del front-end.
 */
function clipnuvex_enqueue_assets() {
	$ver = CLIPNUVEX_VERSION;

	$use_combined = ! ( defined( 'WP_DEBUG' ) && WP_DEBUG );

	$fonts_local  = file_exists( CLIPNUVEX_DIR . 'assets/fonts/fonts.css' );
	$inline_fonts = $use_combined && $fonts_local && '' !== clipnuvex_font_face_css();
	if ( ! $inline_fonts ) {
		if ( $fonts_local ) {
			wp_enqueue_style( 'clipnuvex-fonts', CLIPNUVEX_URI . 'assets/fonts/fonts.css', array(), $ver );
		} else {
			wp_enqueue_style( 'clipnuvex-fonts', 'https://api.fontshare.com/v2/css?f[]=clash-display@500,600,700&f[]=satoshi@400,500,700,900&display=swap', array(), null );
		}
	}
	$combined = $use_combined ? clipnuvex_combined_css() : '';

	if ( $combined ) {
		wp_enqueue_style( 'clipnuvex', $combined, array(), null );
		$main_handle = 'clipnuvex';
	} else {
		wp_enqueue_style( 'clipnuvex-tokens', CLIPNUVEX_URI . 'assets/css/tokens.css', array( 'clipnuvex-fonts' ), $ver );
		wp_enqueue_style( 'clipnuvex-base', CLIPNUVEX_URI . 'assets/css/base.css', array( 'clipnuvex-tokens' ), $ver );
		wp_enqueue_style( 'clipnuvex-layout', CLIPNUVEX_URI . 'assets/css/layout.css', array( 'clipnuvex-base' ), $ver );
		wp_enqueue_style( 'clipnuvex-components', CLIPNUVEX_URI . 'assets/css/components.css', array( 'clipnuvex-layout' ), $ver );
		wp_enqueue_style( 'clipnuvex-views', CLIPNUVEX_URI . 'assets/css/views.css', array( 'clipnuvex-components' ), $ver );
		$main_handle = 'clipnuvex-views';
	}

	wp_add_inline_style( $main_handle, clipnuvex_inline_token_css() );

	wp_enqueue_script(
		'clipnuvex-app',
		CLIPNUVEX_URI . 'assets/js/app.js',
		array(),
		$ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( is_singular( 'video' ) ) {
		wp_enqueue_script(
			'clipnuvex-player',
			CLIPNUVEX_URI . 'assets/js/lazy-player.js',
			array(),
			$ver,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	wp_localize_script(
		'clipnuvex-app',
		'clipnuvexData',
		array(
			'restUrl'   => esc_url_raw( rest_url( 'clipnuvex/v1/search' ) ),
			'viewUrl'   => esc_url_raw( rest_url( 'clipnuvex/v1/view' ) ),
			'videoId'   => is_singular( 'video' ) ? get_queried_object_id() : 0,
			'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'homeUrl'   => esc_url_raw( home_url( '/' ) ),
			'searchUrl' => esc_url_raw( home_url( '/?s=' ) ),
			'i18n'      => array(
				'categories'    => __( 'Categorías', 'clipnuvex' ),
				'videos'        => __( 'Vídeos', 'clipnuvex' ),
				'viewAll'       => clipnuvex_text( 'txt_view_all_results' ),
				'noResults'     => __( 'Sin resultados', 'clipnuvex' ),
				'recsTitle'     => clipnuvex_text( 'txt_search_recs' ),
				'genre'         => __( 'Género', 'clipnuvex' ),
				'blockedNotice' => __( 'No se pudo cargar el vídeo. Si tienes un bloqueador de anuncios activo, puede estar bloqueando esta fuente.', 'clipnuvex' ),
				'blockedOpen'   => __( 'Abrir el vídeo en una pestaña nueva', 'clipnuvex' ),
			),
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'clipnuvex_enqueue_assets' );

/**
 * Asegura el atributo defer en los scripts del tema.
 *
 * @param string $tag    Etiqueta <script>.
 * @param string $handle Handle del script.
 * @return string
 */
function clipnuvex_defer_theme_scripts( $tag, $handle ) {
	if ( in_array( $handle, array( 'clipnuvex-app', 'clipnuvex-player' ), true ) && false === strpos( $tag, 'defer' ) ) {
		return str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'clipnuvex_defer_theme_scripts', 10, 2 );

/**
 * Devuelve la URL de un bundle CSS combinado y minificado.
 *
 * @return string
 */
function clipnuvex_combined_css() {
	$sources = array( 'tokens', 'base', 'layout', 'components', 'views' );
	$paths   = array();
	$mtime   = 0;
	foreach ( $sources as $s ) {
		$p = CLIPNUVEX_DIR . 'assets/css/' . $s . '.css';
		if ( ! file_exists( $p ) ) {
			return '';
		}
		$paths[] = $p;
		$mtime   = max( $mtime, (int) filemtime( $p ) );
	}

	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return '';
	}
	$dir  = trailingslashit( $upload['basedir'] ) . 'clipnuvex';
	$key  = substr( md5( CLIPNUVEX_VERSION . '|' . $mtime ), 0, 12 );
	$file = $dir . '/clipnuvex-' . $key . '.min.css';
	$url  = trailingslashit( $upload['baseurl'] ) . 'clipnuvex/clipnuvex-' . $key . '.min.css';

	if ( file_exists( $file ) ) {
		return set_url_scheme( $url );
	}
	if ( ! wp_mkdir_p( $dir ) || ! wp_is_writable( $dir ) ) {
		return '';
	}

	$htaccess = $dir . '/.htaccess';
	if ( ! file_exists( $htaccess ) ) {
		$rules = "<IfModule mod_headers.c>\n<FilesMatch \"\\.min\\.css$\">\nHeader set Cache-Control \"public, max-age=31536000, immutable\"\n</FilesMatch>\n</IfModule>\n";
		@file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
	}

	$css = '';
	foreach ( $paths as $p ) {
		$css .= (string) file_get_contents( $p ) . "\n"; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}
	$css = clipnuvex_minify_css( $css );

	foreach ( (array) glob( $dir . '/clipnuvex-*.min.css' ) as $old ) {
		wp_delete_file( $old );
	}
	if ( false === file_put_contents( $file, $css ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		return '';
	}
	return set_url_scheme( $url );
}

/**
 * Minificador CSS sencillo y seguro.
 *
 * @param string $css CSS de entrada.
 * @return string
 */
function clipnuvex_minify_css( $css ) {
	$css = preg_replace( '#/\*(?!!).*?\*/#s', '', $css );
	$css = preg_replace( '/\s+/', ' ', $css );
	$css = preg_replace( '/\s*([{}:;,>])\s*/', '$1', $css );
	$css = str_replace( array( ';}', ' !important' ), array( '}', '!important' ), $css );
	return trim( $css );
}

/**
 * Carga la hoja de fuentes SIN bloquear el render.
 *
 * @param string $tag    Etiqueta <link> generada.
 * @param string $handle Handle del estilo.
 * @return string
 */
function clipnuvex_async_font_tag( $tag, $handle ) {
	if ( 'clipnuvex-fonts' !== $handle ) {
		return $tag;
	}
	$noscript = '<noscript>' . $tag . '</noscript>';
	if ( preg_match( '/media=([\'"])[^\'"]*\1/', $tag ) ) {
		$async = preg_replace( '/media=([\'"])[^\'"]*\1/', "media=\$1print\$1 onload=\"this.media='all'\"", $tag );
	} else {
		$async = preg_replace( '/\s*\/?>\s*$/', " media='print' onload=\"this.media='all'\">\n", $tag );
	}
	return $async . $noscript;
}
add_filter( 'style_loader_tag', 'clipnuvex_async_font_tag', 10, 2 );

/**
 * Convierte el <link> del bundle principal en carga ASÍNCRONA.
 *
 * @param string $tag    Etiqueta <link> generada.
 * @param string $handle Handle del estilo.
 * @return string
 */
function clipnuvex_async_main_css_tag( $tag, $handle ) {
	if ( 'clipnuvex' !== $handle ) {
		return $tag;
	}
	$noscript = '<noscript>' . $tag . '</noscript>';
	$async    = preg_replace(
		'/\srel=([\'"])stylesheet\1/',
		" rel=\$1preload\$1 as=\$1style\$1 onload=\"this.onload=null;this.rel='stylesheet'\"",
		$tag
	);
	if ( $async === $tag || null === $async ) {
		return $tag;
	}
	return $async . $noscript;
}
add_filter( 'style_loader_tag', 'clipnuvex_async_main_css_tag', 10, 2 );

/**
 * Inyecta el CSS crítico (above-the-fold) inline en <head>.
 */
function clipnuvex_inline_critical_css() {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		return;
	}
	$file = CLIPNUVEX_DIR . 'assets/css/critical.css';
	if ( ! file_exists( $file ) || ! clipnuvex_combined_css() ) {
		return;
	}
	static $css = null;
	if ( null === $css ) {
		$raw = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$css = function_exists( 'clipnuvex_minify_css' ) ? clipnuvex_minify_css( $raw ) : $raw;
	}
	echo '<style id="cnx-critical">' . clipnuvex_font_face_css() . $css . clipnuvex_inline_token_css() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'clipnuvex_inline_critical_css', 7 );

/**
 * ¿Alguno de los dos ajustes tipográficos del panel referencia esta familia?
 *
 * @param string $family Nombre de la familia.
 * @return bool
 */
function clipnuvex_font_needed( $family ) {
	foreach ( array( 'font_display', 'font_body' ) as $id ) {
		$val = trim( (string) clipnuvex_option( $id, '' ) );
		if ( '' === $val ) {
			$val = (string) clipnuvex_option_default( $id );
		}
		if ( 0 === strcasecmp( $val, $family ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Declaraciones @font-face de las fuentes self-host.
 *
 * @return string
 */
function clipnuvex_font_face_css() {
	$body = CLIPNUVEX_DIR . 'assets/fonts/Satoshi-Variable.woff2';
	$disp = CLIPNUVEX_DIR . 'assets/fonts/ClashDisplay-Variable.woff2';
	if ( ! file_exists( $body ) || ! file_exists( $disp ) ) {
		return '';
	}
	$css = '';
	if ( clipnuvex_font_needed( 'Satoshi' ) ) {
		$ub   = esc_url( CLIPNUVEX_URI . 'assets/fonts/Satoshi-Variable.woff2' );
		$css .= "@font-face{font-family:'Satoshi';src:url('{$ub}') format('woff2');font-weight:300 900;font-display:swap;font-style:normal}";
	}
	if ( clipnuvex_font_needed( 'Clash Display' ) ) {
		$ud   = esc_url( CLIPNUVEX_URI . 'assets/fonts/ClashDisplay-Variable.woff2' );
		$css .= "@font-face{font-family:'Clash Display';src:url('{$ud}') format('woff2');font-weight:200 700;font-display:swap;font-style:normal}";
	}
	return $css;
}

/**
 * Limpia los bundles CSS cacheados al cambiar de versión del theme.
 */
function clipnuvex_clear_css_cache() {
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return;
	}
	foreach ( (array) glob( trailingslashit( $upload['basedir'] ) . 'clipnuvex/clipnuvex-*.min.css' ) as $old ) {
		wp_delete_file( $old );
	}
}
add_action( 'after_switch_theme', 'clipnuvex_clear_css_cache' );

/**
 * Genera el CSS inline con los tokens overridables desde el panel.
 *
 * @return string
 */
function clipnuvex_inline_token_css() {
	$accent      = sanitize_hex_color( clipnuvex_option( 'accent', '#7C5CFF' ) ) ?: '#7C5CFF';
	$accent_dark = sanitize_hex_color( clipnuvex_option( 'accent_dark', '#5B3CE0' ) ) ?: '#5B3CE0';
	$bg          = sanitize_hex_color( clipnuvex_option( 'bg', '#0a0910' ) ) ?: '#0a0910';
	$surface     = sanitize_hex_color( clipnuvex_option( 'surface', '#15131e' ) ) ?: '#15131e';
	$text        = sanitize_hex_color( clipnuvex_option( 'text', '#f1f3f8' ) ) ?: '#f1f3f8';
	$text2       = sanitize_hex_color( clipnuvex_option( 'text_2', '#aab2c6' ) ) ?: '#aab2c6';
	$radius      = (int) clipnuvex_option( 'radius_card', 15 );

	$cnx_css_safe = static function ( $val ) {
		return trim( preg_replace( '/[\'";{}\\\\\r\n<>]/', '', sanitize_text_field( $val ) ) );
	};
	$font_disp = $cnx_css_safe( clipnuvex_option( 'font_display', 'Clash Display' ) );
	$font_body = $cnx_css_safe( clipnuvex_option( 'font_body', 'Satoshi' ) );

	$css  = ':root{';
	$css .= '--cnx-accent:' . $accent . ';';
	$css .= '--cnx-accent-dark:' . $accent_dark . ';';
	$css .= '--cnx-accent-grad:linear-gradient(135deg,' . $accent . ',' . $accent_dark . ');';
	$css .= '--cnx-bg:' . $bg . ';';
	$css .= '--cnx-surface:' . $surface . ';';
	$css .= '--cnx-text:' . $text . ';';
	$css .= '--cnx-text-2:' . $text2 . ';';
	$css .= '--cnx-radius-card:' . $radius . 'px;';
	if ( $font_disp ) {
		$css .= "--cnx-font-display:'" . $font_disp . "',system-ui,sans-serif;";
	}
	if ( $font_body ) {
		$css .= "--cnx-font-body:'" . $font_body . "',system-ui,sans-serif;";
	}
	$cnx_cols = (int) clipnuvex_option( 'cards_cols_mobile', 2 );
	if ( $cnx_cols >= 1 && $cnx_cols <= 3 && 2 !== $cnx_cols ) {
		$css .= '--cnx-cols-mobile:' . $cnx_cols . ';';
	}
	if ( function_exists( 'clipnuvex_derived_tokens' ) ) {
		$cnx_bases = array(
			'accent'      => $accent,
			'accent_dark' => $accent_dark,
			'bg'          => $bg,
			'surface'     => $surface,
			'text'        => $text,
			'text_2'      => $text2,
		);
		foreach ( clipnuvex_derived_tokens( $cnx_bases ) as $cnx_tok => $cnx_val ) {
			$css .= '--cnx-' . $cnx_tok . ':' . $cnx_val . ';';
		}
	}
	$css .= '}';

	return $css;
}

/**
 * Preconnect/preload de fuentes para CWV.
 */
function clipnuvex_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && ! file_exists( CLIPNUVEX_DIR . 'assets/fonts/fonts.css' ) ) {
		$urls[] = array(
			'href'        => 'https://api.fontshare.com',
			'crossorigin' => 'anonymous',
		);
		$urls[] = array(
			'href'        => 'https://cdn.fontshare.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'clipnuvex_resource_hints', 10, 2 );

/**
 * Preload de la imagen LCP por vista (sincronizado con el orden elegido en Entradas).
 */
function clipnuvex_preload_lcp_image() {
	if ( is_singular( 'video' ) ) {
		if ( function_exists( 'clipnuvex_video_backdrop' ) ) {
			$cnx_backdrop = clipnuvex_video_backdrop( get_queried_object_id() );
			if ( '' === $cnx_backdrop && function_exists( 'clipnuvex_option' ) ) {
				$cnx_backdrop = (string) clipnuvex_option( 'default_poster', '' );
			}
			if ( $cnx_backdrop ) {
				printf(
					'<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n",
					esc_url( $cnx_backdrop )
				);
			}
		}
		return;
	}

	if ( ! ( is_front_page() || is_home() ) || is_paged() ) {
		return;
	}

	$thumb_id    = 0;
	$orientation = null;

	// Usa el mismo helper memoizado que front-page.php para coincidir al 100% con la primera tarjeta
	if ( function_exists( 'clipnuvex_is_on' ) && clipnuvex_is_on( 'show_home_posts' ) && function_exists( 'clipnuvex_get_home_posts_ids' ) ) {
		$home_post_ids = clipnuvex_get_home_posts_ids();
		foreach ( (array) $home_post_ids as $cnx_pid ) {
			$cnx_tid = get_post_thumbnail_id( $cnx_pid );
			if ( $cnx_tid ) {
				$thumb_id    = $cnx_tid;
				$orientation = (string) clipnuvex_option( 'post_card_orientation', 'wide' );
				break;
			}
		}
	}

	if ( ! $thumb_id ) {
		$recent = get_posts(
			array(
				'post_type'           => 'video',
				'posts_per_page'      => 6,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'fields'              => 'ids',
			)
		);
		foreach ( (array) $recent as $cnx_rid ) {
			$cnx_tid = get_post_thumbnail_id( $cnx_rid );
			if ( $cnx_tid ) {
				$thumb_id = $cnx_tid;
				break;
			}
		}
	}

	if ( ! $thumb_id ) {
		return;
	}
	$cnx_img = clipnuvex_card_image( $thumb_id, $orientation );
	if ( ! $cnx_img['url'] ) {
		return;
	}
	printf(
		'<link rel="preload" as="image" href="%s"%s imagesizes="%s" fetchpriority="high">' . "\n",
		esc_url( $cnx_img['url'] ),
		$cnx_img['srcset'] ? ' imagesrcset="' . esc_attr( $cnx_img['srcset'] ) . '"' : '',
		esc_attr( $cnx_img['sizes'] )
	);
}
add_action( 'wp_head', 'clipnuvex_preload_lcp_image', 2 );

/**
 * Preload de las fuentes self-host.
 */
function clipnuvex_preload_fonts() {
	$fonts = array(
		'Satoshi'       => 'assets/fonts/Satoshi-Variable.woff2',
		'Clash Display' => 'assets/fonts/ClashDisplay-Variable.woff2',
	);
	foreach ( $fonts as $family => $font ) {
		if ( ! clipnuvex_font_needed( $family ) ) {
			continue;
		}
		if ( file_exists( CLIPNUVEX_DIR . $font ) ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( CLIPNUVEX_URI . $font )
			);
		}
	}
}
add_action( 'wp_head', 'clipnuvex_preload_fonts', 1 );

/**
 * Cabeceras de seguridad universales.
 */
function clipnuvex_send_safe_headers() {
	if ( is_admin() || headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
}
add_action( 'send_headers', 'clipnuvex_send_safe_headers' );
