// Renders the WordPress.org banners and icon in .wordpress-org/ from SVG templates.
//
// Usage (from scripts/assets/):  npm install && npm run build [-- <outDir>]
// Fonts: Inter (Regular, SemiBold) and JetBrains Mono (Regular, Bold), see README.md.
import { Resvg } from '@resvg/resvg-js';
import { writeFileSync, readdirSync, existsSync, mkdirSync } from 'node:fs';
import { join, dirname, resolve } from 'node:path';
import { homedir } from 'node:os';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const outDir = resolve(process.argv[2] ?? join(here, '../../.wordpress-org'));

// ---------------------------------------------------------------- fonts
const FONT_FILES = ['Inter-Regular', 'Inter-SemiBold', 'JetBrainsMono-Regular', 'JetBrainsMono-Bold'];
const FONT_EXTS = ['.otf', '.ttf'];

function candidateFontDirs() {
	const dirs = [];
	if (process.env.FONT_DIR) {
		dirs.push(...process.env.FONT_DIR.split(':'));
	}
	dirs.push(
		join(homedir(), '.local/share/fonts'),
		join(homedir(), 'Library/Fonts'),
		'/Library/Fonts',
		'/usr/share/fonts',
		'/usr/local/share/fonts',
	);
	// JetBrains IDEs (incl. remote dev containers) bundle both fonts.
	const jbRoot = '/.jbdevcontainer/JetBrains/RemoteDev/dist';
	if (existsSync(jbRoot)) {
		dirs.push(...readdirSync(jbRoot).map((d) => join(jbRoot, d, 'jbr/lib/fonts')));
	}
	return dirs.filter((d) => existsSync(d));
}

function findFont(name, dirs) {
	for (const dir of dirs) {
		const stack = [dir];
		while (stack.length) {
			const current = stack.pop();
			let entries;
			try {
				entries = readdirSync(current, { withFileTypes: true });
			} catch {
				continue;
			}
			for (const entry of entries) {
				const path = join(current, entry.name);
				if (entry.isDirectory()) {
					stack.push(path);
				} else if (FONT_EXTS.some((ext) => entry.name === name + ext)) {
					return path;
				}
			}
		}
	}
	return null;
}

const fontDirs = candidateFontDirs();
const fontFiles = FONT_FILES.map((name) => {
	const path = findFont(name, fontDirs);
	if (!path) {
		console.error(`Font "${name}" (.otf/.ttf) not found. Set FONT_DIR to a directory containing it, see README.md.`);
		process.exit(1);
	}
	return path;
});

// ---------------------------------------------------------------- palette
const C = {
	bg1: '#0B1E3F', // navy
	bg2: '#123A6B',
	bg3: '#0E7490', // petrol
	accent: '#22D3EE', // cyan
	accentLight: '#67E8F9',
	soft: '#BAE6FD',
	softDim: '#7DD3FC',
	window: '#0A1830',
};

// ---------------------------------------------------------------- icon
const icon = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="128" y2="128" gradientUnits="userSpaceOnUse">
      <stop offset="0" stop-color="${C.bg2}"/>
      <stop offset="1" stop-color="${C.bg3}"/>
    </linearGradient>
    <linearGradient id="spark" x1="84" y1="14" x2="116" y2="46" gradientUnits="userSpaceOnUse">
      <stop offset="0" stop-color="${C.accentLight}"/>
      <stop offset="1" stop-color="${C.accent}"/>
    </linearGradient>
  </defs>
  <rect width="128" height="128" rx="24" fill="url(#bg)"/>
  <!-- Document -->
  <rect x="22" y="24" width="72" height="84" rx="9" fill="#FFFFFF"/>
  <!-- Markdown heading hierarchy: # / ## / ### as indented tree -->
  <rect x="32" y="36" width="44" height="9" rx="4.5" fill="${C.bg2}"/>
  <path d="M37 50 V86 M37 62 H45 M37 86 H45" stroke="${C.softDim}" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="48" y="57.5" width="34" height="9" rx="4.5" fill="${C.bg3}"/>
  <rect x="48" y="70" width="26" height="6" rx="3" fill="${C.soft}"/>
  <rect x="48" y="81.5" width="34" height="9" rx="4.5" fill="${C.bg3}"/>
  <rect x="48" y="94" width="22" height="6" rx="3" fill="${C.soft}"/>
  <!-- AI spark -->
  <path d="M100 12 L105 27 L120 32 L105 37 L100 52 L95 37 L80 32 L95 27 Z"
        fill="url(#spark)" stroke="#FFFFFF" stroke-width="3" stroke-linejoin="round"/>
</svg>
`;

// ---------------------------------------------------------------- banner
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function banner({ title, tagline, md }) {
	// md: array of [kind, text]; kind = h1|quote|h2|h3|li
	const lineH = 30;
	const top = 112;
	const codeX = 932;
	const colors = { h1: '#FFFFFF', h2: C.accentLight, h3: C.soft, quote: C.softDim };
	const lines = md.map(([kind, text], i) => {
		const y = top + i * lineH;
		if (kind === 'li') {
			// "- [Label](url)": label highlighted, url dimmed
			const m = text.match(/^- \[(.*)\]\((.*)\)$/);
			return `<text x="${codeX}" y="${y}" font-family="JetBrains Mono" font-size="19" fill="${C.softDim}">- [<tspan fill="#FFFFFF">${esc(m[1])}</tspan>](<tspan fill="${C.softDim}" opacity="0.75">${esc(m[2])}</tspan>)</text>`;
		}
		const weight = kind.startsWith('h') ? 'bold' : 'normal';
		return `<text x="${codeX}" y="${y}" font-family="JetBrains Mono" font-weight="${weight}" font-size="19" fill="${colors[kind]}">${esc(text)}</text>`;
	}).join('\n    ');

	return `<svg xmlns="http://www.w3.org/2000/svg" width="1544" height="500" viewBox="0 0 1544 500">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1544" y2="500" gradientUnits="userSpaceOnUse">
      <stop offset="0" stop-color="${C.bg1}"/>
      <stop offset="0.5" stop-color="${C.bg2}"/>
      <stop offset="1" stop-color="${C.bg3}"/>
    </linearGradient>
    <radialGradient id="glow" cx="1180" cy="250" r="520" gradientUnits="userSpaceOnUse">
      <stop offset="0" stop-color="${C.accent}" stop-opacity="0.22"/>
      <stop offset="1" stop-color="${C.accent}" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="spark" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="${C.accentLight}"/>
      <stop offset="1" stop-color="${C.accent}"/>
    </linearGradient>
    <pattern id="dots" width="28" height="28" patternUnits="userSpaceOnUse">
      <circle cx="2" cy="2" r="1.6" fill="#FFFFFF" fill-opacity="0.07"/>
    </pattern>
  </defs>

  <rect width="1544" height="500" fill="url(#bg)"/>
  <rect width="1544" height="500" fill="url(#dots)"/>
  <rect width="1544" height="500" fill="url(#glow)"/>

  <!-- Headline -->
  <text x="96" y="236" font-family="Inter" font-weight="600" font-size="80" letter-spacing="-2" fill="#FFFFFF">${esc(title)}</text>
  <rect x="100" y="270" width="72" height="6" rx="3" fill="${C.accent}"/>
  <text x="96" y="330" font-family="Inter" font-size="32" fill="${C.soft}">${esc(tagline)}</text>

  <!-- llms.txt window -->
  <g>
    <rect x="890" y="38" width="560" height="424" rx="20" fill="${C.window}" fill-opacity="0.82" stroke="#FFFFFF" stroke-opacity="0.14" stroke-width="2"/>
    <circle cx="922" cy="68" r="6" fill="#FFFFFF" fill-opacity="0.22"/>
    <circle cx="942" cy="68" r="6" fill="#FFFFFF" fill-opacity="0.22"/>
    <circle cx="962" cy="68" r="6" fill="#FFFFFF" fill-opacity="0.22"/>
    <text x="1418" y="74" text-anchor="end" font-family="JetBrains Mono" font-size="17" fill="${C.softDim}">/llms.txt</text>
    <line x1="890" y1="90" x2="1450" y2="90" stroke="#FFFFFF" stroke-opacity="0.1" stroke-width="2"/>
    ${lines}
  </g>

  <!-- AI spark on window corner -->
  <path d="M0 -46 L10 -10 L46 0 L10 10 L0 46 L-10 10 L-46 0 L-10 -10 Z" transform="translate(1450 446)"
        fill="url(#spark)" stroke="#FFFFFF" stroke-width="4" stroke-linejoin="round"/>
</svg>
`;
}

// Filename suffix => banner content. German title per TRANSLATION-de.md ("llms.txt mit Struktur").
const variants = {
	'': {
		title: 'Structured llms.txt',
		tagline: 'Pages, posts & products – organized for AI',
		md: [
			['h1', '# Example Shop'],
			['quote', '> Handmade ceramics since 1998'],
			['h2', '## Pages'],
			['li', '- [About us](/about/)'],
			['h2', '## Posts'],
			['h3', '### Workshop diary'],
			['li', '- [Glazing basics](/glazing/)'],
			['h2', '## Products'],
			['h3', '### Mugs'],
			['li', '- [Stoneware mug](/mug/)'],
			['li', '- [Espresso cup](/cup/)'],
		],
	},
	'-de': {
		title: 'llms.txt mit Struktur',
		tagline: 'Seiten, Beiträge & Produkte – geordnet für KI',
		md: [
			['h1', '# Beispiel-Shop'],
			['quote', '> Handgemachte Keramik seit 1998'],
			['h2', '## Seiten'],
			['li', '- [Über uns](/ueber-uns/)'],
			['h2', '## Beiträge'],
			['h3', '### Werkstatt-Tagebuch'],
			['li', '- [Glasur-Grundlagen](/glasur/)'],
			['h2', '## Produkte'],
			['h3', '### Tassen'],
			['li', '- [Steingut-Becher](/becher/)'],
			['li', '- [Espressotasse](/tasse/)'],
		],
	},
};

// ---------------------------------------------------------------- output
const render = (svg, width) => new Resvg(svg, {
	fitTo: { mode: 'width', value: width },
	font: { fontFiles, loadSystemFonts: false, defaultFontFamily: 'Inter' },
}).render().asPng();

const write = (name, data) => {
	writeFileSync(join(outDir, name), data);
	console.log(`  ${name}`);
};

mkdirSync(outDir, { recursive: true });
console.log(`Writing to ${outDir}`);
write('icon.svg', icon);
write('icon-256x256.png', render(icon, 256));
write('icon-128x128.png', render(icon, 128));
for (const [suffix, v] of Object.entries(variants)) {
	const svg = banner(v);
	write(`banner-1544x500${suffix}.png`, render(svg, 1544));
	write(`banner-772x250${suffix}.png`, render(svg, 772));
}
