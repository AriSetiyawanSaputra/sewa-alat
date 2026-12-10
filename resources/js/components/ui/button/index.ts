import type { VariantProps } from"class-variance-authority"
import { cva } from"class-variance-authority"

export { default as Button } from"./Button.vue"

export const buttonVariants = cva(
 "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-all duration-150 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0 outline-none focus-visible:border-blue-500 focus-visible:ring-blue-500/25 focus-visible:ring-2 aria-invalid:ring-rose-500/20 aria-invalid:border-rose-500",
  {
    variants: {
      variant: {
        default:
         "bg-blue-600 text-white shadow-2xs hover:bg-blue-700 active:bg-blue-800",
        destructive:
         "bg-rose-600 text-white shadow-2xs hover:bg-rose-700 focus-visible:ring-rose-500/25",
        outline:
         "border border-slate-300 bg-white text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900",
        secondary:
         "bg-slate-100 text-slate-800 hover:bg-slate-200/80",
        ghost:
         "text-slate-700 hover:bg-blue-50 hover:text-blue-700",
        link:"text-blue-600 underline-offset-4 hover:text-blue-700 hover:underline",
      },
      size: {
       "default":"h-9 px-4 py-2 has-[>svg]:px-3",
       "sm":"h-8 rounded-md gap-1.5 px-3 has-[>svg]:px-2.5",
       "lg":"h-10 rounded-md px-6 has-[>svg]:px-4",
       "icon":"size-9",
       "icon-sm":"size-8",
       "icon-lg":"size-10",
      },
    },
    defaultVariants: {
      variant:"default",
      size:"default",
    },
  },
)
export type ButtonVariants = VariantProps<typeof buttonVariants>
