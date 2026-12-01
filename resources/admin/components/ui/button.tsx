// Adapted from shadcn/ui (MIT); see third-party/shadcn/LICENSE.md.
import type { ComponentProps } from "react";
import { Slot } from "@radix-ui/react-slot";
import { cn } from "@/lib/utils";

const variants = {
  default: "cc-button-primary",
  outline: "cc-button-outline",
  ghost: "cc-button-ghost",
} as const;
const sizes = {
  default: "cc:h-9 cc:px-4",
  sm: "cc:h-8 cc:px-3",
  lg: "cc:h-10 cc:px-6",
} as const;

export function Button({
  className, variant = "default", size = "default", asChild = false, ...props
}: ComponentProps<"button"> & {
  variant?: keyof typeof variants;
  size?: keyof typeof sizes;
  asChild?: boolean;
}) {
  const Comp = asChild ? Slot : "button";
  return (
    <Comp
      data-slot="button"
      data-variant={variant}
      data-size={size}
      className={cn(
        "cc-button cc:inline-flex cc:items-center cc:justify-center cc:gap-2 cc:rounded-md cc:text-sm cc:font-medium",
        variants[variant], sizes[size], className,
      )}
      {...(!asChild ? { type: "button" as const } : {})}
      {...props}
    />
  );
}
