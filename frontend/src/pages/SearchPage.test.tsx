import { screen, within } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getCategories, getFeaturedProducts, searchProducts } from '../api/catalogue'
import type { Product } from '../api/types'
import { makeProduct } from '../test/fixtures'
import { renderApp } from '../test/renderApp'

vi.mock('../api/catalogue')

describe('Search', () => {
  beforeEach(() => {
    vi.mocked(getCategories).mockResolvedValue([])
    vi.mocked(getFeaturedProducts).mockResolvedValue([])
  })

  it('searches for the entered term when the search button is clicked and shows only the results', async () => {
    vi.mocked(searchProducts).mockResolvedValue([
      makeProduct({ id: 3, title: 'Mens Cotton Jacket' }),
      makeProduct({ id: 17, title: 'Rain Jacket Women Windbreaker' }),
    ])

    const { user, location } = renderApp('/')
    await user.type(screen.getByRole('searchbox', { name: 'Search products' }), '  jacket ')
    await user.click(screen.getByRole('button', { name: 'Search' }))

    expect(location()).toBe('/search?q=jacket')
    expect(vi.mocked(searchProducts)).toHaveBeenCalledWith('jacket', expect.any(AbortSignal))
    expect(await screen.findByRole('heading', { level: 1, name: 'Results for “jacket”' })).toBeInTheDocument()
    expect(screen.getByText('2 products found')).toBeInTheDocument()

    const results = screen.getByRole('list', { name: 'Search results' })
    expect(within(results).getAllByRole('heading').map((h) => h.textContent)).toEqual([
      'Mens Cotton Jacket',
      'Rain Jacket Women Windbreaker',
    ])
  })

  it('does nothing when the search box is blank', async () => {
    const { user, location } = renderApp('/')

    await user.type(screen.getByRole('searchbox', { name: 'Search products' }), '   ')
    await user.click(screen.getByRole('button', { name: 'Search' }))

    expect(location()).toBe('/')
    expect(vi.mocked(searchProducts)).not.toHaveBeenCalled()
  })

  it('tells the customer when nothing matches', async () => {
    vi.mocked(searchProducts).mockResolvedValue([])

    renderApp('/search?q=zzzz')

    expect(await screen.findByText('No products match “zzzz”. Try a different word.')).toBeInTheDocument()
  })

  it('keeps the search box in step with the URL', async () => {
    vi.mocked(searchProducts).mockResolvedValue([])

    renderApp('/search?q=gold%20ring')

    expect(screen.getByRole('searchbox', { name: 'Search products' })).toHaveValue('gold ring')
    expect(await screen.findByText(/No products match/)).toBeInTheDocument()
  })

  it('never shows results from an earlier search that finished late', async () => {
    let finishSlowSearch: (products: Product[]) => void = () => {}
    vi.mocked(searchProducts).mockImplementation((term) =>
      term === 'slow'
        ? new Promise((resolve) => (finishSlowSearch = resolve))
        : Promise.resolve([makeProduct({ id: 2, title: 'Fast result' })]),
    )

    const { user } = renderApp('/search?q=slow')
    const box = screen.getByRole('searchbox', { name: 'Search products' })
    await user.clear(box)
    await user.type(box, 'fast')
    await user.click(screen.getByRole('button', { name: 'Search' }))
    expect(await screen.findByRole('heading', { name: 'Fast result' })).toBeInTheDocument()

    finishSlowSearch([makeProduct({ id: 1, title: 'Stale result' })])
    await Promise.resolve()

    expect(screen.queryByRole('heading', { name: 'Stale result' })).not.toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Fast result' })).toBeInTheDocument()
  })
})
