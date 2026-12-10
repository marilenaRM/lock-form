import { defineConfig, devices } from '@playwright/test';

// The tests share the demo's single product and reset it before each one, so they run one at a time.
export default defineConfig({
    testDir: 'tests',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    retries: 0,
    // The presence indicator beats every 15 seconds: a test waits up to two beats for it.
    timeout: 60_000,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL: process.env.DEMO_URL ?? 'http://localhost:8091',
        locale: 'fr-FR',
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});
