// Mirrors backend/app/Http/Resources. Change both together.

export interface Category {
  slug: string
  name: string
}

export interface Product {
  id: number
  title: string
  description: string
  price: {
    amount_cents: number
    currency: string
  }
  category: Category
  image_url: string | null
  rating: {
    average: number
    count: number
  }
}

export interface CategoryListing {
  category: Category
  top_rated: Product[]
  more: Product[]
}

export interface EnquiryRequest {
  product_id: number
  name: string
  email: string
  phone: string
  message: string
}
