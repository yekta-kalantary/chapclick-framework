import { decodeSchema, type Schema } from "./schema";

export const messageKeys = [
  "status", "description", "module", "page", "openDialog", "dialogTitle",
  "dialogDescription", "close", "error", "preview", "reset", "required", "length", "choose",
] as const;
type MessageKey = (typeof messageKeys)[number];

export interface Bootstrap {
  version: 1;
  schema: Schema;
  module: string;
  page: string;
  title: string;
  locale: string;
  dir: "ltr" | "rtl";
  messages: Record<MessageKey, string>;
}

function object(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

export function decodeBootstrap(raw: string): Bootstrap | null {
  if (raw.length > 2_097_152) return null;
  let value: unknown;
  try { value = JSON.parse(raw); } catch { return null; }
  if (!object(value) || value.version !== 1) return null;
  const { module, page, title, locale, dir, messages } = value;
  const validId = (id: unknown): id is string =>
    typeof id === "string" && /^[a-z][a-z0-9-]{0,47}$/.test(id);
  if (!validId(module) || !validId(page) ||
      typeof title !== "string" || !title.trim() || title.length > 1024 ||
      typeof locale !== "string" || !/^[a-zA-Z0-9_@.-]{1,64}$/.test(locale) ||
      (dir !== "ltr" && dir !== "rtl") || !object(messages)) return null;

  const schema = decodeSchema(value.schema);
  if (!schema || schema.module !== module || schema.page !== page || schema.title !== title) return null;
  const normalized = {} as Record<MessageKey, string>;
  for (const key of messageKeys) {
    const message = messages[key];
    if (typeof message !== "string" || !message.trim() || message.length > 4096) return null;
    normalized[key] = message;
  }
  return { version: 1, schema, module, page, title, locale, dir, messages: normalized };
}
