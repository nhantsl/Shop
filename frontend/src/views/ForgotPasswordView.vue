<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import AuthCard from '@/components/auth/AuthCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import FormAlert from '@/components/ui/FormAlert.vue'
import TextField from '@/components/ui/TextField.vue'
import { useFormState } from '@/composables/useFormState'
import { api } from '@/lib/api'
import { isEmail } from '@/lib/validators'

const email = ref('')
const sent = ref(false)
const { errors, formError, submitting, submit, fail } = useFormState<'email'>()

async function onSubmit(event: SubmitEvent) {
  const form = event.currentTarget as HTMLFormElement
  const address = email.value.trim().toLowerCase()

  if (!address) return fail(form, { email: 'Vui lòng nhập email.' })
  if (!isEmail(address)) return fail(form, { email: 'Email chưa đúng định dạng.' })

  await submit(form, async () => {
    await api('/auth/forgot-password', { method: 'POST', body: { email: address }, auth: false })
    sent.value = true
  })
}
</script>

<template>
  <AuthCard
    title="Quên mật khẩu"
    subtitle="Nhập email tài khoản, chúng tôi sẽ gửi liên kết để bạn đặt lại mật khẩu."
  >
    <FormAlert v-if="sent" tone="success">
      Nếu email tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu. Hãy kiểm tra
      hộp thư (kể cả thư rác).
    </FormAlert>

    <div v-else class="space-y-4">
      <FormAlert v-if="formError">{{ formError }}</FormAlert>

      <form class="space-y-4" novalidate @submit.prevent="onSubmit">
        <TextField
          v-model="email"
          label="Email"
          type="email"
          name="email"
          autocomplete="email"
          inputmode="email"
          :error="errors.email"
          required
        />
        <BaseButton type="submit" size="lg" class="w-full" :loading="submitting">
          Gửi liên kết đặt lại
        </BaseButton>
      </form>
    </div>

    <template #footer>
      <RouterLink :to="{ name: 'login' }" class="font-medium text-link hover:underline">
        Quay lại đăng nhập
      </RouterLink>
    </template>
  </AuthCard>
</template>
