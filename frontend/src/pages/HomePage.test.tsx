import { screen, within } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getCategories, getFeaturedProducts } from '../api/catalogue'
import { ApiError } from '../api/client'
import { electronics, jewelery, makeProduct } from '../test/fixtures'
import { renderApp } from '../test/renderApp'

vi.mock('../api/catalogue')

describe('Home page', () => {
  beforeEach(() => {
    vi.mocked(getCategories).mockResolvedValue([electronics, jewelery])
  })

  it('shows the five featured products in the order the owner chose', async () => {
    vi.mocked(getFeaturedProducts).mockResolvedValue(
      [5, 3, 9, 1, 7].map((id) => makeProduct({ id, title: `Featured ${id}` })),
    )

    renderApp('/')

    const list = await screen.findByRole('list', { name: 'Top rated products' })
    const tiles = within(list).getAllByRole('link')
    expect(tiles.map((tile) => tile.getAttribute('href'))).toEqual([
      '/products/5',
      '/products/3',
      '/products/9',
      '/products/1',
      '/products/7',
    ])
    expect(within(tiles[0]).getByRole('heading', { name: 'Featured 5' })).toBeInTheDocument()
  })

  it('shows tile details: price in the product currency and an accessible rating', async () => {
    vi.mocked(getFeaturedProducts).mockResolvedValue([
      makeProduct({ id: 1, price: { amount_cents: 10995, currency: 'AUD' }, rating: { average: 3.9, count: 120 } }),
    ])

    renderApp('/')

    const tile = await screen.findByRole('link', { name: /Product 1/ })
    expect(tile).toHaveTextContent('$109.95')
    expect(within(tile).getByRole('img', { name: 'Rated 3.9 out of 5 from 120 reviews' })).toBeInTheDocument()
  })

  it('lets the customer retry when the catalogue is unavailable', async () => {
    vi.mocked(getFeaturedProducts)
      .mockRejectedValueOnce(new ApiError(503, 'The catalogue is temporarily unavailable. Please try again shortly.'))
      .mockResolvedValueOnce([makeProduct({ id: 1, title: 'Back again' })])

    const { user } = renderApp('/')

    expect(await screen.findByRole('alert')).toHaveTextContent('temporarily unavailable')
    await user.click(screen.getByRole('button', { name: 'Try again' }))
    expect(await screen.findByRole('heading', { name: 'Back again' })).toBeInTheDocument()
  })

  it('still renders the page when categories fail to load', async () => {
    vi.mocked(getCategories).mockRejectedValue(new ApiError(503, 'down'))
    vi.mocked(getFeaturedProducts).mockResolvedValue([makeProduct({ id: 1 })])

    renderApp('/')

    expect(await screen.findByRole('list', { name: 'Top rated products' })).toBeInTheDocument()
    expect(screen.queryByRole('navigation', { name: 'Categories' })).not.toBeInTheDocument()
  })
})
