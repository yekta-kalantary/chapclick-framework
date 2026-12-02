import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";
import { decodeSchema, defaults, project } from "../../resources/admin/contracts/schema";
import { decodeValues } from "../../resources/admin/lib/settings-client";

const fixture = JSON.parse(readFileSync(new URL("../Fixtures/schema-v1.json", import.meta.url), "utf8"));
const schema = decodeSchema(fixture.compiled)!;

describe("settings projection and response contract", () => {
  it("uses baseline values for hidden controllers", () => {
    const saved = defaults(schema.nodes);
    const draft = new Map(saved);
    draft.set("mode", "advanced");
    draft.set("enabled", false);
    let result = project(schema.nodes, draft, saved);
    expect(result.values.get("mode")).toBe("basic");
    expect(result.active.has("mode")).toBe(false);
    expect(result.active.has("description")).toBe(false);
    saved.set("mode", "advanced");
    result = project(schema.nodes, draft, saved);
    expect(result.active.has("description")).toBe(true);
  });
  it("rejects unexpected, missing and wrong-type response values", () => {
    const values = Object.fromEntries(defaults(schema.nodes));
    expect(decodeValues(schema, values)).not.toBeNull();
    expect(decodeValues(schema, { ...values, enabled: "true" })).toBeNull();
    expect(decodeValues(schema, { ...values, surprise: true })).toBeNull();
    expect(decodeValues(schema, {})).toBeNull();
    expect(decodeValues(schema, [])).toBeNull();
  });
});
