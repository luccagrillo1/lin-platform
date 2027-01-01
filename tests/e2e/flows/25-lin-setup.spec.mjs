// Flow 25: lin's own theme setup (themes/lin/inc/setup.php, lin 0.3.15;
// Astra-drop plan step 5). While Astra is the parent lin registers nothing
// itself; this checks that when it does (Astra gone), it registers the same
// theme supports, menu locations, widget areas and $content_width Astra does.
// ?lin_e2e=f25_setup (support/mu-plugins/lin-e2e-flow25.php) snapshots what
// Astra registered, removes it, runs lin's setup functions and snapshots again.
// Lin run only: the Astra run has Astra active on its own.
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

// Astra's, not lin's to copy (see the header of themes/lin/inc/setup.php).
const NOT_COPIED = ['astra_hooks', 'starter-content', 'editor-style', 'custom-line-height', 'widgets', 'menus',
	'widgets-block-editor', 'infinite-scroll', 'block-templates', 'block-template-parts', 'editor-styles',
	'core-block-patterns', 'appearance-tools', 'border', 'link-color', 'custom-spacing', 'custom-units'];

test.describe('lin theme setup', () => {
	test.skip(HEADER !== 'lin', 'lin is active in the lin run only');
	let r;
	test.beforeAll(async ({ request }) => {
		r = await e2e(request, 'f25_setup');
		expect(r.error).toBeUndefined();
		expect(r.astra.astra_loaded).toBe(true);
	});

	test('the same theme supports as Astra', async () => {
		const astra = Object.fromEntries(Object.entries(r.astra.features).filter(([k]) => !NOT_COPIED.includes(k)));
		const lin = Object.fromEntries(Object.entries(r.lin.features).filter(([k]) => !NOT_COPIED.includes(k)));
		expect(lin).toEqual(astra);
	});

	test('the same menu locations as Astra', async () => {
		expect(r.lin.menus).toEqual(r.astra.menus);
	});

	test('the same widget areas as Astra (ids and markup)', async () => {
		expect(Object.keys(r.lin.sidebars)).toEqual(Object.keys(r.astra.sidebars));
		expect(r.lin.sidebars).toEqual(r.astra.sidebars);
	});

	test('the same content width as Astra', async () => {
		expect(r.astra.content_width).toBeTruthy();
		expect(r.lin.content_width).toBe(Number(r.astra.content_width));
	});
});
