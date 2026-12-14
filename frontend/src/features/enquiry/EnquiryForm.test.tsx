import { screen } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getCategories, getProduct, submitEnquiry } from '../../api/catalogue'
import { ApiError } from '../../api/client'
import { makeProduct } from '../../test/fixtures'
import { renderApp } from '../../test/renderApp'

vi.mock('../../api/catalogue')

const jacket = makeProduct({ id: 3, title: 'Mens Cotton Jacket' })

async function openEnquiryForm() {
  const app = renderApp('/products/3')
  await app.user.click(await screen.findByRole('button', { name: 'Enquire' }))
  return app
}

describe('Enquiry', () => {
  beforeEach(() => {
    vi.mocked(getCategories).mockResolvedValue([])
    vi.mocked(getProduct).mockResolvedValue(jacket)
  })

  it('sends the enquiry for the product and thanks the customer', async () => {
    vi.mocked(submitEnquiry).mockResolvedValue()
    const { user } = await openEnquiryForm()

    await user.type(screen.getByLabelText('Name'), 'Jane Citizen')
    await user.type(screen.getByLabelText('Email'), ' jane@example.com ')
    await user.type(screen.getByLabelText('Phone (optional)'), '+61 400 000 000')
    await user.type(screen.getByLabelText('Message (optional)'), 'Do you have this in large?')
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }))

    expect(vi.mocked(submitEnquiry)).toHaveBeenCalledExactlyOnceWith({
      product_id: 3,
      name: 'Jane Citizen',
      email: 'jane@example.com',
      phone: '+61 400 000 000',
      message: 'Do you have this in large?',
    })

    const thanks = await screen.findByRole('status')
    expect(thanks).toHaveTextContent('Thank you')
    expect(thanks).toHaveTextContent('Mens Cotton Jacket')
    expect(thanks).toHaveFocus()
    expect(screen.queryByRole('form')).not.toBeInTheDocument()
  })

  it('checks required fields before sending anything', async () => {
    const { user } = await openEnquiryForm()

    await user.type(screen.getByLabelText('Email'), 'not-an-email')
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }))

    expect(vi.mocked(submitEnquiry)).not.toHaveBeenCalled()
    expect(screen.getByLabelText('Name')).toHaveAccessibleDescription('Enter your name.')
    expect(screen.getByLabelText('Name')).toHaveAttribute('aria-invalid', 'true')
    expect(screen.getByLabelText('Name')).toHaveFocus()
    expect(screen.getByLabelText('Email')).toHaveAccessibleDescription(
      'Enter a valid email address, like name@example.com.',
    )
  })

  it('shows errors the server rejects next to the matching field', async () => {
    vi.mocked(submitEnquiry).mockRejectedValue(
      new ApiError(422, 'The email field must be a valid email address.', {
        email: ['The email field must be a valid email address.'],
      }),
    )
    const { user } = await openEnquiryForm()

    await user.type(screen.getByLabelText('Name'), 'Jane')
    await user.type(screen.getByLabelText('Email'), 'jane@example')
    await user.type(screen.getByLabelText('Email'), '.c')
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }))

    expect(await screen.findByText('The email field must be a valid email address.')).toBeInTheDocument()
    expect(screen.getByLabelText('Email')).toHaveFocus()
  })

  it('keeps what the customer typed and lets them retry when sending fails', async () => {
    vi.mocked(submitEnquiry)
      .mockRejectedValueOnce(new ApiError(503, 'We could not send your enquiry just now. Please try again in a few minutes.'))
      .mockResolvedValueOnce()
    const { user } = await openEnquiryForm()

    await user.type(screen.getByLabelText('Name'), 'Jane')
    await user.type(screen.getByLabelText('Email'), 'jane@example.com')
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('We could not send your enquiry just now')
    expect(screen.getByLabelText('Name')).toHaveValue('Jane')

    await user.click(screen.getByRole('button', { name: 'Send enquiry' }))
    expect(await screen.findByRole('status')).toHaveTextContent('Thank you')
  })

  it('explains rate limiting in plain language', async () => {
    vi.mocked(submitEnquiry).mockRejectedValue(new ApiError(429, 'Too Many Attempts.'))
    const { user } = await openEnquiryForm()

    await user.type(screen.getByLabelText('Name'), 'Jane')
    await user.type(screen.getByLabelText('Email'), 'jane@example.com')
    await user.click(screen.getByRole('button', { name: 'Send enquiry' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Please wait a minute and try again.')
  })

  it('can be cancelled', async () => {
    const { user } = await openEnquiryForm()

    await user.click(screen.getByRole('button', { name: 'Cancel' }))

    expect(screen.queryByLabelText('Name')).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Enquire' })).toBeInTheDocument()
  })
})
