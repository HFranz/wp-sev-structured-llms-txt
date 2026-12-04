# WordPress.org-Grafiken

`build.mjs` erzeugt Banner und Icon für die Plugin-Seite auf WordPress.org und schreibt sie nach `.wordpress-org/`:

| Datei                                                 | Inhalt                                   |
|-------------------------------------------------------|------------------------------------------|
| `icon.svg`, `icon-128x128.png`, `icon-256x256.png`    | Icon (PNG als Fallback für die SVG)      |
| `banner-1544x500.png`, `banner-772x250.png`           | Banner, Englisch                         |
| `banner-1544x500-de.png`, `banner-772x250-de.png`     | Banner, alle deutschen Locales           |

Alles steckt im Skript selbst: Farbpalette (`C`), Icon- und Banner-SVG sowie die Texte je Sprache (`variants`).
Screenshots werden hier **nicht** erzeugt.

## Ausführen

```sh
cd scripts/assets
npm install
npm run build              # schreibt nach ../../.wordpress-org/
npm run build -- /tmp/out  # oder in ein anderes Verzeichnis, z. B. zum Vergleichen
```

Gerendert wird mit [`@resvg/resvg-js`](https://github.com/yisibl/resvg-js) (vorkompiliert, kein Browser und keine
Systembibliotheken nötig). Gleiche Fonts und gleiche resvg-Version liefern byte-identische PNGs.

## Fonts

Benötigt werden Inter (`Inter-Regular`, `Inter-SemiBold`) und JetBrains Mono (`JetBrainsMono-Regular`,
`JetBrainsMono-Bold`), jeweils als `.otf` oder `.ttf`. Beide stehen unter der SIL Open Font License.

Das Skript sucht sie in `FONT_DIR` (mehrere Verzeichnisse mit `:` trennen), in den üblichen Font-Verzeichnissen von
Linux und macOS und in den Fonts, die JetBrains-IDEs mitbringen (`/.jbdevcontainer/…/jbr/lib/fonts`). Fehlt einer,
bricht es mit Hinweis ab, statt still eine andere Schrift zu nehmen.

```sh
FONT_DIR=~/Downloads/fonts npm run build
```

## Texte

Der deutsche Banner verwendet den deutschen Plugin-Namen „llms.txt mit Struktur“ und die Wortwahl aus
[`TRANSLATION-de.md`](../../TRANSLATION-de.md). Die Unterzeile kommt ohne Anrede und ohne „ß“ aus, weil dieselbe Datei
für alle deutschen Locales (du/Sie, Schweiz) ausgeliefert wird.

## Veröffentlichen

Nach dem Commit auf `main` überträgt `.github/workflows/wporg-assets.yml` die Dateien automatisch nach WordPress.org
(ohne neuen Release, siehe `AGENTS.md`). Die Plugin-Seite kann sie noch einige Minuten aus dem Cache zeigen.
