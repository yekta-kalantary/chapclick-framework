import { decodeSchema, type Schema } from "./schema";

export const messageKeys = [
  "status", "description", "module", "page", "openDialog", "dialogTitle",
  "dialogDescription", "close", "error", "preview", "reset", "required", "length", "invalidValue", "choose", "save", "saving", "saved", "loading", "reload", "failed", "selectMedia", "removeMedia", "moveEarlier", "moveLater", "mediaUnavailable", "mediaReference",
] as const;
type MessageKey = (typeof messageKeys)[number];

export interface Bootstrap {
  version: 1;
  mediaAvailable: boolean;
  schema: Schema;
  endpoint: string;
  nonce: string;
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
  if (!object(value) || value.version !== 1 || typeof value.mediaAvailable !== "boolean") return null;
  const { module, page, title, locale, dir, messages, endpoint, nonce } = value;
  const validId = (id: unknown): id is string =>
    typeof id === "string" && /^[a-z][a-z0-9-]{0,47}$/.test(id);
  if (!validId(module) || !validId(page) ||
      typeof title !== "string" || !title.trim() || title.length > 1024 ||
      typeof locale !== "string" || !/^[a-zA-Z0-9_@.-]{1,64}$/.test(locale) ||
      (dir !== "ltr" && dir !== "rtl") || !object(messages)) return null;

  if (typeof endpoint !== "string" || endpoint.length > 4096 ||
      typeof nonce !== "string" || !/^[a-zA-Z0-9]{1,128}$/.test(nonce)) return null;
  try {
    const url = new URL(endpoint);
    if (!["http:", "https:"].includes(url.protocol) || url.username || url.password || url.hash) return null;
  } catch { return null; }
  const schema = decodeSchema(value.schema);
  if (!schema || schema.module !== module || schema.page !== page || schema.title !== title) return null;
  const normalized = {} as Record<MessageKey, string>;
  for (const key of messageKeys) {
    const message = messages[key];
    if (typeof message !== "string" || !message.trim() || message.length > 4096) return null;
    normalized[key] = message;
  }
  return { version: 1, mediaAvailable: value.mediaAvailable, schema, module, page, title, locale, dir, endpoint, nonce, messages: normalized };
}
