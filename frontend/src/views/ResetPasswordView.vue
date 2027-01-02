<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AuthCard from '@/components/auth/AuthCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import FormAlert from '@/components/ui/FormAlert.vue'
import PasswordField from '@/components/ui/PasswordField.vue'
import { useFormState } from '@/composables/useFormState'
import { api } from '@/lib/api'
import { queryList } from '@/lib/query'
import { session } from '@/lib/session'
import { validatePassword } from '@/lib/validators'

type Field = 'password' | 'email' | 'token'

const route = useRoute()
const router = useRouter()

// Liên kết trong email có dạng /reset-password?token=...&email=...
const token = computed(() => queryList(route.query.token)[0] ?? '')
const email = computed(() => queryList(route.query.email)[0] ?? '')

const password = ref('')
const { errors, formError, submitting, submit, fail } = useFormState<Field>()

// Lỗi về liên kết (hết hạn, đã dùng) không gắn với ô nào, nên hiện ở đầu form.
const linkProblem = computed(() => errors.value.email ?? errors.value.token ?? formError.value)

async function onSubmit(event: SubmitEvent) {
  const form = event.currentTarget as HTMLFormElement

  const problem = validatePassword(password.value)
  if (problem) return fail(form, { password: problem })

  const ok = await submit(form, async () => {
    await api('/auth/reset-password', {
      method: 'POST',
      body: { token: token.value, email: email.value, password: password.value },
      auth: false,
    })
  })

  if (ok) {
    session.clear() // mọi phiên đăng nhập cũ đã bị máy chủ thu hồi
    await router.replace({ name: 'login', query: { reset: '1' } })
  }
}
</script>

<template>
  <AuthCard
    title="Đặt lại mật khẩu"
    :subtitle="email ? `Tạo mật khẩu mới cho ${email}.` : undefined"
  >
    <FormAlert v-if="!token || !email">
      Liên kết đặt lại mật khẩu không hợp lệ.
      <RouterLink :to="{ name: 'forgot-password' }" class="font-medium underline"
        >Yêu cầu liên kết mới</RouterLink
      >
    </FormAlert>

    <div v-else class="space-y-4">
      <FormAlert v-if="linkProblem">
        {{ linkProblem }}
        <RouterLink :to="{ name: 'forgot-password' }" class="font-medium underline"
          >Yêu cầu liên kết mới</RouterLink
        >
      </FormAlert>

      <form class="space-y-4" novalidate @submit.prevent="onSubmit">
        <PasswordField
          v-model="password"
          label="Mật khẩu mới"
          name="password"
          autocomplete="new-password"
          hint="Tối thiểu 8 ký tự, gồm cả chữ và số."
          :error="errors.password"
          required
        />
        <BaseButton type="submit" size="lg" class="w-full" :loading="submitting">
          Đặt lại mật khẩu
        </BaseButton>
      </form>
    </div>
  </AuthCard>
</template>
