// Mirrors StoreEnquiryRequest so customers get instant feedback. The server stays the
// source of truth: anything it rejects is shown against the same fields.

export interface EnquiryFields {
  name: string
  email: string
  phone: string
  message: string
}

export type EnquiryErrors = Partial<Record<keyof EnquiryFields, string>>

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
const PHONE = /^\+?[0-9 ()-]{6,30}$/

export function validateEnquiry(fields: EnquiryFields): EnquiryErrors {
  const errors: EnquiryErrors = {}
  const name = fields.name.trim()
  const email = fields.email.trim()
  const phone = fields.phone.trim()

  if (name === '') {
    errors.name = 'Enter your name.'
  } else if (name.length > 100) {
    errors.name = 'Your name must be 100 characters or fewer.'
  }

  if (email === '') {
    errors.email = 'Enter your email address.'
  } else if (!EMAIL.test(email) || email.length > 254) {
    errors.email = 'Enter a valid email address, like name@example.com.'
  }

  if (phone !== '' && !PHONE.test(phone)) {
    errors.phone = 'Phone numbers can only contain digits, spaces, brackets, dashes and a leading +.'
  }

  if (fields.message.length > 2000) {
    errors.message = 'Your message must be 2000 characters or fewer.'
  }

  return errors
}
