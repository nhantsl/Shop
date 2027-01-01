<script setup lang="ts">
import { X } from '@lucide/vue'
import {
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogOverlay,
  DialogPortal,
  DialogRoot,
  DialogTitle,
} from 'reka-ui'
import BaseButton from './BaseButton.vue'

withDefaults(defineProps<{ title: string; description?: string; side?: 'left' | 'right' }>(), {
  side: 'right',
})

const open = defineModel<boolean>('open', { default: false })
</script>

<template>
  <DialogRoot v-model:open="open">
    <DialogPortal>
      <DialogOverlay
        class="fixed inset-0 z-40 bg-black/50 data-[state=closed]:animate-fade-out data-[state=open]:animate-fade-in"
      />
      <DialogContent
        class="fixed inset-y-0 z-50 flex w-full max-w-sm flex-col bg-surface text-fg shadow-xl focus:outline-none"
        :class="
          side === 'right'
            ? 'right-0 data-[state=closed]:animate-slide-out-right data-[state=open]:animate-slide-in-right'
            : 'left-0 data-[state=closed]:animate-slide-out-left data-[state=open]:animate-slide-in-left'
        "
      >
        <header class="flex items-center justify-between border-b border-line px-4 py-2">
          <DialogTitle class="text-lg font-semibold">{{ title }}</DialogTitle>
          <DialogClose as-child>
            <BaseButton variant="ghost" size="icon" aria-label="Đóng">
              <X class="size-5" />
            </BaseButton>
          </DialogClose>
        </header>

        <DialogDescription class="sr-only">{{ description ?? title }}</DialogDescription>

        <div class="flex-1 overflow-y-auto">
          <slot />
        </div>

        <footer v-if="$slots.footer" class="border-t border-line p-4">
          <slot name="footer" />
        </footer>
      </DialogContent>
    </DialogPortal>
  </DialogRoot>
</template>
