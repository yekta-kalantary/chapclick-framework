import { clsx, type ClassValue } from "clsx";

// Local components use a controlled set of variants. No implicit class merging.
export function cn(...inputs: ClassValue[]) {
  return clsx(inputs);
}
