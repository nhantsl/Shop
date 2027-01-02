import { nextTick, ref } from 'vue'
import { ApiError } from '@/lib/api'
import { errorMessage } from '@/lib/errors'

/** Lỗi muốn hiện nguyên văn ở đầu form (ví dụ "Email hoặc mật khẩu không đúng."). */
export class FormError extends Error {}

export function useFormState<Field extends string>() {
  const errors = ref<Partial<Record<Field, string>>>({})
  const formError = ref('')
  const submitting = ref(false)

  async function focusFirstInvalid(form: HTMLFormElement | null) {
    await nextTick()
    form?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
  }

  /** Lỗi kiểm tra phía client: hiện dưới từng ô và đưa focus tới ô lỗi đầu tiên. */
  async function fail(form: HTMLFormElement | null, problems: Partial<Record<Field, string>>) {
    errors.value = problems
    formError.value = ''
    await focusFirstInvalid(form)
  }

  /** Chạy thao tác gửi form. Lỗi 422 đổ vào từng ô, lỗi khác hiện ở đầu form. */
  async function submit(
    form: HTMLFormElement | null,
    action: () => Promise<void>,
  ): Promise<boolean> {
    if (submitting.value) return false

    errors.value = {}
    formError.value = ''
    submitting.value = true

    try {
      await action()
      return true
    } catch (error) {
      if (error instanceof ApiError && error.status === 422) {
        errors.value = Object.fromEntries(
          Object.entries(error.errors).map(([field, messages]) => [field, messages[0]]),
        ) as Partial<Record<Field, string>>
      } else {
        formError.value = error instanceof FormError ? error.message : errorMessage(error)
      }
      await focusFirstInvalid(form)
      return false
    } finally {
      submitting.value = false
    }
  }

  return { errors, formError, submitting, submit, fail }
}
