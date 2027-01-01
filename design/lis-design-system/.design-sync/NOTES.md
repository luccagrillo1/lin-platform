# design-sync notes — lis-design-system

## Repo shape

- No build step, no `dist/`, no TypeScript, no `.storybook/`, no lockfile. `package.json` has no `scripts` at all — `main` points straight at `src/index.js` (plain JSX, consumed by the host app's own bundler).
- 8 components, all `export default function Name(...)` — no named exports.

## Gotchas for the next sync

- **Always pass `--entry ./dist/index.js` to `package-build.mjs`/`resync.mjs`**, even though that path never exists. This is required, not incidental: without an `--entry` override, `PKG_DIR` resolves to `<node-modules>/<pkg>`, which doesn't exist in this repo (nothing installs `lis-design-system` into its own `node_modules`) and the build crashes. Passing the override makes `PKG_DIR` resolve by walking up from the entry path to the repo's real `package.json` — but if you instead let `resolveDistEntry` fall through to package.json's `main` field (by *not* forcing a miss), it finds `src/index.js` on disk and mistakes it for a real dist, which yields **zero** discovered components (no `.d.ts` to scan) and false-triggers the tokens-only fallback. Pointing `--entry` at a conventional-but-absent dist path is what correctly forces the `[NO_DIST]` synth-from-`src/` path.
- **`.design-sync/overrides/source-kit.mjs` is a real fork, not a workaround to remove later** (declared in `cfg.libOverrides`). The stock no-dist synth-entry generator only emits `export * from <file>`, which re-exports *named* exports only — every component here is a bare `export default`, so the stock behavior produced a bundle with **zero** exports on `window.LIS` (`[BUNDLE_EXPORT]` failed 8/8). The fork also re-exports each file's default under its basename. If the repo ever gains a real build + `.d.ts` output, re-check whether this fork is still needed — if component discovery moves to the `.d.ts` scan path, the synth-entry code (and this fork) never runs and can be dropped along with its `libOverrides` entry.
- `node_modules` at the repo root is a symlink to `.ds-sync/node_modules` (gitignored, regenerate on a fresh clone: `ln -sfn .ds-sync/node_modules node_modules`). Needed only so `lib/dts.mjs`'s `@types/react` lookup (it walks up from `PKG_DIR`, which is the repo root here) succeeds — without it you get a `[DTS_REACT]` warning (props still build fine, just weaker).
- `.design-sync/node_modules` is a symlink to `../.ds-sync/node_modules` (gitignored, regenerate on fresh clone: `ln -sfn ../.ds-sync/node_modules .design-sync/node_modules`) — required for the forked `source-kit.mjs`'s bare `ts-morph` import to resolve from its location under `.design-sync/overrides/`.
- `cfg.overrides.Field = {"cardMode": "column"}` — Field's 4 stories render full-width and were flagging `[GRID_OVERFLOW]` in the product grid.
- Playwright + Chromium are installed only inside `.ds-sync/node_modules` (gitignored) — reinstall per clone: `cd .ds-sync && npx playwright install chromium`.
- Fonts (Gabarito, Source Sans 3) load via a remote Google Fonts `@import` in `src/tokens.css` — `[FONT_REMOTE]`, nothing to ship locally, this is intentional per the repo's own `tokens.css`.
- **This working directory is not a git repository** (confirmed at sync start). Nothing from this sync was committed. The durable set — `.design-sync/config.json`, `NOTES.md`, `conventions.md`, `previews/*.tsx`, `overrides/source-kit.mjs` — only exists on disk right now. If the user sets up git later, commit that set in one pass before the next re-sync; otherwise a fresh clone/copy of this directory loses all of it and the next sync redoes discovery, the fork, and every preview from scratch.

## Re-sync risks

- The `source-kit.mjs` fork tracks the bundled `lib/source-kit.mjs`'s no-dist synth-entry logic specifically — if a future design-sync skill update changes that function, diff the fork against the new bundled copy (standard override-troubleshooting step) and re-merge; it won't happen automatically.
- The synth `--entry ./dist/index.js` flag lives only in this file and in the command examples — it is **not** persisted in `.design-sync/config.json` (no `cfg.entry` set). Every manual rebuild must still pass it explicitly.
- No component has real TypeScript prop types — the emitted `.d.ts` files are synthesized from JSDoc + default parameter values, not a type checker. If the repo ever adopts TypeScript, re-run and confirm richer prop types come through, and reconsider whether `componentSrcMap`/`dtsPropsFor` overrides are still needed.
