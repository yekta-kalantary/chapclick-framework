import { describe, expect, it } from "vitest";
import { decodeBootstrap, messageKeys } from "../../resources/admin/contracts/bootstrap";

const valid = {
  version: 1, mediaAvailable: false, module: "chapclick-demo-plugin", page: "settings", title: "Test <script>",
  locale: "fa_IR", dir: "rtl", endpoint: "https://example.test/?rest_route=/chapclick/v1/modules/chapclick-demo-plugin/pages/settings/settings", nonce: "testnonce123",
  schema: { schemaVersion: 1, settingsVersion: 1, module: "chapclick-demo-plugin", page: "settings", title: "Test <script>", nodes: [] },
  messages: Object.fromEntries(messageKeys.map((key) => [key, "Test " + key])),
};

describe("bootstrap contract", () => {
  it("preserves literal labels and valid RTL metadata", () => {
    expect(decodeBootstrap(JSON.stringify(valid))).toEqual(valid);
  });
  it.each([
    "{", "null", "[]",
    JSON.stringify({ ...valid, version: 2 }),
    JSON.stringify({ ...valid, module: "../escape" }),
    JSON.stringify({ ...valid, dir: "auto" }),
    JSON.stringify({ ...valid, messages: {} }),
    JSON.stringify({ ...valid, title: "" }),
    JSON.stringify({ ...valid, locale: "<script>" }),
    " ".repeat(2097153),
  ])("rejects invalid payload", (raw) => {
    expect(decodeBootstrap(raw)).toBeNull();
  });
});
