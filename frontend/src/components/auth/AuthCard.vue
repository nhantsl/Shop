<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>()
</script>

<template>
  <div class="mx-auto w-full max-w-md py-4 sm:py-8">
    <div class="rounded-2xl bg-surface p-6 shadow-sm sm:p-8">
      <h1 class="text-2xl font-bold">{{ title }}</h1>
      <p v-if="subtitle" class="mt-1 text-muted">{{ subtitle }}</p>
      <div class="mt-6"><slot /></div>
    </div>
    <p v-if="$slots.footer" class="mt-4 text-center text-sm text-muted"><slot name="footer" /></p>
  </div>
</template>
