import { createHash } from "node:crypto";
import { expect, test, type Page } from "@playwright/test";

function adminPath(module: string) {
  const slug = "chapclick-" + createHash("sha256").update(module + ":settings").digest("hex");
  return "wp-admin/admin.php?page=" + slug;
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
  await page.goto("wp-login.php");
  // Core login autofocus can race Playwright fill in Firefox. Verify the form
  // actually contains both intended values before submitting; retry only input
  // preparation, not login or any authentication/REST assertion.
  const username = page.locator("#user_login");
  const secret = page.locator("#user_pass");
  await expect(async () => {
    await username.fill(user);
    await secret.fill(password);
    expect(await username.inputValue() === user).toBe(true);
    expect(await secret.inputValue() === password).toBe(true);
  }).toPass({ timeout: 5_000 });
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
  await goToAdmin(page, "wp-admin/index.php");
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
  const form = page.locator("[data-chapclick-settings-form]");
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
  await form.getByRole("button", { name: "Discard changes" }).click();
  await expect(name).toHaveValue("ChapClick");
  await expect(mode).toHaveValue("basic");
  await name.fill("Not saved");
  await page.reload();
  await expect(page.locator("[data-chapclick-settings-form]").getByLabel("Site name")).toHaveValue("ChapClick");
});


async function credentials(page: Page) {
  const raw = await page.locator("[data-chapclick-bootstrap]").getAttribute("data-chapclick-bootstrap");
  if (!raw) throw new Error("Missing bootstrap");
  const { endpoint, nonce } = JSON.parse(raw) as { endpoint: string; nonce: string };
  return { endpoint, nonce };
}

test("actual settings REST save, canonical reload, authorization and nonce", async ({ page, browser }) => {
  await login(page, "chapclick-admin");
  await goToAdmin(page, adminPath("chapclick-demo-plugin"));
  const form = page.locator("[data-chapclick-settings-form]");
  const name = form.getByLabel("Site name");
  await expect(name).toBeVisible();
  const { endpoint, nonce } = await credentials(page);
  if (process.env.CHAPCLICK_EXPECT_PRETTY === "1") {
    const url = new URL(endpoint);
    expect(url.pathname).toContain("/wp/wp-json/chapclick/v1/");
    expect(url.searchParams.has("rest_route")).toBe(false);
  }
  const headers = { "X-WP-Nonce": nonce };
  const initial = { schemaVersion: 1, settingsVersion: 1, values: { site_name: "ChapClick", enabled: true, mode: "basic" } };
  try {
    await name.fill("");
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.getByRole("status")).toHaveText("Review the fields.");
    await expect(name).toHaveAttribute("aria-invalid", "true");
    await name.fill("<b>Persisted</b>");
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.getByRole("status")).toHaveText("Settings saved.");
    await expect(name).toHaveValue("Persisted");
    await goToAdmin(page, adminPath("chapclick-demo-plugin"));
    await expect(name).toHaveValue("Persisted");
    const noNonce = await page.request.get(endpoint);
    expect(noNonce.status()).toBe(401);
    const badNonce = await page.request.put(endpoint, { headers: { "X-WP-Nonce": "invalid" }, data: initial });
    expect(badNonce.status()).toBe(403);
    const guest = await browser.newContext();
    try { expect((await guest.request.get(endpoint)).status()).toBe(401); } finally { await guest.close(); }
    const authorized = await page.request.get(endpoint, { headers });
    expect(authorized.status()).toBe(200);
    expect(authorized.headers()["cache-control"]).toContain("no-store");
    expect((await authorized.json()).values.site_name).toBe("Persisted");
    await goToAdmin(page, adminPath("chapclick-demo-addon"));
    await expect(page.locator("[data-chapclick-settings-form]").getByLabel("Site name")).toHaveValue("Add-on");
  } finally {
    // Restore the disposable DB for the second browser. Hidden description is not changed here.
    expect((await page.request.put(endpoint, { headers, data: initial })).status()).toBe(200);
  }
});


test("advanced scalar fields use native accessible controls and persist canonical JSON", async ({ page }) => {
  await login(page, "chapclick-admin");
  await goToAdmin(page, adminPath("advanced-fields-fixture"));
  const form = page.locator("[data-chapclick-settings-form]");
  const amount = form.getByRole("spinbutton", { name: "Amount" });
  const enabled = form.getByRole("checkbox", { name: "Enabled" });
  const accept = form.getByRole("checkbox", { name: "Accept terms" });
  const website = form.getByLabel("Website");
  const email = form.getByLabel("Email");
  const { endpoint, nonce } = await credentials(page);
  try {
    await expect(amount).toBeVisible();
    await amount.fill("");
    await amount.pressSequentially("-0.5");
    await expect(amount).toHaveValue("-0.5");
    await expect(amount).toHaveAttribute("aria-invalid", "false");
    await form.getByRole("button", { name: "Discard changes" }).click();
    await expect(amount).toHaveValue("0");
    await amount.fill("0.3");
    await expect(amount).toHaveAttribute("aria-invalid", "true");
    await amount.fill("0.5");
    await expect(form.getByLabel("Detail")).toBeVisible();
    await form.getByLabel("Detail").fill("Retain");
    await enabled.check();
    await email.fill("person@example.test");
    await website.fill("javascript:alert(1)");
    await accept.check();
    await form.getByRole("radio", { name: "Advanced", exact: true }).check();
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.getByRole("status")).toHaveText("Review the fields.");
    await website.fill("https://example.test/path");
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.getByRole("status")).toHaveText("Settings saved.");
    await goToAdmin(page, adminPath("advanced-fields-fixture"));
    await expect(amount).toHaveValue("0.5");
    await expect(email).toHaveValue("person@example.test");
    await expect(form.getByRole("radio", { name: "Advanced", exact: true })).toBeChecked();
    const response = await page.request.get(endpoint, { headers: { "X-WP-Nonce": nonce } });
    expect(response.status()).toBe(200);
    expect((await response.json()).values.amount).toBe(0.5);
    await enabled.uncheck();
    await expect(email).toHaveCount(0);
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.getByRole("status")).toHaveText("Settings saved.");
    await enabled.check();
    await expect(email).toHaveValue("person@example.test");
  } finally {
    const response = await page.request.put(endpoint, { headers: { "X-WP-Nonce": nonce },
      data: { schemaVersion: 1, settingsVersion: 2, values: { amount: 0, website: "", mode: "basic", enabled: false, accept: true } } });
    expect(response.status()).toBe(200);
  }
});


test("extended fields preserve canonical lists and use native keyboard-accessible controls", async ({ page }) => {
  await login(page, "chapclick-admin");
  await goToAdmin(page, adminPath("extended-fields-fixture"));
  const form = page.locator("[data-chapclick-settings-form]");
  const tags = form.getByRole("group", { name: "Technologies" });
  const color = form.locator('[data-field="color"] input[type="text"]');
  const date = form.getByLabel("Start date");
  const time = form.getByLabel("Opening time");
  const opacity = form.getByRole("slider", { name: "Opacity" });
  const enabled = form.getByRole("switch", { name: "Enable technologies" });
  const { endpoint, nonce } = await credentials(page);
  try {
    await expect(tags).toBeVisible();
    await tags.getByRole("checkbox", { name: "React" }).check();
    await tags.getByRole("checkbox", { name: "WordPress" }).check();
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.locator(".cc-settings-status")).toHaveText("Review the fields.");
    await tags.getByRole("checkbox", { name: "WordPress" }).uncheck();
    await form.getByRole("button", { name: "#000000", exact: true }).click();
    await expect(color).toHaveValue("#000000");
    await date.fill("2024-02-29");
    await time.fill("12:30");
    await opacity.focus();
    await opacity.press("ArrowRight");
    await expect(opacity).toHaveValue("55");
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.locator(".cc-settings-status")).toHaveText("Settings saved.");
    await goToAdmin(page, adminPath("extended-fields-fixture"));
    await expect(color).toHaveValue("#000000");
    await expect(date).toHaveValue("2024-02-29");
    await expect(time).toHaveValue("12:30");
    await expect(opacity).toHaveValue("55");
    const response = await page.request.get(endpoint, { headers: { "X-WP-Nonce": nonce } });
    expect(response.status()).toBe(200);
    expect((await response.json()).values.tags).toEqual(["php","react"]);
    await enabled.uncheck();
    await expect(tags).toHaveCount(0);
    await form.getByRole("button", { name: "Save settings" }).click();
    await expect(form.locator(".cc-settings-status")).toHaveText("Settings saved.");
    await enabled.check();
    await expect(tags.getByRole("checkbox", { name: "React" })).toBeChecked();
  } finally {
    expect((await page.request.put(endpoint, { headers: { "X-WP-Nonce": nonce }, data: {
      schemaVersion: 1, settingsVersion: 2, values: { enabled: true, tags: ["php"], color: "#2563EB", date: "", time: "09:30", opacity: 50 }
    } })).status()).toBe(200);
  }
});


test("native WordPress media picker saves IDs and gallery order without deleting attachments", async ({page}) => {
  await login(page,"chapclick-admin");
  await goToAdmin(page,adminPath("media-fields-fixture"));
  const form = page.locator("[data-chapclick-settings-form]");
  const hero = form.getByRole("group",{name:"Hero image"});
  const gallery = form.getByRole("group",{name:"Gallery",exact:true});
  const modal = page.locator(".media-modal:visible");
  const {endpoint,nonce} = await credentials(page);
  const headers = {"X-WP-Nonce":nonce};
  const choose = async (group: ReturnType<Page["locator"]>, titles: string[]) => {
    await group.getByRole("button",{name:"Select media"}).click();
    await expect(modal).toBeVisible();
    await modal.locator(".media-router").getByText("Media Library",{exact:true}).click();
    for (const title of titles) {
      const tile = modal.locator(".attachment[aria-label="+JSON.stringify(title)+"]");
      await expect(tile).toBeVisible();
      await tile.click();
    }
    await expect(modal.locator(".attachments .attachment.selected")).toHaveCount(titles.length);
    await modal.getByRole("button",{name:"Select media",exact:true}).click();
    await expect(modal).toHaveCount(0);
  };
  try {
    await choose(hero,["ChapClick Browser Image A"]);
    await expect(hero.getByText(/Attachment ID:/)).toHaveCount(1);
    await choose(gallery,["ChapClick Browser Image A","ChapClick Browser Image B"]);
    await expect(gallery.getByText(/Attachment ID:/)).toHaveCount(2);
    const before = await gallery.locator("li span").allTextContents();
    await gallery.getByRole("button",{name:/Move later/}).first().click();
    expect(await gallery.locator("li span").allTextContents()).toEqual([...before].reverse());
    await form.getByRole("button",{name:"Save settings"}).click();
    await expect(form.locator(".cc-settings-status")).toHaveText("Settings saved.");
    const response = await page.request.get(endpoint,{headers});
    expect(response.status()).toBe(200);
    const saved = (await response.json()).values;
    expect(typeof saved.hero).toBe("number");
    expect(saved.gallery).toEqual([...before].reverse().map(t=>Number(t.split(":").at(-1)?.trim())));
    await goToAdmin(page,adminPath("media-fields-fixture"));
    await expect(hero.getByText("Attachment ID: "+saved.hero)).toBeVisible();
    await hero.getByRole("button",{name:/Remove reference/}).click();
    await form.getByRole("button",{name:"Save settings"}).click();
    await expect(form.locator(".cc-settings-status")).toHaveText("Settings saved.");
    await choose(hero,["ChapClick Browser Image A"]);
    await expect(hero.getByText("Attachment ID: "+saved.hero)).toBeVisible();
  } finally {
    expect((await page.request.put(endpoint,{headers,data:{schemaVersion:1,settingsVersion:2,values:{enabled:true,hero:null,document:null,gallery:[],note:""}}})).status()).toBe(200);
  }
});

test("form primitives resist WordPress admin styles and follow local color scheme", async ({ page }) => {
  await page.emulateMedia({ colorScheme: "light" });
  await login(page, "chapclick-admin");
  await goToAdmin(page, adminPath("advanced-fields-fixture"));
  const form = page.locator("[data-chapclick-settings-form]");
  const checkbox = form.getByRole("checkbox", { name: "Enabled", exact: true });
  const radio = form.getByRole("radio", { name: "Basic", exact: true });
  await expect(checkbox).toHaveAttribute("data-slot", "checkbox");
  await expect(radio).toHaveAttribute("data-slot", "radio");
  await expect(checkbox).toHaveCSS("width", "16px");
  await expect(radio).toHaveCSS("width", "16px");
  await expect(checkbox).toHaveCSS("border-radius", "4px");
  await expect(radio).toHaveCSS("border-radius", "50%");
  await expect(checkbox).toHaveCSS("appearance", "none");
  await checkbox.focus();
  await checkbox.press("Space");
  await expect(checkbox).toBeChecked();
  expect(await checkbox.evaluate(el => getComputedStyle(el, "::before").content)).toBe('""');
  await radio.focus();
  await radio.press("ArrowRight");
  await expect(form.getByRole("radio", { name: "Advanced", exact: true })).toBeChecked();
  await page.emulateMedia({ colorScheme: "dark" });
  await expect(checkbox).toHaveCSS("background-color", "rgb(250, 250, 250)");
  expect(await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue("--cc-input"))).toBe("");
  await goToAdmin(page, adminPath("extended-fields-fixture"));
  await expect(form.getByRole("switch")).toHaveCSS("width", "36px");
  await expect(form.getByRole("slider")).toHaveCSS("height", "24px");
  await expect(form.locator('[data-slot="color-picker"]')).toHaveCSS("width", "36px");
  await expect(form.getByRole("group", { name: "Technologies" }).getByRole("checkbox", { name: "React" })).toHaveCSS("width", "16px");
});
