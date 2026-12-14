import type { Product } from '../api/types'

const formatters = new Map<string, Intl.NumberFormat>()

function formatterFor(currency: string): Intl.NumberFormat {
  let formatter = formatters.get(currency)
  if (!formatter) {
    formatter = new Intl.NumberFormat('en-AU', { style: 'currency', currency })
    formatters.set(currency, formatter)
  }
  return formatter
}

function formatPrice(price: Product['price']): string {
  return formatterFor(price.currency).format(price.amount_cents / 100)
}

export function Price({ price, className = 'price' }: { price: Product['price']; className?: string }) {
  return <span className={className}>{formatPrice(price)}</span>
}
