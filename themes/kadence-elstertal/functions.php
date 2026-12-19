<?php
// Kindthema für das Gestüt Elstertal. Schriften liegen lokal (DSGVO-konform, keine Google-Server).
add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style('kadence-elstertal', get_stylesheet_uri(), ['kadence-global'], wp_get_theme()->get('Version'));
	wp_enqueue_script('kadence-elstertal-animationen', get_stylesheet_directory_uri() . '/js/animationen.js', [], wp_get_theme()->get('Version'), ['in_footer' => true, 'strategy' => 'defer']);
}, 20);
add_action('enqueue_block_editor_assets', function () {
	wp_enqueue_style('kadence-elstertal-editor', get_stylesheet_directory_uri() . '/editor.css', [], wp_get_theme()->get('Version'));
});
// Eigene Listen- und Bildstile, im Editor rechts unter "Stile" auswählbar
add_action('init', function () {
	register_block_style('core/list', ['name' => 'haken', 'label' => 'Haken-Liste']);
	register_block_style('core/group', ['name' => 'karte', 'label' => 'Karte']);
	register_block_style('core/cover', ['name' => 'bogen', 'label' => 'Schwung unten']);
	register_block_style('core/separator', ['name' => 'schwung', 'label' => 'Schwung (animiert)']);
	register_block_style('core/button', ['name' => 'gold', 'label' => 'Gold']);
});
