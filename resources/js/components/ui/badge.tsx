import { Slot } from "@radix-ui/react-slot"
import { cva, type VariantProps } from "class-variance-authority"
import * as React from "react"

import { cn } from "@/lib/utils"

/**
 * Tinted badges keep fixed colours (all ≥ 4.5:1) so they read the same on any tone.
 * Project-type labels use `outline` or `gold` with text supplied by the server.
 */
const badgeVariants = cva(
  "inline-flex w-fit shrink-0 items-center gap-1.5 whitespace-nowrap rounded-none border px-2 py-0.5 text-xs font-semibold uppercase tracking-[0.08em] [&>svg]:pointer-events-none [&>svg]:size-3.5",
  {
    variants: {
      variant: {
        neutral: "border-transparent bg-charcoal-100 text-charcoal-800",
        emerald: "border-transparent bg-emerald-50 text-emerald-800",
        gold: "border-transparent bg-gold-100 text-gold-800",
        outline: "border-current bg-transparent text-foreground",
        success: "border-transparent bg-success-tint text-success",
        warning: "border-transparent bg-warning-tint text-warning",
        danger: "border-transparent bg-danger-tint text-danger",
        /** @deprecated starter-kit aliases */
        default: "border-transparent bg-emerald-50 text-emerald-800",
        secondary: "border-transparent bg-charcoal-100 text-charcoal-800",
        destructive: "border-transparent bg-danger-tint text-danger",
      },
    },
    defaultVariants: {
      variant: "neutral",
    },
  }
)

function Badge({
  className,
  variant,
  asChild = false,
  ...props
}: React.ComponentProps<"span"> &
  VariantProps<typeof badgeVariants> & { asChild?: boolean }) {
  const Comp = asChild ? Slot : "span"

  return (
    <Comp
      data-slot="badge"
      className={cn(badgeVariants({ variant }), className)}
      {...props}
    />
  )
}

export { Badge, badgeVariants }
