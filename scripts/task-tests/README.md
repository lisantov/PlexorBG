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

PHPUnit uses `App\Services\TaskTestRunner` to materialize a temp directory under `storage/app/task-test-sandbox/` and run `npx vitest run`.

Local smoke (from repo root, using fixtures):

```bash
cd scripts/task-tests/fixtures/smoke
npx vitest run
```