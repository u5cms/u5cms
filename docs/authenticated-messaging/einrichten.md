# Eine Evidence-Box einrichten und bis zur Ablage prüfen

Mit dieser Anleitung richtet ein Betreiber eine neue u5CMS-Box ein und verfolgt eine erfundene Meldung vom persönlichen Login bis zum wieder geöffneten Archivpaket. Für das Formular mit vollständiger E-Mail-Kopie braucht es einen vollständigen u5CMS-Release ab **12.10.22**. Die Beispiele verwenden einen separaten Testmandanten.

## 1. Komponenten vor der Installation bereitstellen

| Komponente | Bezugsquelle und Inhalt | Woran erkennt man, dass sie bereit ist? |
| --- | --- | --- |
| u5CMS | Freigegebener Release mit [Evidence-Modul](../../form-evidence.inc.php), Formularhandlern und [CMS-Schema](../form-evidence-schema.sql). | CMS und Formulare funktionieren im neuen Mandanten. |
| Identitätsanschluss | Föderationsbetrieb liefert SP-Registrierung, Vertrauensmetadaten, passende SimpleSAMLphp-Version und freigegebenes Authentisierungsniveau. | Ein persönliches Testkonto erhält am vorgesehenen SP genau die vereinbarten Attribute. |
| SAML-Archivschreiber | Vom Integrationsbetrieb das passende SimpleSAMLphp-Modul mit Installationsschema beschaffen. Im hier beschriebenen Aufbau heisst der Filter `samlarchive:ArchiveResponse`. | Ein frisches Login hinterlegt genau die zugehörige Originalantwort in der Datenbank der neuen Box. |
| Feldverschlüsselung | Vom Integrationsbetrieb die zusammengehörenden Versionen von Formdata-Plugin, API, Browserleser, CLI-Job und Archiv-Lesehilfen beziehen. | Eine verschlüsselte Testmeldung kann mit dem gesicherten Schlüsselpaket wieder gelesen werden. |
| Kumulatives Archiv | Privates Betriebspaket mit ZIP-Worker, Versandtext, Archiv-README, Konfigurationsvorlage und kompatiblem Offline-Leser beschaffen. | Der Worker erzeugt ein verschlüsseltes Paket und protokolliert den Versand je Archivempfänger. |

**Für den Nachbau aus einer bestehenden Installation** die freigegebenen Programmversionen, Installationsschemas und leeren Konfigurationsvorlagen übernehmen. Eine neue Box erhält eigene Mandantenwerte, leere Falltabellen, ein leeres Versandjournal und einen neuen Worker-Zustand. Für die Wiederherstellung einer bestehenden Box hingegen sind deren Originaldaten, historische Schlüssel und Versandzustand erforderlich. Der öffentliche CMS-Release enthält die drei Standorterweiterungen der letzten drei Tabellenzeilen nicht.

## 2. Persönliches Login mit dem SAML-Original verbinden

1. Eigenen HTTPS-Host und eigene CMS-Datenbank anlegen. Beim Identitätsanbieter die **Metadaten des neuen SP** registrieren. Entity-ID, Assertion Consumer Service (ACS), Zertifikat, Authsource, Identitätsprüfniveau und E-Mail-Attribut mit dem Föderationsbetrieb abgleichen. In u5CMS die zugehörige SimpleSAMLphp-Konfiguration und Authsource eintragen und den Mock-Login ausschalten. [SAML-Einrichtung](../saml.md)
2. Falls eine vorgelagerte Zugangsschranke vorgesehen ist, diese gesondert konfigurieren. Sie öffnet den Weg zum persönlichen Login. Die Absenderzuordnung entsteht erst aus dessen validierter SAML-Antwort.
3. Den Archivfilter in der zur SimpleSAMLphp-Version passenden Modulstruktur installieren und aktivieren. Das **vollständige Schema des Schreibers** in der Zieldatenbank bereitstellen. Der Schreiber speichert neben den vom CMS gelesenen Spalten weitere Metadaten. Das CMS-Migrationsskript aus Schritt 3 unten bedient einen anderen Zweck.
4. Den Filter in der Verarbeitungskette der betreffenden SP-Authsource ergänzen. Beispiel für einen HTTP-POST-Anschluss mit diesem Modul, innerhalb des bestehenden `authproc`-Arrays. Die Priorität muss in der lokalen Kette frei sein. Der Filter benötigt die ursprüngliche POST-Antwort und den Zustand der validierten Anmeldung.

   ```php
   50 => [
       'class' => 'samlarchive:ArchiveResponse',
       'cmsConfigFile' => '/srv/example/box/config_db.php',
   ],
   ```

5. Mit einem frischen persönlichen Login testen. Für die **Response-ID und den Issuer genau dieser Sitzung** sowie die konfigurierte Authsource die folgende lesende Abfrage ausführen. Die Beispielwerte ersetzen. Erwartet werden genau eine Zeile und zweimal der Wert 1. Den XML-Hash später mit der Formularmeldung vergleichen. Der Schreiber muss bei einem Archivierungsfehler die Anmeldung abbrechen.

   ```sql
   SELECT id,
          SHA2(saml_response_b64, 256) = saml_response_sha256 AS archiv_hash_ok,
          FROM_BASE64(saml_response_b64) IS NOT NULL AS xml_dekodierbar,
          SHA2(FROM_BASE64(saml_response_b64), 256) AS xml_sha256
   FROM saml_response_archive
   WHERE BINARY response_id = 'RESPONSE-ID'
     AND BINARY idp_entity_id = 'ISSUER'
     AND BINARY authsource = 'AUTHSOURCE';
   ```

Der CMS-Leser erwartet eine lesbare Assertion und prüft die E-Mail aus XML, archivierten Attributen, aktiver Sitzung und CMS-Konto. Die Prüfung der IdP-Signatur erfolgt im SAML-Anschluss. Metadaten, Zertifikate und damalige Validierungsgrundlagen für eine spätere Prüfung aufbewahren. [Archivvertrag](setup.md#2-provide-the-protected-saml-archive)

## 3. Absendernachweis und Formular einschalten

1. In der **CMS-Datenbank** die bestehende Struktur kontrollieren. Aus dem [SQL-Skript](../form-evidence-schema.sql) die fehlenden Strukturen einmalig ergänzen: `formdata.sender_evidence_json` und `form_evidence_mail`. Ein bestehender Datenbestand bleibt erhalten.
2. Einen eigenen zufälligen HMAC-Schlüssel erzeugen und ihn dem PHP-Webprozess über die geschützte Konfiguration bereitstellen. In der privaten `config.php` nach der Betreiberadresse den [vollständigen Konfigurationsblock](setup.md#4-configure-the-private-site-settings) einsetzen. Er setzt `saml-archive-v1`, prüft den Schlüssel, definiert erlaubte interne Formularadressen, lädt das Modul und ruft `u5EvidenceGuardEntry()` auf. Der Modus gilt für die ganze Installation. Bei Schlüsselwechseln die zur Verifikation früherer Fälle benötigten Schlüssel behalten.
3. Das [native Formular samt Bestätigungsseite](setup.md#5-create-the-message-form) anlegen. Für die persönliche Erklärung einen Pflichtwert mit dem Erklärungstext vorsehen. Die freigegebenen Formular- und Hinweistexte je Sprache und Einsatzzeitraum versionieren. Für eine vollständige persönliche Kopie `em2cu=copy` und die [Kopierfelder](setup.md#optional-native-form-copy-121022-or-later) setzen. Den gewünschten Empfänger sichtbar bestätigen lassen, wenn die eingegebene Kontaktadresse vom Login abweichen darf.

| Versand bei einer Meldung | Aktivierung und Nachweis |
| --- | --- |
| Betreiber | `in2my=on` an `$mymail`, Journalrolle `admin`. |
| Formularverantwortliche | `em2me=on` an das freigegebene `ouremail`, Journalrolle `owner`. Mindestens ein interner Weg muss aktiv sein. |
| Persönliche Kopie | `em2cu=copy` mit Kontaktadresse, Journalrolle `receipt`. `on` liefert nur Referenzen. Die Kontaktadresse bleibt von der nachgewiesenen Identität unterscheidbar. |
| Archivpaket | Eigene Empfängerliste im ZIP-Worker. Dieser Versand hat seinen eigenen Zustandsnachweis und kann zeitlich später erfolgen. |

## 4. Feldverschlüsselung und Archivversand in Plesk anschliessen

Die folgenden Namen und Zeitpläne gehören zur beschriebenen Referenzintegration. Absolute Pfade, Datenbank, Host und Benutzer auf den neuen Mandanten abbilden. Die Referenzimplementierung prüft zugelassene Hosts und Verzeichnisnamen und lädt Hilfsdateien über standortgebundene Pfade. Für einen neuen Host braucht es eine dafür konfigurierte Fassung von CLI-Job, API und Archiv-Worker. Vor dem ersten Lauf kontrollieren, welche Datenbank, welches Schlüsselverzeichnis und welchen Ausgabeordner jeder Prozess tatsächlich öffnet.

**Feldverschlüsselung**

1. Laufzeitdateien der Erweiterung im vorgesehenen `fd-encryption/` installieren. Im nativen CMS-Einstieg `modify!formdata2!php` den vom Paket gelieferten Aufruf von `../fd-encryption/ui.js` in jeder verwendeten Sprache ergänzen. In der bestehenden privaten `config.php` den Block `$formdataEncryption` der Erweiterung übernehmen. `site`, `database`, `root` und `key_dir` müssen zusammenpassen. Für eine reine Evidence-Box gelten in dieser Fassung `enabled=true`, `forms='*'`, `proof=true` und `min_age_seconds=180`.
2. Über den geschützten Formdata-Dialog für einen neuen Schlüsselbestand einmal initialisieren oder das für diesen Bestand freigegebene Schlüsselpaket wiederherstellen. Schlüsselverzeichnis ausserhalb des Webroots ablegen, Zugriff auf den Betriebsbenutzer begrenzen, `keys.json` und `public.pem` gesichert aufbewahren. Das Entschlüsselungsgeheimnis allein stellt das zufällig erzeugte Schlüsselpaar nicht wieder her.
3. Unter **Geplante Aufgaben** als Abonnementsbenutzer eine PHP-Aufgabe für `fd-encryption/cron.php` mit dem **absoluten CMS-Wurzelpfad als Argument** erfassen. Referenzbetrieb: PHP 8.4, jede Minute. Zuerst mit einer erfundenen, mindestens 180 Sekunden alten Meldung und zusätzlichem Argument `--check-only` prüfen. Der Probelauf muss die Testzeile zählen. Anschliessend regulär ausführen. Nachweisen, dass Daten, IP, Konto und vorhandener Originalnachweis verschlüsselt vorliegen und der berechtigte Leser das Original bytegenau zurückgewinnt. Ein erfolgreicher Prozess-Exit allein genügt nicht: ohne initialisiertes Schlüsselpaket kann der Job ohne Bearbeitung enden.

**Kumulatives ZIP**

1. `archive-worker.php`, `mail-text.php`, `README-archive.txt` und `config.private.php` im privaten Betriebsverzeichnis installieren. Der Worker benötigt die zur Feldverschlüsselung passenden Archiv-Hilfsdateien und den Offline-Leser. Den Datenbankzugriff auf die benötigten Tabellen einschliesslich Lesesperren für konsistente Exporte prüfen. PHP-CLI muss das Datenbankmodul und ZipArchive mit AES-256-Unterstützung laden können.
2. In der privaten Worker-Konfiguration `origin`, `root`, `database`, `private` (Zustand), `out` (Archive), `recipients` und `max_mail_bytes` setzen. `evidence_key` sowie gegebenenfalls `verification_keys` aus der Schlüsselverwaltung der Box beziehen. `password` aus der geschützten Passwortdatei des Betriebspakets laden (im Referenzaufbau `archive-password` neben `config.private.php`). Der Worker muss Zustand und Ausgabe schreiben können. Beim Ausgabeziel unter `fileversions/box-archives` den direkten Webzugriff sperren und mit einer harmlosen Testdatei prüfen.
3. In Plesk eine **zweite** geplante PHP-Aufgabe für den privaten `archive-worker.php` anlegen. Referenzbetrieb: als Abonnementsbenutzer alle fünf Minuten, ohne CMS-Pfadargument. Mit kontrollierten Testpostfächern einmal manuell starten. Der erste Lauf mit Meldungen erstellt ein kumulatives Ausgangspaket. Weitere neue Meldungen und nachträglich hinzugekommene Mailereignisse können weitere Pakete auslösen. Absender, Empfänger, Grössengrenze und den tatsächlichen Eingang des Anhangs prüfen. Einen zweiten Lauf ohne neue Meldung oder Journaländerung ausführen und kontrollieren, dass kein identischer Versand erneut startet.

Beispiel für die beiden Aufrufe als Betriebsbenutzer. Der erste Aufruf prüft lesend. Der zweite kann ein neues ZIP **versenden**. Vorher Testpostfächer konfigurieren. Die Pfade müssen aus Sicht der geplanten Aufgabe erreichbar sein.

```sh
/opt/plesk/php/8.4/bin/php /srv/example/box/fd-encryption/cron.php /srv/example/box --check-only
/opt/plesk/php/8.4/bin/php /srv/example/private/archive-v1/archive-worker.php
```

## 5. Eine Meldung bis ins Dossier und zurück verfolgen

| Schritt | Erwartetes Ergebnis für denselben Testfall |
| --- | --- |
| Absenden | Nach frischem persönlichen Login einen eindeutigen erfundenen Satz einmal absenden. Im Formdata-HTML Meldungs-ID, Archiv-ID, XML-SHA-256 und Vergleich der Adressen ablesen. Vor der Feldverschlüsselung steht dort `verified`. Danach den vorgesehenen Leser verwenden. |
| Original prüfen | Den [mitgelieferten Prüfer und das CLI-Beispiel](evidence.md#copy-and-run-check-of-one-envelope) mit dem wiedergewonnenen Original und getrennt verwaltetem HMAC-Schlüssel verwenden. Die verifizierten Felder `head_b64` und `data_b64` dekodieren. Testsatz, Formular, Konto, Archiv-ID und XML-Hash mit Formular und Login aus Schritt 2 vergleichen. |
| Formularmails zuordnen | Für jede im verifizierten Original erwartete Rolle die Journalereignisse über dieselbe Meldungs-ID und Versuch-ID zuordnen und ihren [Ereignis-HMAC](reference.md#notification-roles) prüfen. Die tatsächlich empfangenen Mails über beide Referenzen abgleichen. Im Kopiermodus zusätzlich Betreff und Text der Originalmail nach dem Referenzvorspann mit der geschützten Kopie vergleichen. |
| ZIP-Versand verfolgen | SHA-256 über die fertige ZIP-Datei bilden. Mit Versandangabe und Empfängerliste abgleichen. Im Mailtransport je Archivempfänger den Vorgang über Message-/Queue-ID, Adresse und Zeit verfolgen, bei Postfix z. B. bis `status=sent` mit der SMTP-Antwort der Gegenstelle. Den tatsächlichen Eingang gesondert feststellen. |
| Ablage nachweisen | Empfangenes ZIP und Begleitmail im vorgesehenen GEVER-Dossier bzw. Records-System ablegen. Dossier-/Dokumentreferenz festhalten. Das ZIP **aus diesem Dossier neu herunterladen** und den SHA-256 mit dem beim Versand gesicherten Wert vergleichen. |
| Fall zurücklesen | Zurückgeholtes ZIP lokal öffnen. Alle im `manifest.sha256.json` verzeichneten Mitglieder auf Länge und SHA-256 prüfen. Die Meldung im Offline-Leser öffnen, gegebenenfalls das Feld-Schlüsselpaket entsperren. Original, verknüpftes SAML-XML, Mailereignisse und allfällige Originalanhänge erneut prüfen. Den Bestand mit dem Ausgangsinventar abgleichen. [Rückleseprobe](encrypted-form-data.md#rehearse-recovery-from-the-receiving-system) |

Meldungs-ID und Datenbank-Zeilennummer haben verschiedene Aufgaben. Für die Formularmails gilt die 32-stellige hexadezimale Meldungs-ID aus dem Original. Diese Abfrage zeigt die Versuche ohne Nachrichtentext. Den Platzhalter durch die Test-ID ersetzen.

```sql
SELECT role_name, attempt_id, event_state, created_utc
FROM form_evidence_mail
WHERE evidence_id = '0123456789abcdef0123456789abcdef'
ORDER BY role_name, attempt_id, created_utc, event_state = 'started' DESC;
```

### Paket und Manifest nachrechnen

Den Hash der **gesamten** zurückgeholten ZIP-Datei beispielsweise mit `sha256sum fall.zip` ermitteln. Nach dem Vergleich mit dem Versandwert das AES-ZIP in ein leeres, zugriffsgeschütztes Verzeichnis entpacken. Das folgende Beispiel aus dessen Wurzel ausführen. Es prüft die Dateiliste, die Längen und die SHA-256-Werte des Referenzformats. Die Manifestdatei selbst ist über den zuvor verglichenen ZIP-Hash erfasst.

```sh
python3 - <<'CHECK'
import hashlib
import json
from pathlib import Path

manifest = Path("manifest.sha256.json")
entries = json.loads(manifest.read_text(encoding="utf-8"))
actual = {p.as_posix() for p in Path(".").rglob("*") if p.is_file()}
if actual != set(entries) | {manifest.name}:
    raise SystemExit("Dateiliste weicht vom Manifest ab")
for name, expected in entries.items():
    path = Path(name)
    if path.stat().st_size != expected["bytes"]:
        raise SystemExit(f"Falsche Länge: {name}")
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for block in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(block)
    if digest.hexdigest() != expected["sha256"]:
        raise SystemExit(f"Falscher SHA-256: {name}")
print(f"{len(entries)} Dateien geprüft")
CHECK
```

### Wenn ein Nachweis fehlt

Fehlt nach dem Login die Archivzeile, zuerst Authsource, Bindung, Filter, Zieldatenbank und Filterprotokoll prüfen. Ist die Meldung gespeichert, aber eine Mail unbestätigt, unter derselben Meldungs-ID im Journal und im Mailtransport weitersuchen. Bei einem fehlenden ZIP die separate Archivaufgabe, ihr PHP, die Lesbarkeit des ZIP-Geheimnisses, das Ausgaberecht und den privaten Worker-Zustand prüfen. Bei `started`, `unconfirmed` oder `blocked-size` pro Empfänger klären, was bereits versandt wurde. Ein Nachversand verwendet das vorhandene Paket und seine Prüfsumme. Das Zurücksetzen des gesamten Zustands kann ältere Sendungen erneut auslösen.

Im geschützten Abnahmeprotokoll je Box Release und Erweiterungsversionen, Testreferenzen, Ergebnis je Mailweg, Paket-Hash, Dossierreferenz und Ergebnis der Rückleseprobe festhalten. Mit einem abgelaufenen Login, einer vom CMS-Konto abweichenden Identität im Testarchiv und einem falschen Entschlüsselungswert auf Testdaten auch die jeweiligen Fehlerfälle aus den [Betriebsprüfungen](operations.md#check-before-going-live) nachvollziehen. Bei historischen Zeilen ohne ursprünglichen Absendernachweis bleibt dieser Umstand auch nach erfolgreicher Archivierung sichtbar.
