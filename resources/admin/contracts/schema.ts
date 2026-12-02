export type FieldValue = string | boolean | null;
export interface Condition { field: string; equals: FieldValue }
interface FieldBase { name: string; label: string; description?: string; visibleWhen?: Condition }
export type Field =
  | (FieldBase & { type: "text" | "textarea"; required: boolean; maxLength: number; default: string })
  | (FieldBase & { type: "toggle"; default: boolean })
  | (FieldBase & { type: "select"; required: boolean; options: { value: string; label: string }[]; default: string | null });
export type Node = Field | { type: "section"; label: string; children: Node[] } | { type: "grid"; columns: number; children: Node[] };
export interface Schema { schemaVersion: 1; settingsVersion: number; module: string; page: string; title: string; nodes: Node[] }

const bytes = (s: string) => new TextEncoder().encode(s).length;
export const blank = (s: string) => /^[ \t\n\r\0\v]*$/.test(s);
export const length = (s: string) => Array.from(s).length;
const validName = (s: unknown): s is string => typeof s === "string" && /^[a-z][a-z0-9_]{0,63}$/.test(s);
const validId = (s: unknown): s is string => typeof s === "string" && /^[a-z][a-z0-9-]{0,47}$/.test(s);
function object(v: unknown): v is Record<string, unknown> { return typeof v === "object" && v !== null && !Array.isArray(v); }
function text(v: unknown, limit: number, nonblank = true): v is string {
  return typeof v === "string" && bytes(v) <= limit && (!nonblank || !blank(v));
}
function keys(v: Record<string, unknown>, allowed: string[]) { return Object.keys(v).every((key) => allowed.includes(key)); }
function invalid(): never { throw new Error("invalid_schema"); }
export function valueFits(field: Field, value: unknown): value is FieldValue {
  if (field.type === "toggle") return typeof value === "boolean";
  if (field.type === "select") return value === null || (typeof value === "string" && field.options.some((o) => o.value === value));
  return typeof value === "string" && length(value) <= field.maxLength;
}

export function decodeSchema(raw: unknown): Schema | null {
  try {
    if (!object(raw) || !keys(raw, ["schemaVersion", "settingsVersion", "module", "page", "title", "nodes"]) ||
        raw.schemaVersion !== 1 || typeof raw.settingsVersion !== "number" || !Number.isSafeInteger(raw.settingsVersion) || raw.settingsVersion < 1 ||
        !validId(raw.module) || !validId(raw.page) || !text(raw.title, 1024)) return null;
    const fields = new Map<string, Field>();
    let count = 0;
    function parseNodes(value: unknown, depth: number): Node[] {
      if (!Array.isArray(value) || depth > 8) return invalid();
      return value.map((node: unknown): Node => {
        if (++count > 400 || !object(node)) return invalid();
        if (node.type === "section") {
          if (!keys(node, ["type", "label", "children"]) || !text(node.label, 1024)) return invalid();
          return { type: "section", label: node.label, children: parseNodes(node.children, depth + 1) };
        }
        if (node.type === "grid") {
          if (!keys(node, ["type", "columns", "children"]) || typeof node.columns !== "number" || !Number.isInteger(node.columns) || node.columns < 1 || node.columns > 3) return invalid();
          return { type: "grid", columns: node.columns, children: parseNodes(node.children, depth + 1) };
        }
        const { type, name, label, description, visibleWhen } = node;
        if (!validName(name) || !text(label, 1024) || fields.has(name) || fields.size >= 200) return invalid();
        const base: FieldBase = { name, label };
        if (Object.hasOwn(node, "description")) {
          if (!text(description, 4096, false)) return invalid();
          base.description = description;
        }
        if (Object.hasOwn(node, "visibleWhen")) {
          if (!object(visibleWhen) || !keys(visibleWhen, ["field", "equals"]) || !validName(visibleWhen.field) ||
              !(typeof visibleWhen.equals === "string" || typeof visibleWhen.equals === "boolean" || visibleWhen.equals === null)) return invalid();
          base.visibleWhen = { field: visibleWhen.field, equals: visibleWhen.equals };
        }
        const common = ["type", "name", "label", "description", "visibleWhen", "default"];
        let field: Field;
        if (type === "toggle") {
          if (!keys(node, common) || typeof node.default !== "boolean") return invalid();
          field = { ...base, type, default: node.default };
        } else if (type === "text" || type === "textarea") {
          if (!keys(node, [...common, "required", "maxLength"]) || typeof node.required !== "boolean" ||
              typeof node.maxLength !== "number" || !Number.isInteger(node.maxLength) || node.maxLength < 1 || node.maxLength > 4096 ||
              typeof node.default !== "string" || length(node.default) > node.maxLength) return invalid();
          field = { ...base, type, required: node.required, maxLength: node.maxLength, default: node.default };
        } else if (type === "select") {
          if (!keys(node, [...common, "required", "options"]) || typeof node.required !== "boolean" ||
              !Array.isArray(node.options) || node.options.length < 1 || node.options.length > 500) return invalid();
          const seen = new Set<string>();
          const options = node.options.map((o: unknown) => {
            if (!object(o) || !keys(o, ["value", "label"]) || !text(o.value, 256) || !text(o.label, 1024) || seen.has(o.value)) return invalid();
            seen.add(o.value);
            return { value: o.value, label: o.label };
          });
          if (node.default !== null && (typeof node.default !== "string" || !seen.has(node.default))) return invalid();
          field = { ...base, type, required: node.required, options, default: node.default };
        } else return invalid();
        fields.set(name, field);
        return field;
      });
    }
    const nodes = parseNodes(raw.nodes, 1);
    for (const field of fields.values()) {
      const seen = new Set<string>();
      let current = field;
      while (current.visibleWhen) {
        if (seen.has(current.name)) return null;
        seen.add(current.name);
        const target = fields.get(current.visibleWhen.field);
        if (!target || !valueFits(target, current.visibleWhen.equals)) return null;
        current = target;
      }
    }
    if (bytes(JSON.stringify(nodes)) > 262144) return null;
    return { schemaVersion: 1, settingsVersion: raw.settingsVersion, module: raw.module, page: raw.page, title: raw.title, nodes };
  } catch { return null; }
}

export function defaults(nodes: Node[]): Map<string, FieldValue> {
  const values = new Map<string, FieldValue>();
  function visit(items: Node[]) {
    for (const node of items) {
      if (node.type === "section" || node.type === "grid") visit(node.children);
      else values.set(node.name, node.default);
    }
  }
  visit(nodes);
  return values;
}

export function visible(field: Field, values: ReadonlyMap<string, FieldValue>): boolean {
  return !field.visibleWhen || values.get(field.visibleWhen.field) === field.visibleWhen.equals;
}

export function fieldError(field: Field, value: FieldValue): "required" | "length" | null {
  if (field.type === "toggle") return null;
  if (field.required && (value === null || (typeof value === "string" && blank(value)))) return "required";
  if ((field.type === "text" || field.type === "textarea") && typeof value === "string" && length(value) > field.maxLength) return "length";
  return null;
}


export function fields(nodes: Node[]): Map<string, Field> {
  const result = new Map<string, Field>();
  function visit(items: Node[]) {
    for (const node of items) {
      if (node.type === "section" || node.type === "grid") visit(node.children);
      else result.set(node.name, node);
    }
  }
  visit(nodes);
  return result;
}

/** Resolve controllers first; hidden values come from the last canonical server document. */
export function project(nodes: Node[], draft: ReadonlyMap<string, FieldValue>, baseline: ReadonlyMap<string, FieldValue>) {
  const definitions = fields(nodes);
  const values = new Map<string, FieldValue>();
  const active = new Map<string, FieldValue>();
  function resolve(name: string) {
    if (values.has(name)) return;
    const field = definitions.get(name);
    if (!field) throw new Error("invalid_condition");
    if (field.visibleWhen) resolve(field.visibleWhen.field);
    const isVisible = visible(field, values);
    const value = (isVisible ? draft : baseline).get(name) ?? null;
    values.set(name, value);
    if (isVisible) active.set(name, value);
  }
  for (const name of definitions.keys()) resolve(name);
  return { values, active };
}
