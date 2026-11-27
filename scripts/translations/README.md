# Translation Sync mit translate.wordpress.org

Composer-Kommandos, um Übersetzungen von translate.wordpress.org herunterzuladen, mit der lokalen POT abzugleichen und
für den erneuten Import vorzubereiten.

**translate.wordpress.org ist die führende Quelle.** Lokal wird nur bearbeitet und vorbereitet. Die Kommandos
schreiben ausschließlich nach `build/translations/` (per `.gitignore` und `.distignore` ausgeschlossen), nie nach
`languages/`, und laden nichts hoch.

## Voraussetzungen

- PHP ≥ 8.0 mit der Erweiterung `curl`
- Composer
- GNU gettext (`msgmerge`, `msgattrib`, `msgfmt`), z. B. `apt install gettext` oder `brew install gettext`

## Konfiguration

In `composer.json` unter `extra.translations`:

| Schlüssel  | Bedeutung                                                                                  |
|------------|--------------------------------------------------------------------------------------------|
| `slug`     | Plugin-Slug auf WordPress.org                                                              |
| `branch`   | `dev` (Trunk) oder `stable` (veröffentlichte Version)                                      |
| `readme`   | `true`: zusätzlich das readme-Projekt (`<branch>-readme`) bearbeiten                        |
| `locales`  | Liste aus `<locale>/<set>`, z. B. `de/default`, `de/formal`, `de-ch/informal`              |
| `pot`      | Pfad zur POT-Datei der Plugin-Strings                                                      |
| `work_dir` | Arbeitsverzeichnis (Standard `build/translations`)                                         |
| `delay`    | Sekunden zwischen zwei Downloads (translate.wordpress.org drosselt schnell mit HTTP 429)   |

Locale und Set stehen so in den Projekt-URLs auf translate.wordpress.org
(`…/projects/wp-plugins/<slug>/<projekt>/<locale>/<set>/`). Formell/informell ist kein eigenes Locale, sondern ein Set:
„German (Formal)“ ist `de/formal`, „German (Switzerland, Informal)“ ist `de-ch/informal`. Die deutschen Locales
dieses Plugins stehen in [`TRANSLATION-de.md`](../../TRANSLATION-de.md).

Einmalig abweichende Werte per Argument (nach `--`):

```sh
composer translations:download -- --branch=stable --locales=de/default,de/formal --no-readme
```

`--branch`, `--locales` und `--no-readme` betreffen nur den Download; `merge` und `upload` verarbeiten die Dateien,
die der letzte Download erzeugt hat.

## Ablauf

```sh
wp i18n make-pot . languages/sev-structured-llms-txt.pot --domain=sev-structured-llms-txt --exclude=tests,vendor,build,scripts,.git,.github
composer translations:download
composer translations:merge
# Dateien in build/translations/merged/ bearbeiten
composer translations:upload
# Dateien aus build/translations/upload/ manuell importieren (siehe unten)
```

### `composer translations:download`

Lädt je Projekt und Locale die PO-Datei über den GlotPress-Export
(`…/export-translations/?format=po`) nach `build/translations/original/`. Jede Datei wird geprüft (HTTP-Status, Inhalt,
`msgfmt --check`); erst wenn alle Downloads gültig sind, ersetzt der neue Stand den alten. Bei HTTP 429 oder 5xx wird
mit wachsender Wartezeit bis zu dreimal erneut versucht.

Der Export enthält alle Original-Strings des Projekts, aber nur **aktuelle** Übersetzungen; fuzzy oder wartende
Übersetzungen erscheinen leer. Mit `--with-fuzzy` werden fuzzy-Übersetzungen mit exportiert.

### `composer translations:merge`

Gleicht die Downloads mit der POT ab (`msgmerge --previous`) und schreibt das Ergebnis nach
`build/translations/merged/`. `original/` bleibt unverändert.

- Bestehende Übersetzungen bleiben erhalten.
- Neue Strings kommen leer hinzu.
- Geänderte Strings werden mit der bisherigen Übersetzung als `#, fuzzy` markiert, die alte msgid steht als `#| msgid`
  darüber. Mit `--no-fuzzy-matching` bleiben sie stattdessen leer.
- Entfernte Strings landen als `#~` am Dateiende.
- **readme-Projekte werden unverändert übernommen:** Ihre Original-Strings erzeugt WordPress.org aus der `readme.txt`
  mit einem eigenen Parser, dafür gibt es keine lokale POT. Der Download enthält bereits alle aktuellen Strings.

Existiert `merged/` schon, bricht der Befehl ab, damit lokale Bearbeitungen nicht verloren gehen. Mit `--force` wird
das bisherige `merged/` nach `merged.previous/` verschoben und neu erzeugt.

### Bearbeiten

Dateien in `build/translations/merged/` mit einem PO-Editor (z. B. Poedit) oder Texteditor bearbeiten. Eine geprüfte
fuzzy-Übersetzung gilt erst als fertig, wenn das `fuzzy`-Flag entfernt ist. Regeln für die deutschen Übersetzungen:
[`TRANSLATION-de.md`](../../TRANSLATION-de.md).

### `composer translations:upload`

Bereitet den Import vor, **lädt aber nichts hoch** (siehe unten):

1. Alle Dateien in `merged/` werden mit `msgfmt --check` geprüft. Ist eine ungültig, wird nichts vorbereitet.
2. Nach `build/translations/upload/` kommen je Datei nur Übersetzungen, die neu sind oder sich gegenüber dem Download
   geändert haben. Veraltete (`#~`) und leere Einträge fallen weg, fuzzy-Einträge ebenfalls (mit `--with-fuzzy`
   bleiben sie drin und werden in GlotPress als fuzzy importiert). Dateien ohne Änderungen werden übersprungen.
3. Für jede vorbereitete Datei wird die Import-URL ausgegeben.

## Import in GlotPress (manuell)

translate.wordpress.org bietet keine offiziell unterstützte Schnittstelle für einen automatisierten Import (nur das
Web-Formular mit Anmeldung). Deshalb wird bewusst nicht automatisiert, ohne gespeicherte Zugangsdaten und ohne
Browser-Automatisierung.

Je Datei aus `build/translations/upload/`:

1. Bei WordPress.org anmelden (Editor-Rechte für die Locale, z. B. als Project Translation Editor).
2. Die von `translations:upload` ausgegebene Import-URL öffnen.
3. Datei auswählen, Format „Auto Detect“ oder „Portable Object Message Catalog“.
4. Als Status „Current“ wählen (nur mit Freigaberechten verfügbar; sonst landen die Übersetzungen als „Waiting“ zur
   Freigabe).
5. „Import“ klicken und die Meldung prüfen.

Verhalten von GlotPress beim Import: Unveränderte Übersetzungen werden übersprungen; geänderte werden die aktuelle
Übersetzung, die bisherige bleibt in der Historie; nicht in der Datei enthaltene Übersetzungen bleiben unverändert –
der Import löscht nichts. Übersetzungen zu Strings, die es im Projekt (noch) nicht gibt, werden ignoriert.

**Zeitpunkt:** Das `dev`-Projekt liest seine Original-Strings aus dem SVN-Trunk, der erst beim Release-Deploy
aktualisiert wird. Neue Strings also erst nach dem Deploy importieren; `translations:upload` weist auf solche Strings
hin.

## Fehler und temporäre Dateien

- Alle Fehler brechen mit einer Meldung (`✖ …`) und Exit-Code 1 ab; Warnungen beginnen mit `⚠`.
- HTTP 404 beim Download: Projekt, Branch oder Locale/Set existiert auf translate.wordpress.org nicht.
- Fehlt ein gettext-Werkzeug, nennt die Meldung das Programm.
- `build/translations/` ist komplett temporär und kann jederzeit gelöscht werden; ein neuer Durchlauf beginnt mit
  `translations:download`. Achtung: Bearbeitungen in `merged/` gehen dabei verloren.
