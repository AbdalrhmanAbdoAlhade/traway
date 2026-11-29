import fs from 'node:fs';
import path from 'node:path';

const directory = path.dirname(new URL(import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1'));
const outputDirectory = path.join(directory, 'extracted');
fs.mkdirSync(outputDirectory, { recursive: true });

function extractObject(source, start) {
  let depth = 0;
  let inString = false;
  let quote = '';
  let escaped = false;

  for (let index = start; index < source.length; index += 1) {
    const character = source[index];

    if (inString) {
      if (escaped) {
        escaped = false;
      } else if (character === '\\') {
        escaped = true;
      } else if (character === quote) {
        inString = false;
      }

      continue;
    }

    if (character === '"' || character === "'") {
      inString = true;
      quote = character;
      continue;
    }

    if (character === '{') {
      depth += 1;
    } else if (character === '}') {
      depth -= 1;

      if (depth === 0) {
        return source.slice(start, index + 1);
      }
    }
  }

  throw new Error('Unbalanced TW_SCREENS object.');
}

function decodeEntities(value) {
  return value
    .replaceAll('&nbsp;', ' ')
    .replaceAll('&amp;', '&')
    .replaceAll('&lt;', '<')
    .replaceAll('&gt;', '>')
    .replaceAll('&quot;', '"')
    .replaceAll('&#39;', "'")
    .replace(/&#x([0-9a-f]+);/gi, (_, hex) => String.fromCodePoint(parseInt(hex, 16)))
    .replace(/&#(\d+);/g, (_, number) => String.fromCodePoint(parseInt(number, 10)));
}

function readableText(template) {
  const attributeText = [...template.matchAll(/(?:placeholder|aria-label|alt|title)="([^"]+)"/g)]
    .map((match) => match[1])
    .filter((value) => !value.includes('{{'));

  return decodeEntities(
    template
      .replace(/<style[\s\S]*?<\/style>/gi, ' ')
      .replace(/<svg[\s\S]*?<\/svg>/gi, ' ')
      .replace(/<script[\s\S]*?<\/script>/gi, ' ')
      .replace(/<[^>]+>/g, '\n')
      .replace(/[ \t]+/g, ' ')
      .replace(/\n\s*\n+/g, '\n')
      .trim(),
  ).split('\n').map((line) => line.trim()).filter(Boolean).join('\n') + (attributeText.length ? `\n\n[attributes]\n${attributeText.join('\n')}` : '');
}

const prototypes = [
  ['dashboard', 'Traway-Dashboard-Prototype.html'],
  ['mobile', 'Traway-Prototype  final.html'],
];

const indexLines = ['# Prototype screen index', ''];

for (const [slug, fileName] of prototypes) {
  const source = fs.readFileSync(path.join(directory, fileName), 'utf8');
  const marker = source.indexOf('window.TW_SCREENS');
  if (marker === -1) {
    throw new Error(`TW_SCREENS not found in ${fileName}`);
  }

  const objectStart = source.indexOf('{', marker);
  const screens = JSON.parse(extractObject(source, objectStart));
  const extracted = {};

  for (const [screen, definition] of Object.entries(screens)) {
    const template = String(definition.tpl ?? '');
    const javascript = String(definition.js ?? '');
    extracted[screen] = {
      title: definition.title ?? screen,
      height: definition.h ?? null,
      text: readableText(template),
      js: javascript,
      dataArrays: [...javascript.matchAll(/const\s+([A-Za-z_$][\w$]*)\s*=\s*(\[[\s\S]*?\]);/g)]
        .map((match) => ({ name: match[1], value: match[2] })),
    };
  }

  fs.writeFileSync(path.join(outputDirectory, `${slug}.json`), JSON.stringify(extracted, null, 2));
  indexLines.push(`## ${slug} (${Object.keys(extracted).length})`, '');
  indexLines.push('| Screen | Title | First text |', '|---|---|---|');

  for (const [screen, definition] of Object.entries(extracted)) {
    indexLines.push(`| ${screen} | ${definition.title.replaceAll('|', '/')} | ${definition.text.replaceAll('|', '/').replaceAll('\n', ' ').slice(0, 220)} |`);
  }

  indexLines.push('');
  console.log(`${slug}: ${Object.keys(extracted).length} screens`);
}

fs.writeFileSync(path.join(outputDirectory, 'INDEX.md'), indexLines.join('\n'));
