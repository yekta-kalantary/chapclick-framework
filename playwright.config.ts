import { defineConfig, devices } from "@playwright/test";

export default defineConfig({
  testDir: "./tests/E2E",
  fullyParallel: false,
  workers: 1,
  timeout: 45_000,
  use: {
    baseURL: (process.env.CHAPCLICK_TEST_URL ?? "http://127.0.0.1:8080").replace(/\/+$/, "") + "/",
    trace: "retain-on-failure",
    screenshot: "only-on-failure",
  },
  projects: [
    { name: "chromium", use: { ...devices["Desktop Chrome"] } },
    { name: "firefox", use: { ...devices["Desktop Firefox"] } },
    { name: "webkit", use: { ...devices["Desktop Safari"] } },
  ],
});
