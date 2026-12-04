import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

export function Input({ className, ...props }: ComponentProps<"input">) {
  return <input data-slot="input" className={cn("cc-form-input", className)} {...props} />;
}
export function Textarea({ className, ...props }: ComponentProps<"textarea">) {
  return <textarea data-slot="textarea" className={cn("cc-form-input cc-form-textarea", className)} {...props} />;
}
export function Select({ className, ...props }: ComponentProps<"select">) {
  return <div className="cc-select-wrap">
    <select data-slot="select" className={cn("cc-form-input cc-form-select", className)} {...props} />
    <svg className="cc-select-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
  </div>;
}
export function Checkbox({ className, ...props }: Omit<ComponentProps<"input">, "type">) {
  return <input {...props} data-slot="checkbox" type="checkbox" className={cn("cc-form-checkbox", className)} />;
}
export function Radio({ className, ...props }: Omit<ComponentProps<"input">, "type">) {
  return <input {...props} data-slot="radio" type="radio" className={cn("cc-form-radio", className)} />;
}
export function Switch(props: Omit<ComponentProps<"input">, "type" | "role">) {
  return <input {...props} data-slot="switch" type="checkbox" role="switch" className="cc-form-switch" />;
}
