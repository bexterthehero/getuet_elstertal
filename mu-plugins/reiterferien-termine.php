<?php
/**
 * Plugin Name: Reiterferien – Termine mit freien Plätzen
 * Description: Shortcode [reiterferien_termine] zeigt alle kommenden Reiterferien-Wochen aus dem Eventkalender mit Preis und aktuell freien Plätzen (aus Event Tickets). Neue Wochen erscheinen automatisch, sobald sie im Kalender in der Kategorie „Reiterferien“ angelegt sind.
 */

add_shortcode( 'reiterferien_termine', function () {
	if ( ! function_exists( 'tribe_get_events' ) ) {
		return '';
	}

	$wochen = tribe_get_events( [
		'posts_per_page' => -1,
		'start_date'     => 'now',
		'tax_query'      => [ [ 'taxonomy' => 'tribe_events_cat', 'field' => 'slug', 'terms' => 'reiterferien' ] ],
		'orderby'        => 'event_date',
		'order'          => 'ASC',
	] );

	if ( empty( $wochen ) ) {
		return '<p>Die nächsten Termine werden gerade geplant.</p>';
	}

	$zeilen = '';
	foreach ( $wochen as $woche ) {
		$start = tribe_get_start_date( $woche, false, 'd.m.' );
		$ende  = tribe_get_end_date( $woche, false, 'd.m.Y' );

		// Ferienname aus dem Titel, z. B. „Reiterferien Sommerferien 2027: …“ → „Sommerferien“.
		$ferien = preg_match( '/Reiterferien\s+(\S+ferien)/u', $woche->post_title, $m ) ? $m[1] : '';

		$preis = get_post_meta( $woche->ID, '_ge_wochenpreis', true );
		$preis = is_numeric( str_replace( ',', '.', (string) $preis ) ) ? number_format( (float) str_replace( ',', '.', $preis ), 2, ',', '.' ) . ' €' : '';

		$frei = null;
		if ( class_exists( 'Tribe__Tickets__Tickets' ) ) {
			foreach ( Tribe__Tickets__Tickets::get_all_event_tickets( $woche->ID ) as $ticket ) {
				$bestand = (int) $ticket->inventory();
				if ( -1 === $bestand ) {
					$frei = null;
					break;
				}
				$frei = ( $frei ?? 0 ) + max( 0, $bestand );
			}
		}

		if ( null === $frei ) {
			$plaetze = 'auf Anfrage';
		} elseif ( 0 === $frei ) {
			$plaetze = '<strong>ausgebucht</strong>';
		} else {
			$plaetze = '<strong>' . $frei . '</strong> ' . ( 1 === $frei ? 'Platz' : 'Plätze' );
		}

		$zeilen .= sprintf(
			'<tr><td>%s</td><td><a href="%s">%s–%s</a></td><td>%s</td><td>%s</td></tr>',
			esc_html( $ferien ),
			esc_url( get_permalink( $woche ) ),
			esc_html( $start ),
			esc_html( $ende ),
			esc_html( $preis ),
			$plaetze
		);
	}

	return '<figure class="wp-block-table ge-reiterferien-termine"><table><thead><tr><th>Ferien</th><th>Woche</th><th>Preis</th><th>Freie Plätze</th></tr></thead><tbody>'
		. $zeilen . '</tbody></table></figure>';
} );

// Einmalig: die feste Termin-Tabelle auf der Seite „Reiterferien“ durch den Shortcode ersetzen.
add_action( 'wp_loaded', function () {
	if ( get_option( 'ge_reiterferien_termine_umgestellt' ) || ! add_option( 'ge_reiterferien_termine_sperre', time(), '', false ) ) {
		return;
	}
	$seite = get_page_by_path( 'angebote/reiterferien' );
	if ( $seite && false === strpos( $seite->post_content, '[reiterferien_termine]' ) ) {
		$neu = preg_replace(
			'#(<h3 class="wp-block-heading">Termine 2027</h3>\s*<!-- /wp:heading -->\s*)<!-- wp:table -->.*?<!-- /wp:table -->#s',
			"$1<!-- wp:shortcode -->\n[reiterferien_termine]\n<!-- /wp:shortcode -->",
			$seite->post_content,
			1,
			$anzahl
		);
		if ( $anzahl ) {
			$neu = str_replace(
				'Wie viele Plätze in jeder Woche noch frei sind, sehen Sie im <a href="/veranstaltungen/kategorie/reiterferien/">Eventkalender</a>.',
				'Die freien Plätze werden automatisch aktualisiert. Einen Platz reservieren Sie mit einem Klick auf die gewünschte Woche.',
				$neu
			);
			wp_update_post( [ 'ID' => $seite->ID, 'post_content' => $neu ] );
		}
	}
	update_option( 'ge_reiterferien_termine_umgestellt', current_time( 'mysql' ), false );
}, 20 );
