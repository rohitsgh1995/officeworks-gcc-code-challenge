import { screen, within } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getCategories, getCategory, getFeaturedProducts } from '../api/catalogue'
import { ApiError } from '../api/client'
import { electronics, jewelery, makeProduct } from '../test/fixtures'
import { renderApp } from '../test/renderApp'

vi.mock('../api/catalogue')

describe('Category page', () => {
  beforeEach(() => {
    vi.mocked(getCategories).mockResolvedValue([electronics, jewelery])
    vi.mocked(getFeaturedProducts).mockResolvedValue([])
  })

  it('shows top rated products and then the rest of the category after clicking a category link', async () => {
    vi.mocked(getCategory).mockResolvedValue({
      category: electronics,
      top_rated: [11, 12, 9].map((id) => makeProduct({ id, title: `Top ${id}` })),
      more: [10, 13].map((id) => makeProduct({ id, title: `More ${id}` })),
    })

    const { user, location } = renderApp('/')
    const nav = await screen.findByRole('navigation', { name: 'Categories' })
    await user.click(within(nav).getByRole('link', { name: 'Electronics' }))

    expect(location()).toBe('/categories/electronics')
    expect(vi.mocked(getCategory)).toHaveBeenCalledWith('electronics', expect.any(AbortSignal))
    expect(await screen.findByRole('heading', { level: 1, name: 'Electronics' })).toBeInTheDocument()

    const topRated = screen.getByRole('list', { name: 'Top rated in Electronics' })
    expect(within(topRated).getAllByRole('heading').map((h) => h.textContent)).toEqual(['Top 11', 'Top 12', 'Top 9'])

    const more = screen.getByRole('list', { name: 'More in Electronics' })
    expect(within(more).getAllByRole('heading').map((h) => h.textContent)).toEqual(['More 10', 'More 13'])
  })

  it('leaves out the "more" section when the category only has top rated products', async () => {
    vi.mocked(getCategory).mockResolvedValue({
      category: jewelery,
      top_rated: [makeProduct({ id: 5 })],
      more: [],
    })

    renderApp('/categories/jewelery')

    expect(await screen.findByRole('list', { name: 'Top rated in Jewelery' })).toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: /More in/ })).not.toBeInTheDocument()
  })

  it('shows a not found page for an unknown category', async () => {
    vi.mocked(getCategory).mockRejectedValue(new ApiError(404, 'Category not found.'))

    renderApp('/categories/garden')

    expect(await screen.findByRole('heading', { level: 1, name: 'Category not found' })).toBeInTheDocument()
  })
})
