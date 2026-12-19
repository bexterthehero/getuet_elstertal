<?php
/**
 * Plugin Name: Adresse automatisch anpassen (Prototyp)
 * Description: Passt die beim Bau verwendete Adresse (http://localhost:8081) und Links wie "/kontakt/" an die aktuelle Adresse an, auch wenn die Seite in einem Unterordner liegt (z. B. http://localhost/gestuet_final/).
 */
add_action( 'init', function () {
	$alt = 'http://localhost:8081';
	$neu = untrailingslashit( home_url() );
	$pfad = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ); // z. B. "/gestuet_final" oder ""
	if ( $alt === $neu && '' === $pfad ) return;
	ob_start( function ( $html ) use ( $alt, $neu, $pfad ) {
		$html = str_replace(
			array( $alt, str_replace( '/', '\/', $alt ), rawurlencode( $alt ) ),
			array( $neu, str_replace( '/', '\/', $neu ), rawurlencode( $neu ) ),
			$html
		);
		if ( '' !== $pfad ) {
			// Links wie href="/kontakt/" zeigen sonst auf die Wurzel des Servers statt auf den Unterordner.
			$q = preg_quote( $pfad, '#' );
			$html = preg_replace( '#\b(href|action)=(["\'])/(?!/)(?!' . substr( $q, 1 ) . '(?:/|\2))#', '$1=$2' . $pfad . '/', $html );
		}
		return $html;
	} );
}, 0 );
