import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";
import { decodeSchema, defaults, fields, fieldError, project, valueFits, type FieldValue } from "../../resources/admin/contracts/schema";

const fixture = JSON.parse(readFileSync(new URL("../Fixtures/advanced-fields-v1.json", import.meta.url), "utf8"));

describe("advanced field schema and scalar parity", () => {
  it("decodes the PHP canonical projection", () => {
    expect(decodeSchema(fixture.compiled)).toEqual(fixture.compiled);
  });
  for (const [i, sample] of fixture.cases.entries()) {
    it("validates scalar fixture " + i + " (" + sample.field + ")", () => {
      const field = fields(decodeSchema(fixture.compiled)!.nodes).get(sample.field)!;
      expect(valueFits(field, sample.value)).toBe(sample.canonical);
      expect(fieldError(field, sample.value) === null).toBe(sample.visible);
    });
  }
  for (const [i, sample] of fixture.invalid.entries()) {
    it("rejects malformed schema " + i + " (" + sample.reason + ")", () => {
      expect(decodeSchema({ ...fixture.compiled, nodes: sample.nodes })).toBeNull();
    });
  }
  it("preserves zero, null, false and strictly numeric conditions", () => {
    const schema = decodeSchema(fixture.compiled)!;
    const baseline = defaults(schema.nodes);
    expect(baseline.get("amount")).toBe(0);
    expect(baseline.get("optional_number")).toBeNull();
    expect(baseline.get("enabled")).toBe(false);
    const draft = new Map<string, FieldValue>(baseline).set("amount", 0.5).set("email", "forged@example.test");
    expect(project(schema.nodes, draft, baseline).active.has("detail")).toBe(true);
    expect(project(schema.nodes, draft, baseline).active.has("email")).toBe(false);
    expect(project(schema.nodes, draft, baseline).values.get("email")).toBe("");
    draft.set("amount", "0.5");
    expect(project(schema.nodes, draft, baseline).active.has("detail")).toBe(false);
    expect(valueFits(fields(schema.nodes).get("amount")!, NaN)).toBe(false);
    expect(valueFits(fields(schema.nodes).get("amount")!, Infinity)).toBe(false);
  });
});
