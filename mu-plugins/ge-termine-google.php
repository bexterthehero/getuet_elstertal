<?php
/**
 * Plugin Name: Gestüt Elstertal – Termine: Ort und Google-Angaben
 * Description: Zeigt die Anschrift in deutscher Schreibweise und ergänzt die unsichtbaren Termin-Angaben für Suchmaschinen: ausgebuchte Reiterferien-Wochen werden als ausgebucht gemeldet (Feld „Freie Plätze“ beim Termin).
 */
add_filter( 'tribe_json_ld_event_object', function ( $daten, $args, $post ) {
	// Der Kalender trägt hier nur das Wort „Organization“ ein. Das ist keine gültige Angabe.
	if ( isset( $daten->performer ) && 'Organization' === $daten->performer ) {
		unset( $daten->performer );
	}
	// Veranstalter ist der Hof, keine Person. Die verschlüsselte E-Mail-Adresse ist für Maschinen unlesbar.
	if ( isset( $daten->organizer ) && is_object( $daten->organizer ) ) {
		$daten->organizer->{'@type'} = 'Organization';
		$daten->organizer->url       = home_url( '/' );
		unset( $daten->organizer->email );
	}
	if ( isset( $daten->offers ) && is_object( $daten->offers ) ) {
		$frei = get_post_meta( $post->ID, '_ge_freie_plaetze', true );
		$daten->offers->availability = 'https://schema.org/' . ( '0' === (string) $frei ? 'SoldOut' : 'InStock' );
		// Deutsches Datumsformat versteht der Kalender hier nicht und meldet sonst 1970.
		$daten->offers->validFrom = get_the_date( DATE_ATOM, $post );
	}
	return $daten;
}, 10, 3 );

// Anschrift beim Termin deutsch schreiben (Straße, dann PLZ und Ort) statt „Ort, Bundesland PLZ Germany“.
add_filter( 'tribe_get_full_address', function ( $html, $ort ) {
	$teile = array_filter( [
		tribe_get_address( $ort ),
		trim( tribe_get_zip( $ort ) . ' ' . tribe_get_city( $ort ) ),
	] );
	return $teile ? '<span class="tribe-address">' . implode( '<br>', array_map( 'esc_html', $teile ) ) . '</span>' : $html;
}, 10, 2 );
