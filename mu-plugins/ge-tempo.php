<?php
/**
 * Plugin Name: Gestüt Elstertal – Ladezeit
 * Description: Lädt Videos erst, wenn sie ins Bild kommen, gibt dem Kopfbild Vorrang, lässt nicht benötigte Dateien weg und speichert neu hochgeladene Fotos als WebP. Ohne Einstellungen.
 */

/* ---------- Neue Fotos: kleine Fassungen als WebP ---------- */

add_filter( 'image_editor_output_format', function ( $formate ) {
	if ( wp_image_editor_supports( [ 'mime_type' => 'image/webp' ] ) ) {
		$formate['image/jpeg'] = 'image/webp';
	}
	return $formate;
} );

/* ---------- Nicht benötigte Dateien weglassen ---------- */

// Emoji-Skript: alle heutigen Browser zeigen Emojis selbst an.
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
} );

/** Ist im Plugin „Instagram Feed“ schon ein Konto verbunden? */
function ge_instagram_verbunden() {
	static $ja = null;
	if ( null === $ja ) {
		global $wpdb;
		$tabelle = $wpdb->prefix . 'sbi_sources';
		$ja      = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabelle ) ) === $tabelle
			&& (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tabelle}" ) > 0; // phpcs:ignore
	}
	return $ja;
}

// Instagram-Dateien erst laden, wenn ein Konto verbunden ist. Dann von selbst wieder an.
function ge_instagram_dateien_weglassen() {
	if ( is_admin() || ge_instagram_verbunden() ) {
		return;
	}
	foreach ( [ wp_styles(), wp_scripts() ] as $liste ) {
		foreach ( $liste->queue as $name ) {
			$quelle = $liste->registered[ $name ]->src ?? '';
			if ( is_string( $quelle ) && false !== strpos( $quelle, '/plugins/instagram-feed/' ) ) {
				$liste->dequeue( $name );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'ge_instagram_dateien_weglassen', 999 );
add_action( 'wp_footer', 'ge_instagram_dateien_weglassen', 5 );

// Ohne verbundenes Konto gibt das Plugin nur eine Fehlermeldung aus. Die braucht kein Besucher.
add_filter( 'pre_do_shortcode_tag', function ( $ausgabe, $tag ) {
	return 'instagram-feed' === $tag && ! is_admin() && ! ge_instagram_verbunden() ? '' : $ausgabe;
}, 10, 2 );

/* ---------- Schriften vorab laden ---------- */

add_action( 'wp_head', function () {
	foreach ( [ 'cormorant-garamond-latin-wght-normal', 'jost-latin-wght-normal' ] as $schrift ) {
		if ( file_exists( get_stylesheet_directory() . "/fonts/{$schrift}.woff2" ) ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_stylesheet_directory_uri() . "/fonts/{$schrift}.woff2" ) );
		}
	}
}, 2 );

/* ---------- Kopfbild zuerst, Logo klein ---------- */

add_filter( 'get_custom_logo_image_attributes', function ( $attr ) {
	$attr['sizes']         = '150px';
	$attr['fetchpriority'] = 'auto';
	return $attr;
} );

add_filter( 'render_block_core/cover', function ( $html ) {
	static $erstes = true;
	if ( is_admin() || wp_is_json_request() ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $erstes && $tags->next_tag( [ 'tag_name' => 'img', 'class_name' => 'wp-block-cover__image-background' ] ) ) {
		$tags->set_attribute( 'fetchpriority', 'high' );
		$tags->remove_attribute( 'loading' );
		$html = $tags->get_updated_html();
	}
	$erstes = false;
	return ge_video_spaeter( $html );
} );

/* ---------- Videos und Vorschaubilder erst bei Bedarf ---------- */

// Das Gegenstück steht am Ende von js/animationen.js im Kindthema.
function ge_video_spaeter( $html ) {
	if ( is_admin() || is_feed() || wp_is_json_request() || false === strpos( $html, '<video' ) || ! wp_script_is( 'kadence-elstertal-animationen', 'enqueued' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'video' ) ) {
		$poster = $tags->get_attribute( 'poster' );
		if ( is_string( $poster ) && '' !== $poster ) {
			$tags->set_attribute( 'data-ge-poster', $poster );
			$tags->remove_attribute( 'poster' );
		}
		$quelle = $tags->get_attribute( 'src' );
		if ( is_string( $quelle ) && null !== $tags->get_attribute( 'autoplay' ) ) {
			$tags->set_attribute( 'data-ge-src', $quelle );
			$tags->remove_attribute( 'src' );
			$tags->set_attribute( 'preload', 'none' );
		}
	}
	return $tags->get_updated_html();
}
add_filter( 'render_block_core/video', 'ge_video_spaeter' );
