import { readFileSync } from "node:fs";
import { describe, expect, it } from "vitest";
import { decodeSchema, defaults, visible, fieldError, type Field } from "../../resources/admin/contracts/schema";

const fixture = JSON.parse(readFileSync(new URL("../Fixtures/schema-v1.json", import.meta.url), "utf8"));

describe("shared schema contract", () => {
  it("decodes the PHP compiler's canonical fixture", () => {
    expect(decodeSchema(fixture.compiled)).toEqual(fixture.compiled);
  });
  for (const sample of fixture.invalid) {
    it("rejects " + sample.reason, () => {
      expect(decodeSchema({ ...fixture.compiled, nodes: sample.nodes })).toBeNull();
    });
  }
  it("preserves hidden values and uses strict conditions", () => {
    const schema = decodeSchema(fixture.compiled)!;
    const values = defaults(schema.nodes);
    const section = schema.nodes[0];
    if (section?.type !== "section") throw new Error("fixture");
    const mode = section.children[1] as Field;
    expect(visible(mode, values)).toBe(true);
    values.set("mode", "advanced");
    values.set("enabled", false);
    expect(visible(mode, values)).toBe(false);
    expect(values.get("mode")).toBe("advanced");
    values.set("enabled", "true");
    expect(visible(mode, values)).toBe(false);
  });
  it("counts Unicode code points and validates required text", () => {
    const field: Field = { type: "text", name: "x", label: "X", required: true, maxLength: 1, default: "" };
    expect(fieldError(field, "😀")).toBeNull();
    expect(fieldError(field, "😀😀")).toBe("length");
    expect(fieldError(field, " \t")).toBe("required");
  });
});
