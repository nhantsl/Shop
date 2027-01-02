<script setup lang="ts">
import { CircleAlert, CircleCheck, Info } from '@lucide/vue'

withDefaults(defineProps<{ tone?: 'error' | 'info' | 'success' }>(), { tone: 'error' })

const styles = {
  error: { box: 'bg-red-50 text-red-900 dark:bg-red-500/15 dark:text-red-200', icon: CircleAlert },
  info: { box: 'bg-sky-50 text-sky-900 dark:bg-sky-500/15 dark:text-sky-200', icon: Info },
  success: {
    box: 'bg-green-50 text-green-900 dark:bg-green-500/15 dark:text-green-200',
    icon: CircleCheck,
  },
} as const
</script>

<template>
  <div
    :role="tone === 'error' ? 'alert' : 'status'"
    class="flex gap-3 rounded-lg p-3 text-sm"
    :class="styles[tone].box"
  >
    <component :is="styles[tone].icon" class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
    <div><slot /></div>
  </div>
</template>
