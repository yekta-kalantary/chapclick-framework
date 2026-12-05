import { scaled, numberFits, formatFits } from "./scalar-rules";

import { formattedFits, formatValid, selectionFits } from "./extended-rules";

export type ScalarValue = string | boolean | number | null;
import { attachmentId, galleryFits, isMediaType, mimeTypes } from "./media-rules";

export type FieldValue = ScalarValue | string[] | number[];
export interface Condition { field: string; equals: ScalarValue }
interface FieldBase { name: string; label: string; description?: string; visibleWhen?: Condition }
export type Field =
  | (FieldBase & { type: "text" | "textarea" | "email" | "url"; required: boolean; maxLength: number; default: string })
  | (FieldBase & { type: "toggle"; default: boolean })
  | (FieldBase & { type: "checkbox"; required: boolean; default: boolean })
  | (FieldBase & { type: "number"; required: boolean; min: number | null; max: number | null; step: number | null; default: number | null })
  | (FieldBase & { type: "image" | "file"; required: boolean; mimeTypes: string[]; default: null })
  | (FieldBase & { type: "gallery"; required: boolean; mimeTypes: string[]; minItems: number; maxItems: number; default: number[] })
  | (FieldBase & { type: "slider"; required: boolean; min: number; max: number; step: number; default: number })
  | (FieldBase & { type: "multiselect"; required: boolean; options: { value: string; label: string }[]; minItems: number; maxItems: number; default: string[] })
  | (FieldBase & { type: "color"; required: boolean; palette: string[]; default: string })
  | (FieldBase & { type: "date" | "time"; required: boolean; min: string | null; max: string | null; default: string })
  | (FieldBase & { type: "select" | "radio"; required: boolean; options: { value: string; label: string }[]; default: string | null });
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
  if (field.type === "toggle" || field.type === "checkbox") return typeof value === "boolean";
  if (field.type === "number") return value === null || numberFits(field, value);
  if (field.type === "slider") return numberFits(field, value);
  if (field.type === "multiselect") return selectionFits(field, value);
  if (field.type === "image" || field.type === "file") return value === null || attachmentId(value);
  if (field.type === "gallery") return galleryFits(field, value);
  if (field.type === "color" || field.type === "date" || field.type === "time") return formattedFits(field, value);
  if (field.type === "select" || field.type === "radio") return value === null || (typeof value === "string" && field.options.some((o) => o.value === value));
  return "maxLength" in field && typeof value === "string" && length(value) <= field.maxLength &&
    ((field.type !== "email" && field.type !== "url") || formatFits(field.type, value));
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
              !(typeof visibleWhen.equals === "string" || typeof visibleWhen.equals === "boolean" || (typeof visibleWhen.equals === "number" && scaled(visibleWhen.equals) !== null) || visibleWhen.equals === null)) return invalid();
          base.visibleWhen = { field: visibleWhen.field, equals: visibleWhen.equals };
        }
        const common = ["type", "name", "label", "description", "visibleWhen", "default"];
        let field: Field;
        if (type === "toggle") {
          if (!keys(node, common) || typeof node.default !== "boolean") return invalid();
          field = { ...base, type, default: node.default };
        } else if (type === "checkbox") {
          if (!keys(node, [...common, "required"]) || typeof node.default !== "boolean" || typeof node.required !== "boolean") return invalid();
          field = { ...base, type, required: node.required, default: node.default };
        } else if (type === "number" || type === "slider") {
          if (!keys(node, [...common, "required", "min", "max", "step"]) || typeof node.required !== "boolean") return invalid();
          const { min, max, step } = node;
          const constraint = (v: unknown): v is number | null => v === null || (typeof v === "number" && scaled(v) !== null);
          if (!constraint(min) || !constraint(max) || !constraint(step) || (step !== null && step <= 0) ||
              (min !== null && max !== null && min > max) ||
              (node.default !== null && (typeof node.default !== "number" || !numberFits({ min, max, step }, node.default)))) return invalid();
          if (type === "slider") {
            if (min === null || max === null || step === null || min >= max || !numberFits({min,max,step}, max) || typeof node.default !== "number") return invalid();
            field = { ...base, type, required: node.required, min, max, step, default: node.default };
          } else field = { ...base, type, required: node.required, min, max, step, default: node.default };
        } else if (isMediaType(type)) {
          if (!keys(node, [...common, "required", "mimeTypes", ...(type === "gallery" ? ["minItems","maxItems"] : [])]) ||
              typeof node.required !== "boolean" || !mimeTypes(type, node.mimeTypes)) return invalid();
          if (type === "gallery") {
            const {minItems,maxItems} = node;
            if (typeof minItems !== "number" || typeof maxItems !== "number" || !Number.isInteger(minItems) || !Number.isInteger(maxItems) ||
                minItems < 0 || maxItems < 1 || minItems > maxItems || maxItems > 100 || (minItems > 0 && !node.required) ||
                !Array.isArray(node.default) || node.default.length !== 0) return invalid();
            field = {...base,type,required:node.required,mimeTypes:node.mimeTypes,minItems,maxItems,default:[]};
          } else {
            if (node.default !== null) return invalid();
            field = {...base,type,required:node.required,mimeTypes:node.mimeTypes,default:null};
          }
        } else if (type === "color") {
          if (!keys(node, [...common, "required", "palette"]) || typeof node.required !== "boolean" ||
              !Array.isArray(node.palette) || node.palette.length > 32 || !node.palette.every((v: unknown) => formatValid("color", v)) ||
              new Set(node.palette).size !== node.palette.length || !formattedFits({type}, node.default)) return invalid();
          field = { ...base, type, required: node.required, palette: node.palette, default: node.default };
        } else if (type === "date" || type === "time") {
          const { min, max } = node;
          if (!keys(node, [...common, "required", "min", "max"]) || typeof node.required !== "boolean" ||
              !(min === null || formatValid(type, min)) || !(max === null || formatValid(type, max)) ||
              (min !== null && max !== null && min > max) || !formattedFits({type,min,max}, node.default)) return invalid();
          field = { ...base, type, required: node.required, min, max, default: node.default };
        } else if (type === "text" || type === "textarea" || type === "email" || type === "url") {
          if (!keys(node, [...common, "required", "maxLength"]) || typeof node.required !== "boolean" ||
              typeof node.maxLength !== "number" || !Number.isInteger(node.maxLength) || node.maxLength < 1 || node.maxLength > 4096 ||
              typeof node.default !== "string" || length(node.default) > node.maxLength ||
              ((type === "email" || type === "url") && !formatFits(type, node.default))) return invalid();
          field = { ...base, type, required: node.required, maxLength: node.maxLength, default: node.default };
        } else if (type === "select" || type === "radio" || type === "multiselect") {
          if (!keys(node, [...common, "required", "options", ...(type === "multiselect" ? ["minItems", "maxItems"] : [])]) || typeof node.required !== "boolean" ||
              !Array.isArray(node.options) || node.options.length < 1 || node.options.length > 500) return invalid();
          const seen = new Set<string>();
          const options = node.options.map((o: unknown) => {
            if (!object(o) || !keys(o, ["value", "label"]) || !text(o.value, 256) || !text(o.label, 1024) || seen.has(o.value)) return invalid();
            seen.add(o.value);
            return { value: o.value, label: o.label };
          });
          if (type === "multiselect") {
            const { minItems, maxItems } = node;
            if (typeof minItems !== "number" || typeof maxItems !== "number" || !Number.isInteger(minItems) || !Number.isInteger(maxItems) ||
                minItems < 0 || maxItems < 1 || minItems > maxItems || maxItems > options.length || (minItems > 0 && !node.required) ||
                !selectionFits({options,minItems,maxItems}, node.default)) return invalid();
            field = { ...base, type, required: node.required, options, minItems, maxItems, default: node.default };
          } else {
            if (node.default !== null && (typeof node.default !== "string" || !seen.has(node.default))) return invalid();
            field = { ...base, type, required: node.required, options, default: node.default };
          }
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
        if (!target || (target.type === "multiselect" || isMediaType(target.type)) || !valueFits(target, current.visibleWhen.equals)) return null;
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

export function fieldError(field: Field, value: FieldValue): "required" | "length" | "invalidValue" | null {
  if (field.type === "toggle") return typeof value === "boolean" ? null : "invalidValue";
  if (field.required && (value === null || (field.type === "checkbox" && value === false) || ((field.type === "multiselect" || field.type === "gallery") && Array.isArray(value) && value.length === 0) || (typeof value === "string" && blank(value)))) return "required";
  if ("maxLength" in field && typeof value === "string" && length(value) > field.maxLength) return "length";
  return valueFits(field, value) ? null : "invalidValue";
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
