# Hinweise zur deutschen Übersetzung

Gilt für die Übersetzung des Plugins (Strings aus `languages/sev-structured-llms-txt.pot`) und der Plugin-Seite
(`readme.txt`) in allen deutschen Locales (siehe unten), egal ob hier im Repo oder auf translate.wordpress.org.

## Plugin-Name

- Der deutsche Name des Plugins („Structured llms.txt“) ist **„llms.txt mit Struktur“**. „llms.txt“ bleibt dabei
  kleingeschrieben, wie der Dateiname.

## Locales

Alle Regeln in dieser Datei gelten für jede deutsche Locale. Die Locales unterscheiden sich nur in Anrede und
Schreibweise:

| Locale (translate.wordpress.org) | Locale/Set in der URL | WP-Locale        | Anrede | Schreibweise                           |
|----------------------------------|-----------------------|------------------|--------|----------------------------------------|
| German                           | `de/default`          | `de_DE`          | du     | Standard                               |
| German (Formal)                  | `de/formal`           | `de_DE_formal`   | Sie    | Standard                               |
| German (Austria)                 | `de-at/default`       | `de_AT`          | Sie    | Standard                               |
| German (Switzerland)             | `de-ch/default`       | `de_CH`          | Sie    | Schweiz: „ss“ statt „ß“, «…» statt „…“ |
| German (Switzerland, Informal)   | `de-ch/informal`      | `de_CH_informal` | du     | Schweiz: „ss“ statt „ß“, «…» statt „…“ |

„Locale/Set in der URL“ ist der Teil, der in Projekt-URLs auf translate.wordpress.org steht
(`…/projects/wp-plugins/<slug>/<projekt>/<locale>/<set>/`). Formell/informell ist dort kein eigenes Locale, sondern ein
eigenes Übersetzungs-Set des Basis-Locales (`de-ch-informal` liefert 404).

Beispiele in der Tabelle unten mit Anrede gelten für die Du-Form, die Sie-Fassung steht in Klammern dahinter.
Beispiele sind in Standard-Schreibweise notiert und für die Schweizer Locales entsprechend umzusetzen.

## Wortwahl

| Englisch           | Nicht                | Sondern                                         |
|--------------------|----------------------|-------------------------------------------------|
| WooCommerce ready  | WooCommerce-bereit   | „Bereit für WooCommerce“ oder „WooCommerce-Ready“ |
| ordering of post and product categories | Sortierung von Beitrags- und Produktkategorien | „Reihenfolge der Beitrags- und Produktkategorien“ |
| Give AI assistants … | Gib KI-Assistenten … | „Biete KI-Assistenten …“ (formal: „Bieten Sie KI-Assistenten …“) |
| Tagline (Feld im Plugin) | Slogan          | „Tagline“ (feminin: „die Tagline“), wie das Feld im Plugin heißt |
| "Posts"/"Products" (Abschnittsnamen) | „Posts“/„Products“ | „Beiträge“/„Produkte“, wie die Überschriften in der llms.txt |

Allgemein: Zusammensetzungen aus Produktname + deutschem Adjektiv mit Bindestrich („…-bereit“, „…-fähig“) vermeiden.
Stattdessen umschreiben („Bereit für …“) oder den etablierten englischen Begriff übernehmen („…-Ready“).
