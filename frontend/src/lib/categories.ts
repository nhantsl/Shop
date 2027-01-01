import { Citrus, CupSoda, Leaf, Milk, Package, Zap } from '@lucide/vue'
import type { Component } from 'vue'

interface CategoryMeta {
  /** Màu nền ảnh sản phẩm của danh mục. */
  tint: string
  icon: Component
}

const known: Record<string, CategoryMeta> = {
  soda: { tint: 'bg-cat-soda', icon: CupSoda },
  milk: { tint: 'bg-cat-milk', icon: Milk },
  tea: { tint: 'bg-cat-tea', icon: Leaf },
  juice: { tint: 'bg-cat-juice', icon: Citrus },
  energy: { tint: 'bg-cat-energy', icon: Zap },
}

// Danh mục mới tạo trong admin chưa có màu riêng: dùng nền xám nhạt (cũng sáng ở cả hai theme).
const fallback: CategoryMeta = { tint: 'bg-gray-100', icon: Package }

export const categoryMeta = (slug?: string): CategoryMeta => (slug && known[slug]) || fallback
