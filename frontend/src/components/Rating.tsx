import type { Product } from '../api/types'

export function Rating({ rating }: { rating: Product['rating'] }) {
  if (rating.count === 0) {
    return <span className="rating rating--none">Not yet rated</span>
  }

  const label = `Rated ${rating.average.toFixed(1)} out of 5 from ${rating.count} reviews`

  return (
    <span className="rating" role="img" aria-label={label}>
      <span aria-hidden="true">★ {rating.average.toFixed(1)}</span>
      <span className="rating__count" aria-hidden="true">
        ({rating.count})
      </span>
    </span>
  )
}
