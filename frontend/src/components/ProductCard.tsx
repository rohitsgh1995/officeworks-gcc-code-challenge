import { Link } from 'react-router'
import type { Product } from '../api/types'
import { Price } from './Price'
import { Rating } from './Rating'

export function ProductCard({ product }: { product: Product }) {
  return (
    <Link to={`/products/${product.id}`} className="product-card">
      <div className="product-card__image">
        {product.image_url && <img src={product.image_url} alt="" loading="lazy" width={240} height={240} />}
      </div>
      <span className="product-card__category">{product.category.name}</span>
      <h3 className="product-card__title">{product.title}</h3>
      <div className="product-card__meta">
        <Price price={product.price} />
        <Rating rating={product.rating} />
      </div>
    </Link>
  )
}
