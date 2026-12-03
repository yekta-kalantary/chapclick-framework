export type FormatType = "color" | "date" | "time";
export function formatValid(type: FormatType, value: unknown): value is string {
  if (typeof value !== "string") return false;
  if (type === "color") return /^#[0-9A-F]{6}$/.test(value) && value.length === 7;
  if (type === "time") return /^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/.test(value) && value.length === 5;
  if (value.length !== 10 || !/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(value)) return false;
  const year = Number(value.slice(0, 4)), month = Number(value.slice(5, 7)), day = Number(value.slice(8, 10));
  if (year < 1 || month < 1 || month > 12 || day < 1) return false;
  const leap = year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0);
  return day <= (month === 2 ? (leap ? 29 : 28) : [4, 6, 9, 11].includes(month) ? 30 : 31);
}
export function formattedFits(field: { type: FormatType; min?: string | null; max?: string | null }, value: unknown): value is string {
  return value === "" || (formatValid(field.type, value) &&
    (field.min == null || value >= field.min) && (field.max == null || value <= field.max));
}
export function selectionFits(field: { options: { value: string }[]; minItems: number; maxItems: number }, value: unknown): value is string[] {
  if (!Array.isArray(value) || value.length > field.maxItems ||
      (value.length > 0 && value.length < field.minItems) || !value.every((item: unknown) => typeof item === "string")) return false;
  const ordered = field.options.filter(o => value.includes(o.value)).map(o => o.value);
  return ordered.length === value.length && ordered.every((item, index) => item === value[index]);
}
