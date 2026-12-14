import { request } from './client'
import type { Category, CategoryListing, EnquiryRequest, Product } from './types'

// The only module that knows API paths. Components import these functions, never fetch.

interface Envelope<T> {
  data: T
}

async function getData<T>(path: string, signal?: AbortSignal): Promise<T> {
  const { data } = await request<Envelope<T>>(path, { signal })
  return data
}

export function getFeaturedProducts(signal?: AbortSignal): Promise<Product[]> {
  return getData('/products/featured', signal)
}

export function searchProducts(term: string, signal?: AbortSignal): Promise<Product[]> {
  return getData(`/products?${new URLSearchParams({ q: term })}`, signal)
}

export function getProduct(id: number, signal?: AbortSignal): Promise<Product> {
  return getData(`/products/${id}`, signal)
}

export function getCategories(signal?: AbortSignal): Promise<Category[]> {
  return getData('/categories', signal)
}

export function getCategory(slug: string, signal?: AbortSignal): Promise<CategoryListing> {
  return getData(`/categories/${encodeURIComponent(slug)}`, signal)
}

export async function submitEnquiry(enquiry: EnquiryRequest): Promise<void> {
  await request('/enquiries', { method: 'POST', body: JSON.stringify(enquiry) })
}
