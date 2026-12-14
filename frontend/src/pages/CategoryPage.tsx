import { useParams } from 'react-router'
import { getCategory } from '../api/catalogue'
import type { CategoryListing } from '../api/types'
import { AsyncContent } from '../components/AsyncContent'
import { ProductGrid } from '../components/ProductGrid'
import { useAsync } from '../hooks/useAsync'
import { useDocumentTitle } from '../hooks/useDocumentTitle'
import { NotFoundPage } from './NotFoundPage'

export function CategoryPage() {
  const { slug = '' } = useParams()
  const listing = useAsync(`category:${slug}`, (signal) => getCategory(slug, signal))

  return (
    <AsyncContent state={listing} notFound={<NotFoundPage title="Category not found" />}>
      {(data) => <CategoryListingView listing={data} />}
    </AsyncContent>
  )
}

function CategoryListingView({ listing }: { listing: CategoryListing }) {
  const { category, top_rated: topRated, more } = listing
  useDocumentTitle(category.name)

  return (
    <>
      <h1>{category.name}</h1>

      <section aria-labelledby="top-rated-heading">
        <h2 id="top-rated-heading">Top rated</h2>
        <ProductGrid products={topRated} label={`Top rated in ${category.name}`} />
      </section>

      {more.length > 0 && (
        <section aria-labelledby="more-heading">
          <h2 id="more-heading">More in {category.name}</h2>
          <ProductGrid products={more} label={`More in ${category.name}`} />
        </section>
      )}
    </>
  )
}
