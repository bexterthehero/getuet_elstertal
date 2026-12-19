<?php
// Neues Design der Startseite und Feinschliff. Läuft nach build.php: wp eval-file redesign.php
$ids = [];
foreach (file('/home/user/scripts/media-ids.txt', FILE_IGNORE_NEW_LINES) as $l) { [$k, $v] = explode('=', $l); $ids[$k] = (int) $v; }
$S = $ids; $GLOBALS['S'] = $ids;
function U($id, $s = 'large') { return wp_get_attachment_image_url($id, $s); }
function P($t, $cls = '', $align = '') { $a = []; if ($cls) $a['className'] = $cls; if ($align) $a['align'] = $align; $j = $a ? ' ' . wp_json_encode($a, JSON_UNESCAPED_UNICODE) : '';
  $c = trim(($align ? "has-text-align-$align " : '') . $cls); return "<!-- wp:paragraph$j -->\n<p" . ($c ? " class=\"$c\"" : '') . ">$t</p>\n<!-- /wp:paragraph -->\n"; }
function H($t, $l = 2, $align = '', $cls = '') { $a = ['level' => $l]; if ($align) $a['textAlign'] = $align; if ($cls) $a['className'] = $cls;
  $c = trim('wp-block-heading' . ($align ? " has-text-align-$align" : '') . ($cls ? " $cls" : ''));
  return "<!-- wp:heading " . wp_json_encode($a) . " -->\n<h$l class=\"$c\">$t</h$l>\n<!-- /wp:heading -->\n"; }
function UL($items) { $o = "<!-- wp:list {\"className\":\"is-style-haken\"} -->\n<ul class=\"wp-block-list is-style-haken\">"; foreach ($items as $i) $o .= "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->"; return $o . "</ul>\n<!-- /wp:list -->\n"; }
function IMG($id, $alt, $ratio = '4/3') { $src = U($id);
  return "<!-- wp:image {\"id\":$id,\"sizeSlug\":\"large\",\"linkDestination\":\"none\",\"aspectRatio\":\"$ratio\",\"scale\":\"cover\"} -->\n<figure class=\"wp-block-image size-large\"><img src=\"$src\" alt=\"$alt\" class=\"wp-image-$id\" style=\"aspect-ratio:$ratio;object-fit:cover\"/></figure>\n<!-- /wp:image -->\n"; }
function BTNS($list, $justify = '') { $l = $justify ? " {\"layout\":{\"type\":\"flex\",\"justifyContent\":\"$justify\"}}" : '';
  $o = "<!-- wp:buttons$l -->\n<div class=\"wp-block-buttons\">";
  foreach ($list as [$t, $u, $style]) { $a = $style ? " {\"className\":\"is-style-$style\"}" : ''; $c = $style ? " is-style-$style" : '';
    $o .= "<!-- wp:button$a -->\n<div class=\"wp-block-button$c\"><a class=\"wp-block-button__link wp-element-button\" href=\"$u\">$t</a></div>\n<!-- /wp:button -->"; }
  return $o . "</div>\n<!-- /wp:buttons -->\n"; }
function COLS($cols, $valign = 'center', $gap = '4rem') { $o = "<!-- wp:columns {\"verticalAlignment\":\"$valign\",\"style\":{\"spacing\":{\"blockGap\":{\"left\":\"$gap\"}}}} -->\n<div class=\"wp-block-columns are-vertically-aligned-$valign\">";
  foreach ($cols as [$w, $inner]) { $wa = $w ? ",\"width\":\"$w\"" : ''; $ws = $w ? " style=\"flex-basis:$w\"" : '';
    $o .= "<!-- wp:column {\"verticalAlignment\":\"$valign\"$wa} -->\n<div class=\"wp-block-column is-vertically-aligned-$valign\"$ws>$inner</div>\n<!-- /wp:column -->"; }
  return $o . "</div>\n<!-- /wp:columns -->\n"; }
function SP($h = '6rem') { return "<!-- wp:spacer {\"height\":\"$h\"} -->\n<div style=\"height:$h\" aria-hidden=\"true\" class=\"wp-block-spacer\"></div>\n<!-- /wp:spacer -->\n"; }
function SEP() { return "<!-- wp:separator {\"className\":\"is-style-wide\"} -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity is-style-wide\"/>\n<!-- /wp:separator -->\n"; }
function KARTE($inner) { return "<!-- wp:group {\"className\":\"is-style-karte\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group is-style-karte\">$inner</div>\n<!-- /wp:group -->\n"; }
function COVER($id, $inner, $minh, $dim, $cls = '', $pos = 'center center', $align = 'full') { $src = U($id, 'full');
  $a = ['url' => $src, 'id' => $id, 'dimRatio' => $dim, 'minHeight' => $minh, 'minHeightUnit' => 'px', 'contentPosition' => $pos, 'align' => $align]; if ($cls) $a['className'] = $cls;
  $pc = 'is-position-' . str_replace(' ', '-', $pos); $dc = 'has-background-dim-' . $dim;
  return "<!-- wp:cover " . wp_json_encode($a, JSON_UNESCAPED_SLASHES) . " -->\n<div class=\"wp-block-cover align$align $cls has-custom-content-position $pc\" style=\"min-height:{$minh}px\"><span aria-hidden=\"true\" class=\"wp-block-cover__background $dc has-background-dim\"></span><img class=\"wp-block-cover__image-background wp-image-$id\" alt=\"\" src=\"$src\" data-object-fit=\"cover\"/><div class=\"wp-block-cover__inner-container\">$inner</div></div>\n<!-- /wp:cover -->\n"; }

function VCOVER($n, $inner, $nr = '') { $S = $GLOBALS['S']; $vid = $S['video-' . $n]; $src = wp_get_attachment_url($vid); $poster = wp_get_attachment_url($S['poster-' . $n]);
  $a = ['url' => $src, 'id' => $vid, 'backgroundType' => 'video', 'dimRatio' => 50, 'overlayColor' => 'palette3', 'minHeight' => 100, 'minHeightUnit' => 'vh', 'contentPosition' => 'bottom left', 'align' => 'full', 'className' => 'ge-vollbild'];
  $num = $nr ? P($nr, 'ge-nummer') : '';
  return "<!-- wp:cover " . wp_json_encode($a, JSON_UNESCAPED_SLASHES) . " -->\n<div class=\"wp-block-cover alignfull ge-vollbild has-custom-content-position is-position-bottom-left\" style=\"min-height:100vh\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-palette3-background-color has-background-dim\"></span><video class=\"wp-block-cover__video-background intrinsic-ignore\" autoplay muted loop playsinline poster=\"$poster\" src=\"$src\" data-object-fit=\"cover\"></video><div class=\"wp-block-cover__inner-container\">$num$inner</div></div>\n<!-- /wp:cover -->\n"; }
function VOLL($n, $nr, $ueber, $titel, $text, $btn, $url) {
  return VCOVER($n, P($ueber, 'ueberzeile') . H($titel, 2) . P($text, 'ge-vollbild-text') . BTNS([[$btn, $url, 'gold'], ['Alle Infos', $url, 'outline']]), $nr); }


function THEMA($farbe, $nr, $ueber, $titel, $text, $punkte, $btn, $url, $bildId, $alt) {
  $img = "<!-- wp:image {\"id\":$bildId,\"sizeSlug\":\"full\",\"linkDestination\":\"none\",\"align\":\"wide\",\"className\":\"ge-thema-bild\"} -->\n<figure class=\"wp-block-image alignwide size-full ge-thema-bild\"><img src=\"" . U($bildId, 'full') . "\" alt=\"$alt\" class=\"wp-image-$bildId\"/></figure>\n<!-- /wp:image -->\n";
  $inner = P($nr . ' · ' . $ueber, 'ueberzeile', 'center') . H($titel, 2, 'center') . P($text, 'einleitung', 'center') . UL($punkte) . BTNS([[$btn, $url, '']], 'center') . SP('3rem') . $img;
  return "<!-- wp:group {\"align\":\"full\",\"className\":\"ge-thema $farbe\",\"metadata\":{\"name\":\"$titel\"},\"style\":{\"spacing\":{\"padding\":{\"top\":\"8rem\",\"bottom\":\"8rem\"}}},\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull ge-thema $farbe\" style=\"padding-top:8rem;padding-bottom:8rem\">$inner</div>\n<!-- /wp:group -->\n"; }


function G($cls, $inner, $pad = '') { $st = $pad ? ",\"style\":{\"spacing\":{\"padding\":{\"top\":\"$pad\",\"bottom\":\"$pad\"}}}" : ''; $sa = $pad ? " style=\"padding-top:$pad;padding-bottom:$pad\"" : '';
  return "<!-- wp:group {\"className\":\"$cls\"$st,\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group $cls\"$sa>$inner</div>\n<!-- /wp:group -->\n"; }
function GF($cls, $inner) { return "<!-- wp:group {\"align\":\"full\",\"className\":\"ge-thema $cls\",\"style\":{\"spacing\":{\"padding\":{\"top\":\"9rem\",\"bottom\":\"9rem\"}}},\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull ge-thema $cls\" style=\"padding-top:9rem;padding-bottom:9rem\">$inner</div>\n<!-- /wp:group -->\n"; }
function BILD($id, $alt, $cls = '', $ratio = '4/5') { $src = U($id, 'full'); $c = trim("ge-bild $cls");
  return "<!-- wp:image {\"id\":$id,\"sizeSlug\":\"full\",\"linkDestination\":\"none\",\"aspectRatio\":\"$ratio\",\"scale\":\"cover\",\"className\":\"$c\"} -->\n<figure class=\"wp-block-image size-full $c\"><img src=\"$src\" alt=\"$alt\" class=\"wp-image-$id\" style=\"aspect-ratio:$ratio;object-fit:cover\"/></figure>\n<!-- /wp:image -->\n"; }
function FAQ($frage, $antwort) { return "<!-- wp:details {\"className\":\"ge-faq\"} -->\n<details class=\"wp-block-details ge-faq\"><summary>$frage</summary><!-- wp:paragraph -->\n<p>$antwort</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n"; }
function HTMLB($h) { return "<!-- wp:html -->\n$h\n<!-- /wp:html -->\n"; }
function ZEIT($punkte) { $o = "<!-- wp:list {\"className\":\"ge-zeitleiste\"} -->\n<ul class=\"wp-block-list ge-zeitleiste\">"; foreach ($punkte as [$tag, $text]) $o .= "<!-- wp:list-item -->\n<li><strong>$tag</strong>$text</li>\n<!-- /wp:list-item -->"; return $o . "</ul>\n<!-- /wp:list -->\n"; }

function ANGEBOT($imgid, $alt, $ueber, $titel, $text, $punkte, $btn, $url, $bildRechts) {
  $txt = P($ueber, 'ueberzeile') . H($titel, 3) . P($text) . UL($punkte) . BTNS([[$btn, $url, '']]);
  $bild = IMG($imgid, $alt, '5/4');
  return COLS($bildRechts ? [['45%', $txt], ['55%', $bild]] : [['55%', $bild], ['45%', $txt]]) . SP('4rem'); }

function HEROV($n, $posterKey, $inner, $minh, $dim) { $S = $GLOBALS['S']; $vid = $S['video-' . $n]; $src = wp_get_attachment_url($vid); $poster = wp_get_attachment_url($S[$posterKey]);
  $a = ['url' => $src, 'id' => $vid, 'backgroundType' => 'video', 'dimRatio' => $dim, 'minHeight' => $minh, 'minHeightUnit' => 'px', 'contentPosition' => 'center left', 'align' => 'full', 'className' => 'is-style-bogen ge-hero-video'];
  return "<!-- wp:cover " . wp_json_encode($a, JSON_UNESCAPED_SLASHES) . " -->\n<div class=\"wp-block-cover alignfull is-style-bogen ge-hero-video has-custom-content-position is-position-center-left\" style=\"min-height:{$minh}px\"><span aria-hidden=\"true\" class=\"wp-block-cover__background has-background-dim-$dim has-background-dim\"></span><video class=\"wp-block-cover__video-background intrinsic-ignore\" autoplay muted loop playsinline poster=\"$poster\" src=\"$src\" data-object-fit=\"cover\"></video><div class=\"wp-block-cover__inner-container\">$inner</div></div>\n<!-- /wp:cover -->\n"; }
function VID($n, $cls = '', $ratio = '16/9') { $S = $GLOBALS['S']; $src = wp_get_attachment_url($S['video-' . $n]); $poster = wp_get_attachment_url($S['poster-' . $n]); $c = trim("ge-bild ge-video $cls");
  return "<!-- wp:video {\"id\":" . $S['video-' . $n] . ",\"className\":\"$c\"} -->\n<figure class=\"wp-block-video $c\" style=\"aspect-ratio:$ratio\"><video autoplay loop muted playsinline preload=\"metadata\" poster=\"$poster\" src=\"$src\"></video></figure>\n<!-- /wp:video -->\n"; }
function REEL($typ, $key, $text) { $inner = $typ === 'v' ? VID($key, '', '9/16') : BILD($GLOBALS['S'][$key], $text, '', '9/16');
  return G('ge-reel', $inner . P($text, 'ge-reel-text')); }

$route = '<div class="ge-route" aria-hidden="true"><svg viewBox="0 0 1000 220" preserveAspectRatio="none"><path class="ge-route-linie" d="M40,170 C180,40 300,40 380,120 S580,210 660,110 S860,20 960,80"/><circle cx="40" cy="170" r="8"/><circle cx="380" cy="120" r="8"/><circle cx="660" cy="110" r="8"/><circle cx="960" cy="80" r="8"/></svg><div class="ge-route-orte"><span style="left:4%;top:77%">Hof Wolfersdorf</span><span style="left:38%;top:55%">Fuchsbach</span><span style="left:66%;top:50%">Weiße Elster</span><span style="left:88%;top:36%">Waldwiese</span></div></div>';
$home =
  HEROV('stoppelfeld', 'stoppelfeld-galopp',
    P('Gestüt Elstertal · Wolfersdorf, Thüringen', 'ueberzeile')
    . H('Haflinger, Ferien im Sattel und Natur pur.', 1)
    . P('Am Rande des Elstertals leben unsere gutmütigen Haflinger. Hier verbringen Kinder unvergessliche Reiterferien, Reiter finden Unterricht und Pferde ein gutes Zuhause.')
    . BTNS([['Reiterferien anfragen', '/angebote/reiterferien/', ''], ['Das Gestüt entdecken', '/gestuet/', 'outline']]),
    860, 45)
  . SP('5rem')
  . COLS([['58%', P('Über uns', 'ueberzeile') . H('Ein Zuhause für Pferd und Mensch.') . P('Das Gestüt Elstertal liegt in Wolfersdorf bei Berga/Elster, direkt am Tal der Weißen Elster. Bei uns stehen viel Bewegung, Herdenleben und ein respektvoller Umgang mit dem Pferd an erster Stelle. Ob Anfänger oder erfahrene Reiter: Wir nehmen uns Zeit für Mensch und Tier.', 'einleitung') . BTNS([['Unsere Geschichte', '/gestuet/', 'outline']])],
          ['42%', KARTE(COLS([['', P('15', 'kennzahl') . P('Haflinger', 'kennzahl-text')], ['', P('5', 'kennzahl') . P('Reitpferde', 'kennzahl-text')], ['', P('2', 'kennzahl') . P('Ridgebacks', 'kennzahl-text')]], 'top', '1.5rem')
            . SEP() . P('<em>„Täglich zwei Stunden ins Gelände, und mittendrin die Weiße Elster.“</em>') . P('Das Herzstück unserer Reiterferien', 'kennzahl-text'))]])
  . SP('6rem') . SEP() . SP('5rem')
  . P('Unsere Angebote', 'ueberzeile', 'center') . H('Alles rund ums Pferd.', 2, 'center') . P('Von der ersten Reitstunde bis zum Tagesritt durchs Elstertal: Bei uns findet jeder sein Angebot.', 'einleitung', 'center') . SP('4rem')
  . G('ge-laufband alignfull', P('Haflinger <span>✦</span> Reiterferien <span>✦</span> Reitausbildung <span>✦</span> Pferdepension <span>✦</span> Reittouristik <span>✦</span> Fohlen aus eigener Zucht <span>✦</span>', 'ge-laufband-text'))
  . GF('ge-farbe-1 ge-layout-ferien',
      COLS([['52%', BILD($S['ausritt-hof'], 'Reiterferien-Gruppe beim Ausritt über den Hof', 'ge-wisch', '4/5') . BILD($S['pool-sprung'], 'Sprung in den Pool', 'ge-ueberlappend ge-ebene-schnell', '1/1')],
            ['48%', P('01 · Für Kinder', 'ueberzeile') . H('Ferien, die nach <em>Heu</em> und Abenteuer duften.', 2)
              . P('Morgens das Schnauben aus dem Stall, mittags der Duft von frisch gemähtem Gras, abends müde und glücklich am Lagerfeuer: Eine Woche Reiterferien im Gestüt Elstertal ist für viele Kinder der Höhepunkt des Jahres.')
              . P('Jedes Kind bekommt bei der Ankunft sein eigenes Ferienpferd, meist einen unserer gutmütigen Haflinger. Es putzt, sattelt und versorgt „sein“ Pferd die ganze Woche, und genau daraus entsteht Vertrauen. Geritten wird in kleinen Gruppen, eingeteilt nach Können.')
              . BTNS([['Ferienwoche anfragen', '/angebote/reiterferien/', ''], ['Alle Termine', '/veranstaltungen/kategorie/reiterferien/', 'outline']])]], 'center', '5rem')
      . SP('5rem') . P('So sieht eine Woche bei uns aus', 'ueberzeile', 'center') . H('Sieben Tage im <em>Sattel</em>.', 3, 'center')
      . ZEIT([['Sonntag', 'Ankommen mit Kaffee und Kuchen, Pferde kennenlernen'], ['Montag', 'Erste Reitstunde, Einteilung in Gruppen'], ['Dienstag', 'Ausritt am Fuchsbach, Kartenspiel im Gelände'], ['Mittwoch', 'Großer Ritt durch die Weiße Elster'], ['Donnerstag', 'Reiterspiele, Baden und Volleyball'], ['Freitag', 'Abschlussturnier mit Urkunde'], ['Samstag', 'Abschied, Fotoalbum zum Mitnehmen']])
      . SP('5rem') . P('Echte Momente aus unseren Ferienwochen', 'ueberzeile', 'center') . H('Mittendrin statt <em>nur</em> dabei.', 3, 'center') . SP('2rem')
      . G('ge-reels', REEL('v', 'clubtanz', 'Clubtanz am Reitplatz') . REEL('i', 'volleyball', 'Volleyball am Nachmittag') . REEL('v', 'reiterferien-strasse', 'Gemeinsam ins Gelände') . REEL('v', 'lagerfeuer', 'Lieder am Lagerfeuer') . REEL('v', 'charlie-gerit', 'Die Kleinsten mit Pony'))
      . SP('4rem') . G('ge-faq-liste', H('Fragen, die Eltern oft stellen', 3) . FAQ('Braucht mein Kind Reiterfahrung?', 'Nein. Anfänger reiten geführt und lernen alles Schritt für Schritt. Erfahrene Kinder reiten in einer eigenen Gruppe.') . FAQ('Was muss mitgebracht werden?', 'Reithelm (falls vorhanden), feste Schuhe mit Absatz, wetterfeste Kleidung, Badesachen und gute Laune. Eine ausführliche Packliste schicken wir mit der Zusage.') . FAQ('Wie werden die Kinder betreut?', 'Unser Team ist rund um die Uhr vor Ort. Die Kinder wohnen in Ferienhäusern auf dem Hof, gegessen wird gemeinsam.') . FAQ('Kann mein Kind mit Freunden kommen?', 'Sehr gern. Geben Sie im Buchungsformular einfach an, mit wem Ihr Kind zusammen wohnen möchte.')))
  . GF('ge-farbe-2 ge-layout-ausbildung',
      P('02 · Für alle Altersgruppen', 'ueberzeile', 'center') . H('Reiten lernen in <em>Ihrem</em> Tempo.', 2, 'center')
      . P('Ob Sie zum ersten Mal neben einem Pferd stehen oder sich auf das nächste Turnier vorbereiten: Wir holen Sie dort ab, wo Sie gerade sind. Unsere Schulpferde sind geduldig, gut ausgebildet und kennen jede Ecke der Halle.', 'einleitung', 'center') . SP('3rem')
      . COLS([['', G('ge-stufe', P('I', 'ge-stufe-zahl') . H('Einsteiger', 3) . P('Erste Schritte an der Longe, Vertrauen aufbauen, Putzen und Führen. Ideal für Kinder ab 6 Jahren und Erwachsene ohne Vorkenntnisse.') . UL(['Longenstunde 30 Minuten', 'Kleine Gruppen bis 4 Reiter']))],
              ['', G('ge-stufe', P('II', 'ge-stufe-zahl') . H('Fortgeschrittene', 3) . P('Sicherer Sitz in allen Gangarten, erste Sprünge, Dressurlektionen und Ausritte ins Gelände mit unserem Team.') . UL(['Gruppen- und Einzelstunden', 'Geländetraining']))],
              ['', G('ge-stufe', P('III', 'ge-stufe-zahl') . H('Turnier & Abzeichen', 3) . P('Gezielte Vorbereitung auf Reitabzeichen und Turniere, Beritt und Korrektur von Jungpferden auf Anfrage.') . UL(['Prüfungsvorbereitung', 'Beritt nach Absprache']))]], 'top', '2rem')
      . SP('4rem') . VID('reiten-ohne-sattel', 'ge-wisch ge-breit', '21/9'))
  . GF('ge-farbe-3 ge-layout-pension',
      COLS([['45%', P('03 · Für Ihr Pferd', 'ueberzeile') . P('„Ein Pferd ist gut untergebracht, wenn es seinen Tag in <em>Bewegung</em> und in Gesellschaft verbringt.“', 'ge-grosses-zitat')
              . P('Genau so leben unsere Pensionspferde: tagsüber auf der Weide oder im Paddock, mit festen Freunden in der Herde, nachts in hellen, gut belüfteten Boxen oder im Offenstall. Wir füttern Heu aus der Region und achten auf jedes Pferd einzeln.')
              . BTNS([['Freien Platz anfragen', '/angebote/pferdepension/', '']])],
            ['55%', G('ge-collage', BILD($S['pensionsherde'], 'Pensionspferde in der Herde auf der Weide', 'ge-wisch ge-ebene-langsam', '4/5') . BILD($S['haflinger-raufe'], 'Haflinger an der Heuraufe', 'ge-collage-klein ge-ebene-schnell', '4/3'))]], 'center', '5rem')
      . SP('5rem') . P('Ein Tag in der Pension', 'ueberzeile', 'center')
      . COLS([['', P('06:30', 'kennzahl') . P('Morgenfütterung mit Heu', 'kennzahl-text')], ['', P('08:00', 'kennzahl') . P('Raus auf Weide oder Paddock', 'kennzahl-text')], ['', P('12:00', 'kennzahl') . P('Kraftfutter nach Plan', 'kennzahl-text')], ['', P('17:00', 'kennzahl') . P('Zurück in den Stall, Abendcheck', 'kennzahl-text')]], 'top', '2rem'))
  . GF('ge-farbe-4 ge-layout-touristik',
      COLS([['50%', P('04 · Für Naturliebhaber', 'ueberzeile') . H('Das Elstertal vom <em>Sattel</em> aus.', 2)],
            ['50%', P('Vom Hof in Wolfersdorf geht es über Feldwege hinunter zum Fuchsbach, durch lichte Wälder bis an die Weiße Elster. Wer mutig ist, reitet mitten durch den Fluss. Auf der Waldwiese wartet ein Picknick, bevor es in ruhigem Schritt zurück zum Hof geht.') . P('Unsere geländesicheren Haflinger kennen jeden Weg. Begleitet werden alle Ritte von erfahrenen Rittführern.')]], 'bottom', '5rem')
      . SP('2rem') . HTMLB($route) . SP('2rem')
      . COLS([['', G('ge-tour', P('1 Stunde', 'ge-tour-dauer') . H('Schnupperritt', 3) . P('Rund um den Hof und am Fuchsbach entlang. Ideal für den ersten Eindruck.'))],
              ['', G('ge-tour', P('4 Stunden', 'ge-tour-dauer') . H('Halbtagesritt', 3) . P('Bis an die Weiße Elster, mit Picknick auf der Waldwiese.'))],
              ['', G('ge-tour', P('Ganzer Tag', 'ge-tour-dauer') . H('Elstertal-Tour', 3) . P('Die große Runde mit Flussdurchquerung und Einkehr. Für sichere Reiter.'))]], 'top', '2rem')
      . SP('4rem') . COLS([['58%', BILD($S['fuehrzuegel-1'], 'Ausritt mit Führzügel am Maisfeld', 'ge-wisch', '3/2')], ['42%', BILD($S['fuehrzuegel-2'], 'Winkende Reitergruppe beim Ausritt', 'ge-wisch ge-ebene-schnell', '4/5')]], 'center', '2rem')
      . SP('3rem') . BTNS([['Ausritt anfragen', '/angebote/reittouristik/', '']], 'center'))
  . GF('ge-farbe-5 ge-layout-zucht',
      COLS([['40%', P('05 · Aus unserer Zucht', 'ueberzeile') . H('Haflinger mit <em>Herz</em> und Verstand.', 2)
              . P('Unsere Fohlen kommen im Frühjahr zur Welt und verbringen ihre ersten Jahre in der Herde, auf großen Weiden am Rand des Elstertals. So lernen sie früh, was ein gutes Reitpferd ausmacht: Gelassenheit, Trittsicherheit und Vertrauen zum Menschen.')
              . P('Ab und zu suchen einige unserer Pferde ein neues Zuhause. Wir beraten ehrlich und nehmen uns Zeit für Probereiten und Kennenlernen.')
              . BTNS([['Zu den Pferden', '/pferde-und-fohlen/', '']])],
            ['60%', G('ge-galerie', BILD($S['haflinger-raufe'], 'Haflinger an der Raufe', 'ge-wisch', '3/4') . BILD($S['pony-pusteblume'], 'Kleines Mädchen füttert ein Pony mit einer Pusteblume', 'ge-wisch ge-ebene-schnell', '3/4') . BILD($S['pony-kind'], 'Kind kuschelt sich auf einen Ponyrücken', 'ge-wisch', '3/4'))]], 'center', '4rem'))
  . VCOVER('gelaende', P('Reiterferien 2027', 'ueberzeile', 'center') . P('Freiheit spüren.<br>Auf dem Rücken der Pferde.', 'ge-zitat ge-gross', 'center') . BTNS([['Termine ansehen', '/veranstaltungen/kategorie/reiterferien/', 'gold']], 'center'))
  . SP('6rem') . SEP() . SP('5rem')
  . COLS([['40%', P('Kalender', 'ueberzeile') . H('Was demnächst auf dem Hof los ist.') . BTNS([['Alle Termine', '/veranstaltungen/', 'outline']])],
          ['60%', KARTE("<!-- wp:legacy-widget {\"idBase\":\"tribe-widget-events-list\",\"instance\":{\"raw\":{\"title\":\"\",\"limit\":\"4\",\"no_upcoming_events\":false,\"featured_events_only\":false,\"jsonld_enable\":true}}} /-->\n")]], 'top')
  . SP('6rem')
  . KARTE(P('Instagram', 'ueberzeile', 'center') . H('Neues aus dem Stall.', 2, 'center') . P('<em>Hier erscheinen die neuesten Instagram-Beiträge, sobald das Konto im Plugin „Instagram Feed“ verbunden ist.</em>', '', 'center') . "<!-- wp:shortcode -->\n[instagram-feed]\n<!-- /wp:shortcode -->\n")
  . SP('4rem')
  . "<!-- wp:group {\"style\":{\"spacing\":{\"padding\":{\"top\":\"5rem\",\"bottom\":\"5rem\",\"left\":\"2rem\",\"right\":\"2rem\"}},\"border\":{\"radius\":\"18px\"},\"color\":{\"background\":\"#14213d\"}},\"layout\":{\"type\":\"constrained\",\"contentSize\":\"720px\"}} -->\n<div class=\"wp-block-group has-background\" style=\"border-radius:18px;background-color:#14213d;padding-top:5rem;padding-right:2rem;padding-bottom:5rem;padding-left:2rem\">"
    . P('Wir freuen uns auf Sie', 'ueberzeile', 'center') . "<!-- wp:heading {\"textAlign\":\"center\",\"style\":{\"color\":{\"text\":\"#ffffff\"}}} -->\n<h2 class=\"wp-block-heading has-text-align-center has-text-color\" style=\"color:#ffffff\">Lust auf Ferien im Sattel?</h2>\n<!-- /wp:heading -->\n"
    . "<!-- wp:paragraph {\"align\":\"center\",\"style\":{\"color\":{\"text\":\"#c9cfdc\"}}} -->\n<p class=\"has-text-align-center has-text-color\" style=\"color:#c9cfdc\">Schreiben Sie uns oder rufen Sie an: 036623 20708</p>\n<!-- /wp:paragraph -->\n"
    . BTNS([['Kontakt aufnehmen', '/kontakt/', 'gold']], 'center') . "</div>\n<!-- /wp:group -->\n"
  . SP('5rem');

$home_id = (int) get_option('page_on_front');
wp_update_post(['ID' => $home_id, 'post_content' => $home]);
update_post_meta($home_id, '_kad_post_transparent', 'enable');
update_post_meta($home_id, '_kad_post_title', 'hide');
update_post_meta($home_id, '_kad_post_layout', 'normal');
update_post_meta($home_id, '_kad_post_content_style', 'unboxed');
update_post_meta($home_id, '_kad_post_vertical_padding', 'hide');

// Überzeile und Einleitung auf Unterseiten: erster Absatz als Einleitung
foreach (get_pages() as $pg) { if ($pg->ID == $home_id) continue;
  $c = $pg->post_content; $c = preg_replace('/<!-- wp:paragraph -->\n<p>/', "<!-- wp:paragraph {\"className\":\"einleitung\"} -->\n<p class=\"einleitung\">", $c, 1);
  wp_update_post(['ID' => $pg->ID, 'post_content' => $c]); }

// Kontakt im Menü als Button
$menu = wp_get_nav_menu_object('Hauptmenü');
foreach (wp_get_nav_menu_items($menu->term_id) as $it) if ($it->title === 'Kontakt') update_post_meta($it->ID, '_menu_item_classes', ['ge-cta']);

// Fußzeile
set_theme_mod('footer_html_content', '<img class="ge-footer-logo" src="' . wp_get_attachment_image_url($S['logo'], 'medium') . '" alt="Logo Gestüt Elstertal" width="110" height="110"><span class="ge-footer-name">Reitanlage Gestüt „Elstertal“</span>Hauptstraße 5 · 07980 Berga/Elster OT Wolfersdorf · Telefon 036623 20708 · info@gestuet-elstertal.com<br><br><a href="/impressum/">Impressum</a> · <a href="/datenschutz/">Datenschutz</a> · <a href="/bildnachweis/">Bildnachweis</a> · <a href="https://www.youtube.com/channel/UCOOEPq2-WdOxBjgBkVb-5dw">YouTube</a> · <a href="#">Instagram</a>');
set_theme_mod('footer_html_align', 'left');
echo "redesign ok\n";
// Videonachweis
$bn = get_page_by_path('bildnachweis');
if ($bn && strpos($bn->post_content, 'Eigene Fotos') === false) wp_update_post(['ID' => $bn->ID, 'post_content' => $bn->post_content . P('<strong>Eigene Fotos und Videos:</strong> Alle Aufnahmen von Reiterferien, Ausritten, Pensionspferden und Ponys stammen vom Gestüt Elstertal. Die Rechte liegen beim Gestüt.') . P('Die Fohlenbilder auf der Seite Pferde und Fohlen sind noch Platzhalter von Wikimedia Commons (siehe oben).')]);
