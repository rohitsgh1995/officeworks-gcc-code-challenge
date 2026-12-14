import type { Category, Product } from '../api/types'

export const electronics: Category = { slug: 'electronics', name: 'Electronics' }
export const jewelery: Category = { slug: 'jewelery', name: 'Jewelery' }

export function makeProduct(overrides: Partial<Product> = {}): Product {
  const id = overrides.id ?? 1

  return {
    id,
    title: `Product ${id}`,
    description: `Description of product ${id}`,
    price: { amount_cents: 1999, currency: 'AUD' },
    category: electronics,
    image_url: `https://images.example.test/${id}.png`,
    rating: { average: 4.2, count: 120 },
    ...overrides,
  }
}
