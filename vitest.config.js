import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
        coverage: {
            provider: 'v8',
            reportsDirectory: 'coverage/js',
            include: ['resources/js/**/*.js'],
            // Canvas drawing only (the shared result card image and the gift box
            // light trail): checked by looking at the screenshots, not unit tests.
            exclude: ['resources/js/result-card-image.js', 'resources/js/liquid-trail.js'],
            thresholds: { lines: 100, branches: 100, functions: 100, statements: 100 },
        },
    },
});
