import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

export function Input({ className, ...props }: ComponentProps<"input">) {
  return <input data-slot="input" className={cn("cc-form-input", className)} {...props} />;
}
export function Textarea({ className, ...props }: ComponentProps<"textarea">) {
  return <textarea data-slot="textarea" className={cn("cc-form-input cc-form-textarea", className)} {...props} />;
}
export function Select({ className, ...props }: ComponentProps<"select">) {
  return <select data-slot="select" className={cn("cc-form-input", className)} {...props} />;
}
export function Switch(props: Omit<ComponentProps<"input">, "type" | "role">) {
  return <input {...props} data-slot="switch" type="checkbox" role="switch" className="cc-form-switch" />;
}
