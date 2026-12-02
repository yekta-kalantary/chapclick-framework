import { createHash } from "node:crypto";
import { expect, test, type Page } from "@playwright/test";

function adminPath(module: string) {
  const slug = "chapclick-" + createHash("sha256").update(module + ":settings").digest("hex");
  return "/wp-admin/admin.php?page=" + slug;
}

// WordPress 6.9 loads current-user preferences asynchronously on admin pages.
function currentUserResponse(page: Page) {
  return page.waitForResponse((response) => {
    const url = new URL(response.url());
    return (url.searchParams.get("rest_route") === "/wp/v2/users/me" ||
      url.pathname.endsWith("/wp-json/wp/v2/users/me")) &&
      url.searchParams.get("context") === "edit";
  });
}

async function goToAdmin(page: Page, path: string) {
  const [response] = await Promise.all([currentUserResponse(page), page.goto(path)]);
  expect(response.ok()).toBe(true);
  await response.json();
}

async function login(page: Page, user: string) {
  const password = process.env.CHAPCLICK_TEST_PASSWORD;
  if (!password) throw new Error("CHAPCLICK_TEST_PASSWORD must be set for disposable test site");
  await page.goto("/wp-login.php");
  await page.locator("#user_login").fill(user);
  await page.locator("#user_pass").fill(password);
  const [response] = await Promise.all([
    currentUserResponse(page), page.locator("#wp-submit").click(),
  ]);
  expect(response.ok()).toBe(true);
  await response.json();
  await expect(page.locator("#wpadminbar")).toBeVisible();
}

test("owned screens mount a private runtime; styles and portals stay scoped", async ({ page }) => {
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await login(page, "chapclick-admin");
  await goToAdmin(page, adminPath("chapclick-demo-plugin"));
  const root = page.locator("[data-chapclick-root]");
  await expect(root.locator("[data-chapclick-mounted]")).toBeVisible();
  await expect(root).toHaveAttribute("dir", "ltr");
  await expect(root.getByText("chapclick-demo-plugin", { exact: true })).toBeVisible();
  await expect(page.locator('script[src*="/chapclick-framework/dist/"]')).toHaveCount(1);
  const wpReact = await page.evaluate(() => {
    const w = window as Window & { React?: object; chapclickWpReactBefore?: object; wp?: { element?: object } };
    return Boolean(w.wp?.element && w.React && w.React === w.chapclickWpReactBefore);
  });
  expect(wpReact).toBe(true);
  expect(await root.locator('[data-slot="card"]').evaluate((el) => getComputedStyle(el).display)).toBe("flex");
  const outside = await page.evaluate(() => {
    const el = document.createElement("div");
    el.className = "cc:flex cc-card";
    document.body.append(el);
    const result = { display: getComputedStyle(el).display, token: getComputedStyle(document.documentElement).getPropertyValue("--cc-background") };
    el.remove();
    return result;
  });
  expect(outside.display).toBe("block");
  expect(outside.token.trim()).toBe("");
  const trigger = root.getByRole("button", { name: "Runtime details" });
  const bodyBefore = await page.evaluate(() => ({
    pointer: document.body.style.pointerEvents,
    overflow: getComputedStyle(document.body).overflow,
  }));
  await trigger.focus();
  await page.keyboard.press("Enter");
  const dialog = root.locator("[data-chapclick-portals]").getByRole("dialog");
  await expect(dialog).toBeVisible();
  await expect(dialog.getByRole("button", { name: "Close" })).toBeFocused();
  await page.keyboard.press("Escape");
  await expect(dialog).toHaveCount(0);
  await expect(trigger).toBeFocused();
  await expect.poll(() => page.evaluate(() => ({
    pointer: document.body.style.pointerEvents,
    overflow: getComputedStyle(document.body).overflow,
  }))).toEqual(bodyBefore);
  await trigger.click();
  await expect(dialog).toBeVisible();
  await root.evaluate((el) => el.remove());
  await expect.poll(() => page.evaluate(() => ({
    pointer: document.body.style.pointerEvents,
    overflow: getComputedStyle(document.body).overflow,
  }))).toEqual(bodyBefore);

  await goToAdmin(page, adminPath("chapclick-demo-addon"));
  await expect(page.locator("[data-chapclick-mounted]")).toBeVisible();
  await expect(page.locator("[data-chapclick-root]")).toHaveAttribute("data-module", "chapclick-demo-addon");
  await goToAdmin(page, "/wp-admin/index.php");
  await expect(page.locator("[data-chapclick-root]")).toHaveCount(0);
  await expect(page.locator('script[src*="/chapclick-framework/dist/"],link[href*="/chapclick-framework/dist/"]')).toHaveCount(0);
  expect(errors).toEqual([]);
});

test("RTL locale and narrow viewport use the same local portal", async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await login(page, "chapclick-rtl");
  await goToAdmin(page, adminPath("chapclick-demo-plugin"));
  const root = page.locator("[data-chapclick-root]");
  await expect(root.locator("[data-chapclick-mounted]")).toBeVisible();
  await expect(root).toHaveAttribute("dir", "rtl");
  const button = root.locator('[data-slot="card-footer"] button');
  await button.click();
  const dialog = root.locator("[data-chapclick-portals]").getByRole("dialog");
  await expect(dialog).toBeVisible();
  await expect(dialog).toHaveAttribute("dir", "rtl");
  const box = await dialog.boundingBox();
  expect(box).not.toBeNull();
  expect(box!.x).toBeGreaterThanOrEqual(0);
  expect(box!.x + box!.width).toBeLessThanOrEqual(391);
  await page.keyboard.press("Escape");
  await expect(dialog).toHaveCount(0);
  await expect(button).toBeFocused();
});


test("schema-driven controls, conditional visibility, validation and reset", async ({ page }) => {
  await login(page, "chapclick-admin");
  await goToAdmin(page, adminPath("chapclick-demo-plugin"));
  const form = page.locator("[data-chapclick-form-preview]");
  await expect(form).toBeVisible();
  const name = form.getByLabel("Site name");
  const enabled = form.getByRole("switch", { name: "Enabled" });
  const mode = form.getByLabel("Mode");
  await expect(name).toHaveValue("ChapClick");
  await expect(enabled).toBeChecked();
  await expect(mode).toHaveValue("basic");
  await expect(form.getByLabel("Description")).toHaveCount(0);
  await mode.selectOption("advanced");
  await form.getByLabel("Description").fill("Transient preview");
  await mode.selectOption("basic");
  await expect(form.getByLabel("Description")).toHaveCount(0);
  await mode.selectOption("advanced");
  await expect(form.getByLabel("Description")).toHaveValue("Transient preview");
  await enabled.uncheck();
  await expect(mode).toHaveCount(0);
  await enabled.check();
  await expect(mode).toHaveValue("advanced");
  await name.fill("");
  await expect(name).toHaveAttribute("aria-invalid", "true");
  await name.fill("😀".repeat(121));
  await expect(name).toHaveAttribute("aria-invalid", "true");
  await name.fill("Updated");
  await expect(name).toHaveAttribute("aria-invalid", "false");
  await form.getByRole("button", { name: "Reset preview" }).click();
  await expect(name).toHaveValue("ChapClick");
  await expect(mode).toHaveValue("basic");
  await name.fill("Not saved");
  await page.reload();
  await expect(page.locator("[data-chapclick-form-preview]").getByLabel("Site name")).toHaveValue("ChapClick");
});
