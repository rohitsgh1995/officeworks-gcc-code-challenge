import { getFeaturedProducts } from '../api/catalogue'
import { AsyncContent } from '../components/AsyncContent'
import { ProductGrid } from '../components/ProductGrid'
import { useAsync } from '../hooks/useAsync'
import { useDocumentTitle } from '../hooks/useDocumentTitle'

export function HomePage() {
  useDocumentTitle()
  const featured = useAsync('featured', getFeaturedProducts)

  return (
    <section aria-labelledby="featured-heading">
      <h1 id="featured-heading">Top rated</h1>
      <p className="lede">Our pick of the products customers love most.</p>
      <AsyncContent state={featured}>
        {(products) => <ProductGrid products={products} label="Top rated products" />}
      </AsyncContent>
    </section>
  )
}
