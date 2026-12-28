![Logo](icons/icon_256.png)

# LoxBerry-Plugin Intercom

Version 2.2.47 · LoxBerry ab 3.0 · PHP 7.4

Dieses Loxberry Plugin greift Fotos der Loxone Intercom ab um sie für andere Anwendungen vorzuhalten. Das Plugin kann über einen Virtuellen Ausgang aus der Loxone Config heraus aufgerufen werden. Anschließend werden die Bilder über eine URL bereitgestellt und es besteht die möglichkeit einen weitern Webhook aufzurufen um die Bild URL an andere Programme / Scripte weiterzugeben.

## Neu in 2.2.47

- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen.
- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.

## Neu in 2.2.46

- **Healthcheck in allen Plugins gleich:** Der Healthcheck läuft jetzt über ein gemeinsames Modul. Die Meldungen gibt es in Deutsch und Englisch, ein Fehler nennt den Namen des Plugins, und bricht die Selbstprüfung ab, steht das da statt eines Fragezeichens. Fehlende Haken im MQTT-Gateway V2 sind nur noch ein Hinweis, keine Warnung mehr.
- **Healthcheck meldet Stillstand und stumme Türstationen:** Steht der Minutentakt oder antwortet eine Türstation nicht auf die Probe, die bei eingeschaltetem MQTT jede Minute läuft, steht das jetzt mit Alter oder Namen da. Bisher hieß es dann „In Ordnung“.
- Healthcheck: Fehlt ffmpeg, ist das eine Warnung und nur, wenn Videos aufgenommen oder angefordert werden; ein fehlendes wget meldet er nicht mehr, weil das Plugin dann php nimmt. Bisher galt beides als Fehler. Fehlt die PHP-Erweiterung curl, ist das jetzt eine Warnung.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher stand im Reiter *Test* „nicht feststellbar“.
- Reiter *Test*: Sind die Archivordner nicht beschreibbar, beginnt die Antwort jetzt mit „nein“; bisher stand dort nur der Pfad.
- **Einstellungen auch nach einem Update sicher:** Fehlen die Einstellungen, sind sie leer oder beschädigt, holt das Plugin sie beim Öffnen der Seite aus der Zweitschrift zurück. Nach einem Update ging das bisher erst wieder, wenn einmal gespeichert worden war.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 2.2.45

- **LoxBerry-Healthcheck:** Fehlen im MQTT-Gateway V2 Haken der Hakenliste, meldet das Plugin eine Warnung und nennt die fehlenden Datenpunkte. Bisher galt das als Fehler und löste eine LoxBerry-Benachrichtigung aus. Echte Fehler stehen im Text jetzt vor den Warnungen.

## Neu in 2.2.44

- **Reiter „Schaubild“:** Er zeigt den heutigen Tag als Ereignisleiste (Klingeln, andere Auslöser, von Hand, Video, Intervallaufnahme, je Station), die letzten sechs Ereignisse mit Bild aus dem vorhandenen Archiv und je Station, wie oft es heute und in sieben Tagen geklingelt hat. Foto ohne Meldung, Video und Foto mit Klingel-Meldung lassen sich dort für die ersten vier Stationen auslösen; ab Werk ist das aus. Der Probelauf sagt ohne auszulösen, was gesendet würde, und die letzten 20 Befehle stehen mit Herkunft darunter.
- Im Protokoll beginnen die Zeilen des Auftragsprozesses mit „Befehl“ statt „MQTT-Befehl“, weil er jetzt auch Befehle aus dem Schaubild ausführt.
- Unter PHP 8.5 erscheint beim Verkleinern eines Bildes keine Meldung über eine veraltete Funktion mehr.
- **Berichtigt – ungültige Angaben zur Sprachausgabe:** Steht in der Konfigurationsdatei ein ungültiger Wert (etwa der Port 0 nach einer Bearbeitung von Hand), gilt die Ansage als ausgeschaltet. Bisher arbeitete das Plugin mit dem ungültigen Wert weiter. Der Reiter *Test* nennt den Grund.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 2.2.43

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.

## Neu in 2.2.41

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php`.
- **Statusmeldungen an SignalBot über das gemeinsame Modul (Entscheidung des Hausherrn 24.11.2026):** Das Klingeln kann zusätzlich als Nachricht an das Plugin SignalBot gehen, ab Werk aus (Reiter Einstellungen, Block „Meldungen an SignalBot“, mit Knopf „Testmeldung senden“). Thema `haus/meldung/intercom`, nie retained; jedes Klingeln, hinter der bisherigen Bremse von 60 s je Station, insgesamt höchstens 10 je Stunde. Nötig ist SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“. Der bisherige Weg „Beim Klingeln eine Meldung über SignalBot senden“ (Text und befristeter Bildlink, wahlweise an eine Rufnummer) bleibt unverändert daneben bestehen; sind beide an, kommen zwei Nachrichten.
- Gemeinsames Sicherungsmodul auf 1.3.0 nachgezogen (Einheitlichkeit, wie in der Welle Lade-Beanstandungen); am Verhalten von „Einstellungen sichern“ und „Einstellungen zurückspielen“ ändert sich nichts.

## Neu in 2.2.40

- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).

## Neu in 2.2.39

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 2.2.38

- **Behoben – Takte liefen während des Updates:** Während einer Aktualisierung ruhen jetzt der Minutentakt (Wächter der Befehlsbrücke, Zeitraffer) und die tägliche Bereinigung. Bis 2.2.37 lief der Minutentakt in der Lücke zwischen dem Löschen der alten Fassung und `postinstall.sh` und legte `befehle/` samt Optionsdateien und Sperrdatei im Datenordner neu an; Zeitraffer und Bereinigung hielten schon vorher selbst an. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Behoben – Marke nach Abbruch:** `postinstall.sh` und `postupgrade.sh` entfernen die Marke jetzt auch, wenn sie abbrechen. Die Plugin-Seite sperrt bei einer Marke aus der Zukunft nicht mehr; bisher galt sie bis 300 s. Auf dem Arbeitsrechner nur auf Syntax geprüft (PHP 7.4 und 8.4, `bash -n`); die Wirkung ist weder dort noch am Gerät gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Gemeinsames Sprachmodul 1.4.4:** Das Modul bringt einen gemeinsamen Weg mit, die Einstellungen der Sprachausgabe in der Konfiguration zu prüfen: unbekannte Einträge verwerfen, jeden ungültigen Eintrag einzeln nennen und alles mit denselben Sätzen melden. Dieses Plugin ruft diesen Weg nicht auf; an seinem Verhalten ändert sich dadurch nichts. Gemessen auf dem Arbeitsrechner: Abschrift byte-gleich mit der Stammfassung 1.4.4, Abschnitt [ANSAGE] der Sprachdateien um die drei Sätze dieses Wegs ergänzt und gleich der Textdatei 1.4.4 (317 Schlüssel), Syntax unter PHP 7.4 und 8.4; am Gerät nicht gemessen.

## Neu in 2.2.37

- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (3 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 2.2.36

- **Verhalten geändert – Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.3:**
  - Einträge der geltenden Einstellungen, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weiter weg, werden jetzt aber mit ihrem Namen genannt, nie mit ihrem Wert. Bis 2.2.35 fielen sie still weg.
  - Jede unbekannte Einstellung wird in der Meldung genau einmal genannt.
  - Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 3 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 2.2.35

- **Verhalten geändert – Einstellungen sichern und zurückspielen über das gemeinsame Sicherungsmodul (Fassung 1.2.3):** Die Knöpfe im Reiter *Einstellungen* arbeiten jetzt mit dem gemeinsamen Sicherungsmodul. Für den Anwender ändert sich:
  - Die Sicherungsdatei trägt im Kopf das Kennzeichen `_plugin` = `LoxBerry-Plugin-Intercom` und die Fassung (`_fassung`). Sicherungen von 2.2.6 bis 2.2.34 mit dem bisherigen Kennzeichen „Intercom (LoxBerry)“ werden weiter angenommen. Eine Datei eines anderen Plugins und eine Datei ohne Kennzeichen werden als Ganzes abgewiesen; bis 2.2.34 wurden sie gelesen wie eine eigene. Sicherungen von 2.2.3 bis 2.2.5 hatten keinen Kopf; sie lassen sich von einer fremden Datei nicht sicher unterscheiden und werden seit dieser Fassung abgewiesen.
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei, in der Sprachausgabe, in den Ansageregeln und in den Einträgen der Türstationen. Die übrigen Einstellungen werden zurückgespielt. Bis 2.2.34 wies ein unbekannter Name die ganze Datei ab.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden; der bisherige Wert bleibt, und die Meldung nennt den Namen. Bis 2.2.34 galt das nur für das Zugriffstoken.
  - Wie bisher behält eine Einstellung, die in der Datei fehlt, ihren geltenden Wert, und die Meldung nennt sie. Eine Sicherung einer Fassung vor 2.2.23 ohne `mqtt_enable` stammt von einer Anlage, deren MQTT aus war; dann gilt wie bisher „aus“, und die Meldung nennt es als nach einer Übergangsregel abgeleitet.
  - Die Sicherung trägt jetzt den geltenden Stand: für eine Einstellung, die in `data.json` noch fehlt, den Wert, der für sie gilt (wie beim Vervollständigen der Konfiguration). Einträge in `data.json`, die dieses Plugin nicht kennt, bleiben beim Zurückspielen nicht mehr stehen.
  - Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es. Die Rückfrage beim Klick bleibt.
  - Nach dem Zurückspielen sagt die Meldung, dass die Einstellungen ab dem nächsten Aufruf gelten und die Befehlsbrücke vom Wächter im Minutentakt nach dem Haken „Befehle über MQTT annehmen“ gestartet oder angehalten wird.
  - Unverändert: Jeder Wert und jede Türstation werden geprüft wie bisher; eine Datei mit einem unzulässigen Wert ändert gar nichts, und alle Beanstandungen werden genannt. Zugriffstoken, Zugangsdaten der Türstationen und die Token für SignalBot und Sprachsteuerung gehören in die Datei, die Sprechtoken nicht; eine Datei mit Sprechtoken wird abgewiesen. Die Datei darf höchstens 256 KB groß sein. Die Zweitschrift zieht mit, Speicherort und Archivschutz werden nachgezogen.
- **Der Datenordner übersteht ein Update:** Bei jedem Update löscht LoxBerry den Datenordner des Plugins (`data/plugins/intercom/`, darin unter anderem die Merker des Zeitraffers und der Bereinigung, die befristeten Bildadressen und das letzte Bild). Jetzt sichert `preupgrade.sh` über den gemeinsamen Baustein `upgrade_daten.sh` (Fassung 1.0.0) den ganzen Datenordner mit Unterordnern, Rechten und Zeitstempeln neben den Ordner (`data/plugins/intercom.upgrade_daten/`, Ordner 0700) – ohne Sperr- und PID-Dateien und Sockets – und zählt die Kopie Datei für Datei gegen. `postinstall.sh` spielt als Erstes jede Datei zurück, die nach dem Update fehlt; was die neue Fassung schon angelegt hat, wird nicht überschrieben, und was davon nicht aus dem Archiv stammt, nennt das Installationsprotokoll mit Namen. Danach wird die Sicherung entfernt. Eine Sicherung, die älter als eine Stunde ist, wird nicht eingespielt und bleibt liegen; die Deinstallation räumt sie mit ab.
- **Verhalten geändert – lieber kein Update als ein leerer Datenordner:** Lässt sich der Datenordner nicht vollständig sichern (zu wenig Platz, fehlende Rechte, eine unlesbare Datei), meldet `preupgrade.sh` das mit `<FAIL>` und bricht die Aktualisierung ab; die bisherige Fassung bleibt mit ihrem Datenordner installiert.
- Im ausgepackten Archiv (Prüfstand) gilt für den Ordnernamen ein gesetztes `LBPPLUGINDIR`; installiert bleibt es beim Ordner der Datei.
- Am Gerät nicht gemessen; geprüft mit einem Prüfstand unter PHP 7.4 und 8.4 auf dem Arbeitsrechner, der über einen Webserver die echten Knöpfe drückt.

## Neu in 2.2.34

- **Hinweis zu Benutzername und Kennwort am Baustein:** Der Reiter *Einbindung in Loxone* (Schritt 6) und die Hilfe sagen jetzt: Zeigen *URL Videostream (intern)* und *Bild bei Klingeln* der Intercom in Loxone Config (Peripherieobjekt, bei der Türsteuerung unter *Zugeordnete Intercom*) auf eine Adresse dieses Plugins oder auf `/plugins/actikamera/cam_stream.php` des Plugins ACTi Kamera, bleiben dort *Benutzername Kamera* und *Kennwort Kamera* leer (in der Projektdatei `VideoUser` und `VideoPwd`). Beide Plugins melden sich selbst bei der Kamera an und werten keine Anmeldung des Abrufers aus; geschützt ist die Adresse über das Token in ihr, beim ACTi-Plugin nur, wenn dort ein Stromkennwort gesetzt ist. Die Zugangsdaten zur Kamera liegen dann im Plugin, nicht in der Projektdatei.
- Belegt am Quelltext: In `webfrontend/html/` von Intercom 2.2.34 und ACTi Kamera 1.9.42 liest keine Datei eine Anmeldung des Abrufers (`PHP_AUTH_USER`, `HTTP_AUTHORIZATION`); `cam_stream.php` prüft nur das Stromkennwort `t=` und meldet sich mit Benutzer und Kennwort aus der eigenen Konfiguration bei der Kamera an. Die Namen der Felder stammen aus den Sprachdateien der installierten Loxone Config 17.3 (deutsch und englisch).
- **Reiter *Test*:** neue Zeile *Kommen die Adressen für Loxone ohne Zugangsdaten aus?* Sie zerlegt jede Adresse, die der Reiter *Einbindung in Loxone* nennt (ohne Station und je Station, dazu `lastpicture.jpg`), und wird rot, sobald eine Benutzer oder Kennwort trägt. Die Adressen selbst erscheinen dort nicht.
- Am Verhalten des Plugins ändert sich nichts. Geprüft auf dem Arbeitsplatz unter PHP 7.4 und 8.4; am LoxBerry ist diese Fassung nicht gemessen, und die Felder in Loxone Config sind nicht am Bildschirm nachgesehen.

## Neu in 2.2.33

- **Leere Objekte bleiben erhalten, auch beim Speichern und beim Update.** Seit 2.2.32 blieb ein leeres Objekt (`{}`) in `data.json` nur beim Vervollständigen erhalten. Beim Speichern im Formular, beim Zurückspielen einer Sicherung, beim Übernehmen des Sprechtokens und in den beiden Übergängen von `postupgrade.sh` (Bild- und Archivschutz, MQTT) wurde es weiter zu einer leeren Liste (`[]`). Jetzt bleibt es in jedem Speicherweg ein Objekt, oben wie verschachtelt und auch unter unbekannten Schlüsseln; die Zweitschrift trägt dieselbe Gestalt. Maßgeblich ist die Datei, die vor dem Speichern dalag; was dort kein leeres Objekt war, wird so geschrieben wie bisher (beim Zurückspielen also auch ein leeres Objekt, das nur in der Sicherungsdatei steht). Das Plugin selbst liest beide Formen gleich; an der Arbeitsweise ändert sich nichts.
- **Reiter Test, Klingel über SignalBot:** Die Zeile fragte nur den Selbsttest von SignalBot. Der bleibt seit SignalBot 0.9.30 auch dann offen, wenn dort „HTTP-Endpunkt für Loxone annehmen“ aus ist; jede Klingel-Nachricht kam dann mit „HTTP 403 ENDPUNKT_AUS“ zurück, und die Zeile zeigte trotzdem „antwortet, das Token stimmt“. Jetzt fragt sie zusätzlich die Statuszeile von SignalBot (löst dort nichts aus) und nennt in diesem Fall den Haken in SignalBot. Mit einer älteren SignalBot-Fassung ohne diesen Haken bleibt alles wie bisher. Die Klingel über die Sprachsteuerung war nicht betroffen: dort weist schon der Selbsttest ab.
- Geprüft auf dem Arbeitsplatz unter PHP 7.4, 8.4 und 8.5 mit einem Prüfstand (Speichern, Datei ohne Konfiguration, `postupgrade.sh` unter Git Bash) und gegen den echten Endpunkt von SignalBot 0.9.38 und 0.9.29; am LoxBerry selbst noch nicht gemessen. Am LoxBerry dieser Anlage trägt `data.json` kein leeres Objekt und keine leere Liste (gemessen 12.11.2026).

## Neu in 2.2.32

- **Konfiguration wird vervollständigt.** Fehlen in `data.json` Einstellungen, die eine spätere Fassung eingeführt hat, trägt der Minutentakt sie jetzt einmal in die Datei ein. Bis 2.2.31 standen sie dort erst nach dem nächsten Speichern im Formular; am LoxBerry fehlten so neun Einstellungen der Klingel-Meldung (`klingel_*`). Eingetragen wird der Wert, mit dem das Plugin sie schon bisher gelesen hat: die Vorgabe, bei Bildschutz und Archivschutz einer bestehenden Anlage „wie bisher“ (Bild offen, Archiv offen). An der Arbeitsweise ändert sich dadurch nichts.
- Nicht nachgetragen werden `mqtt_enable` und `timelapse_time`: ihr Fehlen bedeutet heute etwas anderes als ihre Vorgabe (MQTT bleibt bei einer bestehenden Anlage nach dem Update aus; der Zeitraffer nimmt ohne Uhrzeit nichts auf). Sie bleiben, wie sie sind.
- **Berichtigt: Uhrzeit des Zeitraffers im Formular.** Fehlte `timelapse_time` in einer bestehenden Anlage, zeigte das Formular 12:00, obwohl der Zeitraffer ohne Uhrzeit nichts aufnimmt; das nächste Speichern hätte 12:00 still zur Aufnahmezeit gemacht. Das Feld bleibt in diesem Fall jetzt leer (Platzhalter „HH:MM“). Eine neue Anlage bekommt 12:00 beim ersten Öffnen ausdrücklich eingetragen und sieht weiter 12:00.
- Geschrieben wird nur in eine Datei mit Zugriffstoken, nur wenn wirklich etwas fehlt, nicht während einer Aktualisierung und mit denselben Rechten (0600) und derselben Zweitschrift wie beim Speichern. Vorhandene Werte bleiben wörtlich stehen, auch unbekannte Schlüssel. Das Protokoll nennt die Namen der eingetragenen Einstellungen, nie ihre Werte.
- Geprüft auf dem Arbeitsplatz unter PHP 7.4 und 8.4 mit einem Prüfstand in der am LoxBerry gemessenen Gestalt (neun fehlende Schlüssel); am LoxBerry selbst noch nicht gemessen.
- Leere Objekte (`{}`) in der Datei bleiben beim Vervollständigen erhalten, auch verschachtelte und solche unter unbekannten Schlüsseln; sie werden dabei nicht zu leeren Listen (`[]`).

## Neu in 2.2.31

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 2.2.30

- „Einstellungen sichern“ schreibt den internen Vermerk, welches Sprechtoken vom Nachbar-Plugin übernommen ist, nicht mehr in die Datei. Beim Zurückspielen wurde er schon bisher nicht übernommen.

## Neu in 2.2.29

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 2.2.28

- **Türbild und Archiv bei Neuinstallation geschützt.** Auf einer neuen Anlage liefert nur noch `bild.php` mit Token das letzte Bild, und das Archiv verlangt die LoxBerry-Anmeldung. **Eine bestehende Anlage behält nach dem Update, was sie hat**, auch wenn sie die Haken nie gespeichert hat: `lastpicture.jpg` bleibt offen, das Bild in Loxone bleibt stehen. Umstellen: in Loxone die Adresse aus dem Reiter *Einbindung in Loxone* eintragen, dann im Reiter *Einstellungen* die beiden Haken setzen. Nicht gemessen: ob der Browser die Anmeldung der Plugin-Seite zu den Bildern der Galerie mitnimmt; im Zweifel fragt er einmal nach dem LoxBerry-Kennwort.
- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Tafel- und HomePod-Felder gehören jetzt zu den Feldern, die eine Beanstandung im Formular mitführt und markiert. Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.

## Neu in 2.2.27

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 2.2.26

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Berichtigt:** Auf einem englischen LoxBerry steht in den Testzeilen nicht mehr das deutsche „keine Antwort“.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 2.2.25

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Beim Klingeln selbst ansagen, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** die Türklingel (zählt als dringend: spricht auch nachts und jedes Mal, keine Sperre). Der Schalter „Ansagen aus“ gilt trotzdem.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; Dringendes spricht trotzdem), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt auch für Dringendes). Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.
* **Berichtigt:** Ein Hilfsprogramm, das nicht mehr reagiert, wird nach einer festen Frist hart beendet. Bisher konnte der Aufrufer daran stehen bleiben.


## Neu in 2.2.24

Pflegefassung der Nachtwelle (29.10.2026), ohne Änderung an Werten, Themen und Befehlen; neu sind mehrere
Lautsprecher gleichzeitig für die eigene Ansage:

* **Befehlsbrücke 1.0.2** (gemeinsame Stammfassung, bisher 1.0.0): `stop` legt als root nichts mehr an,
  `befehle_start.log` wird gekappt, eine leere Uhr startet den Dienst nicht, der Befehlsordner ist nur für
  das Plugin lesbar (0700). Die Vorlage der MQTT-Befehle baut das Plugin selbst; sie hatte schon
  Windows-Zeilenenden (CRLF). Ein Neuimport ist nicht nötig.
* **Reiter Test, neue Zeile „Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?“** Unter MQTT-Gateway V2
  liest das Plugin `config/system/subscriptions.json` und nennt jeden Datenpunkt der Hakenliste, der dort nicht
  angehakt ist, und jeden, bei dem „Noncached“ nicht stimmt (`status/ok` braucht es, die übrigen nicht; das Textthema `fehler` gehört dazu, weil es im Musterprojekt
  einen Texteingang hat).
  Unter Gateway V1 und bei ausgeschalteter MQTT-Veröffentlichung heißt die Zeile „trifft nicht zu“.
* **Gemeinsame Sprachausgabe 1.2.1** (bisher 1.1.3).
* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.1):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 10 s, mit Sonos 30 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  2.2.23. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 2.2.23 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
* **Reiter Test:** *Testansage* spricht wie bisher an alle Ziele; die Knöpfe *Testansage an Ziel n* daneben sprechen
  den Testsatz nur an diesem Ziel.
* **Sonos4Lox und SonoX** als Ausgabeart der eigenen Ansage (ab Werk nicht gewählt, ungemessen – kein Sonos
  im Haus). Das Formular zeigt Zone bzw. Raum, Lautstärke und (SonoX) Sprache; der Reiter Test prüft, ob das
  Plugin installiert ist und die Zone bzw. den Raum kennt. **SonoX schickt den Ansagetext an Google**
  (Sprachausgabe dort) und antwortet erst nach der Wiedergabe (bis 30 s).

## Neu in 2.2.23

Werte und Befehle über MQTT, wie im gemeinsamen
[LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt). Die HTTP-Adressen
bleiben für bestehende Anlagen, den Baustein Türsteuerung und Fremdsysteme (Türstation, Bewegungsmelder) unverändert.

* **Befehle über MQTT** (gemeinsame Befehlsbrücke, `bin/befehlsbruecke.php`): `intercom/befehl/<Nr>/foto` (Foto mit
  den Klingel-Meldungen), `…/foto_ohne_meldung` und `…/video` (Wert = Sekunden, 1 bis 300); `<Nr>` ist die Nummer
  der Station. Zwei Haken im Reiter MQTT, **beide ab Werk aus**: „Befehle über MQTT annehmen“ und „Klingel-Meldungen
  über MQTT auslösen“ – ein Foto MIT Meldung braucht den zweiten, sonst wird es abgelehnt (kein Foto). Keine
  Sperrminute: Intercom bremst Meldungen selbst (eine je 60 s und Station) und nimmt nur eine Aufnahme zugleich. Die
  Brücke startet einen kurzen Auftrag (`bin/ic_auftrag.sh`), der dieselbe Funktion wie die HTTP-Adresse aufruft –
  kein HTTP auf sich selbst. Neue Vorlage „Intercom MQTT-Befehle“ im Reiter Einbindung in Loxone. Neues Paket
  `mosquitto-clients`.
* **Werte als einfache Virtuelle Eingänge** (Namenstabelle mit Kopierknopf, V2-Hakenliste mit 5 Haken, Noncached nur
  `status/ok`, `config/mqtt_subscriptions.cfg` für Gateway V1). Die Vorlage der Rückmeldungen (Virtueller
  HTTP-Eingang mit `http://localhost`) entfällt.
* **MQTT ab Werk an** – nur bei einer Neuinstallation; nach einem Update bleibt es, wie es war.
* **`intercom/ai_count` meldet -1**, solange die Objekterkennung ausgeschaltet ist (vorher kam nichts).
* **Objekterkennung nach der Antwort an Loxone:** der Miniserver wartet nicht mehr bis zu 18 s. Die Antwort an
  Loxone trägt das Feld `ai` nur noch als leere Liste; MQTT und Webhooks tragen die Objekte weiter.
* **Klingel-Meldungen nennen erkannte Objekte** (höchstens drei, „Erkannt: Person, Hund.“); die Meldung wartet dafür
  höchstens 5 s. Neuer Haken „nur melden, wenn erkannt“ (ab Werk aus, nie für den Auslöser `klingel`).
* **Videoadresse:** zeigt nicht mehr auf `127.0.0.1`, sondern auf den Rechnernamen des LoxBerry; bei
  eingeschaltetem Archivschutz ein befristeter Link `video.php?link=` (24 h, 5 Abrufe).
* **MQTT ohne die PHP-Erweiterung sockets** (`stream_socket_client`).
* **`bin/healthcheck`** für den Healthcheck des LoxBerry.
* **Sprachmodul 1.1.3** (absender an Alexa NG, UTF-8-sicheres Kürzen, dringend über die Kommandozeile).
* **Berichtigt:** Zeitstempel im Video (die Doppelpunkte brauchen drei Rückstriche an ffmpeg – bisher fehlte er
  still), Aufzeichnung bei toter Station meldet Fehler statt eines 0,2-s-Videos (neues Ersatzbild), Zeitstempel im
  Bild unteilbar, bild.php ohne Serverpfad und ohne Wettlauf beim letzten Linkabruf, Hakenskripte mit einheitlicher
  Wurzelprüfung, Zurückspielen unteilbar, Deinstallation überschreibt vor dem Löschen und tut nichts für ein
  anderes Plugin mit ähnlichem Namen, Text zur Aufräumzeit, Formularprüfung blockweise.
* Nicht am Gerät gemessen; Messliste im Baubericht.

## Neu in 2.2.22

Einbindung in Loxone in Vollausstattung: die Seite „Intercom“ aus dem gemeinsamen
[LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt) mit Bild und
Schritt-für-Schritt-Anleitung („So übernehmen Sie diese Seite“). Sie ersetzt die Baustein-Liste mit sieben Zeilen.

* **Seite „Intercom“ (29 Bausteine, Reiter Einbindung in Loxone, Schritt 9):** Überwachung am Lebenszeichen
  `status/zaehler` (Analogwertvalidierung, Tmc 300 s) und am Stationskontakt `status/ok`, über ODER und 600 s an
  eine Benachrichtigung, Status „Zustand (Intercom)“; beim Klingeln nach 3 s ein Foto, Sperre aus Loxone über den
  Schalter „Klingel-Meldungen aus (Intercom)“, Taste „Foto jetzt“ und Platzhalter „Briefkasten (eigene Quelle)“,
  Video nur bei „Niemand zu Hause“, Zähler „Klingeln in Abwesenheit“ und Status „Klingel und Bilder“. Die bisherige
  Liste hängte die Ausfallmeldung direkt an ein Alter (`status/ts`) – eine Benachrichtigung meldet so nur einmal
  nach dem Start und nie wieder einen Ausfall. Gateway-Namen und Befehlstitel rechnet die Seite aus dem MQTT-Präfix
  und der ersten Station, wie die Vorlagen.
* **Steuervorlage:** je Station ein dritter Befehl „Foto *Station* ohne Meldung“ (`&trigger=hand`) – er legt ein
  Foto ab, ohne die Klingel-Meldungen (SignalBot, Sprachsteuerung, eigene Ansage) auszulösen. Damit sperrt Loxone
  die Meldungen, ohne dass das Plugin etwas davon wissen muss. Wer schon importiert hat, ergänzt den Befehl von
  Hand oder liest die Vorlage neu ein (dann doppelte Objekte aufräumen).
* **Titel fest deutsch** (Sprachregel der Hausplugins): die Befehle „Foto …“/„Video …“ und der Behälter
  „Intercom Rückmeldungen (LoxBerry-Plugin)“ heißen auch bei englischer Oberfläche so; übersetzt werden nur die
  Kommentare. Wer mit deutscher Oberfläche schon importiert hat, muss nichts tun; mit englischer Oberfläche legt
  ein Neuimport neue Objekte an.
* **Texte:** Kommentar der Rückmeldung `status/ok` „Türstation antwortet“ (stand „Lebenszeichen“ – das ist
  `status/zaehler`), Knopf „Vorlage der Rückmeldungen erzeugen“, Schritt 8 sagt, dass die Rückmeldungen nur mit
  „Meldungen per MQTT verschicken“ und Abo kommen. Hilfe K06 beschreibt die neue Seite.
* Kein anderes Verhalten: Endpunkte, Themen, Meldungen und Selbstprüfung unverändert. Gerendert unter PHP 7.4, 8.4
  und 8.5, nicht am Gerät angesehen.

## Neu in 2.2.21

Baustein-Liste in der Schreibweise des Leitungswerkzeugs, gemeinsame Sprachausgabe 1.1.2.

* **Baustein-Liste (Reiter Loxone, Schritt 9):** Die Spalte „Eingänge verbinden mit“ nennt die Quellen in
  fester Form: `Ausgang von #1` statt „Eingang: Baustein 1“, am Video `Ausgang der Verzögerung (optional, #2)`,
  am Eingang des Gateways „– (kommt vom MQTT-Gateway)“. Der Klingeltaster bleibt in Worten. Gleiche Bausteine,
  gleiche Verbindungen.
* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Den Satz zu einem
  unbekannten Eintrag im Block der Sprachausgabe bringt jetzt das Modul mit; die eigene Umlenkung ist
  gestrichen (gleicher Wortlaut). Dazu aus dem Modul: Zeichenzahl bei kaputtem UTF-8 in Zeichen, die
  Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Reiter Live, Bilder und Videos unverändert. Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 2.2.20

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Live, Bilderarchiv und Videoarchiv sind grüne Reiter** wie die übrigen, gleich hinter
  *Einstellungen*. Die LoxBerry-Navigationsleiste darüber ist weg. Inhalt und Bedienung der drei
  Seiten sind unverändert (Stationswahl, Blättern, Löschen einzelner Aufnahmen); sie entstehen nur,
  wenn der Reiter offen ist, damit das Livebild nicht bei jedem Aufruf der Startseite mitläuft.
  Alte Lesezeichen auf `live.php`, `archive.php` und `videoarchive.php` leiten auf den Reiter um.
* **Statusübersicht über den Reitern:** Türstationen, Zugriffstoken, Zahl der Bilder und Videos und
  die Bilanz der Selbstprüfung – aus Werten, die die Seite ohnehin liest, ohne eigene Abfrage.
* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen.
* Ohne die Navigationsleiste rückt die Seite nicht mehr 55 px nach oben (der Wert war auf die
  Leiste abgestimmt).
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 2.2.19

Gemeinsames Sprachmodul 1.1.1 statt 1.0.2. Gemessen unter PHP 7.4 und 8.5 gegen Attrappen; nicht am Gerät.

* **Adressen im Heimnetz:** Auch Namen auf `.intern` (etwa `ms.intern`) gelten als Heimnetz, ebenso `[::1]`
  (dieselbe Maschine wie `127.0.0.1`). Andere Adressen werden wie bisher abgewiesen.
* **Strengere Prüfung beim Speichern und Zurückspielen:** Lautstärke für Alexa-NG und Google-Lautsprecher
  leer oder 1 bis 100 (0 wäre stumm und gälte trotzdem als gesprochen); Zonen als Zahlen durch Komma, je
  wahlweise mit `~Lautstärke` 1 bis 100 – `1,2,` oder `2~0` werden benannt abgewiesen, nichts wird
  gespeichert. Ein früher gespeicherter Wert dieser Art wird beim nächsten Speichern markiert, und die
  Ansage unterbleibt mit einer Meldung im Protokoll, statt stumm als gesprochen zu gelten.
* Ein Netzfehler zur Gegenstelle nennt jetzt auch den Fehlertext (Protokoll, Testansage, Reiter Test).
* Die Texte des Abschnitts Sprachausgabe kommen aus der neuen Textdatei des Moduls (152 statt 137 Sätze).
* Die Einstellungen bekommen zwei neue Felder `tts.sonos_zone` und `tts.sonos_laut` mit Vorgabewerten; Intercom
  bietet die Ausgabeart Sonos4Lox nicht an. Eine Sicherung aus 2.2.18 wird angenommen.

**In Loxone:** nichts zu tun.

## Neu in 2.2.18

Eigene Sprachausgabe beim Klingeln, ab Werk aus (Entscheidung 36/40).
Gemessen unter
PHP 7.4 und 8.5 gegen Attrappen (Music Server, Alexa-NG); nicht am Gerät, nicht an einem echten Lautsprecher.

* **Neu: Intercom sagt beim Klingeln selbst an (ab Werk aus).** Reiter Einstellungen, Abschnitt „Beim Klingeln
  selbst ansagen“: Loxone Music Server, MusicServer4Home, eine eigene Adressvorlage, Alexa-NG oder
  Google-Lautsprecher (Chromecast 4 Lox NG). Es gelten dieselben Auslöser wie für SignalBot und Sprachsteuerung,
  höchstens eine Meldung je 60 s und Station; der Satz kommt aus der Sprachdatei (deutsch/englisch), bei mehreren
  Stationen mit deren Namen.
* Adresse des Music Servers und Adressvorlage müssen im Heimnetz liegen – eine andere Adresse wird beim Speichern
  abgewiesen (sie trüge den Ansagetext hinaus).
* Testansage per Knopf im Reiter Test; die Zeile „Eigene Ansage beim Klingeln“ zeigt, ob die Ausgabe eingerichtet
  ist und wie die letzte Ansage ausging (Alexa-NG/Chromecast werden mit „Jetzt vollständig prüfen“ gefragt, ohne
  dass dort etwas gesprochen wird).
* Die Sprechtoken für Alexa-NG und Chromecast 4 Lox NG stehen nie in der Seite, im Protokoll oder in einer
  Sicherung; eine Sicherungsdatei, die eines trägt, wird abgewiesen, das gespeicherte bleibt.
* Der bisherige Weg über die Sprachsteuerung bleibt. Sind beide eingeschaltet, kommen zwei Ansagen – Einstellungen
  und Reiter Test weisen darauf hin.
* Einbindung in Loxone: kein neuer Baustein nötig – derselbe Aufruf mit `&trigger=klingel` löst die Ansage aus
  (Baustein-Liste, „Zu 3“).

**In Loxone:** nichts zu tun; wer die Ansage will, schaltet sie im Reiter Einstellungen ein.

## Neu in 2.2.17

Verbesserungsliste (`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidung 16).
Gemessen mit einer Kamera-Attrappe unter PHP 7.4, 8.3 und 8.5; nicht an der Sprechstelle.

* **Livebild mit festen Grenzen:** Ein Abruf läuft höchstens 10 Minuten, danach
  endet der Strom (neu laden beginnt einen neuen Abruf). Höchstens 3 Leser
  gleichzeitig; der vierte bekommt HTTP 503 mit `Retry-After: 30` und dem Grund
  statt eines stillen Abbruchs. Die Videoaufzeichnung belegt keinen Leserplatz.
  Reiter Test und Reiter Live zeigen, wie viele Leser verbunden sind.
* **Mehr als 50 Türstationen** werden schon im Formular abgewiesen (bisher
  gespeichert, aber die eigene Sicherung ließ sich dann nicht zurückspielen).
* Die Meldung für ein geleertes Feld `ms` nennt jetzt „(leer)“.

## Neu in 2.2.16

Verbesserungen aus dem Durchgang (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidungen 16 und 19).
Gemessen unter PHP 7.4 und 8.5; nicht am Gerät.

* **Eine Türstation ohne Adresse oder mit ungültiger Adresse verhindert das
  Speichern.** Bisher wurde die Zeile übergangen, und eine vertippte Adresse
  löschte die Station samt Kennwort. Eine Station entfernen Sie weiterhin, indem
  Sie Name und Adresse leeren.
* Ebenfalls beanstandet statt still verbogen: ein geleertes Feld `ms` (bisher 1),
  ein unbekannter Bildweg (bisher „strom“) und Steuerzeichen wie ein
  mitkopierter Tabulator (bisher still entfernt). Es wird dann nichts gespeichert,
  die Eingaben kommen markiert zurück. Nur Leerraum am Rand wird still
  abgeschnitten.
* Beanstandete Felder sind zusätzlich für Bildschirmleser markiert
  (`aria-invalid`).

## Neu in 2.2.15

Verbesserungen aus dem Durchgang vom 30.09.2026 (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`). Gemessen an Attrappen
für Türstation, Webhooks, SignalBot und Sprachsteuerung unter PHP 7.4, 8.3 und
8.5; nicht am Gerät.

**Neu: Beim Klingeln melden – ab Werk aus**

* Auf Wunsch geht beim Klingeln eine Meldung über **SignalBot** (mit
  befristetem Bildlink) und/oder eine Ansage über die **Sprachsteuerung**
  hinaus. Beides ist ab Werk aus und wird im Reiter Einstellungen
  eingeschaltet.
* Gemeldet wird nur bei den eingetragenen Auslösern (Vorgabe `klingel`, Liste
  änderbar), höchstens einmal je 60 s und Station. Liefert die Station kein
  Bild, kommt die Meldung ohne Bild. Der Text folgt der Sprache der Oberfläche.
* Fehlt die andere Linie oder antwortet sie nicht, läuft das Klingeln
  unverändert weiter; das Protokoll und der Reiter Test sagen es.
* Die Sicherungsdatei kann jetzt auch die Token von SignalBot und
  Sprachsteuerung enthalten.

**Betrieb**

* `status/ok` wird im Minutentakt mit einem leichten Abruf der Station geprüft
  (nur Kopfzeilen, kein Archivbild) und geht nach 3 Minuten ohne Antwort auf 0.
  Bei mehreren Stationen steht es nur auf 1, wenn alle antworten.
* Reiter Test: neue Zeile „Letzter Webhook-Fehler“ (Name, HTTP-Code bzw. Grund,
  Zeit – nie die Adresse mit Kennwort).

**Oberfläche**

* Nach einer Beanstandung stehen die eingetippten Werte wieder im Formular, das
  beanstandete Feld ist markiert; Kennwörter und Token reisen nie mit.
* „Einstellungen sichern“ warnt gelb, wenn die eigene Sicherung das
  Zurückspielen nicht bestehen würde.

## Neu in 2.2.14

Sammelnachzug vom 30.09.2026, sonst keine Änderung: `curl_close()` wird nur
noch unter PHP 7 aufgerufen. Ab PHP 8.0 wirkt der Aufruf nicht mehr, und
PHP 8.5 meldet ihn zur Laufzeit als veraltet. Bei eingeschalteter
Fehleranzeige konnte diese Meldung vor einer Antwort an Loxone landen. Am
LoxBerry mit PHP 7.4 ändert sich nichts.

## Neu in 2.2.13

Durchgang vom 30.09.2026 mit vier Prüfern (Code, Oberfläche, Installer, MQTT).
Gemessen an Attrappen für Türstation, Webhooks, KI-Dienst, ffmpeg und Broker
unter PHP 7.4, 8.3 und 8.5; nicht am Gerät. Befunde mit Datei:Zeile:
`Pruefung-Durchgang-2026-09-29/Intercom_BEFUNDE_UND_VERBESSERUNGEN.md`.
Die Abschnitte zu älteren Fassungen darunter beschreiben den damaligen Stand.

**Wichtig für Anlagen, die von 2.2.5 oder älter kommen:** Bis 2.2.5 gingen die
Klingelmeldungen zurückbehalten an den Broker, bei abgeschaltetem offenem Bild
mit dem Zugriffstoken in der Bildadresse. Diese Altlast räumt 2.2.13 im ersten
Tag nach dem Update ab. **Wer damals das offene Bild abgeschaltet hatte, sollte
im Reiter Loxone ein neues Token erzeugen** und die Adressen in Loxone
anpassen.

**Archiv und Bilder**

* **Ein Umzug des Archivs löscht nichts mehr, wenn das Kopieren scheitert.**
  Bisher wurde das Archiv nach einem gescheiterten Kopieren (etwa voller
  USB-Stick) trotzdem gelöscht und „umgezogen“ gemeldet.
* Ein befristeter Bildlink zeigt das Bild vom Zeitpunkt des Erzeugens, nicht
  mehr das jeweils neueste. Die Links überleben jetzt ein Update.
* Klingel und Bewegungsmelder in derselben Sekunde ergeben zwei Archivbilder
  statt einem.
* Die tägliche Bereinigung läuft nicht, solange keine Einstellungen vorhanden
  sind oder ein Update läuft; bisher löschte sie dann nach einer stillen
  Vorgabe von 90 Tagen.

**Video und Livebild**

* Mehrere Auslöser kurz hintereinander starten nur eine Aufnahme; die weiteren
  bekommen „läuft schon“. Scheitert ffmpeg, steht es im Protokoll.
* Das Zugriffstoken steht nicht mehr in der Prozessliste.
* Folgt die Station einer Umleitung, gehen die Zugangsdaten nicht mehr an
  einen fremden Rechner.
* Die eigene Adresse nutzt den eingestellten Webport des LoxBerry.

**MQTT und Loxone**

* `status/ok` sagt jetzt, ob der letzte Kontakt zur Türstation geklappt hat;
  bisher stand es immer auf 1.
* Eine misslungene Klingelaufnahme meldet das neue flüchtige Thema
  `<präfix>/fehler`.
* Präfixwechsel, Abschalten und Deinstallation räumen `bilder` und `ai_count`
  ab.
* Die Verbindung zum Miniserver schließt direkt nach der Antwort (bisher bis zu
  25 s offen, während die Webhooks liefen).
* Ein Webhook, der nicht ankommt, steht gebremst im Protokoll. Er wird nicht
  wiederholt.
* Der Selbsttest meldet den Cron-Lauf auch bei abgeschaltetem MQTT.

**Oberfläche**

* Nach jedem Knopf leitet die Seite um; F5 legt keinen weiteren Bildlink an
  und löscht nichts erneut.
* Eingaben werden abgewiesen statt still verbogen; das Zurückspielen prüft die
  Stationsadressen wie das Formular.
* Löschen braucht ein Häkchen. Ein Stationskennwort lässt sich löschen.
* Der Reiter Test prüft Cron-Einträge, Formularmerkmal, Konfiguration und
  Upgrade-Marke.
* Englische Oberfläche und Vorlagen sind englisch; die Bausteinnamen folgen
  Loxone Config.

**Installation**

* Eine Neuinstallation übernimmt Token, Stationen und Kennwort einer früheren
  Installation nicht mehr (neu: `preinstall.sh`, Reste nach `.alt`).
* Bei voller Karte bleibt die alte Zweitschrift lesbar erhalten.
* Eine unlesbare Konfiguration bleibt als `.kaputt` liegen, mit Warnung.

## Neu in 2.2.12

**Nach einem Update fordert die Installation nicht mehr dazu auf, die Oberfläche
zu öffnen, damit ein Zugriffstoken entsteht.** Bis 2.2.11 stand dieser Rat am
Ende jeder Installation, auch wenn die Einstellungen samt Token gerade
zurückgeholt worden waren. Jetzt meldet `postinstall.sh` „Einstellungen
übernommen - das Zugriffstoken ist vorhanden", sobald `data.json` nach der
Rückholung ein Token trägt; sonst erscheint der Rat wie bisher. In WSL
nachgestellt (`Pruefung-Intercom-2.2.12/`), nicht am Gerät.

## Neu in 2.2.11

Ein Update konnte die Einstellungen löschen, wenn in der falschen Minute
jemand die Plugin-Seite öffnete.

### Die Plugin-Seite während eines Updates

Zwischen dem Kopieren der neuen Dateien und dem Zurückholen der Einstellungen
liegt bei einem Update rund eine Minute. In dieser Zeit ist die Konfiguration
leer. Bis 2.2.10 erzeugte die Plugin-Seite, in dieser Minute geöffnet, ein
neues Zugriffstoken und speicherte es — in die Konfiguration **und** in die
Zweitschrift. Das Update fand danach „Einstellungen vorhanden" und holte
nichts zurück: Türstationen, Webhooks und das bisherige Token waren weg, und
jede Adresse im Miniserver lief auf HTTP 403.

2.2.11 schützt an zwei Stellen, die jede für sich trägt:

* Während des Updates liegt eine Marke neben dem Datenordner. Solange sie
  gilt, zeigt die Plugin-Seite nur den Hinweis „Eine Aktualisierung dieses
  Plugins läuft gerade" und speichert nichts; Zeitraffer, Intervallaufnahme
  und die tägliche Bereinigung setzen aus. Am Ende der Installation wird die
  Marke entfernt. Eine Marke, die älter als eine Stunde ist, gilt nicht.
* Unabhängig davon holt die Plugin-Seite eine Konfiguration, die weder
  Zugriffstoken noch Türstation enthält, zuerst aus der Zweitschrift zurück,
  bevor sie ein neues Token erzeugt, und sagt das einmal. Und eine Zweitschrift
  mit Token oder Stationen wird nie mehr von einer Konfiguration überschrieben,
  der diese fehlen. Stationen löschen, ein neues Token erzeugen und
  Einstellungen zurückspielen ziehen die Zweitschrift weiter mit.

Dabei ist ein zweiter Fehler derselben Minute aufgefallen: lief die tägliche
Bereinigung in dieser Zeit, rechnete sie mit der Vorgabe von 90 Tagen und
löschte ältere Archivbilder — auch wenn keine Tagesgrenze eingestellt war.

Nachgestellt in WSL mit dem Ablauf des LoxBerry-Installers, nicht an einem
Gerät gemessen.

### Die Zweitschrift wird nach Inhalt erneuert, nicht nach Größe

Vor jedem Update legt das Plugin eine Zweitschrift der Konfiguration neben den
Konfigurationsordner — dorthin greift der Installer nicht. Bis 2.2.11 geschah
das, sobald die Konfigurationsdatei nicht leer war. `{}` ist nicht leer, und
genau so sieht die Datei aus, wenn ein früheres Update vor dem Zurückholen
abgebrochen ist und seither niemand die Plugin-Seite geöffnet hat. Das nächste
Update ersetzte damit eine Zweitschrift mit Türstationen und Token durch `{}`;
der einzige Rückweg war weg, ohne eine Zeile im Protokoll.

Jetzt entscheidet der Inhalt, und zwar nach derselben Frage wie im laufenden
Betrieb: erneuert wird die Zweitschrift nur, wenn die Konfiguration ein
Zugriffstoken **oder** eine Türstation trägt. Sonst bleibt die vorhandene
stehen, und das Installationsprotokoll sagt, warum.

### Ein leeres Zugriffstoken bleibt leer

Das Zugriffstoken entsteht beim ersten Öffnen der Plugin-Seite und danach nie
wieder von selbst. Bis 2.2.11 fragte die Seite nach dem *Wert*: war er leer,
entstand ein neues. Wer eine Sicherung ohne Token zurückspielte oder das Feld
von Hand leerte, bekam ungefragt ein neues — und jede Adresse im Miniserver
war von da an ungültig, ohne dass es jemand meldete. Gefragt wird jetzt nach
dem *Schlüssel*: fehlt er, ist es eine Erstinstallation, und es entsteht genau
eines; ist er da und leer, bleibt er leer.

Zwei Folgen, die man kennen muss:

* Eine Sicherungsdatei, deren `aktionstoken` leer ist, ersetzt das laufende
  Token nicht mehr. Alles Übrige der Datei wird zurückgespielt, und die
  Oberfläche sagt: „Die Datei trug kein Zugriffstoken (der Eintrag ist leer).
  Das bisherige Zugriffstoken bleibt deshalb in Kraft." Die Sicherung, die
  dieses Plugin selbst schreibt, trägt das Token — sie ist genau dafür da,
  auf einem zweiten LoxBerry weiterzuarbeiten.
* Ist kein Token eingerichtet, nimmt die Plugin-Seite keine Formulare an: das
  Merkmal, mit dem sie fremd ausgelöste Aufrufe abweist, hängt am
  Zugriffstoken. Damit das keine Sackgasse wird, nimmt sie genau einen Knopf
  auch ohne Merkmal an — „Neues Zugriffstoken" im Reiter „Einbindung in
  Loxone". Alles andere bleibt abgewiesen, und sobald ein Token eingerichtet
  ist, gilt auch diese Ausnahme nicht mehr. Der Reiter „Test" nennt den
  Zustand, und die Meldung beim Speichern sagt, was zu tun ist.

Für das Repository führt der Ordner seit 2.2.11 eine `.gitattributes` mit
`* -text`. Sie ändert am Plugin nichts; sie hält git davon ab, beim Erzeugen
des Tag-Archivs Zeilenenden umzuschreiben. Alle 43 Textdateien dieser Fassung
führen LF.

### Die Sperre ohne Datenordner

Fehlte der Datenordner, legten Zeitraffer und Bereinigung ihre Sperre unter
dem festen Namen `/tmp/.sperre_cron` an. Zwei Installationen auf demselben
LoxBerry sperrten sich damit gegenseitig aus. Der Name trägt jetzt den
Plugin-Ordner.

## Neu in 2.2.10

**Der Prüfstand steht jetzt dabei.** README und Hilfe nannten seit 2.1.12
Gen. 1, Gen. 2 und XL gleichrangig — ohne zu sagen, dass hier nur an einer
**Intercom XL** gemessen wird. Das ist keine Einschränkung der
Unterstützung, sondern eine Angabe zur Prüfung: für die beiden anderen
Stationen steht kein Gerät zur Verfügung, und was nicht gemessen ist, wird
nicht als gemessen ausgegeben.

Sonst nur die Fassungsnummer.

## Neu in 2.2.9

Zwei Fehler, die erst am laufenden Gerät sichtbar wurden.

### Das letzte Bild überlebt ein Update

Bis 2.2.8 sagte die Update-Meldung: „Die offene Kopie des letzten Bildes
bleibt liegen — dieses Update entfernt sie nicht." Das war falsch. Der
Installer räumt bei jedem Upgrade das Datenverzeichnis ab **und** löscht den
html-Baum vor dem Kopieren; damit sind **beide** Kopien weg. Gemessen am
07.09.2026: `…/plugins/intercom/lastpicture.jpg` antwortete mit HTTP 404, und
an einem Kamera-Baustein in Loxone stand ein totes Bild — bis zum nächsten
Klingeln.

Statt die Zusage zurückzunehmen, löst 2.2.9 sie ein: der Bildabruf fällt jetzt
in drei Stufen zurück — Datenverzeichnis, offene Kopie, und neu **das jüngste
Bild im Archiv**. Die Adresse ist damit auch unmittelbar nach einem Update
bedient. Der Dateiname der Antwort bleibt `lastpicture.jpg`, an den Adressen
in Loxone ändert sich nichts. Welche Stufe gegriffen hat, steht in der
Kopfzeile `X-Intercom-Bildquelle`.

### Das Plugin kennt seine eigene Fassung wieder

Der Reiter Test meldete auf **jeder** Installation „Wird die plugin.cfg
gefunden? nein", und `?selftest=1` antwortete `"version":""`. Der Grund: der
LoxBerry-Installer liest die `plugin.cfg` aus dem Auspackordner und löscht sie
danach — installiert wird sie nirgendwohin. Die Suchliste des Plugins traf
deshalb immer nur den Archivfall.

Titel und Fassung kommen jetzt aus `data/system/plugindatabase.json`, wo
LoxBerry sie führt. Die Prüfzeile heißt daher nicht mehr „Wird die plugin.cfg
gefunden?", sondern „Woher kommen Titel und Fassung?" und hat drei Ausgänge:
aus einer Datei, aus der Datenbank, oder aus dem Vorgabewert.

## Neu in 2.2.8

Der Cron-Eintrag zieht bei einer Aktualisierung endlich mit.

Bis 2.2.7 lag er als `cron/crontab`. Der LoxBerry-Installer kopiert eine
solche Datei aber **nur, wenn sie noch nicht da ist**, und entfernt sie nur
beim Deinstallieren. Eine Änderung daran erreichte eine bestehende Anlage
also **nie** — gemessen am 06.09.2026 an einer Installation, auf der noch der
Eintrag vom 10.08. lief, während das Archiv seit 2.2.4 einen anderen
mitbrachte.

2.2.8 legt die beiden Aufträge nach `cron/cron.01min` und `cron/cron.daily`;
diese Ordner kopiert der Installer bei jedem Lauf. Die alte Datei entfernt
`postroot.sh` — als einziges der Installationsskripte läuft es mit den nötigen
Rechten. Nachgemessen nach dem Update: der Minutenauftrag hat 124 Minuten lang
124-mal gelaufen, ohne eine Lücke.

Eine Kleinigkeit ändert sich dabei: die tägliche Archiv-Bereinigung lief um
3:35 Uhr und läuft jetzt zur Zeit von `cron.daily`.

## Neu in 2.2.7

Drei Wörter in den erzeugten Loxone-Vorlagen: „Laufzaehler", „Rueckmeldungen"
und „ueberholt" heißen jetzt „Laufzähler", „Rückmeldungen" und „überholt".
Sichtbar waren sie in Loxone Config als Bezeichnung und Anzeigename.

## Neu in 2.2.0

Diese Fassung behebt siebzehn Befunde und baut die Oberfläche auf den
Hausstandard um. Die drei wichtigsten Punkte zuerst.

### Ein halbes Bild wurde als gültiges Bild veröffentlicht

`getpicture.php` schnitt den Rahmen bisher zwischen dem ersten `\xff` und der
Grenzmarke `\n--` heraus. Fehlt die Grenzmarke — Zeitgrenze, abgebrochene
Verbindung, andere Kopfzeilen —, liefert `strpos()` `false`, die berechnete
Länge wird **negativ**, und `substr()` schneidet dann nicht ab, sondern gibt
fast den ganzen Puffer zurück. Gemessen unter PHP 7.4.33 und 8.4.24: aus 2000
Byte Puffer wurde ein „Bild" von 1989 Byte — die Prüfung `strlen($frame) < 100`
greift dabei **nicht**. Das Bruchstück landete als `lastpicture.jpg` im Netz,
im Archiv und als gültige Meldung in MQTT und Webhook.

Gesucht wird jetzt nach den beiden Marken, die ein JPEG selbst trägt: `FFD8`
am Anfang, `FFD9` am Ende. Fehlt eine davon, gibt es kein Bild — und das wird
gemeldet, nicht zurechtgebogen.

### „Alle löschen" im Videoarchiv hat keine Videos gelöscht

Die Schleife suchte `*.jpg`, berechnete den zugehörigen `.avi`-Namen — und
benutzte ihn nie. Nachgebaut mit 25 Aufnahmen: hinterher 0 Vorschaubilder und
25 unverändert daliegende Videos, über die Oberfläche nicht mehr erreichbar.
Wer den Knopf drückte, weil die Karte voll war, hat nichts gewonnen.

### Zwei Knöpfe im Reiter Test konnten nicht funktionieren

Sie zeigten auf `timelapse.php` und `cleanup.php`; beide weisen HTTP-Aufrufe
ab. Über HTTP gemessen: HTTP 403, jedes Mal. Die Arbeit steht jetzt in der
Bibliothek, und Cron wie Knopf rufen dieselbe Funktion auf.

### Was sonst behoben ist

- **Die Sprachdateien waren mit dem Vorgabe-Zerleger nicht lesbar.**
  `parse_ini_file(…, true)` gab für beide Dateien `false` zurück (vier
  unquotierte Werte mit Klammern und Anführungszeichen). Jetzt steht jeder
  Wert in Anführungszeichen; gemessen in allen drei Zerlegermodi und unter
  beiden PHP-Fassungen.
- **Zwölf Textstellen klebten im Browser zusammen** („im ReiterEinstellungendie
  Adresse"). Die Sprachschlüssel sind keine Satzfragmente mehr, sondern ganze
  Sätze mit Platzhaltern.
- **Das Blättern im Archiv übersprang Aufnahmen.** Bei 40 Bildern waren vier
  über die Oberfläche nicht erreichbar, und bei 10 Bildern stand „Seite 1/0".
- **Die Startseite zählte Vorschaubilder als Videos** — 25 Aufnahmen wurden als
  50 Videos angezeigt.
- **`archive.php?submit=1` löschte auf einen bloßen GET hin das gesamte
  Archiv.** Jedes Formular führt jetzt ein Merkmal mit, und gelöscht wird nur
  noch per POST.
- **`mjpgproxy.php` rief `apache_setenv()` ungeschützt auf.** Fehlt mod_php,
  ist das ein Fatal Error — gemessen: Rückgabewert 255, leere Ausgabe, HTTP 500
  ohne Rumpf. Damit wären Livebild und Videoaufzeichnung ausgefallen.
- **Die Zugangsdaten stehen nicht mehr in der Adresse.** Ein Passwort mit `/`
  oder `#` zerlegte die Kameraadresse vollständig (gemessen mit `parse_url()`:
  danach gibt es nicht einmal mehr einen Rechnernamen). Sie gehen jetzt als
  `Authorization`-Kopfzeile hinaus.
- **`getvideo.php` behauptet keinen Erfolg mehr, den es nicht kennt.** Fehlt
  `ffmpeg` oder ist das Archiv nicht beschreibbar, kommt eine Absage statt
  `success:true`.
- **`wget` steht jetzt in `dpkg/apt`** — es wurde aufgerufen, ohne angefordert
  zu sein. Fehlt es trotzdem, weicht das Plugin auf `php` aus.
- **Der Cron schreibt nicht mehr nach `/dev/null`.** Zeitraffer und Aufräumen
  protokollieren, was sie getan haben, und der Reiter Test zeigt, wann sie
  zuletzt gelaufen sind.
- **Die Sperrdatei trägt den Plugin-Ordner im Namen**, ebenso das MQTT-Thema:
  eine Zweitinstallation sperrt die erste nicht mehr aus und schreibt nicht
  mehr auf deren Themen. Auf einer gewöhnlichen Anlage heißt der Ordner
  `intercom`, und die Themen bleiben damit wörtlich dieselben wie in 2.1.13.
  Nur wer das Plugin in einem anders benannten Ordner installiert hat, bekommt
  ein anderes Präfix — im Reiter *MQTT* lässt es sich von Hand auf den alten
  Wert stellen.
- **Die Deinstallation räumt beide Zweitschriften weg.** Bis 2.1.13 blieb eine
  davon mit Token und Zugangsdaten liegen.
- **`ic_titel()` findet die `plugin.cfg` jetzt auch im installierten Zustand.**
  Die beiden bisherigen Kandidaten zeigten auf gemeinsame LoxBerry-Ordner; die
  Funktion fiel still auf ihren Vorgabewert zurück.
- **Rechte vor Inhalt, und eine kurze Schreibung ist ein Fehler.** Eine volle
  Karte meldete sich bisher nicht als solche.

### Neue Funktionen

- **Reiter Test mit echter Selbstprüfung.** Eine Zeile je Frage, mit Haken,
  Kreuz oder Fragezeichen: Token, Zugangsdaten, Erreichbarkeit jeder Station,
  der eigene Endpunkt, ffmpeg, wget, php-gd, sockets, MQTT-Gateway samt
  Autostart, Archivgröße, freier Platz, Aufbewahrungsgrenzen, letzte
  Cron-Läufe, Speicherort, die Reiterstruktur und die erzeugte Loxone-Vorlage.
  Ein Punkt, der nicht geprüft werden konnte, zählt **nicht** als bestanden.
- **Loxone-Vorlage zum Herunterladen** im Reiter *Einbindung in Loxone* — je
  Station ein Befehl für Foto und einen für Video —, dazu die vollständige
  Baustein-Liste zum Nachbauen.
- **Mehrere Türstationen.** Eine Tabelle statt eines Feldes, je Zeile Name,
  Adresse, eigene Zugangsdaten und der Miniserver, von dem die Zugangsdaten
  kommen. Am Endpunkt wählt `&station=2` oder `&station=Haustuer` aus.
- **`bild.php`** liefert das letzte Bild aus und verlangt dafür das Token. Das
  offene `lastpicture.jpg` bleibt bei bestehenden Anlagen bestehen, damit sie
  nicht stehenbleiben — im Reiter *Einstellungen* lässt es sich abschalten; seit
  2.2.28 ist es bei einer Neuinstallation ab Werk abgeschaltet.
- **Befristete Bildlinks** für Mails und Meldungen: gültig für eine bestimmte
  Zeit und für wenige Abrufe, ohne Zugriffstoken und ohne Auslösewirkung.
- **Standbild statt Videostrom.** Viele Türstationen liefern unter
  `/jpg/image.jpg` ein fertiges Einzelbild. Der Reiter Test misst, ob Ihre das
  tut; umgestellt wird von Hand — ab Werk bleibt der bisherige Weg.
- **Aufräumen nach Platz** (Megabyte), zusätzlich zu Tagen und Anzahl, mit
  Trockenlauf.
- **Aufnahme in festem Takt**, unabhängig von der Klingel — ab Werk aus.
- **Endpunkt-Selbsttest** `?selftest=1`: beantwortet ohne Auslösung, ob das in
  Loxone eingetragene Token noch stimmt.
- **MQTT: Herzschlag und Themenpräfix.** `…/ok` trägt die Loxone-Zeit des
  letzten Abrufs — daran erkennt Loxone einen stillstehenden Dienst. Der
  MQTT-Reiter zeigt das einzutragende Abo und den Zustand des Gateways.

### Was Sie nach dem Update tun sollten

1. Die Oberfläche einmal öffnen und in den Reiter **Test** sehen. Der Knopf
   *Jetzt vollständig prüfen* fragt auch das Netz ab.
2. Wenn dort steht, dass Ihre Station die Standbild-Adresse beantwortet: im
   Reiter *Einstellungen* auf **Erst das Standbild** umstellen.
3. Wenn Sie mehrere Klingeltaster haben: an die virtuellen Ausgänge
   `&trigger=name` anhängen — dann steht im Dateinamen und im MQTT-Thema, wer
   geklingelt hat.
4. Überlegen, ob das letzte Bild weiterhin ohne Token im Netz stehen soll.

### Was bei der Deinstallation liegen bleibt

> **Ohne den Haken liegt das Archiv ohne Anmeldung im Netz.** Der Webserver des LoxBerry
> liefert `/legacy/` ohne Anmeldung und mit Verzeichnisauflistung aus —
> am ausgelieferten LoxBerry gemessen (Vhost `000-default.conf`, keine
> `.htaccess` unter `webfrontend/legacy/`). Der Haken *Das letzte Bild nur
> mit Token* schützt nur das letzte Bild. Seit 2.2.6 gibt es daneben den
> Haken *Das Archiv nur mit Anmeldung herausgeben*. Seit 2.2.28 ist er bei
> einer Neuinstallation **ab Werk an**; eine bestehende Anlage bleibt, wie sie
> ist, weil sich ohne Gerät nicht messen lässt, ob die Galerien danach noch
> Bilder zeigen. Der Reiter *Test* nennt den Zustand in einer Zeile.

Das Bild- und Videoarchiv unter `webfrontend/legacy/<ordner>_data` (und, falls
eingestellt, unter `<Speicherort>/<ordner>_data`) bleibt erhalten — es sind
Ihre Aufnahmen, und eine Deinstallation kann auch ein Umzug sein. Diese
Aufnahmen zeigen Personen vor der Tür; wer sie nicht mehr braucht, entfernt
den Ordner von Hand. Die Deinstallation nennt den Befehl dafür. Token,
Zugangsdaten und beide Zweitschriften werden entfernt.

## Neu in 2.1.12

**Die unterstützten Türstationen stehen jetzt richtig da.** README und Hilfe
nannten nur die *Intercom Version 2*. Tatsächlich arbeitet das Plugin
gleichermaßen mit **Intercom (Gen. 1)**, **Intercom Gen. 2** und
**Intercom XL** — es fragt bei allen denselben MJPEG-Strom unter
`/mjpg/video.mjpg` ab und kennt keine Modellunterscheidung. Wer eine Gen. 1
oder eine XL besitzt, hätte nach der alten Beschreibung angenommen, das Plugin
sei nichts für ihn.

**Der Plugin-Titel wird wieder aus der `plugin.cfg` gelesen.** `ic_titel()`
holte ihn mit `parse_ini_file()` — die Datei kommentiert aber mit `#`, und PHPs
INI-Zerleger kennt seit PHP 7 nur noch `;`. Er las die Kommentare als
Zuweisungen und brach an der ersten Zeile mit einem Sonderzeichen ab.
`parse_ini_file()` gab dann `false` zurück (gemessen unter 7.4.33 und 8.4.24,
beide gleich), das vorangestellte `@` verschluckte die Warnung, und die
Funktion lieferte still ihren Vorgabewert.

Aufgefallen war es nie, weil der Vorgabewert zufällig derselbe Titel ist. Wer
die `plugin.cfg` änderte, hätte sich aber gewundert, warum die Kopfzeile
stehen bleibt — und genau dagegen war die Funktion gebaut.

Jetzt werden die `#`-Kommentarzeilen vor dem Zerlegen entfernt. Nur ganze
Zeilen, deren erstes sichtbares Zeichen `#` ist — ein `#` **innerhalb** eines
Wertes bleibt erhalten.

## Unterstützte Türstationen

**Loxone Intercom (Gen. 1)**, **Loxone Intercom Gen. 2** und **Loxone Intercom XL**.

**Gemessen wird ausschließlich an einer Intercom XL.** Für die Gen. 1 und
die Gen. 2 steht hier kein Gerät zur Verfügung. Beide sollten laufen — das
Plugin fragt bei allen Stationen denselben MJPEG-Strom ab und kennt keine
Modellunterscheidung —, an einem Gerät nachgewiesen ist das aber nicht. Der
Reiter *Test* beantwortet an Ihrer Station in einem Schritt, welcher Bildweg
trägt; eine Rückmeldung darüber ist willkommen.

Es gibt **keine Modellauswahl** — welcher Abrufweg benutzt wird, ist eine
Einstellung und keine Modellfrage. Zur Wahl stehen im Reiter *Einstellungen*
der MJPEG-Strom unter `/mjpg/video.mjpg`, das Standbild unter
`/jpg/image.jpg` und „erst das Standbild, sonst den Strom"; ab Werk bleibt es
beim Strom. Die Zugangsdaten holt sich das Plugin aus der
Miniserver-Konfiguration, je Station lässt sich ein eigener Standbildpfad
eintragen. Der Reiter *Test* holt ein Bild ohne Umweg über Loxone und
beantwortet in einem Schritt, welcher Weg Ihre Station trägt.

*Berichtigt in 2.2.6:* bis dahin stand hier „nichts modellabhängig
einzustellen" — und 110 Zeilen weiter unten beschrieb dieselbe Datei die
Umstellung auf das Standbild.

Das Plugin ist QuickAndDirty aus einem Beitrag des Loxforum.com entstanden.

https://www.loxforum.com/forum/hardware-zubeh%C3%B6r-sensorik/330121-loxone-intercom-gen2-webschnittstelle-um-bild-video-rauszubekommen/page3#post343007
https://www.loxforum.com/forum/hardware-zubeh%C3%B6r-sensorik/353631-warnung-loxone-intercom-gen-2-aktuell-bekannte-probleme#post356031


## Installation

Aktuelle Release URL in das URL Feld bei der Loxberry Plugininstallation kopieren.

## Funktionsumfang

- Manuelle Bildaufname über Trigger
  ( http://<IP>/plugins/intercom/getpicture.php?token=<TOKEN> )
- LoxConfig Intercom Bild an Loxberry Plugin über Virtuellen Ausgang übergeben
- Webhook via POST-/GET-Request bzw. MQTT-Broker
- Bilder Archiv für Bilder die über URL Trigger angestossen wurden
- Video aufnahme durch URL Trigger mit Angabe der Videolänge (1 bis 300 Sekunden;
  ein Wert ausserhalb wird seit 2.2.6 abgewiesen, nicht mehr still gekappt:
  http://<IP>/plugins/intercom/getvideo.php?s=<SEKUNDEN>&token=<TOKEN> )
- Videoaufnahmen mit Zeitstempel (optional) über Trigger
  ( http://<IP>/plugins/intercom/getvideo.php?s=<SEKUNDEN>&token=<TOKEN> )
- Video Archiv
- Video stream Proxy
  ( http://<IP>/plugins/intercom/mjpgproxy.php?token=<TOKEN> ) — der Abrufer
  braucht die Zugangsdaten der Türstation nicht, wohl aber das Zugriffstoken.
  *Berichtigt in 2.2.6:* hier stand „ohne authentifizierung"; seit 1.6.0
  verlangen alle Endpunkte ein Token.
- Beim Klingeln melden (Einstellung, ab Werk aus): eine Signal-Nachricht über das
  Plugin SignalBot mit befristetem Bildlink (24 Stunden, fünf Abrufe) und/oder eine
  Ansage über das Plugin Sprachsteuerung - nur bei den eingetragenen Auslösern
  (ab Werk `klingel`, also `&trigger=klingel`), höchstens einmal je 60 s und
  Station, und ohne Bild, wenn die Station keines liefert. Quelle ist der Endpunkt des anderen
  Plugins auf demselben LoxBerry (`/plugins/<Ordner>/index.php`, `aktion=senden`
  bzw. `aktion=sprechen`) mit dessen Zugriffstoken. Fehlt es oder schweigt es,
  läuft das Klingeln unverändert; Protokoll und Reiter Test sagen es.
- Beim Klingeln selbst ansagen (seit 2.2.18, ab Werk aus): über die gemeinsame Sprachausgabe der
  Plugins dieses Hauses an den Loxone Music Server, MusicServer4Home, eine eigene Adressvorlage,
  Alexa-NG oder Google-Lautsprecher (Chromecast 4 Lox NG) – bei denselben Auslösern und mit derselben
  60-s-Grenze wie oben, der Satz aus der Sprachdatei. Adresse und Vorlage müssen im Heimnetz liegen;
  die Sprechtoken stehen in keiner Sicherung. Testansage und Prüfzeile im Reiter Test.
- Einbindung in Loxone (Reiter, Schritt 9): die Seite „Intercom“ aus dem
  [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt)
  mit Anleitung, 29 Bausteinen und Bild; Importdateien für die Steuerbefehle (je Station Foto, Foto ohne
  Meldung, Video) und für die Rückmeldungen über das MQTT-Gateway.
- Lebenszeichen `status/ok` (MQTT): die Türstation wird einmal je Minute kurz
  angefragt (kein Bild, kein Archiv); 1 heißt, sie hat in den letzten drei
  Minuten geantwortet.
- Reiter Test: die Zeile „Letzter Webhook-Fehler" nennt Webhook, HTTP-Code bzw.
  Grund und Zeit, nie die Adresse.

## Anwendungsfälle

- Bild / Video aufzeichnen wenn der Briefkasten über einen Sensor auslöst
- Bild / Video aufzeichnen wenn der Näherungssensor auslöst oder ein Bewegungsmelder
- Bilder der Intercom inhouse archivieren (sonst liegen sie nur auf der SD Karte in der Intercom)

## Dank

Vielen Dank an das Loxberry Forum speziell Laubi und hismastersvoice für die Informationen zum Bilderauslesen.

Folgende Librarys wurden verwendet

- https://github.com/simonwalz/php-mjpeg-proxy
- http://www.lavrsen.dk/foswiki/bin/view/Motion/MjpegFrameGrabPHP

## Änderungen

Die Freigabenotiz zu jeder Fassung steht bei den Releases:
<https://github.com/timanders22/LoxBerry-Plugin-Intercom/releases>

Die Liste darunter stammt vom Vorautor und endet bei 1.3.6. Sie bleibt stehen,
weil es zu v1.3.5 und v1.3.6 **keine Release-Seite** gibt — nachgesehen am
31.08.2026 über die Schnittstelle: 20 Releases, diese beiden nicht darunter.
Für alles ab 2.0.0 gilt der Verweis oben.

1.3.6

- FUntionalität für das Löschen aller Bilder / Videos hinzugefügt.

1.3.5

- Video Webhook funktionierte nicht wurde nun behoben

1.3.4

- Video Webhook (POST/GET/MQTT)

1.3.3

- update fix

1.3.2

- Einstellungen Verzeichnis gewechselt und Speicherung übersteht nun das Update
- Alte Medien werden nach Update nun nicht mehr gelöscht

1.3.1

- ffmpeg hinzugefügt
- Videoaufzeichnung kann über URL Trigger angestossen werden. Videolänge als Parameter.
- video von mjpgproxy.php mit ffmpeg aufnehmen und abspeichern.

## Feature Requests 

- Zeitstempel als option video / Foto
- ffmpeg mit plugin mit installieren
- update testen ob bilderarchiv bleibt
- update testen ob einstellungen bleiben
- eine Einstellmöglichkeit, wo die Bilder genau landen (z.B. auf einem externen USB-Speicher)
- evtl objekterkennung
- Bild an TV senden (Android TV)
- Timelapse Funktion jeden Tag ein Foto schießen zu bestimmter Uhrzeit
- Bild alle X Sekunden mit Bilderkennung!? javscript library?
- Bild bei Briefkaseten trigger (mehrere trigger ermöglichen)
- aktuell geht das Auslesen nur für den ersten hinterlegten Miniserver

- Bilder bei update nicht löschen
- AI erkennung bei getpicture.php 
- schauen was machen andere klingeln noch so was man übernehmen kann

## Umstieg auf 2.0.0

Ab 2.0.0 heißt das Plugin **Intercom**, Ordner `intercom`. Es ist damit
vollständig vom Original getrennt und kann daneben installiert werden. Dafür
wandern die Adressen mit — **bitte vor dem Update lesen.**

### In Loxone Config nachziehen

Jeder virtuelle Ausgang, der auf das Plugin zeigt, muss von
`/plugins/intercom22lox/…` auf `/plugins/intercom/…` umgestellt werden:

| bisher | ab 2.0.0 |
|---|---|
| `http://<LoxBerry>/plugins/intercom22lox/getpicture.php` | `http://<LoxBerry>/plugins/intercom/getpicture.php` |
| `http://<LoxBerry>/plugins/intercom22lox/getvideo.php?s=…` | `http://<LoxBerry>/plugins/intercom/getvideo.php?s=…` |
| `http://<LoxBerry>/plugins/intercom22lox/mjpgproxy.php` | `http://<LoxBerry>/plugins/intercom/mjpgproxy.php` |
| `http://<LoxBerry>/plugins/intercom22lox/lastpicture.jpg` | `http://<LoxBerry>/plugins/intercom/lastpicture.jpg` |

Das Zugriffstoken (seit 1.6.0 Pflicht) hängt unverändert an jeder dieser
Adressen. Die fertigen Adressen samt Token stehen im Reiter
**Einbindung in Loxone**.

### Im MQTT-Gateway nachziehen

Die Themen heißen ebenfalls neu. Das Abo `intercom22lox/#` ist auf `intercom/#`
zu ändern, und die Bausteine, die auf die Themen hören, entsprechend:

| bisher | ab 2.0.0 |
|---|---|
| `intercom22lox` | `intercom` |
| `intercom22lox/video` | `intercom/video` |
| `intercom22lox/trigger/NAME` | `intercom/trigger/NAME` |
| `intercom22lox/ai` | `intercom/ai` |

### Was von selbst passiert

- **Das Bild- und Videoarchiv wird übernommen.** `postinstall.sh` verschiebt
  `webfrontend/legacy/intercom22lox_data` nach `…/intercom_data`. Verschoben
  wird nur, wenn der neue Ordner noch nicht existiert — ein vorhandenes Archiv
  wird unter keinen Umständen überschrieben. Klappt das Verschieben nicht, steht
  der Befehl für die Hand in der Installationsausgabe.
- **Die Protokollansicht findet auch den alten Bestand.** Gesucht werden
  `intercom.log` und `intercom22lox.log`.
- **Der Speicherort auf externem Medium** wird jetzt aus dem Ordnernamen
  abgeleitet statt fest eingetragen. Wer einen Pfad hinterlegt hat, bekommt dort
  einen Ordner `intercom_data`; der alte `intercom22lox_data` bleibt liegen und
  kann nach dem Umstieg von Hand entfernt werden.

### Was Sie selbst tun müssen

Die Konfiguration (Adresse der Intercom, Webhooks, Speicherort, KI-Einstellungen)
wandert **nicht** mit, weil LoxBerry das Plugin als neues führt. Sie ist einmal
neu einzutragen. Ein Blick in die alte Oberfläche vor der Deinstallation lohnt
sich.

## Änderungen in 1.6.0

### Sicherheit — bitte zeitnah aktualisieren

**Befehlsausführung über die Host-Kopfzeile (`getvideo.php`).** Das Skript setzte
`$_SERVER['HTTP_HOST']` unmaskiert in eine Zeichenkette ein, die an die Shell
ging — zweimal, im ffmpeg-Aufruf und im angehängten `wget`. `HTTP_HOST` ist der
Inhalt der Host-Kopfzeile und wird ausschließlich vom Aufrufer bestimmt. Eine
Anfrage mit einer passend gewählten Host-Kopfzeile brachte den LoxBerry dazu,
einen beliebigen Befehl auszuführen. Die Datei liegt unter `webfrontend/html/`,
also im **unangemeldeten** Bereich, und hatte **keine** Zugriffsprüfung: wer den
LoxBerry über HTTP erreichte, hatte eine Befehlszeile darauf.

Behoben durch drei Dinge: für Aufrufe an den eigenen Rechner wird `127.0.0.1`
benutzt (die Host-Kopfzeile wird dafür gar nicht gebraucht), jedes Argument läuft
durch `escapeshellarg()`, und der Aufruf verlangt ein Token. Gegen sechs
Einschleusungsmuster geprüft: vorher fünf ausführbar, nachher keines — der Host
kommt in der Befehlszeile nicht mehr vor.

*Zur Einordnung des ursprünglichen Befunds:* der Prüfer zielte auf
`$_REQUEST['s']`. Dort ist die Lage milder — `is_numeric()` lässt zwar `1e3` oder
`" 12"` durch, aber keine Shell-Sonderzeichen. Aus `s` ließ sich keine
Befehlsausführung bauen, wohl aber eine 1000-Sekunden-Aufnahme. `s` ist jetzt
eine ganze Zahl zwischen 1 und 300.

**Alle Endpunkte waren ungeschützt.** `getpicture.php`, `getvideo.php`,
`videowebhook.php` und `mjpgproxy.php` liegen im unangemeldeten Bereich und
hatten keinerlei Prüfung. Jedes Gerät im Netz konnte den **Kamerastrom der
Haustür** mitlesen, Bilder auslösen und Videoaufzeichnungen starten. Alle vier
verlangen jetzt ein Zugriffstoken; `timelapse.php` und `cleanup.php` laufen nur
noch über die Kommandozeile (Cron) und weisen HTTP-Aufrufe ab.

### Weitere behobene Fehler

- **Endlosschleife im Bildabruf.** `while (substr_count($r,"Content-Length") != 2)`
  hatte keine Abbruchbedingung. In `timelapse.php` war der Wächter bereits
  richtig eingebaut, in `getpicture.php` fehlte er — jetzt dort ebenso, dazu eine
  Zeitgrenze auf dem Datenstrom.
- **Halbe JPEGs.** `file_put_contents("lastpicture.jpg", ...)` schrieb unmittelbar
  in die Zieldatei. Klingel und Bewegungsmelder gleichzeitig, und beide Prozesse
  schrieben ineinander. Jetzt Zwischendatei und `rename()`.
- **Fest eingetragener Ordnername.** `require_once "../../../htmlauth/plugins/<Ordner>/config.php"`
  stand in sechs Dateien, dazu in `script.js`, `live.php` und `videoarchive.php`.
  Bei einer Zweitinstallation heißt der Ordner `intercom_01` — dann zeigten
  alle Verweise auf die Vorgängerinstallation oder ins Leere. Der Ordnername wird
  jetzt ermittelt.
- **Ungeprüfter Dateiname** in `videowebhook.php`: jetzt `basename()`, ein Muster
  und die Prüfung, dass die Datei im Archiv wirklich existiert.
- **Webhooks ohne Zeitgrenze.** `file_get_contents($url)` ohne Zusammenhang nimmt
  `default_socket_timeout`, üblicherweise 60 Sekunden. Ein abgeschalteter
  Node-RED hielt den Aufruf eine Minute fest, und der Miniserver wartete mit.
  Auch die cURL-Aufrufe hatten keine Zeitgrenze.
- **MQTT ohne `Bluerhinos\phpMQTT`.** Jetzt über das LoxBerry-MQTT-Gateway per
  UDP — ein Paket statt einer TCP-Verbindung mit Anmeldung, und keine fremde
  Bibliothek mehr, die unter PHP 8 ausfallen kann.
- **`json_encode`-Falle beim Speichern.** Die alte Prüfung hätte eine geleerte
  Konfigurationsdatei für einen Erfolg gehalten.
- **Falscher Parametername in der Anleitung.** Dort stand `getvideo.php?time=15`;
  das Skript liest `s`. Jede so ausgelöste Aufnahme war die voreingestellten
  20 Sekunden lang.

### Update-Skripte

`${ARGV1}_upgrade` statt `$ARGV1\_upgrade`, und die Sicherung liegt nicht mehr
unter `/tmp` (auf dem LoxBerry eine Ramdisk), sondern unter
`data/plugins/<Ordner>/upgrade_sicherung`. Das Bild- und Videoarchiv wird dabei
**nicht** kopiert, sondern nur an seinen dauerhaften Ort verschoben, falls es
noch im alten Plugin-Ordner liegt — eine Kopie von mehreren Gigabyte in einer
Ramdisk wäre im besten Fall sinnlos.

Der auskommentierte `websocat`-Block in `preroot.sh` ist ersatzlos entfernt.

### Nach dem Update

Die Plugin-Oberfläche einmal öffnen: dort steht das neu erzeugte Zugriffstoken
und die fertigen Adressen für die Virtuellen Ausgänge. **Ohne Token weisen die
Endpunkte jeden Aufruf ab** — bestehende Loxone-Konfigurationen müssen einmalig
angepasst werden. Das ist der Preis dafür, dass die Haustürkamera nicht mehr für
jeden im Netz offensteht.

### Zur Frage einer Abspaltung

Diese Fassung wird in einem **eigenen Repository** gepflegt:
[timanders22/LoxBerry-Plugin-Intercom](https://github.com/timanders22/LoxBerry-Plugin-Intercom).
Daraus folgt dreierlei.

**Die Angaben unter `[AUTHOR]` sind eine eigene Projektkennung geworden.** Sie
sind kein Urhebervermerk, sondern das Feld, aus dem LoxBerry zusammen mit
`[PLUGIN] NAME` die Kennzahl bildet, unter der es Installation und Updates
führt. Bis 1.3.6 stand dort der Originalautor mit seiner privaten Mailadresse —
und `RELEASECFG` zeigte auf sein Repository: LoxBerry hätte diese Fassung beim
nächsten Update-Lauf durch die ältere Originalfassung ersetzt. Die
urheberrechtliche Nennung steht jetzt dort, wo sie hingehört: in `NOTICE`, hier
im README und auf der Hilfeseite.

**`NAME` und `FOLDER` heißen seit 2.0.0 `intercom`.** Damit ist die Trennung vom
Original vollständig: eigene Kennung, eigener Ordner, eigener Name. Beide
Fassungen lassen sich nebeneinander installieren, ohne sich in die Quere zu
kommen. Der Preis steht unten unter [Umstieg auf 2.0.0](#umstieg-auf-200) — die
Adressen wandern mit.

**`AUTOMATIC_UPDATES` steht wieder auf `true`**, jetzt aber auf das eigene
Repository gerichtet. Die frühere Begründung für das Abschalten — ein Downgrade
auf das Repository des ursprünglichen Entwicklers — ist damit gegenstandslos
geworden, nicht widerlegt.

### Herkunft und Lizenz

Grundlage ist [intercom22Lox von **bladerb**](https://github.com/bladerb/intercom22lox),
Apache-Lizenz 2.0. Die hier vorgenommenen Änderungen wurden dem Originalautor
zuerst als Pull Requests angeboten; die vollständige Liste steht in `NOTICE`
(Apache-Lizenz 2.0, Abschnitt 4 b). Der Lizenztext in `LICENCE` ist unverändert.

### Aufgeräumt (Altbestand im Paket)

- **`webfrontend/html/tv/send.py`** — ein Bastelversuch mit fest eingetragener
  fest eingetragener fremder IP-Adresse, der ein pip-Paket voraussetzt, das nirgends
  installiert wird. Er lag im **unangemeldeten** Bereich; Apache hat dort keinen
  Handler für `.py` und hätte die Datei samt der IP als Klartext ausgeliefert.
  Die Funktion selbst steckt längst richtig in `getpicture.php`.
- **`webfrontend/html/archive/` und `webfrontend/html/videoarchive/`** — leer, von
  keiner Zeile Code angesprochen. Das Archiv liegt seit Langem unter
  `webfrontend/legacy/<Ordner>_data/`, damit die Bild- und Videoadressen ein
  Plugin-Update überstehen; `preupgrade.sh` holt Altbestände aus den alten
  Ordnern noch ab.
- **`data/data.json`** — 0 Byte groß und im ganzen Plugin nie angesprochen. Der
  Ordner `data/` ist damit ersatzlos entfallen.
- **`config/data.json` war ebenfalls leer** — und eine leere Datei ist kein
  gültiges JSON (`json_decode('')` liefert `null`, nicht ein leeres Objekt).
  Enthält jetzt `{}`.
- **`preinstall.sh` und `preroot.sh`** — beide bestanden ausschließlich aus
  Variablenzuweisungen der LoxBerry-Vorlage und `exit 0`. `preroot.sh` gab
  zusätzlich `$TEMPDIR`, `$ARGV3` und `$ARGV4` aus — drei Namen, die es in
  dieser Datei gar nicht gibt (sie heißen dort `PTEMPDIR`, `PDIR`, `PVERSION`).
  Diese Zeilen haben also seit jeher leere Werte gedruckt.

  Der Nebeneffekt zählt: das Plugin hat damit **kein Skript mehr, das als root
  läuft** — und es braucht auch keines.
- **`postinstall.sh`** war ebenfalls reine Vorlage. Es legt jetzt die
  Archivordner an, setzt `data.json` auf `0600` (darin stehen das Zugriffstoken
  und die Zugangsdaten der Webhooks), prüft, ob `ffmpeg` vorhanden ist, und weist
  auf die neue Token-Pflicht hin.
- **`.gitignore`** ergänzt, damit `lastpicture.jpg`, `.tmp`-Reste und
  `__pycache__` nicht wieder mit ins Paket wandern.


## Fassung 2.2.8 — die Cron-Aufträge erreichen bestehende Anlagen wieder

**Betrifft nur den Aktualisierungsfall** — den Zustand, den eine
Neuinstallation nie durchläuft.

Bis 2.2.7 lieferte dieses Plugin seine beiden Aufträge als `cron/crontab`
aus. Am Quelltext des Installateurs nachgemessen, nicht vermutet:

| Stelle | Was dort steht |
|---|---|
| `plugininstall.pl:989` | kopiert **nur, wenn** `system/cron/cron.d/<Name>` noch **nicht existiert** |
| `plugininstall.pl:1571` | entfernt sie **ausschließlich beim Deinstallieren** („only on uninstall“) |
| `plugininstall.pl:987-998` | die **Ordner** unter `cron/` werden bei **jedem** Upgrade neu kopiert |

Auf einer bestehenden Anlage erreichte eine Änderung an `cron/crontab` also
**nie** an: die Zeilen, die dort liefen, waren die der **ersten**
Installation. Am 07.09.2026 an der laufenden Anlage bestätigt —
`cron.d/intercom` stammte vom 10.08.2026.

43 Linien dieses Bestands liefern über die Ordner aus; diese und
Smartmeter-classic waren die beiden letzten mit `crontab`.

### Die alte Datei wird entfernt — sonst laufen die Aufträge doppelt

Der Installateur lässt `cron.d/intercom` liegen. Wer nur den Ordner
ergänzt, hat danach **beide** Wege aktiv — der Zeitraffer liefe zweimal je
Minute. Das neue `postroot.sh` entfernt sie.

**Warum postroot und nicht postupgrade**, am Gerät gemessen: `postupgrade`
läuft per `sudo -n -u loxberry`, der Ordner `system/cron/cron.d` ist
`drwxrwxr-x root root`, und `loxberry` ist nicht in der Gruppe root —
`sudo -u loxberry touch …/cron.d/.probe` endet mit *Permission denied*. Wer
im Verzeichnis nicht schreiben darf, kann darin auch nichts löschen.
`postroot` läuft als root und nach `postupgrade`.

### Eine Verhaltensänderung, und sie gehört genannt

Die Archiv-Bereinigung lief bis 2.2.7 um **3:35** — die crontab konnte eine
Uhrzeit nennen. Der Ordnerweg kann das nicht: `cron.daily` startet das
System, auf dieser Anlage um **4:23** (gemessen in `/etc/cron.d/lbdefaults`).
Für eine tägliche Bereinigung ist das ohne Belang. Der Zeitraffer bleibt
minütlich.

Die Ausgabe geht weiter über `logger` ins Systemprotokoll — nicht nach
`/dev/null`, aus demselben Grund wie seit 2.1.13.

## Fassung 2.2.6 — was die Durchsicht vom 04.09.2026 gefunden hat

Eine vollständige Gegenlesung von 2.2.5 mit der Hausprüfkette und zwei neu
gebauten Prüfständen (`endpunkte.py`, 55 Aufrufe in drei Tokenlagen;
`sicherung.py`, sechs Fälle am echten Formular). Das Freigabetor war grün;
gefunden wurden 33 Punkte. Die schwersten:

- **Der Knopf „Einstellungen sichern" lieferte keine Datei.** `ic_stil.php`
  wurde 100 Zeilen vor dem Download-Handler eingebunden und gab dabei 7200
  Byte aus; die Kopfzeilen waren gesendet, bevor `header()` lief. Über HTTP
  gemessen: `Content-type: text/html`, kein `Content-Disposition`, und der
  Rumpf war das Stylesheet mit dem JSON am Ende. Der Fehler steckte schon in
  2.2.3. Jetzt stehen beide Sicherungs-Handler ganz vorn bei den übrigen
  Downloads, und der Stilblock kommt nach dem Seitenkopf.
- **Beim Zurückspielen wurde nur der Schlüssel geprüft, nie der Wert.**
  Gemessen mit einer hochgeladenen Datei: aus dem Zugriffstoken wurde die
  Zahl `12345`, aus dem Speicherpfad ein Feld, aus dem MQTT-Präfix eine
  Zeichenkette mit Zeilenumbruch — und ein Zeilenumbruch im Thema schleust
  eine zweite Zeile in jedes Datagramm ans Gateway. Jeder Wert läuft jetzt
  gegen dieselbe Prüfung wie im Formular; eine Beanstandung heißt weiterhin,
  dass **gar nichts** geschrieben wird.
- **Das Bild- und Videoarchiv liegt ohne Anmeldung im Netz** (siehe oben).
  Neuer Haken, ab Werk aus, plus eine Zeile im Reiter *Test*.
- **Der Knopf zum Zurückspielen hieß „Zurück zur Übersicht"** — derselbe
  Text, den die beiden Galerien für ihren Rückweg benutzen — und hatte als
  einziger schaltender Knopf keine Rückfrage. Beides berichtigt.
- **Die Aufnahmedauer wurde still gekappt.** `?s=999` ergab eine
  300-Sekunden-Aufnahme ohne Meldung, während die Oberfläche „1 bis 300"
  zusagt. Jetzt wird abgewiesen und gemeldet.
- **„90 Tage" im Formular, keine Grenze im Aufräumen.** Auf einer frischen
  Anlage zeigte das Feld 90, `ic_aufbewahrung()` rechnete mit 0 und die
  tägliche Bereinigung löschte nichts. Die Vorgabewerte stehen jetzt in
  `ic_vorgaben()`, aus der beide Seiten schöpfen.
- **Das Zugriffstoken verließ das Haus.** Wer die offene Bildkopie
  abschaltete, bekam die Adresse `bild.php?token=…` in die MQTT-Nutzlast
  (mit Retain, also dauerhaft im Broker) und in jeden Webhook. Jetzt steht
  dort ein befristeter Bildlink (24 Stunden, fünf Abrufe).
- **`php-curl` und `php-xml` fehlten in `dpkg/apt`.** Ohne curl feuerten
  Webhooks, Anzeigegerät und Objekterkennung nie, ohne dass etwas darüber
  stand; ohne php-xml starb die Selbstprüfung mit einem fatalen Fehler. Beide
  Pakete stehen jetzt dort, alle Absprungstellen schreiben eine Zeile, und
  der Reiter *Test* fragt danach.
- **Zeitraffer und Bereinigung teilten sich eine Sperre** und trafen sich
  jeden Tag um 03:35; verlor die Bereinigung, entfiel sie für einen Tag.
  Eigene Sperre, mit kurzer Wartezeit.
- Dazu die tote CSS-Klasse `.sm-warnung` an genau dem Satz, der die
  Sicherungsdatei zum Geheimnis erklärt, eine Legende, die den grünen Punkt
  mit dem orangen Text erklärte, vier ungeschützte Zugriffe in `menu.php`,
  ein `rm -rf` auf einen Pfad, den nichts anlegt, zwei Erfolgsmeldungen ohne
  Erfolgsprüfung und zwölf Textstellen, die etwas anderes sagten als der
  Code tut.

**Was ausdrücklich nicht geprüft ist:** keine Fassung dieser Linie ist je an
einer Anlage gemessen worden. Offen bleiben die Türstation (welcher der drei
Bildwege trägt) und MQTT mit Retain am laufenden Gateway.

## Fassung 2.2.5 — drei Ausgaben roh statt maskiert

Drei Sprachwerte tragen `<b>`; sie liefen durch die maskierende
Ausgabefunktion, und auf dem Bildschirm standen die spitzen Klammern im
Klartext. Umgestellt auf die rohe Ausgabe. Sonst nur die Fassungsnummer.

## Fassung 2.2.4 — der Stat-Zwischenspeicher
Die Protokollkappung (262 144 Byte) stand in
`webfrontend/htmlauth/ic_lib.php:1016`. PHP merkt sich aber die Antworten
von `stat()`: innerhalb **eines** Prozesses sieht `filesize()` die erste
Größe und danach nie wieder eine neue — `file_put_contents(…, FILE_APPEND)`
macht den Eintrag nicht ungültig. Die Kappung fällt dann still aus.

Gemessen am 29.08.2026, 20 000 Zeilen im selben Prozess:

| | ohne `clearstatcache` | mit |
|---|---|---|
| PHP 7.4.33 | 1 220 000 Byte, **nicht gekappt** | 220 332 Byte, gekappt |
| PHP 8.4.24 | 220 332 Byte, gekappt | 220 332 Byte, gekappt |

Die beiden PHP-Fassungen verhalten sich also verschieden — und LoxBerry 3.x
fährt 7.4. Wer nur unter 8.4 misst, sieht den Fehler nie. Folgen hatte das
hier nicht: die Aufrufer sind kurzlebig, und ein **frischer** Prozess kappt
richtig. Eine Funktion darf aber nicht davon abhängen, wer sie wie oft ruft.

Abhilfe: `clearstatcache(true, …)` **vor** dem Tor; der zweite Parameter
beschränkt das Leeren auf diese eine Datei. Dasselbe Muster tragen Robonect,
Saugroboter, SignalBot, Octopus, Sprachsteuerung und WärmepumpeCloud schon
länger — es ist am 29.08.2026 im ganzen Bestand nachgezogen worden.

