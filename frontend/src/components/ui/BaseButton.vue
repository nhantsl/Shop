<script setup lang="ts">
withDefaults(
  defineProps<{
    variant?: 'primary' | 'secondary' | 'ghost' | 'danger'
    type?: 'button' | 'submit'
    loading?: boolean
  }>(),
  { variant: 'primary', type: 'button', loading: false },
)
</script>

<template>
  <button
    :type="type"
    :disabled="loading"
    :aria-busy="loading"
    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60"
    :class="{
      'bg-primary text-on-primary hover:bg-primary-hover active:bg-primary-active':
        variant === 'primary',
      'border border-gray-300 bg-white text-gray-900 hover:bg-gray-50': variant === 'secondary',
      'text-primary-strong hover:bg-primary-soft': variant === 'ghost',
      'bg-red-700 text-white hover:bg-red-800': variant === 'danger',
    }"
  >
    <span
      v-if="loading"
      class="size-4 animate-spin rounded-full border-2 border-current border-t-transparent"
      aria-hidden="true"
    />
    <slot />
  </button>
</template>
