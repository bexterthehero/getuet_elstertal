<?php
/**
 * Plugin Name: REST-Adresse ohne HTTPS (lokal)
 * Description: Event Tickets erzwingt für die Platz-Anmeldung eine https-Adresse. Lokal (XAMPP, ohne SSL) schlägt der Klick auf „Teilnehmen“ dann fehl. Läuft die Seite ohne SSL, wird die Adresse auf http zurückgesetzt. Mit SSL (Live-Seite) ändert sich nichts.
 */
add_filter( 'rest_url', function ( $url ) {
	if ( is_ssl() || 0 !== strpos( $url, 'https://' ) ) {
		return $url;
	}
	$home = wp_parse_url( home_url(), PHP_URL_SCHEME );
	return 'http' === $home ? 'http://' . substr( $url, 8 ) : $url;
}, 99 );
