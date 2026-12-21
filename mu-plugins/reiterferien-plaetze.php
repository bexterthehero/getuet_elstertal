<?php
/**
 * Plugin Name: Reiterferien – freie Plätze und Buchungsanfrage
 * Description: Jede Reiterferien-Woche im Eventkalender hat ein Feld „Freie Plätze“. Die Buchungsanfrage zeigt nur Wochen mit freien Plätzen (mit Preis und Anzahl) und zählt bei jeder Anfrage einen Platz herunter. Shortcode [reiterferien_termine] zeigt alle Wochen als Tabelle.
 */

const GE_RF_FORMULAR = 3;            // Fluent Form „Reiterferien-Buchungsanfrage“
const GE_RF_FELD     = 'ferienwoche'; // Name des Auswahlfelds
const GE_RF_META     = '_ge_freie_plaetze';

/**
 * Alle kommenden Reiterferien-Wochen aus dem Eventkalender.
 *
 * @return array<int,array{id:int,ferien:string,datum:string,wert:string,preis:string,frei:?int,link:string}>
 */
function ge_rf_wochen() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$cache = [];
	if ( ! function_exists( 'tribe_get_events' ) ) {
		return $cache;
	}
	$events = tribe_get_events( [
		'posts_per_page' => -1,
		'start_date'     => 'now',
		'tax_query'      => [ [ 'taxonomy' => 'tribe_events_cat', 'field' => 'slug', 'terms' => 'reiterferien' ] ],
		'orderby'        => 'event_date',
		'order'          => 'ASC',
	] );
	foreach ( $events as $e ) {
		$ferien = preg_match( '/Reiterferien\s+(\S+ferien)/u', $e->post_title, $m ) ? $m[1] : 'Reiterferien';
		$datum  = tribe_get_start_date( $e, false, 'd.m.' ) . '–' . tribe_get_end_date( $e, false, 'd.m.Y' );
		$preis  = (string) get_post_meta( $e->ID, '_EventCost', true );
		$preis  = is_numeric( str_replace( ',', '.', $preis ) ) ? number_format( (float) str_replace( ',', '.', $preis ), 2, ',', '.' ) . ' €' : '';
		$frei   = get_post_meta( $e->ID, GE_RF_META, true );
		$cache[] = [
			'id'     => $e->ID,
			'ferien' => $ferien,
			'datum'  => $datum,
			'wert'   => $ferien . ' ' . $datum,
			'preis'  => $preis,
			'frei'   => '' === $frei ? null : max( 0, (int) $frei ),
			'link'   => get_permalink( $e ),
		];
	}
	return $cache;
}

function ge_rf_woche_nach_wert( $wert ) {
	foreach ( ge_rf_wochen() as $w ) {
		if ( $w['wert'] === $wert ) {
			return $w;
		}
	}
	return null;
}

function ge_rf_plaetze_text( $frei ) {
	if ( null === $frei ) {
		return 'Plätze auf Anfrage';
	}
	if ( 0 === $frei ) {
		return 'ausgebucht';
	}
	return 'noch ' . $frei . ' ' . ( 1 === $frei ? 'Platz' : 'Plätze' );
}

/* ---------- Feld „Freie Plätze“ im Termin-Editor ---------- */

add_action( 'add_meta_boxes_tribe_events', function () {
	add_meta_box( 'ge-freie-plaetze', 'Reiterferien: freie Plätze', function ( $post ) {
		wp_nonce_field( 'ge_freie_plaetze', 'ge_freie_plaetze_nonce' );
		$wert = get_post_meta( $post->ID, GE_RF_META, true );
		echo '<p><input type="number" min="0" step="1" name="ge_freie_plaetze" value="' . esc_attr( $wert ) . '" style="width:6em"> Plätze frei</p>';
		echo '<p class="description">Nur für Wochen in der Kategorie „Reiterferien“. Jede Buchungsanfrage zieht automatisch einen Platz ab. Bei einer Absage hier wieder erhöhen. 0 = ausgebucht, leer = „auf Anfrage“.</p>';
	}, 'tribe_events', 'side', 'high' );
} );

add_action( 'save_post_tribe_events', function ( $post_id ) {
	if ( ! isset( $_POST['ge_freie_plaetze_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ge_freie_plaetze_nonce'] ) ), 'ge_freie_plaetze' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$wert = isset( $_POST['ge_freie_plaetze'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ge_freie_plaetze'] ) ) ) : '';
	if ( '' === $wert ) {
		delete_post_meta( $post_id, GE_RF_META );
	} else {
		update_post_meta( $post_id, GE_RF_META, max( 0, (int) $wert ) );
	}
} );

/* ---------- Buchungsanfrage (Fluent Forms) ---------- */

// Auswahl „Gewünschte Ferienwoche“: nur Wochen mit freien Plätzen, mit Preis und Anzahl.
add_filter( 'fluentform/rendering_field_data_select', function ( $feld, $form ) {
	if ( (int) $form->id !== GE_RF_FORMULAR || ( $feld['attributes']['name'] ?? '' ) !== GE_RF_FELD ) {
		return $feld;
	}
	$optionen = [];
	foreach ( ge_rf_wochen() as $w ) {
		if ( 0 === $w['frei'] ) {
			continue;
		}
		$optionen[] = [
			'label'      => $w['ferien'] . ': ' . $w['datum'] . ' · ' . $w['preis'] . ' · ' . ge_rf_plaetze_text( $w['frei'] ),
			'value'      => $w['wert'],
			'calc_value' => '',
		];
	}
	$feld['settings']['advanced_options'] = $optionen;
	return $feld;
}, 10, 2 );

// Sicherheitsnetz: Woche zwischenzeitlich ausgebucht?
add_filter( 'fluentform/validate_input_item_select', function ( $fehler, $feld, $daten, $felder, $form ) {
	if ( (int) $form->id !== GE_RF_FORMULAR || ( $feld['name'] ?? ( $feld['raw']['attributes']['name'] ?? '' ) ) !== GE_RF_FELD ) {
		return $fehler;
	}
	$w = ge_rf_woche_nach_wert( $daten[ GE_RF_FELD ] ?? '' );
	if ( $w && 0 === $w['frei'] ) {
		return [ 'Diese Woche ist leider gerade ausgebucht. Bitte wählen Sie eine andere Woche.' ];
	}
	return $fehler;
}, 10, 5 );

// Nach jeder Anfrage einen Platz abziehen.
add_action( 'fluentform/submission_inserted', function ( $id, $daten, $form ) {
	if ( (int) $form->id !== GE_RF_FORMULAR ) {
		return;
	}
	$w = ge_rf_woche_nach_wert( $daten[ GE_RF_FELD ] ?? '' );
	if ( $w && null !== $w['frei'] ) {
		update_post_meta( $w['id'], GE_RF_META, max( 0, $w['frei'] - 1 ) );
	}
}, 10, 3 );

/* ---------- Tabelle aller Wochen ---------- */

add_shortcode( 'reiterferien_termine', function () {
	$wochen = ge_rf_wochen();
	if ( ! $wochen ) {
		return '<p>Die nächsten Termine werden gerade geplant.</p>';
	}
	$zeilen = '';
	foreach ( $wochen as $w ) {
		$plaetze = null === $w['frei'] ? 'auf Anfrage' : ( 0 === $w['frei'] ? '<strong>ausgebucht</strong>' : '<strong>' . $w['frei'] . '</strong> ' . ( 1 === $w['frei'] ? 'Platz' : 'Plätze' ) );
		$zeilen .= sprintf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $w['ferien'] ), esc_html( $w['datum'] ), esc_html( $w['preis'] ), $plaetze );
	}
	return '<figure class="wp-block-table ge-reiterferien-termine"><table><thead><tr><th>Ferien</th><th>Woche</th><th>Preis</th><th>Freie Plätze</th></tr></thead><tbody>' . $zeilen . '</tbody></table></figure>';
} );

/* ---------- Termin-Seite: freie Plätze + Link zur Buchungsanfrage ---------- */

add_filter( 'the_content', function ( $inhalt ) {
	if ( ! is_singular( 'tribe_events' ) || ! in_the_loop() || ! is_main_query() || ! has_term( 'reiterferien', 'tribe_events_cat' ) ) {
		return $inhalt;
	}
	$frei  = get_post_meta( get_the_ID(), GE_RF_META, true );
	$frei  = '' === $frei ? null : (int) $frei;
	$seite = get_page_by_path( 'angebote/reiterferien' );
	$link  = $seite ? get_permalink( $seite ) . '#buchung' : home_url( '/angebote/reiterferien/#buchung' );
	$knopf = 0 === $frei ? '' : '<p><a class="wp-block-button__link wp-element-button" href="' . esc_url( $link ) . '">Jetzt Platz anfragen</a></p>';
	return $inhalt . '<p class="ge-freie-plaetze"><strong>Freie Plätze: ' . esc_html( ucfirst( ge_rf_plaetze_text( $frei ) ) ) . '</strong></p>' . $knopf;
}, 20 );

/* ---------- Einmalige Umstellung von Event Tickets ---------- */

add_action( 'wp_loaded', function () {
	if ( get_option( 'ge_rf_umgestellt' ) || ! add_option( 'ge_rf_umstellung_sperre', time(), '', false ) ) {
		return;
	}
	$protokoll = [];
	$events    = get_posts( [
		'post_type'      => 'tribe_events',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'tax_query'      => [ [ 'taxonomy' => 'tribe_events_cat', 'field' => 'slug', 'terms' => 'reiterferien' ] ],
	] );
	foreach ( $events as $e ) {
		// Freie Plätze aus der bisherigen Platz-Anmeldung übernehmen.
		if ( '' === get_post_meta( $e->ID, GE_RF_META, true ) ) {
			$frei = null;
			if ( class_exists( 'Tribe__Tickets__Tickets' ) ) {
				foreach ( Tribe__Tickets__Tickets::get_all_event_tickets( $e->ID ) as $t ) {
					$frei = ( $frei ?? 0 ) + max( 0, (int) $t->inventory() );
				}
			}
			if ( null !== $frei ) {
				update_post_meta( $e->ID, GE_RF_META, $frei );
			}
		}
		// Platz-Anmeldungen löschen (keine Teilnehmer vorhanden).
		foreach ( get_posts( [ 'post_type' => 'tec_tc_ticket', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_tec_tickets_commerce_event', 'meta_value' => $e->ID ] ) as $tid ) {
			wp_delete_post( $tid, true );
		}
		// Preis wieder ins Kostenfeld.
		$preis = get_post_meta( $e->ID, '_ge_wochenpreis', true );
		if ( '' !== $preis ) {
			update_post_meta( $e->ID, '_EventCost', $preis );
		}
		$inhalt = trim( str_replace( '<!-- wp:tribe/rsvp /-->', '', $e->post_content ) );
		if ( $inhalt !== $e->post_content ) {
			wp_update_post( [ 'ID' => $e->ID, 'post_content' => $inhalt ] );
		}
		$protokoll[] = $e->ID . ': ' . get_post_meta( $e->ID, GE_RF_META, true ) . ' frei';
	}

	// Formular-Auswahl dauerhaft auf die Werte der Wochen setzen (Anzeige kommt aus dem Filter oben).
	if ( function_exists( 'wpFluent' ) ) {
		$form = wpFluent()->table( 'fluentform_forms' )->find( GE_RF_FORMULAR );
		if ( $form ) {
			$felder = json_decode( $form->form_fields, true );
			foreach ( $felder['fields'] as &$f ) {
				if ( ( $f['attributes']['name'] ?? '' ) === GE_RF_FELD ) {
					$f['settings']['advanced_options'] = array_map( function ( $w ) {
						return [ 'label' => $w['ferien'] . ': ' . $w['datum'], 'value' => $w['wert'], 'calc_value' => '' ];
					}, ge_rf_wochen() );
				}
			}
			unset( $f );
			wpFluent()->table( 'fluentform_forms' )->where( 'id', GE_RF_FORMULAR )->update( [ 'form_fields' => wp_json_encode( $felder ) ] );
		}
	}

	// Seite Reiterferien: Termin-Tabelle in den Buchungsbereich verschieben.
	$seite = get_page_by_path( 'angebote/reiterferien' );
	if ( $seite ) {
		$t = $seite->post_content;
		$t = preg_replace( '#<!-- wp:heading \{"level":3\} -->\s*<h3 class="wp-block-heading">Termine 2027</h3>\s*<!-- /wp:heading -->\s*<!-- wp:shortcode -->\s*\[reiterferien_termine\]\s*<!-- /wp:shortcode -->\s*#', '', $t );
		$t = preg_replace( '#<!-- wp:paragraph \{"className":"einleitung"\} -->\s*<p class="einleitung">Die freien Plätze werden automatisch aktualisiert\.[^<]*</p>\s*<!-- /wp:paragraph -->\s*#u', '', $t );
		$t = str_replace(
			'<h2 class="wp-block-heading">Buchung anfragen</h2>',
			'<h2 class="wp-block-heading" id="buchung">Termine und Buchung</h2>',
			$t
		);
		$t = preg_replace(
			'#<p class="einleitung">So geht es: Woche wählen, Angaben ausfüllen, absenden\.#u',
			'<p class="einleitung">So geht es: Woche mit freien Plätzen wählen, Angaben ausfüllen, absenden.',
			$t
		);
		$t = str_replace(
			"<!-- wp:shortcode -->\n[fluentform id=\"3\"]",
			"<!-- wp:shortcode -->\n[reiterferien_termine]\n<!-- /wp:shortcode -->\n<!-- wp:shortcode -->\n[fluentform id=\"3\"]",
			$t
		);
		$t = str_replace( 'href="/veranstaltungen/kategorie/reiterferien/">Termine ansehen', 'href="#buchung">Termine ansehen', $t );
		if ( $t !== $seite->post_content ) {
			wp_update_post( [ 'ID' => $seite->ID, 'post_content' => $t ] );
			$protokoll[] = 'Seite Reiterferien umgestellt';
		}
	}

	// Event Tickets wird nicht mehr gebraucht.
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	if ( is_plugin_active( 'event-tickets/event-tickets.php' ) ) {
		deactivate_plugins( 'event-tickets/event-tickets.php', true );
		$protokoll[] = 'Event Tickets deaktiviert';
	}

	update_option( 'ge_rf_umstellung_protokoll', $protokoll, false );
	update_option( 'ge_rf_umgestellt', current_time( 'mysql' ), false );
}, 30 );
