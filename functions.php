<?php
/**
 * Clipnuvex theme bootstrap.
 *
 * @package Clipnuvex
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLIPNUVEX_VERSION', '1.6.0' );
define( 'CLIPNUVEX_DIR', trailingslashit( get_template_directory() ) );
define( 'CLIPNUVEX_URI', trailingslashit( get_template_directory_uri() ) );

function clipnuvex_require( $relative ) {
	$path = CLIPNUVEX_DIR . ltrim( $relative, '/' );
	if ( file_exists( $path ) ) {
		require_once $path;
	}
}

$clipnuvex_modules = array(
	'inc/setup.php',
	'inc/enqueue.php',
	'inc/cpt.php',
	'inc/taxonomies.php',
	'inc/permalinks.php',
	'inc/meta.php',
	'inc/queries.php',
	'inc/template-tags.php',
	'inc/ads.php',
	'inc/options.php',
	'inc/colors.php',
	'inc/seo.php',
	'inc/schema.php',
	'inc/sitemap.php',
	'inc/i18n.php',
	'inc/demo/class-demo-importer.php',
	'inc/demo/page.php',
	'inc/migrate/class-post-migrator.php',
	'inc/migrate/redirects.php',
	'inc/migrate/page.php',
	'inc/migrate/cli.php',
	'inc/admin/options-page.php',
);

foreach ( $clipnuvex_modules as $clipnuvex_module ) {
	clipnuvex_require( $clipnuvex_module );
}

/*
|---------------------------------------------------------------------------------------------------
| 0. LIMPIEZA DE ATRIBUTOS REL (NOOPENER NOREFERRER) Y OPTIMIZACIÓN DE IMÁGENES PAGESPEED
|---------------------------------------------------------------------------------------------------
*/
add_filter( 'wp_targeted_link_rel', '__return_empty_string', 999 );
add_filter(
	'nav_menu_link_attributes',
	function ( $atts ) {
		if ( ! empty( $atts['rel'] ) ) {
			$rels = array_diff( explode( ' ', $atts['rel'] ), array( 'noopener', 'noreferrer' ) );
			if ( empty( $rels ) ) {
				unset( $atts['rel'] );
			} else {
				$atts['rel'] = implode( ' ', $rels );
			}
		}
		return $atts;
	},
	999
);

add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
add_filter(
	'wp_get_attachment_image_attributes',
	function ( $attr ) {
		if ( isset( $attr['class'] ) && false !== strpos( $attr['class'], 'short-card-img' ) ) {
			$attr['sizes'] = '(max-width: 576px) 160px, 200px';
			if ( ! empty( $attr['srcset'] ) ) {
				$candidates       = array_map( 'trim', explode( ',', $attr['srcset'] ) );
				$small_candidates = array();
				foreach ( $candidates as $cand ) {
					if ( preg_match( '/^(\S+)\s+(\d+)w$/', $cand, $m ) && (int) $m[2] <= 360 ) {
						$small_candidates[] = $cand;
					}
				}
				if ( ! empty( $small_candidates ) ) {
					$attr['srcset'] = implode( ', ', $small_candidates );
				}
			}
		}
		return $attr;
	},
	99
);

/*
|---------------------------------------------------------------------------------------------------
| 1. METABOX SHORTS
|---------------------------------------------------------------------------------------------------
*/
function clipnupor_agregar_metabox_shorts() {
	$tipos_post = array( 'video', 'post' );
	foreach ( $tipos_post as $tipo ) {
		add_meta_box( 'shorts_metabox_id', 'Shorts', 'clipnupor_mostrar_metabox_shorts', $tipo, 'side', 'high' );
	}
}
add_action( 'add_meta_boxes', 'clipnupor_agregar_metabox_shorts' );

function clipnupor_mostrar_metabox_shorts( $post ) {
	wp_nonce_field( 'guardar_shorts_nonce_action', 'shorts_nonce_field' );
	$valor = get_post_meta( $post->ID, 'is_short', true ) ?: 'off';
	?>
	<p style="font-size: 13px; color: #888; margin-bottom: 8px;">¿Este vídeo es un Short vertical?</p>
	<select name="is_short" id="is_short" style="width:100%; border-radius: 4px; padding: 6px;">
		<option value="off" <?php selected( $valor, 'off' ); ?>>No</option>
		<option value="on" <?php selected( $valor, 'on' ); ?>>Sí</option>
	</select>
	<?php
}

function clipnupor_guardar_metabox_shorts( $post_id ) {
	if ( ! isset( $_POST['shorts_nonce_field'] ) || ! wp_verify_nonce( $_POST['shorts_nonce_field'], 'guardar_shorts_nonce_action' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['is_short'] ) ) {
		update_post_meta( $post_id, 'is_short', sanitize_text_field( $_POST['is_short'] ) );
	}
}
add_action( 'save_post', 'clipnupor_guardar_metabox_shorts' );

/*
|---------------------------------------------------------------------------------------------------
| 2. METABOX 3 EMBEDS
|---------------------------------------------------------------------------------------------------
*/
function clipnupor_agregar_metabox_tres_embeds() {
	$tipos_post = array( 'video', 'post' );
	foreach ( $tipos_post as $tipo ) {
		add_meta_box( 'tres_embeds_metabox_id', 'Opciones de Vídeo (Servidores Embed 1, 2 y 3)', 'clipnupor_render_metabox_tres_embeds', $tipo, 'normal', 'high' );
	}
}
add_action( 'add_meta_boxes', 'clipnupor_agregar_metabox_tres_embeds' );

function clipnupor_render_metabox_tres_embeds( $post ) {
	wp_nonce_field( 'guardar_embeds_nonce_action', 'embeds_nonce_field' );
	$embed_1 = get_post_meta( $post->ID, 'embed', true ) ?: get_post_meta( $post->ID, 'video_embed_code_1', true );
	$embed_2 = get_post_meta( $post->ID, 'embed_2', true ) ?: get_post_meta( $post->ID, 'video_embed_code_2', true );
	$embed_3 = get_post_meta( $post->ID, 'embed_3', true ) ?: get_post_meta( $post->ID, 'video_embed_code_3', true );
	?>
	<div style="display: flex; flex-direction: column; gap: 15px; margin-top: 10px;">
		<div>
			<label style="font-weight: bold; display: block; margin-bottom: 5px;">Opción 1 (Embed / Iframe principal):</label>
			<textarea name="video_embed_1" rows="3" style="width: 100%; font-family: monospace; border-radius: 4px;"><?php echo esc_textarea( $embed_1 ); ?></textarea>
		</div>
		<div>
			<label style="font-weight: bold; display: block; margin-bottom: 5px;">Opción 2 (Embed / Iframe secundario):</label>
			<textarea name="video_embed_2" rows="3" style="width: 100%; font-family: monospace; border-radius: 4px;"><?php echo esc_textarea( $embed_2 ); ?></textarea>
		</div>
		<div>
			<label style="font-weight: bold; display: block; margin-bottom: 5px;">Opción 3 (Embed / Iframe alternativo):</label>
			<textarea name="video_embed_3" rows="3" style="width: 100%; font-family: monospace; border-radius: 4px;"><?php echo esc_textarea( $embed_3 ); ?></textarea>
		</div>
	</div>
	<?php
}

function clipnupor_guardar_metabox_tres_embeds( $post_id ) {
	if ( ! isset( $_POST['embeds_nonce_field'] ) || ! wp_verify_nonce( $_POST['embeds_nonce_field'], 'guardar_embeds_nonce_action' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( isset( $_POST['video_embed_1'] ) ) {
		$c1 = trim( $_POST['video_embed_1'] );
		update_post_meta( $post_id, 'embed', $c1 );
		update_post_meta( $post_id, 'video_embed_code_1', $c1 );
	}
	if ( isset( $_POST['video_embed_2'] ) ) {
		$c2 = trim( $_POST['video_embed_2'] );
		update_post_meta( $post_id, 'embed_2', $c2 );
		update_post_meta( $post_id, 'video_embed_code_2', $c2 );
	}
	if ( isset( $_POST['video_embed_3'] ) ) {
		$c3 = trim( $_POST['video_embed_3'] );
		update_post_meta( $post_id, 'embed_3', $c3 );
		update_post_meta( $post_id, 'video_embed_code_3', $c3 );
	}
}
add_action( 'save_post', 'clipnupor_guardar_metabox_tres_embeds' );

/*
|---------------------------------------------------------------------------------------------------
| 3. INTEGRACIONES (GOOGLE ANALYTICS Y CÓDIGO HTML DESDE CLIPNUVEX → INTEGRACIONES)
|---------------------------------------------------------------------------------------------------
*/
function clipnuvex_inyectar_google_analytics() {
	$ga_enable = function_exists( 'clipnuvex_is_on' ) ? clipnuvex_is_on( 'ga_enable' ) : (bool) get_option( 'clipnuvex_ga_enable' );
	if ( ! $ga_enable ) {
		return;
	}
	$ga_id = function_exists( 'clipnuvex_option' ) ? trim( (string) clipnuvex_option( 'ga_id', '' ) ) : trim( (string) get_option( 'clipnuvex_ga_id' ) );
	if ( empty( $ga_id ) ) {
		return;
	}
	?>
	<script>
	(function() {
		var gaId = <?php echo wp_json_encode( $ga_id ); ?>;
		function initGA() {
			if (window.cnxGaLoaded) return;
			window.cnxGaLoaded = true;
			var s = document.createElement('script');
			s.async = true;
			s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gaId);
			document.head.appendChild(s);
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', gaId);
		}
		window.addEventListener('load', function() { setTimeout(initGA, 1500); });
		['scroll', 'touchstart', 'click'].forEach(function(ev) { window.addEventListener(ev, initGA, { once: true, passive: true }); });
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'clipnuvex_inyectar_google_analytics', 20 );

function clipnuvex_inyectar_popunder() {
	$pop_enable = function_exists( 'clipnuvex_is_on' ) ? clipnuvex_is_on( 'pop_enable' ) : (bool) get_option( 'clipnuvex_pop_enable' );
	if ( ! $pop_enable ) {
		return;
	}
	$pop_html = function_exists( 'clipnuvex_option' ) ? trim( (string) clipnuvex_option( 'pop_html', '' ) ) : trim( (string) get_option( 'clipnuvex_pop_html' ) );
	if ( '' === $pop_html ) {
		return;
	}
	echo "\n" . $pop_html . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'wp_head', 'clipnuvex_inyectar_popunder', 99 );

/*
|---------------------------------------------------------------------------------------------------
| 4. MOTOR DE VISITAS: TOP 10 TAGS MÁS VISITADAS
|---------------------------------------------------------------------------------------------------
*/
function cnx_contar_visitas_tags() {
	if ( is_admin() || wp_doing_ajax() ) {
		return;
	}
	if ( ! is_tag() && ! is_tax( 'tag_video' ) ) {
		return;
	}

	$term = get_queried_object();
	if ( ! $term || empty( $term->term_id ) ) {
		return;
	}

	if ( ! empty( $_SERVER['HTTP_USER_AGENT'] ) && preg_match( '/bot|crawl|slurp|spider|mediapartners|lighthouse/i', $_SERVER['HTTP_USER_AGENT'] ) ) {
		return;
	}

	$views = (int) get_term_meta( $term->term_id, 'cnx_tag_views', true );
	update_term_meta( $term->term_id, 'cnx_tag_views', $views + 1 );
}
add_action( 'template_redirect', 'cnx_contar_visitas_tags' );

function cnx_get_top_visited_tags( $limit = 10 ) {
	$transient_key = 'cnx_top_10_visited_tags';
	$cached_tags   = get_transient( $transient_key );

	if ( false !== $cached_tags ) {
		return $cached_tags;
	}

	$taxonomies = array();
	if ( taxonomy_exists( 'tag_video' ) ) {
		$taxonomies[] = 'tag_video';
	}
	if ( taxonomy_exists( 'post_tag' ) ) {
		$taxonomies[] = 'post_tag';
	}
	if ( empty( $taxonomies ) ) {
		$taxonomies = array( 'post_tag' );
	}

	$tags = get_terms(
		array(
			'taxonomy'   => $taxonomies,
			'hide_empty' => true,
			'number'     => $limit,
			'meta_key'   => 'cnx_tag_views',
			'orderby'    => 'meta_value_num',
			'order'      => 'DESC',
		)
	);

	if ( empty( $tags ) || count( $tags ) < $limit ) {
		$exclude_ids = ! empty( $tags ) ? wp_list_pluck( $tags, 'term_id' ) : array();
		$needed      = $limit - count( $tags );

		$fallback_tags = get_terms(
			array(
				'taxonomy'   => $taxonomies,
				'hide_empty' => true,
				'number'     => $needed,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'exclude'    => $exclude_ids,
			)
		);

		if ( ! empty( $fallback_tags ) && ! is_wp_error( $fallback_tags ) ) {
			$tags = array_merge( (array) $tags, (array) $fallback_tags );
		}
	}

	if ( is_wp_error( $tags ) ) {
		$tags = array();
	}

	set_transient( $transient_key, $tags, HOUR_IN_SECONDS );
	return $tags;
}

/*
|---------------------------------------------------------------------------------------------------
| 5. MOTOR DE ORDEN DE ENTRADAS EN EL HOME (LO MÁS NUEVO / QUÉ ESTÁN VIENDO AHORA / ALEATORIO)
|---------------------------------------------------------------------------------------------------
*/

/**
 * Endpoint REST ligero para registrar en tiempo real las entradas que están viendo ahora
 * (compatible con WP Fastest Cache y Redis).
 */
function cnx_register_post_view_endpoint() {
	register_rest_route(
		'clipnuvex/v1',
		'/post-view',
		array(
			'methods'             => 'POST',
			'callback'            => 'cnx_handle_post_view_rest',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'cnx_register_post_view_endpoint' );

/**
 * Procesa la visita a una entrada o artículo de blog y la coloca al inicio de la lista.
 *
 * @param WP_REST_Request $request Petición REST.
 * @return WP_REST_Response
 */
function cnx_handle_post_view_rest( $request ) {
	if ( ! empty( $_SERVER['HTTP_USER_AGENT'] ) && preg_match( '/bot|crawl|slurp|spider|mediapartners|lighthouse|headless/i', (string) $_SERVER['HTTP_USER_AGENT'] ) ) {
		return rest_ensure_response( array( 'ok' => false ) );
	}

	$post_id = absint( $request->get_param( 'post_id' ) );
	if ( ! $post_id ) {
		return rest_ensure_response( array( 'ok' => false ) );
	}

	$post = get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, array( 'post', 'blog' ), true ) ) {
		return rest_ensure_response( array( 'ok' => false ) );
	}

	$recent = get_option( 'cnx_posts_watching_now', array() );
	$recent = is_array( $recent ) ? array_values( array_unique( array_filter( array_map( 'absint', $recent ) ) ) ) : array();

	// Si ya es la #1 más reciente, evitamos escribir innecesariamente
	if ( ! empty( $recent ) && (int) $recent[0] === $post_id ) {
		return rest_ensure_response( array( 'ok' => true ) );
	}

	$recent = array_values( array_diff( $recent, array( $post_id ) ) );
	array_unshift( $recent, $post_id );
	$recent = array_slice( $recent, 0, 60 );

	update_option( 'cnx_posts_watching_now', $recent, false );

	return rest_ensure_response( array( 'ok' => true ) );
}

/**
 * Envía una señal no bloqueante (sendBeacon) tras la carga de una entrada/blog
 * para alimentar el orden "Qué están viendo ahora" sin afectar PageSpeed.
 */
function cnx_print_post_view_beacon() {
	if ( is_admin() || ! is_singular( array( 'post', 'blog' ) ) ) {
		return;
	}
	$post_id = get_queried_object_id();
	if ( ! $post_id ) {
		return;
	}
	$endpoint = esc_url_raw( rest_url( 'clipnuvex/v1/post-view' ) );
	?>
	<script>
	(function() {
		var url = <?php echo wp_json_encode( $endpoint ); ?>;
		var pid = <?php echo (int) $post_id; ?>;
		function sendView() {
			var fd = new FormData();
			fd.append('post_id', pid);
			if (navigator.sendBeacon) {
				navigator.sendBeacon(url, fd);
			} else if (window.fetch) {
				fetch(url, { method: 'POST', body: fd, keepalive: true }).catch(function() {});
			}
		}
		if (document.readyState === 'complete') {
			setTimeout(sendView, 1200);
		} else {
			window.addEventListener('load', function() { setTimeout(sendView, 1200); }, { once: true });
		}
	})();
	</script>
	<?php
}
add_action( 'wp_footer', 'cnx_print_post_view_beacon', 99 );

/**
 * Limpia el pool cacheado de entradas aleatorias cuando se publica, edita o borra una entrada/blog.
 *
 * @param int $post_id ID del post.
 */
function cnx_flush_home_posts_pool( $post_id ) {
	$type = get_post_type( $post_id );
	if ( in_array( $type, array( 'post', 'blog' ), true ) ) {
		delete_transient( 'cnx_home_posts_pool_' . md5( 'post,blog' ) );
		delete_transient( 'cnx_home_posts_pool_' . md5( 'post' ) );
		delete_transient( 'cnx_home_posts_pool_' . md5( 'blog' ) );
	}
}
add_action( 'save_post', 'cnx_flush_home_posts_pool' );
add_action( 'deleted_post', 'cnx_flush_home_posts_pool' );

/**
 * Devuelve los IDs exactos de las entradas a mostrar en el home según la opción elegida:
 * - 'newest'   : Lo más nuevo
 * - 'watching' : Qué están viendo ahora (con respaldo automático de las más nuevas)
 * - 'random'   : Aleatorio (barajado rápido en PHP sobre pool cacheado)
 *
 * Memoizado por petición para que el preload LCP (<head>) y front-page.php
 * muestren exactamente las mismas tarjetas sin consultas duplicadas.
 *
 * @return int[]
 */
function clipnuvex_get_home_posts_ids() {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}

	$count   = function_exists( 'clipnuvex_option' ) ? max( 1, (int) clipnuvex_option( 'home_posts_count', 8 ) ) : 8;
	$types   = function_exists( 'clipnuvex_home_posts_types' ) ? clipnuvex_home_posts_types() : array( 'post', 'blog' );
	$orderby = function_exists( 'clipnuvex_option' ) ? (string) clipnuvex_option( 'home_posts_orderby', 'newest' ) : 'newest';

	$ids = array();

	if ( 'watching' === $orderby ) {
		$recent = get_option( 'cnx_posts_watching_now', array() );
		$recent = is_array( $recent ) ? array_values( array_unique( array_filter( array_map( 'absint', $recent ) ) ) ) : array();

		if ( ! empty( $recent ) ) {
			$valid = get_posts(
				array(
					'post_type'              => $types,
					'post_status'            => 'publish',
					'post__in'               => $recent,
					'orderby'                => 'post__in',
					'posts_per_page'         => $count,
					'ignore_sticky_posts'    => true,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'fields'                 => 'ids',
				)
			);
			$ids = array_map( 'intval', (array) $valid );
		}

		// Completa con las más nuevas si aún faltan para llegar al total configurado
		$needed = $count - count( $ids );
		if ( $needed > 0 ) {
			$fallback = get_posts(
				array(
					'post_type'              => $types,
					'post_status'            => 'publish',
					'posts_per_page'         => $needed,
					'post__not_in'           => $ids,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'ignore_sticky_posts'    => true,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'fields'                 => 'ids',
				)
			);
			$ids = array_merge( $ids, array_map( 'intval', (array) $fallback ) );
		}
	} elseif ( 'random' === $orderby ) {
		$pool_key = 'cnx_home_posts_pool_' . md5( implode( ',', $types ) );
		$pool     = get_transient( $pool_key );
		if ( ! is_array( $pool ) ) {
			$pool = get_posts(
				array(
					'post_type'              => $types,
					'post_status'            => 'publish',
					'posts_per_page'         => 200,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'ignore_sticky_posts'    => true,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'fields'                 => 'ids',
				)
			);
			$pool = array_map( 'intval', (array) $pool );
			set_transient( $pool_key, $pool, 10 * MINUTE_IN_SECONDS );
		}
		if ( ! empty( $pool ) ) {
			shuffle( $pool );
			$ids = array_slice( $pool, 0, $count );
		}
	} else {
		$newest = get_posts(
			array(
				'post_type'              => $types,
				'post_status'            => 'publish',
				'posts_per_page'         => $count,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'fields'                 => 'ids',
			)
		);
		$ids = array_map( 'intval', (array) $newest );
	}

	$memo = $ids;
	return $memo;
}
