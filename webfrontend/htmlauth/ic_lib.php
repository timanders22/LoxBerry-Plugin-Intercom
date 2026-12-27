<?php
/**
 * Intercom - gemeinsame Grundlage (neu ab 1.6.0, erweitert in 2.2.0)
 *
 * Enthaelt die Dinge, die jedes Skript braucht: Pfade ohne fest
 * eingetragenen Ordnernamen, Zugriffstoken, unteilbares Schreiben,
 * abgesicherte HTTP-Aufrufe, den Bildabruf von der Tuerstation, die
 * Selbstpruefung und das MQTT-Gateway ueber UDP.
 *
 * Was hier steht, steht genau einmal: die Selbstpruefung des Reiters Test
 * und die des Endpunkts (?selftest=1) holen ihre Zeilen aus DERSELBEN
 * Funktion, und die Loxone-Vorlage baut ihre Adressen aus denselben
 * Bausteinen wie der Reiter "Einbindung in Loxone".
 */

/* Gemeinsame Sprachausgabe (Abschrift von Werkzeuge/gemeinsam/sprachausgabe.php, Nr. 36 b; seit 2.2.23
 * Fassung 1.1.3 - Intercom traegt sie zuerst, Entscheidung Gruppe 7 Punkt 3; seit 2.2.24 Stamm 1.2.1 mit weiteren
 * Ausgabezielen, ic_mit_zielen(), Welle Mehrfach-Ziele).
 * Liegt neben dieser Datei; die Datei schuetzt sich selbst gegen doppeltes Laden. */
require_once __DIR__ . '/sprachausgabe.php';
require_once __DIR__ . '/meldung.php';     // Statusmeldungen an SignalBot (seit 2.2.41)
require_once __DIR__ . '/sicherung.php';     // gemeinsames Sicherungsmodul (seit 2.2.35)
require_once __DIR__ . '/schaubild.php';
require_once __DIR__ . '/haus_bereiche.php';     // gemeinsame Bereiche unter haus/ (seit 2.2.41, Regeln/07)
require_once __DIR__ . '/gesund.php';

/* ==================================================================
 * Pfade
 * ================================================================== */

/**
 * Der eigene Plugin-Ordner - ERMITTELT, nicht geraten.
 *
 * Bis 1.5.0 stand in jedem Skript die Zeile
 *     require_once "../../../htmlauth/plugins/<Ordner>/config.php";
 * mit dem Ordnernamen fest im Text. Ist der Ordner bei der
 * Installation schon belegt, haengt LoxBerry einen Zaehler an
 * (intercom_01) - und dann zeigt jeder dieser Verweise auf die
 * VORGAENGERINSTALLATION oder ins Leere.
 *
 * Der Ordnername steckt im Ablageort dieser Datei - von dort wird er
 * genommen.
 */

/* Den LoxBerry-Wurzelordner ohne festen Systempfad bestimmen.
 *
 * Vom eigenen Ablageort aufwaerts, bis ein Verzeichnis gefunden ist, das
 * config/plugins UND webfrontend enthaelt. Das trifft die uebliche
 * Installation genauso wie eine an einem anderen Ort - und es trifft auch
 * den Fall, dass das Plugin noch als entpacktes Archiv daliegt (dann findet
 * es nichts und gibt einen Leerstring zurueck, was der Aufrufer ohnehin
 * abfangen muss).
 */
if (!function_exists('lb_wurzel_ermitteln')) {
    function lb_wurzel_ermitteln()
    {
        $d = __DIR__;
        for ($i = 0; $i < 8; $i++) {
            if (is_dir($d . '/config/plugins') && is_dir($d . '/webfrontend')) {
                return $d;
            }
            $eltern = dirname($d);
            if ($eltern === $d) { break; }
            $d = $eltern;
        }
        return '';
    }
}

function ic_plugin_ordner()
{
    // .../webfrontend/htmlauth/plugins/<ordner>/ic_lib.php
    $hier = basename(dirname(__FILE__));
    if (basename(dirname(dirname(__FILE__))) === 'plugins') { return $hier; }     // installiert: wie bisher
    /* 2.2.35: ausgepacktes Archiv (Pruefstand): ein ausdruecklich gesetztes LBPPLUGINDIR gilt (Bauart
     * ACTiKamera cam_paths(), Creality2Lox cr_plugin_ordner()); ohne es wie bisher der Ordner der Datei. */
    $lbp = basename(rtrim((string) getenv('LBPPLUGINDIR'), '/'));
    if ($lbp !== '' && !in_array($lbp, array('.', '..', 'html', 'htmlauth', 'plugins', 'bin', 'webfrontend'), true)) {
        return $lbp;
    }
    return $hier;
}

function ic_paths()
{
    static $p = null;
    if ($p !== null) {
        return $p;
    }
    $home = getenv('LBHOMEDIR');
    if (!$home || !is_dir($home)) {
        /* BERICHTIGT 2.2.23 (Pruefbericht, eigener Fund 9): hier stand als zweiter Kandidat der feste Pfad
         * '/home/loxberry/loxberry' - den gibt es auf keinem LoxBerry (Regeln/06 "Ein Systempfad wird nicht fest
         * verdrahtet"). Der tote Kandidat ist weg; gesucht wird nur noch aufwaerts vom Ablageort. */
        $k = lb_wurzel_ermitteln();
        if ($k !== '' && is_dir($k)) { $home = $k; }
    }
    if (!$home) { $home = lb_wurzel_ermitteln(); }
    $ordner = ic_plugin_ordner();
    $p = array(
        'home'    => $home,
        'plugin'  => $ordner,
        'config'  => $home . '/config/plugins/' . $ordner,
        'datadir'    => $home . '/data/plugins/' . $ordner,
        'log'     => $home . '/log/plugins/' . $ordner,
        'html'    => $home . '/webfrontend/html/plugins/' . $ordner,
        'htmlauth' => $home . '/webfrontend/htmlauth/plugins/' . $ordner,
        'legacy'  => $home . '/webfrontend/legacy/' . $ordner . '_data/',
        // NEU 2.2.23: bin/plugins/<ordner> - Befehlsbruecke, Auftragsprozess, healthcheck.
        'bin'     => $home . '/bin/plugins/' . $ordner,
    );
    return $p;
}

/**
 * Der Titel fuer die Kopfzeile - aus der plugin.cfg, nicht fest im Quelltext.
 *
 * KANDIDATENLISTE STATT EINER RECHNUNG (2.2.0)
 * --------------------------------------------
 * Bis 2.1.13 standen hier zwei feste Ausdruecke:
 *     dirname(dirname(__DIR__)) . '/plugin.cfg'
 *     dirname(__DIR__) . '/plugin.cfg'
 * Installiert liegt diese Datei unter
 *     <home>/webfrontend/htmlauth/plugins/<ordner>/ic_lib.php
 * und die beiden ergeben damit <home>/webfrontend/htmlauth/plugin.cfg und
 * <home>/webfrontend/htmlauth/plugins/plugin.cfg - zwei gemeinsame
 * LoxBerry-Verzeichnisse, in denen keine Plugin-Datei liegt. Getroffen wurde
 * nur der Archivfall. Der Befund von 2.1.12 (der INI-Zerleger) war damit
 * behoben, der Pfad davor nicht: die Funktion fiel weiterhin still auf ihren
 * Vorgabewert zurueck, und weil der zufaellig derselbe Titel ist, fiel es
 * niemandem auf.
 *
 * Deshalb eine Liste - und dazu ic_titel_quelle(), damit der Reiter Test
 * anzeigen kann, WELCHE Datei getroffen hat oder dass es die Vorgabe war.
 * Wo der Ablageort nicht belegt ist, wird er nicht behauptet.
 */
function ic_titel_kandidaten()
{
    $p = ic_paths();
    $o = ic_plugin_ordner();
    return array(
        $p['config'] . '/plugin.cfg',
        $p['datadir'] . '/plugin.cfg',
        $p['home'] . '/templates/plugins/' . $o . '/plugin.cfg',
        $p['htmlauth'] . '/plugin.cfg',
        $p['html'] . '/plugin.cfg',
        // Entpacktes Archiv: .../webfrontend/htmlauth/ic_lib.php
        dirname(dirname(__DIR__)) . '/plugin.cfg',
        dirname(__DIR__) . '/plugin.cfg',
        __DIR__ . '/plugin.cfg',
    );
}

function ic_titel_quelle()
{
    static $q = null;
    if ($q !== null) { return $q; }
    $q = '';
    foreach (ic_titel_kandidaten() as $k) {
        if (@is_file($k)) { $q = $k; break; }
    }
    return $q;
}

/**
 * Der Eintrag dieses Plugins in der plugindatabase.json des LoxBerry.
 *
 * NEU 2.2.9, und zwar aus einem gemessenen Grund: KEINER der acht Kandidaten
 * oben existiert auf einer Installation. plugininstall.pl liest die
 * plugin.cfg aus dem Auspackordner und loescht sie danach - installiert wird
 * sie nirgendwohin (Installationsprotokoll vom 07.09.2026, Zeile 411:
 * "removed .../LoxBerry-Plugin-Intercom-2.2.8/plugin.cfg"). Getroffen hat die
 * Liste immer nur den Archivfall, also den Arbeitsordner.
 *
 * Die Folge war nicht bloss eine gelbe Zeile im Reiter Test: ic_fassung()
 * gab eine LEERE Zeichenkette zurueck. Am Geraet gemessen antwortete
 * ?selftest=1 mit "version":"", und der Kopf einer Sicherungsdatei trug
 * "_fassung": "". Ein Plugin, das seine eigene Fassung nicht nennen kann,
 * macht jede Fehlersuche darueber unmoeglich.
 *
 * LoxBerry fuehrt Titel und Fassung in data/system/plugindatabase.json (644,
 * lesbar). Gesucht wird ueber "folder" - der Ordnername ist das, was auch
 * ic_paths() benutzt; ueber den md5-Schluessel zu gehen waere geraten.
 */
function ic_plugindb()
{
    static $e = null;
    if ($e !== null) { return $e; }
    $e = array();
    $roh = @file_get_contents(ic_paths()['home'] . '/data/system/plugindatabase.json');
    if ($roh === false || $roh === '') { return $e; }
    $d = @json_decode($roh, true);
    if (!is_array($d)) { return $e; }
    $liste = (isset($d['plugins']) && is_array($d['plugins'])) ? $d['plugins'] : $d;
    if (!is_array($liste)) { return $e; }
    $o = ic_plugin_ordner();
    foreach ($liste as $x) {
        if (is_array($x) && isset($x['folder']) && (string) $x['folder'] === $o) {
            $e = $x;
            break;
        }
    }
    return $e;
}

/**
 * Woher Titel und Fassung wirklich kommen.
 *
 * Drei Ausgaenge, nicht zwei - der Reiter Test soll den Unterschied zwischen
 * "aus einer Datei", "aus der Datenbank des LoxBerry" und "gar nicht"
 * anzeigen koennen. Ein Haken, der beide ersten Faelle zusammenwirft, sagt
 * weniger als er koennte.
 */
function ic_fassungsquelle()
{
    $q = ic_titel_quelle();
    if ($q !== '') { return array('datei', $q); }
    $e = ic_plugindb();
    if (isset($e['version']) && (string) $e['version'] !== '') {
        return array('db', ic_paths()['home'] . '/data/system/plugindatabase.json');
    }
    return array('', '');
}

/** Ein Wert aus der plugin.cfg - oder der Vorgabewert. */
function ic_plugincfg($sektion, $schluessel, $vorgabe = '')
{
    static $d = null;
    if ($d === null) {
        $d = array();
        $cfg = ic_titel_quelle();
        if ($cfg !== '') {
            /* Die #-Kommentarzeilen muessen raus, sonst liest hier niemand
             * etwas. Die plugin.cfg kommentiert mit '#'; PHPs INI-Zerleger
             * kennt als Kommentarzeichen aber nur ';' - '#' wurde mit PHP 7
             * entfernt. Er liest die Kommentare als Zuweisungen und bricht an
             * der ersten Zeile mit einem Sonderzeichen ab. parse_ini_file()
             * gibt dann false zurueck, gemessen unter 7.4.33 und 8.4.24.
             *
             * Entfernt werden nur Zeilen, deren erstes sichtbares Zeichen '#'
             * ist. Ein '#' INNERHALB eines Wertes bleibt erhalten.
             */
            $roh = @file_get_contents($cfg);
            if ($roh !== false) {
                $x = @parse_ini_string(preg_replace('/^[ \t]*#.*$/m', '', $roh),
                                       true, INI_SCANNER_RAW);
                if (is_array($x)) { $d = $x; }
            }
        }
    }
    if (isset($d[$sektion][$schluessel]) && trim($d[$sektion][$schluessel]) !== '') {
        return trim($d[$sektion][$schluessel], " \t\"'");
    }
    /* NEU 2.2.9: bevor der Vorgabewert kommt, wird die plugindatabase.json
     * gefragt. Nur fuer die Felder, die dort WIRKLICH stehen - geraten wird
     * nichts; alles Uebrige faellt weiter auf den Vorgabewert. */
    $ausdb = array(
        'VERSION'      => 'version',
        'TITLE'        => 'title',
        'NAME'         => 'name',
        'FOLDER'       => 'folder',
        'AUTHOR_NAME'  => 'author_name',
        'AUTHOR_EMAIL' => 'author_email',
        'INTERFACE'    => 'interface',
    );
    if ($sektion === 'PLUGIN' && isset($ausdb[$schluessel])) {
        $e = ic_plugindb();
        $f = $ausdb[$schluessel];
        if (isset($e[$f]) && (string) $e[$f] !== '') {
            return (string) $e[$f];
        }
    }
    return $vorgabe;
}

function ic_titel()   { return ic_plugincfg('PLUGIN', 'TITLE', 'Intercom'); }
function ic_fassung() { return ic_plugincfg('PLUGIN', 'VERSION', ''); }

/* ==================================================================
 * Konfiguration
 * ================================================================== */

/** Die Konfiguration als Array - nie null, nie false. */
function ic_config()
{
    $datei = ic_paths()['config'] . '/data.json';
    $arr = is_readable($datei)
        ? json_decode((string) @file_get_contents($datei), true) : null;
    return is_array($arr) ? $arr : array();
}

/** Der Ort der Zweitschrift - NEBEN dem Konfigordner, nicht darin. */
function ic_zweitschrift()
{
    $p = ic_paths();
    return dirname($p['config']) . '/' . basename($p['config']) . '.backup.json';
}

/* ------------------------------------------------------------------
 * Woran eine Konfiguration ihren Inhalt erkennt
 * ------------------------------------------------------------------
 *
 * Das Merkwort dieser Linie sind zwei Dinge: das Zugriffstoken und die
 * Tuerstationen (seit 2.2.0 die Liste "stationen", davor das eine Feld
 * "intercomip"). Ohne beides ist eine Konfiguration wertlos - mit einem
 * davon nicht. Entschieden wird nach Inhalt, nicht nach Form: "{}", eine
 * leere Datei, abgeschnittenes JSON und eine fehlende Datei sind hier alle
 * dasselbe, naemlich "ohne Inhalt".
 */
function ic_hat_token(array $c)
{
    return isset($c['aktionstoken']) && is_string($c['aktionstoken'])
        && $c['aktionstoken'] !== '';
}

function ic_hat_stationen(array $c)
{
    if (isset($c['stationen']) && is_array($c['stationen']) && count($c['stationen']) > 0) {
        return true;
    }
    return isset($c['intercomip']) && is_string($c['intercomip'])
        && trim($c['intercomip']) !== '';
}

function ic_config_hat_inhalt(array $c)
{
    return ic_hat_token($c) || ic_hat_stationen($c);
}

/* ------------------------------------------------------------------
 * 2.2.28 (IC-1, Entscheidung Hausherr 05.11.2026): Bildschutz und Archivschutz
 * ------------------------------------------------------------------
 *
 * Neuinstallation: beide Schutzschalter ab Werk an (Regeln/03: eine Ablage im html-Baum ist veroeffentlicht).
 * Ein gespeicherter Wert bleibt, auch nach einem Update. Fehlt der Schluessel bei einer Konfiguration MIT Inhalt
 * (Token oder Station), ist das eine bestehende Anlage, die den Schalter nie gespeichert hat: sie behaelt das
 * bisherige Verhalten (Bild offen, Archiv offen), sonst verloere Loxone still sein Bild unter lastpicture.jpg.
 * Das erste Oeffnen einer neuen Anlage traegt die Werkswerte deshalb ausdruecklich ein (ic_schutz_erstanlage()),
 * bevor das neue Token den Inhalt herstellt.
 */
function ic_schutz_bisher()
{
    return array('bild_oeffentlich' => '1', 'archiv_schutz' => '0');
}

function ic_schutz_wert(array $c, $schluessel)
{
    if (array_key_exists($schluessel, $c)) { return (string) $c[$schluessel]; }
    $bisher = ic_schutz_bisher();
    return ic_config_hat_inhalt($c) ? $bisher[$schluessel] : (string) ic_vorgabe($schluessel, $bisher[$schluessel]);
}

/** Liegt das letzte Bild offen im html-Baum? Nur "0" schuetzt (so schreibt es das Formular seit jeher). */
function ic_bild_offen(array $c)
{
    return ic_schutz_wert($c, 'bild_oeffentlich') !== '0';
}

/** Soll das Archiv hinter die Anmeldung? */
function ic_archivschutz_soll(array $c)
{
    return in_array(ic_schutz_wert($c, 'archiv_schutz'), array('1', 'on', 'true'), true);
}

/** Beide Schalter fuer eine Anlage ohne Inhalt eintragen, solange sie fehlen. Nur vor dem ersten Token aufrufen. */
function ic_schutz_erstanlage(array $c)
{
    if (ic_config_hat_inhalt($c)) { return $c; }
    foreach (array_keys(ic_schutz_bisher()) as $k) {
        if (!array_key_exists($k, $c)) { $c[$k] = (string) ic_vorgabe($k, ''); }
    }
    return $c;
}

/* ------------------------------------------------------------------
 * Die Marke "Aktualisierung laeuft"
 * ------------------------------------------------------------------
 *
 * Zwischen dem Kopieren der neuen Dateien und postinstall.sh liegt beim
 * Upgrade rund eine Minute (Regeln/06, am Geraet 08.09.2026 gemessen). In
 * dieser Luecke ist data.json die leere Vorgabe aus dem Archiv; die echten
 * Einstellungen liegen nur in der Zweitschrift. Bis 2.2.10 erzeugte die
 * Oberflaeche, in dieser Zeit geoeffnet, ein neues Token und schrieb es in
 * data.json UND in die Zweitschrift - postinstall.sh fand danach "Einstellungen
 * vorhanden", Stationen und altes Token waren weg (in WSL nachgestellt,
 * Pruefung-Upgradeluecke-2026-09-17, Fall F).
 *
 * preupgrade.sh legt die Marke als Erstes an, postinstall.sh entfernt sie
 * nach der Rueckholung. Sie liegt NEBEN dem Datenordner, weil
 * purge_installation den Ordner selbst loescht.
 *
 * ZWEI LESARTEN, seit 2.2.13 getrennt (Entscheidung 1 vom 29.09.2026 und
 * Nr. 8, Frage 17 vom 30.09.2026):
 *   ic_upgrade_laeuft()      nur die SPERRE DER OBERFLAECHE. Aelter als eine
 *                            Stunde oder unlesbar gilt sie hier nicht: eine
 *                            abgebrochene Installation darf die Seite nicht
 *                            fuer immer stilllegen.
 *   ic_upgrade_marke_liegt() Heilung, Bereinigung und Zeitraffer - OHNE
 *                            Altersgrenze. Bis 2.2.12 fragten auch diese nach
 *                            der Stunde; ein Update mit mehr als einer Stunde
 *                            Luecke loeschte darin Archivbilder nach der
 *                            Vorgabe von 90 Tagen (Installer-Pruefer, Fall U4).
 *                            Wer frisch anfangen will, deinstalliert vorher.
 */
function ic_upgrade_marke()
{
    $p = ic_paths();
    return dirname($p['datadir']) . '/' . basename($p['datadir']) . '.upgrade_laeuft';
}

function ic_upgrade_laeuft()
{
    $f = ic_upgrade_marke();
    $roh = @is_file($f) ? @file_get_contents($f) : false;
    if ($roh === false) { return false; }
    $roh = trim((string) $roh);
    if (!preg_match('/^[0-9]{1,12}$/', $roh)) { return false; }
    $alter = time() - (int) $roh;
    // Frage 73/74 (18.11.2026): eine Marke mehr als 300 s aus der Zukunft gilt nicht (Hausregel Regeln/06, wie der Takt).
    return $alter >= -300 && $alter < 3600;
}

/** Liegt die Marke ueberhaupt - gleich wie alt? (seit 2.2.13, siehe oben) */
function ic_upgrade_marke_liegt()
{
    clearstatcache(true, ic_upgrade_marke());
    return @is_file(ic_upgrade_marke());
}

/** Seit wann liegt sie? 0 = unlesbar. */
function ic_upgrade_marke_zeit()
{
    $roh = trim((string) @file_get_contents(ic_upgrade_marke()));
    return preg_match('/^[0-9]{1,12}$/', $roh) ? (int) $roh : 0;
}

/**
 * Eine Konfiguration ohne Inhalt aus der Zweitschrift wiederherstellen.
 *
 * Nur fuer die Oberflaeche - der unangemeldete Bereich ruft das nie
 * (Regeln/05: die Selbstheilung liegt hinter der Anmeldung). Und nicht,
 * waehrend die Marke gilt; dann holt postinstall.sh zurueck.
 *
 * Lesen -> pruefen -> einmal zurueckschreiben -> einmal melden. Einmal, weil
 * die geheilte Datei beim naechsten Aufruf Inhalt hat. Die Zweitschrift wird
 * dabei nicht angefasst, sondern Byte fuer Byte uebernommen. Stand in
 * data.json etwas, das kein leeres Objekt war (abgeschnittenes JSON,
 * Einstellungen ohne Token und Station), bleibt es als data.json.kaputt
 * liegen - mit 0600, es kann Zugangsdaten tragen.
 *
 * Rueckgabe array(lage, pfad): 'ok' (Inhalt da, nichts zu tun), 'ohne'
 * (keine brauchbare Zweitschrift), 'geheilt', 'fehler' (Schreiben scheiterte;
 * pfad nennt die Datei).
 *
 * BERICHTIGT 2.2.13 (I1, I8): bis 2.2.12 stand hier, 'ohne' sei "der Fall der
 * Neuinstallation". Gemessen war das Gegenteil: eine Neuinstallation neben
 * einer liegengebliebenen Zweitschrift ergab 'geheilt' - schon beim ersten
 * Oeffnen, noch vor postinstall.sh (Installer-Pruefer, Fall N4). Seit 2.2.13
 * heilt die Bibliothek OHNE Upgrade-Marke nie aus einer Zweitschrift, die
 * aelter ist als diese Installation. Die Installation erkennt sie am
 * Zeitstempel dieser Datei: der Installer kopiert mit cp -r ohne -p
 * (sbin/plugininstall.pl:1050). Die Marke gilt dabei ohne Altersgrenze.
 * preinstall.sh legt solche Zweitschriften ohnehin nach .alt; die Bibliothek
 * liest .alt nie.
 */
function ic_config_heilen()
{
    $datei = ic_paths()['config'] . '/data.json';
    $roh = @is_file($datei) ? @file_get_contents($datei) : false;
    $cfg = ($roh !== false && trim((string) $roh) !== '')
         ? json_decode((string) $roh, true) : array();
    if (is_array($cfg) && ic_config_hat_inhalt($cfg)) {
        return array('ok', '');
    }
    $zweit = ic_zweitschrift();
    $zroh = @is_file($zweit) ? @file_get_contents($zweit) : false;
    $z = ($zroh !== false && trim((string) $zroh) !== '')
       ? json_decode((string) $zroh, true) : null;
    if (!is_array($z) || !ic_config_hat_inhalt($z)) {
        return array('ohne', '');
    }
    if (!ic_upgrade_marke_liegt()) {
        clearstatcache(true, $zweit);
        $inst = @filemtime(__FILE__);
        $zeit = @filemtime($zweit);
        if ($inst !== false && $zeit !== false && $zeit < $inst) {
            ic_log_gebremst('heilung_alt', 'Die Konfiguration traegt weder Zugriffstoken noch '
                . 'Tuerstation. Die Zweitschrift ' . $zweit . ' ist aelter als diese Installation '
                . 'und wird deshalb nicht eingespielt (Neuinstallation, Entscheidung 1).');
            return array('ohne', '');
        }
    }
    $rest = ($roh === false) ? '' : preg_replace('/\s+/', '', (string) $roh);
    $aufheben = ($rest !== '' && $rest !== '{}' && $rest !== '[]');
    if ($aufheben && !ic_datei_ersetzen($datei . '.kaputt', (string) $roh, 0600)) {
        return array('fehler', $datei . '.kaputt');
    }
    if (!ic_datei_ersetzen($datei, (string) $zroh, 0600)) {
        return array('fehler', $datei);
    }
    ic_log('Die Konfiguration trug weder Zugriffstoken noch Tuerstation; sie wurde '
        . 'aus der Zweitschrift wiederhergestellt: ' . $zweit
        . ($aufheben ? ' (der vorherige Inhalt liegt unter ' . $datei . '.kaputt)' : '') . '.');
    return array('geheilt', $zweit);
}

/**
 * Was die Zweitschrift traegt und die neue Konfiguration nicht.
 *
 * Leer heisst: die Zweitschrift darf erneuert werden. Verglichen wird, ob
 * ein SCHLUESSEL fehlt, nicht ob ein Wert leer ist - "stationen": [] ist
 * ein gewolltes Loeschen und wird nachgezogen; ein fehlender Schluessel
 * heisst, die Konfiguration ist nicht aus dem gespeicherten Stand
 * hervorgegangen. Ein leeres Token dagegen gibt es auf keinem Weg der
 * Oberflaeche und gilt deshalb als fehlend.
 */
function ic_zweitschrift_fehlt(array $neu)
{
    $zweit = ic_zweitschrift();
    $zroh = @is_file($zweit) ? @file_get_contents($zweit) : false;
    $z = ($zroh !== false && trim((string) $zroh) !== '')
       ? json_decode((string) $zroh, true) : null;
    if (!is_array($z)) { return array(); }
    $fehlt = array();
    if (ic_hat_token($z) && !ic_hat_token($neu)) {
        $fehlt[] = 'aktionstoken';
    }
    if (ic_hat_stationen($z) && !array_key_exists('stationen', $neu)
        && !array_key_exists('intercomip', $neu)) {
        $fehlt[] = 'stationen';
    }
    return $fehlt;
}

/** Hat ic_config_speichern() in diesem Aufruf die Zweitschrift geschont? */
function ic_zweitschrift_geschont($fehlt = null)
{
    static $f = array();
    if (is_array($fehlt)) { $f = $fehlt; }
    return $f;
}

/**
 * Die Konfiguration schreiben - unteilbar, mit Zweitschrift.
 *
 * Gibt array(ok, meldung) zurueck. json_encode liefert bei ungueltigem UTF-8
 * FALSE, und file_put_contents($pfad, false) schreibt 0 Bytes und gibt 0
 * zurueck, nicht false. Deshalb wird die Kodierung vorher geprueft.
 *
 * Die Zweitschrift liegt AUSSERHALB des Ordners, den der Installer beim
 * Update ueberschreibt, und wird von postinstall.sh zurueckgespielt, wenn die
 * eigentliche Datei leer ist. 0600, weil hier Zugangsdaten und das
 * Zugriffstoken stehen.
 *
 * Die Zweitschrift wird NICHT erneuert, wenn die neue Konfiguration Token
 * oder Stationen nicht traegt, die dort stehen (ic_zweitschrift_fehlt()).
 * data.json wird trotzdem geschrieben - das Speichern selbst wird nicht
 * verhindert, nur der einzige Rueckweg nicht zerstoert; Protokoll und
 * Oberflaeche sagen es.
 */
function ic_config_speichern(array $neu)
{
    /* Leere Objekte bleiben leere Objekte, in JEDEM Speicherweg (seit 2.2.33, A5 der Nachtpruefung 12.11.2026, Bauart
     * AudiConnect 0.9.42 au_config_speichern(); Entscheidung des Hausherrn 11.11.2026). ic_config() liest mit
     * json_decode(..., true), dabei wird {} zu einem leeren Feld, und json_encode() schrieb es als [] zurueck. Die
     * Gestalt kommt aus dem bisherigen Rohtext der Datei; was dort kein leeres Objekt war, bleibt, wie uebergeben. */
    $ic_roh = @file_get_contents(ic_paths()['config'] . '/data.json');
    if ($neu !== array() && is_string($ic_roh) && $ic_roh !== '') {
        $neu = ic_json_leere_objekte($neu, json_decode($ic_roh));
    }
    $js = json_encode($neu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                            | JSON_UNESCAPED_SLASHES);
    if ($js === false) {
        return array(false, 'json_encode: ' . json_last_error_msg());
    }
    $fehlt = ic_zweitschrift_fehlt($neu);
    $datei = ic_paths()['config'] . '/data.json';
    if (!ic_datei_ersetzen($datei, $js, 0600)) {
        return array(false, $datei);
    }
    if ($fehlt) {
        ic_zweitschrift_geschont($fehlt);
        ic_log('WARNUNG: Die Zweitschrift bleibt unveraendert - die gespeicherte '
            . 'Konfiguration traegt nicht, was dort steht (' . implode(', ', $fehlt)
            . '): ' . ic_zweitschrift());
    } elseif (!ic_datei_ersetzen(ic_zweitschrift(), $js, 0600)) {
        ic_log('WARNUNG: Die Zweitschrift liess sich nicht schreiben: ' . ic_zweitschrift());
    }
    return array(true, '');
}

/** Leere Objekte des Rohtextes ($o, json_decode ohne true) im Feld $a wieder als Objekt fuehren (11.11.2026, Muster
 *  bw_json_leere_objekte() aus Bewaesserung 0.9.56), damit json_encode() sie als {} und nicht als [] schreibt - oben,
 *  verschachtelt und unter fremden Schluesseln. In 2.2.32 nur fuer ic_config_vervollstaendigen(); seit 2.2.33 ruft
 *  ic_config_speichern() sie fuer jeden Speicherweg auf, der Aufruf in ic_config_vervollstaendigen() bleibt stehen
 *  und aendert dort nichts mehr. */
function ic_json_leere_objekte($a, $o)
{
    if (!is_array($a)) { return $a; }
    if (is_object($o)) {
        if (!get_object_vars($o) && $a === array()) { return new stdClass(); }
        foreach ($a as $k => $v) {
            $ks = (string) $k;
            if (is_array($v) && property_exists($o, $ks)) { $a[$k] = ic_json_leere_objekte($v, $o->$ks); }
        }
    } elseif (is_array($o)) {
        foreach ($a as $k => $v) {
            if (is_array($v) && array_key_exists($k, $o)) { $a[$k] = ic_json_leere_objekte($v, $o[$k]); }
        }
    }
    return $a;
}

/**
 * Konfiguration vervollstaendigen (seit 2.2.32, Regeln/05 "Die Konfiguration
 * wird vervollstaendigt, nicht nur ergaenzt"; Bauform Docker NG 1.3.7).
 *
 * Bis 2.2.31 standen neue Schluessel erst nach dem naechsten Speichern im
 * Formular in data.json; gelesen wurden sie an jeder Stelle mit eigenem
 * Ersatzwert. Am Geraet gemessen (Rundgang 11.11.2026): neun Schluessel
 * klingel_* fehlten. Aufgerufen vom Minutentakt (webfrontend/html/
 * timelapse.php) nach der Marke und der Sperre, vor dem ersten Lesen der
 * Konfiguration; weil nur bei FEHLENDEN Schluesseln geschrieben wird, bleibt
 * es bei einem Schreibvorgang.
 *
 * - Nur mit LoxBerry-Wurzel und nicht, solange die Marke der Aktualisierung
 *   liegt (ic_upgrade_marke_liegt(), ohne Altersgrenze wie Zeitraffer und
 *   Bereinigung).
 * - Nur, wenn data.json lesbar ist, ein Objekt ist und ein nicht leeres
 *   Zugriffstoken traegt (ic_hat_token()). Eine Datei nur mit Station ist
 *   Sache des Speicherns, eine ohne Inhalt Sache der Heilung.
 * - Geschrieben werden die WERTE AUS DER DATEI plus die fehlenden; fremde
 *   Schluessel bleiben. Fehlende bekommen den Wert, mit dem das Plugin sie
 *   heute liest: bild_oeffentlich und archiv_schutz die Lese-Regel fuer eine
 *   Anlage mit Inhalt (ic_schutz_wert(): "1" und "0", wie postupgrade.sh),
 *   alle uebrigen die Vorgabe.
 * - NICHT nachgetragen werden zwei Schluessel, deren Fehlen heute etwas
 *   anderes heisst als ihre Vorgabe: mqtt_enable (Vorgabe "1", beim Update
 *   traegt postupgrade.sh fuer den Bestand "0" ein - E6; ein Nachtrag in der
 *   Luecke zwischen postinstall.sh und postupgrade.sh schaltete MQTT ein) und
 *   timelapse_time (Vorgabe "12:00", der Zeitraffer liest ein Fehlen als
 *   keine Uhrzeit und nimmt nichts auf). Sie bleiben, wie sie sind.
 * - Geschrieben ueber ic_config_speichern() (0600, Zweitschrift wie beim
 *   Speichern). Genau eine Protokollzeile mit den Namen, nie Werte.
 *
 * Rueckgabe: array('stand' => ohne_wurzel|ruht|ohne_datei|ohne_merkwort
 *                  |vollstaendig|ergaenzt|fehler, 'schluessel' => array(...))
 */
function ic_config_vervollstaendigen()
{
    $p = ic_paths();
    if ((string) $p['home'] === '' || !@is_dir($p['home'] . '/config/plugins') || !@is_dir(dirname($p['datadir']))) {
        return array('stand' => 'ohne_wurzel', 'schluessel' => array());
    }
    if (ic_upgrade_marke_liegt()) {
        return array('stand' => 'ruht', 'schluessel' => array());
    }
    $datei = $p['config'] . '/data.json';
    clearstatcache(true, $datei);
    if (!@is_file($datei)) {
        return array('stand' => 'ohne_datei', 'schluessel' => array());
    }
    $roh = @file_get_contents($datei);
    $cfg = is_string($roh) ? json_decode($roh, true) : null;
    if (!is_array($cfg) || !ic_hat_token($cfg)) {
        return array('stand' => 'ohne_merkwort', 'schluessel' => array());
    }
    // Ein leeres Objekt der Datei ({}) bliebe nach json_decode(..., true) ein leeres Feld und kaeme beim Schreiben
    // als [] zurueck - die leeren Objekte des Rohtextes bleiben Objekte (11.11.2026).
    $cfg = ic_json_leere_objekte($cfg, json_decode($roh));
    $fehlend = array();
    foreach (ic_vorgaben() as $k => $w) {
        if (array_key_exists($k, $cfg) || $k === 'mqtt_enable' || $k === 'timelapse_time') {
            continue;
        }
        $cfg[$k] = ($k === 'bild_oeffentlich' || $k === 'archiv_schutz') ? ic_schutz_wert($cfg, $k) : $w;
        $fehlend[] = $k;
    }
    if (!$fehlend) {
        return array('stand' => 'vollstaendig', 'schluessel' => array());
    }
    list($ok) = ic_config_speichern($cfg);
    if (!$ok) {
        ic_log('Konfiguration NICHT vervollstaendigt: data.json liess sich nicht schreiben ('
            . count($fehlend) . ' fehlende Schluessel).');
        return array('stand' => 'fehler', 'schluessel' => $fehlend);
    }
    ic_log('Konfiguration vervollstaendigt - ' . count($fehlend)
        . ' fehlende Vorgaben in data.json geschrieben: ' . implode(', ', $fehlend));
    return array('stand' => 'ergaenzt', 'schluessel' => $fehlend);
}

/* ==================================================================
 * Ausgabe maskieren
 * ================================================================== */

/** Fuer HTML. */
function ic_e($wert)
{
    /* BERICHTIGT 2.2.23 (Pruefbericht, eigener Fund 5): ENT_SUBSTITUTE. Ohne die Flagge liefert htmlspecialchars()
     * fuer JEDE ungueltige UTF-8-Folge eine leere Zeichenkette - der ganze Satz verschwand (gemessen ueber die
     * Beanstandung beim Zurueckspielen einer Sicherung). Fuer gueltigen Text byte-gleich. */
    return htmlspecialchars((string) $wert, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Fuer XML-Attribute der Loxone-Vorlage. */
function ic_x($wert)
{
    // Seit 2.2.23 mit ENT_SUBSTITUTE - dieselbe Fehlerklasse wie ic_e() (Entwurf 2.10).
    return htmlspecialchars((string) $wert, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

/* ==================================================================
 * Zugriffstoken
 * ================================================================== */

/**
 * Ein neues Zugriffstoken.
 *
 * KEIN Rueckfall auf mt_rand oder uniqid: dieses Token ist das Einzige,
 * was die Endpunkte im unangemeldeten Bereich schuetzt. Ein erratbares
 * waere schlimmer als gar keines - dann weist der Endpunkt wenigstens
 * konsequent alles ab.
 */
function ic_token_neu($laenge = 24)
{
    $zeichen = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $t = '';
    try {
        for ($i = 0; $i < $laenge; $i++) {
            $t .= $zeichen[random_int(0, strlen($zeichen) - 1)];
        }
    } catch (Exception $e) {
        throw new RuntimeException('Kein sicherer Zufall verfuegbar: ' . $e->getMessage());
    } catch (Error $e) {
        throw new RuntimeException('random_int steht nicht zur Verfuegung.');
    }
    return $t;
}

/** Die Adresse des Aufrufers, auf unbedenkliche Zeichen beschraenkt. */
function ic_absender()
{
    $a = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $a = preg_replace('/[^0-9A-Fa-f:.]/', '', $a);
    return $a !== '' ? $a : 'unbekannt';
}

/**
 * Zugriffspruefung fuer die Endpunkte unter webfrontend/html/.
 *
 * Dieser Bereich liegt BEWUSST im unangemeldeten Teil - der Miniserver
 * muss ihn ohne Zugangsdaten erreichen koennen. Bis 1.5.0 gab es dort
 * aber ueberhaupt keine Pruefung: jedes Geraet im Netz konnte eine
 * Videoaufzeichnung ausloesen, das Archiv fuellen und den Kamerastrom
 * mitlesen.
 *
 * Bricht mit HTTP 403 ab, wenn das Token fehlt oder falsch ist - und
 * schreibt seit 2.2.0 eine gebremste Protokollzeile dazu. Bis dahin
 * hinterliess ein Abtasten der Endpunkte keine Spur; genau das "ohne Spur"
 * war der Grund, aus dem das Token eingefuehrt wurde.
 *
 * Gelesen wird aus $_GET und $_POST, NICHT aus $_REQUEST: was $_REQUEST
 * enthaelt, haengt von request_order ab. Steht die Einstellung leer, gilt
 * variables_order - und deren Vorgabe EGPCS nimmt auch Cookies auf. Gemessen
 * an den eingebauten Vorgabewerten von 7.4.33 und 8.4.24: request_order ist
 * leer, variables_order ist EGPCS. Ein Cookie namens "token" haette die
 * Pruefung also fuettern koennen.
 */
function ic_token_pruefen($erlaube_leer = false)
{
    $arr = ic_config();
    $soll = isset($arr['aktionstoken']) ? (string) $arr['aktionstoken'] : '';
    if ($soll === '') {
        if ($erlaube_leer) { return; }
        ic_log_gebremst('token_leer', 'Ein Aufruf wurde abgewiesen: es ist noch kein '
            . 'Zugriffstoken eingerichtet.');
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/plain; charset=utf-8');
        echo "FEHLER: Es ist noch kein Zugriffstoken eingerichtet.\n"
           . "Bitte einmal die Plugin-Oberflaeche oeffnen und speichern -\n"
           . "dort wird eines erzeugt und die fertigen Adressen angezeigt.\n";
        exit;
    }
    $ist = isset($_GET['token']) ? $_GET['token']
         : (isset($_POST['token']) ? $_POST['token'] : '');
    $ist = is_string($ist) ? $ist : '';
    // hash_equals vergleicht in gleichbleibender Zeit; ein einfaches ===
    // liesse sich ueber die Antwortzeit Zeichen fuer Zeichen erraten. Das
    // leere Soll ist oben schon abgefangen - hash_equals('','') waere wahr.
    if ($ist === '' || !hash_equals($soll, $ist)) {
        ic_log_gebremst('token_falsch', 'Ein Aufruf wurde mit fehlendem oder falschem '
            . 'Token abgewiesen (Absender ' . ic_absender() . ').');
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/plain; charset=utf-8');
        echo "FEHLER: Ungueltiges oder fehlendes Token.\n";
        exit;
    }
}

/**
 * Das Merkmal, das jedes Formular der Oberflaeche mitfuehrt.
 *
 * Der angemeldete Bereich schuetzt gegen Fremde, nicht gegen fremd
 * ausgeloeste Aufrufe: ein Bild auf einer beliebigen Seite mit der Quelle
 * archive.php?submit=1 hat bis 2.1.13 das gesamte Bildarchiv geloescht,
 * waehrend der Anwender angemeldet war. Das Merkmal haengt am Zugriffstoken
 * und wechselt deshalb mit ihm.
 */
function ic_merkmal()
{
    $arr = ic_config();
    $t = isset($arr['aktionstoken']) ? (string) $arr['aktionstoken'] : '';
    if ($t === '') { return ''; }
    return substr(hash('sha256', 'intercom-formular|' . $t), 0, 32);
}

/** Traegt der Aufruf das Merkmal? Fehlt es, wird abgewiesen - nicht geraten. */
function ic_merkmal_gueltig()
{
    $soll = ic_merkmal();
    if ($soll === '') { return false; }
    $ist = isset($_POST['merkmal']) ? $_POST['merkmal']
         : (isset($_GET['merkmal']) ? $_GET['merkmal'] : '');
    if (!is_string($ist) || $ist === '') { return false; }
    return hash_equals($soll, $ist);
}

/* ==================================================================
 * Dateien
 * ================================================================== */

/**
 * Eine Datei unteilbar ersetzen.
 *
 * Bis 1.5.0 schrieb getpicture.php mit
 *     file_put_contents("lastpicture.jpg", $frame);
 * unmittelbar in die Zieldatei. Treffen zwei Ausloeser gleichzeitig ein -
 * Klingel und Bewegungsmelder sind genau dafuer gebaut -, schreiben beide
 * Prozesse ineinander, und wer die Datei in diesem Augenblick liest,
 * bekommt ein halbes JPEG. Der Zwischenname enthaelt Prozessnummer und
 * Zufall, damit sich auch die Zwischendateien nicht in die Quere kommen.
 *
 * ZWEI AENDERUNGEN IN 2.2.0
 *   1. Rechte VOR Inhalt: die Datei wird leer angelegt, bekommt ihre Rechte
 *      und wird erst dann gefuellt. Andernfalls steht sie fuer die Dauer des
 *      Schreibens mit den Vorgaben der umask da - bei data.json mit dem
 *      Zugriffstoken darin.
 *   2. Geprueft wird gegen strlen($inhalt), nicht gegen === false. Eine
 *      KURZE Schreibung (Karte voll) meldet sich sonst nicht als Fehler,
 *      und bei einem Bildarchiv ist die volle Karte der wahrscheinlichste
 *      Fall ueberhaupt.
 */
function ic_datei_ersetzen($pfad, $inhalt, $modus = 0644)
{
    if ($inhalt === false || $inhalt === null || $inhalt === '') {
        return false;
    }
    $ordner = dirname($pfad);
    if (!is_dir($ordner)) { @mkdir($ordner, 0775, true); }
    $tmp = $pfad . '.' . getmypid() . '.' . mt_rand(1000, 9999) . '.tmp';
    if (@file_put_contents($tmp, '') === false) {
        return false;
    }
    @chmod($tmp, $modus);
    $n = @file_put_contents($tmp, $inhalt);
    if ($n === false || $n !== strlen($inhalt)) {
        @unlink($tmp);
        return false;
    }
    if (!@rename($tmp, $pfad)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

/**
 * Der Ort einer Sperre - fuer ic_sperre() und ic_sperre_belegt() derselbe.
 *
 * Im Datenordner, solange es ihn gibt. Ohne Datenordner (nach
 * purge_installation, vor postinstall.sh) fiel ic_sperre() bis 2.2.10 auf
 * sys_get_temp_dir() zurueck - mit dem festen Namen .sperre_<name>. Zwei
 * Installationen (intercom, intercom_01) teilten sich dann /tmp/.sperre_cron,
 * und die zweite wurde abgewiesen; ic_sperre_belegt() sah dort gar nicht
 * nach. In WSL gemessen (Pruefung-Intercom-2.2.11, Fall N6). Der Name traegt
 * deshalb den Plugin-Ordner und ein Kennzeichen des LoxBerry-Wurzelordners.
 */
function ic_sperre_datei($name)
{
    $p = ic_paths();
    $n = preg_replace('/[^a-z0-9_]/i', '', $name);
    if (@is_dir($p['datadir'])) {
        return $p['datadir'] . '/.sperre_' . $n;
    }
    return rtrim(sys_get_temp_dir(), '/') . '/.' . preg_replace('/[^a-z0-9_]/i', '', $p['plugin'])
         . '_' . substr(md5((string) $p['home']), 0, 8) . '.sperre_' . $n;
}

/**
 * Eine nicht blockierende Sperre gegen Parallellaeufe.
 *
 * Der Name traegt den PLUGIN-ORDNER. Bis 2.1.13 hiess die Datei fest
 * ic_cron.lock; bei einer Zweitinstallation (intercom_01) haetten sich beide
 * Installationen gegenseitig ausgesperrt - und weil der Zeitraffer nur in
 * einer einzigen Minute je Tag arbeitet, haette die unterlegene ihr Tagesbild
 * kommentarlos verloren.
 *
 * Der Rueckgabewert muss festgehalten werden: faellt die Variable aus dem
 * Gueltigkeitsbereich, gibt PHP die Datei frei und die Sperre ist wirkungslos.
 */
function ic_sperre($name)
{
    $datei = ic_sperre_datei($name);
    $fh = @fopen($datei, 'c');
    if ($fh === false) { return false; }
    if (!@flock($fh, LOCK_EX | LOCK_NB)) {
        @fclose($fh);
        return false;
    }
    return $fh;
}

/* ==================================================================
 * HTTP
 * ================================================================== */

/**
 * Eine Adresse abrufen - mit harter Zeitgrenze.
 *
 * Bis 1.5.0 wurde fuer die zweite Webhook-Art schlicht
 * file_get_contents($url) benutzt, ohne Zusammenhang und ohne Zeitgrenze.
 * PHP nimmt dann default_socket_timeout, ueblicherweise 60 Sekunden.
 * Antwortet die Gegenstelle des Anwenders nicht - ein abgeschalteter
 * Node-RED genuegt -, haengt der Aufruf so lange, und der Miniserver
 * wartet mit.
 *
 * $auth ist array(benutzer, passwort) oder null. Die Zugangsdaten gehen als
 * Kopfzeile hinaus, NICHT in der Adresse - siehe ic_bild_holen().
 *
 * Gibt array(inhalt, code, fehler) zurueck; $inhalt ist false bei Fehlschlag.
 */
function ic_http_holen_voll($url, $zeitgrenze = 5, $auth = null, $kopfzeilen = array())
{
    $url = (string) $url;
    if ($url === '') { return array(false, 0, 'keine Adresse'); }
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $opt = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $zeitgrenze,
            CURLOPT_CONNECTTIMEOUT => min(3, $zeitgrenze),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_USERAGENT => 'LoxBerry Intercom',
        );
        if ($kopfzeilen) { $opt[CURLOPT_HTTPHEADER] = $kopfzeilen; }
        if (is_array($auth) && $auth[0] !== '') {
            $opt[CURLOPT_USERPWD] = $auth[0] . ':' . $auth[1];
            $opt[CURLOPT_HTTPAUTH] = CURLAUTH_ANY;
        }
        curl_setopt_array($ch, $opt);
        $antwort = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $fehler = curl_error($ch);
        if (PHP_VERSION_ID < 80000) { curl_close($ch); }
        return array($antwort, $code, $fehler);
    }
    $kopf = $kopfzeilen;
    if (is_array($auth) && $auth[0] !== '') {
        $kopf[] = 'Authorization: Basic ' . base64_encode($auth[0] . ':' . $auth[1]);
    }
    $ctx = stream_context_create(array('http' => array(
        'method' => 'GET',
        'timeout' => $zeitgrenze,
        'ignore_errors' => true,
        'user_agent' => 'LoxBerry Intercom',
        // Mit Zugangsdaten keiner Umleitung folgen (C5, seit 2.2.13): der
        // Stream-Wrapper schickt die Kopfzeile Authorization sonst auch an
        // das Umleitungsziel - gemessen im Pruefstand des code-Pruefers.
        'follow_location' => (is_array($auth) && $auth[0] !== '') ? 0 : 1,
        'header' => implode("\r\n", $kopf),
    )));
    $inhalt = @file_get_contents($url, false, $ctx);
    /* BERICHTIGT 2.2.13 (C7, Bauart A): PHP 8.5 erklaert die lokal angelegte
     * Antwortkopf-Variable des Stream-Wrappers fuer veraltet und meldet das
     * schon beim Uebersetzen dieser Datei. Hausform:
     * http_get_last_response_headers(), wo es sie gibt (ab 8.4), sonst ueber
     * den Namen. */
    if (function_exists('http_get_last_response_headers')) {
        $antwortkopf = http_get_last_response_headers();
    } else {
        $kn = 'http_response_header';
        $antwortkopf = isset($$kn) ? $$kn : null;
    }
    $code = ic_status_aus_kopf(is_array($antwortkopf) ? $antwortkopf : array());
    return array($inhalt, $code, $inhalt === false ? 'Abruf gescheitert' : '');
}

/** Der Statuscode der LETZTEN Antwort in einer Liste von Kopfzeilen (0 = keiner). */
function ic_status_aus_kopf(array $kopf)
{
    $code = 0;
    foreach ($kopf as $z) {
        if (is_string($z) && preg_match('#^HTTP/\S+\s+(\d{3})#', $z, $m)) {
            $code = (int) $m[1];
        }
    }
    return $code;
}

/** Die Kopfzeilen eines geoeffneten HTTP-Stroms - ueber stream_get_meta_data() (C7). */
function ic_strom_kopfzeilen($f)
{
    $m = is_resource($f) ? @stream_get_meta_data($f) : null;
    return (is_array($m) && isset($m['wrapper_data']) && is_array($m['wrapper_data']))
        ? $m['wrapper_data'] : array();
}

/* ENTFERNT 2.2.13 (M5): die Kurzform ic_http_holen() - sie gab nur den Inhalt
 * zurueck, und genau deshalb wertete bis 2.2.12 niemand den HTTP-Code eines
 * Webhooks aus. Ihre beiden Aufrufer (Webhook 2/4, Video-Webhook 2) nehmen
 * jetzt ic_http_holen_voll() und ic_webhook_pruefen(). */

/* ==================================================================
 * Tuerstationen
 * ================================================================== */

/**
 * Die eingerichteten Tuerstationen - als durchnummerierte Liste.
 *
 * Bis 2.1.13 gab es genau ein Feld "intercomip" und drei Stellen mit
 * $miniserver_config[1] fest im Text. Wer zwei Stationen hat - oder auch nur
 * zwei Klingeltaster an einer -, konnte sie weder getrennt abfragen noch
 * unterscheiden.
 *
 * DER AKTUALISIERUNGSFALL IST DER REGELFALL: eine bestehende data.json kennt
 * "stationen" nicht. Dann wird die Liste aus "intercomip" gebildet, und alles
 * verhaelt sich wie bisher. Umgekehrt bleibt "intercomip" beim Speichern mit
 * der ersten Station gleichlautend, damit ein Rueckschritt auf 2.1.13 nichts
 * zerreisst.
 */
function ic_stationen()
{
    $cfg = ic_config();
    $aus = array();
    if (isset($cfg['stationen']) && is_array($cfg['stationen'])) {
        foreach ($cfg['stationen'] as $s) {
            if (!is_array($s)) { continue; }
            $ip = isset($s['ip']) ? trim((string) $s['ip']) : '';
            if ($ip === '') { continue; }
            $aus[] = array(
                'name'   => (isset($s['name']) && trim((string) $s['name']) !== '')
                            ? trim((string) $s['name']) : $ip,
                'ip'     => $ip,
                'user'   => isset($s['user']) ? (string) $s['user'] : '',
                'pass'   => isset($s['pass']) ? (string) $s['pass'] : '',
                'ms'     => isset($s['ms']) ? max(1, (int) $s['ms']) : 1,
                'standbild' => isset($s['standbild']) ? (string) $s['standbild'] : '',
            );
        }
    }
    if (!$aus) {
        $ip = isset($cfg['intercomip']) ? trim((string) $cfg['intercomip']) : '';
        if ($ip !== '') {
            $aus[] = array('name' => $ip, 'ip' => $ip, 'user' => '', 'pass' => '',
                           'ms' => 1, 'standbild' => '');
        }
    }
    return $aus;
}

/**
 * Eine Station heraussuchen - nach Nummer (ab 1) oder nach Namen.
 *
 * Was nicht ins Muster passt, wird abgewiesen und nicht zurechtgebogen:
 * eine unbekannte Angabe ergibt null, und der Aufrufer meldet das.
 */
function ic_station($angabe = '')
{
    $liste = ic_stationen();
    if (!$liste) { return null; }
    $angabe = is_string($angabe) ? trim($angabe) : '';
    if ($angabe === '') { return $liste[0]; }
    if (preg_match('/^[0-9]{1,2}$/', $angabe)) {
        $i = (int) $angabe - 1;
        return isset($liste[$i]) ? $liste[$i] : null;
    }
    foreach ($liste as $s) {
        if (strcasecmp($s['name'], $angabe) === 0) { return $s; }
    }
    return null;
}

/**
 * Die Zugangsdaten fuer eine Station.
 *
 * Vorrang haben eigene Angaben an der Station; sonst die des Miniservers.
 * Zurueck kommt array(benutzer, passwort, quelle).
 */
function ic_zugangsdaten(array $station)
{
    if ($station['user'] !== '') {
        return array($station['user'], $station['pass'], 'Station');
    }
    $nr = isset($station['ms']) ? max(1, (int) $station['ms']) : 1;
    if (class_exists('LBSystem', false) && method_exists('LBSystem', 'get_miniservers')) {
        $ms = LBSystem::get_miniservers();
        if (is_array($ms) && isset($ms[$nr]) && is_array($ms[$nr])) {
            $u = isset($ms[$nr]['Admin_RAW']) ? (string) $ms[$nr]['Admin_RAW'] : '';
            $pw = isset($ms[$nr]['Pass_RAW']) ? (string) $ms[$nr]['Pass_RAW'] : '';
            if ($u !== '') { return array($u, $pw, 'Miniserver ' . $nr); }
        }
        return array('', '', ic_uebersetzt('TEST.Q_MS_FEHLT', array($nr), 'Miniserver ' . $nr . ' nicht gefunden'));
    }
    return array('', '', 'LBSystem nicht verfuegbar');
}

/**
 * Ein JPEG aus einem MJPEG-Bruchstueck schneiden.
 *
 * DER TEUERSTE BEFUND DER 2.1er-REIHE steckte in der alten Fassung:
 *
 *     $start = strpos($r, "\xff");
 *     $end   = strpos($r, "\n--", $start) - 1;
 *     $frame = substr($r, $start, $end - $start);
 *     if ($frame === "" || strlen($frame) < 100) { ... abweisen ... }
 *
 * Fehlt die Grenzmarke - Zeitgrenze, abgebrochene Verbindung, andere
 * Kopfzeilen -, liefert strpos FALSE, $end wird -1, und substr() mit
 * negativer Laenge schneidet nicht ab, sondern gibt fast den ganzen Puffer
 * zurueck. Gemessen unter 7.4.33 und 8.4.24: 2000 Byte Puffer ergaben ein
 * "Bild" von 1989 Byte - die Laengenpruefung greift also NICHT. Das
 * Bruchstueck wurde als lastpicture.jpg veroeffentlicht, ins Archiv gelegt
 * und per MQTT und Webhook als gueltiges Bild gemeldet.
 *
 * Gesucht wird jetzt nach den beiden Marken, die ein JPEG selbst traegt:
 * FFD8 am Anfang, FFD9 am Ende. Fehlt eine davon, gibt es kein Bild - und
 * das wird gemeldet, nicht zurechtgebogen.
 */
function ic_jpeg_schneiden($roh)
{
    $roh = (string) $roh;
    /* Seit 2.2.13 (O8) ein dritter Wert: derselbe Grund in der Sprache der
     * Oberflaeche. Der zweite bleibt deutsch - er geht ins Protokoll und in
     * die JSON-Antwort an Loxone. */
    $start = strpos($roh, "\xFF\xD8\xFF");
    if ($start === false) {
        $t = 'kein JPEG-Anfang (FFD8) im Datenstrom';
        return array(false, $t, ic_uebersetzt('TEST.E_JPEG_ANFANG', array(), $t));
    }
    $ende = strpos($roh, "\xFF\xD9", $start + 3);
    if ($ende === false) {
        $t = 'kein vollstaendiger Rahmen: das Ende (FFD9) fehlt';
        return array(false, $t, ic_uebersetzt('TEST.E_JPEG_ENDE', array(), $t));
    }
    $bild = substr($roh, $start, $ende - $start + 2);
    if (strlen($bild) < 1000) {
        $t = 'Rahmen zu klein (' . strlen($bild) . ' Byte)';
        return array(false, $t, ic_uebersetzt('TEST.E_RAHMEN_KLEIN', array(strlen($bild)), $t));
    }
    return array($bild, '', '');
}

/**
 * Ein Standbild von der Tuerstation holen.
 *
 * ZWEI WEGE, und der Anwender bestimmt, welcher gilt:
 *
 *   'strom'  (Vorgabe)  der MJPEG-Strom /mjpg/video.mjpg, wie seit jeher
 *   'standbild'         eine Standbild-Adresse, ueblicherweise /jpg/image.jpg
 *   'auto'              erst Standbild, bei Fehlschlag der Strom
 *
 * Warum die Vorgabe der alte Weg bleibt: eine neue Funktion, die ab Werk an
 * ist, erreicht beim ersten Aufruf nach dem Update JEDE bestehende Anlage.
 * Ob eine bestimmte Firmware das Standbild ausliefert, ist nur am Geraet zu
 * messen - der Reiter Test misst es und sagt das Ergebnis; umgestellt wird
 * von Hand.
 *
 * Der Hinweis auf /jpg/image.jpg stammt aus einer Loxone-Projektdatei: Loxone
 * Config traegt am Baustein IntercomDevice neben IntVideoUrl auch
 * IntAlertImage ein, und das zeigt genau dorthin.
 *
 * DIE ZUGANGSDATEN GEHEN ALS KOPFZEILE HINAUS, NICHT IN DER ADRESSE.
 * Bis 2.1.13 wurde "http://benutzer:passwort@adresse/..." zusammengesetzt.
 * Gemessen mit parse_url(): ein Passwort mit '/' oder '#' zerlegt die
 * Adresse vollstaendig - es gibt dann nicht einmal mehr einen Rechnernamen.
 *
 * Rueckgabe: array('ok', 'bild', 'weg', 'fehler', 'code', 'dauer')
 */
function ic_bild_holen(array $station, $weg = null, $zeitgrenze = 8)
{
    $cfg = ic_config();
    if ($weg === null) {
        $weg = isset($cfg['bildweg']) ? (string) $cfg['bildweg'] : 'strom';
    }
    if (!in_array($weg, array('strom', 'standbild', 'auto'), true)) { $weg = 'strom'; }

    if ($station['ip'] === '') {
        $t = 'Fuer diese Station ist keine Adresse eingetragen.';
        return array('ok' => false, 'bild' => '', 'weg' => $weg,
                     'fehler' => $t, 'fehler_ui' => ic_uebersetzt('TEST.E_KEINE_ADRESSE', array(), $t),
                     'code' => 0, 'dauer' => 0.0);
    }
    $t0 = microtime(true);
    $vorlauf = '';

    if ($weg === 'standbild' || $weg === 'auto') {
        $r = ic_standbild_holen($station, $zeitgrenze);
        if ($r['ok'] || $weg === 'standbild') {
            $r['dauer'] = microtime(true) - $t0;
            ic_merker_setzen('stationskontakt', $r['ok'] ? '1' : "0\t" . $station['name']);
            return $r;
        }
        $vorlauf = $r['fehler'];
        $vorlauf_ui = $r['fehler_ui'];
    }

    $r = ic_strombild_holen($station, $zeitgrenze);
    if (!$r['ok'] && $vorlauf !== '') {
        $r['fehler'] = 'Standbild: ' . $vorlauf . ' | Strom: ' . $r['fehler'];
        $r['fehler_ui'] = ic_uebersetzt('TEST.E_BEIDE', array($vorlauf_ui, $r['fehler_ui']),
                                        $r['fehler']);
    }
    $r['dauer'] = microtime(true) - $t0;
    /* NEU 2.2.13 (M3): der letzte Stationskontakt als Merker - daraus bildet
     * der Herzschlag status/ok (Entscheidung 8). */
    ic_merker_setzen('stationskontakt', $r['ok'] ? '1' : "0\t" . $station['name']);
    return $r;
}

/** Der Standbildweg - eine einzelne Adresse, ein fertiges JPEG. */
function ic_standbild_holen(array $station, $zeitgrenze = 8)
{
    // Seit 2.2.15 aus ic_standbild_pfad() - die Stationsprobe (a2) braucht
    // denselben Pfad, und zwei Kopien laufen beim naechsten Umbau auseinander.
    $pfad = ic_standbild_pfad($station);
    list($u, $pw) = ic_zugangsdaten($station);
    $url = 'http://' . $station['ip'] . $pfad;
    list($inhalt, $code, $fehler) = ic_http_holen_voll($url, $zeitgrenze, array($u, $pw));
    $aus = array('ok' => false, 'bild' => '', 'weg' => 'standbild ' . $pfad,
                 'fehler' => '', 'fehler_ui' => '', 'code' => $code, 'dauer' => 0.0);
    if ($inhalt === false || $inhalt === '') {
        $aus['fehler'] = $fehler !== '' ? $fehler : ic_uebersetzt('TEST.E_KEINE_ANTWORT', array(), 'keine Antwort');
        $aus['fehler_ui'] = $fehler === 'Abruf gescheitert'
            ? ic_uebersetzt('TEST.E_ABRUF', array(), $fehler)
            : ($fehler !== '' ? $fehler : ic_uebersetzt('TEST.E_KEINE_ANTWORT', array(), 'keine Antwort'));
        return $aus;
    }
    if ($code !== 0 && $code !== 200) {
        $aus['fehler'] = 'HTTP ' . $code
                       . ($code === 401 ? ' - Benutzername oder Passwort stimmen nicht' : '');
        $aus['fehler_ui'] = $code === 401
            ? ic_uebersetzt('TEST.E_HTTP401', array(), $aus['fehler'])
            : ic_uebersetzt('TEST.E_HTTP', array($code), $aus['fehler']);
        return $aus;
    }
    if (strncmp($inhalt, "\xFF\xD8\xFF", 3) !== 0) {
        $aus['fehler'] = 'die Antwort ist kein JPEG (' . strlen($inhalt) . ' Byte)';
        $aus['fehler_ui'] = ic_uebersetzt('TEST.E_KEIN_JPEG', array(strlen($inhalt)), $aus['fehler']);
        return $aus;
    }
    $aus['ok'] = true;
    $aus['bild'] = $inhalt;
    return $aus;
}

/** Der bisherige Weg: einen Rahmen aus dem MJPEG-Strom lesen. */
function ic_strombild_holen(array $station, $zeitgrenze = 8)
{
    list($u, $pw) = ic_zugangsdaten($station);
    $url = 'http://' . $station['ip'] . '/mjpg/video.mjpg';
    $aus = array('ok' => false, 'bild' => '', 'weg' => 'strom /mjpg/video.mjpg',
                 'fehler' => '', 'fehler_ui' => '', 'code' => 0, 'dauer' => 0.0);
    $kopf = array('Accept: image/jpeg, multipart/x-mixed-replace, */*');
    if ($u !== '') {
        $kopf[] = 'Authorization: Basic ' . base64_encode($u . ':' . $pw);
    }
    // Zeitgrenze auf den Strom legen, BEVOR gelesen wird: ohne sie wartet
    // fread beliebig lange, wenn die Tuerstation die Verbindung offen haelt,
    // aber nichts mehr schickt. In timelapse.php fehlte genau das bis 2.1.13.
    /* BERICHTIGT 2.2.13 (C5): 'follow_location' => 0. Der Stream-Wrapper
     * folgte bis 2.2.12 einer Umleitung und schickte die Kopfzeile
     * Authorization mit - gemessen mit einer Station, die per 302 auf einen
     * fremden Rechner zeigte: dort kamen die Zugangsdaten der Station an. Eine
     * Intercom leitet nicht um; eine Umleitung ist hier ein Fehler. */
    $ctx = stream_context_create(array('http' => array(
        'method' => 'GET',
        'timeout' => $zeitgrenze,
        'ignore_errors' => true,
        'follow_location' => 0,
        'header' => implode("\r\n", $kopf),
    )));
    $f = @fopen($url, 'r', false, $ctx);
    if (!$f) {
        $aus['fehler'] = 'die Station war nicht erreichbar';
        $aus['fehler_ui'] = ic_uebersetzt('TEST.E_NICHT_ERREICHBAR', array(), $aus['fehler']);
        return $aus;
    }
    // C7: die Kopfzeilen ueber stream_get_meta_data(), nicht ueber die
    // lokale Wrapper-Variable (PHP 8.5).
    $aus['code'] = ic_status_aus_kopf(ic_strom_kopfzeilen($f));
    if ($aus['code'] === 401) {
        fclose($f);
        $aus['fehler'] = 'HTTP 401 - Benutzername oder Passwort stimmen nicht';
        $aus['fehler_ui'] = ic_uebersetzt('TEST.E_HTTP401', array(), $aus['fehler']);
        return $aus;
    }
    if ($aus['code'] >= 300 && $aus['code'] < 400) {
        fclose($f);
        $aus['fehler'] = 'HTTP ' . $aus['code'] . ' - die Station leitet um; einer Umleitung '
                       . 'folgt das Plugin nicht';
        $aus['fehler_ui'] = ic_uebersetzt('TEST.E_UMLEITUNG', array($aus['code']), $aus['fehler']);
        return $aus;
    }
    stream_set_timeout($f, $zeitgrenze);
    /* WAECHTER gegen die Endlosschleife.
     *
     * Bis 1.5.0 stand hier eine Schleife ohne jede Abbruchbedingung. Sie hat
     * eine harte Obergrenze, prueft auf Zeitablauf und Dateiende - und bricht
     * ab, sobald ein vollstaendiges JPEG im Puffer steht.
     */
    $r = '';
    $guard = 0;
    while ($guard++ < 4000) {
        $teil = fread($f, 4096);
        if ($teil === false || $teil === '') {
            $meta = stream_get_meta_data($f);
            if (!empty($meta['timed_out']) || feof($f)) { break; }
            continue;
        }
        $r .= $teil;
        if (strlen($r) > 2000 && strpos($r, "\xFF\xD8\xFF") !== false
            && strpos($r, "\xFF\xD9", 3) !== false) {
            break;
        }
        if (strlen($r) > 4194304) { break; }
    }
    fclose($f);
    list($bild, $fehler, $fehler_ui) = ic_jpeg_schneiden($r);
    if ($bild === false) {
        $aus['fehler'] = $fehler . ' (' . strlen($r) . ' Byte gelesen)';
        $aus['fehler_ui'] = ic_uebersetzt('TEST.E_GELESEN', array($fehler_ui, strlen($r)),
                                          $aus['fehler']);
        return $aus;
    }
    $aus['ok'] = true;
    $aus['bild'] = $bild;
    return $aus;
}

/* ==================================================================
 * MQTT ueber das LoxBerry-Gateway (UDP)
 * ================================================================== */

/**
 * Das Themen-Praefix - aus dem ORDNERNAMEN, nicht fest.
 *
 * Bis 2.1.13 stand ueberall woertlich "intercom". Bei einer Zweitinstallation
 * (intercom_01) haetten beide Installationen auf dasselbe Thema gesendet, und
 * im Broker haette abwechselnd die eine und die andere Tuerstation gestanden.
 */
function ic_mqtt_praefix()
{
    $cfg = ic_config();
    $p = isset($cfg['mqtt_praefix']) ? trim((string) $cfg['mqtt_praefix']) : '';
    if ($p === '') { $p = ic_plugin_ordner(); }
    return ic_mqtt_thema($p);
}

/** Den UDP-Eingangsport des MQTT-Gateways ermitteln. */
function ic_mqtt_udpport()
{
    static $port = null;
    if ($port !== null) { return $port; }
    $port = 0;
    if (function_exists('mqtt_connectiondetails')) {
        $creds = mqtt_connectiondetails();
        if (is_array($creds) && !empty($creds['udpinport'])) {
            $port = (int) $creds['udpinport'];
        }
    }
    if (!$port) {
        $gen = @json_decode((string) @file_get_contents(
            ic_paths()['home'] . '/config/system/general.json'), true);
        // is_array() vor dem verschachtelten Zugriff: waere der Wert eine
        // Zeichenkette mit Inhalt, verrechnete PHP den Schluessel zu
        // Position 0, isset() waere wahr, und der Port ergaebe sich aus
        // dem ersten Buchstaben.
        foreach (array(array('Mqtt', 'Udpinport'), array('mqtt', 'udpinport')) as $paar) {
            list($a, $b) = $paar;
            if (isset($gen[$a]) && is_array($gen[$a]) && isset($gen[$a][$b])) {
                $port = (int) $gen[$a][$b];
                if ($port) { break; }
            }
        }
    }
    if ($port < 1 || $port > 65535) { $port = 0; }
    return $port;
}

/**
 * Steht das MQTT-Gateway auf Autostart?
 *
 * Der Schluessel heisst Gatewayautostart. Ein "Mqtt.Autostart" gibt es nicht -
 * wer danach fragt, warnt immer, und das ist im Bestand schon fuenfmal
 * passiert. Rueckgabe: true, false oder null (general.json nicht lesbar oder ohne Mqtt).
 */
function ic_mqtt_autostart()
{
    $gen = @json_decode((string) @file_get_contents(
        ic_paths()['home'] . '/config/system/general.json'), true);
    foreach (array(array('Mqtt', 'Gatewayautostart'),
                   array('mqtt', 'gatewayautostart')) as $paar) {
        list($a, $b) = $paar;
        if (isset($gen[$a]) && is_array($gen[$a])) {
            return gesund_autostart(isset($gen[$a][$b]) ? $gen[$a][$b] : null);
        }
    }
    return null;
}

/** Ein Thema fuer das MQTT-Gateway saeubern. */
function ic_mqtt_thema($thema)
{
    // Das Gateway trennt die UDP-Zeile an Leerzeichen: Verb, Thema, Rest.
    // Ein Leerzeichen IM Thema verschiebt alles dahinter. # und + sind im
    // MQTT-Thema Platzhalter und dort unzulaessig - der Ausloesername
    // kommt aber aus der Adresse und ist damit fremdbestimmt.
    $t = preg_replace('#[^A-Za-z0-9_/\-]#', '_', (string) $thema);
    return trim(preg_replace('#/+#', '/', $t), '/');
}

/**
 * Der Name, unter dem das MQTT-Gateway einen virtuellen Eingang anlegt.
 *
 * NEU 04.09.2026 (2.2.6). Das Gateway ersetzt im Themennamen "/" durch "_"
 * (Regeln/07). Bis 2.2.5 baute die Importvorlage ihre Titel dagegen aus dem
 * ROHEN Praefix: bei einem Praefix "haus/tuer" hiess der Eingang in der
 * Vorlage "haus/tuer_ok", das Gateway legte aber "haus_tuer_ok" an. Der
 * importierte Eingang bekam nie einen Wert, und daneben entstand beim ersten
 * Empfang ein zweiter. ic_mqtt_thema() laesst den Schraegstrich absichtlich
 * stehen - ein mehrstufiges Thema ist zulaessig -, also gehoert die
 * Umsetzung hierher, an EINE Stelle fuer Vorlage und Baustein-Liste.
 */
function ic_gatewayname($thema)
{
    return str_replace('/', '_', ic_mqtt_thema($thema));
}

/**
 * Die Fassung des LoxBerry-MQTT-Gateways - 0 heisst "nicht feststellbar".
 *
 * UMGEZOGEN 04.09.2026 (2.2.6) aus index.php in die Bibliothek: die
 * Selbstpruefung braucht sie, und bis 2.2.5 suchte diese Funktion ihren
 * Pfad ueber getenv('LBHOMEDIR') allein, waehrend ic_paths() eine
 * Kandidatenliste fuehrt. War die Umgebungsvariable im Webkontext nicht
 * gesetzt, lasen Autostart- und Portpruefung die general.json weiterhin,
 * die Fassungspruefung aber nicht - zwei Wahrheiten ueber denselben Pfad.
 */
function ic_gateway_fassung()
{
    $home = ic_paths()['home'];
    if ($home === '' || !@is_dir($home)) { return 0; }
    $d = @json_decode((string) @file_get_contents(
        $home . '/config/system/general.json'), true);
    if (!is_array($d)) { return 0; }
    foreach (array('Mqtt', 'mqtt') as $ab) {
        if (!isset($d[$ab]) || !is_array($d[$ab])) { continue; }
        foreach (array('Gatewayversion', 'gatewayversion') as $sl) {
            if (isset($d[$ab][$sl]) && (string) $d[$ab][$sl] !== '') {
                return (int) $d[$ab][$sl];
            }
        }
    }
    return 0;
}

/** Eine Nutzlast fuer das MQTT-Gateway saeubern. */
function ic_mqtt_nutzlast($wert)
{
    // Zeilenumbrueche muessen weg: das Gateway liest zeilenweise. Ein
    // Umbruch mitten in der Nutzlast macht aus einer Nachricht zwei - die
    // zweite beginnt nicht mit dem Verb und wird verworfen.
    $w = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', (string) $wert);
    return trim(preg_replace('/ {2,}/', ' ', $w));
}

/**
 * Eine Nachricht ueber das LoxBerry-MQTT-Gateway senden.
 *
 * Ohne die Bibliothek Bluerhinos\phpMQTT. Die ist seit Jahren
 * unveraendert, bringt einen eigenen TCP-Verbindungsaufbau samt
 * Anmeldung mit und war bis 1.5.0 der einzige Weg - faellt sie unter
 * PHP 8 aus, meldet das Plugin nichts mehr. Das Gateway gehoert seit
 * LoxBerry 3 zum System und nimmt Zeilen der Form "retain <Thema> <Wert>"
 * auf einem UDP-Port entgegen. Ein Paket, keine Verbindung, keine fremde
 * Bibliothek - und nichts, was den Aufruf aufhalten kann.
 *
 * Uebergeben wird nur der Teil HINTER dem Praefix ('' fuer das Sammelthema).
 */
function ic_mqtt_senden($unterthema, $wert, $retain = null)
{
    /* BERICHTIGT 04.09.2026 (2.2.6): die Vorgabe ist nicht mehr "immer
     * retained", sondern "was die Themenliste sagt". Wer es ausdruecklich
     * anders will, uebergibt true oder false. */
    if ($retain === null) { $retain = ic_mqtt_retain($unterthema); }
    $port = ic_mqtt_udpport();
    if (!$port) {
        ic_log_gebremst('mqtt_port', 'MQTT: in der general.json steht kein UDP-Eingangsport '
            . 'des Gateways - es wird nichts veroeffentlicht.');
        return false;
    }
    /* BERICHTIGT 2.2.23 (Pruefbericht, eigener Fund 8; Entscheidung Zusatz): stream_socket_client statt
     * socket_create (ic_udp_senden()). Bis 2.2.22 sendete Intercom ohne die PHP-Erweiterung sockets still nichts. */
    $thema = ic_mqtt_praefix();
    ic_praefix_haus_melden(ic_config());   // 2.2.41: Praefix im gemeinsamen Bereich? melden, nicht anhalten
    $unterthema = ic_mqtt_thema($unterthema);
    if ($unterthema !== '') { $thema .= '/' . $unterthema; }
    $msg = ($retain ? 'retain ' : 'publish ') . $thema . ' ' . ic_mqtt_nutzlast($wert);
    $ok = ic_udp_senden($msg, $port);
    if (!$ok) {
        ic_log_gebremst('mqtt_senden', 'MQTT: das Senden an 127.0.0.1:' . $port
            . ' ist gescheitert.');
    }
    return $ok;
}

/**
 * Der Herzschlag.
 *
 * Ohne ihn ist ein totes Plugin nicht von einem ruhigen zu unterscheiden:
 * ein virtueller Eingang behaelt seinen letzten Wert, und in der App sieht
 * dann alles normal aus. Gesendet wird die Loxone-Zeit des letzten Abrufs
 * (Sekunden seit 01.01.2009) - damit laesst sich in Loxone unmittelbar ein
 * Alter rechnen.
 */
function ic_mqtt_herzschlag()
{
    /* Das Lebenszeichen nach Hausschema (Regeln/07): status/ok sagt, ob der
     * letzte Kontakt zur Tuerstation geklappt hat, status/ts wann der Lauf
     * war, status/zaehler laeuft 0..999 um.
     *
     * BERICHTIGT 2.2.13 (M7, M3): der Laufmerker wird IMMER geschrieben, nur das
     * Senden haengt an ic_mqtt_an(); status/ok kommt aus dem letzten
     * Stationskontakt (ic_stationskontakt_ok()). <praefix>/ok bleibt (ueberholt). */
    $zk = ic_merker_lesen('mqttzaehler');
    $zaehler = ($zk === null || !is_numeric($zk['text']))
             ? 0 : (((int) $zk['text']) + 1) % 1000;
    ic_merker_setzen('mqttzaehler', (string) $zaehler);
    if (!ic_mqtt_an()) { return false; }

    ic_mqtt_senden('status/ok', ic_stationskontakt_ok() ? '1' : '0');
    ic_mqtt_senden('status/ts', (string) (time() - 1230768000));
    ic_mqtt_senden('status/zaehler', (string) $zaehler);
    ic_mqtt_senden('ok', (string) (time() - 1230768000));

    /* Die Archivzahl kostet vier Verzeichnisdurchlaeufe - hoechstens alle fuenfzehn Minuten.
     * NEU 2.2.23 (-1-Regel, E9): im selben Takt ai_count = -1 (retained), solange die Objekterkennung aus ist
     * (oder ohne Adresse). Bis 2.2.22 kam dann gar nichts, und Loxone zeigte "0 Objekte". */
    $mk = ic_merker_lesen('bilderzahl');
    if ($mk === null || (time() - $mk['zeit']) >= 900) {
        $z = ic_archiv_zahlen();
        ic_mqtt_senden('bilder', (string) $z['bilder']);
        ic_merker_setzen('bilderzahl', (string) $z['bilder']);
        if (!ic_ki_an()) {
            ic_mqtt_senden('ai_count', '-1');
        }
    }
    return true;
}

/**
 * Ist MQTT eingeschaltet?
 *
 * An EINER Stelle beantwortet. Bis hierher stand an vier Stellen
 * mqtt_enable === '1' und an drei !empty(...) - zwei Pruefungen auf denselben
 * Schalter laufen auseinander, sobald ein anderer Wert darin steht: dann
 * saendet der Herzschlag, waehrend die Bildmeldungen ausbleiben, und die
 * Selbstpruefung meldet MQTT als eingeschaltet.
 */
function ic_mqtt_an()
{
    /* NEU 2.2.23 (E6, stehende Entscheidung Gruppe 2/3): fehlt der Schluessel, gilt die Vorgabe - ab Werk AN fuer
     * Neuinstallationen. Bestehende Anlagen bekommen beim Update "0" eingetragen (postupgrade.sh), wenn der
     * Schluessel fehlt; sie bleiben so aus, wie sie waren. */
    $cfg = ic_config();
    $w = isset($cfg['mqtt_enable']) ? (string) $cfg['mqtt_enable'] : (string) ic_vorgabe('mqtt_enable', '0');
    return ($w === '1' || $w === 'on' || $w === 'true');
}

/** Alle Themen, die dieses Plugin veroeffentlicht - EINE Quelle. */
function ic_mqtt_themen($p = null)
{
    /* Seit 2.2.13 mit wahlweise anderem Praefix (M2). Drittes Feld: retained? (Regeln/07; der Sender liest die
     * Klasse aus DIESER Liste, ic_mqtt_retain()). Seit 2.2.23 dazu status/befehle und die Quittungen der
     * Befehlsbruecke (beide nie retained, nicht nach Loxone) - die Namenstabelle ic_mqtt_namen() baut darauf. */
    if ($p === null) { $p = ic_mqtt_praefix(); }
    return array(
        array($p,                     'MQTT.T_BILD',      false),
        array($p . '/video',          'MQTT.T_VIDEO',     false),
        array($p . '/trigger/NAME',   'MQTT.T_TRIGGER',   false),
        array($p . '/ai',             'MQTT.T_AI',        false),
        array($p . '/ai_count',       'MQTT.T_AI_COUNT',  true),
        array($p . '/timelapse',      'MQTT.T_TIMELAPSE', false),
        // NEU 2.2.13 (M4): eine misslungene Aufnahme an der Klingel, fluechtig.
        array($p . '/fehler',         'MQTT.T_FEHLER',    false),
        array($p . '/bilder',         'MQTT.T_BILDER',    true),
        array($p . '/status/ok',      'MQTT.T_ST_OK',     false),
        array($p . '/status/ts',      'MQTT.T_ST_TS',     false),
        array($p . '/status/zaehler', 'MQTT.T_ST_ZAEHLER', false),
        array($p . '/ok',             'MQTT.T_OK',        false),
        // NEU 2.2.23: von der Befehlsbruecke (bin/befehlsbruecke.php).
        array($p . '/status/befehle', 'MQTT.T_ST_BEFEHLE', false),
        array($p . '/befehl/NR/BEFEHL/quittung', 'MQTT.T_QUITTUNG', false),
    );
}

/**
 * Wird dieses Unterthema retained gesendet? - aus der Themenliste, nicht
 * aus einem zweiten Verzeichnis. Ein unbekanntes Unterthema geht NICHT
 * retained hinaus; das ist die vorsichtigere der beiden Antworten.
 */
function ic_mqtt_retain($unterthema)
{
    $p = ic_mqtt_praefix();
    $voll = $unterthema === '' ? $p : $p . '/' . ic_mqtt_thema($unterthema);
    foreach (ic_mqtt_themen() as $t) {
        if ($t[0] === $voll) { return (bool) $t[2]; }
        /* trigger/NAME steht in der Liste als Muster. */
        if (substr($t[0], -5) === '/NAME'
            && strpos($voll, substr($t[0], 0, -4)) === 0) {
            return (bool) $t[2];
        }
    }
    return false;
}

/**
 * Hat der letzte Kontakt zur Tuerstation geklappt? (NEU 2.2.13, M3)
 *
 * Quelle ist der Merker, den ic_bild_holen() bei JEDEM Abruf setzt (Klingel,
 * Aufnahme im Takt, Zeitraffer, Pruefung mit Netz) und seit 2.2.15 auch die
 * Stationsprobe im Minutentakt (ic_stationsprobe_lauf(), Intercom-a2).
 *
 * BERICHTIGT 2.2.15 (Intercom-a2): bis 2.2.14 zaehlte ohne Aufnahme im Takt
 * allein der letzte Kontakt, GLEICH WIE ALT - eine Station, die nach dem
 * letzten Klingeln ausfiel, stand in Loxone tagelang auf status/ok 1. Jetzt
 * ist der Takt die Probe (eine Minute): aelter als drei Takte heisst 0.
 */
function ic_stationskontakt_ok()
{
    $mk = ic_merker_lesen('stationskontakt');
    if ($mk === null || trim((string) $mk['text']) !== '1') { return false; }
    return (time() - (int) $mk['zeit']) <= 3 * 60;
}

/**
 * Eine Zeile an den UDP-Eingang des Gateways, mit VOLLEM Thema (NEU 2.2.13).
 *
 * Fuer das Abraeumen unter einem anderen als dem eingestellten Praefix (M1,
 * M2). Eine leere Nutzlast mit "retain" loescht beim Broker den behaltenen
 * Wert. Rueckgabe: ging das Paket hinaus? Ob der Broker es bekam, sagt UDP
 * nicht.
 */
function ic_mqtt_roh_senden($verb, $thema, $wert)
{
    // Seit 2.2.23 ueber ic_udp_senden() (stream_socket_client) statt socket_create.
    $port = ic_mqtt_udpport();
    if (!$port) { return false; }
    $thema = ic_mqtt_thema($thema);
    if ($thema === '' || !in_array($verb, array('retain', 'publish'), true)) { return false; }
    $w = ic_mqtt_nutzlast($wert);
    $msg = $verb . ' ' . $thema . ($w !== '' ? ' ' . $w : '');
    return ic_udp_senden($msg, $port);
}

/**
 * Die heute behaltenen Themen unter einem Praefix abraeumen (NEU 2.2.13, M2).
 *
 * Beim Praefixwechsel und beim Abschalten: unter dem ALTEN Praefix stuenden
 * sonst bilder und ai_count fuer immer im Broker, und Gateway V1 lieferte
 * nach einem Wechsel zwei Bildzaehler. Dreimal gesendet, weil UDP verliert.
 * Rueckgabe array(gesendet, versucht, themen).
 */
function ic_mqtt_behaltene_abraeumen($praefix, $mal = 3)
{
    $themen = array();
    foreach (ic_mqtt_themen(ic_mqtt_thema($praefix)) as $t) {
        if ($t[2] && substr($t[0], -5) !== '/NAME') { $themen[] = $t[0]; }
    }
    $ok = 0;
    $versucht = 0;
    for ($i = 0; $i < $mal; $i++) {
        foreach ($themen as $t) {
            $versucht++;
            if (ic_mqtt_roh_senden('retain', $t, '')) { $ok++; }
        }
    }
    return array($ok, $versucht, $themen);
}

/* ------------------------------------------------------------------
 * Altlast bis 2.2.5 abraeumen (NEU 2.2.13, M1)
 * ------------------------------------------------------------------
 *
 * Bis 2.2.5 ging jedes Thema RETAINED hinaus (ic_mqtt_senden() hatte
 * retain=true als Vorgabe). Seit 2.2.6 gehen das Klingelthema, trigger/<name>,
 * video, ai, timelapse und ok fluechtig - ein fluechtiges publish ueberschreibt
 * den behaltenen Wert aber nicht. Auf jeder Anlage, die von 2.2.5 oder frueher
 * kommt, steht er deshalb bis heute im Broker; bei abgeschaltetem offenem Bild
 * sogar mit bild.php?token=<Zugriffstoken> (mqtt-Pruefer, Befund 1).
 *
 * Abgeraeumt wird mit leerem retain, und zwar mehrfach ueber den ersten Tag
 * verteilt (UDP verliert 17 bis 70 %): sechs Runden, die erste sofort, dann
 * nach 15 min, 1 h, 4 h, 12 h und 24 h. Eine Runde zaehlt nur, wenn JEDES
 * sendto hinausging; danach nie wieder. Nicht abgeraeumt werden bilder und
 * ai_count - die sind heute behalten und werden weiter gebraucht.
 *
 * Der Merker liegt NEBEN dem Datenordner (purge_installation raeumt den
 * Ordner bei jedem Upgrade ab); die Deinstallation entfernt ihn.
 */
function ic_mqtt_altlast_datei()
{
    $p = ic_paths();
    return dirname($p['datadir']) . '/' . basename($p['datadir']) . '.mqtt_altlast.json';
}

/** Die Themen der Altlast: je Praefix sechs Staemme und die bekannten Ausloeser. */
function ic_mqtt_altlast_themen()
{
    $praefixe = array_values(array_unique(array_filter(array(
        ic_mqtt_praefix(), ic_mqtt_thema(ic_plugin_ordner())))));
    /* Ausloeser: die drei, die Oberflaeche und Vorlage nennen, dazu jeder, der
     * im Namen eines Archivbilds steht (<datum>-<zeit>-[<station>-]<name>-intercom.jpg).
     * Ein Name, zu dem nie etwas behalten wurde, kostet ein leeres Paket. */
    $namen = array('klingel' => true, 'briefkasten' => true, 'test' => true);
    $o = ic_archivordner();
    foreach ((@glob($o['bild'] . '*.jpg') ?: array()) as $d) {
        if (count($namen) >= 100) { break; }
        if (!preg_match('/^\d{4}_\d{2}_\d{2}-\d{2}_\d{2}_\d{2}-(.+)-intercom(?:-\d+)?\.jpg$/',
                        basename($d), $m)) {
            continue;
        }
        $teile = explode('-', $m[1]);
        for ($i = 0; $i < count($teile); $i++) {
            $n = implode('-', array_slice($teile, $i));
            if ($n !== 'intervall' && preg_match('/^[A-Za-z0-9_\-]{1,32}$/', $n)) {
                $namen[$n] = true;
            }
        }
    }
    $themen = array();
    foreach ($praefixe as $p) {
        foreach (array('', '/video', '/ai', '/timelapse', '/ok') as $s) { $themen[] = $p . $s; }
        foreach (array_keys($namen) as $n) { $themen[] = $p . '/trigger/' . $n; }
    }
    return $themen;
}

/** Eine Runde, wenn sie faellig ist. Rueckgabe: '' (nichts zu tun) oder ein Wort. */
function ic_mqtt_altlast_lauf()
{
    if (!ic_mqtt_an()) { return ''; }
    $datei = ic_mqtt_altlast_datei();
    $st = @json_decode((string) @file_get_contents($datei), true);
    if (!is_array($st)) { $st = array(); }
    if (!empty($st['fertig'])) { return ''; }
    $abstaende = array(0, 900, 3600, 14400, 43200, 86400);
    $runden = isset($st['runden']) ? max(0, (int) $st['runden']) : 0;
    $erste = isset($st['erste']) ? (int) $st['erste'] : 0;
    if ($runden > 0 && $runden < count($abstaende) && time() < $erste + $abstaende[$runden]) {
        return '';
    }
    if ($runden < count($abstaende)) {
        $themen = ic_mqtt_altlast_themen();
        $ok = 0;
        foreach ($themen as $t) {
            if (ic_mqtt_roh_senden('retain', $t, '')) { $ok++; }
        }
        if ($ok !== count($themen)) {
            ic_log_gebremst('altlast', 'MQTT: die Altlast aus 2.2.5 und frueher liess sich nicht '
                . 'vollstaendig abraeumen (' . $ok . ' von ' . count($themen) . ' Paketen) - '
                . 'naechster Versuch im naechsten Takt.');
            return 'teil';
        }
        if ($runden === 0) { $st['erste'] = time(); }
        $runden++;
        $st['runden'] = $runden;
        $st['zuletzt'] = time();
        $st['themen'] = count($themen);
        if ($runden === 1) {
            ic_log('MQTT: die behaltenen Themen aus 2.2.5 und frueher werden abgeraeumt ('
                . count($themen) . ' Themen, Runde 1 von ' . count($abstaende) . ').');
        }
    }
    if ($runden >= count($abstaende)) {
        $st['fertig'] = time();
        ic_log('MQTT: die Altlast aus 2.2.5 und frueher ist abgeraeumt (' . $runden
            . ' Runden) - das geschieht nicht wieder.');
    }
    $js = json_encode($st);
    if ($js === false || !ic_datei_ersetzen($datei, $js, 0600)) {
        ic_log_gebremst('altlast_merker', 'MQTT: der Merker ' . $datei . ' liess sich nicht '
            . 'schreiben - das Abraeumen wird wiederholt.');
        return 'merker';
    }
    return 'runde';
}

/* ==================================================================
 * Protokoll
 *
 * Bis 1.6.0 hat die Oberflaeche eine Logdatei ANGEZEIGT, die niemand
 * geschrieben hat - der Reiter blieb dauerhaft leer, ohne dass irgendwo ein
 * Fehler sichtbar wurde.
 *
 * ACHTUNG: <home>/log/ liegt auf dem LoxBerry auf einer RAMDISK. Diese Datei
 * ueberlebt keinen Neustart, und eine unbegrenzt wachsende Datei frisst
 * Arbeitsspeicher - deshalb die Rotation.
 * ================================================================== */

function ic_logdatei()
{
    $p = ic_paths();
    return $p['log'] . '/' . $p['plugin'] . '.log';
}

function ic_log($text)
{
    $p = ic_paths();
    if (!@is_dir($p['log'])) { @mkdir($p['log'], 0775, true); }
    $datei = ic_logdatei();
    clearstatcache(true, $datei);
    if (@is_file($datei) && @filesize($datei) > 262144) {
        $rest = array_slice(@file($datei, FILE_IGNORE_NEW_LINES) ?: array(), -300);
        @file_put_contents($datei, implode("\n", $rest) . "\n");
    }
    return @file_put_contents($datei,
        '[' . date('Y-m-d H:i:s') . '] ' . $text . "\n", FILE_APPEND) !== false;
}

/**
 * Dieselbe Meldung hoechstens einmal je Zeitfenster.
 *
 * Die Tuerstation wird bei jedem Klingeln abgefragt. Ohne Bremse schriebe eine
 * Dauerstoerung - etwa eine ausgeschaltete Station - die Ramdisk voll.
 */
function ic_log_gebremst($schluessel, $text, $sekunden = 3600)
{
    /* BERICHTIGT 04.09.2026 (2.2.6), zwei Sachen an derselben Stelle:
     *
     * 1. Der Merker lag unter data/ und wurde damit auch von einem
     *    ABGEWIESENEN Aufruf des unangemeldeten Endpunkts angelegt -
     *    gemessen: eine Anfrage ohne Token hinterliess
     *    data/plugins/<ordner>/.meld_token_leer. Der unangemeldete
     *    Endpunkt darf nichts anlegen; die Protokollzeile selbst ist
     *    Pflicht, der Merker gehoert deshalb neben das Protokoll.
     * 2. Damit loest sich zugleich der zweite Fehler: log/ liegt auf der
     *    Ramdisk. Lag der Merker unter data/, ueberlebte er einen
     *    Neustart, das Protokoll nicht - bis zu eine Stunde lang
     *    schwieg die Bremse ueber eine laufende Stoerung, waehrend die
     *    Protokolldatei leer war.
     *
     * Und der Merker wird erst NACH ic_log() gesetzt: scheitert das
     * Schreiben ins Protokoll, ist die Meldung sonst trotzdem
     * verbraucht.
     */
    $f = ic_logordner() . '/.meld_' . preg_replace('/[^a-z0-9_]/i', '', $schluessel);
    $letzte = @is_file($f) ? (int) @file_get_contents($f) : 0;
    if (time() - $letzte >= $sekunden) {
        ic_log($text);
        @file_put_contents($f, (string) time());
    }
    return true;
}

/**
 * Ist eine Sperre gerade belegt? - ANSEHEN, nicht nehmen.
 *
 * NEU 04.09.2026 (2.2.6) fuer cleanup.php: die Bereinigung wartet kurz auf
 * den Zeitrafferlauf, statt sofort aufzugeben. Die Sperre wird dabei
 * geoeffnet, geprueft und sofort wieder freigegeben - genommen wird sie
 * nicht.
 */
function ic_sperre_belegt($name)
{
    $datei = ic_sperre_datei($name);
    if (!@is_file($datei)) { return false; }
    $fh = @fopen($datei, 'r');
    if ($fh === false) { return true; }   // im Zweifel belegt - fail closed
    $frei = @flock($fh, LOCK_EX | LOCK_NB);
    if ($frei) { @flock($fh, LOCK_UN); }
    @fclose($fh);
    return !$frei;
}

/**
 * Der Protokollordner - eine Quelle fuer Protokoll und Bremsmerker.
 */
function ic_logordner()
{
    $o = defined('LBPLOGDIR') && LBPLOGDIR !== '' ? LBPLOGDIR : ic_paths()['log'];
    if (!@is_dir($o)) { @mkdir($o, 0775, true); }
    return rtrim($o, '/');
}

/**
 * Die letzten N Zeilen einer Datei - RUECKWAERTS gelesen, nicht ganz.
 *
 * NEU 04.09.2026 (2.2.6). Bis 2.2.5 las die Oberflaeche mit
 * @file($datei) die ganze Datei in den Speicher und nahm davon die
 * letzten 200 Zeilen. Fuer <ordner>.log ist das durch die Kappung bei
 * 256 kB begrenzt - die Kandidatenliste nimmt aber auch die Altdatei
 * intercom22lox.log auf, und die kappt ic_log() nie (ic_logdatei()
 * bildet nur den neuen Namen). Nach einem Neustart, solange die neue
 * Datei noch fehlt, wurde also eine ungekappte Datei vollstaendig
 * gelesen.
 *
 * Gemessen im Haus an 12.000 Zeilen (610 kB), je 20 Durchlaeufe:
 * file()+array_reverse 0,37 ms und 2048 kB zusaetzlicher Speicher,
 * exec("tail") 2,17 ms, rueckwaerts mit fseek 0,05 ms und 0 kB.
 */
function ic_log_ende($datei, $zeilen = 200, $block = 8192)
{
    if (!@is_file($datei)) { return ''; }
    $fh = @fopen($datei, 'rb');
    if ($fh === false) { return ''; }
    @fseek($fh, 0, SEEK_END);
    $rest = (int) @ftell($fh);
    $puffer = '';
    $gefunden = 0;
    while ($rest > 0 && $gefunden <= $zeilen) {
        $lies = ($rest > $block) ? $block : $rest;
        $rest -= $lies;
        @fseek($fh, $rest, SEEK_SET);
        $stueck = (string) @fread($fh, $lies);
        $puffer = $stueck . $puffer;
        $gefunden = substr_count($puffer, "\n");
    }
    @fclose($fh);
    $z = explode("\n", $puffer);
    if (count($z) > $zeilen) { $z = array_slice($z, -$zeilen); }
    return implode("\n", $z);
}

/**
 * Taugt dieser Wert ueberhaupt fuer eine Konfigurationsdatei?
 *
 * NEU 04.09.2026 (2.2.6), Eingang der Wertpruefung beim Zurueckspielen.
 * Kein Feld, kein Objekt, kein Wahrheitswert, kein null, keine
 * Steuerzeichen, Laengengrenze. 'stationen' ist die einzige Ausnahme
 * und wird eigens geprueft.
 */
function ic_wert_taugt($w)
{
    if (is_array($w) || is_object($w) || is_bool($w) || is_null($w)) { return false; }
    $t = (string) $w;
    if (strlen($t) > 4096) { return false; }
    return preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $t) !== 1;
}

/**
 * Ist dieser Wert fuer DIESE Einstellung zulaessig?
 *
 * NEU 04.09.2026 (2.2.6). Bis 2.2.5 prueste ic_sicherung_lesen() nur den
 * SCHLUESSEL; jeder Wert ging durch. Gemessen ueber HTTP mit einer
 * hochgeladenen Datei: aus dem Aktionstoken wurde die Zahl 12345, aus
 * storage_path ein Feld, aus mqtt_praefix "haus\nEINGESCHLEUST=ja" -
 * ein Zeilenumbruch in einem Thema schleust eine zweite Zeile in jedes
 * UDP-Datagramm an das Gateway.
 *
 * Geprueft wird gegen dieselben Formen, die das Formular schreibt.
 */
function ic_wert_pruefen($schluessel, $wert)
{
    /* Stationen: ein Feld von Feldern mit bekannten Feldnamen - und seit
     * 2.2.13 (C8) mit DERSELBEN Pruefung wie das Formular: Adresse Pflicht und
     * nach dem Muster aus index.php, ms ganzzahlig 1 bis 10. Bis 2.2.12 lief
     * "127.0.0.1:47313/fang?x=" durch, und der Bildabruf schickte die
     * Zugangsdaten der Station an einen fremden Rechner (code-Pruefer, m6 d). */
    if ($schluessel === 'stationen') {
        return ic_stationen_mangel($wert) === array();
    }
    if (!ic_wert_taugt($wert)) { return false; }
    $t = (string) $wert;

    if ($schluessel === 'aktionstoken') {
        /* Weit gefasst und mit Laenge 0 - ein leeres Token in einer
         * Sicherung heisst "kein Token gesichert" und ist kein
         * unzulaessiger Wert. Zugelassen ist, was ohne Kodierung in eine
         * Adresse passt. */
        return preg_match('/^[A-Za-z0-9_.\-]{0,64}$/', $t) === 1;
    }
    if ($schluessel !== 'ms' && array_key_exists($schluessel, ic_zahlregeln())) {
        // Dieselbe Regel wie im Formular (C8/O2): ganze Zahl im Bereich.
        return ic_zahl_gueltig($schluessel, $t);
    }
    if ($schluessel === 'intercomip') {
        return $t === '' || ic_adresse_gueltig($t);
    }
    if ($schluessel === 'bildweg') {
        return in_array($t, array('strom', 'standbild', 'auto'), true);
    }
    if ($schluessel === 'timelapse_time') {
        return $t === '' || preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $t) === 1;
    }
    if (in_array($schluessel, array('timestamp_image', 'timestamp_video',
                                    'timelapse_enable', 'timelapse_video',
                                    'tv_enable', 'ai_enable',
                                    'klingel_signal', 'klingel_sprache', 'klingel_nur_erkannt'), true)) {
        return $t === '' || $t === 'on';
    }
    /* Klingel-1 (seit 2.2.15): Ordner, Token und Rufnummer der Nachbarlinien -
     * dieselbe Pruefung wie im Formular (ic_klingel_wert_gueltig()). */
    if (in_array($schluessel, ic_klingel_textschluessel(), true)) {
        return ic_klingel_wert_gueltig($schluessel, $t);
    }
    /* 2.2.23 (Gruppe 7): die beiden Haken der Befehle - wie das Formular sie schreibt, nur "0" oder "1". */
    if (in_array($schluessel, ic_befehle_haken(), true)) {
        return $t === '0' || $t === '1';
    }
    if (in_array($schluessel, array('bild_oeffentlich', 'mqtt_enable',
                                    'archiv_schutz'), true)) {
        return in_array($t, array('', '0', '1', 'on', 'true'), true);
    }
    if ($schluessel === 'mqtt_praefix') {
        /* Kein Schraegstrich am Rand, keine Rauten, keine Pluszeichen -
         * dieselbe Form, die das Formular seit 2.2.13 verlangt (O2). */
        return ic_praefix_gueltig($t);
    }
    /* Alles Uebrige ist ein einzeiliges Textfeld - ic_wert_taugt() hat es
     * bereits geprueft. */
    return true;
}

/* ------------------------------------------------------------------
 * EINE Pruefung fuer Formular und Zurueckspielen (NEU 2.2.13, C8/O2)
 * ------------------------------------------------------------------
 * Regeln/05: "Adressen werden an beiden Enden mit derselben Beurteilung
 * geprueft". Bis 2.2.12 stand das Adressmuster nur in index.php, und die
 * Zahlen wurden im Formular still gerundet, beim Zurueckspielen gar nicht
 * geprueft.
 */

/** Name oder IP-Adresse der Station, wahlweise mit Port - sonst nichts. */
function ic_adresse_gueltig($ip)
{
    return is_string($ip) && preg_match('/^[A-Za-z0-9.\-]+(:[0-9]{1,5})?\z/', $ip) === 1;
}

/** Das MQTT-Praefix: leer oder Stufen aus Buchstaben, Ziffern, _ und -. */
function ic_praefix_gueltig($t)
{
    return is_string($t)
        && ($t === '' || preg_match('#^[A-Za-z0-9_\-]+(/[A-Za-z0-9_\-]+)*\z#', $t) === 1);
}

/** Die Zahlenfelder: array(kleinster, groesster oder null). */
function ic_zahlregeln()
{
    return array(
        'cleanup_days'  => array(0, null),
        'cleanup_count' => array(0, null),
        'cleanup_mb'    => array(0, null),
        'intervall_min' => array(0, null),
        'tv_port'       => array(1, 65535),
        'ai_minconf'    => array(0, 100),
        'ms'            => array(1, 10),
    );
}

/** Der erlaubte Bereich als kurzer Text fuer eine Meldung. */
function ic_zahlbereich($schluessel)
{
    $r = ic_zahlregeln();
    if (!isset($r[$schluessel])) { return ''; }
    list($min, $max) = $r[$schluessel];
    return $max === null ? ('>= ' . $min) : ($min . '-' . $max);
}

/**
 * Ist das eine ganze Zahl im erlaubten Bereich? Leer heisst "nicht gesetzt"
 * und ist zulaessig - ausser bei ms. Was nicht passt, wird ABGEWIESEN, nicht
 * gerundet: bis 2.2.12 wurden aus -5 Tagen "keine Grenze" und aus 2.7 eine 2.
 */
function ic_zahl_gueltig($schluessel, $wert)
{
    $r = ic_zahlregeln();
    if (!isset($r[$schluessel])) { return false; }
    if (is_int($wert)) {
        $t = (string) $wert;
    } elseif (is_string($wert)) {
        $t = $wert;
    } else {
        return false;
    }
    if ($t === '') { return $schluessel !== 'ms'; }
    if (preg_match('/^[0-9]{1,9}\z/', $t) !== 1) { return false; }
    list($min, $max) = $r[$schluessel];
    $n = (int) $t;
    return $n >= $min && ($max === null || $n <= $max);
}

/**
 * Hoechstens so viele Stationen - beim Zurueckspielen (ic_stationen_mangel())
 * und im Formular (NEU, Intercom-n50; bis 2.2.17 nahm das Formular mehr an,
 * und erst das Zurueckspielen der eigenen Sicherung wies sie ab).
 */
function ic_stationen_hoechstens()
{
    return 50;
}

/**
 * Was stimmt an einer Stationsliste nicht? Rueckgabe: Liste von
 * array(Nummer der Station ab 1 oder 0 fuer die Liste, Feld). Leer = in Ordnung.
 */
function ic_stationen_mangel($wert)
{
    if (!is_array($wert) || count($wert) > ic_stationen_hoechstens()) { return array(array(0, 'stationen')); }
    $erlaubt = array('name', 'ip', 'user', 'pass', 'ms', 'standbild');
    $m = array();
    $nr = 0;
    foreach ($wert as $st) {
        $nr++;
        if (!is_array($st)) { $m[] = array($nr, 'stationen'); continue; }
        foreach ($st as $sk => $sw) {
            if (!in_array((string) $sk, $erlaubt, true)) { $m[] = array($nr, (string) $sk); continue; }
            if ((string) $sk === 'ms') {
                if (!ic_zahl_gueltig('ms', $sw)) { $m[] = array($nr, 'ms'); }
                continue;
            }
            if (!ic_wert_taugt($sw)) { $m[] = array($nr, (string) $sk); }
        }
        $ip = (isset($st['ip']) && is_string($st['ip'])) ? trim($st['ip']) : '';
        if (!ic_adresse_gueltig($ip)) { $m[] = array($nr, 'ip'); }
    }
    return $m;
}

/**
 * Einen Merker mit Zeitstempel setzen bzw. lesen.
 *
 * Damit beantwortet der Reiter Test "wann lief der Zeitraffer zuletzt?" und
 * "wann wurde zuletzt aufgeraeumt?" - Fragen, auf die es bis 2.1.13 keine
 * Antwort gab, weil beide Cron-Laeufe ihre Ausgabe nach /dev/null schrieben
 * und keiner von beiden je eine Protokollzeile hinterliess.
 */
function ic_merker_setzen($name, $text = '')
{
    $p = ic_paths();
    if (!@is_dir($p['datadir'])) { @mkdir($p['datadir'], 0775, true); }
    $f = $p['datadir'] . '/.merker_' . preg_replace('/[^a-z0-9_]/i', '', $name);
    return @file_put_contents($f, time() . "\t" . str_replace("\n", ' ', (string) $text)) !== false;
}

function ic_merker_lesen($name)
{
    $p = ic_paths();
    $f = $p['datadir'] . '/.merker_' . preg_replace('/[^a-z0-9_]/i', '', $name);
    if (!@is_file($f)) { return null; }
    $roh = (string) @file_get_contents($f);
    $teile = explode("\t", $roh, 2);
    return array('zeit' => (int) $teile[0],
                 'text' => isset($teile[1]) ? $teile[1] : '');
}

/* ==================================================================
 * Archiv
 * ================================================================== */

/** Die Ordner des Archivs - aus EINER Quelle, damit sie nicht auseinanderlaufen. */
function ic_archivordner()
{
    $l = ic_paths()['legacy'];
    return array(
        'bild'      => $l . 'img_archive/',
        'video'     => $l . 'video_archive/',
        'timelapse' => $l . 'timelapse/',
    );
}

/**
 * Was liegt im Archiv?
 *
 * Bis 2.1.13 zaehlte die Startseite mit glob('*') im Videoordner - und damit
 * die Vorschaubilder mit. Nachgebaut mit 25 Aufnahmen: angezeigt wurden
 * 50 Videos. Eine Zahl mit falschem Namen ist so schlecht wie eine falsche
 * Zahl, denn sie wird nach ihrem Namen weiterverwendet.
 */
function ic_archiv_zahlen()
{
    $o = ic_archivordner();
    $z = function ($muster) {
        $f = glob($muster);
        if (!is_array($f)) { return array(0, 0); }
        $b = 0;
        foreach ($f as $d) { $b += (int) @filesize($d); }
        return array(count($f), $b);
    };
    list($nb, $bb) = $z($o['bild'] . '*.jpg');
    list($nv, $bv) = $z($o['video'] . '*.avi');
    list($nt, $bt) = $z($o['timelapse'] . '*.jpg');
    list($nvv, $bvv) = $z($o['video'] . '*.jpg');
    return array(
        'bilder' => $nb, 'bilder_byte' => $bb,
        'videos' => $nv, 'videos_byte' => $bv + $bvv,
        'timelapse' => $nt, 'timelapse_byte' => $bt,
        'summe_byte' => $bb + $bv + $bvv + $bt,
    );
}

/**
 * Das juengste Bild im Bildarchiv - oder '' wenn keines da ist.
 *
 * NEU 2.2.9 fuer den dritten Rueckfall in bild.php. Verglichen wird der
 * Zeitstempel der Datei, nicht der Name: die Namen tragen zwar das Datum,
 * aber ein zurueckgespieltes Archiv oder eine umbenannte Datei wuerde eine
 * Namenssortierung in die Irre fuehren.
 */
function ic_archiv_neuestes_bild()
{
    $o = ic_archivordner();
    $f = @glob($o['bild'] . '*.jpg');
    if (!is_array($f) || !$f) { return ''; }
    $bestes = '';
    $zeit = -1;
    foreach ($f as $d) {
        $t = @filemtime($d);
        if ($t !== false && $t > $zeit) { $zeit = $t; $bestes = $d; }
    }
    return $bestes;
}

/** Freier Platz auf dem Medium, auf dem das Archiv liegt. */
function ic_platz()
{
    $l = rtrim(ic_paths()['legacy'], '/');
    if (!@is_dir($l)) { return array(0, 0); }
    $frei = @disk_free_space($l);
    $ganz = @disk_total_space($l);
    return array($frei === false ? 0 : (float) $frei,
                 $ganz === false ? 0 : (float) $ganz);
}

/** Eine Byte-Zahl lesbar machen. */
function ic_byte($b)
{
    $b = (float) $b;
    $e = array('B', 'kB', 'MB', 'GB', 'TB');
    $i = 0;
    while ($b >= 1024 && $i < count($e) - 1) { $b /= 1024; $i++; }
    return ($i === 0 ? (string) (int) $b : number_format($b, 1, ',', '.')) . ' ' . $e[$i];
}

/** Die drei Grenzen der Aufbewahrung stehen an genau EINER Stelle. */
function ic_aufbewahrung()
{
    $cfg = ic_config();
    $n = function ($w) { return is_numeric($w) ? max(0, (int) $w) : 0; };
    /* BERICHTIGT 04.09.2026 (2.2.6): der Ersatzwert kommt aus ic_vorgaben(),
     * nicht als 0 daneben. Vorher zeigte das Formular 90 Tage und diese
     * Funktion rechnete mit 0 - gemessen an einer frischen Anlage. */
    return array(
        'tage' => $n(isset($cfg['cleanup_days'])
                     ? $cfg['cleanup_days'] : ic_vorgabe('cleanup_days', 0)),
        'zahl' => $n(isset($cfg['cleanup_count'])
                     ? $cfg['cleanup_count'] : ic_vorgabe('cleanup_count', 0)),
        'mb'   => $n(isset($cfg['cleanup_mb'])
                     ? $cfg['cleanup_mb'] : ic_vorgabe('cleanup_mb', 0)),
    );
}

/* ==================================================================
 * Fremde Programme
 * ================================================================== */

/** Liegt ein Programm im Pfad? Die Antwort wird zwischengespeichert. */
function ic_programm($name)
{
    static $bekannt = array();
    if (array_key_exists($name, $bekannt)) { return $bekannt[$name]; }
    $bekannt[$name] = false;
    if (!preg_match('/^[a-z0-9_-]+$/i', $name)) { return false; }
    if (function_exists('shell_exec')) {
        $p = @shell_exec('command -v ' . escapeshellarg($name) . ' 2>/dev/null');
        $p = is_string($p) ? trim($p) : '';
        if ($p !== '') { $bekannt[$name] = $p; }
    }
    return $bekannt[$name];
}

/* ==================================================================
 * Adressen fuer Loxone und fuer den Anwender
 * ================================================================== */

/**
 * Der eigene Rechnername fuer Adressen, die AN DEN ANWENDER gehen.
 *
 * NICHT fuer Shell-Befehle verwenden - dafuer gibt es ic_eigene_basis().
 * $_SERVER['HTTP_HOST'] ist der Inhalt der Host-Kopfzeile und damit
 * vollstaendig vom Aufrufer bestimmt. Hier wird er wenigstens auf
 * unbedenkliche Zeichen beschraenkt.
 */
function ic_host()
{
    $h = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
    $h = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', $h);
    if ($h === '') {
        $h = gethostname() ?: 'loxberry';
    }
    return $h;
}

/**
 * Die Basisadresse fuer Aufrufe, die das Plugin an SICH SELBST richtet.
 *
 * Immer 127.0.0.1 - niemals HTTP_HOST. Genau darin lag bis 1.5.0 die
 * schwerste Luecke des Plugins: getvideo.php setzte HTTP_HOST unmaskiert
 * in eine Shell-Befehlszeile ein. Wer eine Anfrage mit einer selbst
 * gewaehlten Host-Kopfzeile schickte, brachte den LoxBerry dazu, jeden
 * beliebigen Befehl auszufuehren - ohne Anmeldung, aus dem gesamten Netz.
 */
function ic_eigene_basis()
{
    /* BERICHTIGT 2.2.13 (C6): mit dem Port des LoxBerry-Webservers. Bis 2.2.12
     * stand hier fest Port 80 - auf einer Anlage mit anderem Webport konnte
     * ffmpeg den Strom nicht lesen, und die Zeile "Endpunkt" im Reiter Test
     * wurde rot. Bei 80 ohne Port, wie bisher. */
    $port = ic_webport();
    return 'http://127.0.0.1' . ($port === 80 ? '' : ':' . $port) . '/plugins/' . ic_plugin_ordner();
}

/** Der Port des LoxBerry-Webservers: lbwebserverport(), sonst general.json. */
function ic_webport()
{
    $port = 0;
    if (function_exists('lbwebserverport')) {
        $port = (int) lbwebserverport();
    }
    if ($port < 1) {
        $gen = @json_decode((string) @file_get_contents(
            ic_paths()['home'] . '/config/system/general.json'), true);
        if (is_array($gen) && isset($gen['Webserver']) && is_array($gen['Webserver'])
            && isset($gen['Webserver']['Port'])) {
            $port = (int) $gen['Webserver']['Port'];
        }
    }
    return ($port >= 1 && $port <= 65535) ? $port : 80;
}

/**
 * Die Adressen, die in Loxone eingetragen werden - EINE Quelle.
 *
 * Aus dieser Liste speisen sich der Reiter "Einbindung in Loxone", die
 * Loxone-Vorlage und der Reiter Test. Bis 2.1.13 standen dieselben Adressen
 * an drei Stellen im Quelltext; wer eine aendert, aendert sonst zwei.
 */
function ic_adressen($host, $token, $trigger = 'klingel', $station = '')
{
    $b = 'http://' . $host . '/plugins/' . ic_plugin_ordner() . '/';
    $t = '?token=' . rawurlencode($token !== '' ? $token : 'TOKEN');
    $s = $station !== '' ? '&station=' . rawurlencode($station) : '';
    return array(
        'bild'      => $b . 'getpicture.php' . $t . $s,
        'bild_trig' => $b . 'getpicture.php' . $t . $s . '&trigger=' . rawurlencode($trigger),
        'video'     => $b . 'getvideo.php' . $t . $s . '&s=10',
        'strom'     => $b . 'mjpgproxy.php' . $t . $s,
        'letztes'   => $b . 'bild.php' . $t,
        'selftest'  => $b . 'getpicture.php' . $t . '&selftest=1',
    );
}

/* ==================================================================
 * Loxone-Vorlage (XML-Export fuer Loxone Config)
 *
 * Nachbau nach dem Hausmuster: Attributreihenfolge, CRLF als Zeilenende und
 * der Tabulator vor den Kindelementen entsprechen den Ausfuhren aus Loxone
 * Config. templateType 3 kennzeichnet einen virtuellen Ausgang, 2 einen
 * HTTP-Eingang.
 *
 * Loxone Config LEGT BEIM IMPORT NEU AN und ueberschreibt nichts - zweimal
 * importiert heisst doppelte Objekte. Dieser Satz steht auch im Reiter.
 * ================================================================== */

function ic_xml_virtual_out(array $kopf, array $cmds)
{
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualOut ';
    $o .= 'HintText="' . ic_x(isset($kopf['hint']) ? $kopf['hint'] : '') . '" ';
    $o .= 'Title="' . ic_x($kopf['title']) . '" ';
    $o .= 'Comment="' . ic_x(isset($kopf['comment']) ? $kopf['comment'] : '') . '" ';
    $o .= 'Address="' . ic_x(isset($kopf['address']) ? $kopf['address'] : '') . '" ';
    $o .= 'CmdInit="" ';
    $o .= 'CloseAfterSend="true" ';
    $o .= 'CmdSep=""';
    $o .= '>' . $crlf;
    $o .= "\t" . '<Info templateType="3" minVersion="17010727"/>' . $crlf;
    foreach ($cmds as $c) {
        $o .= "\t" . '<VirtualOutCmd ';
        $o .= 'Title="' . ic_x($c['title']) . '" ';
        $o .= 'Comment="' . ic_x(isset($c['comment']) ? $c['comment'] : '') . '" ';
        $o .= 'CmdOnMethod="' . ic_x(isset($c['method']) ? $c['method'] : 'GET') . '" ';
        $o .= 'CmdOn="' . ic_x(isset($c['on']) ? $c['on'] : '') . '" ';
        $o .= 'CmdOffMethod="' . ic_x(isset($c['method']) ? $c['method'] : 'GET') . '" ';
        $o .= 'CmdOff="' . ic_x(isset($c['off']) ? $c['off'] : '') . '" ';
        $o .= 'Analog="' . (!empty($c['analog']) ? 'true' : 'false') . '" ';
        $o .= 'Repeat="0" ';
        $o .= 'RepeatRate="0" ';
        $o .= 'HintText=""';
        $o .= '/>' . $crlf;
    }
    $o .= '</VirtualOut>' . $crlf;
    return $o;
}

/* ENTFERNT 2.2.23 (Pruefbericht, eigener Fund 7; E10): ic_xml_virtual_in() - der Hauskunstgriff
 * VirtualInHttp mit http://localhost und einer Woche Abholzeit fuer Gateway-Eingaenge. Gateway-Werte
 * sind einfache Virtuelle Eingaenge (Gedaechtnis "Gateway-Werte = Virtueller Eingang", Wiki
 * widget_mqtt, Regeln/07 R2_078); ihre Namen stehen in der Namenstabelle (ic_mqtt_namen()). */

/**
 * Eine erzeugte Vorlage ausliefern.
 *
 * Die Anfuehrungszeichen um den Dateinamen sind Pflicht: ohne sie bricht
 * jeder Name, der ein Leerzeichen enthaelt.
 */
function ic_vorlage_ausliefern($name, $inhalt)
{
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/x-download');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($inhalt));
    echo $inhalt;
}

/**
 * Die Vorlage der Steuerbefehle - ein virtueller Ausgang, ein Befehl je
 * Station und Aufgabe.
 */
function ic_vorlage_ausgang($host, $token)
{
    $st = ic_stationen();
    if (!$st) {
        $st = array(array('name' => 'Intercom', 'ip' => '', 'user' => '', 'pass' => '',
                          'ms' => 1, 'standbild' => ''));
    }
    $cmds = array();
    foreach ($st as $i => $s) {
        $nr = (string) ($i + 1);
        $a = ic_adressen($host, $token, 'klingel', $nr);
        $h = ic_adressen($host, $token, 'hand', $nr);
        /* Der Comment wird in Loxone Config zum ANZEIGENAMEN - eine
         * Beschriftung, kein Satz. Bis 2.2.5 standen hier 42 und 56
         * Zeichen; die Erklaerung steht jetzt im HintText der Wurzel. */
        /* Seit 2.2.13 (O8) aus der Sprachdatei, mit echten Umlauten; ohne
         * Sprachdatei (Selbsttest am Endpunkt) der deutsche Wortlaut.
         * Seit 2.2.22 (Welle Bild 18, E5) gilt das nur noch fuer den
         * Kommentar: der TITEL ist fest deutsch (ic_vorlage_titel()).
         * Dazu je Station der Befehl "Foto <Name> ohne Meldung" (E4):
         * dieselbe Aufnahme mit dem Ausloeser "hand" - gemeldet wird nur
         * bei den Ausloesern aus klingel_ausloeser (ab Werk "klingel"),
         * so sperrt Loxone die Klingel-Meldungen ohne Plugin-Eingriff. */
        $cmds[] = array(
            'title' => ic_vorlage_titel('foto', $s['name']),
            'comment' => ic_sprachwert('LOX.V_FOTO_KOMMENTAR', 'Foto ins Archiv'),
            'on' => $a['bild_trig'],
        );
        $cmds[] = array(
            'title' => ic_vorlage_titel('foto_ohne', $s['name']),
            'comment' => ic_sprachwert('LOX.V_FOTO_OHNE_KOMMENTAR', 'Foto ohne Meldung'),
            'on' => $h['bild_trig'],
        );
        $cmds[] = array(
            'title' => ic_vorlage_titel('video', $s['name']),
            'comment' => ic_sprachwert('LOX.V_VIDEO_KOMMENTAR', 'Video 10 s'),
            'on' => $a['video'],
        );
    }
    /* BERICHTIGT 04.09.2026 (2.2.6): eine vollstaendige http-Adresse, kein
     * Geraetepfad.
     *
     * Gemessen an der massgeblichen Ausfuhr aus Loxone Config vom 12.08.2026
     * (VO_Intercom2Loxberry - Foto_Test.xml, genau dieser Anwendungsfall):
     * Config schreibt dort
     *     Address="http://<host>/plugins/intercom/getpicture.php?token=..."
     * und dieselbe vollstaendige URL noch einmal als CmdOn. Ein Geraetepfad
     * /dev/tcp/<host>/80 schickt den Befehlstext roh ueber die Verbindung -
     * eine http-URL als CmdOn ist dort kein gueltiger Aufruf. Der
     * Importknopf legte damit Befehle an, die nichts ausloesen, waehrend die
     * von Hand nach Schritt 2 nachgebaute Fassung arbeitete. */
    $erste = $cmds ? $cmds[0]['on'] : ('http://' . $host . '/');
    return ic_xml_virtual_out(array(
        'title'   => 'Intercom (LoxBerry-Plugin)',
        'comment' => ic_sprachwert('LOX.V_KOMMENTAR',
                         'Erzeugt vom Plugin Intercom. Loxone Config legt beim Import NEU an.'),
        'address' => $erste,
        'hint'    => ic_sprachwert('LOX.V_HINWEIS',
                         'Adresse prüfen: der Miniserver muss den LoxBerry unter diesem '
                       . 'Namen erreichen. Foto holt ein Standbild und legt es ins Archiv; '
                       . 'Video nimmt 10 Sekunden auf - erlaubt sind 1 bis 300 über &s=, '
                       . 'ein Wert außerhalb wird abgewiesen.'),
    ), $cmds);
}

/* ENTFERNT 2.2.23 (eigener Fund 7, E10): ic_vorlage_eingang() samt Knopf "Vorlage der Rueckmeldungen" -
 * siehe ic_xml_virtual_in() oben. Die Ausgangsvorlage (HTTP, Token) bleibt fuer bestehende Anlagen. */

/* ==================================================================
 * Welle Bild 18 (2.2.22): Seite "Intercom" aus dem LoxBerry-Plugins
 * Musterprojekt und feste Befehlstitel
 * ================================================================== */

/**
 * Titel eines Steuerbefehls - fest deutsch (Sprachregel der Hausplugins,
 * 13.10.2026; Entwurf Welle 18 ic, E4/E5). Loxone Config ordnet einen
 * Befehl ueber seinen Titel zu; bis 2.2.21 kam "Foto" aus der Sprachdatei,
 * mit englischer Oberflaeche hiess derselbe Befehl "Photo <Name>", und ein
 * Neuimport legte ein zweites Objekt an. EINE Quelle fuer die Vorlage und
 * fuer die Baustein-Liste im Reiter.
 *   foto       Foto mit dem Ausloeser "klingel" - meldet je nach Plugin-
 *              Einstellung ueber SignalBot, Sprachsteuerung, eigene Ansage
 *   foto_ohne  Foto mit dem Ausloeser "hand" - meldet nichts (solange
 *              "hand" nicht in der Liste der Ausloeser steht)
 *   video      10 s Video
 */
function ic_vorlage_titel($art, $name)
{
    $name = (string) $name;
    if ($art === 'foto_ohne') { return 'Foto ' . $name . ' ohne Meldung'; }
    if ($art === 'video') { return 'Video ' . $name; }
    return 'Foto ' . $name;
}

/**
 * Ein Sprachwert UNMASKIERT mit Einsetzungen fuer die Baustein-Liste; fehlt
 * der Schluessel, kommt sein Name zurueck (die Pruefung des gerenderten
 * Reiters findet ihn dann). Die Werte der Liste tragen keine Auszeichnung;
 * index.php maskiert jede Zelle. Ohne Einsetzungen kommt der Wert wie er ist
 * (Tabellenzeilen tragen kein "%" ausser %s - geprueft im Bau).
 */
function ic_bs_text($schluessel, array $args = array())
{
    global $L;
    if (!is_array($L) || !isset($L[$schluessel]) || !is_string($L[$schluessel])) {
        return $schluessel;
    }
    if (!$args) { return $L[$schluessel]; }
    try {
        $t = @vsprintf($L[$schluessel], $args);
    } catch (\Throwable $e) {
        return $schluessel;
    }
    return is_string($t) ? $t : $schluessel;
}

/**
 * Die Seite "Intercom" des Reiters "Einbindung in Loxone" - Welle Bild 18
 * (2.2.22, Hausherr 11.10.2026: Vollausstattung, ein absoluter Laie soll das
 * Maximum leicht uebernehmen koennen; Entwurf Welle 18 ic, E1-E14 wie
 * empfohlen, 17.10.2026). 29 Zeilen wie im LoxBerry-Plugins Musterprojekt
 * (Musterprojekt/baustein_listen.txt, Abschnitt "Intercom"); bis 2.2.21
 * standen hier sieben feste Zeilen (LOX.B1_* - B7_*), deren Ausfallmeldung
 * direkt an einem Alter hing und deshalb nie einen Ausfall meldete.
 *
 * GERECHNET, nicht getippt: die Gateway-Namen (ic_gatewayname() des
 * MQTT-Praefixes, ab Werk "intercom_..."), das Abo und die Befehlstitel aus
 * dem Namen der ersten Station (wie ic_vorlage_ausgang(); ohne Station
 * "Intercom"). Beim Ordner "intercom" ohne eigenes Praefix ist jede Zeile
 * wortgleich mit der Liste des Musterprojekts.
 *
 * Rueckgabe: array('seite', 'bild', 'zeilen' => array(array(Nr, Typ, Name,
 * Parameter, Eingaenge), ...), 'schritte', 'hinweise') - alles Klartext,
 * index.php maskiert.
 */
function ic_bausteinliste()
{
    $p = ic_mqtt_praefix();
    $g = ic_gatewayname($p);
    $abo = $p . '/#';
    $st = ic_stationen();
    $mehrere = count($st) > 1;
    $n = ($st && isset($st[0]['name']) && (string) $st[0]['name'] !== '') ? (string) $st[0]['name'] : 'Intercom';
    /* Seit 2.2.23 (Gruppe 7, Entwurf Abschnitt 9): Befehle ueber MQTT am gemeinsamen Ausgang "LoxBerry
     * MQTT-Gateway", Titel "Intercom: ..." (ic_vorlage_titel_mqtt(); bei mehreren Stationen mit dem Namen der
     * ersten), Thema <praefix>/befehl/1/... (Station 1); Werte als einfache Virtuelle Eingaenge. */
    $foto = ic_vorlage_titel_mqtt('foto', $n, $mehrere);
    $foto_ohne = ic_vorlage_titel_mqtt('foto_ohne', $n, $mehrere);
    $video = ic_vorlage_titel_mqtt('video', $n, $mehrere);
    $t_foto = $p . '/befehl/1/foto';
    $t_ohne = $p . '/befehl/1/foto_ohne_meldung';
    $t_video = $p . '/befehl/1/video';
    $zeilen = array();
    foreach (array(
        ic_bs_text('LOX.Z01', array($g . '_status_ok')),
        ic_bs_text('LOX.Z02', array($g . '_status_zaehler')),
        ic_bs_text('LOX.Z03', array($g . '_bilder')),
        ic_bs_text('LOX.Z04', array($g . '_ai_count')),
        ic_bs_text('LOX.Z05', array($g . '_fehler')),
        ic_bs_text('LOX.Z06', array()),
        ic_bs_text('LOX.Z07', array()),
        ic_bs_text('LOX.Z08', array()),
        ic_bs_text('LOX.Z09', array()),
        ic_bs_text('LOX.Z10', array()),
        ic_bs_text('LOX.Z11', array()),
        ic_bs_text('LOX.Z12', array($abo)),
        ic_bs_text('LOX.Z13', array()),
        ic_bs_text('LOX.Z14', array()),
        ic_bs_text('LOX.Z15', array()),
        ic_bs_text('LOX.Z16', array()),
        ic_bs_text('LOX.Z17', array($foto, $t_foto)),
        ic_bs_text('LOX.Z18', array()),
        ic_bs_text('LOX.Z19', array()),
        ic_bs_text('LOX.Z20', array()),
        ic_bs_text('LOX.Z21', array()),
        ic_bs_text('LOX.Z22', array()),
        ic_bs_text('LOX.Z23', array($foto_ohne, $t_ohne)),
        ic_bs_text('LOX.Z24', array()),
        ic_bs_text('LOX.Z25', array()),
        ic_bs_text('LOX.Z26', array($video, $t_video)),
        ic_bs_text('LOX.Z27', array()),
        ic_bs_text('LOX.Z28', array()),
        ic_bs_text('LOX.Z29', array())
    ) as $i => $t) {
        $c = explode(' | ', $t, 4);
        $zeilen[] = array_merge(array($i + 1), array_pad($c, 4, ''));
    }
    return array(
        'seite' => 'Intercom',
        'bild' => 'einbindung_loxone.png',
        'zeilen' => $zeilen,
        'schritte' => array(
            ic_bs_text('LOX.BS_SCHRITT1', array(ic_bs_text('UI.REITER_EINSTELLUNGEN'), ic_bs_text('UI.REITER_TEST'), ic_bs_text('UI.K_PRUEFEN'))),
            ic_bs_text('LOX.BS_SCHRITT2', array(ic_bs_text('UI.REITER_MQTT'), ic_bs_text('UI.L_MQTT'), ic_bs_text('BEFEHL.L_EIN'), ic_bs_text('BEFEHL.L_MELDEN'), $abo, ic_bs_text('UI.REITER_LOXONE'), $g . '_status_ok')),
            ic_bs_text('LOX.BS_SCHRITT3', array(ic_bs_text('UI.REITER_LOXONE'))),
            ic_bs_text('LOX.BS_SCHRITT4', array(ic_bs_text('UI.REITER_LOXONE'), ic_bs_text('BEFEHL.K_VORLAGE'), $g . '_fehler')),
            ic_bs_text('LOX.BS_SCHRITT5', array()),
            ic_bs_text('LOX.BS_SCHRITT6', array()),
            ic_bs_text('LOX.BS_SCHRITT7', array($g . '_status_zaehler', ic_bs_text('COMMON.BACKUP')))
        ),
        'hinweise' => array(
            ic_bs_text('LOX.BS_H1', array(ic_bs_text('UI.REITER_EINSTELLUNGEN'), ic_bs_text('UI.H_KLINGEL'), ic_bs_text('UI.H_ANSAGE'), $foto, ic_bs_text('BEFEHL.L_MELDEN'), $foto_ohne)),
            ic_bs_text('LOX.BS_H2', array()),
            ic_bs_text('LOX.BS_H3', array()),
            ic_bs_text('LOX.BS_H4', array(ic_bs_text('UI.REITER_EINSTELLUNGEN'), $foto_ohne)),
            ic_bs_text('LOX.BS_H5', array()),
            ic_bs_text('LOX.BS_H6', array()),
            ic_bs_text('LOX.BS_H7', array($p, $g . '_status_ok')),
            ic_bs_text('LOX.BS_H8', array(ic_bs_text('LOX.TOKEN_NEU'))),
            ic_bs_text('LOX.BS_H9', array($g . '_status_ts', $g . '_ok'))
        ),
    );
}

/* ==================================================================
 * Selbstpruefung - EINE Quelle fuer den Reiter Test und fuer ?selftest=1
 *
 * Vier Regeln, an denen andere Plugins teuer gescheitert sind:
 *
 *   1. Jede Zeile, die ueber eine MENGE urteilt, prueft zuerst, ob die Menge
 *      leer ist. "Alle 0 von 0 in Ordnung" ist kein Haken.
 *   2. Eine Zusammenfassung darf nicht besser aussehen als ihr schlechtester
 *      Punkt. Ein Hinweis ist fuer "geht mich nichts an" da, nicht fuer
 *      "ich weiss es nicht" - dafuer gibt es 'unklar'.
 *   3. Die Ursache steht VOR der Wirkung: ob die Station antwortet, steht vor
 *      der Frage, ob Bilder da sind.
 *   4. Was das Netz befragt, laeuft NICHT bei jedem Seitenaufbau, sondern nur
 *      auf Knopfdruck.
 *
 * Eine Zeile traegt Schluessel, keine fertigen Saetze: 'frage' und 'antwort'
 * sind Sprachschluessel, wenn sie mit TEST. beginnen, sonst Klartext (Pfade,
 * Fehlermeldungen des Geraets). 'fargs'/'aargs' sind die Einsetzungen.
 * ================================================================== */

function ic_pz($lage, $frage, $antwort, $rat = '', $fargs = array(), $aargs = array())
{
    return array('lage' => $lage, 'frage' => $frage, 'antwort' => $antwort,
                 'rat' => $rat, 'fargs' => $fargs, 'aargs' => $aargs);
}

/**
 * Die Selbstpruefung.
 *
 * $mit_netz = false laesst alles weg, was hinausgeht - das ist der Zustand
 * beim gewoehnlichen Aufruf der Seite.
 */
function ic_selbsttest($mit_netz = false, $am_endpunkt = false)
{
    /* $am_endpunkt (NEU 2.2.13, C9): der Selbsttest des Endpunkts. Dort misst
     * nie jemand das Netz - die beiden Netzzeilen sind dort ein Hinweis, kein
     * "unklar". Bis 2.2.12 war "bestanden" am Endpunkt auf jeder Anlage
     * dauerhaft false (code-Pruefer, Befund 5). */
    $cfg = ic_config();
    $z = array();

    /* -------- 2.2.41: faellt das Themen-Praefix auf einen gemeinsamen Bereich unter haus/ (Regeln/07)? -------- */
    $ic_hb = ic_pruef_praefix_haus($cfg);
    $z[] = ic_pz($ic_hb[0] === 1 ? 'ok' : ($ic_hb[0] === 0 ? 'fehl' : 'hinweis'),
                 ic_sicherung_t('HAUSBEREICH.F_TEST'), $ic_hb[1]);

    /* -------- Ist die Konfiguration heil? (NEU 2.2.13, O6) -------- */
    list($ic_klage, $ic_kpfad) = ic_config_lage();
    $ic_geheilt = (isset($GLOBALS['ic_heilung']) && is_array($GLOBALS['ic_heilung'])
                   && $GLOBALS['ic_heilung'][0] === 'geheilt');
    if ($ic_geheilt) {
        $z[] = ic_pz('hinweis', 'TEST.F_KONF', 'TEST.A_KONF_GEHEILT', '', array(),
                     array($GLOBALS['ic_heilung'][1]));
    } elseif ($ic_klage === 'ok') {
        $z[] = ic_pz('ok', 'TEST.F_KONF', 'TEST.A_KONF_OK');
    } else {
        $z[] = ic_pz('fehl', 'TEST.F_KONF', 'TEST.A_KONF_' . strtoupper($ic_klage), 'TEST.R_KONF');
    }
    if (ic_upgrade_marke_liegt()) {
        $ic_mz = ic_upgrade_marke_zeit();
        $z[] = ic_pz('fehl', 'TEST.F_MARKE', 'TEST.A_MARKE', 'TEST.R_MARKE', array(),
                     array($ic_mz > 0 ? date('d.m.Y H:i', $ic_mz) : '?', ic_upgrade_marke()));
    }

    /* -------- Grundlagen -------- */
    $token = isset($cfg['aktionstoken']) ? (string) $cfg['aktionstoken'] : '';
    $z[] = $token !== ''
        ? ic_pz('ok', 'TEST.F_TOKEN', 'TEST.A_TOKEN_JA', '', array(), array(strlen($token)))
        : ic_pz('fehl', 'TEST.F_TOKEN', 'TEST.A_TOKEN_NEIN', 'TEST.R_TOKEN');

    /* BERICHTIGT 2.2.9: bis 2.2.8 stand hier eine Zeile, die auf JEDER
     * Installation gelb war - die plugin.cfg wird nirgendwohin installiert.
     * Ein Fehlalarm bei jedem Lauf ist eine abgeschaltete Pruefung. Gefragt
     * wird jetzt nach der Sache statt nach der Datei: woher kommen Titel und
     * Fassung? */
    list($ic_qart, $ic_qort) = ic_fassungsquelle();
    if ($ic_qart === 'datei') {
        $z[] = ic_pz('ok', 'TEST.F_CFG', 'TEST.A_CFG_JA', '', array(),
                     array($ic_qort, ic_fassung()));
    } elseif ($ic_qart === 'db') {
        $z[] = ic_pz('ok', 'TEST.F_CFG', 'TEST.A_CFG_DB', '', array(),
                     array(ic_fassung()));
    } else {
        $z[] = ic_pz('hinweis', 'TEST.F_CFG', 'TEST.A_CFG_NEIN', 'TEST.R_CFG');
    }

    /* -------- Stationen: erst die Menge, dann das Urteil -------- */
    $st = ic_stationen();
    if (!$st) {
        $z[] = ic_pz('fehl', 'TEST.F_STATIONEN', 'TEST.A_STATIONEN_KEINE', 'TEST.R_STATIONEN');
    } else {
        $namen = array();
        foreach ($st as $s) { $namen[] = $s['name'] . ' (' . $s['ip'] . ')'; }
        $z[] = ic_pz('ok', 'TEST.F_STATIONEN', 'TEST.A_STATIONEN', '',
                     array(), array(count($st), implode(', ', $namen)));
        foreach ($st as $s) {
            list($u, $pw, $q) = ic_zugangsdaten($s);
            $z[] = $u !== ''
                ? ic_pz('ok', 'TEST.F_ZUGANG', 'TEST.A_ZUGANG_JA', '',
                        array($s['name']), array($u, $q))
                : ic_pz('fehl', 'TEST.F_ZUGANG', 'TEST.A_ZUGANG_NEIN', 'TEST.R_ZUGANG',
                        array($s['name']), array($q));
        }
    }
    /* 2.2.34 (B16): tragen die Adressen fuer Loxone Zugangsdaten? Der Reiter Einbindung sagt, dass
     * Benutzername Kamera und Kennwort Kamera an der Intercom leer bleiben - das gilt nur, solange
     * keine Adresse selbst welche traegt. */
    $z[] = ic_pruefe_adressen_zugang();

    /* -------- Livebild: Leser jetzt (NEU, Intercom-a1) -------- */
    if ($st) {
        list($ic_lv_s, $ic_lv_max) = ic_livebild_grenzen();
        $ic_lv_n = ic_livebild_leser();
        $z[] = ic_pz('hinweis', 'TEST.F_LIVE', 'TEST.A_LIVE',
                     $ic_lv_n >= $ic_lv_max ? 'TEST.R_LIVE_VOLL' : '', array(),
                     array($ic_lv_n, $ic_lv_max, (int) round($ic_lv_s / 60)));
    }

    /* -------- Netz: nur auf Knopfdruck -------- */
    if ($mit_netz && $st) {
        foreach ($st as $s) {
            $r = ic_bild_holen($s, 'strom');
            $z[] = $r['ok']
                ? ic_pz('ok', 'TEST.F_STROM', 'TEST.A_STROM_JA', '', array($s['name']),
                        array(ic_byte(strlen($r['bild'])), number_format($r['dauer'], 1, ',', '.')))
                : ic_pz('fehl', 'TEST.F_STROM', $r['fehler_ui'], 'TEST.R_STROM', array($s['name']));
            $r2 = ic_standbild_holen($s);
            $weg = isset($cfg['bildweg']) ? (string) $cfg['bildweg'] : 'strom';
            $z[] = $r2['ok']
                ? ic_pz('ok', 'TEST.F_STANDBILD', 'TEST.A_STANDBILD_JA',
                        $weg === 'strom' ? 'TEST.R_STANDBILD' : '',
                        array($s['name']), array(ic_byte(strlen($r2['bild']))))
                : ic_pz('hinweis', 'TEST.F_STANDBILD', $r2['fehler_ui'],
                        'TEST.R_STANDBILD_NEIN', array($s['name']));
        }
    } elseif ($st) {
        $z[] = $am_endpunkt
            ? ic_pz('hinweis', 'TEST.F_NETZ', 'TEST.A_NETZ_ENDPUNKT')
            : ic_pz('unklar', 'TEST.F_NETZ', 'TEST.A_NETZ_UNGEPRUEFT', 'TEST.R_NETZ');
    }

    /* -------- Der eigene Endpunkt, wirklich aufgerufen -------- */
    if ($mit_netz) {
        $url = ic_eigene_basis() . '/getpicture.php?selftest=1&token=' . rawurlencode($token);
        list($inhalt, $code) = ic_http_holen_voll($url, 6);
        $d = is_string($inhalt) ? json_decode($inhalt, true) : null;
        if (is_array($d) && !empty($d['selftest'])) {
            $z[] = ic_pz('ok', 'TEST.F_ENDPUNKT', 'TEST.A_ENDPUNKT_JA', '', array(), array($code));
        } elseif ((int) $code === 0) {
            /* NEU 2.2.13 (O6): gar keine Antwort ist ein Messfehler dieses
             * Aufrufs (Port, Namensaufloesung), kein Befund ueber Loxone. */
            $z[] = ic_pz('hinweis', 'TEST.F_ENDPUNKT', 'TEST.A_ENDPUNKT_NULL', 'TEST.R_ENDPUNKT_NULL',
                         array(), array(ic_eigene_basis()));
        } else {
            $z[] = ic_pz('fehl', 'TEST.F_ENDPUNKT', 'TEST.A_ENDPUNKT_NEIN', 'TEST.R_ENDPUNKT',
                         array(), array($code));
        }
    } else {
        $z[] = $am_endpunkt
            ? ic_pz('hinweis', 'TEST.F_ENDPUNKT', 'TEST.A_NETZ_ENDPUNKT')
            : ic_pz('unklar', 'TEST.F_ENDPUNKT', 'TEST.A_NETZ_UNGEPRUEFT', 'TEST.R_NETZ');
    }

    /* -------- Webhooks und Zusammenspiel (seit 2.2.15) -------- */
    $z[] = ic_pruefe_webhooks();                      // Intercom-b1
    $z[] = ic_pruefe_klingel('signal', $mit_netz);    // Klingel-1
    $z[] = ic_pruefe_klingel('sprache', $mit_netz);
    $z[] = ic_pruefe_ansage($mit_netz);               // Nr. 36 b

    /* -------- Fremde Programme -------- */
    foreach (array('ffmpeg' => 'TEST.R_FFMPEG', 'wget' => 'TEST.R_WGET') as $prg => $rat) {
        $pfad = ic_programm($prg);
        $z[] = $pfad
            ? ic_pz('ok', 'TEST.F_PROGRAMM', $pfad, '', array($prg))
            : ic_pz('fehl', 'TEST.F_PROGRAMM', 'TEST.A_PROGRAMM_NEIN', $rat, array($prg));
    }
    $z[] = function_exists('imagecreatefromjpeg')
        ? ic_pz('ok', 'TEST.F_GD', 'TEST.A_JA')
        : ic_pz((empty($cfg['timestamp_image']) && empty($cfg['timestamp_video']))
                ? 'hinweis' : 'fehl', 'TEST.F_GD', 'TEST.A_NEIN', 'TEST.R_GD');
    /* NEU 04.09.2026 (2.2.6): php-curl wurde bis 2.2.5 an vier Stellen
     * gebraucht (Bild ans Anzeigegeraet, Webhook 1 und 3, Video-Webhook,
     * Objekterkennung), stand nicht in dpkg/apt, und jede der vier Stellen
     * sprang kommentarlos ab. Fehlte es, feuerte nichts davon - und nichts
     * sagte es. Jetzt steht es in dpkg/apt, die Stellen schreiben eine
     * gebremste Zeile, und hier steht die Frage. */
    $z[] = function_exists('curl_init')
        ? ic_pz('ok', 'TEST.F_CURL', 'TEST.A_JA')
        : ic_pz((empty($cfg['webhook1']) && empty($cfg['webhook2'])
                 && empty($cfg['webhook3']) && empty($cfg['webhook4'])
                 && empty($cfg['videowebhook1']) && empty($cfg['videowebhook2'])
                 && empty($cfg['tv_enable']) && empty($cfg['ai_enable']))
                ? 'hinweis' : 'fehl', 'TEST.F_CURL', 'TEST.A_NEIN', 'TEST.R_CURL');
    /* BERICHTIGT 2.2.13 (O5): ist der Schutz eingeschaltet und fehlt die
     * Schutzdatei, ist das ein Kreuz. Bis 2.2.12 stand dann nur der graue
     * Hinweis "nein", und die Oberflaeche zeigte den Haken als gesetzt. */
    $ic_schutz_soll = ic_archivschutz_soll($cfg); // 2.2.28 (IC-1): eine Quelle
    if (ic_archiv_geschuetzt()) {
        $z[] = ic_pz('ok', 'TEST.F_ARCHIVSCHUTZ', 'TEST.A_ARCHIVSCHUTZ_AN');
    } elseif ($ic_schutz_soll) {
        $z[] = ic_pz('fehl', 'TEST.F_ARCHIVSCHUTZ', 'TEST.A_ARCHIVSCHUTZ_FEHLT',
                     'TEST.R_ARCHIVSCHUTZ_FEHLT', array(), array(ic_archiv_schutzdatei()));
    } else {
        $z[] = ic_pz('hinweis', 'TEST.F_ARCHIVSCHUTZ', 'TEST.A_ARCHIVSCHUTZ_AUS',
                     'TEST.R_ARCHIVSCHUTZ');
    }
    /* ENTFERNT 2.2.23 (E7): die Zeile "PHP-Erweiterung sockets" - gesendet wird mit stream_socket_client
     * (Kern). Ob der UDP-Eingang des Gateways bekannt ist, sagt die Zeile TEST.F_MQTTPORT. */

    /* BERICHTIGT 04.09.2026 (2.2.6): der Schalter wird ausschliesslich ueber
     * ic_mqtt_an() beantwortet. Bis 2.2.5 stand daneben zweimal empty() und
     * einmal === '1'; der Kommentar an ic_mqtt_an() erklaerte die
     * Vereinheitlichung fuer vollzogen, sie war es nicht. Stand 'on' oder
     * 'true' in der Datei - was ic_mqtt_an() zulaesst und was die
     * Rueckspielfunktion bis 2.2.5 durchliess -, sendete der Herzschlag,
     * das Zeitrafferthema aber nicht. */
    /* -------- MQTT -------- */
    if (ic_mqtt_an()) {
        $port = ic_mqtt_udpport();
        $z[] = $port
            ? ic_pz('ok', 'TEST.F_MQTTPORT', (string) $port)
            : ic_pz('fehl', 'TEST.F_MQTTPORT', 'TEST.A_MQTTPORT_NEIN', 'TEST.R_MQTTPORT');
        $auto = ic_mqtt_autostart();
        if ($auto === true) {
            $z[] = ic_pz('ok', 'TEST.F_MQTTAUTO', 'TEST.A_JA');
        } elseif ($auto === false) {
            $z[] = ic_pz('fehl', 'TEST.F_MQTTAUTO', 'TEST.A_NEIN', 'TEST.R_MQTTAUTO');
        } else {
            $z[] = ic_pz('unklar', 'TEST.F_MQTTAUTO', 'TEST.A_UNKLAR');
        }
        /* BERICHTIGT 04.09.2026 (2.2.6): diese Zeile war immer gruen und
         * kannte Gateway V2 nicht. Ein Haken, der nichts gemessen hat, geht
         * in die Bilanz "x von y in Ordnung" ein; und bei V2 sagte er "das
         * Abo gehoert ins Gateway", waehrend der Reiter MQTT zwei Zeilen
         * weiter richtig sagt, dass dort nichts einzutragen ist. */
        $gv = ic_gateway_fassung();
        if ($gv >= 2) {
            $z[] = ic_pz('hinweis', 'TEST.F_MQTTABO', 'TEST.A_MQTTABO_V2');
        } elseif ($gv === 0) {
            $z[] = ic_pz('unklar', 'TEST.F_MQTTABO', 'TEST.A_UNKLAR', 'TEST.R_MQTTABO');
        } else {
            $z[] = ic_pz('hinweis', 'TEST.F_MQTTABO', ic_mqtt_praefix() . '/#',
                         'TEST.R_MQTTABO');
        }
        $z[] = ic_pruefe_themen();
    } else {
        $z[] = ic_pz('hinweis', 'TEST.F_MQTT', 'TEST.A_MQTT_AUS');
    }

    /* -------- Befehle ueber MQTT (seit 2.2.23, Entwurf 2.4/3.6) -------- */
    $z[] = ic_pruefe_bruecke();
    $z[] = ic_pruefe_bruecke_einrichtung();
    $z[] = ic_pruefe_auftraege();
    $z[] = ic_pruefe_namen();
    /* Nachtwelle N8 (2.2.24): stehen unter MQTT-Gateway V2 die Haken der Hakenliste mit dem richtigen Noncached?
     * Liest config/system/subscriptions.json; unter V1, bei ausgeschaltetem MQTT und wenn nicht feststellbar ein
     * Hinweis (zaehlt nicht in die Bilanz - am Endpunkt und ohne Anlage gibt es nichts zu messen). */
    list($ic_v2s, $ic_v2t) = ic_v2_haken_lage();
    $z[] = ic_pz($ic_v2s === 1 ? 'ok' : ($ic_v2s === 0 ? 'fehl' : 'hinweis'), 'TEST.F_V2_HAKEN', $ic_v2t);
    $z[] = ic_pruefe_nur_erkannt();

    /* -------- Archiv -------- */
    $schreibbar = true;
    foreach (ic_archivordner() as $d) {
        if (!@is_dir($d) || !@is_writable($d)) { $schreibbar = false; }
    }
    $z[] = $schreibbar
        ? ic_pz('ok', 'TEST.F_ARCHIVORDNER', rtrim(ic_paths()['legacy'], '/'))
        : ic_pz('fehl', 'TEST.F_ARCHIVORDNER', 'TEST.A_ARCHIVORDNER_NEIN', 'TEST.R_ARCHIVORDNER',
                array(), array(rtrim(ic_paths()['legacy'], '/')));

    $zahlen = ic_archiv_zahlen();
    if ($zahlen['bilder'] + $zahlen['videos'] + $zahlen['timelapse'] === 0) {
        // Die leere Menge bekommt KEIN Haekchen. Eine wahre Aussage ueber
        // nichts ist keine Auskunft - und sie steht genau dort, wo jemand
        // hinsieht, WEIL etwas fehlt.
        $z[] = ic_pz('unklar', 'TEST.F_ARCHIV', 'TEST.A_ARCHIV_LEER', 'TEST.R_ARCHIV_LEER');
    } else {
        $z[] = ic_pz('ok', 'TEST.F_ARCHIV', 'TEST.A_ARCHIV', '', array(),
                     array($zahlen['bilder'], $zahlen['videos'], $zahlen['timelapse'],
                           ic_byte($zahlen['summe_byte'])));
    }
    list($frei, $ganz) = ic_platz();
    if ($ganz > 0) {
        $z[] = ($frei / $ganz > 0.1)
            ? ic_pz('ok', 'TEST.F_PLATZ', 'TEST.A_PLATZ', '', array(),
                    array(ic_byte($frei), ic_byte($ganz)))
            : ic_pz('fehl', 'TEST.F_PLATZ', 'TEST.A_PLATZ', 'TEST.R_PLATZ', array(),
                    array(ic_byte($frei), ic_byte($ganz)));
    } else {
        $z[] = ic_pz('unklar', 'TEST.F_PLATZ', 'TEST.A_UNKLAR');
    }
    $g = ic_aufbewahrung();
    $z[] = ($g['tage'] > 0 || $g['zahl'] > 0 || $g['mb'] > 0)
        ? ic_pz('ok', 'TEST.F_GRENZE', 'TEST.A_GRENZE', '', array(),
                array($g['tage'], $g['zahl'], $g['mb']))
        : ic_pz('fehl', 'TEST.F_GRENZE', 'TEST.A_GRENZE_KEINE', 'TEST.R_GRENZE');

    /* -------- Die beiden Cron-Laeufe -------- */
    foreach (array('timelapse' => 'TEST.F_LAUF_TL', 'cleanup' => 'TEST.F_LAUF_CU') as $m => $frage) {
        /* NEU 2.2.13 (O6/C9): ein ausgeschalteter Zeitraffer ist grau "aus",
         * kein Dauer-Fragezeichen - ausgeschaltet ist eine Entscheidung. */
        if ($m === 'timelapse'
            && (empty($cfg['timelapse_enable']) || $cfg['timelapse_enable'] !== 'on')) {
            $z[] = ic_pz('hinweis', $frage, 'TEST.A_LAUF_AUS');
            continue;
        }
        $mk = ic_merker_lesen($m);
        if ($mk === null) {
            $z[] = ic_pz('unklar', $frage, 'TEST.A_LAUF_NIE', 'TEST.R_LAUF');
        } else {
            $z[] = ic_pz((time() - $mk['zeit']) < 172800 ? 'ok' : 'hinweis', $frage,
                         'TEST.A_LAUF', '', array(),
                         array(date('d.m.Y H:i', $mk['zeit']), $mk['text']));
        }
    }
    $z[] = @is_file(ic_logdatei())
        ? ic_pz('ok', 'TEST.F_LOG', ic_logdatei())
        : ic_pz('hinweis', 'TEST.F_LOG', 'TEST.A_LOG_NEIN');

    /* -------- Speicherort -------- */
    $sp = isset($cfg['storage_path']) ? trim((string) $cfg['storage_path']) : '';
    if ($sp === '') {
        $z[] = ic_pz('ok', 'TEST.F_SPEICHER', 'TEST.A_SPEICHER_SD');
    } else {
        $link = rtrim(ic_paths()['legacy'], '/');
        $ziel = @is_link($link) ? (string) @readlink($link) : '';
        $soll = rtrim($sp, '/') . '/' . ic_plugin_ordner() . '_data';
        $z[] = ($ziel === $soll)
            ? ic_pz('ok', 'TEST.F_SPEICHER', $ziel)
            : ic_pz('fehl', 'TEST.F_SPEICHER', 'TEST.A_SPEICHER_FALSCH', 'TEST.R_SPEICHER',
                    array(), array($ziel !== '' ? $ziel : ic_uebersetzt('TEST.A_SPEICHER_KEINER', array(), 'keine Verknüpfung'), $soll));
    }

    /* -------- Stehen die Cron-Eintraege? (NEU 2.2.13, O6) -------- */
    $z[] = ic_pruefe_cron();

    /* -------- Die eigene Oberflaeche gegen sich selbst -------- */
    $z[] = ic_pruefe_reiter();
    $z[] = ic_pruefe_formulare();
    $z[] = ic_pruefe_vorlage();
    if (!$am_endpunkt) {
        list($sb_ok, $sb_satz) = schaubild_pruefzeile(require __DIR__ . '/schaubild_linie.php');
        $z[] = ic_pz($sb_ok ? 'ok' : 'fehl', ic_sicherung_t('SCHAUBILD.PRUEFUNG'), $sb_satz);
    }

    return $z;
}

/**
 * Reiterleiste, Bereiche und Positivliste gegeneinander zaehlen.
 *
 * Gelesen wird aus DERSELBEN Datei, die die Oberflaeche ausliefert - sonst
 * gaebe es eine zweite Stelle, die man mitpflegen muss. Die gesuchten Formen
 * stehen in dieser Datei absichtlich nur in den Suchmustern und nirgends im
 * Klartext eines Kommentars: ein Beispiel in der gesuchten Schreibweise
 * wuerde mitgezaehlt.
 */
function ic_pruefe_reiter()
{
    $t = @file_get_contents(__DIR__ . '/index.php');
    if ($t === false) {
        return ic_pz('unklar', 'TEST.F_REITER', 'TEST.A_UNKLAR');
    }
    $leiste = preg_match_all('/data\-ziel="tab\-([a-z]+)"/', $t, $m1) ? $m1[1] : array();
    $bereiche = preg_match_all('/class="sm\-seite[^"]*" id="tab\-([a-z]+)"/', $t, $m2) ? $m2[1] : array();
    $liste = array();
    if (preg_match('/\$ic_tabliste\s*=\s*array\((.*?)\);/s', $t, $m3)
        && preg_match_all("/'tab\\-([a-z]+)'/", $m3[1], $m4)) {
        $liste = $m4[1];
    }
    // Doppelte Eintraege koennen entstehen, wenn eine Stelle in zwei
    // ausgeschriebenen Zweigen steht - gezaehlt wird der Reiter, nicht die
    // Fundstelle.
    $leiste = array_values(array_unique($leiste));
    $bereiche = array_values(array_unique($bereiche));
    $liste = array_values(array_unique($liste));
    sort($leiste); sort($bereiche); sort($liste);
    return ($leiste === $bereiche && $bereiche === $liste && count($liste) > 0)
        ? ic_pz('ok', 'TEST.F_REITER', 'TEST.A_REITER', '', array(), array(count($liste)))
        : ic_pz('fehl', 'TEST.F_REITER', 'TEST.A_REITER_UNGLEICH', 'TEST.R_REITER',
                array(), array(count($leiste), count($bereiche), count($liste)));
}

/**
 * Stimmen die gesendeten Themen mit der Themenliste ueberein?
 *
 * NEU 04.09.2026 (2.2.6). Die Deckung war beim Nachmessen vollstaendig - aber
 * nichts hielt sie. Genau daran ist Renault 2.0.6 gescheitert: 20 gesendete
 * Themen standen in keiner Anleitung. Gelesen werden die ic_mqtt_senden()-
 * Aufrufe aus ALLEN drei Dateien, die senden, nicht nur aus dieser.
 */
function ic_pruefe_themen()
{
    $p = ic_paths();
    $dateien = array(
        __DIR__ . '/ic_lib.php',
        dirname(__DIR__) . '/html/getpicture.php',
        dirname(__DIR__) . '/html/videowebhook.php',
        $p['html'] . '/getpicture.php',
        $p['html'] . '/videowebhook.php',
    );
    $gesendet = array();
    $gelesen = 0;
    foreach ($dateien as $d) {
        if (!@is_file($d)) { continue; }
        $t = (string) @file_get_contents($d);
        if ($t === '') { continue; }
        $gelesen++;
        if (preg_match_all("/ic_mqtt_senden\(\s*'([^']*)'/", $t, $m)) {
            foreach ($m[1] as $u) {
                $gesendet[$u === '' ? '' : $u] = true;
            }
        }
    }
    if ($gelesen === 0) {
        return ic_pz('unklar', 'TEST.F_THEMEN', 'TEST.A_UNKLAR');
    }
    $praefix = ic_mqtt_praefix();
    $genannt = array();
    foreach (ic_mqtt_themen() as $t) {
        $genannt[$t[0]] = true;
    }
    $fehlt = array();
    foreach (array_keys($gesendet) as $u) {
        /* 'trigger/' . $trigger steht als Verkettung im Quelltext; der
         * Aufruf liefert dann 'trigger/' - die Liste fuehrt trigger/NAME.
         *
         * BERICHTIGT am Tag des Einbaus (04.09.2026), gemessen an der
         * Selbstpruefung: hier stand rtrim($u, '/') und danach .= 'NAME',
         * also OHNE den Schraegstrich - herausgekommen ist
         * "<praefix>/triggerNAME", das steht in keiner Liste, und die
         * Zeile meldete auf JEDER Anlage einen Fehler. Eine Pruefung, die
         * immer rot ist, ist keine Pruefung. */
        $voll = $u === '' ? $praefix : $praefix . '/' . rtrim($u, '/');
        if (substr($u, -1) === '/') { $voll .= '/NAME'; }
        if (!isset($genannt[$voll])) { $fehlt[] = $voll; }
    }
    if ($fehlt) {
        return ic_pz('fehl', 'TEST.F_THEMEN', implode(', ', $fehlt), 'TEST.R_THEMEN',
                     array(), array());
    }
    return ic_pz('ok', 'TEST.F_THEMEN', 'TEST.A_THEMEN', '', array(),
                 array(count($gesendet), count($genannt)));
}

/** Die erzeugte Vorlage durch den XML-Leser schicken - wohlgeformt oder nicht. */
function ic_pruefe_vorlage()
{
    $cfg = ic_config();
    /* BERICHTIGT 04.09.2026 (2.2.6): php-xml ist nicht garantiert geladen. */
    if (!function_exists('simplexml_load_string')) {
        return ic_pz('unklar', 'TEST.F_VORLAGE', 'TEST.A_VORLAGE_UNKLAR', 'TEST.R_VORLAGE_XML');
    }
    /* BERICHTIGT 2.2.23 (Pruefbericht, eigener Fund 7; E10): die Vorlage der Rueckmeldungen (VirtualInHttp mit
     * http://localhost) gibt es nicht mehr - Gateway-Werte sind einfache Virtuelle Eingaenge (Namenstabelle).
     * Geprueft werden die HTTP-Ausgangsvorlage (bestehende Anlagen) und die Vorlage "Intercom MQTT-Befehle"; dazu:
     * kein Befehlstitel heisst wie ein Gateway-Eingang aus ic_mqtt_namen() (Entwurf 3.7, sonst droht unter
     * Gateway V1 die Schleife). */
    $token = isset($cfg['aktionstoken']) ? (string) $cfg['aktionstoken'] : 'TOKEN';
    $vorlagen = array('ausgang' => ic_vorlage_ausgang(ic_host(), $token));
    $vb = ic_vorlage_bruecke(ic_host());
    if ($vb !== '') { $vorlagen['bruecke'] = $vb; }
    $vorher = libxml_use_internal_errors(true);
    $fehler = '';
    $titel = array();
    $laenge = 0;
    foreach ($vorlagen as $n => $x) {
        $laenge += strlen($x);
        $s = simplexml_load_string($x);
        if ($s === false) {
            $e = libxml_get_errors();
            $fehler = $n . ': ' . ($e ? trim($e[0]->message) : 'unbekannt');
            break;
        }
        foreach ($s->xpath('//VirtualOutCmd') as $c) { $titel[] = (string) $c['Title']; }
        libxml_clear_errors();
    }
    libxml_clear_errors();
    libxml_use_internal_errors($vorher);
    if ($fehler !== '') {
        return ic_pz('fehl', 'TEST.F_VORLAGE', $fehler, 'TEST.R_VORLAGE');
    }
    $namen = array();
    foreach (ic_mqtt_namen() as $z) { $namen[$z['name']] = true; }
    $gleich = array_values(array_unique(array_filter($titel, function ($t) use ($namen) { return isset($namen[$t]); })));
    if ($gleich) {
        return ic_pz('fehl', 'TEST.F_VORLAGE', 'TEST.A_VORLAGE_NAMENSGLEICH', 'TEST.R_VORLAGE', array(),
                     array(implode(', ', $gleich)));
    }
    return ic_pz('ok', 'TEST.F_VORLAGE', 'TEST.A_VORLAGE', '', array(), array($laenge));
}

/**
 * Die Zusammenfassung.
 *
 * Sie darf nicht besser aussehen als ihr schlechtester Punkt: 'unklar' zaehlt
 * NICHT als bestanden. "22 von 22 bestanden", waehrend nichts funktionierte,
 * ist die teuerste Ausprägung dieser Fehlerklasse im Bestand.
 */
function ic_selbsttest_bilanz(array $zeilen)
{
    $n = array('ok' => 0, 'fehl' => 0, 'hinweis' => 0, 'unklar' => 0);
    foreach ($zeilen as $z) { $n[$z['lage']]++; }
    $gewertet = $n['ok'] + $n['fehl'] + $n['unklar'];
    return array('ok' => $n['ok'], 'fehl' => $n['fehl'], 'hinweis' => $n['hinweis'],
                 'unklar' => $n['unklar'], 'gewertet' => $gewertet,
                 'bestanden' => ($n['fehl'] === 0 && $n['unklar'] === 0));
}

/**
 * Die Fakten fuer den Healthcheck (gesund.php) aus ic_selbsttest(false, true); schreibt nichts, kein Netz. MQTT, Haken,
 * Takt, Bruecke und Aktualisierung prueft gesund.php. Nur was die Bilder verhindert, ist ein Fehler, das Uebrige eine
 * Warnung. ffmpeg braucht nur, wer Videos aufnimmt; wget ersetzt das Plugin durch php.
 */
function ic_gesund_lage()
{
    if (!ic_stationen()) { return array('bereit' => false, 'befunde' => array(gesund_b_einrichten())); }
    $cfg = ic_config();
    $lauf = ic_merker_lesen('mqttzaehler');
    $alter = $lauf === null ? -1 : max(0, time() - $lauf['zeit']);
    $b = array(gesund_b_alter('LAUF', $alter, 900, 300));
    $mk = ic_merker_lesen('stationskontakt');
    $stumm = $mk !== null && time() - $mk['zeit'] <= 180 ? explode("\t", $mk['text'], 2) : array();
    if (isset($stumm[1])) { $b[] = gesund_b_stumm(array($stumm[1])); }
    $video = !empty($cfg['timelapse_video']) || !empty($cfg['videowebhook1']) || !empty($cfg['videowebhook2'])
        || ic_merker_lesen('video') !== null || @is_file(ic_paths()['log'] . '/.meld_ffmpeg');
    if ($video && !ic_programm('ffmpeg')) {
        $b[] = array(4, ic_uebersetzt('TEST.R_FFMPEG', array(), 'Ohne ffmpeg gibt es keine Videoaufzeichnung.'));
    }
    $ohne = array('TEST.F_V2_HAKEN', 'TEST.F_MQTTPORT', 'TEST.F_MQTTAUTO', 'TEST.F_MQTTABO', 'TEST.F_MARKE', 'TEST.F_ARCHIV',
        'TEST.F_CRON', 'TEST.F_PROGRAMM', 'TEST.F_BRUECKE_EINRICHTUNG', ic_bruecke_laden() ? 'TEST.F_BRUECKE' : '');
    foreach (ic_selbsttest(false, true) as $z) {
        if (!in_array($z['lage'], array('fehl', 'unklar'), true) || in_array($z['frage'], $ohne, true)) { continue; }
        $stufe = $z['lage'] === 'unklar' ? 6 : (in_array($z['frage'], array('TEST.F_ARCHIVORDNER', 'TEST.F_SPEICHER'), true) ? 3 : 4);
        $f = ic_uebersetzt($z['frage'], $z['fargs'], $z['frage']);
        $b[] = array($stufe, $f . (substr($f, -1) === '?' ? ' ' : ': ') . ic_uebersetzt($z['antwort'], $z['aargs'], $z['antwort']));
    }
    $mqtt = ic_mqtt_an();
    return array('befunde' => $b, 'gut' => gesund_gut('LAUF', $alter), 'mqtt' => $mqtt ? 'udp' : '',
        'haken' => $mqtt ? ic_v2_haken_soll() : null);
}

/**
 * Kommen die Adressen fuer Loxone ohne Zugangsdaten aus? (NEU 2.2.34, B16)
 *
 * Der Reiter "Einbindung in Loxone" (Schritt 6) und die Hilfe sagen: kommt das Bild ueber dieses Plugin,
 * bleiben an der Intercom in Loxone Config "Benutzername Kamera" und "Kennwort Kamera" leer. Das stimmt nur,
 * solange keine der Adressen selbst Benutzer oder Kennwort traegt. Gemessen wird an ic_adressen() - derselben
 * Quelle wie der Reiter - ohne Station und je Station, dazu lastpicture.jpg: jede Adresse wird mit parse_url()
 * zerlegt; ein Benutzerteil vor dem Rechnernamen oder ein Abfrageschluessel aus der Liste unten ist ein Kreuz.
 * Die Adressen selbst stehen nie in der Antwort (sie tragen das Zugriffstoken), nur Zahl und Art des Fundes.
 * Die leere Menge ist "unklar", kein Haken.
 */
function ic_pruefe_adressen_zugang()
{
    $cfg = ic_config();
    $token = isset($cfg['aktionstoken']) ? (string) $cfg['aktionstoken'] : '';
    $host = ic_host();
    $nummern = array('');
    foreach (ic_stationen() as $i => $s) { $nummern[] = (string) ((int) $i + 1); }
    $liste = array();
    foreach ($nummern as $nr) {
        foreach (ic_adressen($host, $token, 'klingel', $nr) as $a) { $liste[] = (string) $a; }
    }
    $liste[] = 'http://' . $host . '/plugins/' . ic_plugin_ordner() . '/lastpicture.jpg';
    if (!$liste) {
        return ic_pz('unklar', 'TEST.F_ADR_ZUGANG', 'TEST.A_ADR_ZUGANG_LEER');
    }
    $funde = array();
    foreach ($liste as $a) {
        $teile = @parse_url($a);
        if (!is_array($teile) || !isset($teile['host'])) {
            $funde[] = 'unlesbar';
            continue;
        }
        if (isset($teile['user']) || isset($teile['pass'])) {
            $funde[] = 'Benutzerteil@';
            continue;
        }
        if (isset($teile['query'])) {
            $q = array();
            parse_str((string) $teile['query'], $q);
            foreach (array_keys($q) as $k) {
                if (preg_match('/^(user|usr|username|benutzer|pwd|pw|pass|passwd|password|passwort|kennwort)$/i',
                               (string) $k)) {
                    $funde[] = (string) $k . '=';
                    break;
                }
            }
        }
    }
    if ($funde) {
        return ic_pz('fehl', 'TEST.F_ADR_ZUGANG', 'TEST.A_ADR_ZUGANG_FEHL', 'TEST.R_ADR_ZUGANG', array(),
                     array(count($funde), count($liste), implode(', ', array_unique($funde))));
    }
    return ic_pz('ok', 'TEST.F_ADR_ZUGANG', 'TEST.A_ADR_ZUGANG_OK', '', array(), array(count($liste)));
}

/* ==================================================================
 * Archivordner und Speicherort
 *
 * Bis 2.1.13 stand beides in config.php - und die wird von JEDEM Endpunkt
 * ganz oben eingebunden, VOR der Token-Pruefung. Eine Anfrage ohne Token
 * legte damit bis zu vier Verzeichnisse an, und war ein Speicherort
 * eingetragen, liefen sogar zwei Shell-Aufrufe (cp -rn und rm -rf) an.
 * "Der unangemeldete Endpunkt darf nichts anlegen" - deshalb passiert das
 * jetzt nur noch dort, wo es hingehoert: nach der Pruefung bzw. beim
 * Speichern in der Oberflaeche.
 * ================================================================== */

/** Die Archivordner anlegen, falls sie fehlen. Erst NACH der Token-Pruefung. */
function ic_archiv_sicherstellen()
{
    $l = rtrim(ic_paths()['legacy'], '/');
    if (!@file_exists($l)) {
        // 0775 statt 0777: fuer alle beschreibbar muss das Archiv nicht sein.
        @mkdir($l, 0775, true);
    }
    foreach (ic_archivordner() as $d) {
        if (!@file_exists($d)) { @mkdir($d, 0775, true); }
    }
    ic_archiv_schutz_anwenden();
    return @is_dir($l);
}

/** Der Pfad der Schutzdatei des Archivs. */
function ic_archiv_schutzdatei()
{
    return rtrim(ic_paths()['legacy'], '/') . '/.htaccess';
}

/**
 * Ist das Archiv ohne Anmeldung erreichbar?
 *
 * NEU 04.09.2026 (2.2.6). Gemessen am Quelltext der LoxBerry-Fassung
 * 4.0.0.15 und der LoxBerry-Fassung 3.0.1.3: die Vhost-Datei traegt
 *     Alias /legacy/ ${LBHOMEDIR}/webfrontend/legacy/
 * mit einem Directory-Block OHNE AuthType und Require und MIT
 * Options +Indexes; unter webfrontend/legacy/ liegt keine .htaccess,
 * anders als unter webfrontend/htmlauth/. Das Bild- und Videoarchiv
 * dieses Plugins liegt genau dort - jedes Geraet im Netz kann es
 * auflisten und herunterladen.
 *
 * Der Haken "Das letzte Bild nur mit Token" schuetzt gemessen nur
 * lastpicture.jpg, nicht das Archiv. Der Hinweistext sagt das seit
 * 2.2.6 auch.
 *
 * Rueckgabe: true = geschuetzt (Schutzdatei liegt), false = offen.
 */
function ic_archiv_geschuetzt()
{
    return @is_file(ic_archiv_schutzdatei());
}

/**
 * Den Archivschutz herstellen oder wegnehmen - nach der Einstellung.
 *
 * SEIT 2.2.28 (IC-1) bei einer Neuinstallation ab Werk AN, bei einer bestehenden Anlage wie bisher (ic_schutz_wert()):
 * eine Anmeldung vor dem Archiv aendert das Verhalten einer laufenden Anlage: die Galerien holen ihre Bilder ueber
 * /legacy/, und ob der Browser die Anmeldung der Plugin-Seite dorthin mitnimmt, ist an einem Geraet zu messen und
 * hier nicht messbar. Eine Zeile im Reiter Test nennt den Zustand - melden ist richtig, blockieren nicht.
 */
function ic_archiv_schutz_anwenden()
{
    $cfg = ic_config();
    $an = ic_archivschutz_soll($cfg); // 2.2.28 (IC-1)
    $datei = ic_archiv_schutzdatei();
    if (!$an) {
        if (@is_file($datei)) { @unlink($datei); }
        return false;
    }
    if (@is_file($datei)) { return true; }
    $wurzel = rtrim(ic_paths()['home'], '/');
    /* Wortgleich mit webfrontend/htmlauth/.htaccess des LoxBerry, damit
     * dieselbe Anmeldung gilt und nicht eine zweite entsteht. */
    $inhalt = "AuthType Basic\n"
            . "AuthName \"Loxberry Administration\"\n"
            . "AuthUserFile " . $wurzel . "/config/system/htusers.dat\n"
            . "Require valid-user\n"
            . "Order allow,deny\n"
            . "Allow from localhost\n"
            . "Allow from 127.0.0.1\n"
            . "Allow from 127.0.1.1\n"
            . "Satisfy Any\n"
            . "Options -Indexes\n";
    return ic_datei_ersetzen($datei, $inhalt, 0644);
}

/**
 * Den eingestellten Speicherort einrichten.
 *
 * Ist ein Pfad hinterlegt und beschreibbar, wird
 * webfrontend/legacy/<ordner>_data als Symlink dorthin gefuehrt - alle
 * Archiv-Adressen funktionieren dadurch unveraendert weiter.
 *
 * Laeuft NUR aus der Oberflaeche (Speichern) und nur mit gueltigem Merkmal.
 * Der Umzug ist ausserdem gegen Parallellaeufe gesperrt: zwei gleichzeitige
 * Aufrufe koennten sonst dieselben Dateien gleichzeitig kopieren und loeschen.
 *
 * Rueckgabe: array(ok, meldung). Meldung ist '' , 'verschoben', ein Pfad
 * (Speicherort fehlt/nicht beschreibbar), 'belegt', 'kopieren_gescheitert'
 * oder 'verweis_gescheitert' - die Oberflaeche macht daraus den Satz.
 */
function ic_speicherort_anwenden()
{
    $cfg = ic_config();
    $storage = isset($cfg['storage_path']) ? rtrim(trim((string) $cfg['storage_path']), '/') : '';
    $link = rtrim(ic_paths()['legacy'], '/');
    if ($storage === '') {
        ic_archiv_sicherstellen();
        return array(true, '');
    }
    if (!@is_dir($storage) || !@is_writable($storage)) {
        return array(false, $storage);
    }
    $sperre = ic_sperre('speicherort');
    if ($sperre === false) {
        return array(false, 'belegt');
    }
    // Aus dem ORDNERNAMEN abgeleitet, nicht fest eingetragen: sonst zeigt
    // eine Zweitinstallation (intercom_01) auf dasselbe Archiv.
    $ziel = $storage . '/' . ic_plugin_ordner() . '_data';
    if (!@file_exists($ziel)) { @mkdir($ziel, 0775, true); }
    $meldung = '';
    if (@is_link($link)) {
        if (@readlink($link) !== $ziel) {
            @unlink($link);
            @symlink($ziel, $link);
        }
    } elseif (@is_dir($link)) {
        /* BERICHTIGT 2.2.13 (C1): erst pruefen, dann loeschen.
         *
         * Bis 2.2.12 stand hier cp -rn ohne Blick auf das Ergebnis und danach
         * unbedingt rm -rf. Gemessen (code-Pruefer, m7): Zielordner vorhanden,
         * aber nicht beschreibbar - cp scheiterte, das Archiv wurde trotzdem
         * geloescht, Rueckgabe "verschoben", danach 0 Bilder. Dasselbe bei
         * vollem USB-Stick.
         *
         * Jetzt: Ziel beschreibbar? Kopieren, dann Datei fuer Datei vergleichen
         * (Name und Groesse). Ein ZWEITER Gang holt nach, was Klingel, Takt oder
         * Zeitraffer waehrend des ersten ins alte Archiv geschrieben haben -
         * diese Schreiber fragen die Sperre des Speicherorts nicht. Erst wenn
         * beide Vergleiche vollstaendig sind, wird das alte Archiv entfernt.
         * Scheitert etwas, bleibt es vollstaendig, und es gibt keinen Verweis. */
        if (!@is_dir($ziel) || !@is_writable($ziel)) {
            ic_log('Speicherort: der Zielordner ' . $ziel . ' ist nicht beschreibbar - das Archiv '
                . 'bleibt, wo es ist; es wurde nichts geloescht.');
            flock($sperre, LOCK_UN);
            fclose($sperre);
            return array(false, 'kopieren_gescheitert');
        }
        if (!ic_archiv_kopieren($link, $ziel) || !ic_archiv_kopieren($link, $ziel)) {
            flock($sperre, LOCK_UN);
            fclose($sperre);
            return array(false, 'kopieren_gescheitert');
        }
        $o = array();
        $rc = 1;
        @exec('rm -rf ' . escapeshellarg($link) . ' 2>&1', $o, $rc);
        clearstatcache();
        if (@file_exists($link) || !@symlink($ziel, $link)) {
            ic_log('Speicherort: das Archiv liegt vollstaendig unter ' . $ziel . ', der Verweis '
                . $link . ' liess sich aber nicht anlegen (rm endete mit ' . $rc . ').');
            flock($sperre, LOCK_UN);
            fclose($sperre);
            return array(false, 'verweis_gescheitert');
        }
        ic_log('Speicherort: das Archiv wurde nach ' . $ziel . ' verschoben.');
        $meldung = 'verschoben';
    } else {
        @symlink($ziel, $link);
    }
    ic_archiv_sicherstellen();
    flock($sperre, LOCK_UN);
    fclose($sperre);
    return array(@is_dir($link), $meldung);
}

/**
 * Ein Bild mit Zeitstempel versehen.
 *
 * Bis 2.1.13 stand der Aufruf ohne Pruefung da: imagecreatefromjpeg()
 * liefert bei einer beschaedigten Datei false, und imagecolorallocate(false,
 * ...) ist unter PHP 8 ein TypeError - also ein Abbruch mitten im Klingelweg.
 * In timelapse.php war die Pruefung vorhanden, in getpicture.php nicht:
 * dieselbe Aufgabe, zwei Sorgfaltsgrade.
 */
function ic_zeitstempel_ins_bild($datei, $text = null, $modus = 0644)
{
    /* BERICHTIGT 2.2.23 (I13): unteilbar. Bis 2.2.22 schrieb imagejpeg($img, $datei) direkt - abschneiden und neu
     * schreiben am selben Inode: ein gleichzeitiger Leser bekam ein halbes JPEG, und bei voller Karte blieb ein
     * abgeschnittenes Bild statt des ungestempelten. Jetzt Stempel im Speicher (ic_zeitstempel_daten()) und
     * ic_datei_ersetzen(). Gebraucht noch von Zeitraffer und Intervallaufnahme; der Klingelweg stempelt seit 2.2.23
     * VOR dem ersten Schreiben (ic_foto_ausloesen()). */
    if (!function_exists('imagecreatefromjpeg')) { return false; }
    if (!@is_file($datei)) { return false; }
    $roh = @file_get_contents($datei);
    if ($roh === false || $roh === '') { return false; }
    $neu = ic_zeitstempel_daten($roh, $text);
    if ($neu === $roh) { return false; }
    return ic_datei_ersetzen($datei, $neu, $modus);
}

/**
 * Ein Dateiname fuer das Archiv - ohne Doppelpunkte.
 *
 * Bis 2.1.13 stand im Bildnamen date("Y.m.d-H:i:s"). Auf FAT32, exFAT und
 * NTFS ist ':' im Dateinamen unzulaessig - und genau dort landet das Archiv,
 * sobald jemand den Speicherort auf einen USB-Stick legt, wofuer das Feld
 * ausdruecklich gedacht ist. Gemessen auf diesem Rechner: file_put_contents
 * scheitert mit "Failed to open stream: No such file or directory".
 * getvideo.php macht es an derselben Stelle seit jeher richtig.
 */
function ic_archivname($zusatz = '', $endung = 'jpg')
{
    $z = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $zusatz);
    return date('Y_m_d-H_i_s') . ($z !== '' ? '-' . $z : '') . '-intercom.' . $endung;
}

/**
 * Einen Archivnamen EXKLUSIV anlegen (NEU 2.2.13, C10).
 *
 * Der Name ist nur sekundengenau. Gemessen (mqtt-Pruefer, F8): fuenf Paare
 * gleichzeitiger Aufrufe mit gleichem Ausloeser ergaben 5 statt 10
 * Archivbilder, waehrend alle zehn Antworten "archived": true meldeten - der
 * zweite Schreiber ersetzte die Datei des ersten. Jetzt wird der Name mit
 * fopen(..., 'x') belegt; ist er vergeben, kommt eine Nummer dahinter
 * (-intercom-2.jpg). Rueckgabe: der belegte Dateiname oder ''.
 */
function ic_archivdatei_anlegen($ordner, $zusatz = '', $endung = 'jpg')
{
    $basis = ic_archivname($zusatz, $endung);
    $stamm = substr($basis, 0, -strlen('.' . $endung));
    for ($i = 1; $i <= 50; $i++) {
        $name = $i === 1 ? $basis : $stamm . '-' . $i . '.' . $endung;
        $fh = @fopen($ordner . $name, 'x');
        if ($fh !== false) {
            fclose($fh);
            return $name;
        }
        if (!@is_dir($ordner)) { return ''; }
    }
    return '';
}

/**
 * Blaettern - Rechnung an EINER Stelle.
 *
 * Bis 2.1.13 stand in beiden Galerien
 *     $last_page = (int)($total / $per_page);
 *     $offset    = ($per_page + 1) * ($page - 1);
 * Zwei Fehler in zwei Zeilen: der Versatz springt je Seite um EINS zu weit,
 * und die letzte, angebrochene Seite gibt es gar nicht. Nachgerechnet mit
 * 40 Bildern und 18 je Seite: vier Bilder (Index 18, 37, 38, 39) waren ueber
 * die Oberflaeche nicht erreichbar, und bei 10 Bildern stand in der Kopfzeile
 * "Seite 1/0".
 *
 * Rueckgabe: array(seite, letzte, versatz, ende)
 */
function ic_blaettern($gesamt, $je_seite, $wunsch)
{
    $je_seite = max(1, (int) $je_seite);
    $gesamt = max(0, (int) $gesamt);
    $letzte = max(1, (int) ceil($gesamt / $je_seite));
    $seite = (is_numeric($wunsch) && (int) $wunsch >= 1) ? (int) $wunsch : 1;
    if ($seite > $letzte) { $seite = $letzte; }
    $versatz = ($seite - 1) * $je_seite;
    $ende = min($gesamt, $versatz + $je_seite);
    return array($seite, $letzte, $versatz, $ende);
}

/* ==================================================================
 * Befristete Bildlinks
 *
 * Fuer Mails und Meldungen. Bis 2.1.13 haben Anwender dort die Adresse von
 * getpicture.php eingetragen - also die AUSLOESEADRESSE samt Token: wer im
 * Mail darauf klickte, machte eine neue Aufnahme, statt das Bild vom
 * Klingeln zu sehen, und das Token stand dauerhaft in der Mail.
 *
 * Ein Link traegt einen eigenen Code, laeuft nach einer einstellbaren Zeit ab
 * und hat eine Obergrenze an Abrufen. Das Zugriffstoken kommt darin nicht vor.
 * ================================================================== */

/* UMGEZOGEN 2.2.13 (I4): NEBEN den Datenordner. Bis 2.2.12 lag die Datei in
 * data/plugins/<ordner>/, und den raeumt der Installer bei jedem Upgrade ab -
 * jeder verschickte Link starb beim naechsten Auto-Update, auch wenn er noch
 * Tage galt, und bild.php meldete "abgelaufen" (Installer-Pruefer, B1).
 * uninstall raeumt die Datei ab, eine Neuinstallation legt sie nach .alt. */
function ic_bildlink_datei()
{
    $p = ic_paths();
    return dirname($p['datadir']) . '/' . basename($p['datadir']) . '.bildlinks.json';
}

/** Der Ordner der Bildkopien je Code (C11), 0700, daneben. */
function ic_bildlink_ordner()
{
    $p = ic_paths();
    return dirname($p['datadir']) . '/' . basename($p['datadir']) . '.bildlinks';
}

/** Eine Sperre um Lesen-Aendern-Schreiben der Linkliste (blockierend, kurz). */
function ic_bildlink_sperre()
{
    $o = ic_bildlink_ordner();
    if (!@is_dir($o)) { @mkdir($o, 0700, true); }
    return ic_sperre_warten($o . '/.sperre', 10);
}

/** Die Liste schreiben und Kopien ohne Eintrag abraeumen - nur unter der Sperre. */
function ic_bildlink_schreiben(array $liste)
{
    $js = json_encode($liste, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($js === false || !ic_datei_ersetzen(ic_bildlink_datei(), $js, 0600)) {
        return false;
    }
    foreach ((@glob(ic_bildlink_ordner() . '/*.jpg') ?: array()) as $f) {
        if (!isset($liste[basename($f, '.jpg')])) { @unlink($f); }
    }
    return true;
}

/** Einmalige Uebernahme aus dem alten Ort (bis 2.2.12). */
function ic_bildlink_uebernehmen()
{
    $neu = ic_bildlink_datei();
    $alt = ic_paths()['datadir'] . '/bildlinks.json';
    if (@is_file($neu) || !@is_file($alt)) { return; }
    $roh = @file_get_contents($alt);
    if ($roh !== false && $roh !== '' && ic_datei_ersetzen($neu, $roh, 0600)) {
        @unlink($alt);
    }
}

/** Die gekappte Stundenzahl - fuer Link UND Meldung dieselbe (O7). */
function ic_bildlink_stunden($w)
{
    return is_numeric($w) ? max(1, min(720, (int) $w)) : 24;
}

function ic_bildlink_liste()
{
    ic_bildlink_uebernehmen();
    $d = @file_get_contents(ic_bildlink_datei());
    $a = $d === false ? null : json_decode($d, true);
    if (!is_array($a)) { return array(); }
    // Abgelaufene gleich mit ausraeumen - sonst waechst die Datei ewig.
    $jetzt = time();
    $rest = array();
    foreach ($a as $code => $e) {
        if (is_array($e) && isset($e['bis']) && (int) $e['bis'] > $jetzt
            && (int) $e['rest'] > 0) {
            $rest[$code] = $e;
        }
    }
    return $rest;
}

/**
 * Einen befristeten Link anlegen - an DAS BILD gebunden (NEU 2.2.13, C11).
 *
 * BILDLINK_TEXT verspricht "das Bild vom Klingeln". Bis 2.2.12 lieferte der
 * Link das jeweils NEUESTE Bild: gemessen (mqtt-Pruefer, F2) zeigte Link 1
 * nach dem zweiten Klingeln das Bild des zweiten Besuchers. Jetzt liegt je
 * Code eine Kopie (0600) im Ordner neben bildlinks.json; sie geht mit dem
 * Link. $quelle: das Bild; ohne Angabe das, was bild.php gerade als letztes
 * Bild ausliefern wuerde. Ohne Bild gibt es keinen Link.
 */
function ic_bildlink_erzeugen($stunden = 24, $abrufe = 5, $quelle = '')
{
    $stunden = ic_bildlink_stunden($stunden);
    $abrufe = max(1, min(1000, (int) $abrufe));
    if ($quelle === '') { list($quelle) = ic_letztes_bild_pfad(); }
    $bild = ($quelle !== '') ? @file_get_contents($quelle) : false;
    if ($bild === false || $bild === '') { return ''; }
    $sperre = ic_bildlink_sperre();
    if ($sperre === false) { return ''; }
    $code = ic_token_neu(20);
    $kopie = ic_bildlink_ordner() . '/' . $code . '.jpg';
    if (!ic_datei_ersetzen($kopie, $bild, 0600)) {
        ic_sperre_frei($sperre);
        return '';
    }
    $liste = ic_bildlink_liste();
    $liste[$code] = array('bis' => time() + $stunden * 3600, 'rest' => $abrufe,
                          'erzeugt' => time(), 'bild' => $code . '.jpg');
    if (!ic_bildlink_schreiben($liste)) {
        @unlink($kopie);
        ic_sperre_frei($sperre);
        return '';
    }
    ic_sperre_frei($sperre);
    return $code;
}

/* ==================================================================
 * Zeitraffer, Intervallaufnahme und Aufraeumen
 *
 * Die Arbeit steht HIER, nicht in den Cron-Skripten: der Reiter Test soll
 * dieselbe Arbeit ausloesen koennen wie der Cron. Bis 2.1.13 zeigten zwei
 * Knoepfe im Reiter Test auf timelapse.php und cleanup.php - beide weisen
 * HTTP-Aufrufe ab, beide Knoepfe endeten also ausnahmslos auf einer
 * Fehlerseite (ueber HTTP gemessen: 403).
 * ================================================================== */

/**
 * Ein Zeitrafferbild aufnehmen.
 *
 * $erzwingen = true nimmt sofort auf, ohne auf Uhrzeit und Tagesbild zu
 * achten - das ist der Knopf im Reiter Test.
 *
 * Rueckgabe: array(ok, meldung, datei)
 */
function ic_timelapse_lauf($erzwingen = false)
{
    $cfg = ic_config();
    if (!$erzwingen) {
        /* AUSGESCHALTET IST KEIN FEHLER - und schon gar keiner, den man jede
         * Minute meldet.
         *
         * Der Zeitraffer ist ab Werk aus, der Cron laeuft minuetlich, und seit
         * 2.2.0 geht dessen Ausgabe an den Systemlogger statt nach /dev/null.
         * Eine Rueckgabe mit Meldung ergaebe damit auf JEDER Standardanlage
         * 1440 Zeilen am Tag, jede mit dem Wort FEHLER, fuer einen voellig
         * gewoehnlichen Zustand - und in einem Protokoll, das jede Minute
         * dasselbe ruft, findet niemand mehr die Zeile, die zaehlt. */
        if (empty($cfg['timelapse_enable']) || $cfg['timelapse_enable'] !== 'on') {
            return array(false, '', '');
        }
        $t = isset($cfg['timelapse_time']) ? trim((string) $cfg['timelapse_time']) : '';
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $t, $m)) {
            // Das ist ein echter Fehler - aber einer, der bis zur naechsten
            // Aenderung bestehen bleibt. Also hoechstens einmal je Stunde.
            ic_log_gebremst('tlzeit', 'Zeitraffer: die eingestellte Uhrzeit "' . $t
                . '" ist keine gueltige Angabe (HH:MM) - es wird nichts aufgenommen.');
            return array(false, '', '');
        }
        if (date('H:i') !== sprintf('%02d:%02d', $m[1], $m[2])) {
            return array(false, '', '');   // nicht die Minute - kein Fehler, keine Meldung
        }
    }
    $st = ic_stationen();
    if (!$st) {
        return array(false, ic_uebersetzt('TEST.E_KEINE_STATION', array(),
                                          'Es ist keine Tuerstation eingerichtet.'), '');
    }
    ic_archiv_sicherstellen();
    $o = ic_archivordner();
    $ziel = $o['timelapse'] . date('Y_m_d') . '-timelapse.jpg';
    if (!$erzwingen && @is_file($ziel)) {
        return array(false, '', '');       // heute schon aufgenommen
    }
    if ($erzwingen && @is_file($ziel)) {
        $ziel = $o['timelapse'] . date('Y_m_d-H_i_s') . '-timelapse.jpg';
    }
    $r = ic_bild_holen($st[0]);
    if (!$r['ok']) {
        ic_log('Zeitraffer: kein Bild von "' . $st[0]['name'] . '" - ' . $r['fehler']);
        ic_merker_setzen('timelapse', 'kein Bild: ' . $r['fehler']);
        return array(false, $r['fehler_ui'], '');
    }
    if (!ic_datei_ersetzen($ziel, $r['bild'])) {
        ic_log('Zeitraffer: das Bild liess sich nicht schreiben: ' . $ziel);
        ic_merker_setzen('timelapse', 'nicht schreibbar');
        return array(false, ic_uebersetzt('TEST.E_NICHT_SCHREIBBAR', array($ziel),
                                          'Das Bild liess sich nicht schreiben: ' . $ziel), '');
    }
    if (!empty($cfg['timestamp_image']) && $cfg['timestamp_image'] === 'on') {
        ic_zeitstempel_ins_bild($ziel);
    }
    ic_log('Zeitrafferbild aufgenommen: ' . basename($ziel) . ' (' . ic_byte(strlen($r['bild'])) . ')');
    ic_merker_setzen('timelapse', basename($ziel));
    if (ic_mqtt_an()) {
        ic_mqtt_senden('timelapse', json_encode(array(
            'timestamp' => date('d.m.Y-H:i:s'), 'file' => basename($ziel))));
    }

    /* Zeitraffer-Video im Hintergrund neu erzeugen. */
    if (!empty($cfg['timelapse_video']) && $cfg['timelapse_video'] === 'on') {
        $ffmpeg = ic_programm('ffmpeg');
        if (!$ffmpeg) {
            ic_log_gebremst('tlvideo', 'Das Zeitraffer-Video wurde angefordert, aber '
                . 'ffmpeg ist nicht installiert.');
        } else {
            $video = $o['timelapse'] . 'zeitraffer.mp4';
            // escapeshellarg auf das Muster ist hier RICHTIG: -pattern_type glob
            // laesst ffmpeg selbst aufloesen; eine Aufloesung durch die Shell
            // waere der Fehler.
            $cmd = escapeshellarg($ffmpeg) . ' -y -pattern_type glob -framerate 10 -i '
                 . escapeshellarg($o['timelapse'] . '*-timelapse.jpg')
                 . ' -vf ' . escapeshellarg('scale=trunc(iw/2)*2:trunc(ih/2)*2')
                 . ' -c:v libx264 -pix_fmt yuv420p ' . escapeshellarg($video);
            shell_exec($cmd . ' > /dev/null 2>&1 &');
            ic_log('Zeitraffer-Video wird neu erzeugt: ' . basename($video));
        }
    }
    return array(true, basename($ziel), $ziel);
}

/**
 * Objekterkennung an einem Bild.
 *
 * Steht hier und nicht in getpicture.php, weil sie an ZWEI Stellen gebraucht
 * wird: beim Klingeln und bei der Aufnahme im Takt. Der Hinweistext der
 * Takteinstellung sagt "mit Objekterkennung, falls sie eingeschaltet ist" -
 * und ein Satz, der eine Eigenschaft zusichert, ist kein Beleg dafuer. Also
 * bekommt der Takt dieselbe Funktion wie die Klingel.
 *
 * DeepStack / CodeProject.AI-kompatibel. Rueckgabe: leeres Feld, wenn
 * ausgeschaltet, nicht erreichbar oder ohne Fund; sonst
 * array('objects' => [...], 'count' => n).
 */
function ic_ki_erkennen($bilddatei, $frist = IC_KI_FRIST)
{
    $cfg = ic_config();
    if (empty($cfg['ai_enable']) || $cfg['ai_enable'] !== 'on'
        || empty($cfg['ai_url'])
        || !@is_file($bilddatei)) {
        return array();
    }
    /* BERICHTIGT 04.09.2026 (2.2.6): die Wache bleibt - php-curl ist nicht
     * garantiert geladen -, aber sie schweigt nicht mehr. */
    if (!function_exists('curl_init')) {
        ic_log_gebremst('curl_ki', 'Die Objekterkennung ist eingeschaltet, aber die '
            . 'PHP-Erweiterung curl fehlt - es wird nichts erkannt. '
            . 'Abhilfe: sudo apt install php-curl');
        return array();
    }
    /* NEU 2.2.23 (E13): $frist - wartet eine Klingel-Meldung auf das Ergebnis, hoechstens 5 s (IC_KI_FRIST_MELDUNG);
     * sonst wie bisher 15 s. Seit 2.2.23 laeuft die Erkennung erst NACH der Antwort an Loxone. */
    $frist = max(1, (int) $frist);
    $minconf = (isset($cfg['ai_minconf']) && is_numeric($cfg['ai_minconf']))
             ? ((float) $cfg['ai_minconf']) / 100 : 0.5;
    $ch = curl_init($cfg['ai_url']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $frist);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(3, $frist));
    curl_setopt($ch, CURLOPT_POSTFIELDS, array(
        'image' => new CURLFile($bilddatei, 'image/jpeg', basename($bilddatei)),
        'min_confidence' => $minconf,
    ));
    $antwort = @curl_exec($ch);
    $fehler = curl_error($ch);
    if (PHP_VERSION_ID < 80000) { curl_close($ch); }
    if ($antwort === false || $antwort === '') {
        ic_log_gebremst('ki', 'Die Objekterkennung war nicht erreichbar: '
            . ($fehler !== '' ? $fehler : ic_uebersetzt('TEST.E_KEINE_ANTWORT', array(), 'keine Antwort')));
        return array();
    }
    $daten = @json_decode((string) $antwort, true);
    if (!is_array($daten) || !isset($daten['predictions']) || !is_array($daten['predictions'])) {
        ic_log_gebremst('ki_form', 'Die Objekterkennung antwortete in einer Form, die '
            . 'dieses Plugin nicht kennt - erwartet wird ein Feld predictions.');
        return array();
    }
    $labels = array();
    foreach ($daten['predictions'] as $vorhersage) {
        if (isset($vorhersage['label'])) {
            $labels[] = $vorhersage['label'] . (isset($vorhersage['confidence'])
                ? ' (' . round($vorhersage['confidence'] * 100) . '%)' : '');
        }
    }
    return array('objects' => $labels, 'count' => count($labels));
}

/** Ein erkanntes Ergebnis veroeffentlichen - an EINER Stelle. */
function ic_ki_melden(array $ai)
{
    if (!$ai || !ic_mqtt_an()) { return false; }
    ic_mqtt_senden('ai', json_encode($ai));
    ic_mqtt_senden('ai_count', (string) $ai['count']);
    return true;
}

/**
 * Aufnahme in festem Takt.
 *
 * Der letzte offene Punkt der Wunschliste im README ("Bild alle X Sekunden").
 * Der Takt steht in Minuten, weil der Cron minuetlich laeuft - eine kuerzere
 * Angabe waere eine Zahl, die nichts bewirkt.
 *
 * Ab Werk AUS: eine Aufnahme alle paar Minuten fuellt das Archiv, und das
 * soll niemand nach einem Update ungefragt vorfinden.
 */
function ic_intervall_lauf()
{
    $cfg = ic_config();
    $min = isset($cfg['intervall_min']) && is_numeric($cfg['intervall_min'])
         ? (int) $cfg['intervall_min'] : 0;
    if ($min < 1) { return array(false, '', ''); }
    $mk = ic_merker_lesen('intervall');
    if ($mk !== null && (time() - $mk['zeit']) < $min * 60 - 30) {
        return array(false, '', '');
    }
    $st = ic_stationen();
    if (!$st) { return array(false, 'Es ist keine Tuerstation eingerichtet.', ''); }
    ic_archiv_sicherstellen();
    $o = ic_archivordner();
    $r = ic_bild_holen($st[0]);
    if (!$r['ok']) {
        ic_log_gebremst('intervall', 'Intervallaufnahme: kein Bild - ' . $r['fehler']);
        ic_merker_setzen('intervall', 'kein Bild');
        return array(false, $r['fehler'], '');
    }
    $name = ic_archivdatei_anlegen($o['bild'], 'intervall');
    $ziel = $o['bild'] . $name;
    if ($name === '' || !ic_datei_ersetzen($ziel, $r['bild'])) {
        if ($name !== '') { @unlink($ziel); }
        return array(false, 'nicht schreibbar', '');
    }
    if (!empty($cfg['timestamp_image']) && $cfg['timestamp_image'] === 'on') {
        ic_zeitstempel_ins_bild($ziel);
    }
    // Dieselbe Erkennung wie beim Klingeln - der Hinweistext sagt sie zu.
    $ai = ic_ki_erkennen($ziel);
    if ($ai) {
        ic_ki_melden($ai);
        ic_log('Intervallaufnahme ' . basename($ziel) . ': ' . $ai['count']
            . ' Objekt(e) erkannt (' . implode(', ', $ai['objects']) . ')');
    }
    ic_merker_setzen('intervall', basename($ziel)
        . ($ai ? ', ' . $ai['count'] . ' Objekt(e)' : ''));
    return array(true, basename($ziel), $ziel);
}

/**
 * Das Archiv aufraeumen - nach Alter, Anzahl UND Platz.
 *
 * Die dritte Grenze ist neu: Anzahl ist ein schlechter Stellvertreter fuer
 * den Platz auf der Karte, weil ein Video und ein Bild sich um
 * Groessenordnungen unterscheiden.
 *
 * $probe = true loescht nichts und sagt nur, was geschaehe. Ein Trockenlauf,
 * der die Sprache des Ernstfalls spricht, waere eine stille Falschaussage -
 * deshalb steht in der Meldung ausdruecklich, dass nichts geloescht wurde.
 *
 * Rueckgabe: array(zahl, byte, zeilen)
 */
function ic_aufraeumen($probe = false)
{
    $g = ic_aufbewahrung();
    $o = ic_archivordner();
    $zeilen = array();
    $zahl = 0;
    $byte = 0.0;
    /* Seit 2.2.13 (O8) in der Sprache der Oberflaeche; ueber den Cron (ohne
     * Sprachdatei) deutsch wie bisher. */
    if ($g['tage'] <= 0 && $g['zahl'] <= 0 && $g['mb'] <= 0) {
        return array(0, 0, array(ic_uebersetzt('UI.CU_KEINE_GRENZE', array(),
            'Keine Grenze eingestellt - es wird nichts geloescht.')));
    }

    $gruppen = array(
        ic_uebersetzt('UI.CU_BILDER', array(), 'Bilder')
            => array($o['bild'], array('*.jpg'), $g['zahl']),
        ic_uebersetzt('UI.CU_VIDEOS', array(), 'Videos')
            => array($o['video'], array('*.avi', '*.jpg'), $g['zahl'] > 0 ? $g['zahl'] * 2 : 0),
        ic_uebersetzt('UI.CU_ZEITRAFFER', array(), 'Zeitraffer')
            => array($o['timelapse'], array('*.jpg'), $g['zahl']),
    );
    $jetzt = time();
    foreach ($gruppen as $name => $gr) {
        list($ordner, $muster, $hoechst) = $gr;
        $dateien = array();
        foreach ($muster as $m) {
            $f = glob($ordner . $m);
            if (is_array($f)) { $dateien = array_merge($dateien, $f); }
        }
        // Das Zeitraffer-Video ist ein Erzeugnis, kein Archivstueck.
        $dateien = array_values(array_filter($dateien, function ($d) {
            return basename($d) !== 'zeitraffer.mp4';
        }));
        if (!$dateien) { continue; }
        usort($dateien, function ($a, $b) {
            $ma = (int) @filemtime($a); $mb = (int) @filemtime($b);
            return $mb - $ma;   // neueste zuerst
        });
        foreach ($dateien as $i => $d) {
            $alt = ($g['tage'] > 0 && ($jetzt - (int) @filemtime($d)) > $g['tage'] * 86400);
            $zuviel = ($hoechst > 0 && $i >= $hoechst);
            if (!$alt && !$zuviel) { continue; }
            $gr_byte = (float) @filesize($d);
            if ($probe || @unlink($d)) {
                $zahl++;
                $byte += $gr_byte;
                if (count($zeilen) < 20) {
                    $zeilen[] = ic_uebersetzt($alt ? 'UI.CU_ZU_ALT' : 'UI.CU_UEBERZAEHLIG',
                        array($name, basename($d), ic_byte($gr_byte)),
                        $name . ': ' . basename($d) . ' (' . ic_byte($gr_byte) . ')'
                        . ($alt ? ' - zu alt' : ' - ueberzaehlig'));
                }
            }
        }
    }

    /* Die Platzgrenze zuletzt: sie greift auf das, was danach noch daliegt. */
    if ($g['mb'] > 0) {
        $grenze = $g['mb'] * 1048576;
        $alle = array();
        foreach (array($o['bild'] . '*.jpg', $o['video'] . '*.avi', $o['video'] . '*.jpg',
                       $o['timelapse'] . '*.jpg') as $m) {
            $f = glob($m);
            if (is_array($f)) { $alle = array_merge($alle, $f); }
        }
        $summe = 0.0;
        foreach ($alle as $d) { $summe += (float) @filesize($d); }
        if ($summe > $grenze) {
            usort($alle, function ($a, $b) {
                return (int) @filemtime($a) - (int) @filemtime($b);   // aelteste zuerst
            });
            foreach ($alle as $d) {
                if ($summe <= $grenze) { break; }
                $gr_byte = (float) @filesize($d);
                if ($probe || @unlink($d)) {
                    $summe -= $gr_byte;
                    $zahl++;
                    $byte += $gr_byte;
                    if (count($zeilen) < 30) {
                        $zeilen[] = ic_uebersetzt('UI.CU_PLATZ', array(basename($d), ic_byte($gr_byte)),
                            'Platz: ' . basename($d) . ' (' . ic_byte($gr_byte) . ')');
                    }
                }
            }
        }
    }

    if (!$probe) {
        ic_log('Archiv aufgeraeumt: ' . $zahl . ' Datei(en), ' . ic_byte($byte) . ' frei geworden.');
        ic_merker_setzen('cleanup', $zahl . ' Datei(en), ' . ic_byte($byte));
    }
    return array($zahl, $byte, $zeilen);
}

/**
 * Einen Code einloesen - der Abruf wird dabei mitgezaehlt.
 *
 * Rueckgabe: false (ungueltig, abgelaufen, verbraucht), '' (der Link gilt,
 * seine Bildkopie fehlt aber), 'letztes' (Link aus einer frueheren Fassung
 * ohne Bildkopie: wie bisher das letzte Bild) oder der Pfad der Bildkopie.
 * Seit 2.2.13 unter einer Sperre: bis 2.2.12 lasen, aenderten und schrieben
 * getpicture.php und bild.php die Liste ohne Sperre (code-Pruefer, Nicht
 * pruefbar, Wettlauf).
 */
function ic_bildlink_einloesen($code)
{
    if (!is_string($code) || !preg_match('/^[A-Za-z0-9]{10,40}$/', $code)) { return false; }
    $sperre = ic_bildlink_sperre();
    if ($sperre === false) { return false; }
    $liste = ic_bildlink_liste();
    $treffer = '';
    // In gleichbleibender Zeit vergleichen, wie beim Zugriffstoken.
    foreach ($liste as $c => $e) {
        if (hash_equals((string) $c, $code)) { $treffer = (string) $c; }
    }
    if ($treffer === '') {
        ic_sperre_frei($sperre);
        return false;
    }
    $e = $liste[$treffer];
    $liste[$treffer]['rest'] = (int) $e['rest'] - 1;
    ic_bildlink_schreiben($liste);
    ic_sperre_frei($sperre);
    if (!isset($e['bild'])) { return 'letztes'; }
    $pfad = ic_bildlink_ordner() . '/' . basename((string) $e['bild']);
    return @is_file($pfad) ? $pfad : '';
}


/**
 * Die Vorgabewerte - an EINER Stelle, fuer Oberflaeche UND Bibliothek.
 *
 * BERICHTIGT 04.09.2026 (2.2.6). Bis 2.2.5 stand die Liste allein in
 * index.php und fuellte nur die Anzeige; ic_aufbewahrung() hatte eigene
 * Ersatzwerte. Gemessen an einer frischen Anlage (data.json = {}): das
 * Formular zeigte "90 Tage", ic_aufbewahrung() lieferte tage=0, und
 * ic_aufraeumen() meldete "Keine Grenze eingestellt - es wird nichts
 * geloescht". Zwei Wahrheiten ueber dieselbe Einstellung; die Karte lief
 * voll, waehrend das Formular eine Grenze anzeigte.
 */
function ic_vorgaben()
{
    return array(
        'intercomip' => '', 'storage_path' => '', 'timelapse_time' => '12:00',
        'tv_ip' => '', 'tv_port' => '7676', 'ai_url' => '', 'ai_minconf' => '50',
        'cleanup_days' => '90', 'cleanup_count' => '', 'cleanup_mb' => '',
        'intervall_min' => '', 'standbild_pfad' => '/jpg/image.jpg',
        // 2.2.28 (IC-1): Neuinstallation ab Werk mit Token; was fuer eine bestehende Anlage gilt, sagt ic_schutz_wert().
        'bildweg' => 'strom', 'bild_oeffentlich' => '0',
        // 2.2.23 (E6): MQTT ab Werk AN - nur fuer Neuinstallationen; ein Update traegt "0" ein, wo der Schluessel fehlt.
        'mqtt_enable' => '1', 'mqtt_praefix' => '',
        // 2.2.23 (E2, Entscheidung 1): Befehle ueber MQTT und der zweite Haken (Foto MIT Meldung), ab Werk AUS.
        'befehle_mqtt_ein' => '0', 'befehle_mqtt_melden' => '0',
        'webhook1' => '', 'webhook2' => '', 'webhook3' => '', 'webhook4' => '',
        'videowebhook1' => '', 'videowebhook2' => '',
        'timestamp_image' => '', 'timestamp_video' => '', 'timelapse_enable' => '',
        'timelapse_video' => '', 'tv_enable' => '', 'ai_enable' => '',
        'archiv_schutz' => '1',
        'aktionstoken' => '',
        // Klingel-1 (seit 2.2.15, D): ab Werk AUS - eine eingerichtete
        // Anlage verhaelt sich nach dem Update wie vorher.
        'klingel_signal' => '', 'klingel_signal_ordner' => 'signalbot',
        'klingel_signal_token' => '', 'klingel_signal_an' => '',
        'klingel_sprache' => '', 'klingel_sprache_ordner' => 'sprachsteuerung',
        'klingel_sprache_token' => '',
        // Entscheidung 13: nur bei diesen Ausloesern (Komma-Liste).
        'klingel_ausloeser' => 'klingel',
        // 2.2.23 (V1, E13): nur melden, wenn die Objekterkennung etwas fand - ab Werk AUS, nie fuer "klingel".
        'klingel_nur_erkannt' => '',
        // Nr. 36 b (Stufe 2, F10): eigene Ansage ueber die gemeinsame Sprachausgabe; seit 2.2.25 ab Werk EIN (gilt nur fuer einen nie gespeicherten Block).
        'tts' => ansage_werk_block(),
        // 2.2.41: Meldungen an SignalBot ueber das gemeinsame Modul, ab Werk aus (der Weg klingel_signal bleibt daneben).
        'meldung' => meld_vorgaben(ic_meld_haken_vorgabe(), ic_meld_haken_vorgabe()),
        'schaubild' => schaubild_vorgaben(),
    );
}

/**
 * Einen Vorgabewert holen.
 *
 * Wer einen Ersatzwert braucht, holt ihn hier - nicht als Literal neben
 * der Lesestelle. Sonst entstehen wieder zwei Wahrheiten.
 */
function ic_vorgabe($schluessel, $ersatz = '')
{
    $v = ic_vorgaben();
    return array_key_exists($schluessel, $v) ? $v[$schluessel] : $ersatz;
}

/**
 * Die Schluessel, die zur Konfiguration gehoeren.
 *
 * Diese Linie hat KEINE Vorgabenfunktion: ic_config() gibt die data.json
 * roh zurueck, und die Ersatzwerte stehen verstreut an den Stellen, die
 * sie aus $_POST uebernehmen. Erfunden wird hier nichts - die Liste ist
 * gemessen an allen Stellen, die $ic_cfg[...] oder $ic_neu[...] anfassen.
 *
 * Wer hier einen Schluessel ergaenzt, muss ihn auch in der Oberflaeche
 * fuehren, sonst laesst die Sicherung etwas durch, das niemand setzt.
 */
function ic_sicherungsschluessel()
{
    return array(
        'ai_enable', 'ai_minconf', 'ai_url', 'aktionstoken',
        'archiv_schutz', 'befehle_mqtt_ein', 'befehle_mqtt_melden', 'bild_oeffentlich', 'bildweg',
        'cleanup_count', 'cleanup_days', 'cleanup_mb',
        'intercomip', 'intervall_min',
        'klingel_ausloeser', 'klingel_nur_erkannt', 'klingel_signal', 'klingel_signal_an', 'klingel_signal_ordner', 'klingel_signal_token',
        'klingel_sprache', 'klingel_sprache_ordner', 'klingel_sprache_token',
        'tts',
        'mqtt_enable', 'mqtt_praefix',
        'standbild_pfad', 'stationen', 'storage_path',
        'timelapse_enable', 'timelapse_time', 'timelapse_video',
        'timestamp_image', 'timestamp_video',
        'tv_enable', 'tv_ip', 'tv_port',
        'videowebhook1', 'videowebhook2',
        'webhook1', 'webhook2', 'webhook3', 'webhook4',
    );
}

/**
 * 2.2.35: Die Beschreibung dieser Linie fuer das gemeinsame Sicherungsmodul
 * (Werkzeuge/gemeinsam/sicherung.php, Auftrag des Hausherrn 12.11.2026, Welle 1,
 * Gruppe 5a). Lesen, Pruefen und Zurueckspielen macht das Modul; bis 2.2.34 stand
 * hier eine eigene Schleife (ic_sicherung_lesen()). Gemessen 15.11.2026 mit
 * Werkzeuge/sicherung_pruefstand.py --profil ist an 2.2.34: ein unbekannter
 * Schluessel oben wies die ganze Datei ab, eine Datei ohne Kennzeichen oder mit
 * dem eines anderen Plugins wurde gelesen wie eine eigene, und der Knopf
 * "Einstellungen zurueckspielen" wirkte ohne Haken.
 *
 * Kennzeichen: seit 2.2.6 schrieb der Knopf _plugin = "Intercom (LoxBerry)" (gemessen
 * an allen Fassungen 2.2.3 bis 2.2.34) - mit Leerzeichen und Klammern keine
 * Namensform, die das Modul annimmt. Seit 2.2.35 traegt die Datei den Namen des
 * Repositorys (Regeln/05, Punkt 1); das alte Kennzeichen steht in
 * 'kennzeichen_frueher' und wird weiter angenommen. 2.2.3 bis 2.2.5 schrieben keinen
 * Kopf; eine solche Datei ist nicht sicher von einer fremden zu unterscheiden und
 * wird abgewiesen (Entscheidung des Hausherrn 12.11.2026).
 *
 * Wie bisher (Regeln/05 Punkt 7): bekannt ist jeder Schluessel aus
 * ic_sicherungsschluessel() und ansage_regeln; ein Schluessel, der in der Datei
 * fehlt, behaelt seinen geltenden Wert und wird genannt ('fehlt' => 'behalten'
 * fuer alle, aus dem geltenden Stand ic_sicherung_stand()); jeder Wert geht durch
 * ic_wert_pruefen() bzw. ic_stationen_mangel(), die Sprachausgabe durch
 * ansage_wert_pruefen(); eine Datei mit Sprechtoken wird abgewiesen; ein leeres
 * Token laesst das geltende stehen (Regel 3 des Moduls); eine halb gueltige Datei
 * aendert nichts. Der Vermerk ansage_token_herkunft kommt nie aus einer Datei.
 * Uebergangsregel (E6, seit 2.2.23): fehlt mqtt_enable in einer Sicherung einer
 * Fassung vor 2.2.23 (oder ohne _fassung), gilt "0" wie beim Update
 * (ic_sicherung_vorbehandeln()).
 */
function ic_sicherung_beschreibung()
{
    $p = ic_paths();
    $v = ic_vorgaben();
    $vorgaben = array();
    foreach (ic_sicherungsschluessel() as $k) {
        $vorgaben[$k] = array_key_exists($k, $v) ? $v[$k] : array();     // stationen: keine Vorgabe, leere Liste
    }
    $vorgaben['ansage_regeln'] = ansage_regeln_vorgaben();
    $vorgaben['meldung'] = $v['meldung'];     // 2.2.41: aeltere Sicherungen kennen den Block nicht - er behaelt den geltenden Wert
    $vorgaben['schaubild'] = $v['schaubild'];
    $tts = ic_sicherung_tts_namen();
    $schluessel = array(
        'schaubild' => schaubild_sicherung_knoten(array('t' => 'ic_sicherung_t')),
        'tts' => sicherung_block($tts, array('ziele' => sicherung_liste(array('art', 'wo', 'laut', 'sprache', 'ein'))
                                                        + array('fehlt' => 'behalten')))
                 + array(
                     'sichern' => 'ansage_sicherung_bereinigen',
                     'pruefen' => function ($w, $k = '', $neu = null, $roh = null) {
                         /* Nr. 36 b: eine Sicherung dieses Plugins traegt nie ein Sprechtoken - traegt die Datei eines,
                          * wird sie abgewiesen. Gemessen am Block der DATEI, denn Regel 3 des Moduls setzt ein leeres
                          * Feld vorher auf den geltenden Wert. */
                         $tm = ansage_sicherung_mangel($roh);
                         if ($tm) {
                             return sprintf(ic_sicherung_t('UI.SICH_TTS_TOKEN'), ic_e(implode(', ', $tm)));
                         }
                         $tg = '';
                         if (ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $tg, ic_ansage_modi()) === null) {
                             return sprintf(ic_sicherung_t('UI.SICH_TTS'), ic_e(ansage_kennung_text($tg, ic_ansage_k())));
                         }
                         return '';
                     },
                     'wandeln' => function ($w) {
                         $g = '';
                         return ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $g, ic_ansage_modi());
                     }),
        'meldung' => meld_sicherung_knoten(ic_meld_anlaesse(), ic_meld_k()),     // 2.2.41
        'ansage_regeln' => sicherung_block(array_keys(ansage_regeln_vorgaben())) + array(
            'pruefen' => function ($w) {
                $g = '';
                return ansage_regeln_wert($w, $g) === null ? ic_e(ic_sicherung_t('UI.ANSAGE_NAME')) : '';
            },
            'wandeln' => function ($w) {
                $g = '';
                return ansage_regeln_wert($w, $g);
            }),
        /* Ohne Zuordnungsschluessel: eine Station hat am Ziel kein sicher bestimmbares Gegenstueck (Regeln/05, Regel 3
         * greift in der Liste nicht) - wie bis 2.2.34 wird die Liste als Ganzes uebernommen. */
        'stationen' => sicherung_liste(array('name', 'ip', 'user', 'pass', 'ms', 'standbild')) + array(
            'pruefen' => function ($w) {
                $t = array();
                foreach (ic_stationen_mangel($w) as $sp) {
                    $t[] = sprintf(ic_sicherung_t('UI.SICH_STATION'), (int) $sp[0], ic_e((string) $sp[1]));
                }
                return $t;
            }),
    );
    foreach (array_keys($vorgaben) as $k) {
        if (!isset($schluessel[$k])) { $schluessel[$k] = array(); }
        $schluessel[$k]['fehlt'] = 'behalten';
    }
    return array(
        'kennzeichen' => 'LoxBerry-Plugin-Intercom',
        'kennzeichen_frueher' => array('Intercom (LoxBerry)'),
        /* Der Kopftext wie bis 2.2.34. */
        'hinweis' => 'Diese Datei enthaelt das Zugriffstoken und die '
                   . 'Zugangsdaten der Tuerstationen, gegebenenfalls auch die Token '
                   . 'fuer SignalBot und Sprachsteuerung. Wie ein Passwort behandeln. '
                   . 'Die Sprechtoken der Sprachausgabe sind nie enthalten.',
        /* _fassung aus der Plugin-Datenbank bzw. plugin.cfg (sicherung_fassung_lesen()). */
        'home' => (string) $p['home'], 'ordner' => (string) $p['plugin'],
        'plugin_cfg' => dirname(dirname(__DIR__)) . '/plugin.cfg',
        'vorgaben' => $vorgaben,
        'schluessel' => $schluessel,
        'nie_aus_datei' => array('ansage_token_herkunft'),
        'pruefen' => function ($k, $w) {
            /* 2.2.41: kein Praefix auf einem gemeinsamen Bereich unter haus/ (Regeln/07) - wie im Formular. */
            if ($k === 'mqtt_praefix' && is_string($w) && hb_bereich(trim($w)) !== '') {
                return sprintf(ic_sicherung_t('UI.SICH_WERT'), ic_e((string) $k)) . ' '
                    . ic_e(sprintf(ic_sicherung_t('HAUSBEREICH.SICH_W'), hb_bereich(trim($w))));
            }
            return ic_wert_pruefen((string) $k, $w) ? '' : sprintf(ic_sicherung_t('UI.SICH_WERT'), ic_e((string) $k));
        },
        'vorbehandeln' => 'ic_sicherung_vorbehandeln',
        'vorbereiten' => 'ic_sicherung_vorbereiten',
        'jetzt' => 'ic_sicherung_stand',
        't' => 'ic_sicherung_t',
    );
}

/** Modul 1.2.9: die Werte des Blocks tts, die die Sicherungsbeschreibung kennt (ohne die Liste ziele), an einer Stelle. */
function ic_sicherung_tts_namen()
{
    return array_merge(array_keys(ansage_werk_block()), ansage_geheim());
}

/** 2.2.35: Ein Text der Sprachdatei roh (wie ic_roh() der Oberflaeche); das Modul maskiert nur Namen. */
function ic_sicherung_t($schluessel)
{
    global $L;
    return isset($L[$schluessel]) ? (string) $L[$schluessel] : (string) $schluessel;
}

/**
 * 2.2.35: Die Uebergangsregel E6 (seit 2.2.23, bis 2.2.34 in ic_sicherung_lesen()),
 * Rueckruf 'vorbehandeln' des Moduls: MQTT ist ab Werk an - eine Sicherung aus
 * einer Fassung vor 2.2.23 ohne mqtt_enable stammt von einer Anlage, deren MQTT
 * aus war (alte Vorgabe "0"). Dann "0", wie beim Update (postupgrade.sh). Die
 * Meldung nennt den Schluessel als nach einer Uebergangsregel abgeleitet.
 */
function ic_sicherung_vorbehandeln($bereit, $jetzt, $daten)
{
    if (!array_key_exists('mqtt_enable', $daten)
        && (!isset($daten['_fassung']) || !is_string($daten['_fassung'])
            || version_compare($daten['_fassung'], '2.2.23', '<'))) {
        $bereit['mqtt_enable'] = '0';
    }
    return $bereit;
}

/**
 * 2.2.35: Vor dem Speichern (Rueckruf 'vorbereiten' des Moduls), wie bis 2.2.34:
 *  - der Block tts wird mit dem geltenden ergaenzt und vervollstaendigt, und die
 *    geltenden Sprechtoken bleiben (die Sicherung traegt keine); kam er nicht aus
 *    der Datei, steht dort schon der geltende;
 *  - mqtt_enable und timelapse_time stehen im geltenden Stand ausdruecklich
 *    (ic_sicherung_stand()); das Modul setzt fuer sie deshalb nie seine Vorgabe
 *    ein, die etwas anderes hiesse als ihr Fehlen.
 */
function ic_sicherung_vorbereiten($neu, $jetzt, $r)
{
    $jt = (is_array($jetzt) && isset($jetzt['tts']) && is_array($jetzt['tts'])) ? $jetzt['tts'] : array();
    /* Modul 1.2.9 (Bauform des Hausherrn 15.11.2026): aus dem geltenden Block kommt nur, was der Knoten tts nennt. Bis
     * 2.2.36 blieb ein Schluessel, den diese Fassung nicht kennt, stehen, ohne genannt zu werden; jetzt faellt er weg,
     * und das Modul nennt ihn. */
    $jt = array_intersect_key($jt, array_flip(array_merge(ic_sicherung_tts_namen(), array('ziele'))));
    if (!in_array('tts', $r['fehlt_behalten'], true) && isset($neu['tts']) && is_array($neu['tts'])) {
        list($tv) = ansage_vervollstaendigen($neu['tts'] + $jt);
        $neu['tts'] = ansage_sicherung_tokens_behalten($tv, $jt);
    }
    return $neu;
}

/**
 * 2.2.35: Der geltende Stand - fuer "Einstellungen sichern" und als Ziel beim
 * Zurueckspielen ('jetzt'): data.json, und fuer jeden fehlenden Schluessel aus
 * ic_vorgaben() der Wert, der fuer ihn gilt - wie ic_config_vervollstaendigen()
 * ihn eintraegt (bild_oeffentlich und archiv_schutz nach ic_schutz_wert(), die
 * uebrigen die Vorgabe). mqtt_enable traegt wie bis 2.2.34 den geltenden Wert
 * ausdruecklich (E6, seit 2.2.23: sonst hielte das Zurueckspielen die Sicherung
 * fuer eine alte, ohne Schluessel = aus); timelapse_time fehlend heisst "keine
 * Uhrzeit" und steht dann als "" darin - der Zeitraffer liest beides gleich
 * (isset() ... : ''), die Vorgabe "12:00" kaeme sonst beim Zurueckspielen hinein.
 */
function ic_sicherung_stand()
{
    $c = ic_config();
    if (!array_key_exists('mqtt_enable', $c)) { $c['mqtt_enable'] = ic_mqtt_an() ? '1' : '0'; }
    foreach (ic_vorgaben() as $k => $w) {
        if (array_key_exists($k, $c)) { continue; }
        $c[$k] = ($k === 'bild_oeffentlich' || $k === 'archiv_schutz') ? ic_schutz_wert($c, $k)
               : ($k === 'timelapse_time' ? '' : $w);
    }
    return $c;
}

/**
 * Ablegen und einen schlichten Wahrheitswert liefern.
 *
 * ic_config_speichern() gibt array($ok, $was) zurueck. Ein nicht-leeres
 * Array ist in PHP wahr - auch wenn $ok false ist. Wer das Paar direkt in
 * ein if schreibt, meldet jeden Schreibfehler als Erfolg.
 */
function ic_config_ablegen($cfg)
{
    $r = ic_config_speichern($cfg);
    return is_array($r) ? (bool) $r[0] : (bool) $r;
}

/* Aus vier Oberflaechendateien hierher zusammengefuehrt. Sie trugen
 * dieselbe Definition Wort fuer Wort - und ohne function_exists-Schutz;
 * zwei davon gleichzeitig geladen haetten die Seite zerlegt. Solange die
 * Uebersetzung nur in den Oberflaechen stand, liess sich ausserdem keine
 * Bibliotheksfunktion einzeln pruefen, die sie benutzt. */
function ic_txt($schluessel)
{
    global $L;
    return isset($L[$schluessel]) ? ic_e($L[$schluessel]) : $schluessel;
}

/* ==================================================================
 * Seit 2.2.13 (Durchgang 30.09.2026)
 * ================================================================== */

/**
 * Ein Sprachwert UNMASKIERT mit Einsetzungen - oder der Ersatz (O8).
 *
 * Fuer Meldungen, die die Bibliothek erzeugt: in der Oberflaeche ist $L
 * geladen, und der Satz kommt in deren Sprache; ueber den Cron und am
 * Endpunkt gibt es kein $L, dort bleibt der deutsche Ersatz. Wer das Ergebnis
 * in HTML ausgibt, maskiert es selbst.
 */
function ic_uebersetzt($schluessel, array $args, $ersatz)
{
    global $L;
    if (!is_array($L) || !isset($L[$schluessel]) || !is_string($L[$schluessel])) {
        return $ersatz;
    }
    if (!$args) { return $L[$schluessel]; }
    try {
        $t = @vsprintf($L[$schluessel], $args);
    } catch (\Throwable $e) {
        return $ersatz;
    }
    return is_string($t) ? $t : $ersatz;
}

/** Ein Sprachwert unmaskiert ohne Einsetzungen - fuer die Loxone-Vorlagen (O8). */
function ic_sprachwert($schluessel, $ersatz)
{
    return ic_uebersetzt($schluessel, array(), $ersatz);
}

/** Eine blockierende Sperre mit Frist; Rueckgabe Dateizeiger oder false. */
function ic_sperre_warten($datei, $sekunden = 10)
{
    $fh = @fopen($datei, 'c');
    if ($fh === false) { return false; }
    $ende = microtime(true) + $sekunden;
    while (!@flock($fh, LOCK_EX | LOCK_NB)) {
        if (microtime(true) > $ende) {
            @fclose($fh);
            return false;
        }
        usleep(50000);
    }
    return $fh;
}

function ic_sperre_frei($fh)
{
    if (is_resource($fh)) {
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }
}

/** Das Bild, das bild.php gerade als letztes ausliefern wuerde: array(pfad, quelle). */
function ic_letztes_bild_pfad()
{
    $p = ic_paths();
    if (@is_file($p['datadir'] . '/lastpicture.jpg')) {
        return array($p['datadir'] . '/lastpicture.jpg', 'datei');
    }
    if (@is_file($p['html'] . '/lastpicture.jpg')) {
        return array($p['html'] . '/lastpicture.jpg', 'offene-kopie');
    }
    $a = ic_archiv_neuestes_bild();
    return $a !== '' ? array($a, 'archiv') : array('', '');
}

/* ------------------------------------------------------------------
 * C1: Archiv kopieren und nachzaehlen
 * ------------------------------------------------------------------ */

/**
 * Ein Kopiergang: cp -rn, danach JEDE Datei der Quelle im Ziel mit derselben
 * Groesse. Die Zaehlung entscheidet, nicht allein der Rueckgabewert: neuere
 * coreutils melden bei -n auch fuer eine uebersprungene, schon vorhandene
 * Datei einen Fehler. Beides steht im Protokoll.
 */
function ic_archiv_kopieren($quelle, $ziel)
{
    $o = array();
    $rc = 1;
    @exec('cp -rn ' . escapeshellarg($quelle) . '/. ' . escapeshellarg($ziel) . '/ 2>&1', $o, $rc);
    list($n, $fehlt) = ic_archiv_vergleich($quelle, $ziel);
    if ($n < 0 || $fehlt > 0) {
        ic_log('Speicherort: das Kopieren nach ' . $ziel . ' ist gescheitert (cp endete mit ' . $rc
            . ($o ? ': ' . substr(str_replace(array("\r", "\n"), ' ', (string) $o[0]), 0, 160) : '')
            . '; ' . ($n < 0 ? 'die Quelle liess sich nicht lesen' : $fehlt . ' von ' . $n
            . ' Dateien fehlen im Ziel oder weichen ab') . '). Das Archiv bleibt, wo es ist; '
            . 'es wurde nichts geloescht.');
        return false;
    }
    return true;
}

/** Zaehlung Quelle gegen Ziel: array(Dateien der Quelle, davon fehlend/abweichend); -1 = unlesbar. */
function ic_archiv_vergleich($quelle, $ziel)
{
    $n = 0;
    $fehlt = 0;
    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($quelle, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile()) { continue; }
            $n++;
            $rel = substr($f->getPathname(), strlen(rtrim($quelle, '/')) + 1);
            $z = rtrim($ziel, '/') . '/' . $rel;
            clearstatcache(true, $z);
            if (!@is_file($z) || @filesize($z) !== $f->getSize()) { $fehlt++; }
        }
    } catch (\Exception $e) {
        return array(-1, 0);
    }
    return array($n, $fehlt);
}

/* ------------------------------------------------------------------
 * C2/C4: laufende Videoaufzeichnung, interner Aufruf ohne Token
 * ------------------------------------------------------------------
 * getvideo.php legt die Marke vor dem Start an: Start, Dauer, PID, Datei und
 * Station. Sie ist die Sperre ueber die LAUFZEIT von ffmpeg (verfaellt nach
 * Dauer + 60 s) und zugleich der Ausweis fuer die beiden internen Aufrufe:
 * ffmpeg liest den Strom ueber mjpgproxy.php?intern=1, die Rueckmeldung ruft
 * videowebhook.php?intern=1&file=... - beide OHNE Zugriffstoken, nur von
 * 127.0.0.1, nur waehrend dieser Aufzeichnung, der Strom nur ein einziges
 * Mal. Bis 2.2.12 stand das Token bis zu 300 s in der Prozessliste, lesbar
 * fuer jeden Benutzer (code-Pruefer, Befund 6).
 */
function ic_videolauf_datei()
{
    return ic_paths()['datadir'] . '/.video_lauf.json';
}

/** Die Marke, solange sie gilt (Start + Dauer + $nachlauf s), sonst null. */
function ic_videolauf_lesen($nachlauf = 60)
{
    $f = ic_videolauf_datei();
    clearstatcache(true, $f);
    if (!@is_file($f)) { return null; }
    $d = json_decode((string) @file_get_contents($f), true);
    if (!is_array($d) || !isset($d['start'], $d['dauer'])) { return null; }
    if (time() > (int) $d['start'] + (int) $d['dauer'] + (int) $nachlauf) { return null; }
    return $d;
}

function ic_videolauf_setzen(array $d)
{
    $js = json_encode($d);
    return $js !== false && ic_datei_ersetzen(ic_videolauf_datei(), $js, 0600);
}

/** Die Rueckmeldung ist da: Marke weg, wenn sie zu dieser Datei gehoert. */
function ic_videolauf_ende($datei)
{
    $d = ic_videolauf_lesen(600);
    if ($d !== null && isset($d['datei']) && (string) $d['datei'] === (string) $datei) {
        @unlink(ic_videolauf_datei());
    }
}

/** Kommt der Aufruf vom eigenen Rechner? */
function ic_von_hier()
{
    $a = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    return $a === '127.0.0.1' || $a === '::1';
}

/**
 * Darf dieser interne Aufruf ohne Token herein? $zweck 'proxy' (einmal, mit
 * passender Station) oder 'hook' (mit passendem Dateinamen).
 */
function ic_intern_erlaubt($zweck, $datei = '')
{
    if (!ic_von_hier()) { return false; }
    $sperre = ic_sperre_warten(ic_videolauf_datei() . '.sperre', 5);
    if ($sperre === false) { return false; }
    $ok = false;
    $d = ic_videolauf_lesen($zweck === 'hook' ? 600 : 60);
    if ($d !== null && $zweck === 'proxy' && empty($d['proxy'])) {
        $st = (isset($_GET['station']) && is_string($_GET['station'])) ? $_GET['station'] : '';
        if ((string) (isset($d['station']) ? $d['station'] : '') === $st) {
            $d['proxy'] = time();
            $ok = ic_videolauf_setzen($d);
        }
    } elseif ($d !== null && $zweck === 'hook' && $datei !== '' && isset($d['datei'])) {
        $ok = hash_equals((string) $d['datei'], (string) $datei);
    }
    ic_sperre_frei($sperre);
    return $ok;
}

/* ==================================================================
 * Livebild: Grenzen (NEU, Intercom-a1, Entscheidung 16 vom 30.09.2026)
 *
 * Bis 2.2.17 lief ein Abruf von mjpgproxy.php ohne Ende (set_time_limit(0)),
 * und jeder Abrufer hielt einen eigenen Strom zur Tuerstation offen - ein
 * vergessener Browserreiter oder ein Programm, das den Strom dauernd
 * mitschneidet, belegte Station und LoxBerry beliebig lange. Jetzt:
 * hoechstens 600 s je Abruf, hoechstens 3 gleichzeitige Leser. Der vierte
 * bekommt HTTP 503 mit Grund und Retry-After statt eines stillen Abbruchs.
 *
 * FEST, KEINE EINSTELLUNG: die Entscheidung nennt beide Grenzen ohne
 * Ausnahme. Eine Einstellung haette den Schutz abschaltbar gemacht und
 * braeuchte Formular, Pruefung, Sicherung und X-3 dazu - fuer einen Wert, den
 * niemand begruendet aendern muss. Wer laenger schaut, laedt neu.
 *
 * Die Aufzeichnung (ffmpeg aus getvideo.php ueber ?intern=1, hoechstens 300 s)
 * belegt keinen Leserplatz: eine Aufnahme beim Klingeln darf nie daran
 * scheitern, dass drei Leser zusehen. Die Zeitgrenze gilt auch fuer sie.
 * ================================================================== */

/** Die Grenzen des Livebilds: array(Sekunden je Abruf, gleichzeitige Leser). */
function ic_livebild_grenzen()
{
    return array(600, 3);
}

/** Der Sperrname eines Leserplatzes (1 bis Hoechstzahl). */
function ic_livebild_platzname($nr)
{
    return 'livebild' . (int) $nr;
}

/**
 * Einen Leserplatz nehmen. Rueckgabe array(Dateizeiger, Platz, Grund):
 * Dateizeiger false und Grund 'voll' (alle Plaetze belegt) oder 'sperre'
 * (die Sperrdatei liess sich nicht oeffnen - faellt GESCHLOSSEN aus, wie
 * ic_sperre_belegt()). Der Dateizeiger muss bis zum Ende des Abrufs
 * festgehalten werden; mit dem Ende des Prozesses ist der Platz frei - auch
 * wenn der Prozess abstuerzt.
 */
function ic_livebild_platz()
{
    list(, $max) = ic_livebild_grenzen();
    $kaputt = false;
    for ($i = 1; $i <= $max; $i++) {
        $fh = @fopen(ic_sperre_datei(ic_livebild_platzname($i)), 'c');
        if ($fh === false) { $kaputt = true; continue; }
        if (@flock($fh, LOCK_EX | LOCK_NB)) {
            return array($fh, $i, '');
        }
        @fclose($fh);
    }
    return array(false, 0, $kaputt ? 'sperre' : 'voll');
}

/** Wie viele Leser gerade verbunden sind - ansehen, nicht nehmen (Reiter Test). */
function ic_livebild_leser()
{
    list(, $max) = ic_livebild_grenzen();
    $n = 0;
    for ($i = 1; $i <= $max; $i++) {
        if (ic_sperre_belegt(ic_livebild_platzname($i))) { $n++; }
    }
    return $n;
}

/**
 * Ein Webhook kam nicht an: gebremst ins Protokoll (NEU 2.2.13, M5).
 *
 * Genannt wird der NAME des Webhooks, nie seine Adresse - sie kann
 * Zugangsdaten tragen. Adressen in der Fehlermeldung von curl werden
 * unkenntlich gemacht. Wiederholt wird nicht (Dubletten beim Empfaenger;
 * Bauliste, "beim Bau so festgelegt").
 */
function ic_webhook_pruefen($name, $angekommen, $code, $fehler)
{
    $code = (int) $code;
    /* NEU 2.2.15 (Intercom-b1): je Webhook ein Merker "zuletzt angekommen"
     * und EIN Merker "letzter Fehler" (Name, Grund, Zeit) - daraus liest der
     * Reiter Test seine Zeile. Die Adresse steht in keinem von beiden. */
    if ($angekommen && $code >= 200 && $code < 300) {
        ic_merker_setzen('webhook_ok_' . ic_webhook_kennung($name), '1');
        return true;
    }
    ic_sprache_laden();
    $f = preg_replace('#[a-z][a-z0-9+.\-]*://\S+#i', '<Adresse>', (string) $fehler);
    $f = preg_replace('#[^\s/@]+:[^\s/@]*@#', '', $f);
    $ic_grund = ($code > 0 ? 'HTTP ' . $code : ic_uebersetzt('TEST.E_KEINE_ANTWORT', array(), 'keine Antwort'))
              . ($f !== '' ? ' (' . substr(str_replace("\t", ' ', $f), 0, 120) . ')' : '');
    ic_merker_setzen('webhookfehler', $name . "\t" . $ic_grund);
    ic_log_gebremst('webhook_' . preg_replace('/[^a-z0-9]/i', '', $name), $name . ' kam nicht an: '
        . ($code > 0 ? 'HTTP ' . $code : ic_uebersetzt('TEST.E_KEINE_ANTWORT', array(), 'keine Antwort')) . ($f !== '' ? ' (' . $f . ')' : '')
        . '. Es wird nicht wiederholt.');
    return false;
}

/* ------------------------------------------------------------------
 * O6: drei Zeilen fuer den Reiter Test
 * ------------------------------------------------------------------ */

/** Wie steht data.json? array(ok|leer|ohne|kaputt, pfad) */
function ic_config_lage()
{
    $datei = ic_paths()['config'] . '/data.json';
    if (!@is_file($datei)) { return array('leer', $datei); }
    $roh = (string) @file_get_contents($datei);
    $rest = preg_replace('/\s+/', '', $roh);
    if ($rest === '' || $rest === '{}' || $rest === '[]') { return array('leer', $datei); }
    $d = json_decode($roh, true);
    if (!is_array($d)) { return array('kaputt', $datei); }
    return ic_config_hat_inhalt($d) ? array('ok', $datei) : array('ohne', $datei);
}

/** Stehen die beiden Cron-Eintraege? */
function ic_pruefe_cron()
{
    $home = ic_paths()['home'];
    if ($home === '' || !@is_dir($home . '/system/cron')) {
        return ic_pz('unklar', 'TEST.F_CRON', 'TEST.A_UNKLAR');
    }
    $o = ic_plugin_ordner();
    $da = array();
    $fehlt = array();
    foreach (array('cron.01min', 'cron.daily') as $c) {
        $f = $home . '/system/cron/' . $c . '/' . $o;
        if (@is_file($f)) { $da[] = $f; } else { $fehlt[] = $f; }
    }
    return $fehlt
        ? ic_pz('fehl', 'TEST.F_CRON', 'TEST.A_CRON_NEIN', 'TEST.R_CRON', array(),
                array(implode(', ', $fehlt)))
        : ic_pz('ok', 'TEST.F_CRON', 'TEST.A_CRON_JA', '', array(), array(implode(', ', $da)));
}

/**
 * Tragen alle Formulare das Merkmal? Gezaehlt in den ausgelieferten Dateien:
 * jedes Formular-Tag gegen jeden Aufruf von ic_formularfelder() in einer
 * Ausgabezeile. Die gesuchten Formen stehen hier nur als Muster.
 */
function ic_pruefe_formulare()
{
    /* BERICHTIGT 2.2.23 (I14, Regeln/04 "Eine Pruefzeile, die die eigene Oberflaeche auszaehlt, liest ALLE ihre
     * Dateien"): BLOCKWEISE ueber index.php und ic_bereiche.php. Bis 2.2.22 zaehlte die Zeile <form gegen
     * ic_formularfelder() global ueber index.php, archive.php, videoarchive.php und live.php (die drei letzten sind
     * Weiterleitungen) - ein Formular ohne Merkmal fiel nicht auf, wenn ein anderes zwei trug, und ic_bereiche.php
     * fehlte. Jetzt muss in JEDEM Block <form ...>...</form> genau ein ic_formularfelder( stehen; ein <form ohne
     * </form> zaehlt als Block ohne Merkmal (Gedaechtnis "Formulartoken hinter </form>"). */
    $bloecke = 0;
    $gut = 0;
    $gelesen = 0;
    foreach (array('index.php', 'ic_bereiche.php') as $d) {
        $t = @file_get_contents(__DIR__ . '/' . $d);
        if ($t === false) { continue; }
        $gelesen++;
        $m = array();
        $n = preg_match_all('#<form\b.*?</form>#is', $t, $m);
        foreach ($m[0] as $b) {
            $bloecke++;
            if (preg_match_all('/<\?=\s*ic_formularfelder\(/', $b) === 1) { $gut++; }
        }
        $bloecke += max(0, preg_match_all('/<form\b/i', $t) - (int) $n);
    }
    if ($gelesen === 0) {
        return ic_pz('unklar', 'TEST.F_FORMULARE', 'TEST.A_UNKLAR');
    }
    return ($bloecke > 0 && $gut === $bloecke)
        ? ic_pz('ok', 'TEST.F_FORMULARE', 'TEST.A_FORMULARE', '', array(), array($gut, $bloecke))
        : ic_pz('fehl', 'TEST.F_FORMULARE', 'TEST.A_FORMULARE_NEIN', 'TEST.R_FORMULARE',
                array(), array($gut, $bloecke));
}

/* ------------------------------------------------------------------
 * O1: Einmalmeldung fuer PRG (Regeln/04, Raumklima 0.11.8)
 * ------------------------------------------------------------------
 * Jeder POST endet mit 303 auf index.php?tab=<reiter>; was er zu sagen hat,
 * liegt bis zum naechsten GET in data/plugins/<ordner>/einmalmeldung.json
 * (0600, hoechstens 120 s alt). Gelesen wird NUR beim GET, geloescht VOR der
 * Anzeige. Zugangsdaten stehen nie darin; ein befristeter Bildlink ist darin
 * genauso geschuetzt wie in bildlinks.json.
 */
function ic_einmal_datei()
{
    return ic_paths()['datadir'] . '/einmalmeldung.json';
}

function ic_einmal_schreiben(array $d)
{
    $d['zeit'] = time();
    $js = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $js !== false && ic_datei_ersetzen(ic_einmal_datei(), $js, 0600);
}

function ic_einmal_lesen()
{
    $f = ic_einmal_datei();
    if (!@is_file($f)) { return array(); }
    $roh = (string) @file_get_contents($f);
    @unlink($f);
    $d = json_decode($roh, true);
    if (!is_array($d) || !isset($d['zeit'])
        || (time() - (int) $d['zeit']) > 120 || (time() - (int) $d['zeit']) < -5) {
        return array();
    }
    return $d;
}

/* ==================================================================
 * Seit 2.2.15 (Verbesserungsbau Welle 1, 30.09.2026)
 * ================================================================== */

/* ------------------------------------------------------------------
 * Intercom-a2: leichte Stationsprobe im Minutentakt
 * ------------------------------------------------------------------
 * status/ok spiegelte ohne Aufnahme im Takt den letzten Stationskontakt,
 * gleich wie alt (Baubericht 2.2.13, Offen). Die Probe fragt die Station
 * einmal je Minute an, OHNE ein Bild zu holen und ohne Archivbild:
 *   bildweg standbild/auto  HEAD auf die Standbild-Adresse
 *   bildweg strom/auto      den Strom oeffnen, nur die Kopfzeilen lesen,
 *                           sofort schliessen
 * Zeitgrenze 3 s, keiner Umleitung folgen (C5), Zugangsdaten als Kopfzeile.
 * Kontakt heisst: 2xx. Ein 401 ist KEIN Kontakt - ein Bild gaebe es damit
 * auch nicht (dieselbe Lesart wie ic_bild_holen()).
 */

/** Die Standbild-Adresse einer Station (Pfad), an EINER Stelle. */
function ic_standbild_pfad(array $station)
{
    $cfg = ic_config();
    $pfad = $station['standbild'] !== '' ? $station['standbild']
          : ((isset($cfg['standbild_pfad']) && trim((string) $cfg['standbild_pfad']) !== '')
             ? trim((string) $cfg['standbild_pfad']) : '/jpg/image.jpg');
    if (substr($pfad, 0, 1) !== '/') { $pfad = '/' . $pfad; }
    return $pfad;
}

/** Eine Station anfragen, ohne ein Bild zu holen. Rueckgabe array(ok, grund). */
function ic_stationsprobe(array $station, $zeitgrenze = 3)
{
    $cfg = ic_config();
    $weg = isset($cfg['bildweg']) ? (string) $cfg['bildweg'] : 'strom';
    list($u, $pw) = ic_zugangsdaten($station);
    $kopf = array();
    if ($u !== '') { $kopf[] = 'Authorization: Basic ' . base64_encode($u . ':' . $pw); }
    $wege = array();
    if ($weg === 'standbild' || $weg === 'auto') { $wege[] = array('HEAD', ic_standbild_pfad($station)); }
    if ($weg !== 'standbild') { $wege[] = array('GET', '/mjpg/video.mjpg'); }
    $grund = '';
    foreach ($wege as $w) {
        $ctx = stream_context_create(array('http' => array(
            'method' => $w[0],
            'timeout' => $zeitgrenze,
            'ignore_errors' => true,
            'follow_location' => 0,
            'header' => implode("\r\n", $kopf),
        )));
        $f = @fopen('http://' . $station['ip'] . $w[1], 'r', false, $ctx);
        if ($f === false) {
            $grund = $w[0] . ' ' . $w[1] . ': nicht erreichbar';
            continue;
        }
        $code = ic_status_aus_kopf(ic_strom_kopfzeilen($f));
        @fclose($f);
        if ($code >= 200 && $code < 300) { return array(true, ''); }
        $grund = $w[0] . ' ' . $w[1] . ': HTTP ' . $code;
    }
    return array(false, $grund);
}

/**
 * Die Probe im Cron-Takt (timelapse.php). Nur mit MQTT - sie speist allein
 * status/ok. Nicht, wenn in diesem Takt schon ein Abruf lief (Klingel,
 * Aufnahme im Takt, Zeitraffer): dessen Merker ist dann juenger als 50 s.
 * Mehrere Stationen: Kontakt nur, wenn ALLE antworten.
 * Rueckgabe: true/false (Ergebnis), null (nicht geprobt).
 */
function ic_stationsprobe_lauf()
{
    $st = ic_stationen();
    if (!$st || !ic_mqtt_an()) { return null; }
    $mk = ic_merker_lesen('stationskontakt');
    if ($mk !== null && (time() - (int) $mk['zeit']) < 50) { return null; }
    $stumm = array();
    foreach ($st as $s) {
        list($ok, $grund) = ic_stationsprobe($s);
        if (!$ok) {
            $stumm[] = $s['name'];
            ic_log_gebremst('probe_' . preg_replace('/[^a-z0-9]/i', '', $s['name']),
                'Stationsprobe: "' . $s['name'] . '" antwortet nicht (' . $grund . ') - status/ok geht auf 0.');
        }
    }
    ic_merker_setzen('stationskontakt', $stumm ? "0\t" . implode(', ', $stumm) : '1');
    return !$stumm;
}

/* ------------------------------------------------------------------
 * Intercom-b1: der letzte Webhook-Fehler im Reiter Test
 * ------------------------------------------------------------------ */

/** Merkername eines Webhooks: "Video-Webhook 1" -> "VideoWebhook1". */
function ic_webhook_kennung($name)
{
    return preg_replace('/[^a-z0-9]/i', '', (string) $name);
}

/** Die Zeile "Letzter Webhook-Fehler" - aus den Merkern von ic_webhook_pruefen(). */
function ic_pruefe_webhooks()
{
    $cfg = ic_config();
    $namen = array('webhook1' => 'Webhook 1', 'webhook2' => 'Webhook 2', 'webhook3' => 'Webhook 3',
                   'webhook4' => 'Webhook 4', 'videowebhook1' => 'Video-Webhook 1',
                   'videowebhook2' => 'Video-Webhook 2');
    $eingetragen = 0;
    $zuletzt_ok = 0;
    foreach ($namen as $k => $n) {
        if (isset($cfg[$k]) && trim((string) $cfg[$k]) !== '') { $eingetragen++; }
        $m = ic_merker_lesen('webhook_ok_' . ic_webhook_kennung($n));
        if ($m !== null && $m['zeit'] > $zuletzt_ok) { $zuletzt_ok = (int) $m['zeit']; }
    }
    $f = ic_merker_lesen('webhookfehler');
    if ($f !== null) {
        $teile = explode("\t", (string) $f['text'], 2);
        $name = $teile[0];
        $grund = isset($teile[1]) ? $teile[1] : '?';
        $wann = date('d.m.Y H:i', (int) $f['zeit']);
        $schluessel = array_search($name, $namen, true);
        $ok = ic_merker_lesen('webhook_ok_' . ic_webhook_kennung($name));
        if ($ok !== null && (int) $ok['zeit'] >= (int) $f['zeit']) {
            return ic_pz('hinweis', 'TEST.F_WEBHOOKFEHLER', 'TEST.A_WEBHOOKFEHLER_BEHOBEN', '', array(),
                         array($name, $grund, $wann, date('d.m.Y H:i', (int) $ok['zeit'])));
        }
        if ($schluessel === false || !isset($cfg[$schluessel]) || trim((string) $cfg[$schluessel]) === '') {
            return ic_pz('hinweis', 'TEST.F_WEBHOOKFEHLER', 'TEST.A_WEBHOOKFEHLER_WEG', '', array(),
                         array($name, $grund, $wann));
        }
        return ic_pz('fehl', 'TEST.F_WEBHOOKFEHLER', 'TEST.A_WEBHOOKFEHLER', 'TEST.R_WEBHOOKFEHLER',
                     array(), array($name, $grund, $wann));
    }
    if ($eingetragen === 0) {
        return ic_pz('hinweis', 'TEST.F_WEBHOOKFEHLER', 'TEST.A_WEBHOOK_KEINER');
    }
    if ($zuletzt_ok === 0) {
        // Kein Haken fuer etwas, das nie lief (Klasse 8).
        return ic_pz('hinweis', 'TEST.F_WEBHOOKFEHLER', 'TEST.A_WEBHOOK_NOCH_NIE');
    }
    return ic_pz('ok', 'TEST.F_WEBHOOKFEHLER', 'TEST.A_WEBHOOK_OK', '', array(),
                 array(date('d.m.Y H:i', $zuletzt_ok)));
}

/* ------------------------------------------------------------------
 * Klingel-1 (D): Meldung ueber SignalBot, Ansage ueber die Sprachsteuerung
 * ------------------------------------------------------------------
 * Ab Werk AUS (vb_RAHMEN, D-Punkte). Der Weg ist der vorhandene
 * HTTP-Endpunkt der anderen Linie, gelesen in deren Quelltext:
 *   SignalBot 0.9.25       /plugins/<ordner>/index.php?token=..&aktion=senden
 *                          &text=..[&an=+49..]   -> "SIGNAL;OK=1;..."
 *   Sprachsteuerung 0.11.12 /plugins/<ordner>/index.php?token=..&aktion=sprechen
 *                          &text=..              -> "SET;OK=1;..."
 *   beide                  ?selftest=1&token=..  -> "SELFTEST;OK=1;TOKEN=OK"
 * Nie ueber deren Dateien. Gerufen wird ueber 127.0.0.1 und den Port des
 * LoxBerry-Webservers, ohne einer Umleitung zu folgen (das Token steht in der
 * Adresse). Fehlt die andere Linie oder schweigt sie: eine gebremste
 * Protokollzeile, ein Merker, der Reiter Test wird gelb - Bild, Archiv, MQTT
 * und Webhooks laufen wie ohne die Einstellung. Wiederholt wird nicht.
 */

/** Ein Plugin-Ordner: Kleinbuchstaben, Ziffern, _ und -. */
function ic_nachbar_ordner_gueltig($o)
{
    return is_string($o) && preg_match('/^[a-z0-9][a-z0-9_\-]{0,39}\z/', $o) === 1;
}

/** Die Textschluessel der Kopplung (die Haken pruefen sich wie jeder Haken). */
function ic_klingel_textschluessel()
{
    return array('klingel_ausloeser', 'klingel_signal_ordner', 'klingel_signal_token', 'klingel_signal_an',
                 'klingel_sprache_ordner', 'klingel_sprache_token');
}

/** EINE Pruefung fuer Formular und Zurueckspielen. Leerer Ordner = Vorgabe. */
function ic_klingel_wert_gueltig($schluessel, $wert)
{
    if (!is_string($wert) && !is_int($wert)) { return false; }
    $t = (string) $wert;
    if (substr($schluessel, -7) === '_ordner') {
        return $t === '' || ic_nachbar_ordner_gueltig($t);
    }
    if (substr($schluessel, -6) === '_token') {
        return preg_match('/^[A-Za-z0-9_.\-]{0,128}\z/', $t) === 1;
    }
    if ($schluessel === 'klingel_ausloeser') {
        // Namen wie im Parameter trigger, durch Komma getrennt; leer = nie.
        return $t === '' || preg_match('/^\s*[A-Za-z0-9_\-]{1,32}\s*(,\s*[A-Za-z0-9_\-]{1,32}\s*){0,19}\z/', $t) === 1;
    }
    if ($schluessel === 'klingel_signal_an') {
        // Dieselbe Form, die SignalBot selbst verlangt (sonst 400).
        return $t === '' || preg_match('/^\+[0-9]{6,20}\z/', $t) === 1;
    }
    return false;
}

/** Ordner der Nachbarlinie fuer 'signal' oder 'sprache'. */
function ic_klingel_ordner($art)
{
    $cfg = ic_config();
    $k = 'klingel_' . $art . '_ordner';
    $o = isset($cfg[$k]) ? trim((string) $cfg[$k]) : '';
    return ic_nachbar_ordner_gueltig($o) ? $o : (string) ic_vorgabe($k, '');
}

/** Ist die Kopplung eingeschaltet? */
function ic_klingel_an($art)
{
    $cfg = ic_config();
    return isset($cfg['klingel_' . $art]) && $cfg['klingel_' . $art] === 'on';
}

/**
 * Den Endpunkt einer anderen Linie rufen. Rueckgabe array(code, rumpf, fehler);
 * code 0 = keine Antwort. Die Adresse (mit Token) geht nirgends hin - nicht
 * ins Protokoll, nicht in die Fehlermeldung.
 */
function ic_nachbar_rufen($ordner, array $parameter, $zeitgrenze = 5)
{
    if (!ic_nachbar_ordner_gueltig($ordner)) { return array(0, '', 'Ordner unzulaessig'); }
    $port = ic_webport();
    $url = 'http://127.0.0.1' . ($port === 80 ? '' : ':' . $port) . '/plugins/' . $ordner
         . '/index.php?' . http_build_query($parameter, '', '&', PHP_QUERY_RFC3986);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $zeitgrenze,
            CURLOPT_CONNECTTIMEOUT => min(2, $zeitgrenze),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_USERAGENT => 'LoxBerry Intercom',
        ));
        $antwort = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $fehler = curl_error($ch);
        if (PHP_VERSION_ID < 80000) { curl_close($ch); }
    } else {
        $ctx = stream_context_create(array('http' => array(
            'method' => 'GET', 'timeout' => $zeitgrenze, 'ignore_errors' => true,
            'follow_location' => 0, 'user_agent' => 'LoxBerry Intercom')));
        $f = @fopen($url, 'r', false, $ctx);
        if ($f === false) {
            $antwort = false;
            $code = 0;
            $fehler = 'keine Verbindung';
        } else {
            $code = ic_status_aus_kopf(ic_strom_kopfzeilen($f));
            $antwort = (string) @stream_get_contents($f, 2000);
            @fclose($f);
            $fehler = '';
        }
    }
    $fehler = preg_replace('#[a-z][a-z0-9+.\-]*://\S+#i', '<Adresse>', (string) $fehler);
    return array($code, is_string($antwort) ? substr($antwort, 0, 2000) : '',
                 str_replace(array("\t", "\n", "\r"), ' ', $fehler));
}

/** Der Grund einer gescheiterten Kopplung in einer Zeile - ohne Adresse, ohne Token. */
function ic_klingel_grund($code, $rumpf, $fehler)
{
    if ((int) $code === 0) {
        return ic_uebersetzt('TEST.E_KEINE_ANTWORT', array(), 'keine Antwort') . ($fehler !== '' ? ' (' . substr($fehler, 0, 120) . ')' : '');
    }
    $g = preg_match('/(?:GRUND|ERR)=([A-Z_]{1,40})/', (string) $rumpf, $m) ? $m[1] : '';
    return 'HTTP ' . (int) $code . ($g !== '' ? ' ' . $g : '')
         . ((int) $code === 404 ? ' - ' . ic_uebersetzt('TEST.E_KEIN_PLUGIN', array(), 'Plugin nicht installiert oder anderer Ordner') : '');
}

/**
 * Die Sprachdatei am Endpunkt (Entscheidung 13: Text aus der Sprachdatei).
 * In der Oberflaeche ist $L schon geladen; am unangemeldeten Endpunkt wird
 * templates/plugins/<ordner>/lang/language_<sprache>.ini gelesen - so, wie
 * LBSystem::readlanguage() sie liest (Abschnitt.Schluessel, INI_SCANNER_RAW).
 * Fehlt die Datei der Sprache, die deutsche; fehlt auch die, bleibt $L leer
 * und ic_uebersetzt() nimmt den deutschen Ersatz.
 */
function ic_sprache_laden()
{
    global $L;
    if (is_array($L) && $L) { return; }
    $sprache = (class_exists('LBSystem', false) && method_exists('LBSystem', 'lblanguage'))
             ? strtolower((string) LBSystem::lblanguage()) : 'de';
    if (!preg_match('/^[a-z]{2}$/', $sprache)) { $sprache = 'de'; }
    $o = ic_paths()['home'] . '/templates/plugins/' . ic_plugin_ordner() . '/lang/';
    foreach (array_unique(array($sprache, 'de')) as $s) {
        $f = $o . 'language_' . $s . '.ini';
        if (!@is_file($f)) { continue; }
        $ini = @parse_ini_file($f, true, INI_SCANNER_RAW);
        if (!is_array($ini)) { continue; }
        $L = array();
        foreach ($ini as $abschnitt => $paare) {
            if (!is_array($paare)) { continue; }
            foreach ($paare as $k => $v) { $L[$abschnitt . '.' . $k] = (string) $v; }
        }
        return;
    }
}

/** Die Ausloeser, bei denen gemeldet wird (Entscheidung 13, Vorgabe "klingel"). */
function ic_klingel_ausloeser()
{
    $cfg = ic_config();
    $roh = array_key_exists('klingel_ausloeser', $cfg) ? (string) $cfg['klingel_ausloeser']
         : (string) ic_vorgabe('klingel_ausloeser', 'klingel');
    if (!ic_klingel_wert_gueltig('klingel_ausloeser', $roh)) { return array(); }
    $aus = array();
    foreach (explode(',', $roh) as $n) {
        $n = strtolower(trim($n));
        if ($n !== '') { $aus[] = $n; }
    }
    return $aus;
}

/** Wird bei diesem Aufruf gemeldet? Eingeschaltet UND Ausloeser in der Liste. */
function ic_klingel_gefragt($trigger)
{
    if (!ic_klingel_an('signal') && !ic_klingel_an('sprache') && !ic_ansage_an() && !ic_meld_aktiv()) { return false; }     // 2.2.41: auch fuer die Meldung an SignalBot
    return $trigger !== '' && in_array(strtolower((string) $trigger), ic_klingel_ausloeser(), true);
}

/**
 * Hoechstens eine Meldung je 60 s und Station (Entscheidung 13). Der Merker
 * wird unter einer Sperre gelesen und gesetzt; ist die Sperre nicht zu
 * bekommen, wird NICHT gemeldet (faellt geschlossen aus).
 */
function ic_klingel_bremse_frei($station)
{
    $d = ic_paths()['datadir'];
    if (!@is_dir($d)) { @mkdir($d, 0775, true); }
    $sperre = ic_sperre_warten($d . '/.klingel_bremse.sperre', 5);
    if ($sperre === false) { return false; }
    $name = 'klingelbremse_' . substr(md5((string) $station), 0, 12);
    $m = ic_merker_lesen($name);
    $frei = ($m === null || (time() - (int) $m['zeit']) >= 60 || (time() - (int) $m['zeit']) < -5);
    if ($frei) { ic_merker_setzen($name, (string) $station); }
    ic_sperre_frei($sperre);
    return $frei;
}

/** Der Meldetext aus der Sprachdatei - Klingel oder anderer Ausloeser, bei mehreren Stationen mit Namen. */
function ic_klingel_text($trigger, $station)
{
    ic_sprache_laden();
    $t = (strcasecmp($trigger, 'klingel') === 0 || $trigger === '')
       ? ic_uebersetzt('UI.KLINGEL_M_KLINGEL', array(), 'Es hat geklingelt')
       : ic_uebersetzt('UI.KLINGEL_M_AUSLOESER', array($trigger), 'Auslöser: ' . $trigger);
    if ($station !== '') {
        $t = ic_uebersetzt('UI.KLINGEL_M_STATION', array($t, $station), $t . ' (' . $station . ')');
    }
    return $t . '.';
}

/** Ergebnis festhalten: Merker immer, Protokoll bei Erfolg je Klingeln, bei Fehler gebremst. */
function ic_klingel_ergebnis($art, $name, $ok, $grund)
{
    if ($ok) {
        ic_merker_setzen('klingel_' . $art, "ok\t");
        ic_log('Klingel: Meldung an ' . $name . ' abgegeben.');
        return true;
    }
    ic_merker_setzen('klingel_' . $art, "fehler\t" . $grund);
    ic_log_gebremst('klingel_' . $art, 'Klingel: die Meldung an ' . $name . ' kam nicht an: ' . $grund
        . '. Das Klingeln selbst ist davon nicht betroffen; es wird nicht wiederholt.');
    return false;
}

/**
 * Nach dem Klingeln melden (getpicture.php, NACH der Antwort an Loxone).
 * $bildquelle ist DIESES Bild: der befristete Link wird daran gebunden (C11).
 * Leer heisst: der Bildabruf scheiterte - gemeldet wird trotzdem, ohne Bild
 * (Entscheidung 13). Rueckgabe: array(art => true|false) fuer die
 * eingeschalteten Wege; array('gebremst' => true), wenn die 60-s-Bremse griff;
 * leer, wenn nicht gefragt (aus oder Ausloeser nicht in der Liste).
 */
function ic_klingel_melden($station, $trigger, $mehrere, $bildquelle, $basis, $ai = null)
{
    $aus = array();
    if (!ic_klingel_gefragt((string) $trigger)) { return $aus; }
    /* V1 (seit 2.2.23, E13): "nur melden, wenn die Objekterkennung etwas gefunden hat" - ab Werk aus, NIE fuer den
     * Ausloeser klingel, und VOR der 60-s-Bremse (ein unterdruecktes Ereignis verbraucht sie nicht). Lief die
     * Erkennung nicht (aus, nicht erreichbar, fremde Antwort - $ai leer), wird gemeldet: eine Klingel-Meldung zu
     * verlieren wiegt schwerer als eine ueberfluessige (fail-open, nur ins Protokoll). */
    $cfg = ic_config();
    if (!empty($cfg['klingel_nur_erkannt']) && $cfg['klingel_nur_erkannt'] === 'on'
        && strcasecmp((string) $trigger, 'klingel') !== 0) {
        if (is_array($ai) && isset($ai['count']) && (int) $ai['count'] === 0) {
            ic_log('Klingel: Meldung fuer "' . $station . '" (Ausloeser ' . $trigger
                . ') unterdrueckt - die Objekterkennung fand nichts.');
            return array('nichts_erkannt' => true);
        }
        if (!is_array($ai) || !isset($ai['count'])) {
            ic_log_gebremst('nur_erkannt_ohne_ki', 'Klingel: "nur melden, wenn erkannt" ist an, aber die '
                . 'Objekterkennung lieferte kein Ergebnis (aus oder nicht erreichbar) - es wird trotzdem gemeldet.');
        }
    }
    if (!ic_klingel_bremse_frei($station)) {
        ic_log_gebremst('klingel_bremse_' . substr(md5((string) $station), 0, 12),
            'Klingel: Meldung fuer "' . $station . '" unterdrueckt - hoechstens eine je 60 s und Station.', 300);
        return array('gebremst' => true);
    }
    $sig = ic_klingel_an('signal');
    $spr = ic_klingel_an('sprache');
    $text = ic_klingel_text((string) $trigger, $mehrere ? (string) $station : '');
    /* V1 (seit 2.2.23): die erkannten Objekte, gefiltert, hoechstens 3 (ic_ki_kurz()). */
    $ki = ic_ki_satz($ai);
    if ($ki !== '') { $text .= ' ' . $ki; }
    if ($sig) {
        $tok = isset($cfg['klingel_signal_token']) ? (string) $cfg['klingel_signal_token'] : '';
        if ($tok === '') {
            $aus['signal'] = ic_klingel_ergebnis('signal', 'SignalBot', false, 'kein Token eingetragen');
        } else {
            $code = ((string) $bildquelle !== '') ? ic_bildlink_erzeugen(24, 5, (string) $bildquelle) : '';
            if ((string) $bildquelle === '') {
                $zusatz = ic_uebersetzt('UI.KLINGEL_M_OHNE_BILD', array(),
                                        'Ohne Bild: die Türstation lieferte keines.');
            } elseif ($code === '') {
                $zusatz = ic_uebersetzt('UI.KLINGEL_M_OHNE_LINK', array(),
                                        'Ohne Bild: der befristete Bildlink ließ sich nicht anlegen.');
            } else {
                $zusatz = ic_uebersetzt('UI.KLINGEL_M_BILD',
                    array($basis . 'bild.php?link=' . rawurlencode($code)),
                    'Bild (24 h, 5 Abrufe): ' . $basis . 'bild.php?link=' . rawurlencode($code));
            }
            $t = $text . ' ' . $zusatz;
            /* KEIN 'absender' an SignalBot: dort heisst das Feld etwas anderes (Rufnummernliste, sg_lib.php:290). */
            $p = array('token' => $tok, 'aktion' => 'senden', 'text' => $t);
            $an = isset($cfg['klingel_signal_an']) ? trim((string) $cfg['klingel_signal_an']) : '';
            if ($an !== '') { $p['an'] = $an; }
            list($c, $r, $f) = ic_nachbar_rufen(ic_klingel_ordner('signal'), $p, 5);
            $ok = ($c === 200 && strpos(ltrim($r), 'SIGNAL;OK=1') === 0);
            $aus['signal'] = ic_klingel_ergebnis('signal', 'SignalBot', $ok,
                                                 $ok ? '' : ic_klingel_grund($c, $r, $f));
        }
    }
    if ($spr) {
        $tok = isset($cfg['klingel_sprache_token']) ? (string) $cfg['klingel_sprache_token'] : '';
        if ($tok === '') {
            $aus['sprache'] = ic_klingel_ergebnis('sprache', 'Sprachsteuerung', false, 'kein Token eingetragen');
        } else {
            list($c, $r, $f) = ic_nachbar_rufen(ic_klingel_ordner('sprache'),
                array('token' => $tok, 'aktion' => 'sprechen', 'text' => $text), 5);
            $ok = ($c === 200 && strpos(ltrim($r), 'SET;OK=1') === 0);
            $aus['sprache'] = ic_klingel_ergebnis('sprache', 'Sprachsteuerung', $ok,
                                                  $ok ? '' : ic_klingel_grund($c, $r, $f));
        }
    }
    if (ic_ansage_an() || ic_meld_aktiv()) {     // 2.2.41: der Eintrag geht auch an SignalBot (gemeinsames Modul)
        /* Nr. 36 b (Stufe 2, F10): Intercom spricht selbst ueber die gemeinsame Sprachausgabe - derselbe Satz,
         * dieselben Ausloeser und dieselbe 60-s-Bremse. Ins Protokoll kommt nur das Ergebnis, nie der Text.
         * 2.2.25: dringend ohne Sperre (Entscheidung 01.11.2026), Nachtruhe gilt nicht, der Schalter "Ansagen aus" schon. Das Klingeln wartet nicht auf Lautsprecher. */
        $ar = ic_ansage_legen(array(array('schluessel' => 'klingel', 'text' => $text, 'dringend' => true, 'sperre_min' => 0)));
        if (ic_ansage_an()) {     // 2.2.41: die Zeile der Ansage nur, wenn die Ansage an ist (sonst legte nur die Meldung)
            $aus['ansage'] = ic_klingel_ergebnis('ansage', ic_uebersetzt('UI.ANSAGE_NAME', array(), 'Sprachausgabe'),
                $ar === 'gestartet', $ar === 'gestartet' ? '' : (string) $ar);
        }
    }
    return $aus;
}

/**
 * Die Zeile im Reiter Test. Mit Netz fragt sie den Selbsttest der anderen
 * Linie (loest dort nichts aus); ohne Netz liest sie den Merker des letzten
 * Klingelns. Gelb (unklar) heisst: eingeschaltet, aber die Kopplung traegt
 * nicht - das Klingeln selbst laeuft weiter.
 */
function ic_pruefe_klingel($art, $mit_netz = false)
{
    $frage = $art === 'signal' ? 'TEST.F_KLINGEL_SIGNAL' : 'TEST.F_KLINGEL_SPRACHE';
    if (!ic_klingel_an($art)) {
        return ic_pz('hinweis', $frage, 'TEST.A_KLINGEL_AUS');
    }
    $cfg = ic_config();
    $ordner = ic_klingel_ordner($art);
    $tok = isset($cfg['klingel_' . $art . '_token']) ? (string) $cfg['klingel_' . $art . '_token'] : '';
    if ($tok === '') {
        return ic_pz('unklar', $frage, 'TEST.A_KLINGEL_OHNE_TOKEN', 'TEST.R_KLINGEL');
    }
    if ($mit_netz) {
        list($c, $r, $f) = ic_nachbar_rufen($ordner, array('token' => $tok, 'selftest' => '1'), 5);
        if ($c === 200 && strpos(ltrim($r), 'SELFTEST;OK=1') === 0) {
            /* 2.2.33 (Nachtpruefung 12.11.2026, Bauart Pumpenwacht 1.0.23 pw_pruefe_signal()): bei SignalBot ab
             * 0.9.30 bleibt ?selftest=1 auch dann offen, wenn dort "HTTP-Endpunkt fuer Loxone annehmen" aus ist (ab
             * Werk aus, nach einem Update an) - dann weist SignalBot jedes "senden" mit HTTP 403 GRUND=ENDPUNKT_AUS
             * ab, und bis 2.2.32 stand hier trotzdem "antwortet" (gemessen gegen den Endpunkt von SignalBot 0.9.38).
             * Gefragt wird deshalb zusaetzlich die Statuszeile (aktion=status, abfragend, loest dort nichts aus);
             * sie unterliegt demselben Schalter. Beurteilt wird nur die Abweisung ENDPUNKT_AUS - eine aeltere
             * Fassung ohne den Schalter antwortet wie bisher. Die Sprachsteuerung weist schon den Selbsttest ab,
             * wenn ihr Haken aus ist; dort braucht es die zweite Frage nicht. */
            if ($art === 'signal') {
                list($c2, $r2, ) = ic_nachbar_rufen($ordner, array('token' => $tok, 'aktion' => 'status'), 5);
                if ($c2 === 403 && strpos((string) $r2, 'GRUND=ENDPUNKT_AUS') !== false) {
                    return ic_pz('unklar', $frage, 'TEST.A_KLINGEL_ENDPUNKT_AUS', 'TEST.R_KLINGEL_ENDPUNKT', array(),
                                 array($ordner));
                }
            }
            return ic_pz('ok', $frage, 'TEST.A_KLINGEL_ERREICHT', '', array(), array($ordner));
        }
        return ic_pz('unklar', $frage, 'TEST.A_KLINGEL_NICHT', 'TEST.R_KLINGEL', array(),
                     array($ordner, ic_klingel_grund($c, $r, $f)));
    }
    $m = ic_merker_lesen('klingel_' . $art);
    if ($m === null) {
        return ic_pz('hinweis', $frage, 'TEST.A_KLINGEL_NOCH_NIE', 'TEST.R_KLINGEL_NETZ', array(),
                     array($ordner));
    }
    $teile = explode("\t", (string) $m['text'], 2);
    if ($teile[0] === 'ok') {
        return ic_pz('ok', $frage, 'TEST.A_KLINGEL_ZULETZT', '', array(),
                     array($ordner, date('d.m.Y H:i', (int) $m['zeit'])));
    }
    return ic_pz('unklar', $frage, 'TEST.A_KLINGEL_GESCHEITERT', 'TEST.R_KLINGEL', array(),
                 array($ordner, isset($teile[1]) ? $teile[1] : '?', date('d.m.Y H:i', (int) $m['zeit'])));
}

/* ------------------------------------------------------------------
 * Sprachausgabe (Nr. 36 b, Stufe 2, Entwurf F10, seit 2.2.18)
 * ------------------------------------------------------------------
 * Intercom spricht selbst ueber die gemeinsame Sprachausgabe (sprachausgabe.php).
 * Der Weg ueber die Sprachsteuerung (klingel_sprache) bleibt daneben bestehen; sind
 * beide an, kommen zwei Ansagen - die Oberflaeche und der Reiter Test sagen es.
 */

/** Erlaubte Ausgabearten: alle des Moduls ausser 'audioserver' (kein Antwortweg zu Loxone). Bis 2.2.23 auch ohne
 *  'sonos4lox' (README 2.2.19: erst, wenn Sonos im Haus ist); seit 2.2.24 (Nachtwelle N8, Entscheidung
 *  Pflegewelle 22) Sonos4Lox und, ab Modul 1.1.4, SonoX - ab Werk nicht gewaehlt, ungemessen (kein Sonos im
 *  Haus); das Modul prueft Installation und Zone bzw. Raum. Weitere Ausgabeziele (Tabelle, 'ziele') seit 2.2.24
 *  mit Stamm 1.2.1 - ic_mit_zielen() unten; ohne Tabelle wie 1.1.4. Die Fassungspruefung schuetzt vor einer zuerst
 *  geladenen aelteren Abschrift (Modul 1.1.4, Kopf "Wer 'sonox' anbietet"). */
function ic_ansage_modi()
{
    $m = array('aus', 'musicserver', 'ms4h', 'custom', 'alexang', 'cc4lox', 'sonos4lox');
    if (version_compare(ANSAGE_FASSUNG, '1.1.4', '>=')) { $m[] = 'sonox'; }
    return $m;
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1): bietet diese Linie die Tabelle der weiteren Ausgabeziele an? Nur, wenn die
 *  geladene Abschrift sie kann - laden zwei Abschriften im selben Prozess, gilt die zuerst geladene. */
function ic_mit_zielen() {
    return version_compare(ANSAGE_FASSUNG, '1.2.0', '>=') && function_exists('ansage_ziele_html')
        && function_exists('ansage_ziele_pruefen') && function_exists('ansage_testknoepfe_html');
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1), X-2 mit flachen Schluesseln (name.N): die Felder der Tabelle heissen im
 *  Formular name[N] (N = 2..6, ansage_ziel_feldnamen()). ic_ziele_x2_name() macht daraus name.N (Beanstandung und
 *  Markierung), ic_ziele_x2_post() aus den gesammelten Eingaben wieder das POST der Tabelle (ziele_post). */
function ic_ziele_x2_name($n) {
    return is_string($n) ? (string) preg_replace('/^(tts_ziel_[a-z]+)\[([2-9])\]\z/', '$1.$2', $n) : $n;
}
function ic_ziele_x2_post(array $werte) {
    $p = array();
    foreach ($werte as $k => $v) {
        if (is_string($v) && preg_match('/^(tts_ziel_[a-z]+)\.([2-9])\z/', (string) $k, $m)) { $p[$m[1]][(int) $m[2]] = $v; }
    }
    return isset($p['tts_ziel_art']) ? $p : null;
}

/** Optionen fuer Formular-Baustein und Formular-Lesen. */
function ic_ansage_opt()
{
    return array('modi' => ic_ansage_modi());
}

/* ---------------- Sprachansagen: Regeln aus dem Stamm (2.2.25, Welle S2, Stamm sprachausgabe.php 1.3.2) ----------------
 *
 * Nachtruhe, Sperre und Schalter "Ansagen aus" stehen im Stamm. Ab Werk EIN: ansage_werk_block() in den Vorgaben, also nur fuer einen
 * nie gespeicherten Block; ein gespeicherter bleibt, auch 'aus'. Ein Minutenlauf und ein Dienst sprechen nie selbst: Sie legen den Anlass
 * in <Daten>/ansage_warte.json, ein abgekoppelter Sender (php -r, eigene Sperre) spricht und wartet auf die Lautsprecher.
 */

/** So alt darf ein wartender Anlass werden (nach einem Update oder Hang wird nichts Aufgestautes angesagt). */
if (!defined('IC_ANSAGE_HOECHSTALTER')) { define('IC_ANSAGE_HOECHSTALTER', 600); }

/** Die Regeln: gespeichert und gueltig, sonst aus einer alten Einstellung dieser Linie, sonst die Vorgabe (mit Nachtruhe). */
function ic_ansage_regeln($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    $g = '';
    if (isset($cfg['ansage_regeln'])) {
        $r = ansage_regeln_wert($cfg['ansage_regeln'], $g);
        return $r === null ? ansage_regeln_vorgaben() : $r;
    }
    $r = ansage_regeln_vorgaben();
    $p = ansage_regeln_wert($r, $g);
    return $p === null ? ansage_regeln_vorgaben() : $p;
}

/** Die Warteliste unter einer Dateisperre aendern: $fn(Liste) -> array(neue Liste, Ergebnis). */
function ic_ansage_warte($fn)
{
    $d = ic_paths()['datadir'];
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $f = $d . '/ansage_warte.json';
    $h = @fopen($f, 'c+');
    if ($h === false) { return null; }
    if (!flock($h, LOCK_EX)) { fclose($h); return null; }
    $alt = json_decode((string) stream_get_contents($h), true);
    list($neu, $erg) = call_user_func($fn, is_array($alt) ? $alt : array());
    rewind($h);
    ftruncate($h, 0);
    fwrite($h, (string) json_encode($neu));
    fflush($h);
    flock($h, LOCK_UN);
    fclose($h);
    @chmod($f, 0600);
    return $erg;
}

/**
 * Anlaesse hinlegen und den Sender starten; wartet auf nichts. $l: Eintraege fuer ansage_regel_sprechen() (schluessel, text, dringend,
 * sperre_min, nur_nach). Die Schale schliesst vor dem exec jede Deskriptor-Nummer ueber 2, sonst erbte der Sender die Sperren des Rufers.
 */
function ic_ansage_legen(array $l, $jetzt = null)
{
    if (!$l) { return 'nichts'; }
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    ic_ansage_warte(function ($alt) use ($l, $jetzt) {
        foreach ($l as $e) { $alt[] = $e + array('zeit' => $jetzt); }
        return array(array_slice($alt, -50), null);
    });
    $php = (defined('PHP_BINARY') && PHP_BINARY !== '' && is_executable(PHP_BINARY) && stripos(basename(PHP_BINARY), 'php') === 0 && stripos(basename(PHP_BINARY), 'fpm') === false) ? PHP_BINARY : 'php';
    $befehl = 'for f in /proc/$$/fd/*; do n=${f##*/}; [ "$n" -gt 2 ] 2>/dev/null && eval "exec $n>&-"; done; '
            . 'exec ' . escapeshellarg($php) . ' -r ' . escapeshellarg('chdir(dirname($argv[1])); $_SERVER["SCRIPT_FILENAME"] = $_SERVER["PHP_SELF"] = $argv[1]; require $argv[1]; ic_ansage_senden();') . ' -- ' . escapeshellarg(__FILE__);
    $aus = array();
    $rc = 1;
    @exec('bash -c ' . escapeshellarg($befehl) . ' </dev/null >/dev/null 2>&1 &', $aus, $rc);
    return $rc === 0 ? 'gestartet' : 'kein_start';
}

/** Das Sprechtoken aus Alexa-NG und Chromecast4lox uebernehmen (Stamm 1.3.1). Schreibt NUR bei einer Aenderung, nennt nie das Token. */
function ic_ansage_token_pflegen($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    list($neu, $her2, $g) = ansage_token_abgleich(ic_tts($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), ic_ansage_k());
    if (!$g) { return false; }
    $cfg = ic_config();
    $cfg['tts'] = $neu;
    $cfg['ansage_token_herkunft'] = $her2;
    if (!ic_config_speichern($cfg)[0]) { return false; }
    ic_log('Ansage: Sprechtoken uebernommen (' . implode(', ', $g) . ').');
    return true;
}

/** Der Block fuer Testansage und Pruefzeile: uebernommene Token aufgeloest. Nur im Speicher. */
function ic_ansage_vor_ort($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    return ansage_tafel_einreihen(ansage_token_fuer_lauf(ic_tts($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), ic_ansage_k()), ic_ansage_regeln($cfg), ic_ansage_k(), true);     // Stamm 1.4.0: die Tafel, wenn sie bereitsteht
}

/** Der Block fuer die Pruefzeile: nur die eingerichteten Ziele; ist keines eingerichtet, sagt die Zeile "aus" statt eines Kreuzes. */
function ic_ansage_pruefblock($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    $t = ic_tts($cfg);
    if ($t['mode'] === 'aus') { return $t; }
    list($b) = ansage_ziele_bereit(ic_ansage_vor_ort($cfg), ic_ansage_k());
    if ($b === null) { $t['mode'] = 'aus'; return $t; }
    return $b;
}

/** Die Lage im Reiter Test: Ziele, Nachtruhe, Schalter. Nur im geoeffneten Reiter (der Schalter fragt den Broker). */
function ic_ansage_lage_html($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    $k = ic_ansage_k();
    $o = array();
    foreach (ansage_regel_lage(ic_tts($cfg), ic_ansage_regeln($cfg), $k, true) as $z) {
        $o[] = '<div class="sm-hilfe">' . htmlspecialchars((string) $z[1], ENT_QUOTES, 'UTF-8') . '</div>';
    }
    return implode("\n", $o) . "\n";
}

/** Die Felder der Regeln fuer die Einmalmeldung (X-2). */
function ic_ansage_regel_felder(array $anlaesse = array())
{
    return ansage_regeln_x2_felder($anlaesse);
}

/**
 * Im Vorgang sprechen, wo der Rufer das Ergebnis braucht (Antwort an Loxone, Befehl): Regeln aus dem Stamm mit "dringend, ohne Sperre" - es zaehlt nur der Schalter.
 * Schalter gesetzt: stand -1, Kennung SCHALTER. Nichts bereit oder Original-Audioserver: wie bisher ansage_sprechen(), damit die Antwort sagt, was fehlt.
 */
function ic_ansage_direkt($text, array $e = array(), $tts = null)
{
    $conf = ic_config();
    $k = ic_ansage_k();
    $t = $tts === null ? ic_tts($conf) : $tts;
    $a = ansage_regel_sprechen(array($e + array('schluessel' => 'direkt', 'text' => (string) $text, 'dringend' => true, 'sperre_min' => 0)), $t, ic_ansage_regeln($conf), $k);
    if ($a['r'] !== null) { return $a['r']; }
    if ($a['regel'] === 'SCHALTER') {
        return array('stand' => -1, 'kennung' => 'SCHALTER', 'art' => isset($t['mode']) ? (string) $t['mode'] : '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    }
    return ansage_sprechen((string) $text, $t, $k);
}

/**
 * Der Sender: eigene Sperre, nimmt die Warteliste und spricht nach den Regeln. "aus" und "kein Ziel eingerichtet" hinterlassen keine Zeile;
 * ein gescheitertes Ziel genau eine je Aenderung (ab Werk EIN darf kein Protokoll vollaufen). Text und Token stehen nie im Protokoll.
 */
function ic_ansage_senden($jetzt = null)
{
    $d = ic_paths()['datadir'];
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $fh = @fopen($d . '/ansage_senden.lock', 'c');
    if ($fh === false || !flock($fh, LOCK_EX | LOCK_NB)) { return 'laeuft'; }
    $erg = 'nichts';
    $l = ic_ansage_warte(function ($alt) { return array(array(), $alt); });
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    $frisch = array();
    foreach (is_array($l) ? $l : array() as $e) {
        if (is_array($e) && isset($e['zeit']) && $jetzt - (int) $e['zeit'] <= IC_ANSAGE_HOECHSTALTER) { $frisch[] = $e; }
    }
    if ($frisch) {
        $conf = ic_config();
        ic_ansage_token_pflegen($conf);
        $conf = ic_config();
        ic_meld_senden($frisch, $conf);     // 2.2.41: dieselben Anlaesse an SignalBot (eigene Haken)
        $frisch = ic_meld_nur_ansage($frisch, $conf);     // die Ansage nur mit ihrem eigenen Haken
        $a = ansage_regel_sprechen($frisch, ic_tts($conf), ic_ansage_regeln($conf), ic_ansage_k());
        $erg = $a['regel'] !== '' ? $a['regel'] : 'gesprochen';
        if ($a['r'] !== null) {
            $merk = $d . '/ansage_lage.txt';
            $lage = $a['r']['stand'] === 1 ? 'gesprochen' : ansage_kurz($a['r']);
            if ($a['r']['stand'] === 1 || (string) @file_get_contents($merk) !== $lage) { ic_log('Ansage: ' . ansage_regel_kurz($a)); }
            @file_put_contents($merk, $lage);
        } elseif ($a['regel'] !== 'AUS' && $a['regel'] !== 'KEIN_ZIEL') {
            ic_log('Ansage entfaellt: ' . ansage_regel_kurz($a));
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $erg;
}

/** Der Block tts, vervollstaendigt (ein nie gespeicherter kommt aus den Vorgaben: ab Werk EIN). */
function ic_tts($c = null)
{
    if ($c === null) { $c = ic_config(); }
    if (!isset($c['tts'])) { $c['tts'] = ansage_werk_block(); }     // 2.2.25: nie gespeichert
    list($t) = ansage_unbekannte_verwerfen(isset($c['tts']) && is_array($c['tts']) ? $c['tts'] : array());
    return ansage_block_oder_aus($t, ic_ansage_modi());
}

/** Ist die eigene Ansage eingeschaltet? */
function ic_ansage_an()
{
    $m = ic_tts();
    return is_string($m['mode']) && $m['mode'] !== 'aus' && in_array($m['mode'], ic_ansage_modi(), true);
}

/** Der Kontext des Moduls: Webport, Kopfzeile, Ordner fuer <art>_letzte.json, Texte aus [ANSAGE]. */
function ic_ansage_k()
{
    ic_sprache_laden();
    $p = ic_paths();
    return array(
        'werk' => ansage_werk_modus(),
        'port'   => ansage_webport($p['home'] . '/config/system/general.json'),
        /* S2 (seit 2.2.23, Pruefbericht): https-Port und Wurzel an das Modul - wie ic_paths(). sslport wirkt nur,
         * wenn der LoxBerry auf https umleitet, ohne Port in Location und mit anderem SSL-Port als 443. */
        'sslport' => ansage_sslport($p['home'] . '/config/system/general.json'),
        'home'   => $p['home'],
        'kopf'   => array('User-Agent: LoxBerry Intercom'),
        'ordner' => @is_dir($p['datadir']) ? $p['datadir'] : '',
        't'      => function ($s) { return ic_sprachwert($s, $s); },
        /* S3 (seit 2.2.23, Sprachmodul 1.1.3): Absender fuer die Uebersicht in Alexa NG. Das Modul sendet ihn nur
         * an Alexa NG und nur in gueltiger Form; Chromecast uebergeht ihn. ic_nachbar_rufen() (SignalBot) bekommt
         * ihn nie. */
        'absender' => 'intercom',
        /* K_TTS_EINTRAG: den Satz bringt das Modul seit 1.1.2 selbst mit; die Umlenkung auf
         * UI.SICH_TTS_EINTRAG ist seit 2.2.21 gestrichen (X-10). Ab Werk aus - kein 'werk'. */
    );
}

/** Die Zeile im Reiter Test. Mit Netz fragt sie Alexa-NG/Chromecast (selftest=1, spricht nicht). */
function ic_pruefe_ansage($mit_netz = false)
{
    $tts = ic_tts();
    $k = ic_ansage_k();
    $c = ic_config();
    $lage = ansage_block_pruefen(isset($c['tts']) && is_array($c['tts']) ? $c['tts'] : array(), ic_ansage_modi());
    if ($lage['block'] === null) { return ic_pz('unklar', 'TEST.F_ANSAGE', ansage_block_zeile($lage, $k)); }
    $k['e'] = function ($s) { return (string) $s; };     // ic_pz_zeile() maskiert selbst
    /* Diese Linie fragt andere Plugins nur ueber den Knopf "Jetzt vollstaendig pruefen" - nicht bei
     * jedem Aufbau des Reiters. Der Satz des Moduls ("nur bei geoeffnetem Reiter Test") passte dazu
     * nicht; die Linie nennt ihren eigenen (Schluessel ueber 'schluessel', Entwurf 3.5). */
    /* 2.2.21: ic_ansage_k() fuehrt keinen Eintrag 'schluessel' mehr - ohne Vorgabe waere das null + array. */
    $k['schluessel'] = (isset($k['schluessel']) && is_array($k['schluessel']) ? $k['schluessel'] : array())
        + array('T_ALEXA_ZU' => 'TEST.A_ANSAGE_NG_KNOPF', 'T_GOOGLE_ZU' => 'TEST.A_ANSAGE_NG_KNOPF');
    list($st, $text) = ansage_pruefzeile($tts, (bool) $mit_netz, $k);
    if (ic_ansage_an() && ic_klingel_an('sprache')) {
        $text .= ' ' . ic_uebersetzt('TEST.A_ANSAGE_DOPPELT', array(),
            'Auch die Ansage ueber die Sprachsteuerung ist eingeschaltet - beim Klingeln kommen zwei Ansagen.');
        if ($st === 1) { $st = -1; }
    }
    $lage = $st === 1 ? 'ok' : ($st === 0 ? 'unklar' : 'hinweis');
    return ic_pz($lage, 'TEST.F_ANSAGE', $text);
}

/* ------------------------------------------------------------------
 * X-3: besteht die eigene Sicherung das eigene Zurueckspielen?
 * ------------------------------------------------------------------
 * Ueber DIESELBE Funktion wie das Zurueckspielen (ic_sicherung_lesen()).
 * Rueckgabe: die Beanstandungen (maskiert, wie beim Zurueckspielen), leer =
 * die Sicherung liesse sich zurueckspielen. Der Knopf liefert die Datei
 * trotzdem - die Oberflaeche warnt nur (vb_RAHMEN, X-3).
 */
function ic_sicherung_selbstpruefung()
{
    /* 2.2.35: ueber das gemeinsame Sicherungsmodul - die Datei, die der Knopf liefert, gegen dieselbe Pruefung wie
     * das Zurueckspielen. Rueckgabe: ein Satz mit den Namen der beanstandeten Einstellungen (maskiert), nie Werte. */
    $b = ic_sicherung_beschreibung();
    $n = sicherung_selbstpruefung($b, sicherung_bauen($b, ic_sicherung_stand()), ic_sicherung_stand());
    return $n ? array(ic_e(implode(', ', $n))) : array();
}

/* ==================================================================
 * Gruppe 7 / MQTT (2.2.23): Befehlsbruecke, Namenstabelle, Auftragsprozess,
 * eine Logik fuer Foto und Video, befristeter Videolink, V1 (Objekte im
 * Klingeltext), Adresse fuer Abnehmer ausserhalb des LoxBerry
 *
 * Grundlage: Musterprojekt/entwurf_gruppe7_ic.txt (E1-E18), ENTSCHEIDUNGEN_GRUPPE7_INTERCOM.md,
 * Bauvorschrift wz_bild/GRUPPE7_BAUVORSCHRIFT.md, Pruefbericht intercom_fremdbefunde_pruefung.md.
 * Werte gehen wie bisher als Zeile ueber den UDP-Eingang des MQTT-Gateways (seit 2.2.23 mit
 * stream_socket_client, ic_udp_senden()); in Loxone ist je Wert ein einfacher Virtueller Eingang
 * anzulegen, Name genau so, wie das Gateway ihn vergibt (ic_mqtt_namen()). Befehle kommen ueber die
 * gemeinsame Befehlsbruecke (bin/befehlsbruecke.php, Stammfassung; Zuordnung bin/befehle_zuordnung.php),
 * die einen kurzen Auftragsprozess startet (bin/ic_auftrag.sh -> bin/ic_auftrag.php). Der ruft DIESELBE
 * Funktion wie der HTTP-Endpunkt: ic_foto_ausloesen() bzw. ic_video_starten(). Kein HTTP auf sich selbst.
 * ================================================================== */

/** Hoechstens so viele Auftragsprozesse zugleich (Entwurf 3.3, E4). */
define('IC_AUFTRAEGE_MAX', 4);
/** Ein Auftrag laenger als das gilt im Reiter Test als haengend (Entwurf 3.6). */
define('IC_AUFTRAG_ALT_S', 400);
/** Frist der Objekterkennung, wenn eine Klingel-Meldung darauf wartet (E13), sonst wie bisher 15 s. */
define('IC_KI_FRIST_MELDUNG', 5);
define('IC_KI_FRIST', 15);
/** Befristeter Videolink (E11): 24 Stunden, 5 Abrufe. */
define('IC_VIDEOLINK_STUNDEN', 24);
define('IC_VIDEOLINK_ABRUFE', 5);

/* ------------------------------------------------------------------
 * MQTT ueber UDP: EIN Weg fuer alle Zeilen (Entscheidung Zusatz, Eigener Fund 8)
 * ------------------------------------------------------------------
 * Bis 2.2.22 ueber socket_create() - mit function_exists abgesichert, aber ohne die
 * PHP-Erweiterung sockets sendete Intercom still nichts (Regeln/03:800 sagt
 * stream_socket_client('udp://...')). stream_socket_client gehoert zum Kern. */

/** Eine Zeile an den UDP-Eingang des Gateways. true nur, wenn die volle Laenge hinausging. */
function ic_udp_senden($zeile, $port)
{
    $zeile = (string) $zeile;
    $port = (int) $port;
    if ($zeile === '' || $port < 1 || $port > 65535) { return false; }
    $en = 0;
    $es = '';
    $s = @stream_socket_client('udp://127.0.0.1:' . $port, $en, $es, 1);
    if (!is_resource($s)) { return false; }
    $n = @fwrite($s, $zeile);
    @fclose($s);
    return $n === strlen($zeile);
}

/* ------------------------------------------------------------------
 * Namenstabelle, Hakenliste, Abo-Datei (Entwurf 2.4, E8)
 * ------------------------------------------------------------------ */

/** Der Name, den das MQTT-Gateway einem Thema gibt: / % und Leerzeichen werden _ (Regeln/07). */
function ic_gateway_name($thema)
{
    return str_replace(array('/', '%', ' '), '_', (string) $thema);
}

/**
 * Die Namenstabelle - EINE Quelle fuer Reiter Einbindung, V2-Hakenliste, Baustein-Liste und Pruefzeile.
 * Je Zeile: thema (ohne Praefix), voll, name (Gateway), bedeutung (Sprachschluessel), bereich, art (zahl|text),
 * retained, haken (V2-Haken = im Musterprojekt), noncached. Haken (5): status/ok (Noncached), status/zaehler,
 * bilder, ai_count, fehler (Text). Die uebrigen Themen stehen unter "Weitere Themen".
 */
function ic_mqtt_namen($p = null)
{
    if ($p === null) { $p = ic_mqtt_praefix(); }
    $z = array(
        // thema, Schluessel, art, bereich, haken, noncached
        array('status/ok', 'MQTT.T_ST_OK', 'zahl', '0 … 1', true, true),
        array('status/zaehler', 'MQTT.T_ST_ZAEHLER', 'zahl', '0 … 999', true, false),
        array('bilder', 'MQTT.T_BILDER', 'zahl', '0 … 1000000', true, false),
        array('ai_count', 'MQTT.T_AI_COUNT', 'zahl', '-1 … 100', true, false),
        array('fehler', 'MQTT.T_FEHLER', 'text', '', true, false),
        array('status/ts', 'MQTT.T_ST_TS', 'zahl', '', false, false),
        array('ok', 'MQTT.T_OK', 'zahl', '', false, false),
        array('', 'MQTT.T_BILD', 'text', '', false, false),
        array('trigger/NAME', 'MQTT.T_TRIGGER', 'text', '', false, false),
        array('video', 'MQTT.T_VIDEO', 'text', '', false, false),
        array('ai', 'MQTT.T_AI', 'text', '', false, false),
        array('timelapse', 'MQTT.T_TIMELAPSE', 'text', '', false, false),
        array('status/befehle', 'MQTT.T_ST_BEFEHLE', 'zahl', '-1 … 1', false, false),
    );
    $aus = array();
    foreach ($z as $e) {
        $voll = $e[0] === '' ? $p : $p . '/' . $e[0];
        $aus[] = array('thema' => $e[0], 'voll' => $voll, 'name' => ic_gateway_name($voll), 'bedeutung' => $e[1],
                       'art' => $e[2], 'bereich' => $e[3], 'retained' => ic_mqtt_retain_voll($voll, $p),
                       'haken' => $e[4], 'noncached' => $e[5]);
    }
    return $aus;
}

/** Wird ein volles Thema retained gesendet? (aus ic_mqtt_themen(), wie ic_mqtt_retain()) */
function ic_mqtt_retain_voll($voll, $p)
{
    foreach (ic_mqtt_themen($p) as $t) {
        if ($t[0] === $voll) { return (bool) $t[2]; }
    }
    return false;
}

/** Hakenliste fuer Gateway V2: nur die Zeilen mit Haken; Noncached nur status/ok. */
function ic_mqtt_hakenliste($p = null)
{
    return array_values(array_filter(ic_mqtt_namen($p), function ($z) { return $z['haken']; }));
}

/* ---------------- Gateway V2: Selbsttest der Haken (Nachtwelle N8, 2.2.24) ---------------- */

/**
 * Ein Text der Pruefzeile Gateway V2 aus [TEST] - in der Oberflaeche aus $L, ohne $L (Cron, Endpunkt) der deutsche
 * Ersatz (wie ic_uebersetzt()).
 */
function ic_v2_t($s)
{
    static $ersatz = array(
        'TEST.F_V2_HAKEN' => 'Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?',
        'TEST.V2_AUS' => 'trifft nicht zu – die MQTT-Veröffentlichung dieses Plugins ist aus.',
        'TEST.V2_V1' => 'trifft nicht zu (MQTT-Gateway V1).',
        'TEST.V2_UNKLAR' => 'nicht feststellbar (Gateway-Fassung oder config/system/subscriptions.json nicht lesbar).',
        'TEST.V2_LEER' => 'nicht feststellbar – die Hakenliste ist leer (Themenliste des Plugins nicht lesbar).',
        'TEST.V2_ZAHL' => '%d von %d Datenpunkten angehakt.',
        'TEST.V2_FEHLT' => 'Es fehlen: %s.',
        'TEST.V2_NC_FEHLT' => 'Noncached fehlt: %s.',
        'TEST.V2_NC_ZUVIEL' => 'Noncached zu viel: %s.',
    );
    return ic_uebersetzt($s, array(), isset($ersatz[$s]) ? $ersatz[$s] : $s);
}

/** Die angehakten Themen des MQTT-Gateways V2 (gesund.php): Thema => Noncached, null = nicht lesbar. */
function ic_v2_abos($daten)
{
    return gesund_abos($daten);
}

/** Soll gegen Ist (gesund.php): array(1|0, fehlt, noncached_fehlt, noncached_zu_viel, angehakt, soll). */
function ic_v2_haken_abgleich(array $soll, array $abo)
{
    return gesund_haken_abgleich($soll, $abo);
}

/**
 * Das Soll fuer den Selbsttest: ic_mqtt_hakenliste() - DIESELBE Funktion wie die V2-Hakenliste im Reiter Einbindung
 * (Regeln/07; 5 Haken). Das Textthema fehler bleibt drin: es hat im Musterprojekt einen Texteingang (Nachtrag zur
 * Vorschrift 29.10.). Noncached wie in der Liste: status/ok.
 */
function ic_v2_haken_soll()
{
    $aus = array();
    foreach (ic_mqtt_hakenliste() as $z) {
        $aus[] = array('thema' => $z['voll'], 'name' => $z['name'], 'noncached' => (bool) $z['noncached']);
    }
    return $aus;
}

/**
 * Selbsttestzeile "Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?" (Nachtwelle N8, Vorschrift Punkt 4):
 * array(1|0|2, Text ohne Markup). 1 alle Haken da und Noncached wie in der Hakenliste; 0 es fehlt ein Haken oder
 * Noncached stimmt nicht (mit Namen); 2 trifft nicht zu (MQTT dieses Plugins aus, Gateway V1) oder nicht
 * feststellbar (Fassung 0, keine Wurzel, subscriptions.json nicht lesbar). Liest nur.
 */
function ic_v2_haken_lage($an = null)
{
    if ($an === null) {
        $an = ic_mqtt_an();
    }
    if (!$an) {
        return array(2, ic_v2_t('TEST.V2_AUS'));
    }
    $fassung = (int) ic_gateway_fassung();
    $home = (string) ic_paths()['home'];
    if ($fassung === 0 || $home === '') {
        return array(2, ic_v2_t('TEST.V2_UNKLAR'));
    }
    if ($fassung < 2) {
        return array(2, ic_v2_t('TEST.V2_V1'));
    }
    $abo = ic_v2_abos(@json_decode((string) @file_get_contents($home . '/config/system/subscriptions.json'), true));
    if ($abo === null) {
        return array(2, ic_v2_t('TEST.V2_UNKLAR'));
    }
    $liste = ic_v2_haken_soll();
    if (!$liste) {
        return array(2, ic_v2_t('TEST.V2_LEER'));   // leere Hakenliste: kein Urteil (Hausform wie N7)
    }
    list($ok, $fehlt, $nc_fehlt, $nc_zuviel, $da, $soll) = ic_v2_haken_abgleich($liste, $abo);
    $txt = sprintf(ic_v2_t('TEST.V2_ZAHL'), $da, $soll);
    if ($fehlt) {
        $txt .= ' ' . sprintf(ic_v2_t('TEST.V2_FEHLT'), implode(', ', array_slice($fehlt, 0, 12))
            . (count($fehlt) > 12 ? ' …' : ''));
    }
    if ($nc_fehlt) {
        $txt .= ' ' . sprintf(ic_v2_t('TEST.V2_NC_FEHLT'), implode(', ', $nc_fehlt));
    }
    if ($nc_zuviel) {
        $txt .= ' ' . sprintf(ic_v2_t('TEST.V2_NC_ZUVIEL'), implode(', ', $nc_zuviel));
    }
    return array($ok, $txt);
}

/** Die Abo-Zeile fuer Gateway V1: <praefix>/#. */
function ic_abo_zeile($praefix)
{
    return trim((string) $praefix, '/') . '/#';
}

/**
 * Die Abo-Datei des Gateways V1 (config/plugins/<ordner>/mqtt_subscriptions.cfg, Bauart ax/cc E12) nachfuehren -
 * beim Speichern im Reiter MQTT nach einem Praefixwechsel. Nur in einer Anlage. Rueckgabe array(Pfad, steht drin).
 */
function ic_abo_datei($praefix, $schreiben = false)
{
    $p = ic_paths();
    $pfad = $p['config'] . '/mqtt_subscriptions.cfg';
    $soll = ic_abo_zeile($praefix);
    if ($p['home'] === '' || !@is_dir($p['config'])) {
        return array($pfad, false);
    }
    $roh = @is_readable($pfad) ? (string) @file_get_contents($pfad) : '';
    $da = in_array($soll, array_map('trim', preg_split('/\r?\n/', $roh)), true);
    if ($schreiben && !$da) {
        $da = ic_datei_ersetzen($pfad, $soll . "\n", 0644);
    }
    return array($pfad, $da);
}

/* ------------------------------------------------------------------
 * Adresse fuer Abnehmer ausserhalb des LoxBerry (Eigener Fund H1, E12)
 * ------------------------------------------------------------------
 * videowebhook.php baute 'file' aus ic_host() = HTTP_HOST. Aufgerufen wird es seit 2.2.13 nur noch
 * intern ueber http://127.0.0.1/... - die Adresse in <praefix>/video und in den Video-Webhooks zeigte
 * damit auf 127.0.0.1 und war fuer jeden Abnehmer ausserhalb des LoxBerry unbrauchbar. Ebenso hat der
 * Auftragsprozess der Befehlsbruecke gar keinen HTTP_HOST. */

/** Der Rechnername fuer Adressen an Abnehmer: HTTP_HOST, wenn gesetzt und nicht Loopback; sonst gethostname() (+ Port). */
function ic_host_aussen()
{
    $h = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
    $h = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', $h);
    $name = strtolower((string) preg_replace('/:[0-9]+\z/', '', $h));
    $loop = ($name === '' || $name === 'localhost' || $name === '[::1]' || $name === '::1'
             || preg_match('/^127\./', $name) === 1);
    if (!$loop) { return $h; }
    $r = function_exists('gethostname') ? gethostname() : '';
    $r = is_string($r) ? (string) preg_replace('/[^A-Za-z0-9\.\-]/', '', $r) : '';
    if ($r === '' || strtolower($r) === 'localhost') { $r = 'loxberry'; }
    $port = ic_webport();
    return $r . ($port === 80 ? '' : ':' . $port);
}

/** Basisadresse der Endpunkte fuer Abnehmer (mit Schraegstrich am Ende). */
function ic_basis_aussen()
{
    return 'http://' . ic_host_aussen() . '/plugins/' . ic_plugin_ordner() . '/';
}

/* ------------------------------------------------------------------
 * Objekterkennung im Klingeltext (V1, E13)
 * ------------------------------------------------------------------ */

/** Ist die Objekterkennung eingeschaltet und mit Adresse? (dieselbe Bedingung wie in ic_ki_erkennen()) */
function ic_ki_an()
{
    $cfg = ic_config();
    return !empty($cfg['ai_enable']) && $cfg['ai_enable'] === 'on' && !empty($cfg['ai_url']);
}

/**
 * Die erkannten Objekte fuer einen Meldetext: je Eintrag nur das Label (der Zusatz " (NN%)" faellt weg),
 * Zeichen ausser [A-Za-z0-9 äöüÄÖÜß()-] weg, hoechstens 30 Zeichen, doppelte (Gross/klein egal) weg,
 * hoechstens 3. Fuer Deutsch eine kleine feste Uebersetzung der haeufigsten Labels. Rueckgabe Liste.
 */
function ic_ki_kurz($ai, $sprache = 'de')
{
    if (!is_array($ai) || !isset($ai['objects']) || !is_array($ai['objects'])) { return array(); }
    $de = array('person' => 'Person', 'car' => 'Auto', 'truck' => 'Lastwagen', 'bicycle' => 'Fahrrad',
                'motorcycle' => 'Motorrad', 'dog' => 'Hund', 'cat' => 'Katze', 'bird' => 'Vogel', 'bus' => 'Bus');
    $aus = array();
    $gesehen = array();
    foreach ($ai['objects'] as $o) {
        if (!is_string($o) && !is_int($o)) { continue; }
        $l = (string) preg_replace('/\s*\(\d{1,3}%\)\s*\z/', '', (string) $o);
        $l = (string) preg_replace('/[^A-Za-z0-9 äöüÄÖÜß()\-]/u', '', $l);
        if (@preg_match('//u', $l) !== 1) { $l = (string) preg_replace('/[^A-Za-z0-9 ()\-]/', '', $l); }
        $l = trim((string) preg_replace('/\s+/', ' ', $l));
        if (function_exists('mb_substr')) { $l = trim(mb_substr($l, 0, 30, 'UTF-8')); } else { $l = trim(ansage_kuerzen($l, 30)); }
        if ($l === '') { continue; }
        if ($sprache === 'de' && isset($de[strtolower($l)])) { $l = $de[strtolower($l)]; }
        $k = strtolower($l);
        if (isset($gesehen[$k])) { continue; }
        $gesehen[$k] = true;
        $aus[] = $l;
        if (count($aus) >= 3) { break; }
    }
    return $aus;
}

/** Der Zusatz "Erkannt: Person, Hund." fuer den Meldetext - '' ohne Objekte. */
function ic_ki_satz($ai)
{
    ic_sprache_laden();
    // UI.KI_UEBERSETZEN: "1" in der deutschen Sprachdatei (person -> Person ...), "0" in der englischen.
    $sprache = ic_uebersetzt('UI.KI_UEBERSETZEN', array(), '1') === '1' ? 'de' : 'en';
    $o = ic_ki_kurz($ai, $sprache);
    if (!$o) { return ''; }
    return ic_uebersetzt('UI.KLINGEL_M_KI', array(implode(', ', $o)), 'Erkannt: ' . implode(', ', $o) . '.');
}

/* ------------------------------------------------------------------
 * Zeitstempel unteilbar (I13)
 * ------------------------------------------------------------------ */

/**
 * Den Zeitstempel in JPEG-Daten setzen - VOR dem ersten Schreiben (I13). Rueckgabe die gestempelten Daten oder,
 * ohne php-gd bzw. bei einem unlesbaren Bild, die Eingabe unveraendert.
 */
function ic_zeitstempel_daten($jpeg, $text = null)
{
    if (!function_exists('imagecreatefromstring') || !is_string($jpeg) || $jpeg === '') { return $jpeg; }
    $text = $text === null ? date('d.m.Y H:i:s') : (string) $text;
    $img = @imagecreatefromstring($jpeg);
    if (!$img) {
        ic_log_gebremst('gd', 'Der Zeitstempel liess sich nicht setzen: das Bild ist kein lesbares JPEG.');
        return $jpeg;
    }
    $weiss = imagecolorallocate($img, 255, 255, 255);
    $schwarz = imagecolorallocate($img, 0, 0, 0);
    imagefilledrectangle($img, 9, 29, strlen($text) * imagefontwidth(5) + 11, 45, $schwarz);
    imagestring($img, 5, 10, 30, $text, $weiss);
    ob_start();
    $ok = @imagejpeg($img);
    $j = (string) ob_get_clean();
    if (PHP_VERSION_ID < 80000) { imagedestroy($img); }
    return ($ok && $j !== '') ? $j : $jpeg;
}

/**
 * Das jeweils letzte Bild ablegen (getpicture.php bis 2.2.22 :115-123) - unter einer Sperre und nur, wenn kein
 * JUENGERES Bild schon liegt (I13: ein aelteres Bild ueberschreibt kein neueres). $stand ist der Zeitpunkt des
 * Bildabrufs (microtime). $ziele: Pfad => Rechte. Ist die Sperre nicht zu bekommen, wird wie bisher geschrieben.
 */
function ic_letztes_bild_ablegen(array $ziele, $daten, $stand)
{
    $d = ic_paths()['datadir'];
    if (!@is_dir($d)) { @mkdir($d, 0775, true); }
    $sperre = ic_sperre_warten($d . '/.letztes_bild.sperre', 5);
    $m = ic_merker_lesen('letztes_bild');
    if ($sperre !== false && $m !== null && is_numeric($m['text']) && (float) $m['text'] > (float) $stand) {
        ic_sperre_frei($sperre);
        ic_log('Ein aelteres Bild (Abruf ' . date('H:i:s', (int) $stand) . ') ersetzt das letzte Bild nicht - '
            . 'ein juengeres liegt schon.');
        return false;
    }
    foreach ($ziele as $pfad => $modus) {
        ic_datei_ersetzen($pfad, $daten, $modus);
    }
    ic_merker_setzen('letztes_bild', sprintf('%.6F', (float) $stand));
    ic_sperre_frei($sperre);
    return true;
}

/* ------------------------------------------------------------------
 * EINE Logik fuer Foto und Video (Entwurf 3.4, E5)
 * ------------------------------------------------------------------ */

/**
 * Ein Foto ausloesen - der Rumpf von getpicture.php bis 2.2.22 (:50-346) ohne $_GET, fuer den HTTP-Endpunkt und
 * fuer den Auftragsprozess der Befehlsbruecke.
 *
 * $antwort: Rueckruf function ($code, $json, $nacharbeit) fuer die Antwort an Loxone (getpicture.php: Kopfzeilen,
 * echo, flush) oder null (Auftragsprozess: nur Protokoll). $nacharbeit heisst: danach geht die Arbeit weiter
 * (Content-Length und Connection: close, wie bisher).
 *
 * REIHENFOLGE NEU (Entscheidung Zusatz "Objekterkennung erst NACH der Antwort", Eigener Fund 6): Bild holen ->
 * letztes Bild (unteilbar, Stempel vorher, I13) -> Archiv -> Bildadresse -> ANTWORT -> Objekterkennung (Frist 5 s,
 * wenn eine Klingel-Meldung darauf wartet; E13) -> Anzeigegeraet -> MQTT -> Klingel-Meldungen mit den erkannten
 * Objekten (V1) -> Webhooks. Die Antwort an Loxone traegt 'ai' nur noch als leere Liste (Leser brechen nicht);
 * MQTT und Webhooks tragen die Objekte weiter.
 *
 * Rueckgabe array('ok' => bool, 'grund' => Text, 'json' => Antwort).
 */
function ic_foto_ausloesen(array $station, $trigger, $nur_vorschau = false, $antwort = null)
{
    $trigger = (string) $trigger;
    $nur_vorschau = (bool) $nur_vorschau;
    $arr = ic_config();
    $senden = function ($code, $json, $nacharbeit) use ($antwort) {
        if (is_callable($antwort)) { call_user_func($antwort, $code, $json, $nacharbeit); }
    };
    $mehrere = count(ic_stationen()) > 1;

    /* ---------------- Bild holen ---------------- */
    $stand = microtime(true);
    $r = ic_bild_holen($station);
    if (!$r['ok']) {
        // Gebremst: bei einer ausgeschalteten Station kaeme sonst bei jedem Klingeln eine Zeile.
        ic_log_gebremst('station_' . $station['name'],
            'Die Tuerstation "' . $station['name'] . '" lieferte kein Bild: ' . $r['fehler']);
        /* M4 (seit 2.2.13): eine misslungene Aufnahme erreicht Loxone - <praefix>/fehler und status/ok 0. */
        if (ic_mqtt_an()) {
            ic_mqtt_senden('fehler', $station['name'] . ': ' . $r['fehler']);
            ic_mqtt_senden('status/ok', '0');
        }
        $fjson = json_encode(array('success' => false, 'station' => $station['name'],
                                   'weg' => $r['weg'], 'error' => $r['fehler']));
        /* Klingel-1 (seit 2.2.15, Entscheidung 13): scheitert der Bildabruf, wird trotzdem gemeldet - ohne Bild.
         * Erst die Antwort an Loxone, dann die Meldung. */
        $melden = !$nur_vorschau && ic_klingel_gefragt($trigger);
        $senden(502, $fjson, $melden);
        if ($melden) {
            ic_klingel_melden($station['name'], $trigger, $mehrere, '', ic_basis_aussen(), null);
        }
        return array('ok' => false, 'grund' => $r['fehler'], 'json' => $fjson);
    }
    $frame = $r['bild'];

    if (!$nur_vorschau) { ic_archiv_sicherstellen(); }

    /* ---------------- Das jeweils letzte Bild ----------------
     * data/plugins/<ordner>/lastpicture.jpg immer (bild.php liefert es mit Token aus);
     * webfrontend/html/plugins/<ordner>/lastpicture.jpg nur, solange "bild_oeffentlich" an ist.
     * I13 (seit 2.2.23): der Zeitstempel kommt VOR das erste Schreiben, jedes Ziel wird genau einmal unteilbar
     * geschrieben, und ein aelterer Abruf ersetzt kein juengeres Bild. */
    $mit_stempel = isset($arr['timestamp_image']) && $arr['timestamp_image'] === 'on';
    $bild = $mit_stempel ? ic_zeitstempel_daten($frame) : $frame;
    $ic_intern = ic_paths()['datadir'] . '/lastpicture.jpg';
    $ic_offen = ic_bild_offen($arr); // 2.2.28 (IC-1)
    $lastpicture = ic_paths()['html'] . '/lastpicture.jpg';
    $ziele = array($ic_intern => 0640);
    if ($ic_offen) { $ziele[$lastpicture] = 0644; }
    ic_letztes_bild_ablegen($ziele, $bild, $stand);
    if (!$ic_offen && @is_file($lastpicture)) {
        @unlink($lastpicture);
    }

    /* ---------------- Archiv ---------------- */
    $archiviert = false;
    $archivhinweis = '';
    $archivname = '';
    $ziel = '';
    if (!$nur_vorschau) {
        $o = ic_archivordner();
        // Ohne Doppelpunkte (FAT32/exFAT/NTFS) und EXKLUSIV belegt (C10, seit 2.2.13).
        $archivname = ic_archivdatei_anlegen($o['bild'],
            ($station['name'] !== '' && $mehrere
             ? preg_replace('/[^A-Za-z0-9_\-]/', '', $station['name']) . '-' : '')
            . $trigger);
        $ziel = $o['bild'] . $archivname;
        if ($archivname !== '' && ic_datei_ersetzen($ziel, $bild)) {
            $archiviert = true;
        } else {
            if ($archivname !== '') { @unlink($ziel); }
            $archivhinweis = 'Archivbild konnte nicht geschrieben werden: ' . $ziel;
            ic_log_gebremst('archiv', 'Ein Archivbild liess sich nicht schreiben: ' . $ziel
                . ' - Rechte und freien Platz pruefen.');
        }
    } else {
        $archivhinweis = 'Nicht archiviert: Aufruf mit ?hook-Parameter (nur Vorschau).';
    }

    /* ---------------- Bildadresse ----------------
     * KEIN Aktionstoken in dieser Adresse (seit 2.2.6): ohne offenes Bild ein befristeter Bildlink an DIESES Bild
     * (C11), 24 Stunden, fuenf Abrufe. H1 (seit 2.2.23): der Rechner aus ic_host_aussen(), nie 127.0.0.1. */
    $basis = ic_basis_aussen();
    if ($ic_offen) {
        $bildurl = $basis . 'lastpicture.jpg';
    } else {
        $ic_code = ic_bildlink_erzeugen(24, 5, $archiviert ? $ziel : $ic_intern);
        $bildurl = $ic_code === '' ? '' : $basis . 'bild.php?link=' . rawurlencode($ic_code);
        if ($ic_code === '') {
            ic_log_gebremst('bildlink', 'Es liess sich kein befristeter Bildlink anlegen - '
                . 'die Meldung geht ohne Bildadresse hinaus.');
        }
    }
    $felder = array(
        'success'      => true,
        'timestamp'    => date('d.m.Y-H:i:s'),
        'station'      => $station['name'],
        'weg'          => $r['weg'],
        'dauer'        => round($r['dauer'], 2),
        'trigger'      => $trigger,
        'ai'           => array(),
        'archived'     => $archiviert,
        'archive_file' => $archivname,
        'archive_info' => $archivhinweis,
        'image'        => $bildurl,
    );
    $json = json_encode($felder);

    /* ---------------- Antwort an Loxone ----------------
     * Ab hier wartet der Miniserver nicht mehr mit (Content-Length und Connection: close seit 2.2.13, M6). */
    $senden(200, $json, !$nur_vorschau);

    ic_log('Bild von "' . $station['name'] . '" geholt (' . $r['weg'] . ', '
        . ic_byte(strlen($frame)) . ')'
        . ($trigger !== '' ? ', Ausloeser ' . $trigger : '')
        . ($archiviert ? ', archiviert als ' . $archivname : ''));

    // Bei ?hook ist Schluss - die Oberflaeche wollte nur nachsehen.
    if ($nur_vorschau) {
        return array('ok' => true, 'grund' => '', 'json' => $json);
    }

    /* ---------------- Objekterkennung (NACH der Antwort) ----------------
     * Wartet eine Klingel-Meldung darauf, hoechstens 5 s (E13); sonst wie bisher 15 s. */
    $gefragt = ic_klingel_gefragt($trigger);
    $ai = ic_ki_erkennen($ic_intern, $gefragt ? IC_KI_FRIST_MELDUNG : IC_KI_FRIST);
    $felder['ai'] = $ai;
    $json_voll = json_encode($felder);
    if ($json_voll === false) { $json_voll = $json; }

    /* ---------------- Bild an ein Anzeigegeraet ---------------- */
    // App "Notifications for Android TV", Port 7676
    if (!empty($arr['tv_enable']) && $arr['tv_enable'] === 'on'
        && !empty($arr['tv_ip']) && !function_exists('curl_init')) {
        ic_log_gebremst('curl_tv', 'Das Bild sollte an das Anzeigegeraet gehen, aber die '
            . 'PHP-Erweiterung curl fehlt. Abhilfe: sudo apt install php-curl');
    }
    if (!empty($arr['tv_enable']) && $arr['tv_enable'] === 'on'
        && !empty($arr['tv_ip']) && function_exists('curl_init')) {
        $tvport = (isset($arr['tv_port']) && is_numeric($arr['tv_port'])) ? (int) $arr['tv_port'] : 7676;
        $tvmsg = $trigger !== '' ? 'Ausloeser: ' . $trigger : 'Jemand hat geklingelt';
        if ($mehrere) { $tvmsg .= ' (' . $station['name'] . ')'; }
        $ch = curl_init('http://' . $arr['tv_ip'] . ':' . $tvport . '/');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_POSTFIELDS, array(
            'type' => '0', 'title' => 'Loxone Intercom', 'msg' => $tvmsg,
            'duration' => '10', 'fontsize' => '0', 'position' => '0',
            'bkgcolor' => '#009688', 'transparency' => '0', 'offset' => '0',
            'app' => 'intercom', 'force' => 'true', 'interrupt' => '0',
            'filename' => new CURLFile($ic_intern, 'image/jpeg', 'lastpicture.jpg'),
        ));
        @curl_exec($ch);
        if (PHP_VERSION_ID < 80000) { curl_close($ch); }
    }

    /* ---------------- MQTT ueber das LoxBerry-Gateway (UDP) ---------------- */
    if (ic_mqtt_an()) {
        ic_mqtt_senden('', $json_voll);
        if ($trigger !== '') {
            ic_mqtt_senden('trigger/' . $trigger, $json_voll);
        }
        ic_ki_melden($ai);
        ic_mqtt_herzschlag();
    }

    /* ---------------- Klingel-Meldungen (SignalBot, Sprachsteuerung, eigene Ansage) ----------------
     * Ab Werk aus; nach der Antwort an Loxone; seit 2.2.23 mit den erkannten Objekten (V1). */
    ic_klingel_melden($station['name'], $trigger, $mehrere, $archiviert ? $ziel : $ic_intern, $basis, $ai);

    /* ---------------- Webhooks (mit den erkannten Objekten) ---------------- */
    $jsonarr = json_decode($json_voll, true);
    foreach (array(1, 3) as $nr) {
        if (empty($arr['webhook' . $nr])) { continue; }
        if (!function_exists('curl_init')) {
            ic_log_gebremst('curl_webhook', 'Webhook ' . $nr . ' ist eingetragen, aber die '
                . 'PHP-Erweiterung curl fehlt - es wird nichts aufgerufen. '
                . 'Abhilfe: sudo apt install php-curl');
            continue;
        }
        $ch = curl_init($arr['webhook' . $nr]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_voll);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        $ic_antwort = @curl_exec($ch);
        $ic_wcode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ic_wfehler = curl_error($ch);
        if (PHP_VERSION_ID < 80000) { curl_close($ch); }
        ic_webhook_pruefen('Webhook ' . $nr, $ic_antwort !== false, $ic_wcode, $ic_wfehler);
    }
    foreach (array(2, 4) as $nr) {
        if (empty($arr['webhook' . $nr])) { continue; }
        $url = str_replace('<imgurl>', urlencode($jsonarr['image']), $arr['webhook' . $nr]);
        list($ic_winhalt, $ic_wcode, $ic_wfehler) = ic_http_holen_voll($url, 5);
        ic_webhook_pruefen('Webhook ' . $nr, $ic_winhalt !== false, $ic_wcode, $ic_wfehler);
    }
    return array('ok' => true, 'grund' => '', 'json' => $json_voll);
}

/** Jedes Argument einzeln maskieren und mit Leerzeichen verbinden (bis 2.2.22 ic_befehl() in getvideo.php). */
function ic_befehl_zeile(array $teile)
{
    $out = array();
    foreach ($teile as $t) {
        // Feste Schalter (beginnen mit -) unveraendert, alles andere maskiert.
        $out[] = (strlen($t) > 0 && $t[0] === '-' && strpos($t, ' ') === false)
               ? $t : escapeshellarg($t);
    }
    return implode(' ', $out);
}

/**
 * Eine Videoaufzeichnung starten - der Rumpf von getvideo.php bis 2.2.22 (:112-311) ohne $_GET, fuer den
 * HTTP-Endpunkt und den Auftragsprozess. $sekunden ist schon geprueft (1-300). Rueckgabe array('code' => HTTP-Code,
 * 'json' => Antwort, 'ok' => bool, 'grund' => Text). Die Sperre 'video' wird VOR dem Start von ffmpeg freigegeben:
 * die ffmpeg-Kette soll keinen gehaltenen Deskriptor erben (Gedaechtnis "Sperre vererbt sich an Kinder"); ueber die
 * Laufzeit haelt seit 2.2.13 die Marke (C2).
 */
function ic_video_starten(array $station, $sekunden)
{
    $seconds = (int) $sekunden;
    $fehler = function ($code, $text) {
        return array('code' => $code, 'json' => json_encode(array('success' => false, 'error' => $text)),
                     'ok' => false, 'grund' => $text);
    };
    $arr = ic_config();

    /* ---------------- Voraussetzungen PRUEFEN, nicht annehmen ---------------- */
    $ffmpeg = ic_programm('ffmpeg');
    if (!$ffmpeg) {
        ic_log_gebremst('ffmpeg', 'Eine Videoaufzeichnung wurde angefordert, aber ffmpeg '
            . 'ist nicht installiert. Abhilfe: sudo apt-get install -y ffmpeg');
        return $fehler(501, 'ffmpeg ist nicht installiert - ohne ffmpeg gibt es keine Videoaufzeichnung.');
    }
    if (!ic_archiv_sicherstellen()) {
        return $fehler(500, 'Das Archivverzeichnis liess sich nicht anlegen: ' . ic_paths()['legacy']);
    }
    $o = ic_archivordner();
    if (!@is_writable($o['video'])) {
        ic_log_gebremst('videoordner', 'Der Videoordner ist nicht beschreibbar: ' . $o['video']);
        return $fehler(500, 'Der Videoordner ist nicht beschreibbar: ' . $o['video']);
    }

    /* ---------------- Sperre ---------------- */
    $ic_sperre = ic_sperre('video');
    if ($ic_sperre === false) {
        return $fehler(429, 'Es laeuft bereits eine Aufzeichnung.');
    }
    /* C2 (seit 2.2.13): laeuft noch eine Aufzeichnung? Die Marke gilt bis Start + Dauer + 60 s oder bis ihre
     * Rueckmeldung eintrifft. */
    $ic_lauf = ic_videolauf_lesen(60);
    if ($ic_lauf !== null) {
        flock($ic_sperre, LOCK_UN);
        fclose($ic_sperre);
        return $fehler(429, 'Es laeuft bereits eine Aufzeichnung (seit '
                 . max(0, time() - (int) $ic_lauf['start']) . ' s, Dauer '
                 . (int) $ic_lauf['dauer'] . ' s).');
    }

    /* ---------------- Dateinamen ---------------- */
    $stationsteil = count(ic_stationen()) > 1
        ? preg_replace('/[^A-Za-z0-9_\-]/', '', $station['name']) . '-' : '';
    $videofile = $o['video'] . date('Y_m_d-H_i_s') . '-' . $stationsteil . $seconds . 's-intercom.avi';
    $video_tn_file = preg_replace('/\.avi$/', '.jpg', $videofile);
    $videofilenameonly = basename($videofile);

    /* ---------------- Zeitstempel-Filter ----------------
     * BERICHTIGT 2.2.23 (I11, Pruefbericht gemessen mit ffmpeg 8.0 und einem Bau von 2016): Das Argument geht als
     * eigenes Wort an ffmpeg, ohne Shell-Ebene - die Rueckstriche sind aber NICHT entbehrlich. ffmpeg liest den
     * Filter in drei Ebenen: Filtergraph ('...' faellt weg), Optionsliste (':' trennt, '\' maskiert) und bei drawtext
     * die Textexpansion %{fn:arg} (':' trennt die Argumente der Funktion). Ein Doppelpunkt im strftime-Format muss
     * auch die dritte Ebene ueberstehen: innerhalb von '...' braucht er drei Rueckstriche an ffmpeg (\\\:), Ebene 2
     * macht daraus \:, Ebene 3 daraus :. Bis 2.2.22 kam nur \: an - ffmpeg meldete "%{localtime} requires at most
     * 1 arguments", endete mit 0, und der Zeitstempel fehlte still. Zwei Rueckstriche (Fremdvorschlag) brechen die
     * Aufnahme ab (rc -22). Im PHP-Quelltext stehen deshalb sechs Rueckstriche je Doppelpunkt. */
    $vf = array();
    if (isset($arr['timestamp_video']) && $arr['timestamp_video'] === 'on') {
        $vf = array('-vf', "drawtext=text='%{localtime\\:%d.%m.%Y %H\\\\\\:%M\\\\\\:%S}'"
                         . ':x=10:y=10:fontsize=24:fontcolor=white:box=1:boxcolor=black');
    }

    /* ---------------- Befehl zusammensetzen ---------------- */
    $basis = ic_eigene_basis();
    /* Weitergegeben wird die NUMMER, nicht der Name (eindeutig, steht auch in der Loxone-Vorlage). */
    $ic_nummer = 0;
    foreach (ic_stationen() as $ic_i => $ic_s) {
        if ($ic_s['ip'] === $station['ip'] && $ic_s['name'] === $station['name']) {
            $ic_nummer = $ic_i + 1;
            break;
        }
    }
    $stationsparameter = (count(ic_stationen()) > 1 && $ic_nummer > 0)
        ? '&station=' . $ic_nummer : '';

    /* C4 (seit 2.2.13): KEIN Token in der Adresse; mjpgproxy.php nimmt diesen einen Aufruf von 127.0.0.1 waehrend
     * der laufenden Aufzeichnung ohne Token an. */
    $aufnahme = ic_befehl_zeile(array_merge(
        array($ffmpeg, '-f', 'mjpeg', '-t', (string) $seconds, '-r', '20',
              '-i', $basis . '/mjpgproxy.php?intern=1' . $stationsparameter),
        $vf,
        array('-r', '5', $videofile)
    ));
    $vorschau = ic_befehl_zeile(array($ffmpeg, '-i', $videofile, '-ss', '00:00:02',
                                      '-vframes', '1', '-q:v', '2', $video_tn_file));

    // Die Rueckmeldung laeuft ueber wget, wenn es da ist - sonst ueber php-cli.
    $hookurl = $basis . '/videowebhook.php?intern=1&file=' . rawurlencode($videofilenameonly);
    $wget = ic_programm('wget');
    if ($wget) {
        $hook = ic_befehl_zeile(array($wget, '-q', '-O', '/dev/null', '--timeout=10', $hookurl));
    } else {
        $php = ic_programm('php');
        $hook = $php
            ? ic_befehl_zeile(array($php, '-r',
                'echo @file_get_contents(' . var_export($hookurl, true) . ');'))
            : '';
        if ($hook === '') {
            ic_log_gebremst('hookweg', 'Weder wget noch php stehen zur Verfuegung - die '
                . 'Rueckmeldung nach der Videoaufzeichnung entfaellt.');
        }
    }

    /* C3 (seit 2.2.13): der Rueckgabewert von ffmpeg geht in eine Datei im Datenordner. */
    $rcdatei = ic_paths()['datadir'] . '/.video_rc_' . $videofilenameonly;
    $command = '(' . $aufnahme . ' ; echo $? > ' . escapeshellarg($rcdatei) . ' ; ' . $vorschau
             . ($hook !== '' ? ' ; ' . $hook : '') . ')';

    /* C2: die Marke der laufenden Aufzeichnung - VOR dem Start, unter der Sperre. */
    if (!ic_videolauf_setzen(array(
            'start'   => time(),
            'dauer'   => $seconds,
            'pid'     => getmypid(),
            'datei'   => $videofilenameonly,
            'station' => ($stationsparameter !== '' ? (string) $ic_nummer : ''),
            'proxy'   => 0,
        ))) {
        flock($ic_sperre, LOCK_UN);
        fclose($ic_sperre);
        ic_log_gebremst('videolauf', 'Die Marke der Videoaufzeichnung liess sich nicht anlegen: '
            . ic_videolauf_datei() . ' - es wird nichts aufgenommen.');
        return $fehler(500, 'Die Marke der Aufzeichnung liess sich nicht anlegen: ' . ic_videolauf_datei());
    }
    // Die Marke liegt; die Sperre wird vor dem Start freigegeben (siehe Funktionskopf).
    flock($ic_sperre, LOCK_UN);
    fclose($ic_sperre);

    // Im Hintergrund starten; der gesamte Befehl steht in der Maskierung, von aussen kommt nichts hinzu.
    shell_exec($command . ' > /dev/null 2>&1 &');

    ic_log('Videoaufzeichnung gestartet: ' . $videofilenameonly . ' (' . $seconds . ' s, Station "'
        . $station['name'] . '")');
    ic_merker_setzen('video', $videofilenameonly);

    /* ---------------- Antwort ----------------
     * H1 (seit 2.2.23): der Rechner aus ic_host_aussen() - eine JSON-Antwort, keine Befehlszeile. */
    $wwwpfad = str_replace(ic_paths()['home'] . '/webfrontend', '', $videofile);
    $videourl = 'http://' . ic_host_aussen() . $wwwpfad;
    $json = json_encode(array(
        'success'   => true,
        'started'   => true,
        'timestamp' => date('d.m.Y-H:i:s'),
        'station'   => $station['name'],
        'videofile' => $videourl,
        'file'      => $videofilenameonly,
        'length'    => $seconds,
        'ready_in'  => $seconds,
        'hinweis'   => 'Die Aufnahme laeuft. Die Datei ist erst nach '
                     . $seconds . ' Sekunden vollstaendig.',
    ));
    return array('code' => 200, 'json' => $json, 'ok' => true, 'grund' => '');
}

/** Die Statuszeile einer Videoantwort fuer header() - dieselben Texte wie bis 2.2.22 in getvideo.php. */
function ic_status_zeile($code)
{
    $t = array(429 => 'Too Many Requests', 500 => 'Internal Server Error', 501 => 'Not Implemented',
               502 => 'Bad Gateway', 400 => 'Bad Request', 403 => 'Forbidden', 404 => 'Not Found',
               503 => 'Service Unavailable');
    return 'HTTP/1.1 ' . (int) $code . ' ' . (isset($t[$code]) ? $t[$code] : 'OK');
}

/* ------------------------------------------------------------------
 * Befristeter Videolink (I10, E11)
 * ------------------------------------------------------------------
 * Nur bei eingeschaltetem Archivschutz: dann verlangt /legacy/ die LoxBerry-Anmeldung, und die Videoadresse in
 * <praefix>/video und den Video-Webhooks antwortete jedem Abnehmer 401. Der Link gilt fuer GENAU eine Datei im
 * Videoarchiv, 24 Stunden, 5 Abrufe; ohne Kopie (Videos bis ~30 MB) - raeumt die Bereinigung die Datei ab,
 * antwortet der Link 404. Ohne Schutz bleibt die /legacy/-Adresse (bestehende Abnehmer unveraendert). */

function ic_videolink_datei()
{
    $p = ic_paths();
    return dirname($p['datadir']) . '/' . basename($p['datadir']) . '.videolinks.json';
}

/** Die gueltigen Eintraege (abgelaufene und verbrauchte fallen weg). */
function ic_videolink_liste()
{
    $d = @file_get_contents(ic_videolink_datei());
    $a = $d === false ? null : json_decode($d, true);
    if (!is_array($a)) { return array(); }
    $jetzt = time();
    $rest = array();
    foreach ($a as $code => $e) {
        if (is_array($e) && isset($e['bis'], $e['rest'], $e['datei']) && (int) $e['bis'] > $jetzt
            && (int) $e['rest'] > 0 && is_string($e['datei'])) {
            $rest[(string) $code] = $e;
        }
    }
    return $rest;
}

/** Einen Link fuer eine Datei des Videoarchivs anlegen. Rueckgabe Code oder ''. */
function ic_videolink_erzeugen($datei, $stunden = IC_VIDEOLINK_STUNDEN, $abrufe = IC_VIDEOLINK_ABRUFE)
{
    $datei = basename((string) $datei);
    if (!preg_match('/^[A-Za-z0-9._-]{1,128}\.avi\z/', $datei) || !@is_file(ic_archivordner()['video'] . $datei)) {
        return '';
    }
    $sperre = ic_sperre_warten(ic_videolink_datei() . '.sperre', 10);
    if ($sperre === false) { return ''; }
    try {
        $code = ic_token_neu(20);
    } catch (RuntimeException $e) {
        ic_sperre_frei($sperre);
        return '';
    }
    $liste = ic_videolink_liste();
    $liste[$code] = array('bis' => time() + max(1, (int) $stunden) * 3600, 'rest' => max(1, (int) $abrufe),
                          'erzeugt' => time(), 'datei' => $datei);
    $js = json_encode($liste, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $ok = $js !== false && ic_datei_ersetzen(ic_videolink_datei(), $js, 0600);
    ic_sperre_frei($sperre);
    return $ok ? $code : '';
}

/**
 * Einen Videolink einloesen (der Abruf wird mitgezaehlt). Rueckgabe false (ungueltig, abgelaufen, verbraucht),
 * '' (der Link gilt, die Datei liegt nicht mehr vor) oder der Pfad der Datei.
 */
function ic_videolink_einloesen($code)
{
    if (!is_string($code) || !preg_match('/^[A-Za-z0-9]{10,40}\z/', $code)) { return false; }
    $sperre = ic_sperre_warten(ic_videolink_datei() . '.sperre', 10);
    if ($sperre === false) { return false; }
    $liste = ic_videolink_liste();
    $treffer = '';
    foreach ($liste as $c => $e) {
        if (hash_equals((string) $c, $code)) { $treffer = (string) $c; }
    }
    if ($treffer === '') {
        ic_sperre_frei($sperre);
        return false;
    }
    $e = $liste[$treffer];
    $liste[$treffer]['rest'] = (int) $e['rest'] - 1;
    $js = json_encode($liste, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($js !== false) { ic_datei_ersetzen(ic_videolink_datei(), $js, 0600); }
    ic_sperre_frei($sperre);
    $pfad = ic_archivordner()['video'] . basename((string) $e['datei']);
    return (preg_match('/\.avi\z/', $pfad) && @is_file($pfad)) ? $pfad : '';
}

/* ------------------------------------------------------------------
 * Befehlsbruecke: Einstellungen, Protokoll, Auftragsprozess (Entwurf 3.3, E1-E4)
 * ------------------------------------------------------------------ */

/** Die beiden Haken der Befehle - EINE Liste fuer Formular, Pruefung und Sicherung. */
function ic_befehle_haken()
{
    return array('befehle_mqtt_ein', 'befehle_mqtt_melden');
}

/**
 * Einstellungen fuer die Zuordnung: Praefix = ic_mqtt_praefix(); annehmen = "Befehle ueber MQTT annehmen";
 * eingreifend = zweiter Haken "Klingel-Meldungen ueber MQTT ausloesen"; mqtt_ein = ic_mqtt_an() (status/befehle
 * nur bei eingeschaltetem MQTT, Quittungen gehen immer). Liest nur, schreibt nie.
 */
function ic_bb_einstellungen()
{
    $c = ic_config();
    return array('praefix' => ic_mqtt_praefix(),
                 'annehmen' => isset($c['befehle_mqtt_ein']) && (string) $c['befehle_mqtt_ein'] === '1',
                 'eingreifend' => isset($c['befehle_mqtt_melden']) && (string) $c['befehle_mqtt_melden'] === '1',
                 'mqtt_ein' => ic_mqtt_an());
}

/** Protokoll der Befehlsbruecke: log/plugins/<ordner>/befehle_start.log (dieselbe Datei wie befehlsbruecke.sh). */
function ic_bb_protokoll($stufe, $text)
{
    $d = ic_paths()['log'];
    $zeile = date('Y-m-d H:i:s') . ' ' . str_pad((string) $stufe, 7) . ' ' . (string) $text . "\n";
    if ((@is_dir($d) || @mkdir($d, 0775, true))
        && @file_put_contents($d . '/befehle_start.log', $zeile, FILE_APPEND | LOCK_EX) !== false) {
        return;
    }
    if (defined('STDERR')) {
        fwrite(STDERR, $zeile);
    }
}

/** Der Ordner der Arbeitermarken: data/plugins/<ordner>/auftraege. */
function ic_auftrag_ordner()
{
    return ic_paths()['datadir'] . '/auftraege';
}

/**
 * Laufende Auftragsprozesse: Marken data/plugins/<ordner>/auftraege/<pid>.json mit /proc/<pid>-Probe (der Prozess
 * muss ic_auftrag.php sein). Eine Marke ohne Prozess wird abgeraeumt - ausser mit $aufraeumen = false (Reiter Test,
 * healthcheck: nur lesen). Rueckgabe array(Zahl, aeltestes Alter in s).
 */
function ic_auftraege($aufraeumen = true)
{
    $n = 0;
    $alt = 0;
    foreach ((@glob(ic_auftrag_ordner() . '/*.json') ?: array()) as $f) {
        $pid = basename($f, '.json');
        if (!preg_match('/^[0-9]{1,9}\z/', $pid)) { continue; }
        $cmd = @file_get_contents('/proc/' . $pid . '/cmdline');
        if (!is_string($cmd) || strpos($cmd, 'ic_auftrag.php') === false) {
            if ($aufraeumen) { @unlink($f); }
            continue;
        }
        $n++;
        $d = json_decode((string) @file_get_contents($f), true);
        if (is_array($d) && isset($d['start'])) { $alt = max($alt, time() - (int) $d['start']); }
    }
    return array($n, $alt);
}

/** Wo liegt eine Datei unter bin/? Installiert bin/plugins/<ordner>/, im Archiv <wurzel>/bin/. '' = fehlt. */
function ic_bin_datei($name)
{
    foreach (array(ic_paths()['bin'] . '/' . $name, dirname(dirname(__DIR__)) . '/bin/' . $name) as $k) {
        if (@is_file($k)) { return $k; }
    }
    return '';
}

/**
 * Ein Befehl der Befehlsbruecke (tun() in bin/befehle_zuordnung.php). Prueft synchron (schnell, ohne Netz):
 * Upgrade-Marke, Station, bei Video ffmpeg und laufende Aufnahme, Arbeitergrenze - und startet dann einen kurzen
 * Auftragsprozess (bin/ic_auftrag.sh), der DIESELBE Funktion wie der HTTP-Endpunkt aufruft. Die Bruecke wartet
 * nie auf Kamera, Objekterkennung, Meldungen oder ffmpeg (Wache 180 s, Entwurf 3.3). $art foto|hand|video,
 * $nr Stationsnummer (1-99 aus dem Thema), $wert Sekunden bei video. Rueckgabe array(bool ok, string grund).
 */
function ic_bb_tun($art, $nr, $wert = '1')
{
    $art = (string) $art;
    if (!in_array($art, array('foto', 'hand', 'video'), true)) { return array(false, 'ART_UNBEKANNT'); }
    if (ic_upgrade_marke_liegt()) { return array(false, 'AKTUALISIERUNG'); }
    if (!ic_stationen()) { return array(false, 'KEINE_STATION'); }
    $nr = (string) $nr;
    if (!preg_match('/^[1-9][0-9]?\z/', $nr) || ic_station($nr) === null) { return array(false, 'STATION_UNBEKANNT'); }
    $wert = (string) $wert;
    if ($art === 'video') {
        if (!preg_match('/^[0-9]{1,3}\z/', $wert) || (int) $wert < 1 || (int) $wert > 300) {
            return array(false, 'DAUER');
        }
        if (!ic_programm('ffmpeg')) { return array(false, 'FFMPEG_FEHLT'); }
        if (ic_videolauf_lesen(60) !== null) { return array(false, 'LAEUFT_BEREITS'); }
    } else {
        $wert = '1';
    }
    list($laufend) = ic_auftraege();
    if ($laufend >= IC_AUFTRAEGE_MAX) { return array(false, 'BESCHAEFTIGT'); }
    return ic_auftrag_starten($art, $nr, $wert);
}

/**
 * Auf ein Kind warten, ohne dass proc_close() haengen kann; Rueckgabe sein Rueckgabewert, 124 nach Ablauf der Frist.
 * Hoechstens $warten Sekunden ungestoert, dann SIGTERM, hoechstens $frist Sekunden, dann SIGKILL, erst dann proc_close(). Bis 2.2.24 stand hier proc_close()
 * ohne Frist: am Geraet hing mosquitto_sub am 01.11.2026 nach SIGTERM 5 Stunden fest, und der Aufrufer stand mit. proc_get_status() liefert den Rueckgabewert
 * nur beim ersten Aufruf nach dem Ende, proc_close() danach -1 (PHP unter 8.3), darum kommt er von hier und nicht von proc_close().
 */
function ic_proc_abwarten($pr, $warten, $frist = 2.0)
{
    $stufe = 0;
    $bis = microtime(true) + max(0.0, (float) $warten);
    $schlaf = 2000;
    while (true) {
        $s = @proc_get_status($pr);
        if (!is_array($s) || empty($s['running'])) {
            $rc = is_array($s) && isset($s['exitcode']) ? (int) $s['exitcode'] : -1;
            if (is_array($s) && !empty($s['signaled'])) { $rc = 128 + (int) $s['termsig']; }
            @proc_close($pr);
            return $stufe > 0 ? 124 : $rc;
        }
        if (microtime(true) >= $bis) {
            if ($stufe === 1) {
                @proc_terminate($pr, 9);
                @proc_close($pr);
                return 124;
            }
            @proc_terminate($pr, 15);
            $stufe = 1;
            $bis = microtime(true) + (float) $frist;
        }
        usleep($schlaf);
        $schlaf = min(50000, $schlaf * 2);
    }
}

/**
 * Den Auftragsprozess starten: /bin/bash bin/ic_auftrag.sh <art> <nr> <wert> mit /dev/null als Ein- und Ausgabe,
 * Fehler an log/plugins/<ordner>/intercom_auftrag.log. ic_auftrag.sh schliesst zuerst alle geerbten Deskriptoren
 * ueber 2 (das Rohr zu mosquitto_sub der Bruecke) und endet nach dem Start - proc_close() kommt in Millisekunden.
 */
function ic_auftrag_starten($art, $nr, $wert)
{
    $sh = ic_bin_datei('ic_auftrag.sh');
    if ($sh === '' || DIRECTORY_SEPARATOR === '\\' || !function_exists('proc_open')) {
        return array(false, 'AUFTRAG_FEHLT');
    }
    $log = ic_paths()['log'];
    if (!@is_dir($log)) { @mkdir($log, 0775, true); }
    $p = @proc_open(array('/bin/bash', $sh, (string) $art, (string) $nr, (string) $wert),
                    array(0 => array('file', '/dev/null', 'r'), 1 => array('file', '/dev/null', 'w'),
                          2 => array('file', $log . '/intercom_auftrag.log', 'a')), $rohre);
    if (!is_resource($p)) { return array(false, 'AUFTRAG_START'); }
    $rc = ic_proc_abwarten($p, 10.0);
    return $rc === 0 ? array(true, '') : array(false, 'AUFTRAG_START_' . (int) $rc);
}

/** Wo liegt bin/befehlsbruecke.php? '' = fehlt. */
function ic_bruecke_datei()
{
    return ic_bin_datei('befehlsbruecke.php');
}

/** Die Bruecke als Bibliothek laden (BB_NUR_LADEN: kein Hauptteil). */
function ic_bruecke_laden()
{
    if (function_exists('bb_waechter')) { return true; }
    $f = ic_bruecke_datei();
    if ($f === '') { return false; }
    if (!defined('BB_NUR_LADEN')) { define('BB_NUR_LADEN', true); }
    require_once $f;
    return function_exists('bb_waechter');
}

/**
 * Direktstart bzw. -stopp der Bruecke beim Speichern im Reiter MQTT (Entwurf 3.5, Bauart ax/cc):
 * befehlsbruecke.sh start startet nur nach --soll, nie als root, nie waehrend eines Updates, nie doppelt; der
 * Waechter in cron.01min startet hoechstens alle 600 s neu. $neustart: Praefix gewechselt (stop, dann start).
 * Rueckgabe array(''|'ein'|'aus'|'start_fehl'|'stop_fehl', Ausgabe).
 */
function ic_bruecke_schalten($neustart = false)
{
    if (DIRECTORY_SEPARATOR === '\\' || ic_paths()['home'] === '' || !ic_bruecke_laden()) {
        return array('', '');
    }
    $p = bb_pfade();
    if (!$p) { return array('', ''); }
    $e = ic_bb_einstellungen();
    $laeuft = (bool) bb_dienste();
    if ($e['annehmen']) {
        if ($laeuft && !$neustart) { return array('', ''); }
        if ($laeuft) { bb_sh($p, 'stop'); }
        list($rc, $aus) = bb_sh($p, 'start');
        return array(($rc === 0 && bb_dienste()) ? 'ein' : 'start_fehl', $aus);
    }
    if (!$laeuft) { return array('', ''); }
    list($rc, $aus) = bb_sh($p, 'stop');
    return array(($rc === 0 && !bb_dienste()) ? 'aus' : 'stop_fehl', $aus);
}

/** Ein Satz zum Ergebnis von ic_bruecke_schalten() ('' = nichts zu sagen), maskiert. */
function ic_bruecke_satz(array $r)
{
    $a = $r[1] !== '' ? $r[1] : '-';
    $k = array('ein' => 'BEFEHL.H_GESTARTET', 'aus' => 'BEFEHL.H_ANGEHALTEN', 'start_fehl' => 'BEFEHL.H_START_FEHL',
               'stop_fehl' => 'BEFEHL.H_STOP_FEHL');
    return isset($k[$r[0]]) ? ic_e(ic_uebersetzt($k[$r[0]], array($a), $r[0] . ': ' . $a)) : '';
}

/** Die Befehlsliste der Bruecke (bb_liste(): EINE Quelle fuer Reiter und Vorlage) oder null. */
function ic_bb_liste()
{
    if (!ic_bruecke_laden()) { return null; }
    list($z) = bb_zuordnung_laden();
    if ($z === null) { return null; }
    list($f) = bb_zuordnung_pruefen($z);
    if ($f) { return null; }
    return bb_liste($z, bb_einstellungen($z));
}

/**
 * Titel eines MQTT-Befehls fuer Vorlage und Musterprojekt - fest deutsch (Sprachregel der Hausplugins):
 * "Intercom: Foto", "Intercom: Foto ohne Meldung", "Intercom: Video"; bei mehreren Stationen mit dem Namen
 * ("Intercom: Foto Haustür"). Kein Titel gleicht einem Gateway-Eingang (Doppelpunkt, Leerzeichen).
 */
function ic_vorlage_titel_mqtt($art, $name, $mehrere)
{
    $t = array('foto' => 'Foto', 'foto_ohne' => 'Foto ohne Meldung', 'video' => 'Video');
    $w = isset($t[$art]) ? $t[$art] : 'Foto';
    if ($mehrere) {
        $w = $art === 'foto_ohne' ? 'Foto ' . $name . ' ohne Meldung' : $w . ' ' . $name;
    }
    return 'Intercom: ' . $w;
}

/**
 * Die Befehle fuer Reiter und Vorlage ausgerollt (Entwurf 2.5 S3): je Station die drei Zeilen der Bruecke mit der
 * Nummer statt {station}. Rueckgabe Liste array(station, nr, art, titel, thema, wert, loxone, eingreifend, sperre_s,
 * quittung) oder null, wenn die Bruecke fehlt oder ihre Tabelle defekt ist.
 */
function ic_befehle_ausgerollt()
{
    $l = ic_bb_liste();
    if ($l === null) { return null; }
    $st = ic_stationen();
    if (!$st) {
        $st = array(array('name' => 'Intercom', 'ip' => '', 'user' => '', 'pass' => '', 'ms' => 1, 'standbild' => ''));
    }
    $mehrere = count($st) > 1;
    $arten = array('{station}/foto' => array('foto', '1'), '{station}/foto_ohne_meldung' => array('foto_ohne', '1'),
                   '{station}/video' => array('video', '10'));
    $aus = array();
    foreach ($st as $i => $s) {
        $nr = (string) ($i + 1);
        foreach ($l['befehle'] as $b) {
            if (!isset($arten[$b['name']])) { continue; }
            list($art, $wert) = $arten[$b['name']];
            $thema = str_replace('{station}', $nr, $b['thema']);
            $aus[] = array('station' => $s['name'], 'nr' => $nr, 'art' => $art,
                           'titel' => ic_vorlage_titel_mqtt($art, $s['name'], $mehrere), 'thema' => $thema,
                           'wert' => $b['art'] === 'ganz' ? $b['min'] . ' … ' . $b['max'] : '1',
                           'loxone' => 'publish ' . $thema . ' ' . $wert, 'eingreifend' => $b['eingreifend'],
                           'sperre_s' => $b['sperre_s'], 'quittung' => $b['quittung']);
        }
    }
    return $aus;
}

/**
 * Vorlage "Intercom MQTT-Befehle" (Entwurf 3.7, E10): ein Ausgang an /dev/udp/<LoxBerry>/<Udpinport>, je Station
 * drei digitale Befehle. bb_vorlage() der Stammfassung laesst Musterbefehle ({station}) aus - deshalb linieneigen,
 * Daten aus ic_befehle_ausgerollt(). Video fest 10 s (wie bisher); andere Dauer = Zahl im Befehl (1-300).
 */
function ic_vorlage_bruecke($host)
{
    $b = ic_befehle_ausgerollt();
    if ($b === null) { return ''; }
    $port = ic_mqtt_udpport();
    $kom = array('foto' => ic_sprachwert('BEFEHL.V_FOTO', 'Foto mit Klingel-Meldung'),
                 'foto_ohne' => ic_sprachwert('BEFEHL.V_FOTO_OHNE', 'Foto ohne Meldung'),
                 'video' => ic_sprachwert('BEFEHL.V_VIDEO', 'Video 10 s'));
    $cmds = array();
    foreach ($b as $z) {
        $cmds[] = array('title' => $z['titel'], 'comment' => $kom[$z['art']], 'on' => $z['loxone'], 'off' => '');
    }
    return ic_xml_virtual_out(array(
        'title'   => 'Intercom MQTT-Befehle',
        'comment' => ic_sprachwert('BEFEHL.V_KOMMENTAR', 'UDP-Eingang des MQTT-Gateways; wirkt nur mit dem Haken "Befehle über MQTT annehmen"'),
        'address' => '/dev/udp/' . $host . '/' . ($port ? $port : 11884),
        'hint'    => ic_sprachwert('BEFEHL.V_HINWEIS', 'Foto mit Klingel-Meldung braucht zusätzlich den Haken "Klingel-Meldungen über MQTT auslösen". Video: die Zahl im Befehl ist die Dauer (1 bis 300 s). Nie retain.'),
    ), $cmds);
}

/* ------------------------------------------------------------------
 * Pruefzeilen der Befehlsbruecke und der Namen (Entwurf 2.4, 3.6)
 * ------------------------------------------------------------------ */

/** Laeuft die Befehlsbruecke? Aus (Haken) ist ein Hinweis, kein Kreuz. Liest nur. */
function ic_pruefe_bruecke()
{
    $cfg = ic_config();
    if (!ic_bruecke_laden()) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_FEHLT', 'TEST.R_BRUECKE');
    }
    list($z, $fehler) = bb_zuordnung_laden();
    if ($z === null) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_DEFEKT', 'TEST.R_BRUECKE', array(), array($fehler));
    }
    list($f) = bb_zuordnung_pruefen($z);
    if ($f) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_DEFEKT', 'TEST.R_BRUECKE', array(), array($f[0]));
    }
    if (!isset($cfg['befehle_mqtt_ein']) || (string) $cfg['befehle_mqtt_ein'] !== '1') {
        return ic_pz('hinweis', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_AUS');
    }
    $pr = ic_mqtt_praefix();
    if (!bb_praefix_gueltig($pr)) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_PRAEFIX', 'TEST.R_BRUECKE_PRAEFIX', array(), array($pr));
    }
    if (DIRECTORY_SEPARATOR === '\\' || ic_paths()['home'] === '' || !bb_pfade()) {
        return ic_pz('hinweis', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_ARCHIV');
    }
    $zu = bb_zustand_lesen();
    $alter = ($zu && isset($zu['ts'])) ? time() - (int) $zu['ts'] : null;
    if (!bb_dienste()) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_STEHT', 'TEST.R_BRUECKE_STEHT');
    }
    if ($alter === null || $alter > BB_WACHE_GRENZE) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_HAENGT', 'TEST.R_BRUECKE_STEHT', array(), array((int) $alter));
    }
    if (empty($zu['abo'])) {
        return ic_pz('fehl', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_OHNE_ABO', 'TEST.R_BRUECKE_STEHT', array(),
                     array(isset($zu['fehler']) ? (string) $zu['fehler'] : ''));
    }
    $zl = (isset($zu['zaehler']) && is_array($zu['zaehler'])) ? $zu['zaehler'] : array();
    $letzte = (!empty($zu['letzter']) && is_array($zu['letzter']))
        ? (string) $zu['letzter']['name'] . ': ' . (string) $zu['letzter']['ergebnis'] . ' (vor '
          . max(0, time() - (int) $zu['letzter']['zeit']) . ' s)' : '-';
    return ic_pz('ok', 'TEST.F_BRUECKE', 'TEST.A_BRUECKE_LAEUFT', '', array(),
                 array(date('d.m.Y H:i', isset($zu['start']) ? (int) $zu['start'] : time()),
                       isset($zl['angenommen']) ? (int) $zl['angenommen'] : 0,
                       isset($zl['abgelehnt']) ? (int) $zl['abgelehnt'] : 0, $letzte));
}

/** Die Zeilen von "befehlsbruecke.php --pruefen" (bb_pruefen(): Programme mosquitto_sub/_pub, Zuordnung) als EINE Zeile. */
function ic_pruefe_bruecke_einrichtung()
{
    if (!ic_bruecke_laden()) {
        return ic_pz('fehl', 'TEST.F_BRUECKE_EINRICHTUNG', 'TEST.A_BRUECKE_FEHLT', 'TEST.R_BRUECKE');
    }
    ob_start();
    bb_pruefen();
    $aus = array_values(array_filter(explode("\n", (string) ob_get_clean()), 'strlen'));
    if (!$aus) {
        return ic_pz('unklar', 'TEST.F_BRUECKE_EINRICHTUNG', 'TEST.A_UNKLAR');
    }
    $fehl = array_values(preg_grep('/^\[FEHL\]/', $aus));
    $cfg = ic_config();
    $an = isset($cfg['befehle_mqtt_ein']) && (string) $cfg['befehle_mqtt_ein'] === '1';
    if ($fehl) {
        // Fehlende mosquitto-clients bei ausgeschaltetem Haken: ein Hinweis, kein Kreuz.
        return ic_pz($an ? 'fehl' : 'hinweis', 'TEST.F_BRUECKE_EINRICHTUNG', implode(' | ', $fehl), 'TEST.R_BRUECKE_EINRICHTUNG');
    }
    return ic_pz('ok', 'TEST.F_BRUECKE_EINRICHTUNG', implode(' | ', array($aus[0], end($aus))));
}

/** Arbeitermarken der Auftragsprozesse: keine aelter als IC_AUFTRAG_ALT_S. */
function ic_pruefe_auftraege()
{
    list($n, $alt) = ic_auftraege(false);
    if ($n === 0) {
        return ic_pz('hinweis', 'TEST.F_AUFTRAEGE', 'TEST.A_AUFTRAEGE_KEINE');
    }
    return $alt > IC_AUFTRAG_ALT_S
        ? ic_pz('fehl', 'TEST.F_AUFTRAEGE', 'TEST.A_AUFTRAEGE_ALT', 'TEST.R_AUFTRAEGE', array(), array($n, $alt))
        : ic_pz('ok', 'TEST.F_AUFTRAEGE', 'TEST.A_AUFTRAEGE', '', array(), array($n, IC_AUFTRAEGE_MAX));
}

/**
 * Pruefzeile "Namenstabelle" (Entwurf 2.4): jeder Name ist ein Thema der Themenliste (ic_mqtt_themen()), und der
 * Name entsteht wie im Gateway - die Gegenseite OHNE ic_gateway_name(). $namen: Liste array(voll, name) fuer die
 * Gegenprobe (ein verdrehter Name muss rot werden). Rueckgabe Pruefzeile.
 */
function ic_pruefe_namen($namen = null)
{
    $p = ic_mqtt_praefix();
    if ($namen === null) {
        $namen = array();
        foreach (ic_mqtt_namen($p) as $z) { $namen[] = array($z['voll'], $z['name']); }
    }
    $themen = array();
    foreach (ic_mqtt_themen($p) as $t) { $themen[$t[0]] = true; }
    $falsch = array();
    foreach ($namen as $z) {
        if (!isset($themen[$z[0]]) || $z[1] !== strtr($z[0], array('/' => '_', '%' => '_', ' ' => '_'))) {
            $falsch[] = $z[1];
        }
    }
    if (!$namen) {
        return ic_pz('fehl', 'TEST.F_NAMEN', 'TEST.A_UNKLAR', 'TEST.R_NAMEN');
    }
    return $falsch
        ? ic_pz('fehl', 'TEST.F_NAMEN', 'TEST.A_NAMEN_FEHL', 'TEST.R_NAMEN', array(), array(implode(', ', $falsch)))
        : ic_pz('ok', 'TEST.F_NAMEN', 'TEST.A_NAMEN_OK', '', array(), array(count($namen), count(ic_mqtt_hakenliste($p))));
}

/** Zeile "nur melden, wenn erkannt" (V1): an ohne eingeschaltete Objekterkennung wirkt nicht (fail-open). */
function ic_pruefe_nur_erkannt()
{
    $cfg = ic_config();
    if (empty($cfg['klingel_nur_erkannt']) || $cfg['klingel_nur_erkannt'] !== 'on') {
        return ic_pz('hinweis', 'TEST.F_NUR_ERKANNT', 'TEST.A_NUR_ERKANNT_AUS');
    }
    return ic_ki_an()
        ? ic_pz('ok', 'TEST.F_NUR_ERKANNT', 'TEST.A_NUR_ERKANNT_AN')
        : ic_pz('unklar', 'TEST.F_NUR_ERKANNT', 'TEST.A_NUR_ERKANNT_OHNE_KI', 'TEST.R_NUR_ERKANNT');
}

/**
 * 2.2.41 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): Zeile im Reiter Test -
 * faellt das gespeicherte Themen-Praefix auf einen gemeinsamen Bereich unter haus/? Speichern und Zurueckspielen
 * weisen ein solches Praefix ab; ein schon gespeichertes bleibt in Betrieb und ist hier rot, grau bei ausgeschaltetem MQTT.
 * Liste und Pruefung aus dem gemeinsamen Modul haus_bereiche.php. Rueckgabe array(stand, html).
 */
function ic_pruef_praefix_haus($cfg)
{
    $p = ic_mqtt_thema(isset($cfg['mqtt_praefix']) && trim((string) $cfg['mqtt_praefix']) !== '' ? trim((string) $cfg['mqtt_praefix']) : ic_plugin_ordner());
    $b = hb_bereich($p);
    if ($b !== '') {
        if (!(!empty($cfg['mqtt_enable']))) {
            return array(-1, sprintf(ic_sicherung_t('HAUSBEREICH.A_AUS'), strval($p), strval($b)));
        }
        return array(0, sprintf(ic_sicherung_t('HAUSBEREICH.A_NEIN'), strval($p), strval($b)));
    }
    return array(1, sprintf(ic_sicherung_t('HAUSBEREICH.A_JA'), strval($p)));
}

/**
 * 2.2.41: einmal je Aenderung eine Protokollzeile, solange das Praefix auf einen gemeinsamen Bereich faellt; der
 * Versand bleibt, wie er ist. Gemerkt in praefix_haus_gemeldet.txt im Datenordner. Rueckgabe der Bereich oder ''.
 */
function ic_praefix_haus_melden($cfg, $merk = null)
{
    $p = ic_mqtt_thema(isset($cfg['mqtt_praefix']) && trim((string) $cfg['mqtt_praefix']) !== '' ? trim((string) $cfg['mqtt_praefix']) : ic_plugin_ordner());
    if ($merk === null) {
        $merk = ic_paths()['datadir'] . '/praefix_haus_gemeldet.txt';
    }
    $b = hb_melden_faellig($p, $merk);
    if ($b !== '') {
        ic_log(hb_logtext($p, $b));
    }
    return $b;
}

if (!function_exists('ic_meld_block')) {

/* ---------------- Statusmeldungen an SignalBot (2.2.41, gemeinsames Modul meldung.php) ----------------
 *
 * Auftrag des Hausherrn 23.11.2026, Entscheidungen 23./24.11.2026: dieselben Anlaesse wie die Ansage, eigener Haken je
 * Anlass, ab Werk aus; Sperre, Bremse und Versand im Modul. Die Erkennung laeuft auch ohne Ausgabeart, wenn eine Meldung
 * eingeschaltet ist (ic_meld_aktiv()), und legt einen Anlass hin, wenn Ansage ODER Meldung ihn will
 * (ic_meld_will()); der Sender trennt die Wege wieder (ic_meld_nur_ansage()).
 */

/** Die meldbaren Anlaesse: Name => Beschriftung (dieselben wie die Ansage). */
function ic_meld_anlaesse()
{
    return array('klingel' => ic_uebersetzt('UI.KLINGEL_M_KLINGEL', array(), 'Es hat geklingelt'));
}

/** Die ab-Werk-Haken der Ansage dieser Linie: so stehen auch die Haken der Meldung, solange der Block nie gespeichert ist. */
function ic_meld_haken_vorgabe()
{
    return array('klingel' => 1);
}

/** Ist der Haken dieses Anlasses fuer die ANSAGE gesetzt? */
function ic_ansage_anlass_sprache($a, $cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    return $a === 'klingel' && ic_ansage_an();     // die Ansage hat keinen Haken je Anlass: sie spricht, wenn sie an ist
}

/** Der wirksame Block 'meldung' fuer den Betrieb (ungueltig gespeichert gilt als aus und wird im Formular genannt). */
function ic_meld_block($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    list($b) = meld_block(is_array($cfg) && array_key_exists('meldung', $cfg) ? $cfg['meldung'] : null, ic_meld_anlaesse(), ic_meld_haken_vorgabe());
    return $b;
}

/** Die Beanstandungen eines gespeicherten Blocks (leer = gueltig). */
function ic_meld_bean($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    list(, $f) = meld_block(is_array($cfg) && array_key_exists('meldung', $cfg) ? $cfg['meldung'] : null, ic_meld_anlaesse(), ic_meld_haken_vorgabe());
    return $f;
}

/** Ist irgendein Anlass zur Meldung eingeschaltet? Dann laeuft die Erkennung auch ohne Ausgabeart. */
function ic_meld_aktiv($cfg = null)
{
    return meld_irgendein_an(ic_meld_block($cfg));
}

/** Will die Ansage ODER die Meldung diesen Anlass? */
function ic_meld_will($a, $cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    return ic_ansage_anlass_sprache($a, $cfg) || meld_anlass_an(ic_meld_block($cfg), (string) $a);
}

/** Der Kontext des Moduls: Datenordner (data/plugins/<ordner>, daraus der Absender) und Texte - wie bei der Ansage. */
function ic_meld_k()
{
    return ic_ansage_k();
}

/** Fuer die Ansage nur Eintraege, deren Ansage-Haken gesetzt ist; ein Eintrag ohne bekannten Anlass bleibt wie bisher. */
function ic_meld_nur_ansage(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    $anl = ic_meld_anlaesse();
    $aus = array();
    foreach ($l as $e) {
        if (is_array($e) && array_key_exists(meld_anlass_von($e), $anl) && !ic_ansage_anlass_sprache(meld_anlass_von($e), $cfg)) { continue; }
        $aus[] = $e;
    }
    return $aus;
}

/** Die Eintraege an SignalBot melden. Protokoll: eine Zeile, wenn gesendet oder gescheitert (nie der Text). */
function ic_meld_senden(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    $b = ic_meld_block($cfg);
    if (empty($b['ein']) || !$l) { return null; }
    $a = meld_regel_senden($l, $b, ic_meld_k());
    if ($a['regel'] === '' || in_array($a['regel'], array('BREMSE', 'STAND', 'ORDNER'), true)) {
        ic_log(meld_regel_kurz($a));
    }
    return $a;
}

/** Der Knopf "Testmeldung senden": array(angenommen, Satz). Geht an Haken, Sperre und Bremse vorbei. */
function ic_meld_test()
{
    $r = meld_testmeldung(ic_meld_k());
    ic_log('Testmeldung an SignalBot: ' . ($r[0] ? 'angenommen' : 'nicht angenommen'));
    return $r;
}

/** Der Block im Einstellungsformular (unter den Ansage-Regeln, im selben Formular), mit Lage und Knopf. */
function ic_meld_form_html($cfg = null)
{
    if ($cfg === null) { $cfg = ic_config(); }
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
    $k = ic_meld_k();
    $o = array();
    /* 2.2.41: unsichtbarer Doppel des Speicherknopfs VOR dem Knopf Testmeldung - die Eingabetaste in einem Textfeld
     * loest den ersten Absendeknopf des Formulars aus; sie soll speichern wie bisher, nicht die Testmeldung senden. */
    $o[] = '<button data-role="none" type="submit" name="speichern" value="1" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden"></button>';
    $o[] = '<h3>' . $e(meld_t('TITEL', $k)) . '</h3>';
    $o[] = meld_formular_html(ic_meld_block($cfg), ic_meld_anlaesse(), array(), $k);
    list(, $lage) = meld_pruefzeile(ic_meld_block($cfg), ic_meld_bean($cfg), $k);
    $o[] = '<div class="sm-hilfe">' . $e(meld_t('F_TEST', $k) . ' ' . $lage) . '</div>';
    $o[] = '<div class="sm-knopfreihe"><button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="meld_test" value="1">'
         . $e(meld_t('K_TEST', $k)) . '</button></div>';
    return implode("\n", $o) . "\n";
}
}
