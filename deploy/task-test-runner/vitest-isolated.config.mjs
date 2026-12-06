import { defineConfig } from 'vitest/config';

export default defineConfig({
    root: '/work',
    resolve: {
        alias: {
            vitest: '/opt/runner/node_modules/vitest',
        },
    },
    test: {
        include: ['**/*.test.ts'],
        environment: 'node',
    },
});