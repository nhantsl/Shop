<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue'
import { ref } from 'vue'
import TextField from './TextField.vue'

defineProps<{
  label: string
  autocomplete: 'current-password' | 'new-password'
  name?: string
  hint?: string
  error?: string
  required?: boolean
}>()

const model = defineModel<string>({ default: '' })
const visible = ref(false)
</script>

<template>
  <TextField
    v-model="model"
    :label="label"
    :type="visible ? 'text' : 'password'"
    :name="name"
    :autocomplete="autocomplete"
    :hint="hint"
    :error="error"
    :required="required"
  >
    <template #trailing>
      <button
        type="button"
        class="flex size-10 items-center justify-center rounded-md text-muted hover:bg-subtle hover:text-fg"
        aria-label="Hiện mật khẩu"
        :aria-pressed="visible"
        @click="visible = !visible"
      >
        <EyeOff v-if="visible" class="size-5" />
        <Eye v-else class="size-5" />
      </button>
    </template>
  </TextField>
</template>
