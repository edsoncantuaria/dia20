import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 30_000,
  expect: { timeout: 5_000 },
  reporter: [['list']],
  use: {
    baseURL: 'http://127.0.0.1:18020',
    headless: true,
    channel: 'chrome',
    locale: 'pt-BR',
    trace: 'off',
  },
  webServer: {
    command: 'touch database/e2e.sqlite && php artisan migrate:fresh --seed --force && php artisan serve --host=127.0.0.1 --port=18020',
    url: 'http://127.0.0.1:18020',
    reuseExistingServer: false,
    timeout: 120_000,
    env: {
      APP_ENV: 'testing',
      APP_LOCALE: 'pt_BR',
      DB_DATABASE: 'database/e2e.sqlite',
      DIA20_RATE_LIMIT: '1000',
      APP_URL: 'http://127.0.0.1:18020',
    },
  },
  projects: [
    { name: 'chrome', use: { ...devices['Desktop Chrome'], channel: 'chrome' } },
  ],
});
