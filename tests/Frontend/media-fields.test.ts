import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";
import { decodeSchema, defaults, fields, fieldError, project, valueFits } from "../../resources/admin/contracts/schema";
import { decodeValues } from "../../resources/admin/lib/settings-client";

const fixture = JSON.parse(readFileSync(new URL("../Fixtures/media-fields-v1.json", import.meta.url), "utf8"));
const schema = decodeSchema(fixture.compiled)!;
describe("media value parity", () => {
  it("decodes the PHP canonical projection", () => expect(schema).toEqual(fixture.compiled));
  for (const [i,sample] of fixture.values.entries()) {
    it("validates case " + i, () => {
      const field = fields(schema.nodes).get(sample.field)!;
      expect(valueFits(field,sample.value)).toBe(sample.canonical);
      expect(fieldError(field,sample.value) === null).toBe(sample.visible);
    });
  }
  for (const [i,sample] of fixture.invalid.entries()) {
    it("rejects malformed schema " + i, () => {
      expect(decodeSchema({...fixture.compiled,nodes:sample.compiled})).toBeNull();
    });
  }
  it("preserves order and hidden references and denies malformed responses", () => {
    const baseline = defaults(schema.nodes);
    baseline.set("gallery",[2,1]).set("hidden",3);
    const draft = new Map(baseline).set("enabled",false).set("hidden",99);
    expect(project(schema.nodes,draft,baseline).values.get("hidden")).toBe(3);
    const raw = Object.fromEntries(baseline);
    expect(decodeValues(schema,raw)?.get("gallery")).toEqual([2,1]);
    expect(decodeValues(schema,{...raw,gallery:[1,1]})).toBeNull();
    expect(decodeValues(schema,{...raw,hero:"5"})).toBeNull();
  });
});
