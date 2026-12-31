<script setup lang="ts">
import type { Component } from 'vue'

defineProps<{ title: string; description?: string; icon?: Component }>()
</script>

<template>
  <div class="flex flex-col items-center rounded-xl bg-surface px-6 py-12 text-center shadow-sm">
    <span
      v-if="icon"
      class="flex size-14 items-center justify-center rounded-full bg-primary-soft text-on-primary-soft"
    >
      <component :is="icon" class="size-7" />
    </span>
    <p class="mt-4 text-lg font-semibold">{{ title }}</p>
    <p v-if="description" class="mt-1 max-w-md text-muted">{{ description }}</p>
    <div v-if="$slots.default" class="mt-6 flex flex-wrap justify-center gap-3">
      <slot />
    </div>
  </div>
</template>
