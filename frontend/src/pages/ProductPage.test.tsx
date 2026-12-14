import { screen, within } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getCategories, getFeaturedProducts, getProduct } from '../api/catalogue'
import { ApiError } from '../api/client'
import { jewelery, makeProduct } from '../test/fixtures'
import { renderApp } from '../test/renderApp'

vi.mock('../api/catalogue')

const bracelet = makeProduct({
  id: 5,
  title: 'Dragon Station Chain Bracelet',
  description: 'From the Legends Collection.',
  price: { amount_cents: 69500, currency: 'AUD' },
  category: jewelery,
})

describe('Product page', () => {
  beforeEach(() => {
    vi.mocked(getCategories).mockResolvedValue([jewelery])
  })

  it('opens the product details when a product tile is clicked', async () => {
    vi.mocked(getFeaturedProducts).mockResolvedValue([bracelet])
    vi.mocked(getProduct).mockResolvedValue(bracelet)

    const { user, location } = renderApp('/')
    await user.click(await screen.findByRole('link', { name: /Dragon Station Chain Bracelet/ }))

    expect(location()).toBe('/products/5')
    expect(vi.mocked(getProduct)).toHaveBeenCalledWith(5, expect.any(AbortSignal))
    expect(await screen.findByRole('heading', { level: 1, name: 'Dragon Station Chain Bracelet' })).toBeInTheDocument()
    expect(screen.getByText('$695.00')).toBeInTheDocument()
    expect(screen.getByText('From the Legends Collection.')).toBeInTheDocument()
    expect(within(screen.getByRole('main')).getByRole('link', { name: 'Jewelery' })).toHaveAttribute(
      'href',
      '/categories/jewelery',
    )
    expect(screen.getByRole('button', { name: 'Enquire' })).toBeInTheDocument()
    expect(document.title).toBe('Dragon Station Chain Bracelet | Product Catalogue')
  })

  it('shows a not found page when the product does not exist', async () => {
    vi.mocked(getProduct).mockRejectedValue(new ApiError(404, 'Product not found.'))

    renderApp('/products/999')

    expect(await screen.findByRole('heading', { level: 1, name: 'Product not found' })).toBeInTheDocument()
  })

  it('does not call the API for an id that cannot exist', async () => {
    renderApp('/products/abc')

    expect(await screen.findByRole('heading', { level: 1, name: 'Product not found' })).toBeInTheDocument()
    expect(vi.mocked(getProduct)).not.toHaveBeenCalled()
  })
})
