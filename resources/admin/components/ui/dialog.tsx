// Adapted from shadcn/ui (MIT); see third-party/shadcn/LICENSE.md.
import type { ComponentProps } from "react";
import * as DialogPrimitive from "@radix-ui/react-dialog";
import { cn } from "@/lib/utils";

export const Dialog = DialogPrimitive.Root;
export const DialogTrigger = DialogPrimitive.Trigger;
export const DialogClose = DialogPrimitive.Close;

export function DialogContent({
  container, children, className, ...props
}: ComponentProps<typeof DialogPrimitive.Content> & { container: HTMLElement }) {
  return (
    <DialogPrimitive.Portal container={container}>
      <DialogPrimitive.Overlay data-slot="dialog-overlay" className="cc-dialog-overlay" />
      <DialogPrimitive.Content
        data-slot="dialog-content"
        className={cn("cc-dialog-content cc:grid cc:gap-4 cc:rounded-xl cc:p-6", className)}
        {...props}
      >
        {children}
      </DialogPrimitive.Content>
    </DialogPrimitive.Portal>
  );
}

export function DialogTitle({ className, ...props }: ComponentProps<typeof DialogPrimitive.Title>) {
  return <DialogPrimitive.Title data-slot="dialog-title" className={cn("cc-card-title cc:font-semibold", className)} {...props} />;
}
export function DialogDescription({ className, ...props }: ComponentProps<typeof DialogPrimitive.Description>) {
  return <DialogPrimitive.Description data-slot="dialog-description" className={cn("cc-muted cc:text-sm", className)} {...props} />;
}
