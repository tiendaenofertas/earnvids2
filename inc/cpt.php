<?php
/**
 * Custom Post Types: video y blog.
 *
 * @package Clipnuvex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra el CPT `video`.
 */
function clipnuvex_register_cpt() {
	$labels = array(
		'name'                  => _x( 'Vídeos', 'Post type general name', 'clipnuvex' ),
		'singular_name'         => _x( 'Vídeo', 'Post type singular name', 'clipnuvex' ),
		'menu_name'             => _x( 'Vídeos', 'Admin Menu text', 'clipnuvex' ),
		'name_admin_bar'        => _x( 'Vídeo', 'Add New on Toolbar', 'clipnuvex' ),
		'add_new'               => __( 'Añadir nuevo', 'clipnuvex' ),
		'add_new_item'          => __( 'Añadir nuevo vídeo', 'clipnuvex' ),
		'new_item'              => __( 'Nuevo vídeo', 'clipnuvex' ),
		'edit_item'             => __( 'Editar vídeo', 'clipnuvex' ),
		'view_item'             => __( 'Ver vídeo', 'clipnuvex' ),
		'all_items'             => __( 'Todos los vídeos', 'clipnuvex' ),
		'search_items'          => __( 'Buscar vídeos', 'clipnuvex' ),
		'not_found'             => __( 'No se encontraron vídeos.', 'clipnuvex' ),
		'not_found_in_trash'    => __( 'No hay vídeos en la papelera.', 'clipnuvex' ),
		'featured_image'        => __( 'Póster (2:3)', 'clipnuvex' ),
		'set_featured_image'    => __( 'Establecer póster', 'clipnuvex' ),
		'remove_featured_image' => __( 'Quitar póster', 'clipnuvex' ),
		'use_featured_image'    => __( 'Usar como póster', 'clipnuvex' ),
		'archives'              => __( 'Archivo de vídeos', 'clipnuvex' ),
		'item_published'        => __( 'Vídeo publicado.', 'clipnuvex' ),
		'item_updated'          => __( 'Vídeo actualizado.', 'clipnuvex' ),
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'query_var'          => true,
		'rewrite'            => array(
			'slug'       => 'video',
			'with_front' => false,
		),
		'capability_type'    => 'post',
		'has_archive'        => true,
		'hierarchical'       => false,
		'menu_position'      => 5,
		'menu_icon'          => 'dashicons-video-alt3',
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'custom-fields' ),
		'taxonomies'         => array( 'categoria_video', 'tag_video' ),
	);

	if ( get_option( 'clipnuvex_migrate_state' ) ) {
		$args['supports'][] = 'comments';
	}

	register_post_type( 'video', apply_filters( 'clipnuvex_cpt_args', $args ) );

	// CPT independiente: Blog (posicionado justo debajo de Vídeos).
	$blog_labels = array(
		'name'                  => _x( 'Blog', 'Post type general name', 'clipnuvex' ),
		'singular_name'         => _x( 'Artículo', 'Post type singular name', 'clipnuvex' ),
		'menu_name'             => _x( 'Blog', 'Admin Menu text', 'clipnuvex' ),
		'name_admin_bar'        => _x( 'Artículo', 'Add New on Toolbar', 'clipnuvex' ),
		'add_new'               => __( 'Add Article', 'clipnuvex' ),
		'add_new_item'          => __( 'Añadir nuevo artículo', 'clipnuvex' ),
		'new_item'              => __( 'Nuevo artículo', 'clipnuvex' ),
		'edit_item'             => __( 'Editar artículo', 'clipnuvex' ),
		'view_item'             => __( 'Ver artículo', 'clipnuvex' ),
		'all_items'             => __( 'Blog', 'clipnuvex' ),
		'search_items'          => __( 'Buscar artículos', 'clipnuvex' ),
		'not_found'             => __( 'No se encontraron artículos.', 'clipnuvex' ),
		'not_found_in_trash'    => __( 'No hay artículos en la papelera.', 'clipnuvex' ),
		'featured_image'        => __( 'Imagen destacada', 'clipnuvex' ),
		'set_featured_image'    => __( 'Establecer imagen destacada', 'clipnuvex' ),
		'remove_featured_image' => __( 'Quitar imagen destacada', 'clipnuvex' ),
		'use_featured_image'    => __( 'Usar como imagen destacada', 'clipnuvex' ),
		'archives'              => __( 'Blog', 'clipnuvex' ),
		'item_published'        => __( 'Artículo publicado.', 'clipnuvex' ),
		'item_updated'          => __( 'Artículo actualizado.', 'clipnuvex' ),
	);

	$blog_args = array(
		'labels'             => $blog_labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'query_var'          => true,
		'rewrite'            => array(
			'slug'       => 'blog',
			'with_front' => false,
		),
		'capability_type'    => 'post',
		'has_archive'        => true,
		'hierarchical'       => false,
		'menu_position'      => 6,
		'menu_icon'          => 'dashicons-admin-post',
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions', 'comments', 'custom-fields' ),
		'taxonomies'         => array( 'categoria_blog', 'tag_blog' ),
	);

	register_post_type( 'blog', apply_filters( 'clipnuvex_blog_cpt_args', $blog_args ) );
}
add_action( 'init', 'clipnuvex_register_cpt' );

/**
 * Regenera automáticamente las reglas de enlaces permanentes una única vez
 * al activar el CPT Blog para que /blog/ funcione sin 404.
 */
function clipnuvex_flush_blog_cpt_rules() {
	if ( ! get_option( 'clipnuvex_blog_cpt_rules_v1' ) ) {
		flush_rewrite_rules( false );
		update_option( 'clipnuvex_blog_cpt_rules_v1', 1 );
	}
}
add_action( 'init', 'clipnuvex_flush_blog_cpt_rules', 99 );