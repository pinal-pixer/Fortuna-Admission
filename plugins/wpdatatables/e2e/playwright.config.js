import dotenv from 'dotenv';
import { defineConfig } from '@playwright/test';

dotenv.config();

const isCI = !!process.env.CI;

export default defineConfig({
  timeout: 45000, // fail a single test sooner
  expect: {
    // A cold container on a shared runner is materially slower than wp-docker on a laptop, and
    // several helpers use expect(...).toBeVisible() as a readiness gate rather than a final
    // assertion — so give CI headroom without slowing local feedback.
    timeout: isCI ? 15000 : 7000,
  },
  retries: isCI ? 2 : 0,
  // A stray test.only must not silently green the nightly.
  forbidOnly: isCI,
  fullyParallel: false,
  workers: 1, // all tests share one WordPress site + admin session
  // junit.xml and results.json land in test-results/, not in the HTML report: the workflow
  // uploads the former as diagnostics and the latter is what notify-slack-failure.py reads.
  reporter: isCI
    ? [
        ['list'],
        ['html', { open: 'never' }],
        ['junit', { outputFile: 'test-results/junit.xml' }],
        ['json', { outputFile: 'test-results/results.json' }],
      ]
    : [['html', { open: 'on-failure' }]],
  use: {
    baseURL: process.env.BASE_URL || 'http://wpdatatables.test',
    headless: true, // runs without a GUI (set to false to watch it run)
    actionTimeout: isCI ? 45000 : 10000, // limit each click/fill/etc.
    navigationTimeout: 15000, // faster fail for stuck navigations
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
    // The trace is the only thing that makes a nightly failure debuggable after the fact
    // (`npx playwright show-trace`).
    trace: 'on-first-retry',
  },
  // auth setup runs once (login + fixture upload), then e2e tests reuse the saved session
  projects: [
    {
      name: 'auth',
      testMatch: /auth\.setup\.js/,
    },
    {
      name: 'e2e',
      testIgnore: /auth\.setup\.js/,
      dependencies: ['auth'],
      use: {
        storageState: '.auth/admin.json',
      },
    },
  ],
});
