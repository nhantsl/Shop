<script setup lang="ts">
import { Moon, Sun } from '@lucide/vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useTheme } from '@/composables/useTheme'

const { isDark, toggle } = useTheme()
</script>

<template>
  <BaseButton
    variant="ghost"
    size="icon"
    :aria-label="isDark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối'"
    @click="toggle"
  >
    <Sun v-if="isDark" class="size-5" />
    <Moon v-else class="size-5" />
  </BaseButton>
</template>
