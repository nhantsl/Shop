<script setup lang="ts">
import { computed, useId } from 'vue'

const props = defineProps<{
  label: string
  type?: string
  name?: string
  autocomplete?: string
  inputmode?: 'text' | 'none' | 'tel' | 'url' | 'email' | 'numeric' | 'decimal' | 'search'
  placeholder?: string
  maxlength?: number
  hint?: string
  error?: string
  required?: boolean
}>()

const model = defineModel<string>({ default: '' })

const id = useId()
const hintId = `${id}-hint`
const errorId = `${id}-error`
const describedBy = computed(
  () =>
    [props.error ? errorId : null, props.hint ? hintId : null].filter(Boolean).join(' ') ||
    undefined,
)
</script>

<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-medium">{{ label }}</label>

    <div class="relative">
      <input
        :id="id"
        v-model="model"
        :type="type ?? 'text'"
        :name="name"
        :autocomplete="autocomplete"
        :inputmode="inputmode"
        :placeholder="placeholder"
        :maxlength="maxlength"
        :aria-required="required ? 'true' : undefined"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="describedBy"
        class="h-11 w-full rounded-lg border bg-surface px-3 text-fg placeholder:text-muted"
        :class="[
          error ? 'border-red-700 dark:border-red-400' : 'border-line-strong',
          $slots.trailing && 'pr-12',
        ]"
      />
      <div v-if="$slots.trailing" class="absolute inset-y-0 right-1 flex items-center">
        <slot name="trailing" />
      </div>
    </div>

    <p v-if="error" :id="errorId" class="mt-1.5 text-sm text-red-700 dark:text-red-300">
      {{ error }}
    </p>
    <p v-if="hint" :id="hintId" class="mt-1.5 text-sm text-muted">{{ hint }}</p>
  </div>
</template>
