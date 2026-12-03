// Mirror the PHP ScalarRules contract; the server remains authoritative.
const scale = 1_000_000;
const limit = 1_000_000_000;
const label = "[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?";
const domain = label + "(?:\\." + label + ")*";
const atom = "[a-z0-9!#$%&'*+/=?^_\\x60{|}~-]+";
const email = new RegExp("^(" + atom + "(?:\\." + atom + ")*)@(" + domain + ")$", "i");
const url = new RegExp("^https?://(" + domain + ")(?::([0-9]{1,5}))?(?:[/?#][a-z0-9._~:/?#\\[\\]@!$&()*+,;=%-]*)?$", "i");

export function scaled(value: unknown): number | null {
  if (typeof value !== "number" || !Number.isFinite(value) || Math.abs(value) > limit) return null;
  const result = Math.round(value * scale);
  return result / scale === value ? result : null;
}

export function numberFits(field: { min: number | null; max: number | null; step: number | null }, value: unknown): boolean {
  const v = scaled(value), min = scaled(field.min), max = scaled(field.max), step = scaled(field.step);
  return v !== null && (min === null || v >= min) && (max === null || v <= max) &&
    (step === null || (step > 0 && (v - (min ?? 0)) % step === 0));
}

export function formatFits(type: "email" | "url", value: string): boolean {
  if (value === "") return true;
  if (/[^\x21-\x7e]/.test(value)) return false;
  const match = (type === "email" ? email : url).exec(value);
  if (!match || match[1] === undefined) return false;
  if (type === "email") return match[2] !== undefined && value.length <= 254 && match[1].length <= 64 && match[2].length <= 253 && match[2].includes(".");
  return match[1].length <= 253 && (match[2] === undefined || (Number(match[2]) >= 1 && Number(match[2]) <= 65535)) &&
    !/%(?![0-9a-f]{2})/i.test(value);
}
