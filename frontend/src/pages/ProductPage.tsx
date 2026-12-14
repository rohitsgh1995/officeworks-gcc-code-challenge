import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { getProduct } from '../api/catalogue'
import type { Product } from '../api/types'
import { AsyncContent } from '../components/AsyncContent'
import { Price } from '../components/Price'
import { Rating } from '../components/Rating'
import { EnquiryForm } from '../features/enquiry/EnquiryForm'
import { useAsync } from '../hooks/useAsync'
import { useDocumentTitle } from '../hooks/useDocumentTitle'
import { NotFoundPage } from './NotFoundPage'

export function ProductPage() {
  const { id = '' } = useParams()
  const productId = Number(id)
  const isValidId = Number.isInteger(productId) && productId > 0

  const product = useAsync(`product:${id}`, (signal) =>
    isValidId ? getProduct(productId, signal) : Promise.reject(new Error('Invalid product id')),
  )

  if (!isValidId) {
    return <NotFoundPage title="Product not found" />
  }

  return (
    <AsyncContent state={product} notFound={<NotFoundPage title="Product not found" />}>
      {/* keyed so the enquiry form resets when moving between products */}
      {(data) => <ProductDetails key={data.id} product={data} />}
    </AsyncContent>
  )
}

function ProductDetails({ product }: { product: Product }) {
  const [enquiring, setEnquiring] = useState(false)
  useDocumentTitle(product.title)

  return (
    <article className="product-detail">
      <div className="product-detail__image">
        {product.image_url && <img src={product.image_url} alt={product.title} width={480} height={480} />}
      </div>

      <div className="product-detail__body">
        <Link to={`/categories/${product.category.slug}`} className="product-detail__category">
          {product.category.name}
        </Link>
        <h1>{product.title}</h1>
        <div className="product-detail__meta">
          <Price price={product.price} className="price price--large" />
          <Rating rating={product.rating} />
        </div>
        <p className="product-detail__description">{product.description}</p>

        {enquiring ? (
          <EnquiryForm product={product} onCancel={() => setEnquiring(false)} />
        ) : (
          <button type="button" className="button button--primary" onClick={() => setEnquiring(true)}>
            Enquire
          </button>
        )}
      </div>
    </article>
  )
}
