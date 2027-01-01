# Grandfathered Standard → Featured checks (LIS Directory 0.87.0)

Decision 2026-12-20, plan `docs/plans/LIN_Standard_to_Featured_Plan.md`. Runs in a throwaway local WordPress Playground; `run.php` refuses any host but 127.0.0.1 or localhost.

```bash
npx @wp-playground/cli@latest server --port=9412 --blueprint=tests/e2e/standard-featured/blueprint.json --mount=$PWD/plugins/lis-directory:/wordpress/wp-content/plugins/lis-directory --mount=$PWD/tests/e2e/standard-featured:/wordpress/lis-tests --mount=$PWD/migrations:/wordpress/lis-migrations
```

```bash
curl -s http://127.0.0.1:9412/lis-tests/run.php
```

Covers: the grant and its off switch; Standard ending takes it back but not a paid Featured; a paid Featured ending falls back to Standard's; Showcase on and off; the migration's dry run, apply, second apply and rollback.

Not covered: WooCommerce Subscriptions itself (paid plugin), so subscriptions are stand-ins handed to the real handlers, and a real Standard renewal order.
