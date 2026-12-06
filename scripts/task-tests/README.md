# Vitest sandbox for task reference solutions

In the database, `reference_code` and session payload store **only the function body**.
The app wraps them as:

```js
export function solve(<function_parameters>) {
  // body from the editor
}
```

`function_parameters` on the task (e.g. `a, b` or `input`) is defined by the author/admin.

AI-generated tests live in `solution.test.ts` and import:

```ts
import { solve } from './solution.mjs';
```

PHPUnit uses `App\Services\TaskTestRunner` to materialize a temp directory under `var/task-test-sandbox/` (not `storage/`, so Docker on the host can bind-mount the same path from `queue`).

User-submitted solutions are verified asynchronously (`VerifySolutionJob`). For Docker Compose, `docker compose up -d` is enough:

- **`app`** dispatches jobs with `QUEUE_CONNECTION=database` (overrides `sync` from `.env` so HTTP never runs the worker inline).
- **`queue`** runs `php artisan queue:work`, has `docker.sock`, `TASK_SOLUTION_RUNNER=isolated`, and on first start builds the `plexor-task-test-runner` image if it is missing.

The `queue` image ships a static Docker CLI (`/usr/local/bin/docker`) for `docker run` against the host daemon via `docker.sock`. Rebuild after Dockerfile changes:

```bash
docker compose build --no-cache queue && docker compose up -d queue
```

Optional manual runner build: `docker compose --profile build-only build task-test-runner`.

PHPUnit uses `TASK_SOLUTION_RUNNER=local` (see `phpunit.xml`).

Local smoke (from repo root, using fixtures):

```bash
cd scripts/task-tests/fixtures/smoke
npx vitest run
```