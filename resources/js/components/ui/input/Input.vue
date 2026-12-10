<script setup lang="ts">
import type { HTMLAttributes } from"vue"
import { useVModel } from"@vueuse/core"
import { cn } from"@/lib/utils"

const props = defineProps<{
  defaultValue?: string | number
  modelValue?: string | number
  class?: HTMLAttributes["class"]
}>()

const emits = defineEmits<{
  (e:"update:modelValue", payload: string | number): void
}>()

const modelValue = useVModel(props,"modelValue", emits, {
  passive: true,
  defaultValue: props.defaultValue,
})
</script>

<template>
  <input
    v-model="modelValue"
    data-slot="input"
    :class="cn(
     'file:text-slate-900 placeholder:text-slate-400 selection:bg-blue-600 selection:text-white border-slate-300 h-9 w-full min-w-0 rounded-md border bg-white px-3 py-1 text-base text-slate-900 shadow-2xs transition-[color,box-shadow,border-color] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium disabled:pointer-events-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:opacity-60 md:text-sm',
     'focus-visible:border-blue-500 focus-visible:ring-blue-500/20 focus-visible:ring-2',
     'aria-invalid:ring-rose-500/20 aria-invalid:border-rose-500',
      props.class,
    )"
  >
</template>
