import { describe, expect, it } from 'vitest'
import { ApiError } from '@/lib/api'
import { FormError, useFormState } from '../useFormState'

function makeForm() {
  document.body.innerHTML =
    '<form><input id="a" aria-invalid="true" /><input id="b" aria-invalid="true" /></form>'
  return document.querySelector('form') as HTMLFormElement
}

describe('useFormState', () => {
  it('puts 422 errors under their fields and focuses the first invalid input', async () => {
    const form = makeForm()
    const { errors, formError, submit } = useFormState<'email' | 'password'>()

    const ok = await submit(form, async () => {
      throw new ApiError(422, 'Invalid', {
        email: ['Email đã được sử dụng.'],
        password: ['Mật khẩu quá ngắn.'],
      })
    })

    expect(ok).toBe(false)
    expect(errors.value).toEqual({
      email: 'Email đã được sử dụng.',
      password: 'Mật khẩu quá ngắn.',
    })
    expect(formError.value).toBe('')
    expect(document.activeElement?.id).toBe('a')
  })

  it('shows a FormError verbatim and other failures as friendly text', async () => {
    const state = useFormState<'email'>()

    await state.submit(null, async () => {
      throw new FormError('Email hoặc mật khẩu không đúng.')
    })
    expect(state.formError.value).toBe('Email hoặc mật khẩu không đúng.')

    await state.submit(null, async () => {
      throw new ApiError(0, 'x')
    })
    expect(state.formError.value).toContain('kết nối')
  })

  it('ignores a second submit while one is running', async () => {
    const { submit, submitting } = useFormState<'email'>()
    let release = () => {}

    const first = submit(
      null,
      () =>
        new Promise<void>((resolve) => {
          release = resolve
        }),
    )

    expect(submitting.value).toBe(true)
    expect(await submit(null, async () => {})).toBe(false)

    release()
    expect(await first).toBe(true)
    expect(submitting.value).toBe(false)
  })

  it('reports client-side problems and focuses the first invalid input', async () => {
    const form = makeForm()
    const { errors, fail } = useFormState<'email'>()

    await fail(form, { email: 'Vui lòng nhập email.' })

    expect(errors.value.email).toBe('Vui lòng nhập email.')
    expect(document.activeElement?.id).toBe('a')
  })
})
