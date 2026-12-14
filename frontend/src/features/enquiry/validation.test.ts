import { describe, expect, it } from 'vitest'
import { validateEnquiry, type EnquiryFields } from './validation'

const valid: EnquiryFields = { name: 'Jane', email: 'jane@example.com', phone: '', message: '' }

describe('validateEnquiry', () => {
  it('accepts a minimal valid enquiry', () => {
    expect(validateEnquiry(valid)).toEqual({})
  })

  it.each([
    ['name', { name: '   ' }, 'Enter your name.'],
    ['name', { name: 'a'.repeat(101) }, 'Your name must be 100 characters or fewer.'],
    ['email', { email: '' }, 'Enter your email address.'],
    ['email', { email: 'jane@' }, 'Enter a valid email address, like name@example.com.'],
    ['phone', { phone: 'call me' }, 'Phone numbers can only contain digits, spaces, brackets, dashes and a leading +.'],
    ['message', { message: 'a'.repeat(2001) }, 'Your message must be 2000 characters or fewer.'],
  ] as const)('flags an invalid %s', (field, overrides, message) => {
    expect(validateEnquiry({ ...valid, ...overrides })).toEqual({ [field]: message })
  })

  it.each(['0400 000 000', '+61 (2) 9000-0000', '123456'])('accepts the phone number %s', (phone) => {
    expect(validateEnquiry({ ...valid, phone })).toEqual({})
  })
})
