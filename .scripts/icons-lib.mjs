/**
 * Shared helpers for the icons pipeline:
 *   - .scripts/figma-icons.mjs  (download + outline + write)
 *   - .scripts/icons-outline.mjs (outline existing local SVGs)
 */

import { spawn, spawnSync } from 'node:child_process';

export const c = {
	cyan: (s) => `\x1b[36m${s}\x1b[0m`,
	green: (s) => `\x1b[32m${s}\x1b[0m`,
	yellow: (s) => `\x1b[33m${s}\x1b[0m`,
	red: (s) => `\x1b[31m${s}\x1b[0m`,
	dim: (s) => `\x1b[2m${s}\x1b[0m`,
	bold: (s) => `\x1b[1m${s}\x1b[0m`,
};

export const log = {
	info: (m) => console.log(`${c.cyan('›')} ${m}`),
	ok: (m) => console.log(`${c.green('✓')} ${m}`),
	warn: (m) => console.log(`${c.yellow('⚠')} ${m}`),
	err: (m) => console.log(`${c.red('✗')} ${m}`),
};

export function parseArgs(argv) {
	const out = {};
	for (let i = 0; i < argv.length; i++) {
		const a = argv[i];
		if (!a.startsWith('--')) continue;
		const key = a.slice(2);
		const next = argv[i + 1];
		if (!next || next.startsWith('--')) {
			out[key] = true;
		} else {
			out[key] = next;
			i++;
		}
	}
	return out;
}

/**
 * Probe `picosvg`, then `python -m picosvg.picosvg`. We can't rely on the
 * exit code:
 *   - cmd.exe returns 1 for missing executables;
 *   - picosvg's `--help` itself exits 1 (it uses absl-py, which exits non-zero
 *     after printing help).
 * So we accept *any* exit code as long as the output doesn't look like a
 * "not found" message AND something resembling a usage banner appeared on
 * stdout (proof the binary actually ran).
 */
export function detectPicosvg() {
	const candidates = [
		{ cmd: 'picosvg', baseArgs: [] },
		{ cmd: 'python', baseArgs: ['-m', 'picosvg.picosvg'] },
		{ cmd: 'python3', baseArgs: ['-m', 'picosvg.picosvg'] },
	];
	const notFoundRe = /(is not recognized|command not found|No such file|No module named)/i;
	const usageRe = /\b(usage|flags|simplify svg)\b/i;

	for (const cand of candidates) {
		const r = spawnSync(cand.cmd, [...cand.baseArgs, '--help'], {
			shell: true,
			encoding: 'utf8',
		});
		if (r.error) continue;
		const stdout = r.stdout || '';
		const stderr = r.stderr || '';
		if (notFoundRe.test(stderr) || notFoundRe.test(stdout)) continue;
		if (usageRe.test(stdout) || usageRe.test(stderr)) return cand;
	}
	return null;
}

export function picosvgInstallHint() {
	log.err('picosvg not found.');
	log.info(`Install:  ${c.cyan('pip install picosvg')}`);
	log.info(`Then make sure ${c.dim('picosvg')} is on PATH (or python -m picosvg.picosvg works).`);
}

export function runPicosvg(picosvg, inputPath) {
	return new Promise((resolve, reject) => {
		const p = spawn(picosvg.cmd, [...picosvg.baseArgs, inputPath], { shell: true });
		let stdout = '';
		let stderr = '';
		p.stdout.on('data', (d) => {
			stdout += d.toString();
		});
		p.stderr.on('data', (d) => {
			stderr += d.toString();
		});
		p.on('error', reject);
		p.on('exit', (code) => {
			if (code !== 0) {
				reject(new Error(`picosvg exit ${code}\n${stderr.trim()}`));
				return;
			}
			resolve(stdout);
		});
	});
}

/**
 * Normalize an SVG for sprite usage. picosvg (when used upstream) already
 * outlines strokes and keeps viewBox; this pass:
 *   - strips XML/DOCTYPE preambles
 *   - optionally strips width/height on <svg>
 *   - normalizes `fill` so the sprite respects CSS `color`:
 *       · removes hardcoded `fill="#xxx"` everywhere (keeps `fill="none"`,
 *         which is structural — needed for stroke-only paths and cutouts);
 *       · forces root `<svg fill="currentColor">` because Figma's default
 *         `<svg fill="none">` would otherwise cascade to children that just
 *         had their fills stripped, making the icon invisible.
 * viewBox is never modified — that's what guarantees proportions match the design.
 */
export function postprocess(svg, opts) {
	let out = svg;
	out = out.replace(/<\?xml[^?]*\?>\s*/g, '');
	out = out.replace(/<!DOCTYPE[^>]*>\s*/gi, '');

	if (opts.stripDimensions) {
		out = out.replace(/(<svg\b[^>]*?)\s+width="[^"]*"/i, '$1');
		out = out.replace(/(<svg\b[^>]*?)\s+height="[^"]*"/i, '$1');
	}

	if (!opts.keepFill) {
		// Drop hardcoded fills everywhere (preserve fill="none").
		out = out.replace(/\s+fill="(?!none\b)[^"]*"/gi, '');
		// Force root <svg> to fill="currentColor". Replace any existing fill
		// (most often fill="none" from Figma) or insert one if absent.
		out = out.replace(/<svg\b[^>]*>/i, (tag) => {
			const stripped = tag.replace(/\s+fill="[^"]*"/i, '');
			return stripped.replace(/^<svg/i, '<svg fill="currentColor"');
		});
	}

	return out.trim() + '\n';
}

/**
 * Heuristic: an SVG "has an outline / stroke" if it contains a non-`none`
 * stroke either as an attribute or inline style. We deliberately ignore
 * `stroke="none"` — that's structural, not a visible outline.
 */
export function hasOutline(svg) {
	if (/\bstroke\s*=\s*"(?!none\s*")[^"]+"/i.test(svg)) return true;
	if (/\bstroke\s*=\s*'(?!none\s*')[^']+'/i.test(svg)) return true;
	if (/style\s*=\s*"[^"]*\bstroke\s*:\s*(?!none\b)[^;"]+/i.test(svg)) return true;
	if (/<style[^>]*>[\s\S]*?\bstroke\s*:\s*(?!none\b)/i.test(svg)) return true;
	return false;
}

/**
 * Returns Map<color, count> of hardcoded fill values (anything that isn't
 * `none` or `currentColor`). Empty map = the icon is already theme-friendly.
 */
export function countHardcodedFills(svg) {
	const counts = new Map();
	const re = /\bfill\s*=\s*"([^"]+)"/gi;
	let m;
	while ((m = re.exec(svg)) !== null) {
		const val = m[1].trim();
		const lower = val.toLowerCase();
		if (lower === 'none' || lower === 'currentcolor') continue;
		counts.set(val, (counts.get(val) || 0) + 1);
	}
	const styleRe = /style\s*=\s*"[^"]*\bfill\s*:\s*([^;"]+)/gi;
	while ((m = styleRe.exec(svg)) !== null) {
		const val = m[1].trim();
		const lower = val.toLowerCase();
		if (lower === 'none' || lower === 'currentcolor') continue;
		counts.set(val, (counts.get(val) || 0) + 1);
	}
	return counts;
}

export function ask(question) {
	return new Promise((resolve) => {
		process.stdout.write(question);
		const onData = (chunk) => {
			process.stdin.removeListener('data', onData);
			process.stdin.pause();
			resolve(chunk.toString().trim());
		};
		process.stdin.resume();
		process.stdin.once('data', onData);
	});
}
