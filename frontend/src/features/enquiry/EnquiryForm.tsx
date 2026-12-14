import { useEffect, useId, useRef, useState, type ChangeEvent, type FormEvent, type ReactNode } from 'react'
import { submitEnquiry } from '../../api/catalogue'
import { ApiError } from '../../api/client'
import type { Product } from '../../api/types'
import { validateEnquiry, type EnquiryErrors, type EnquiryFields } from './validation'

type Status = 'editing' | 'submitting' | 'sent'

const EMPTY: EnquiryFields = { name: '', email: '', phone: '', message: '' }
const FIELD_ORDER: (keyof EnquiryFields)[] = ['name', 'email', 'phone', 'message']

interface Props {
  product: Pick<Product, 'id' | 'title'>
  onCancel: () => void
}

export function EnquiryForm({ product, onCancel }: Props) {
  const [fields, setFields] = useState<EnquiryFields>(EMPTY)
  const [errors, setErrors] = useState<EnquiryErrors>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [status, setStatus] = useState<Status>('editing')
  const formRef = useRef<HTMLFormElement>(null)
  const thankYouRef = useRef<HTMLDivElement>(null)
  const headingId = useId()

  useEffect(() => {
    if (status === 'sent') {
      thankYouRef.current?.focus()
    }
  }, [status])

  function update(event: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) {
    const { name, value } = event.target
    setFields((current) => ({ ...current, [name]: value }))
  }

  function focusFirstError(found: EnquiryErrors) {
    const first = FIELD_ORDER.find((field) => found[field])
    if (first) {
      formRef.current?.querySelector<HTMLElement>(`[name="${first}"]`)?.focus()
    }
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (status === 'submitting') return

    const found = validateEnquiry(fields)
    setErrors(found)
    setFormError(null)
    if (Object.keys(found).length > 0) {
      focusFirstError(found)
      return
    }

    setStatus('submitting')
    try {
      await submitEnquiry({
        product_id: product.id,
        name: fields.name.trim(),
        email: fields.email.trim(),
        phone: fields.phone.trim(),
        message: fields.message.trim(),
      })
      setStatus('sent')
    } catch (error) {
      setStatus('editing')
      handleFailure(error)
    }
  }

  function handleFailure(error: unknown) {
    if (!(error instanceof ApiError)) {
      setFormError('Something went wrong. Please try again.')
      return
    }

    if (error.status === 422) {
      const serverErrors: EnquiryErrors = {}
      for (const field of FIELD_ORDER) {
        const message = error.fieldErrors[field]?.[0]
        if (message) serverErrors[field] = message
      }
      setErrors(serverErrors)
      // e.g. product_id: the product was removed while the customer was typing
      const unmapped = Object.keys(error.fieldErrors).some((key) => !FIELD_ORDER.includes(key as keyof EnquiryFields))
      setFormError(unmapped ? 'This product is no longer available to enquire about.' : null)
      focusFirstError(serverErrors)
      return
    }

    if (error.status === 429) {
      setFormError('You have sent several enquiries in a short time. Please wait a minute and try again.')
      return
    }

    setFormError(error.message)
  }

  if (status === 'sent') {
    return (
      <div className="enquiry enquiry--sent" role="status" tabIndex={-1} ref={thankYouRef}>
        <h2>Thank you</h2>
        <p>
          We have received your enquiry about <strong>{product.title}</strong>. Our sales team will reply to{' '}
          {fields.email.trim()} soon.
        </p>
      </div>
    )
  }

  const submitting = status === 'submitting'

  return (
    <form ref={formRef} className="enquiry" aria-labelledby={headingId} onSubmit={handleSubmit} noValidate>
      <h2 id={headingId}>Enquire about this product</h2>

      {formError && (
        <p className="form-error" role="alert">
          {formError}
        </p>
      )}

      <Field label="Name" name="name" error={errors.name}>
        {(props) => <input {...props} value={fields.name} onChange={update} autoComplete="name" required />}
      </Field>
      <Field label="Email" name="email" error={errors.email}>
        {(props) => (
          <input {...props} type="email" value={fields.email} onChange={update} autoComplete="email" required />
        )}
      </Field>
      <Field label="Phone (optional)" name="phone" error={errors.phone}>
        {(props) => <input {...props} type="tel" value={fields.phone} onChange={update} autoComplete="tel" />}
      </Field>
      <Field label="Message (optional)" name="message" error={errors.message}>
        {(props) => <textarea {...props} value={fields.message} onChange={update} rows={4} />}
      </Field>

      <div className="enquiry__actions">
        <button type="submit" className="button button--primary" disabled={submitting}>
          {submitting ? 'Sending…' : 'Send enquiry'}
        </button>
        <button type="button" className="button button--secondary" onClick={onCancel} disabled={submitting}>
          Cancel
        </button>
      </div>
    </form>
  )
}

interface ControlProps {
  id: string
  name: string
  'aria-invalid': boolean
  'aria-describedby'?: string
}

function Field({
  label,
  name,
  error,
  children,
}: {
  label: string
  name: keyof EnquiryFields
  error?: string
  children: (props: ControlProps) => ReactNode
}) {
  const id = `enquiry-${name}`
  const errorId = `${id}-error`

  return (
    <div className={error ? 'field field--invalid' : 'field'}>
      <label htmlFor={id}>{label}</label>
      {children({ id, name, 'aria-invalid': Boolean(error), 'aria-describedby': error ? errorId : undefined })}
      {error && (
        <p id={errorId} className="field__error">
          {error}
        </p>
      )}
    </div>
  )
}
