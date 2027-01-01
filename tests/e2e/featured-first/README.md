# Featured-first listing order (LIS Directory 0.88.0)

Decision 2026-12-22. Runs in a throwaway local WordPress Playground; `run.php` refuses any host but 127.0.0.1 or localhost, and deletes every listing on that throwaway site first.

```bash
npx @wp-playground/cli@latest server --port=9413 --blueprint=tests/e2e/featured-first/blueprint.json --mount=$PWD/plugins/lis-directory:/wordpress/wp-content/plugins/lis-directory --mount=$PWD/tests/e2e/featured-first:/wordpress/lis-tests
```

```bash
curl -s http://127.0.0.1:9413/lis-tests/run.php
```

Covers: Featured before the rest under Newest, A → Z and Z → A; pagination; keyword search; the `[lis_listing_grid]` shortcode; the archive's main query; no change to queries without the flag.
