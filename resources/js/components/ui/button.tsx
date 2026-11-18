import { Slot } from "@radix-ui/react-slot"
import { cva, type VariantProps } from "class-variance-authority"
import * as React from "react"

import { cn } from "@/lib/utils"

/**
 * Colours come from the surrounding section tone, so the same variant works on
 * light and dark sections. Focus uses the global :focus-visible outline.
 *
 * - primary: gold, charcoal-950 text (5.54:1). The main "Get a Free Quote" action.
 * - secondary: emerald with white text on light tones; white with emerald text on dark tones.
 * - outline / ghost / link: lower-emphasis actions.
 */
const buttonVariants = cva(
  "inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-sm font-semibold transition-[background-color,border-color,color,box-shadow,transform] duration-150 ease-[var(--ease-site)] disabled:pointer-events-none disabled:opacity-50 aria-invalid:border-destructive [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-5",
  {
    variants: {
      variant: {
        primary:
          "bg-primary text-primary-foreground hover:bg-primary-hover hover:shadow-[0_6px_16px_-8px_rgb(21_22_24/0.45)] active:translate-y-px",
        secondary:
          "bg-secondary text-secondary-foreground hover:bg-secondary-hover active:translate-y-px",
        outline:
          "border-2 border-current bg-transparent text-heading hover:bg-accent hover:text-accent-foreground",
        ghost: "text-foreground hover:bg-accent hover:text-accent-foreground",
        link: "h-auto px-0 text-link underline decoration-1 underline-offset-4 hover:decoration-2",
        destructive: "bg-destructive text-destructive-foreground hover:bg-destructive/90",
        /** @deprecated starter-kit alias; renders as secondary */
        default: "bg-secondary text-secondary-foreground hover:bg-secondary-hover",
      },
      size: {
        sm: "min-h-11 px-4 text-sm",
        md: "min-h-11 px-5 text-base",
        lg: "min-h-12 px-6 text-base",
        xl: "min-h-14 px-8 text-lg",
        icon: "size-11",
        /** @deprecated starter-kit alias for md */
        default: "min-h-11 px-5 text-base",
      },
    },
    compoundVariants: [{ variant: "link", className: "min-h-0 px-0" }],
    defaultVariants: {
      variant: "primary",
      size: "md",
    },
  }
)

function Button({
  className,
  variant,
  size,
  asChild = false,
  ...props
}: React.ComponentProps<"button"> &
  VariantProps<typeof buttonVariants> & {
    asChild?: boolean
  }) {
  const Comp = asChild ? Slot : "button"

  return (
    <Comp
      data-slot="button"
      className={cn(buttonVariants({ variant, size, className }))}
      {...props}
    />
  )
}

export { Button, buttonVariants }
