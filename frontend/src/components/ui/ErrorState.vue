<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'
import { errorMessage } from '@/lib/errors'
import BaseButton from './BaseButton.vue'

const props = withDefaults(defineProps<{ title?: string; error?: unknown; retrying?: boolean }>(), {
  title: 'Không tải được dữ liệu',
})

defineEmits<{ retry: [] }>()

const message = computed(() => (props.error === undefined ? null : errorMessage(props.error)))
</script>

<template>
  <div
    role="alert"
    class="flex flex-col items-center rounded-xl bg-surface px-6 py-12 text-center shadow-sm"
  >
    <span
      class="flex size-14 items-center justify-center rounded-full bg-red-100 text-red-800 dark:bg-red-500/15 dark:text-red-300"
    >
      <TriangleAlert class="size-7" />
    </span>
    <p class="mt-4 text-lg font-semibold">{{ title }}</p>
    <p v-if="message" class="mt-1 max-w-md text-muted">{{ message }}</p>
    <BaseButton class="mt-6" :loading="retrying" @click="$emit('retry')">Thử lại</BaseButton>
  </div>
</template>
