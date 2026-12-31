<script setup lang="ts">
withDefaults(
  defineProps<{ tone?: 'neutral' | 'primary' | 'success' | 'warning' | 'danger' | 'info' }>(),
  { tone: 'neutral' },
)

const tones = {
  neutral: 'bg-subtle text-fg',
  primary: 'bg-primary-soft text-on-primary-soft',
  success: 'bg-green-100 text-green-900 dark:bg-green-500/15 dark:text-green-300',
  warning: 'bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-300',
  danger: 'bg-red-100 text-red-900 dark:bg-red-500/15 dark:text-red-300',
  info: 'bg-sky-100 text-sky-900 dark:bg-sky-500/15 dark:text-sky-300',
} as const
</script>

<template>
  <span
    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
    :class="tones[tone]"
  >
    <slot />
  </span>
</template>
