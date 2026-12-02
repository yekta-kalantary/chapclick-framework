import type { Bootstrap } from "@/contracts/bootstrap";
import { decodeSchema, fields, valueFits, type Schema, type FieldValue } from "@/contracts/schema";

function object(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

export class SettingsError extends Error {
  constructor(public readonly status: number, public readonly code: string, message: string,
    public readonly fields: Map<string, string> = new Map()) {
    super(message);
  }
}

export function decodeValues(schema: Schema, raw: unknown): Map<string, FieldValue> | null {
  if (!object(raw)) return null;
  const definitions = fields(schema.nodes);
  if (Object.keys(raw).length !== definitions.size) return null;
  const values = new Map<string, FieldValue>();
  for (const [name, field] of definitions) {
    if (!Object.hasOwn(raw, name) || !valueFits(field, raw[name])) return null;
    values.set(name, raw[name]);
  }
  return values;
}

function readError(status: number, raw: unknown, config: Bootstrap): SettingsError {
  if (!object(raw)) return new SettingsError(status, "invalid_response", config.messages.failed);
  const code = typeof raw.code === "string" ? raw.code : "invalid_response";
  const message = typeof raw.message === "string" && raw.message.length <= 4096 ? raw.message : config.messages.failed;
  const errors = new Map<string, string>();
  if (status === 422 && object(raw.data) && object(raw.data.fields)) {
    for (const name of fields(config.schema.nodes).keys()) {
      const items = raw.data.fields[name];
      if (!Array.isArray(items)) continue;
      const item: unknown = items[0];
      if (object(item) && typeof item.message === "string" && item.message.length <= 4096) errors.set(name, item.message);
    }
  }
  return new SettingsError(status, code, message, errors);
}

export async function settingsRequest(config: Bootstrap, method: "GET" | "PUT", signal: AbortSignal,
  values?: ReadonlyMap<string, FieldValue>): Promise<{ schema: Schema; values: Map<string, FieldValue> }> {
  const url = new URL(config.endpoint);
  if (url.origin !== window.location.origin || url.username || url.password || url.hash) {
    throw new SettingsError(0, "unsafe_endpoint", config.messages.failed);
  }
  url.searchParams.set("_locale", "user");
  const headers: Record<string, string> = { "Accept": "application/json", "X-WP-Nonce": config.nonce };
  const init: RequestInit = { method, headers, credentials: "same-origin", cache: "no-store", redirect: "error", signal };
  if (method === "PUT") {
    headers["Content-Type"] = "application/json";
    init.body = JSON.stringify({ schemaVersion: 1, settingsVersion: config.schema.settingsVersion, values: Object.fromEntries(values ?? []) });
  }
  // No automatic retries: a failed PUT response does not imply the server did not commit.
  const response = await fetch(url, init);
  const raw: unknown = await response.json();
  if (!response.ok) throw readError(response.status, raw, config);
  if (!object(raw) || raw.schemaVersion !== 1 || raw.settingsVersion !== config.schema.settingsVersion) {
    throw new SettingsError(409, "schema_mismatch", config.messages.reload);
  }
  const schema = method === "GET" ? decodeSchema(raw.schema) : config.schema;
  if (!schema || schema.module !== config.module || schema.page !== config.page ||
      schema.settingsVersion !== config.schema.settingsVersion) {
    throw new SettingsError(409, "schema_mismatch", config.messages.reload);
  }
  const decoded = decodeValues(schema, raw.values);
  if (!decoded) throw new SettingsError(0, "invalid_response", config.messages.failed);
  return { schema, values: decoded };
}
