import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";
import { decodeSchema, defaults, fields, fieldError, project, valueFits } from "../../resources/admin/contracts/schema";
import { decodeValues } from "../../resources/admin/lib/settings-client";

const fixture = JSON.parse(readFileSync(new URL("../Fixtures/extended-fields-v1.json", import.meta.url), "utf8"));
const schema = decodeSchema(fixture.compiled)!;
describe("extended field parity", () => {
  it("decodes the PHP canonical projection", () => expect(schema).toEqual(fixture.compiled));
  for (const [i, sample] of fixture.values.entries()) {
    it("validates case " + i + " (" + sample.field + ")", () => {
      const field = fields(schema.nodes).get(sample.field)!;
      expect(valueFits(field, sample.value)).toBe(sample.canonical);
      expect(fieldError(field, sample.value) === null).toBe(sample.visible);
    });
  }
  for (const [i, sample] of fixture.invalid.entries()) {
    it("rejects malformed schema " + i, () => {
      expect(decodeSchema({ ...fixture.compiled, nodes: sample.nodes })).toBeNull();
    });
  }
  it("requires canonical lists in server responses and preserves hidden baseline", () => {
    const baseline = defaults(schema.nodes);
    const draft = new Map(baseline).set("enabled", false).set("hidden", ["react"]);
    expect(project(schema.nodes, draft, baseline).active.has("hidden")).toBe(false);
    expect(project(schema.nodes, draft, baseline).values.get("hidden")).toEqual([]);
    const document = Object.fromEntries(baseline);
    expect(decodeValues(schema, document)).not.toBeNull();
    expect(decodeValues(schema, { ...document, tags: ["react","php"] })).toBeNull();
    expect(decodeValues(schema, { ...document, tags: {"0":"php"} })).toBeNull();
    expect(decodeValues(schema, { ...document, tags: [["php"]] })).toBeNull();
    expect(decodeValues(schema, { ...document, color: "#2563eb" })).toBeNull();
  });
});
