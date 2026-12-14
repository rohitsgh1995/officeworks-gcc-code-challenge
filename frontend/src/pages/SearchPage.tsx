import { useSearchParams } from 'react-router'
import { searchProducts } from '../api/catalogue'
import type { Product } from '../api/types'
import { AsyncContent } from '../components/AsyncContent'
import { ProductGrid } from '../components/ProductGrid'
import { useAsync } from '../hooks/useAsync'
import { useDocumentTitle } from '../hooks/useDocumentTitle'

export function SearchPage() {
  const [params] = useSearchParams()
  const term = (params.get('q') ?? '').trim()
  useDocumentTitle(term ? `Search: ${term}` : 'Search')

  const results = useAsync(`search:${term}`, (signal) =>
    term === '' ? Promise.resolve<Product[]>([]) : searchProducts(term, signal),
  )

  if (term === '') {
    return (
      <>
        <h1>Search</h1>
        <p>Type what you are looking for in the search bar above.</p>
      </>
    )
  }

  return (
    <>
      <h1>Results for “{term}”</h1>
      <AsyncContent state={results}>
        {(products) =>
          products.length === 0 ? (
            <p role="status">No products match “{term}”. Try a different word.</p>
          ) : (
            <>
              <p role="status">
                {products.length} {products.length === 1 ? 'product' : 'products'} found
              </p>
              <ProductGrid products={products} label="Search results" />
            </>
          )
        }
      </AsyncContent>
    </>
  )
}
