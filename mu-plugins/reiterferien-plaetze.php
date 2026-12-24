<?php
/**
 * Plugin Name: Reiterferien – freie Plätze und Buchungsanfragen
 * Description: Jede Reiterferien-Woche im Eventkalender hat ein Feld „Freie Plätze“. Eine Buchungsanfrage reserviert die Plätze vorläufig (auch für Geschwister). Unter „Reiterferien-Anfragen“ im Backend wird jede Anfrage bestätigt oder abgelehnt; beim Ablehnen werden die Plätze wieder frei. Shortcode [reiterferien_termine] zeigt alle Wochen als Tabelle.
 */

const GE_RF_FORMULAR   = 3;                 // Fluent Form „Reiterferien-Buchungsanfrage“
const GE_RF_FELD       = 'ferienwoche';     // Name des Auswahlfelds „Gewünschte Ferienwoche“
const GE_RF_FELD_ANZ   = 'anzahl_kinder';   // Name des Felds „Anzahl der Kinder“
const GE_RF_META       = '_ge_freie_plaetze';
const GE_RF_MAX_KINDER = 6;

// Status einer Anfrage. „Hält Plätze“ = die Plätze sind für diese Anfrage abgezogen.
const GE_RF_STATUS = [
	'reserviert' => [ 'text' => 'Neu – Plätze vorläufig reserviert', 'haelt' => true ],
	'bestaetigt' => [ 'text' => 'Bestätigt', 'haelt' => true ],
	'abgelehnt'  => [ 'text' => 'Abgelehnt – Plätze wieder frei', 'haelt' => false ],
	'warteliste' => [ 'text' => 'Nicht genug Plätze – nichts reserviert', 'haelt' => false ],
];

/* =====================================================================
 * Wochen und Plätze
 * ===================================================================== */

/**
 * Alle kommenden Reiterferien-Wochen aus dem Eventkalender.
 *
 * @param bool $neu Zwischenspeicher verwerfen (nach einer Änderung der Plätze).
 * @return array<int,array{id:int,ferien:string,datum:string,wert:string,preis:string,frei:?int,link:string}>
 */
function ge_rf_wochen( $neu = false ) {
	static $cache = null;
	if ( null !== $cache && ! $neu ) {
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
		$cache[] = ge_rf_woche_daten( $e );
	}
	return $cache;
}

function ge_rf_woche_daten( $e ) {
	$e      = get_post( $e );
	$ferien = preg_match( '/Reiterferien\s+(\S+ferien)/u', $e->post_title, $m ) ? $m[1] : 'Reiterferien';
	$datum  = tribe_get_start_date( $e, false, 'd.m.' ) . '–' . tribe_get_end_date( $e, false, 'd.m.Y' );
	$preis  = (string) get_post_meta( $e->ID, '_EventCost', true );
	$preis  = is_numeric( str_replace( ',', '.', $preis ) ) ? number_format( (float) str_replace( ',', '.', $preis ), 2, ',', '.' ) . ' €' : '';
	return [
		'id'     => $e->ID,
		'ferien' => $ferien,
		'datum'  => $datum,
		'wert'   => $ferien . ' ' . $datum,
		'preis'  => $preis,
		'frei'   => ge_rf_frei( $e->ID ),
		'link'   => get_permalink( $e ),
	];
}

function ge_rf_woche_nach_wert( $wert ) {
	foreach ( ge_rf_wochen() as $w ) {
		if ( $w['wert'] === $wert ) {
			return $w;
		}
	}
	return null;
}

/** Freie Plätze einer Woche, frisch aus der Datenbank. null = nicht begrenzt („auf Anfrage“). */
function ge_rf_frei( $event_id ) {
	wp_cache_delete( $event_id, 'post_meta' );
	$wert = get_post_meta( $event_id, GE_RF_META, true );
	return '' === $wert ? null : max( 0, (int) $wert );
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

/**
 * Führt $arbeit exklusiv aus, damit zwei gleichzeitige Vorgänge (Anfrage, Klick im Backend)
 * die Plätze nicht doppelt zählen. Sperre über einen eindeutigen Eintrag in wp_options.
 */
function ge_rf_exklusiv( callable $arbeit ) {
	$schluessel = 'ge_rf_sperre_plaetze';
	for ( $i = 0; $i < 100; $i++ ) {
		if ( add_option( $schluessel, time(), '', false ) ) {
			try {
				return $arbeit();
			} finally {
				delete_option( $schluessel );
			}
		}
		// Hängengebliebene Sperre (z. B. abgebrochener Aufruf) nach 30 Sekunden aufheben.
		wp_cache_delete( $schluessel, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		$seit = (int) get_option( $schluessel );
		if ( $seit && time() - $seit > 30 ) {
			delete_option( $schluessel );
		}
		usleep( 100000 );
	}
	return new WP_Error( 'ge_rf_besetzt', 'Gerade wird eine andere Anfrage bearbeitet. Bitte in ein paar Sekunden noch einmal versuchen.' );
}

/* =====================================================================
 * Daten einer Anfrage (in Fluent Forms gespeichert)
 * ===================================================================== */

function ge_rf_meta_tabelle() {
	global $wpdb;
	return $wpdb->prefix . 'fluentform_submission_meta';
}

function ge_rf_meta( $anfrage_id, $schluessel ) {
	global $wpdb;
	return $wpdb->get_var( $wpdb->prepare( 'SELECT value FROM ' . ge_rf_meta_tabelle() . ' WHERE response_id = %d AND meta_key = %s ORDER BY id DESC LIMIT 1', $anfrage_id, 'ge_rf_' . $schluessel ) );
}

function ge_rf_meta_setzen( $anfrage_id, $schluessel, $wert ) {
	global $wpdb;
	$tabelle = ge_rf_meta_tabelle();
	$jetzt   = current_time( 'mysql' );
	$id      = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tabelle WHERE response_id = %d AND meta_key = %s ORDER BY id DESC LIMIT 1", $anfrage_id, 'ge_rf_' . $schluessel ) );
	if ( $id ) {
		$wpdb->update( $tabelle, [ 'value' => (string) $wert, 'updated_at' => $jetzt ], [ 'id' => $id ] );
	} else {
		$wpdb->insert( $tabelle, [
			'response_id' => $anfrage_id,
			'form_id'     => GE_RF_FORMULAR,
			'meta_key'    => 'ge_rf_' . $schluessel,
			'value'       => (string) $wert,
			'created_at'  => $jetzt,
			'updated_at'  => $jetzt,
		] );
	}
}

/** Anzahl der Kinder aus den Formulardaten, immer zwischen 1 und GE_RF_MAX_KINDER. */
function ge_rf_anzahl_aus( $daten ) {
	$anzahl = isset( $daten[ GE_RF_FELD_ANZ ] ) ? (int) $daten[ GE_RF_FELD_ANZ ] : 1;
	return min( GE_RF_MAX_KINDER, max( 1, $anzahl ) );
}

/**
 * Setzt den Status einer Anfrage und gleicht die freien Plätze der Woche ab.
 * Mehrfaches Klicken oder ein Wechsel hin und her zählt nie doppelt: Es wird nur
 * die Differenz zwischen „gehaltenen“ und „nötigen“ Plätzen gebucht.
 *
 * @return true|WP_Error
 */
function ge_rf_status_setzen( $anfrage_id, $neuer_status ) {
	if ( ! isset( GE_RF_STATUS[ $neuer_status ] ) ) {
		return new WP_Error( 'ge_rf_status', 'Unbekannter Status.' );
	}
	return ge_rf_exklusiv( function () use ( $anfrage_id, $neuer_status ) {
		$event_id = (int) ge_rf_meta( $anfrage_id, 'woche' );
		$anzahl   = max( 1, (int) ge_rf_meta( $anfrage_id, 'anzahl' ) );
		$gehalten = max( 0, (int) ge_rf_meta( $anfrage_id, 'gehalten' ) );
		$soll     = GE_RF_STATUS[ $neuer_status ]['haelt'] ? $anzahl : 0;
		$fehlt    = $soll - $gehalten;

		if ( $event_id && 0 !== $fehlt ) {
			$frei = ge_rf_frei( $event_id );
			if ( null !== $frei ) {
				if ( $fehlt > $frei ) {
					return new WP_Error( 'ge_rf_voll', sprintf( 'Für diese Woche sind nur noch %d Plätze frei, die Anfrage braucht %d. Bitte erst beim Termin die freien Plätze erhöhen oder ablehnen.', $frei, $fehlt ) );
				}
				update_post_meta( $event_id, GE_RF_META, $frei - $fehlt );
			}
		}
		ge_rf_meta_setzen( $anfrage_id, 'gehalten', $soll );
		ge_rf_meta_setzen( $anfrage_id, 'status', $neuer_status );
		ge_rf_wochen( true );
		return true;
	} );
}

/* =====================================================================
 * Feld „Freie Plätze“ im Termin-Editor
 * ===================================================================== */

add_action( 'add_meta_boxes_tribe_events', function () {
	add_meta_box( 'ge-freie-plaetze', 'Reiterferien: freie Plätze', function ( $post ) {
		wp_nonce_field( 'ge_freie_plaetze', 'ge_freie_plaetze_nonce' );
		$wert = get_post_meta( $post->ID, GE_RF_META, true );
		echo '<p><input type="number" min="0" step="1" name="ge_freie_plaetze" value="' . esc_attr( $wert ) . '" style="width:6em"> Plätze frei</p>';
		$belegt = ge_rf_belegung( $post->ID );
		if ( $belegt['reserviert'] || $belegt['bestaetigt'] ) {
			printf( '<p>Belegt: %d bestätigt, %d vorläufig reserviert. <a href="%s">Anfragen ansehen</a></p>', (int) $belegt['bestaetigt'], (int) $belegt['reserviert'], esc_url( admin_url( 'admin.php?page=ge-reiterferien&woche=' . $post->ID ) ) );
		}
		echo '<p class="description">Anfragen ziehen die Plätze automatisch ab, beim Ablehnen kommen sie zurück. Hier nur ändern, wenn Sie außerhalb der Webseite gebucht oder abgesagt haben. 0 = ausgebucht, leer = „auf Anfrage“.</p>';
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
	ge_rf_exklusiv( function () use ( $post_id, $wert ) {
		if ( '' === $wert ) {
			delete_post_meta( $post_id, GE_RF_META );
		} else {
			update_post_meta( $post_id, GE_RF_META, max( 0, (int) $wert ) );
		}
	} );
} );

/* =====================================================================
 * Buchungsanfrage (Fluent Forms)
 * ===================================================================== */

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

// Prüfen: Gibt es in der Woche noch genug Plätze für alle angemeldeten Kinder?
add_filter( 'fluentform/validate_input_item_select', function ( $fehler, $feld, $daten, $felder, $form ) {
	if ( (int) $form->id !== GE_RF_FORMULAR || ( $feld['name'] ?? '' ) !== GE_RF_FELD ) {
		return $fehler;
	}
	$w = ge_rf_woche_nach_wert( $daten[ GE_RF_FELD ] ?? '' );
	if ( ! $w || null === $w['frei'] ) {
		return $fehler;
	}
	$anzahl = ge_rf_anzahl_aus( $daten );
	if ( 0 === $w['frei'] ) {
		return [ 'Diese Woche ist leider gerade ausgebucht. Bitte wählen Sie eine andere Woche.' ];
	}
	if ( $anzahl > $w['frei'] ) {
		return [ sprintf( 'In dieser Woche %s frei. Bitte weniger Kinder anmelden oder eine andere Woche wählen.', 1 === $w['frei'] ? 'ist nur noch 1 Platz' : 'sind nur noch ' . $w['frei'] . ' Plätze' ) ];
	}
	return $fehler;
}, 10, 5 );

add_filter( 'fluentform/validate_input_item_input_number', function ( $fehler, $feld, $daten, $felder, $form ) {
	if ( (int) $form->id !== GE_RF_FORMULAR || ( $feld['name'] ?? '' ) !== GE_RF_FELD_ANZ ) {
		return $fehler;
	}
	$wert = $daten[ GE_RF_FELD_ANZ ] ?? '';
	// Mindest- und Höchstwert prüft Fluent Forms selbst; hier nur ganze Zahlen erzwingen.
	if ( $fehler || '' === trim( (string) $wert ) ) {
		return $fehler;
	}
	if ( (string) (int) $wert !== trim( (string) $wert ) ) {
		return [ 'Bitte eine ganze Zahl eingeben.' ];
	}
	return $fehler;
}, 10, 5 );

// Neue Anfrage: Plätze vorläufig reservieren.
add_action( 'fluentform/submission_inserted', function ( $id, $daten, $form ) {
	if ( (int) $form->id !== GE_RF_FORMULAR ) {
		return;
	}
	$w      = ge_rf_woche_nach_wert( $daten[ GE_RF_FELD ] ?? '' );
	$anzahl = ge_rf_anzahl_aus( $daten );
	ge_rf_meta_setzen( $id, 'woche', $w ? $w['id'] : 0 );
	ge_rf_meta_setzen( $id, 'anzahl', $anzahl );
	ge_rf_meta_setzen( $id, 'gehalten', 0 );
	$ergebnis = ge_rf_status_setzen( $id, 'reserviert' );
	if ( is_wp_error( $ergebnis ) ) {
		// Zwischen Prüfung und Absenden ist die Woche voll geworden: Anfrage bleibt sichtbar, hält aber keine Plätze.
		ge_rf_meta_setzen( $id, 'status', 'warteliste' );
	}
}, 10, 3 );

// Anfrage in Fluent Forms gelöscht: gehaltene Plätze wieder freigeben.
add_action( 'fluentform/before_deleting_entries', function ( $ids, $form_id ) {
	if ( (int) $form_id !== GE_RF_FORMULAR ) {
		return;
	}
	foreach ( (array) $ids as $id ) {
		if ( (int) ge_rf_meta( $id, 'gehalten' ) > 0 ) {
			ge_rf_status_setzen( (int) $id, 'abgelehnt' );
		}
	}
}, 10, 2 );

// Anfrage in Fluent Forms in den Papierkorb gelegt: wie Ablehnen.
add_action( 'fluentform/after_submission_status_update', function ( $id, $status ) {
	if ( 'trashed' === $status && (int) ge_rf_meta( $id, 'gehalten' ) > 0 ) {
		ge_rf_status_setzen( (int) $id, 'abgelehnt' );
	}
}, 10, 2 );

/* =====================================================================
 * Backend: „Reiterferien-Anfragen“
 * ===================================================================== */

/** Alle Anfragen des Formulars mit ihren Angaben. */
function ge_rf_anfragen( $woche = 0 ) {
	global $wpdb;
	$zeilen = $wpdb->get_results( $wpdb->prepare( "SELECT id, response, created_at FROM {$wpdb->prefix}fluentform_submissions WHERE form_id = %d AND status != 'trashed' ORDER BY id DESC", GE_RF_FORMULAR ) );
	$liste  = [];
	foreach ( $zeilen as $z ) {
		$daten = json_decode( $z->response, true ) ?: [];
		$wid   = (int) ge_rf_meta( $z->id, 'woche' );
		if ( $woche && $wid !== (int) $woche ) {
			continue;
		}
		$liste[] = [
			'id'       => (int) $z->id,
			'eingang'  => $z->created_at,
			'daten'    => $daten,
			'woche'    => $wid,
			'anzahl'   => max( 1, (int) ge_rf_meta( $z->id, 'anzahl' ) ),
			'status'   => ge_rf_meta( $z->id, 'status' ) ?: 'reserviert',
		];
	}
	return $liste;
}

/** Wie viele Kinder einer Woche bestätigt bzw. vorläufig reserviert sind. */
function ge_rf_belegung( $event_id ) {
	$b = [ 'reserviert' => 0, 'bestaetigt' => 0 ];
	foreach ( ge_rf_anfragen( $event_id ) as $a ) {
		if ( isset( $b[ $a['status'] ] ) ) {
			$b[ $a['status'] ] += $a['anzahl'];
		}
	}
	return $b;
}

function ge_rf_offene_anzahl() {
	return count( array_filter( ge_rf_anfragen(), function ( $a ) {
		return in_array( $a['status'], [ 'reserviert', 'warteliste' ], true );
	} ) );
}

add_action( 'admin_menu', function () {
	$offen = ge_rf_offene_anzahl();
	$titel = 'Reiterferien-Anfragen' . ( $offen ? ' <span class="awaiting-mod">' . $offen . '</span>' : '' );
	add_menu_page( 'Reiterferien-Anfragen', $titel, 'edit_others_posts', 'ge-reiterferien', 'ge_rf_seite', 'dashicons-groups', 26 );
} );

// Klick auf „Bestätigen“ / „Ablehnen“: verarbeiten und zurück zur Liste (kein doppeltes Absenden beim Neuladen).
add_action( 'admin_post_ge_rf_status', function () {
	$id     = isset( $_POST['anfrage'] ) ? (int) $_POST['anfrage'] : 0;
	$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
	if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'ge_rf_status_' . $id ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	$ergebnis = ge_rf_status_setzen( $id, $status );
	$zurueck  = wp_get_referer() ?: admin_url( 'admin.php?page=ge-reiterferien' );
	$zurueck  = remove_query_arg( [ 'ge_meldung', 'ge_fehler' ], $zurueck );
	if ( is_wp_error( $ergebnis ) ) {
		$zurueck = add_query_arg( 'ge_fehler', rawurlencode( $ergebnis->get_error_message() ), $zurueck );
	} else {
		$zurueck = add_query_arg( 'ge_meldung', $status, $zurueck );
	}
	wp_safe_redirect( $zurueck . '#anfrage-' . $id );
	exit;
} );

function ge_rf_knopf( $id, $status, $text, $klasse = 'button' ) {
	$frage = 'abgelehnt' === $status ? ' onclick="return confirm(\'Anfrage wirklich ablehnen? Die Plätze werden wieder frei.\');"' : '';
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">'
		. wp_nonce_field( 'ge_rf_status_' . $id, '_wpnonce', true, false )
		. '<input type="hidden" name="action" value="ge_rf_status"><input type="hidden" name="anfrage" value="' . (int) $id . '"><input type="hidden" name="status" value="' . esc_attr( $status ) . '">'
		. '<button type="submit" class="' . esc_attr( $klasse ) . '"' . $frage . '>' . esc_html( $text ) . '</button></form> ';
}

function ge_rf_seite() {
	$filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : 'offen';
	$woche  = isset( $_GET['woche'] ) ? (int) $_GET['woche'] : 0;
	$basis  = admin_url( 'admin.php?page=ge-reiterferien' );

	echo '<div class="wrap"><h1>Reiterferien-Anfragen</h1>';

	if ( ! empty( $_GET['ge_fehler'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( wp_unslash( $_GET['ge_fehler'] ) ) . '</p></div>';
	} elseif ( ! empty( $_GET['ge_meldung'] ) ) {
		$texte = [ 'bestaetigt' => 'Anfrage bestätigt. Bitte die Familie benachrichtigen.', 'abgelehnt' => 'Anfrage abgelehnt. Die Plätze sind wieder frei.', 'reserviert' => 'Anfrage wieder auf „Neu“ gesetzt.' ];
		$m     = sanitize_key( wp_unslash( $_GET['ge_meldung'] ) );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texte[ $m ] ?? 'Gespeichert.' ) . '</p></div>';
	}

	echo '<p>Jede Anfrage reserviert die Plätze vorläufig. Mit <strong>Bestätigen</strong> wird daraus eine feste Buchung, mit <strong>Ablehnen</strong> werden die Plätze wieder frei. Die Familie wird dabei nicht automatisch benachrichtigt.</p>';

	// Übersicht der Wochen.
	echo '<h2>Wochen</h2><table class="widefat striped" style="max-width:900px"><thead><tr><th>Woche</th><th>Freie Plätze</th><th>Bestätigt</th><th>Vorläufig reserviert</th><th></th></tr></thead><tbody>';
	foreach ( ge_rf_wochen( true ) as $w ) {
		$b = ge_rf_belegung( $w['id'] );
		printf(
			'<tr><td><a href="%s">%s</a></td><td><strong>%s</strong></td><td>%d</td><td>%d</td><td><a href="%s">Plätze ändern</a></td></tr>',
			esc_url( add_query_arg( [ 'woche' => $w['id'], 'filter' => 'alle' ], $basis ) ),
			esc_html( $w['ferien'] . ' ' . $w['datum'] ),
			esc_html( null === $w['frei'] ? 'auf Anfrage' : ( 0 === $w['frei'] ? 'ausgebucht' : $w['frei'] ) ),
			(int) $b['bestaetigt'],
			(int) $b['reserviert'],
			esc_url( get_edit_post_link( $w['id'] ) )
		);
	}
	echo '</tbody></table>';

	// Filter.
	$filternamen = [ 'offen' => 'Offen', 'bestaetigt' => 'Bestätigt', 'abgelehnt' => 'Abgelehnt', 'alle' => 'Alle' ];
	echo '<h2 style="margin-top:2em">Anfragen' . ( $woche ? ' für ' . esc_html( get_the_title( $woche ) ) . ' <a class="button button-small" href="' . esc_url( add_query_arg( 'filter', $filter, $basis ) ) . '">alle Wochen</a>' : '' ) . '</h2><ul class="subsubsub">';
	$teile = [];
	foreach ( $filternamen as $k => $t ) {
		$teile[] = '<li><a href="' . esc_url( add_query_arg( array_filter( [ 'filter' => $k, 'woche' => $woche ] ), $basis ) ) . '"' . ( $k === $filter ? ' class="current"' : '' ) . '>' . esc_html( $t ) . '</a></li>';
	}
	echo implode( ' | ', $teile ) . '</ul><div style="clear:both"></div>';

	$anfragen = array_filter( ge_rf_anfragen( $woche ), function ( $a ) use ( $filter ) {
		if ( 'alle' === $filter ) {
			return true;
		}
		if ( 'offen' === $filter ) {
			return in_array( $a['status'], [ 'reserviert', 'warteliste' ], true );
		}
		return $a['status'] === $filter;
	} );

	if ( ! $anfragen ) {
		echo '<p>Keine Anfragen in dieser Ansicht.</p></div>';
		return;
	}

	echo '<table class="widefat striped"><thead><tr><th>Eingang</th><th>Woche</th><th>Kinder</th><th>Eltern</th><th>Hinweise</th><th>Status</th><th>Aktion</th></tr></thead><tbody>';
	foreach ( $anfragen as $a ) {
		$d      = $a['daten'];
		$kinder = esc_html( ( $d['kind_name'] ?? '' ) . ( ! empty( $d['kind_alter'] ) ? ' (' . $d['kind_alter'] . ')' : '' ) );
		if ( ! empty( $d['weitere_kinder'] ) ) {
			$kinder .= '<br>' . nl2br( esc_html( $d['weitere_kinder'] ) );
		}
		$hinweise = array_filter( [
			! empty( $d['reiterfahrung'] ) ? 'Reiterfahrung: ' . $d['reiterfahrung'] : '',
			! empty( $d['gesundheit'] ) ? 'Gesundheit: ' . $d['gesundheit'] : '',
			! empty( $d['nachricht'] ) ? 'Anmerkung: ' . $d['nachricht'] : '',
		] );
		$aktion = '';
		if ( in_array( $a['status'], [ 'reserviert', 'warteliste', 'abgelehnt' ], true ) ) {
			$aktion .= ge_rf_knopf( $a['id'], 'bestaetigt', 'Bestätigen', 'button button-primary' );
		}
		if ( in_array( $a['status'], [ 'reserviert', 'bestaetigt', 'warteliste' ], true ) ) {
			$aktion .= ge_rf_knopf( $a['id'], 'abgelehnt', 'Ablehnen' );
		}
		$farbe = [ 'reserviert' => '#b8975a', 'bestaetigt' => '#2e7d32', 'abgelehnt' => '#8c8f94', 'warteliste' => '#c62828' ][ $a['status'] ] ?? '#333';
		printf(
			'<tr id="anfrage-%1$d"><td>%2$s</td><td>%3$s</td><td><strong>%4$d %5$s</strong><br>%6$s</td><td>%7$s<br><a href="mailto:%8$s">%8$s</a><br>%9$s</td><td>%10$s</td><td><span style="color:%11$s;font-weight:600">%12$s</span></td><td>%13$s<br><a href="%14$s">Alle Angaben</a></td></tr>',
			(int) $a['id'],
			esc_html( mysql2date( 'd.m.Y H:i', $a['eingang'] ) ),
			esc_html( $a['woche'] ? get_the_title( $a['woche'] ) : ( $d[ GE_RF_FELD ] ?? '–' ) ),
			(int) $a['anzahl'],
			1 === $a['anzahl'] ? 'Kind' : 'Kinder',
			$kinder,
			esc_html( $d['eltern_name'] ?? '' ),
			esc_attr( $d['email'] ?? '' ),
			esc_html( $d['telefon'] ?? '' ),
			nl2br( esc_html( implode( "\n", $hinweise ) ) ),
			esc_attr( $farbe ),
			esc_html( GE_RF_STATUS[ $a['status'] ]['text'] ?? $a['status'] ),
			$aktion,
			esc_url( admin_url( 'admin.php?page=fluent_forms&route=entries&form_id=' . GE_RF_FORMULAR . '#/entries/' . $a['id'] ) )
		);
	}
	echo '</tbody></table></div>';
}

/* =====================================================================
 * Formular einmalig um „Anzahl der Kinder“ und „Weitere Kinder“ erweitern
 * ===================================================================== */

add_action( 'wp_loaded', function () {
	if ( get_option( 'ge_rf_formular_v2' ) || ! function_exists( 'wpFluent' ) || ! add_option( 'ge_rf_formular_v2_sperre', time(), '', false ) ) {
		return;
	}
	$form = wpFluent()->table( 'fluentform_forms' )->find( GE_RF_FORMULAR );
	if ( ! $form ) {
		return;
	}
	$felder = json_decode( $form->form_fields, true );
	$namen  = array_map( function ( $f ) {
		return $f['attributes']['name'] ?? '';
	}, $felder['fields'] );

	if ( ! in_array( GE_RF_FELD_ANZ, $namen, true ) ) {
		$pflicht = [ 'value' => true, 'message' => 'Dieses Feld ist erforderlich', 'global_message' => 'Dieses Feld ist erforderlich', 'global' => true ];
		$anzahl  = [
			'index'          => 20,
			'element'        => 'input_number',
			'attributes'     => [ 'type' => 'number', 'name' => GE_RF_FELD_ANZ, 'value' => '1', 'id' => '', 'class' => '', 'placeholder' => '' ],
			'settings'       => [
				'container_class'   => '',
				'label'             => 'Anzahl der Kinder',
				'admin_field_label' => 'Anzahl der Kinder',
				'label_placement'   => '',
				'help_message'      => 'Geschwister oder Freunde können zusammen angemeldet werden (bis ' . GE_RF_MAX_KINDER . ' Kinder).',
				'number_step'       => '1',
				'prefix_label'      => '',
				'suffix_label'      => '',
				'numeric_formatter' => '',
				'validation_rules'  => [
					'required' => $pflicht,
					'numeric'  => [ 'value' => true, 'message' => 'Bitte eine Zahl eingeben', 'global_message' => 'Bitte eine Zahl eingeben', 'global' => true ],
					'min'      => [ 'value' => '1', 'message' => 'Mindestens 1 Kind', 'global_message' => 'Mindestens 1 Kind', 'global' => true ],
					'max'      => [ 'value' => (string) GE_RF_MAX_KINDER, 'message' => 'Höchstens ' . GE_RF_MAX_KINDER . ' Kinder pro Anfrage', 'global_message' => 'Höchstens ' . GE_RF_MAX_KINDER . ' Kinder pro Anfrage', 'global' => true ],
					'digits'   => [ 'value' => '', 'message' => '', 'global_message' => '', 'global' => true ],
				],
				'conditional_logics'   => [],
				'calculation_settings' => [ 'status' => false, 'formula' => '' ],
			],
			'editor_options' => [ 'title' => 'Numerisches Feld', 'icon_class' => 'ff-edit-numeric', 'template' => 'inputText' ],
			'uniqElKey'      => 'el_ge_anzahl_kinder',
		];
		$weitere = [
			'index'          => 21,
			'element'        => 'textarea',
			'attributes'     => [ 'name' => 'weitere_kinder', 'value' => '', 'id' => '', 'class' => '', 'placeholder' => "z. B.\nLena, 9 Jahre\nPaul, 11 Jahre", 'rows' => 3, 'cols' => 2, 'maxlength' => '' ],
			'settings'       => [
				'container_class'    => '',
				'label'              => 'Weitere Kinder (Name und Alter)',
				'admin_field_label'  => 'Weitere Kinder',
				'label_placement'    => '',
				'help_message'       => 'Ein Kind pro Zeile. Allergien bitte unten mit Namen angeben.',
				'validation_rules'   => [ 'required' => $pflicht ],
				'conditional_logics' => [ 'type' => 'any', 'status' => true, 'conditions' => [ [ 'field' => GE_RF_FELD_ANZ, 'value' => '1', 'operator' => '>' ] ] ],
			],
			'editor_options' => [ 'title' => 'Textbereich', 'icon_class' => 'ff-edit-textarea', 'template' => 'inputTextarea' ],
			'uniqElKey'      => 'el_ge_weitere_kinder',
		];
		$neu = [];
		foreach ( $felder['fields'] as $f ) {
			$name = $f['attributes']['name'] ?? '';
			if ( 'kind_name' === $name ) {
				$neu[]                                  = $anzahl;
				$f['settings']['label']             = 'Name des (ersten) Kindes';
				$f['settings']['admin_field_label'] = 'Name des Kindes';
			}
			if ( 'kind_alter' === $name ) {
				$f['settings']['label'] = 'Alter des (ersten) Kindes';
			}
			$neu[] = $f;
			if ( 'kind_alter' === $name ) {
				$neu[] = $weitere;
			}
		}
		$felder['fields'] = $neu;
		wpFluent()->table( 'fluentform_forms' )->where( 'id', GE_RF_FORMULAR )->update( [ 'form_fields' => wp_json_encode( $felder ), 'updated_at' => current_time( 'mysql' ) ] );
	}

	// E-Mails: Eltern erfahren, dass die Plätze vorläufig reserviert sind; das Gestüt, wo es bestätigt.
	$mails = wpFluent()->table( 'fluentform_form_meta' )->where( 'form_id', GE_RF_FORMULAR )->where( 'meta_key', 'notifications' )->get();
	foreach ( $mails as $m ) {
		$n = json_decode( $m->value, true );
		if ( ! is_array( $n ) || empty( $n['message'] ) || false !== strpos( $n['message'], 'anzahl_kinder' ) || false !== strpos( $n['message'], 'Reiterferien-Anfragen' ) ) {
			continue;
		}
		if ( 'field' === ( $n['sendTo']['type'] ?? '' ) ) {
			$n['message'] = '<p>Hallo {inputs.eltern_name},</p><p>vielen Dank für Ihre Anfrage für {inputs.anzahl_kinder} Kind(er) in der Woche {inputs.ferienwoche}. Die Plätze sind für Sie vorläufig reserviert. Wir melden uns persönlich mit der verbindlichen Zusage.</p><p>Herzliche Grüße<br>Ihr Gestüt Elstertal</p>';
		} else {
			$n['message'] .= '<p>Die Plätze sind vorläufig reserviert. Bitte im Backend unter „Reiterferien-Anfragen“ bestätigen oder ablehnen.</p>';
		}
		wpFluent()->table( 'fluentform_form_meta' )->where( 'id', $m->id )->update( [ 'value' => wp_json_encode( $n ) ] );
	}
	update_option( 'ge_rf_formular_v2', current_time( 'mysql' ), false );
}, 30 );

/* =====================================================================
 * Tabelle aller Wochen und Hinweis auf den Termin-Seiten
 * ===================================================================== */

/** Freie Plätze als farbige Plakette. Bis fünf Plätze wird sie dunkelblau hervorgehoben. */
function ge_rf_plakette( $frei ) {
	if ( null === $frei ) {
		return '<span class="ge-plaetze">auf Anfrage</span>';
	}
	if ( 0 === $frei ) {
		return '<span class="ge-plaetze ge-plaetze-voll">ausgebucht</span>';
	}
	return sprintf( '<span class="ge-plaetze%s">%s%d %s</span>', $frei <= 5 ? ' ge-plaetze-wenig' : '', $frei <= 5 ? '<span class="ge-plaetze-nur">nur noch </span>' : '', $frei, 1 === $frei ? 'Platz' : 'Plätze' );
}

add_shortcode( 'reiterferien_termine', function () {
	$wochen = ge_rf_wochen();
	if ( ! $wochen ) {
		return '<p>Die nächsten Termine werden gerade geplant.</p>';
	}
	// Aufeinanderfolgende Wochen derselben Ferien unter einer Zwischenzeile sammeln.
	$gruppen = [];
	foreach ( $wochen as $w ) {
		$letzte = array_key_last( $gruppen );
		if ( null === $letzte || $gruppen[ $letzte ]['ferien'] !== $w['ferien'] ) {
			$gruppen[] = [ 'ferien' => $w['ferien'], 'wochen' => [] ];
			$letzte    = array_key_last( $gruppen );
		}
		$gruppen[ $letzte ]['wochen'][] = $w;
	}
	// Die role-Angaben halten die Tabelle für Vorleseprogramme lesbar, wenn das CSS sie am Handy umordnet.
	$koerper = '';
	foreach ( $gruppen as $g ) {
		$koerper .= '<tbody role="rowgroup"><tr role="row"><th role="rowheader" scope="rowgroup" colspan="3">' . esc_html( $g['ferien'] ) . '</th></tr>';
		foreach ( $g['wochen'] as $w ) {
			$koerper .= sprintf(
				'<tr role="row"%s><td role="cell">%s</td><td role="cell">%s</td><td role="cell">%s</td></tr>',
				0 === $w['frei'] ? ' class="ge-woche-voll"' : '',
				esc_html( $w['datum'] ),
				esc_html( $w['preis'] ),
				ge_rf_plakette( $w['frei'] )
			);
		}
		$koerper .= '</tbody>';
	}
	return '<figure class="wp-block-table ge-reiterferien-termine"><table role="table"><thead role="rowgroup"><tr role="row"><th role="columnheader" scope="col">Woche</th><th role="columnheader" scope="col">Preis pro Kind</th><th role="columnheader" scope="col">Freie Plätze</th></tr></thead>' . $koerper . '</table></figure>';
} );

add_filter( 'the_content', function ( $inhalt ) {
	if ( ! is_singular( 'tribe_events' ) || ! in_the_loop() || ! is_main_query() || ! has_term( 'reiterferien', 'tribe_events_cat' ) ) {
		return $inhalt;
	}
	$frei  = ge_rf_frei( get_the_ID() );
	$seite = get_page_by_path( 'angebote/reiterferien' );
	$link  = $seite ? get_permalink( $seite ) . '#buchung' : home_url( '/angebote/reiterferien/#buchung' );
	$knopf = 0 === $frei ? '' : '<p><a class="wp-block-button__link wp-element-button" href="' . esc_url( $link ) . '">Jetzt Platz anfragen</a></p>';
	return $inhalt . '<p class="ge-freie-plaetze"><strong>Freie Plätze: ' . esc_html( ucfirst( ge_rf_plaetze_text( $frei ) ) ) . '</strong></p>' . $knopf;
}, 20 );
