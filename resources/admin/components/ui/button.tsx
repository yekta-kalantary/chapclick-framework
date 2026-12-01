// Adapted from shadcn/ui (MIT); see third-party/shadcn/LICENSE.md.
import type { ComponentProps } from "react";
import { cva, type VariantProps } from "class-variance-authority";
import { Slot } from "@radix-ui/react-slot";
import { cn } from "@/lib/utils";

const buttonVariants = cva(
  "cc-button cc:inline-flex cc:items-center cc:justify-center cc:gap-2 cc:rounded-md cc:text-sm cc:font-medium",
  {
    variants: {
      variant: { default: "cc-button-primary", outline: "cc-button-outline", ghost: "cc-button-ghost" },
      size: { default: "cc:h-9 cc:px-4", sm: "cc:h-8 cc:px-3", lg: "cc:h-10 cc:px-6" },
    },
    defaultVariants: { variant: "default", size: "default" },
  },
);

export function Button({
  className, variant = "default", size = "default", asChild = false, ...props
}: ComponentProps<"button"> & VariantProps<typeof buttonVariants> & { asChild?: boolean }) {
  const Comp = asChild ? Slot : "button";
  return (
    <Comp
      data-slot="button"
      data-variant={variant}
      data-size={size}
      className={cn(buttonVariants({ variant, size, className }))}
      {...(!asChild ? { type: "button" as const } : {})}
      {...props}
    />
  );
}
