/**
 * Normalize sprite SVGs in src/images/sprite-icons/ so they render correctly
 * and inherit color via CSS.
 *
 * Two cleanups in one pass:
 *   1. Outline visible strokes (run through Google's picosvg — same effect
 *      as Figma's "Object → Outline Stroke")
 *   2. Strip hardcoded fills + force root <svg fill="currentColor">
 *      (so CSS `color` actually controls the icon)
 *
 * Default flow (safe):
 *   1. Scan src/images/sprite-icons/ recursively
 *   2. For each .svg detect: visible stroke / hardcoded fill colors
 *   3. Print the count + per-file breakdown
 *   4. Ask for confirmation
 *   5. Back up originals to .cache/icons/backups/{relpath}.bak
 *   6. Apply the relevant fix (picosvg only when needed) → write back in place
 *
 * Flags:
 *   --dir <path>      Folder to scan (default: src/images/sprite-icons)
 *   --dry-run         Only print the report, never modify files
 *   --yes             Skip the y/n prompt
 *   --no-backup       Skip writing .bak copies (rely on git)
 *   --keep-fill       Don't touch fills (only outline strokes)
 *   --keep-dimensions Don't strip width/height on <svg>
 *
 * Requires:  pip install picosvg
 *
 * Run:  bun run icons
 *       bun run icons --dry-run
 *       bun run icons --yes
 */

import { readFile, writeFile, mkdir, readdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import {
	c,
	log,
	parseArgs,
	detectPicosvg,
	picosvgInstallHint,
	runPicosvg,
	postprocess,
	hasOutline,
	countHardcodedFills,
	ask,
} from './icons-lib.mjs';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');

const args = parseArgs(process.argv.slice(2));
const SCAN_DIR = path.resolve(ROOT, args.dir || 'src/images/sprite-icons');
const BACKUP_DIR = path.resolve(ROOT, '.cache/icons/backups');
const TMP_DIR = path.resolve(ROOT, '.cache/icons/work');
const DRY = args['dry-run'] === true;
const SKIP_PROMPT = args.yes === true;
const NO_BACKUP = args['no-backup'] === true;

async function walkSvgs(dir) {
	const out = [];
	let entries;
	try {
		entries = await readdir(dir, { withFileTypes: true });
	} catch (e) {
		if (e.code === 'ENOENT') return out;
		throw e;
	}
	for (const ent of entries) {
		const full = path.join(dir, ent.name);
		if (ent.isDirectory()) {
			out.push(...(await walkSvgs(full)));
		} else if (ent.isFile() && ent.name.toLowerCase().endsWith('.svg')) {
			out.push(full);
		}
	}
	return out;
}

async function scan() {
	const all = await walkSvgs(SCAN_DIR);
	const items = [];
	for (const file of all) {
		const svg = await readFile(file, 'utf8');
		const stroke = hasOutline(svg);
		const fills = countHardcodedFills(svg);
		if (stroke || fills.size > 0) {
			items.push({ file, hasStroke: stroke, fills });
		}
	}
	return { total: all.length, items };
}

async function backup(file) {
	const rel = path.relative(SCAN_DIR, file);
	const dst = path.join(BACKUP_DIR, `${rel}.bak`);
	await mkdir(path.dirname(dst), { recursive: true });
	await writeFile(dst, await readFile(file));
	return dst;
}

async function processItem(item, picosvg, opts) {
	let svg;
	if (item.hasStroke) {
		// picosvg needs a file path; copy current file to tmp first
		const tmp = path.join(TMP_DIR, `${path.basename(item.file, '.svg')}.in.svg`);
		await mkdir(path.dirname(tmp), { recursive: true });
		await writeFile(tmp, await readFile(item.file));
		svg = await runPicosvg(picosvg, tmp);
	} else {
		svg = await readFile(item.file, 'utf8');
	}
	const cleaned = postprocess(svg, opts);
	await writeFile(item.file, cleaned);
}

function fillsToStr(fills) {
	return [...fills.entries()].map(([color, n]) => `${n}× ${color}`).join(', ');
}

function printReport({ total, items }) {
	const rel = path.relative(ROOT, SCAN_DIR).replace(/\\/g, '/') || '.';
	const strokeN = items.filter((i) => i.hasStroke).length;
	const fillN = items.filter((i) => i.fills.size > 0).length;

	console.log('');
	console.log(`${c.bold('Scan dir:')}        ${rel}`);
	console.log(`${c.bold('SVG total:')}       ${total}`);
	console.log(`${c.bold('Need cleanup:')}    ${items.length}`);
	console.log(`${c.dim('  with stroke:')}        ${strokeN}`);
	console.log(`${c.dim('  with hardcoded fill:')} ${fillN}`);
	if (items.length === 0) return;

	console.log('');
	const maxName = items.reduce((m, i) => Math.max(m, path.basename(i.file).length), 0);
	for (const i of items) {
		const name = path.basename(i.file);
		const pad = ' '.repeat(maxName - name.length);
		const tags = [];
		if (i.hasStroke) tags.push(c.yellow('stroke'));
		if (i.fills.size > 0) tags.push(`${c.yellow('fill')}: ${fillsToStr(i.fills)}`);
		console.log(`  ${c.yellow('•')} ${name}${pad}  [${tags.join(' | ')}]`);
	}
}

async function main() {
	const { total, items } = await scan();
	printReport({ total, items });

	if (items.length === 0) {
		console.log('');
		log.ok('Nothing to do — icons are already sprite-friendly.');
		return;
	}

	if (DRY) {
		console.log('');
		log.info('Dry run — no files were changed.');
		return;
	}

	const multiColor = items.filter((i) => i.fills.size > 1);
	if (multiColor.length && !args['keep-fill']) {
		console.log('');
		log.warn(`${multiColor.length} icon(s) use multiple fill colors — those colors will be lost.`);
		log.warn(`Use ${c.cyan('--keep-fill')} to preserve them, or accept to monochrome.`);
		for (const i of multiColor) {
			console.log(`  ${c.dim('·')} ${path.basename(i.file)}: ${fillsToStr(i.fills)}`);
		}
	}

	if (!SKIP_PROMPT) {
		console.log('');
		const answer = (await ask(`Convert these ${items.length} icon(s)? [y/N] `)).toLowerCase();
		if (answer !== 'y' && answer !== 'yes') {
			log.info('Cancelled.');
			return;
		}
	}

	const needsPicosvg = items.some((i) => i.hasStroke);
	let picosvg = null;
	if (needsPicosvg) {
		log.info('Detecting picosvg...');
		picosvg = detectPicosvg();
		if (!picosvg) {
			picosvgInstallHint();
			process.exit(1);
		}
		log.ok(`picosvg via "${[picosvg.cmd, ...picosvg.baseArgs].join(' ')}"`);
	}

	const opts = {
		keepFill: args['keep-fill'] === true,
		stripDimensions: args['keep-dimensions'] !== true,
	};

	let ok = 0;
	let failed = 0;
	for (const item of items) {
		const rel = path.relative(ROOT, item.file).replace(/\\/g, '/');
		try {
			if (!NO_BACKUP) await backup(item.file);
			await processItem(item, picosvg, opts);
			log.ok(rel);
			ok++;
		} catch (e) {
			log.err(`${rel}: ${e.message}`);
			failed++;
		}
	}

	console.log('');
	console.log(`${c.green(`${ok} converted`)}${failed ? `, ${c.red(`${failed} failed`)}` : ''}`);
	if (!NO_BACKUP) {
		log.info(`Backups: ${path.relative(ROOT, BACKUP_DIR).replace(/\\/g, '/')}`);
	}
	if (failed) process.exit(2);
}

main().catch((e) => {
	log.err(e.stack || e.message);
	process.exit(1);
});
