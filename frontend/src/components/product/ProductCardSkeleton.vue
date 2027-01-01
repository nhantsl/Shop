<script setup lang="ts">
import BaseSkeleton from '@/components/ui/BaseSkeleton.vue'
</script>

<template>
  <div class="overflow-hidden rounded-xl bg-surface shadow-sm" aria-hidden="true">
    <div class="aspect-square bg-subtle motion-safe:animate-pulse" />
    <div class="space-y-2 p-3">
      <BaseSkeleton class="h-3 w-1/3" />
      <BaseSkeleton class="h-4 w-full" />
      <BaseSkeleton class="h-4 w-2/3" />
      <BaseSkeleton class="mt-3 h-6 w-1/2" />
    </div>
  </div>
</template>
