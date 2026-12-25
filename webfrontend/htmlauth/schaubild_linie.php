<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('ic_config')) { require_once __DIR__ . '/ic_lib.php'; }
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('ic_schaubild')) {

/** Bilder und Videos seit $ab, juengste zuerst: ts, art (klingel|hand|intervall|anderer|video), station (Nummer ab 1), dauer, text, datei. */
function ic_schaubild_ereignisse($ab)
{
    $o = ic_archivordner();
    $klingel = ic_klingel_ausloeser();
    $klingel[] = 'klingel';
    $st = ic_stationen();
    $vor = array();
    foreach (count($st) > 1 ? $st : array() as $i => $s) { $vor[$i + 1] = preg_replace('/[^A-Za-z0-9_\-]/', '', $s['name']); }
    $aus = array();
    foreach (array('bild' => 'jpg', 'video' => 'avi') as $wo => $endung) {
        foreach (is_dir($o[$wo]) ? (array) @scandir($o[$wo]) : array() as $n) {
            if (preg_match('/^(\d{4})_(\d{2})_(\d{2})-(\d{2})_(\d{2})_(\d{2})(?:-(.*?))?-intercom(?:-\d+)?\.' . $endung . '\z/', (string) $n, $m) !== 1) { continue; }
            $ts = mktime((int) $m[4], (int) $m[5], (int) $m[6], (int) $m[2], (int) $m[3], (int) $m[1]);
            if ($ts < $ab) { continue; }
            $rest = isset($m[7]) ? $m[7] : '';
            $nr = 1;
            foreach ($vor as $i => $v) { if ($v !== '' && strpos($rest . '-', $v . '-') === 0) { $nr = $i; $rest = (string) substr($rest, strlen($v)); break; } }
            $rest = trim($rest, '-');
            $art = $wo === 'video' ? 'video' : ($rest === 'intervall' || $rest === 'hand' ? $rest : (in_array(strtolower($rest), $klingel, true) ? 'klingel' : 'anderer'));
            $aus[] = array('ts' => $ts, 'art' => $art, 'station' => $nr, 'dauer' => $wo === 'video' ? (int) $rest : 0, 'text' => $art === 'anderer' ? $rest : '', 'datei' => $n);
        }
    }
    usort($aus, function ($a, $b) { return $b['ts'] - $a['ts']; });
    return $aus;
}

function ic_schaubild()
{
    $t = 'ic_sicherung_t';
    $st = ic_stationen();
    $von = strtotime('today');
    $bis = strtotime('tomorrow');
    $jetzt = time();
    $alle = ic_schaubild_ereignisse(strtotime('today -6 days'));
    $namen = array('klingel' => $t('BILD.KLINGELN'), 'anderer' => $t('BILD.ANDERE'), 'hand' => $t('BILD.HAND'), 'video' => $t('BEFEHL.K_VIDEO'), 'intervall' => $t('BILD.INTERVALL'));
    $farben = array('klingel' => 'gut', 'anderer' => 'warn', 'hand' => 0, 'video' => 1, 'intervall' => 'grau');
    $strecken = array();
    $legende = array();
    $heute = array();
    $woche = array();
    $zuletzt = array();
    foreach ($alle as $x) {
        $k = $x['station'];
        if ($x['art'] === 'klingel') {
            $woche[$k] = isset($woche[$k]) ? $woche[$k] + 1 : 1;
            if ($x['ts'] >= $von) { $heute[$k] = isset($heute[$k]) ? $heute[$k] + 1 : 1; }
            if (!isset($zuletzt[$k])) { $zuletzt[$k] = $x['ts']; }
        }
        if ($x['ts'] >= $von && $x['ts'] < $bis) {
            $strecken[$k][$x['art']][] = array('von' => $x['ts'], 'bis' => $x['ts'] + $x['dauer'], 'art' => $farben[$x['art']], 'text' => $x['text']);
            $legende[$farben[$x['art']]] = $namen[$x['art']];
        }
    }
    $spuren = array();
    $karten = array();
    $regler = array();
    $c = ic_config();
    $token = isset($c['aktionstoken']) ? (string) $c['aktionstoken'] : '';
    foreach ($st as $i => $s) {
        $nr = $i + 1;
        foreach ($namen as $art => $n) {
            if ($art === 'klingel' || isset($strecken[$nr][$art])) {
                $spuren[] = array('name' => $n, 'unter' => count($st) > 1 ? $s['name'] : '', 'strecken' => isset($strecken[$nr][$art]) ? array_reverse($strecken[$nr][$art]) : array());
            }
        }
        $karte = array('name' => $s['name'], 'lage' => isset($heute[$nr]) ? 'an' : 'aus', 'regler' => array(), 'werte' => array(
            array($t('BILD.HEUTE'), isset($heute[$nr]) ? $heute[$nr] : 0), array($t('BILD.WOCHE'), isset($woche[$nr]) ? $woche[$nr] : 0),
            array($t('BILD.ZULETZT'), isset($zuletzt[$nr]) ? ic_schaubild_wann($zuletzt[$nr], $von) : '–')));
        if ($nr <= 4) {
            $klingel = $token === '' ? null : ic_adressen(ic_host(), $token, 'klingel', (string) $nr);
            $hand = $token === '' ? null : ic_adressen(ic_host(), $token, 'hand', (string) $nr);
            $regler[] = array('id' => 'hand_' . $nr, 'befehl' => '{station}/foto_ohne_meldung', 'name' => $t('BEFEHL.K_FOTO_OHNE'), 'http' => $hand ? $hand['bild_trig'] : '');
            $regler[] = array('id' => 'video_' . $nr, 'befehl' => '{station}/video', 'name' => $t('BEFEHL.K_VIDEO'), 'einheit' => 's', 'max' => 120, 'anfang' => 10, 'http' => $klingel ? preg_replace('/&s=10\z/', '&s={w}', $klingel['video']) : '');
            $regler[] = array('id' => 'foto_' . $nr, 'befehl' => '{station}/foto', 'name' => $t('BEFEHL.K_FOTO'), 'frage' => $t('BILD.F_FOTO'), 'http' => $klingel ? $klingel['bild_trig'] : '');
            foreach (array(1, 2, 3) as $r) { $regler[count($regler) - $r] += array('teile' => array('station' => $nr), 'rueckmeldung' => false); }
            $karte['regler'] = array('hand_' . $nr, 'video_' . $nr, 'foto_' . $nr);
        }
        $karten[] = $karte;
    }
    $letzte = array();
    $o = ic_archivordner();
    $www = '/legacy/' . rawurlencode(ic_plugin_ordner()) . '_data/';
    foreach ($alle as $x) {
        if ($x['art'] === 'intervall') { continue; }
        $video = $x['art'] === 'video';
        $bild = $video ? preg_replace('/\.avi\z/', '.jpg', $x['datei']) : $x['datei'];
        $karte = array('name' => $x['text'] !== '' ? $x['text'] : $namen[$x['art']], 'lage' => $x['art'] === 'klingel' ? 'an' : 'aus', 'text' => ic_schaubild_wann($x['ts'], $von), 'werte' => array());
        if (count($st) > 1) { $karte['werte'][] = array($t('BILD.STATION'), $st[$x['station'] - 1]['name']); }
        if ($video) { $karte['werte'][] = array($t('BILD.DAUER'), $x['dauer'] . ' s'); }
        if ((int) @filesize($o[$video ? 'video' : 'bild'] . $bild) > 0) { $karte['bild'] = $www . ($video ? 'video' : 'img') . '_archive/' . rawurlencode($bild); }
        $letzte[] = $karte;
        if (count($letzte) >= 6) { break; }
    }
    return array('stand' => $jetzt, 'alt_ab' => 60, 'hinweis' => ic_upgrade_marke_liegt() ? $t('BILD.G_AKTUALISIERUNG') : '', 'regler' => $regler, 'teile' => array(
        array('art' => 'zeitleiste', 'id' => 'tag', 'titel' => $t('BILD.T_TAG'), 'text' => $t('BILD.X_TAG'), 'von' => $von, 'bis' => $bis, 'jetzt' => $jetzt, 'spuren' => $spuren, 'legende' => $legende, 'leer' => $t('BILD.LEER_STATION')),
        array('art' => 'karten', 'id' => 'letzte', 'titel' => $t('BILD.T_LETZTE'), 'text' => $t('BILD.X_LETZTE'), 'karten' => $letzte, 'leer' => $t('BILD.LEER_LETZTE')),
        array('art' => 'karten', 'id' => 'stationen', 'titel' => $t('UI.H_STATIONEN'), 'text' => $t('BILD.X_STATIONEN'), 'karten' => $karten, 'leer' => $t('BILD.LEER_STATION'))));
}

function ic_schaubild_wann($ts, $heute) { return $ts >= $heute ? sprintf(ic_sicherung_t('BILD.UM'), date('H:i', $ts)) : date('d.m. H:i', $ts); }

function ic_schaubild_grund($g)
{
    $t = array('AKTUALISIERUNG' => 'BILD.G_AKTUALISIERUNG', 'FFMPEG_FEHLT' => 'BILD.G_FFMPEG', 'LAEUFT_BEREITS' => 'BILD.G_LAEUFT', 'BESCHAEFTIGT' => 'BILD.G_BESCHAEFTIGT', 'KEINE_STATION' => 'BILD.LEER_STATION', 'STATION_UNBEKANNT' => 'BILD.LEER_STATION');
    return isset($t[$g]) ? ic_sicherung_t($t[$g]) : sprintf(ic_sicherung_t('BILD.G_SONST'), $g);
}

function ic_schaubild_sperre($befehl, $wert)
{
    if (ic_upgrade_marke_liegt()) { return ic_schaubild_grund('AKTUALISIERUNG'); }
    if ($befehl === '{station}/video') {
        if (ic_videolauf_lesen(60) !== null) { return ic_schaubild_grund('LAEUFT_BEREITS'); }
        if ((string) $wert !== '' && !ic_programm('ffmpeg')) { return ic_schaubild_grund('FFMPEG_FEHLT'); }
    }
    return ic_auftraege(false)[0] >= IC_AUFTRAEGE_MAX ? ic_schaubild_grund('BESCHAEFTIGT') : '';
}

function ic_schaubild_linie()
{
    static $L = null;
    if ($L !== null) { return $L; }
    $L = array(
        't' => 'ic_sicherung_t',
        'titel' => 'Intercom',
        'bild' => 'ic_schaubild',
        'cfg' => function () { return ic_config() + ic_vorgaben(); },
        'speichern' => function ($block) {
            $c = ic_config();
            $c['schaubild'] = $block;
            list($ok, $was) = ic_config_speichern($c);
            return $ok ? true : sprintf(ic_sicherung_t('BILD.G_SONST'), $was);
        },
        'befehle' => function () {
            $z = require (basename(dirname(__DIR__)) === 'plugins' ? ic_paths()['bin'] : dirname(__DIR__, 2) . '/bin') . '/befehle_zuordnung.php';
            foreach ($z['befehle'] as $k => $x) {
                $z['befehle'][$k]['tun'] = function ($w, $t) use ($x) {
                    $r = call_user_func($x['tun'], $w, $t);
                    return array($r[0], $r[1] === '' ? '' : ic_schaubild_grund($r[1]));
                };
            }
            return $z;
        },
        'sperre' => 'ic_schaubild_sperre',
    );
    return $L;
}

}
return ic_schaubild_linie();
