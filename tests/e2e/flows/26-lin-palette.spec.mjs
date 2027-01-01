// Flow 26: lin's own palette CSS (themes/lin/inc/palette.php, lin 0.3.16;
// Astra-drop plan step 3). Page content uses var(--ast-global-color-N) and the
// has-ast-global-color-N-* classes; Astra prints them today. Without Astra,
// lin prints the same CSS. This checks that lin's CSS is byte-identical to
// Astra's for the same saved settings (staging's, and a case with custom and
// retired slots and an empty border color), and that while Astra is loaded
// lin prints nothing.
// Lin run only: the Astra run has Astra active on its own.
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

test.describe('lin palette CSS', () => {
	test.skip(HEADER !== 'lin', 'lin is active in the lin run only');
	test.describe.configure({ mode: 'serial' });

	test.afterAll(async ({ request }) => {
		await e2e(request, 'f26_seed&case=reset');
	});

	for (const kase of ['staging', 'custom']) {
		test(`the same CSS as Astra (${kase} settings)`, async ({ request, page }) => {
			expect((await e2e(request, `f26_seed&case=${kase}`)).ok).toBe(true);
			const r = await e2e(request, 'f26_palette');
			expect(r.error).toBeUndefined();
			expect(r.astra_loaded).toBe(true);
			expect(r.astra).toContain(':root{--ast-global-color-0:#2C5240;');
			expect(r.lin).toBe(r.astra);
			if (kase === 'custom') {
				expect(r.lin).toContain('--ast-global-color-9:#123456;');
				expect(r.lin).not.toContain('ast-global-color-10');
				expect(r.lin).toContain('--ast-border-color : #dddddd;');
			} else {
				expect(r.lin).toContain('--ast-border-color : var(--ast-global-color-6);');
			}

			// What the page prints is Astra's, once, and nothing from lin.
			await page.goto('/');
			const html = await page.content();
			expect(html).toContain(r.astra.slice(0, 200));
			expect(html).not.toContain('lin-palette-inline-css');
		});
	}
});
