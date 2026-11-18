import * as React from "react"

import { cn } from "@/lib/utils"

/** Fields stay white with charcoal text on every tone; 16px text prevents iOS zoom. */
const fieldClasses =
  "w-full min-w-0 rounded-sm border border-charcoal-500 bg-white px-3.5 text-base text-charcoal-900 transition-[border-color,box-shadow] placeholder:text-charcoal-500 hover:border-charcoal-800 focus-visible:border-emerald-800 disabled:cursor-not-allowed disabled:bg-charcoal-100 disabled:opacity-70 aria-invalid:border-danger aria-invalid:border-2"

function Input({ className, type, ...props }: React.ComponentProps<"input">) {
  return (
    <input
      type={type}
      data-slot="input"
      className={cn(
        fieldClasses,
        "h-12 file:mr-3 file:border-0 file:bg-transparent file:text-sm file:font-semibold",
        className
      )}
      {...props}
    />
  )
}

export { Input, fieldClasses }
