<?php
// Baut den Prototyp: Seiten, Menü, Events, Formulare. Ausführen mit: wp eval-file build.php
$ids = [];
foreach (file('/home/user/scripts/media-ids.txt', FILE_IGNORE_NEW_LINES) as $l) { [$k, $v] = explode('=', $l); $ids[$k] = (int) $v; }
function u($id, $size = 'large') { return wp_get_attachment_image_url($id, $size); }
function h($t, $l = 2, $align = '') { $a = $align ? ',"textAlign":"' . $align . '"' : ''; $cls = $align ? ' has-text-align-' . $align : '';
  return "<!-- wp:heading {\"level\":$l$a} -->\n<h$l class=\"wp-block-heading$cls\">$t</h$l>\n<!-- /wp:heading -->\n"; }
function p($t) { return "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n"; }
function ul($items) { $o = "<!-- wp:list {\"className\":\"is-style-haken\"} -->\n<ul class=\"wp-block-list is-style-haken\">"; foreach ($items as $i) $o .= "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->"; return $o . "</ul>\n<!-- /wp:list -->\n"; }
function ol($items) { $o = "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">"; foreach ($items as $i) $o .= "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->"; return $o . "</ol>\n<!-- /wp:list -->\n"; }
function img($id, $alt) { $src = u($id);
  return "<!-- wp:image {\"id\":$id,\"sizeSlug\":\"large\",\"linkDestination\":\"none\",\"aspectRatio\":\"4/3\",\"scale\":\"cover\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"$src\" alt=\"$alt\" class=\"wp-image-$id\" style=\"aspect-ratio:4/3;object-fit:cover\"/></figure>\n<!-- /wp:image -->\n"; }
function btn($t, $url) { return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"$url\">$t</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n"; }
function cols($arr) { $o = "<!-- wp:columns -->\n<div class=\"wp-block-columns\">"; foreach ($arr as $c) $o .= "<!-- wp:column -->\n<div class=\"wp-block-column\">$c</div>\n<!-- /wp:column -->"; return $o . "</div>\n<!-- /wp:columns -->\n"; }
function cover($id, $inner, $minh = 520) { $src = u($id, 'full');
  return "<!-- wp:cover {\"url\":\"$src\",\"id\":$id,\"dimRatio\":40,\"minHeight\":$minh,\"align\":\"full\"} -->\n<div class=\"wp-block-cover alignfull\" style=\"min-height:{$minh}px\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-40 has-background-dim\"></span><img class=\"wp-block-cover__image-background wp-image-$id\" alt=\"\" src=\"$src\" data-object-fit=\"cover\"/><div class=\"wp-block-cover__inner-container\">$inner</div></div>\n<!-- /wp:cover -->\n"; }
function group($inner, $bg = 'theme-palette8') { return "<!-- wp:group {\"backgroundColor\":\"$bg\",\"style\":{\"spacing\":{\"padding\":{\"top\":\"2rem\",\"bottom\":\"2rem\",\"left\":\"2rem\",\"right\":\"2rem\"}}},\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group has-$bg-background-color has-background\" style=\"padding-top:2rem;padding-right:2rem;padding-bottom:2rem;padding-left:2rem\">$inner</div>\n<!-- /wp:group -->\n"; }
function table($rows, $head = null) { $o = "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table>";
  if ($head) { $o .= '<thead><tr>'; foreach ($head as $c) $o .= "<th>$c</th>"; $o .= '</tr></thead>'; }
  $o .= '<tbody>'; foreach ($rows as $r) { $o .= '<tr>'; foreach ($r as $c) $o .= "<td>$c</td>"; $o .= '</tr>'; } return $o . "</tbody></table></figure>\n<!-- /wp:table -->\n"; }
function sc($s) { return "<!-- wp:shortcode -->\n$s\n<!-- /wp:shortcode -->\n"; }
function page($title, $slug, $content, $parent = 0, $order = 0) {
  $ex = get_page_by_path($parent ? get_post_field('post_name', $parent) . '/' . $slug : $slug);
  $arr = ['post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_status' => 'publish', 'post_type' => 'page', 'post_parent' => $parent, 'menu_order' => $order];
  if ($ex) { $arr['ID'] = $ex->ID; return wp_update_post($arr); } return wp_insert_post($arr); }

// ---------- Formulare (Fluent Forms) ----------
$D = include WP_PLUGIN_DIR . '/fluentform/app/Services/FormBuilder/DefaultElements.php';
$k = 0;
function fel($D, $group, $type, $name, $label, $req = false, $extra = []) { global $k; $k++;
  $e = $D[$group][$type]; $e['attributes']['name'] = $name; $e['settings']['label'] = $label; $e['settings']['admin_field_label'] = $label;
  if (isset($e['settings']['validation_rules']['required'])) $e['settings']['validation_rules']['required']['value'] = $req;
  $e['uniqElKey'] = 'el_' . (1700000000000 + $k); $e['index'] = $k;
  foreach ($extra as $path => $v) { $ref = &$e; foreach (explode('.', $path) as $seg) { $ref = &$ref[$seg]; } $ref = $v; unset($ref); }
  return $e; }
function opts($list) { return array_map(fn($o) => ['label' => $o, 'value' => $o, 'calc_value' => ''], $list); }
function submitbtn($text) { return ['uniqElKey' => 'el_submit', 'element' => 'button', 'attributes' => ['type' => 'submit', 'class' => ''],
  'settings' => ['align' => 'left', 'button_style' => 'default', 'container_class' => '', 'help_message' => '', 'background_color' => '#14213d', 'button_size' => 'md', 'color' => '#ffffff', 'button_ui' => ['type' => 'default', 'text' => $text, 'img_url' => '']],
  'editor_options' => ['title' => 'Submit Button']]; }
$gdpr = fn() => fel($D, 'advanced', 'gdpr_agreement', 'datenschutz', 'Datenschutz', true, ['settings.tnc_html' => 'Ich bin einverstanden, dass meine Angaben zur Bearbeitung meiner Anfrage gespeichert werden. Mehr dazu in der <a href="/datenschutz/">Datenschutzerklärung</a>.']);

$kontakt = ['fields' => [
  fel($D, 'general', 'input_text', 'name', 'Name', true, ['attributes.placeholder' => 'Vor- und Nachname']),
  fel($D, 'general', 'input_email', 'email', 'E-Mail', true, ['attributes.placeholder' => 'ihre@email.de']),
  fel($D, 'general', 'input_text', 'telefon', 'Telefon (optional)', false),
  fel($D, 'general', 'select', 'anliegen', 'Anliegen', true, ['settings.placeholder' => '- Bitte wählen -', 'settings.advanced_options' => opts(['Reiterferien', 'Reitausbildung', 'Pferdepension', 'Reittouristik', 'Pferdekauf', 'Sonstiges'])]),
  fel($D, 'general', 'textarea', 'nachricht', 'Nachricht', true, ['attributes.placeholder' => 'Ihre Nachricht an uns']),
  $gdpr()], 'submitButton' => submitbtn('Nachricht senden')];

$buchung = ['fields' => [
  fel($D, 'general', 'select', 'ferienwoche', 'Gewünschte Ferienwoche', true, ['settings.placeholder' => '- Bitte wählen -', 'settings.advanced_options' => opts(['11.07.–17.07.2027', '18.07.–24.07.2027', '25.07.–31.07.2027', '01.08.–07.08.2027'])]),
  fel($D, 'general', 'input_text', 'kind_name', 'Name des Kindes', true),
  fel($D, 'general', 'input_number', 'kind_alter', 'Alter des Kindes', true),
  fel($D, 'general', 'select', 'reiterfahrung', 'Reiterfahrung', true, ['settings.placeholder' => '- Bitte wählen -', 'settings.advanced_options' => opts(['Keine (Anfänger)', 'Etwas (geführt geritten)', 'Sicher in Schritt, Trab und Galopp'])]),
  fel($D, 'general', 'textarea', 'gesundheit', 'Allergien, Unverträglichkeiten, Medikamente', false, ['attributes.rows' => 3]),
  fel($D, 'general', 'input_text', 'eltern_name', 'Name eines Elternteils', true),
  fel($D, 'general', 'input_email', 'email', 'E-Mail', true, ['attributes.placeholder' => 'ihre@email.de']),
  fel($D, 'general', 'input_text', 'telefon', 'Telefon (für Notfälle)', true),
  fel($D, 'general', 'textarea', 'nachricht', 'Anmerkungen (optional)', false, ['attributes.rows' => 3]),
  $gdpr()], 'submitButton' => submitbtn('Buchung anfragen')];

global $wpdb; $T = $wpdb->prefix . 'fluentform_forms'; $M = $wpdb->prefix . 'fluentform_form_meta';
$wpdb->update($T, ['title' => 'Kontaktformular', 'form_fields' => wp_json_encode($kontakt)], ['id' => 1]);
$wpdb->delete($T, ['id' => 2]); $wpdb->delete($M, ['form_id' => 2]);
$exists = $wpdb->get_var("SELECT id FROM $T WHERE title='Reiterferien-Buchungsanfrage'");
if (!$exists) { $row = $wpdb->get_row("SELECT * FROM $T WHERE id=1", ARRAY_A); unset($row['id']); $row['title'] = 'Reiterferien-Buchungsanfrage';
  $wpdb->insert($T, $row); $bid = $wpdb->insert_id;
  foreach ($wpdb->get_results("SELECT meta_key,value FROM $M WHERE form_id=1", ARRAY_A) as $m) $wpdb->insert($M, ['form_id' => $bid, 'meta_key' => $m['meta_key'], 'value' => $m['value']]);
} else $bid = (int) $exists;
$wpdb->update($T, ['form_fields' => wp_json_encode($buchung)], ['id' => $bid]);
$msgs = [1 => 'Vielen Dank für Ihre Nachricht! Wir melden uns in der Regel innerhalb von zwei Werktagen.',
  $bid => 'Vielen Dank für Ihre Buchungsanfrage! Sie erhalten gleich eine Eingangsbestätigung per E-Mail. Wir prüfen die freien Plätze und melden uns persönlich mit der verbindlichen Zusage.'];
foreach ($msgs as $fid => $msg) { $s = json_decode($wpdb->get_var($wpdb->prepare("SELECT value FROM $M WHERE form_id=%d AND meta_key='formSettings'", $fid)), true);
  $s['confirmation']['messageToShow'] = $msg; $wpdb->update($M, ['value' => wp_json_encode($s)], ['form_id' => $fid, 'meta_key' => 'formSettings']); }
// E-Mail-Benachrichtigungen
$wpdb->query("DELETE FROM $M WHERE meta_key='notifications' AND form_id IN (1,$bid)");
$notif = function ($name, $to, $subject, $body) { return wp_json_encode(['name' => $name, 'sendTo' => $to, 'fromName' => 'Gestüt Elstertal', 'fromEmail' => '', 'replyTo' => '', 'bcc' => '', 'subject' => $subject, 'message' => $body,
  'conditionals' => ['status' => false, 'type' => 'all', 'conditions' => [['field' => null, 'value' => null, 'operator' => '=']]], 'enabled' => true, 'email_template' => '']); };
$admin = ['type' => 'email', 'email' => '{wp.admin_email}', 'field' => '', 'routing' => []];
$wpdb->insert($M, ['form_id' => 1, 'meta_key' => 'notifications', 'value' => $notif('Neue Kontaktanfrage an das Gestüt', $admin, 'Neue Anfrage: {inputs.anliegen}', '<p>{all_data}</p>')]);
$wpdb->insert($M, ['form_id' => $bid, 'meta_key' => 'notifications', 'value' => $notif('Neue Buchungsanfrage an das Gestüt', $admin, 'Buchungsanfrage Reiterferien {inputs.ferienwoche}: {inputs.kind_name}', '<p>{all_data}</p>')]);
$wpdb->insert($M, ['form_id' => $bid, 'meta_key' => 'notifications', 'value' => $notif('Eingangsbestätigung an die Eltern', ['type' => 'field', 'email' => '', 'field' => 'email', 'routing' => []],
  'Ihre Buchungsanfrage beim Gestüt Elstertal', '<p>Hallo {inputs.eltern_name},</p><p>vielen Dank für Ihre Anfrage für {inputs.kind_name} in der Woche {inputs.ferienwoche}. Wir prüfen die freien Plätze und melden uns persönlich mit der verbindlichen Zusage.</p><p>Herzliche Grüße<br>Ihr Gestüt Elstertal</p>')]);

// ---------- Seiten ----------
$S = $ids;
$home = cover($S['haflinger-fohlen'], h('Willkommen im Gestüt Elstertal', 1, 'center') . "<!-- wp:paragraph {\"align\":\"center\",\"fontSize\":\"large\"} -->\n<p class=\"has-text-align-center has-large-font-size\">Haflinger, Reiterferien und Reitsport mit Herz im schönen Elstertal.</p>\n<!-- /wp:paragraph -->\n"
  . "<!-- wp:buttons {\"layout\":{\"type\":\"flex\",\"justifyContent\":\"center\"}} -->\n<div class=\"wp-block-buttons\"><!-- wp:button -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"/angebote/reiterferien/\">Reiterferien buchen</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n", 600)
  . p('Am Rande des schönen Elstertals in Wolfersdorf bei Berga/Elster (Thüringen) leben unsere gutmütigen Haflinger und Reitpferde. Ob Reiterferien für Kinder, solide Ausbildung, ein sicheres Zuhause für Ihr Pferd oder Ausritte entlang der Weißen Elster: Bei uns finden Sie Ruhe, Erfahrung und viel Platz.')
  . h('Unsere Angebote')
  . cols([img($S['reitstunde-kind'], 'Kind beim Reiten') . h('Reiterferien', 3) . p('Unvergessliche Tage mit Pferden, Natur und Gleichgesinnten.') . btn('Mehr erfahren', '/angebote/reiterferien/'),
          img($S['reitunterricht'], 'Reitunterricht') . h('Reitausbildung', 3) . p('Vom ersten Schritt bis zum Turnier, in Einzel- und Gruppenstunden.') . btn('Mehr erfahren', '/angebote/reitausbildung/'),
          img($S['reithalle'], 'Reithalle') . h('Pferdepension', 3) . p('Liebevolle Betreuung mit Weide, Auslauf und großzügigen Boxen.') . btn('Mehr erfahren', '/angebote/pferdepension/')])
  . cols([img($S['stute-fohlen'], 'Haflinger-Stute mit Fohlen') . h('Reittouristik', 3) . p('Geführte Ausritte durch das Elstertal und über die Weiße Elster.') . btn('Mehr erfahren', '/angebote/reittouristik/'),
          img($S['hengstfohlen'], 'Haflinger-Fohlen') . h('Pferde und Fohlen', 3) . p('Unsere Zuchtpferde und aktuelle Verkaufspferde.') . btn('Zu den Pferden', '/pferde-und-fohlen/'),
          group(h('Nächste Termine', 3) . p('Fohlenschau, Hoffest, Lehrgänge und alle Reiterferien-Wochen finden Sie in unserem Kalender.') . btn('Zum Eventkalender', '/veranstaltungen/'))])
  . group(h('Folgen Sie uns auf Instagram', 2, 'center') . p('<em>Hinweis für den Prototyp: Hier erscheinen die neuesten Instagram-Beiträge, sobald das Instagram-Konto im Plugin „Instagram Feed“ verbunden ist.</em>') . sc('[instagram-feed]'))
  . p('Wir freuen uns auf Ihren Besuch!') . btn('Kontakt aufnehmen', '/kontakt/');
$home_id = page('Startseite', 'startseite', $home, 0, 0);

$gest = img($S['pensionsherde'], 'Pferdeherde auf der Weide am Gestüt')
  . p('Das Gestüt Elstertal liegt in Wolfersdorf, einem Ortsteil von Berga/Elster im Osten Thüringens, direkt am Rand des Tals der Weißen Elster. Inhaber ist Steffen Jahn. Seit [Jahr] leben hier Haflinger, die für ihr freundliches Wesen und ihre Trittsicherheit im Gelände bekannt sind. Heute gehören rund 15 Haflinger und 5 weitere Reitpferde zum Gestüt.')
  . p('[Platzhalter für die Gründungsgeschichte.] Bei uns stehen viel Bewegung, Herdenleben und ein respektvoller Umgang mit dem Pferd an erster Stelle.')
  . h('Meilensteine') . ul(['<strong>[Jahr]</strong>: Gründung des Gestüts', '<strong>[Jahr]</strong>: Erste eigene Fohlen', '<strong>[Jahr]</strong>: Bau der Reithalle', '<strong>[Jahr]</strong>: Start der Reiterferien'])
  . h('Unser Team') . cols([p('<strong>Steffen Jahn</strong><br>Inhaber. [Zwei bis drei Sätze zur Person.]'), p('<strong>[Name]</strong><br>[Aufgabe, z. B. Reitlehrerin.] [Zwei bis drei Sätze.]'), p('<strong>Kiss und Kimba</strong><br>Unsere beiden Rhodesian Ridgebacks begleiten jeden Tag auf dem Hof.')])
  . h('Unsere Anlage') . cols([img($S['putzplatz'], 'Putzplatz mit gesattelten Haflingern'), p('Moderne Reitanlage mit Reithalle [Maße], Außenplatz [Maße], [Anzahl] Boxen, Weiden und Ferienhäusern für die Reiterferien.')]);
page('Gestüt', 'gestuet', $gest, 0, 1);

$ang_id = page('Angebote', 'angebote', p('Vom ersten Ritt bis zum Wanderritt: Hier finden Sie alle Angebote des Gestüts Elstertal.')
  . cols([h('Reiterferien', 3) . p('Ferienwochen für Kinder mit eigenem Ferienpferd.') . btn('Ansehen', '/angebote/reiterferien/'), h('Reitausbildung', 3) . p('Unterricht für Anfänger und Fortgeschrittene.') . btn('Ansehen', '/angebote/reitausbildung/')])
  . cols([h('Pferdepension', 3) . p('Ein sicheres Zuhause für Ihr Pferd.') . btn('Ansehen', '/angebote/pferdepension/'), h('Reittouristik', 3) . p('Geführte Ausritte durch das Elstertal.') . btn('Ansehen', '/angebote/reittouristik/')]), 0, 2);

$rf = cols([img($S['ausritt-hof'], 'Reiterferien-Gruppe beim Ausritt über den Hof'), p('Eine Woche voller Pferde, Natur und Freundschaft: Unsere Reiterferien richten sich an Kinder und Jugendliche von [Alter] bis [Alter] Jahren. Jedes Kind bekommt bei der Ankunft sein eigenes Ferienpferd, meist einen unserer gutmütigen Haflinger, und wird in der ersten Reitstunde einer passenden Gruppe zugeteilt. Anfänger sind ebenso willkommen wie erfahrene Reiterinnen und Reiter.')
  . p('Täglich geht es rund zwei Stunden auf geländeerfahrenen Pferden ins Gelände. Anfänger reiten geführt am Fuchsbach entlang und lösen unterwegs kleine Aufgaben mit der Karte. Höhepunkt der Woche ist der Ritt ins Elstertal mit Durchquerung der Weißen Elster und Rast auf einer Waldwiese. Bei schlechtem Wetter gibt es Reiterspiele in der Halle.')])
  . h('Ein typischer Tag') . ol(['Frühstück und Stalldienst', 'Reitstunde in der Halle oder auf dem Platz', 'Mittagessen und Pause', 'Ausritt, Theorie oder Spiele mit Pferd', 'Abendessen und Lagerfeuer'])
  . h('Leistungen') . ul(['Unterkunft in Ferienhäusern mit Vollpension', 'Tägliche Ausritte und Reitstunden', 'Betreuung rund um die Uhr', 'Baden, Tischtennis, Volleyball und Schnitzeljagd', 'Fotoalbum mit 10 Bildern als Erinnerung', 'Anreise sonntags 15 bis 17 Uhr mit Kaffee und Kuchen'])
  . h('Termine und Preise') . table([['11.07.–17.07.2027', '8–12 Jahre', '[Betrag] €'], ['18.07.–24.07.2027', '10–14 Jahre', '[Betrag] €'], ['25.07.–31.07.2027', '8–12 Jahre', '[Betrag] €'], ['01.08.–07.08.2027', '10–14 Jahre', '[Betrag] €']], ['Woche', 'Alter', 'Preis'])
  . p('Freie Plätze pro Woche sehen Sie im <a href="/veranstaltungen/kategorie/reiterferien/">Eventkalender</a>.')
  . group(h('Buchung anfragen') . p('So geht es: Woche wählen, Angaben ausfüllen, absenden. Sie erhalten sofort eine Eingangsbestätigung per E-Mail. Wir prüfen die freien Plätze und melden uns persönlich mit der verbindlichen Zusage. Die Anmeldung wird nach Eingang der Anzahlung von [Betrag] € verbindlich.') . sc("[fluentform id=\"$bid\"]"))
  . h('Hinweise für Eltern', 3) . p('[Packliste, Anreise, Notfallkontakt.]');
page('Reiterferien', 'reiterferien', $rf, $ang_id, 0);
page('Reitausbildung', 'reitausbildung', cols([img($S['stoppelfeld-galopp'], 'Reitschülerinnen im Galopp über das Stoppelfeld'), p('Gutes Reiten beginnt mit Vertrauen. Unsere Reitlehrerinnen und Reitlehrer [Qualifikation] begleiten Sie vom ersten Kontakt mit dem Pferd bis zur Turnierreife. Wir unterrichten auf gut ausgebildeten Schulpferden oder Ihrem eigenen Pferd.')])
  . h('Angebote und Preise') . table([['Einzelstunde', '[Betrag] €'], ['Gruppenstunde', '[Betrag] €'], ['Longenstunde für Anfänger', '[Betrag] €'], ['Vorbereitung auf Reitabzeichen', 'auf Anfrage'], ['Beritt von Jungpferden', 'auf Anfrage']], ['Angebot', 'Preis'])
  . btn('Probestunde anfragen', '/kontakt/'), $ang_id, 1);
page('Pferdepension', 'pferdepension', cols([img($S['haflinger-raufe'], 'Haflinger an der Heuraufe'), p('Ihr Pferd ist bei uns in besten Händen. Wir bieten artgerechte Haltung mit täglichem Weidegang, sorgfältiger Fütterung und einem aufmerksamen Team, das jeden Tag nach dem Rechten sieht.')])
  . h('Haltungsformen') . table([['Box mit Paddock', '[Betrag] €/Monat'], ['Offenstall', '[Betrag] €/Monat'], ['Weidehaltung im Sommer', '[Betrag] €/Monat']], ['Haltung', 'Preis'])
  . h('Inklusive', 3) . ul(['Heu und Kraftfutter', 'Misten', 'Weidegang', 'Nutzung von Halle und Außenplatz', 'Sattelschrank']) . btn('Freien Platz anfragen', '/kontakt/'), $ang_id, 2);
page('Reittouristik', 'reittouristik', cols([img($S['fuehrzuegel-2'], 'Ausritt am Maisfeld'), p('Entdecken Sie das Elstertal vom Pferderücken aus. Auf geführten Ausritten erleben Sie Auen, Wälder und Felder in ruhigem Tempo.')])
  . h('Angebote und Preise') . table([['Ausritt, 1 Stunde', '[Betrag] €'], ['Halbtagesritt mit Picknick', '[Betrag] €'], ['Tagesritt ins Elstertal', '[Betrag] €']], ['Angebot', 'Preis'])
  . p('Voraussetzung: sicheres Reiten in allen drei Gangarten. Übernachtungen gibt es nur im Rahmen der Reiterferien.') . btn('Ausritt anfragen', '/kontakt/'), $ang_id, 3);

// Steckbrief-Vorlage
function steckbrief($imgid, $name, $status, $rasse, $geschl, $jahr, $stock, $farbe, $abst, $ausb, $preis, $text) {
  return "<!-- wp:group {\"className\":\"pferd-steckbrief\",\"style\":{\"spacing\":{\"padding\":{\"top\":\"1.5rem\",\"bottom\":\"1.5rem\",\"left\":\"1.5rem\",\"right\":\"1.5rem\"}},\"border\":{\"width\":\"1px\",\"radius\":\"8px\"}},\"borderColor\":\"theme-palette7\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group pferd-steckbrief has-border-color has-theme-palette7-border-color\" style=\"border-width:1px;border-radius:8px;padding-top:1.5rem;padding-right:1.5rem;padding-bottom:1.5rem;padding-left:1.5rem\">"
  . cols([img($imgid, $name), h($name . ' <mark style="background-color:#e8dfcc;padding:0 .4em;border-radius:4px">' . $status . '</mark>', 3) . table([['Rasse', $rasse], ['Geschlecht', $geschl], ['Geburtsjahr', $jahr], ['Stockmaß', $stock], ['Farbe', $farbe], ['Abstammung', $abst], ['Ausbildung', $ausb], ['Preis', $preis]]) . p($text) . btn('Anfrage zu diesem Pferd', '/kontakt/')])
  . "</div>\n<!-- /wp:group -->\n"; }
$pf = p('Herzstück unseres Gestüts sind rund 15 Haflinger: gutmütig, nervenstark und trittsicher im Gelände. Dazu kommen 5 weitere Reitpferde. Jedes Fohlen wächst bei uns in der Herde auf und wird behutsam an den Menschen gewöhnt. Besichtigung und Proberitt nach Absprache.')
  . h('Zu verkaufen') . steckbrief($S['hengstfohlen'], 'Beispiel: Fuchs', 'Zu verkaufen', 'Haflinger', 'Hengstfohlen', '2026', 'ca. [Wert] cm erwartet', 'Fuchs mit heller Mähne', 'V: [Name], M: [Name]', 'Fohlen, halfterführig', '[Betrag] €', 'Neugieriges, freundliches Fohlen aus unserer Zucht. [Zwei bis drei Sätze zu Charakter und Eignung.]')
  . steckbrief($S['haflinger-fohlen'], 'Beispiel: Sonne', 'Reserviert', 'Haflinger', 'Stutfohlen', '2026', 'ca. [Wert] cm erwartet', 'Fuchs', 'V: [Name], M: [Name]', 'Fohlen', 'auf Anfrage', '[Zwei bis drei Sätze zu Charakter und Eignung.]')
  . h('Unsere Zuchtstuten') . steckbrief($S['stute-fohlen'], 'Beispiel: Elster', 'Zuchtstute', 'Haflinger', 'Stute', '[Jahr]', '[Wert] cm', 'Fuchs', 'V: [Name], M: [Name]', 'geritten, geländesicher', 'nicht verkäuflich', '[Zwei bis drei Sätze.]');
page('Pferde und Fohlen', 'pferde-und-fohlen', $pf, 0, 3);
// Vorlage als Muster (Pattern) zum Einfügen im Editor
$pat = get_page_by_title('Pferde-Steckbrief', OBJECT, 'wp_block');
$patc = steckbrief($S['hengstfohlen'], '[Name des Pferdes]', '[Zu verkaufen / Reserviert / Verkauft / Zuchtpferd]', '[Rasse]', '[Stute / Wallach / Hengst]', '[Jahr]', '[Wert] cm', '[Farbe]', 'V: [Name], M: [Name]', '[Ausbildungsstand]', '[Betrag] € oder auf Anfrage', '[Zwei bis drei Sätze zu Charakter und Eignung.]');
$pid = $pat ? wp_update_post(['ID' => $pat->ID, 'post_content' => $patc]) : wp_insert_post(['post_type' => 'wp_block', 'post_title' => 'Pferde-Steckbrief', 'post_status' => 'publish', 'post_content' => $patc]);
update_post_meta($pid, 'wp_pattern_sync_status', 'unsynced');

$news_id = page('News', 'news', '', 0, 5);
$kon = cols([h('So erreichen Sie uns', 3) . p('<strong>Gestüt Elstertal</strong><br>Inhaber Steffen Jahn<br>Hauptstraße 5<br>07980 Berga/Elster OT Wolfersdorf') . p('Telefon: 036623 20708<br>Mobil: 0174 9000379<br>E-Mail: info@gestuet-elstertal.com') . p('Bürozeiten: [Zeiten]')
  . h('Anfahrt', 3) . p('[Kurze Wegbeschreibung von der Autobahn und vom Bahnhof. Eine Karte kann mit dem Baustein „Einbetten“ ergänzt werden.]'),
  p('Sie haben Fragen zu unseren Angeboten oder möchten das Gestüt besuchen? Schreiben Sie uns über das Formular oder rufen Sie an.') . sc('[fluentform id="1"]')]);
page('Kontakt', 'kontakt', $kon, 0, 6);
page('Impressum', 'impressum', p('<strong>Angaben gemäß § 5 DDG</strong>') . p('Gestüt Elstertal<br>Steffen Jahn<br>Hauptstraße 5<br>07980 Berga/Elster') . p('Telefon: 036623 20708<br>E-Mail: info@gestuet-elstertal.com') . p('[Rechtsform, Steuernummer bzw. USt-IdNr. ergänzen. Den Text vor dem Livegang mit einem Impressum-Generator prüfen.]'), 0, 10);
$priv = (int) get_option('wp_page_for_privacy_policy');
if ($priv) wp_update_post(['ID' => $priv, 'post_title' => 'Datenschutz', 'post_name' => 'datenschutz', 'post_status' => 'publish', 'post_content' => p('[Platzhalter. Vor dem Livegang mit einem Datenschutz-Generator erstellen. Er muss Kontaktformular, Buchungsanfrage, Eventkalender, Instagram- und YouTube-Einbindung sowie den Hoster abdecken. Das Plugin Complianz hilft dabei.]')]);
$credits = [['haflinger-fohlen', 'Haflinger Fohlen 01.jpg', 'Böhringer Friedrich', 'CC BY-SA 2.5'], ['hengstfohlen', 'Haflinger Hengstfohlen 1.JPG', 'Böhringer Friedrich', 'CC BY-SA 2.5'],
  ['stute-fohlen', 'Haflinger mare and foal - geograph.org.uk - 455891.jpg', 'Evelyn Simak', 'CC BY-SA 2.0'], ['reitstunde-kind', 'SAKURAKO takes a riding lesson. (15124410073).jpg', 'MIKI Yoshihito', 'CC BY 2.0'],
  ['reitunterricht', 'Teppo harjoittelemassa.jpg', 'kallerna', 'CC BY-SA 3.0'], ['reithalle', 'Funkerberg-Koenigs-Wusterhausen-Reithalle-I.jpg', 'Bildarbeiter', 'CC BY-SA 4.0']];
$rows = array_map(fn($c) => ['<a href="https://commons.wikimedia.org/wiki/File:' . rawurlencode(str_replace(' ', '_', $c[1])) . '">' . esc_html($c[1]) . '</a>', $c[2], $c[3]], $credits);
page('Bildnachweis', 'bildnachweis', p('Die Fotos dieses Prototyps sind Beispielbilder von Wikimedia Commons und werden später durch eigene Aufnahmen ersetzt.') . table($rows, ['Datei', 'Urheber', 'Lizenz']), 0, 12);

update_option('show_on_front', 'page'); update_option('page_on_front', $home_id); update_option('page_for_posts', $news_id);
$hp = get_page_by_path('beispiel-seite'); if ($hp) wp_delete_post($hp->ID, true);
$hw = get_page_by_path('hallo-welt', OBJECT, 'post'); if ($hw) wp_delete_post($hw->ID, true);
$hw = get_posts(['name' => 'hallo-welt', 'post_type' => 'post', 'post_status' => 'any']); foreach ($hw as $x) wp_delete_post($x->ID, true);

// ---------- News ----------
$cat = wp_create_category('Aus dem Stall');
$posts = [
  ['Willkommen, kleiner Fuchs!', 'Gestern Nacht hat unsere Stute [Name] ein gesundes Hengstfohlen zur Welt gebracht. Mutter und Kind sind wohlauf und schon bald auf der Weide zu sehen.', $S['hengstfohlen'], '2026-05-12 09:00:00'],
  ['Die Reiterferien 2027 sind online', 'Ab sofort können Sie die Ferienwochen für den Sommer 2027 anfragen. Alle Termine finden Sie auf der Seite Reiterferien und im Eventkalender.', $S['pool-sprung'], '2026-11-20 10:00:00'],
  ['Video: Ein Tag auf dem Gestüt', 'Hier kommt ein Video von unserem YouTube-Kanal hin. Im Editor einfach den Baustein „YouTube“ einfügen und den Link zum Video einsetzen.', $S['volleyball'], '2026-12-01 10:00:00']];
foreach ($posts as $pp) { if (get_page_by_title($pp[0], OBJECT, 'post')) continue;
  $id = wp_insert_post(['post_title' => $pp[0], 'post_content' => p($pp[1]), 'post_status' => 'publish', 'post_date' => $pp[3], 'post_category' => [$cat]]); set_post_thumbnail($id, $pp[2]); }

// ---------- Events (The Events Calendar) ----------
$tax = 'tribe_events_cat';
$rcat = term_exists('Reiterferien', $tax) ?: wp_insert_term('Reiterferien', $tax, ['slug' => 'reiterferien']);
$hcat = term_exists('Hofveranstaltung', $tax) ?: wp_insert_term('Hofveranstaltung', $tax, ['slug' => 'hofveranstaltung']);
$events = [
  ['Springlehrgang für Fortgeschrittene', '2027-03-20 10:00', '2027-03-20 16:00', $hcat, 'Eintägiger Lehrgang mit (Trainer wird noch bekannt gegeben). Teilnahme mit eigenem Pferd oder Schulpferd. Anmeldung über das Kontaktformular.'],
  ['Fohlenschau', '2027-05-15 14:00', '2027-05-15 17:00', $hcat, 'Wir stellen unsere diesjährigen Haflinger-Fohlen vor. Eintritt frei, für Kaffee und Kuchen ist gesorgt.'],
  ['Hoffest mit Ponyreiten', '2027-06-12 11:00', '2027-06-12 18:00', $hcat, 'Tag der offenen Tür mit Ponyreiten, Vorführungen und Grillstand.'],
  ['Reiterferien Woche 1 (8–12 Jahre)', '2027-07-11 15:00', '2027-07-17 11:00', $rcat, 'Freie Plätze: 8 von 12. Anfrage über das Buchungsformular auf der Seite Reiterferien.'],
  ['Reiterferien Woche 2 (10–14 Jahre)', '2027-07-18 15:00', '2027-07-24 11:00', $rcat, 'Freie Plätze: 5 von 12. Anfrage über das Buchungsformular auf der Seite Reiterferien.'],
  ['Reiterferien Woche 3 (8–12 Jahre)', '2027-07-25 15:00', '2027-07-31 11:00', $rcat, 'Freie Plätze: 12 von 12. Anfrage über das Buchungsformular auf der Seite Reiterferien.'],
  ['Reiterferien Woche 4 (10–14 Jahre)', '2027-08-01 15:00', '2027-08-07 11:00', $rcat, 'Ausgebucht. Gern setzen wir Sie auf die Warteliste.'],
  ['Herbstausritt ins Elstertal', '2027-10-03 10:00', '2027-10-03 15:00', $hcat, 'Geführter Tagesritt mit Picknick an der Weißen Elster. Voraussetzung: sicher in allen drei Gangarten.']];
foreach ($events as $e) {
  if (get_page_by_title($e[0], OBJECT, 'tribe_events')) continue;
  $tid = is_array($e[3]) ? (int) $e[3]['term_id'] : (int) $e[3];
  $id = tribe_create_event(['post_title' => $e[0], 'post_content' => $e[4], 'post_status' => 'publish', 'EventStartDate' => substr($e[1], 0, 10), 'EventStartHour' => substr($e[1], 11, 2), 'EventStartMinute' => substr($e[1], 14, 2),
    'EventEndDate' => substr($e[2], 0, 10), 'EventEndHour' => substr($e[2], 11, 2), 'EventEndMinute' => substr($e[2], 14, 2), 'EventTimezone' => 'Europe/Berlin']);
  if ($id) wp_set_object_terms($id, [$tid], $tax);
}

// ---------- Menü ----------
$menu = wp_get_nav_menu_object('Hauptmenü'); $mid = $menu ? $menu->term_id : wp_create_nav_menu('Hauptmenü');
foreach (wp_get_nav_menu_items($mid) ?: [] as $it) wp_delete_post($it->ID, true);
$add = function ($title, $obj, $parent = 0, $url = '') use ($mid) {
  $a = ['menu-item-title' => $title, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent];
  if ($url) { $a['menu-item-type'] = 'custom'; $a['menu-item-url'] = $url; } else { $a['menu-item-type'] = 'post_type'; $a['menu-item-object'] = 'page'; $a['menu-item-object-id'] = $obj; }
  return wp_update_nav_menu_item($mid, 0, $a); };
$pg = fn($path) => get_page_by_path($path)->ID;
$add('Start', $home_id); $add('Gestüt', $pg('gestuet'));
$a = $add('Angebote', $ang_id); foreach (['reiterferien' => 'Reiterferien', 'reitausbildung' => 'Reitausbildung', 'pferdepension' => 'Pferdepension', 'reittouristik' => 'Reittouristik'] as $s => $t) $add($t, $pg('angebote/' . $s), $a);
$add('Pferde & Fohlen', $pg('pferde-und-fohlen')); $add('Events', 0, 0, home_url('/veranstaltungen/')); $add('News', $news_id); $add('Kontakt', $pg('kontakt'));
$loc = get_theme_mod('nav_menu_locations', []); $loc['primary'] = $mid; $loc['mobile'] = $mid; set_theme_mod('nav_menu_locations', $loc);
echo "OK form=$bid home=$home_id\n";
