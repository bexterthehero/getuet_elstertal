<?php
/**
 * Plugin Name: Reiterferien – Preis im Kalender anzeigen
 * Description: Event Tickets würde bei Wochen mit kostenloser Platz-Anmeldung „Kostenlos“ anzeigen. Bei Reiterferien-Wochen zeigt der Kalender stattdessen den Wochenpreis (individuelles Feld „_ge_wochenpreis“ des Termins).
 */
add_filter( 'tribe_get_cost', function ( $cost, $post_id, $with_currency_symbol ) {
	if ( ! has_term( 'reiterferien', 'tribe_events_cat', $post_id ) ) {
		return $cost;
	}
	$preis = trim( (string) get_post_meta( $post_id, '_ge_wochenpreis', true ) );
	if ( '' === $preis || ! is_numeric( str_replace( ',', '.', $preis ) ) ) {
		return $cost;
	}
	$betrag = number_format( (float) str_replace( ',', '.', $preis ), 2, ',', '.' );
	return $with_currency_symbol ? $betrag . ' € pro Woche' : $betrag;
}, 999, 3 );
