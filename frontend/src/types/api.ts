export interface User {
  id: number
  name: string
  email: string
  role: 'customer' | 'admin'
  email_verified: boolean
  created_at: string
}

export interface Taxonomy {
  id: number
  name: string
  slug: string
  products_count?: number
}

export interface Product {
  id: number
  name: string
  slug: string
  description: string | null
  price: number
  stock: number
  in_stock: boolean
  image_url: string | null
  category?: Taxonomy
  brand?: Taxonomy
}

export interface Paginated<T> {
  data: T[]
  links: Record<string, string | null>
  meta: { current_page: number; last_page: number; per_page: number; total: number }
}

export interface Tokens {
  token_type: string
  access_token: string
  expires_in: number
  refresh_token: string
}
