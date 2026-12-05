<?php
/**
 * Taxonomías: categoria_video, tag_video, categoria_blog y tag_blog.
 *
 * @package Clipnuvex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base de URL de las categorías según el idioma del SITIO.
 *
 * @return string
 */
function clipnuvex_category_base() {
	$lang = function_exists( 'clipnuvex_site_lang' ) ? clipnuvex_site_lang() : 'en';
	$base = ( 'en' === $lang ) ? 'categories' : 'categoria';
	$base = (string) apply_filters( 'clipnuvex_category_base', $base, $lang );
	return preg_match( '/^[a-z0-9][a-z0-9-]*$/', $base ) ? $base : 'categoria';
}

/**
 * Registra las taxonomías del CPT video y del CPT blog.
 */
function clipnuvex_register_taxonomies() {
	// Categoría de vídeo (jerárquica).
	$cat_labels = array(
		'name'              => _x( 'Categorías', 'taxonomy general name', 'clipnuvex' ),
		'singular_name'     => _x( 'Categoría', 'taxonomy singular name', 'clipnuvex' ),
		'search_items'      => __( 'Buscar categorías', 'clipnuvex' ),
		'all_items'         => __( 'Todas las categorías', 'clipnuvex' ),
		'parent_item'       => __( 'Categoría superior', 'clipnuvex' ),
		'parent_item_colon' => __( 'Categoría superior:', 'clipnuvex' ),
		'edit_item'         => __( 'Editar categoría', 'clipnuvex' ),
		'update_item'       => __( 'Actualizar categoría', 'clipnuvex' ),
		'add_new_item'      => __( 'Añadir nueva categoría', 'clipnuvex' ),
		'new_item_name'     => __( 'Nombre de la nueva categoría', 'clipnuvex' ),
		'menu_name'         => __( 'Categorías', 'clipnuvex' ),
	);

	register_taxonomy(
		'categoria_video',
		array( 'video' ),
		array(
			'hierarchical'      => true,
			'labels'            => $cat_labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'       => clipnuvex_category_base(),
				'with_front' => false,
			),
		)
	);

	// Tag de vídeo (no jerárquica).
	$tag_labels = array(
		'name'                       => _x( 'Tags', 'taxonomy general name', 'clipnuvex' ),
		'singular_name'              => _x( 'Tag', 'taxonomy singular name', 'clipnuvex' ),
		'search_items'               => __( 'Buscar tags', 'clipnuvex' ),
		'popular_items'              => __( 'Tags populares', 'clipnuvex' ),
		'all_items'                  => __( 'Todos los tags', 'clipnuvex' ),
		'edit_item'                  => __( 'Editar tag', 'clipnuvex' ),
		'update_item'                => __( 'Actualizar tag', 'clipnuvex' ),
		'add_new_item'               => __( 'Añadir nuevo tag', 'clipnuvex' ),
		'new_item_name'              => __( 'Nombre del nuevo tag', 'clipnuvex' ),
		'separate_items_with_commas' => __( 'Separa los tags con comas', 'clipnuvex' ),
		'add_or_remove_items'        => __( 'Añadir o quitar tags', 'clipnuvex' ),
		'choose_from_most_used'      => __( 'Elegir entre los más usados', 'clipnuvex' ),
		'menu_name'                  => __( 'Tags', 'clipnuvex' ),
	);

	register_taxonomy(
		'tag_video',
		array( 'video' ),
		array(
			'hierarchical'      => false,
			'labels'            => $tag_labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'       => 'tag',
				'with_front' => false,
			),
		)
	);

	// Categorías del Blog (jerárquica, independiente de Vídeos y Entradas).
	$blog_cat_labels = array(
		'name'              => _x( 'Categorías', 'taxonomy general name', 'clipnuvex' ),
		'singular_name'     => _x( 'Categoría', 'taxonomy singular name', 'clipnuvex' ),
		'search_items'      => __( 'Buscar categorías', 'clipnuvex' ),
		'all_items'         => __( 'Todas las categorías', 'clipnuvex' ),
		'parent_item'       => __( 'Categoría superior', 'clipnuvex' ),
		'parent_item_colon' => __( 'Categoría superior:', 'clipnuvex' ),
		'edit_item'         => __( 'Editar categoría', 'clipnuvex' ),
		'update_item'       => __( 'Actualizar categoría', 'clipnuvex' ),
		'add_new_item'      => __( 'Añadir nueva categoría', 'clipnuvex' ),
		'new_item_name'     => __( 'Nombre de la nueva categoría', 'clipnuvex' ),
		'menu_name'         => __( 'Categorías', 'clipnuvex' ),
	);

	register_taxonomy(
		'categoria_blog',
		array( 'blog' ),
		array(
			'hierarchical'      => true,
			'labels'            => $blog_cat_labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'       => 'categoria-blog',
				'with_front' => false,
			),
		)
	);

	// Etiquetas del Blog (no jerárquica, independiente).
	$blog_tag_labels = array(
		'name'                       => _x( 'Etiquetas', 'taxonomy general name', 'clipnuvex' ),
		'singular_name'              => _x( 'Etiqueta', 'taxonomy singular name', 'clipnuvex' ),
		'search_items'               => __( 'Buscar etiquetas', 'clipnuvex' ),
		'popular_items'              => __( 'Etiquetas populares', 'clipnuvex' ),
		'all_items'                  => __( 'Todas las etiquetas', 'clipnuvex' ),
		'edit_item'                  => __( 'Editar etiqueta', 'clipnuvex' ),
		'update_item'                => __( 'Actualizar etiqueta', 'clipnuvex' ),
		'add_new_item'               => __( 'Añadir nueva etiqueta', 'clipnuvex' ),
		'new_item_name'              => __( 'Nombre de la nueva etiqueta', 'clipnuvex' ),
		'separate_items_with_commas' => __( 'Separa las etiquetas con comas', 'clipnuvex' ),
		'add_or_remove_items'        => __( 'Añadir o quitar etiquetas', 'clipnuvex' ),
		'choose_from_most_used'      => __( 'Elegir entre las más usadas', 'clipnuvex' ),
		'menu_name'                  => __( 'Etiquetas', 'clipnuvex' ),
	);

	register_taxonomy(
		'tag_blog',
		array( 'blog' ),
		array(
			'hierarchical'      => false,
			'labels'            => $blog_tag_labels,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'query_var'         => true,
			'rewrite'           => array(
				'slug'       => 'etiqueta-blog',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'clipnuvex_register_taxonomies' );

/**
 * 301 entre las dos bases de categoría (/categoria/ ES ⇄ /categories/ EN) tras
 * un cambio de idioma.
 */
function clipnuvex_category_base_redirect() {
	if ( is_admin() || ( ! is_404() && ! is_attachment() ) ) {
		return;
	}
	$request = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$path    = (string) wp_parse_url( $request, PHP_URL_PATH );
	$home    = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = substr( $path, strlen( $home ) );
	}
	if ( ! preg_match( '#^/(categoria|categories)/([^/]+)(/.*)?$#', $path, $m ) ) {
		return;
	}
	$current = clipnuvex_category_base();
	if ( $m[1] === $current ) {
		return;
	}
	if ( function_exists( 'clipnuvex_slug_owner' ) && clipnuvex_slug_owner( $m[1], array( 'page', 'post' ), true ) ) {
		return;
	}
	$term = get_term_by( 'slug', sanitize_title( $m[2] ), 'categoria_video' );
	if ( ! $term instanceof WP_Term ) {
		return;
	}
	$rest   = ( isset( $m[3] ) && '' !== $m[3] ) ? $m[3] : '/';
	$target = home_url( '/' . $current . '/' . $term->slug . $rest );
	if ( isset( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$target .= '?' . (string) wp_unslash( $_SERVER['QUERY_STRING'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	wp_safe_redirect( $target, 301 );
	exit;
}
add_action( 'template_redirect', 'clipnuvex_category_base_redirect', 0 );

/**
 * Al cambiar el idioma del sitio cambia la base de URL de las categorías.
 *
 * @param mixed $old_value Valor anterior de clipnuvex_options.
 * @param mixed $value     Valor nuevo.
 */
function clipnuvex_lang_option_changed( $old_value, $value ) {
	if ( ! function_exists( 'clipnuvex_lang_from_options' ) ) {
		return;
	}
	if ( clipnuvex_lang_from_options( $old_value ) !== clipnuvex_lang_from_options( $value ) ) {
		delete_option( 'clipnuvex_rules_ver' );
	}
}
add_action( 'update_option_clipnuvex_options', 'clipnuvex_lang_option_changed', 10, 2 );

/**
 * Variante para el primer guardado del panel.
 *
 * @param string $option Nombre de la option.
 * @param mixed  $value  Valor guardado.
 */
function clipnuvex_lang_option_added( $option, $value ) {
	clipnuvex_lang_option_changed( array(), $value );
}
add_action( 'add_option_clipnuvex_options', 'clipnuvex_lang_option_added', 10, 2 );

/**
 * Devuelve la URL de la imagen destacada de un término de categoría.
 *
 * @param int    $term_id ID del término.
 * @param string $size    Tamaño de imagen.
 * @return string URL o cadena vacía.
 */
function clipnuvex_term_image_url( $term_id, $size = 'clipnuvex-backdrop' ) {
	$attachment_id = absint( get_term_meta( $term_id, 'clipnuvex_term_image', true ) );
	if ( $attachment_id ) {
		$src = wp_get_attachment_image_url( $attachment_id, $size );
		if ( $src ) {
			return $src;
		}
	}
	return '';
}

/**
 * Gradiente de marca por nombre de categoría.
 *
 * @param string $name Nombre de la categoría.
 * @return string Valor CSS de background-image.
 */
function clipnuvex_category_gradient( $name ) {
	$map = array(
		'Acción'          => 'linear-gradient(140deg,#3a1216,#5B3CE0)',
		'Drama'           => 'linear-gradient(140deg,#1a1c33,#3b3f8c)',
		'Comedia'         => 'linear-gradient(140deg,#2e2410,#b8901f)',
		'Terror'          => 'linear-gradient(140deg,#1a0f14,#5a1230)',
		'Anime'           => 'linear-gradient(140deg,#2a1230,#8b2fb0)',
		'Ciencia Ficción' => 'linear-gradient(140deg,#0c2030,#1f7a8c)',
		'Documentales'    => 'linear-gradient(140deg,#14241a,#2e7d5b)',
		'Romance'         => 'linear-gradient(140deg,#3a1226,#c23a6e)',
		'Thriller'        => 'linear-gradient(140deg,#1c1f2e,#4a5270)',
		'Aventura'        => 'linear-gradient(140deg,#26321a,#5e8c2e)',
		'Fantasía'        => 'linear-gradient(140deg,#241640,#5a3ca6)',
		'Crimen'          => 'linear-gradient(140deg,#1a1a1f,#54545f)',
	);

	if ( isset( $map[ $name ] ) ) {
		return $map[ $name ];
	}

	$hue = abs( crc32( $name ) ) % 360;
	return sprintf( 'linear-gradient(140deg,hsl(%1$d,40%%,14%%),hsl(%2$d,55%%,38%%))', $hue, ( $hue + 28 ) % 360 );
}