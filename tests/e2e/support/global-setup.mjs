// Seeds the Playground site once before the flows run.
import { writeFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));

export default async function globalSetup(config) {
	const base = config.projects[0].use.baseURL;
	// Theme and header first (LIN_E2E_HEADER=lin|astra), so the seed's menus land
	// in the right theme. The same server can be reused for either run.
	const header = process.env.LIN_E2E_HEADER === 'lin' ? 'lin' : 'astra';
	const set = await fetch(`${base}/?lin_e2e=header&use=${header}`);
	const got = await set.json().catch(() => ({}));
	if (!set.ok || got.header !== header) {
		throw new Error(`Could not switch to the ${header} header (HTTP ${set.status}): ${JSON.stringify(got)}`);
	}
	const res = await fetch(`${base}/?lin_e2e=seed`);
	const text = await res.text();
	let seed;
	try {
		seed = JSON.parse(text);
	} catch {
		throw new Error(`Seeding failed (HTTP ${res.status}): ${text.slice(0, 500)}`);
	}
	mkdirSync(resolve(here, '../test-results'), { recursive: true });
	writeFileSync(resolve(here, '../test-results/seed.json'), JSON.stringify(seed, null, 2));
}
