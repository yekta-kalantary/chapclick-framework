export const imageMimes = ["image/jpeg", "image/png", "image/gif", "image/webp", "image/avif"] as const;
export const fileMimes = [...imageMimes, "application/pdf", "text/plain", "audio/mpeg", "audio/ogg", "video/mp4", "video/webm"] as const;
export type MediaType = "image" | "file" | "gallery";
export function isMediaType(type: unknown): type is MediaType {
  return type === "image" || type === "file" || type === "gallery";
}
export function attachmentId(value: unknown): value is number {
  return typeof value === "number" && Number.isInteger(value) && value >= 1 && value <= 2147483647;
}
export function attachmentIds(value: unknown): value is number[] {
  return Array.isArray(value) && value.length <= 100 && value.every(attachmentId) && new Set(value).size === value.length;
}
export function mimeTypes(type: MediaType, value: unknown): value is string[] {
  const allowed: readonly string[] = type === "file" ? fileMimes : imageMimes;
  return Array.isArray(value) && value.length > 0 && value.length <= allowed.length &&
    value.every((mime: unknown) => typeof mime === "string" && allowed.includes(mime)) && new Set(value).size === value.length;
}
export function galleryFits(field: {minItems: number; maxItems: number}, value: unknown): value is number[] {
  return attachmentIds(value) && value.length <= field.maxItems && (value.length === 0 || value.length >= field.minItems);
}
