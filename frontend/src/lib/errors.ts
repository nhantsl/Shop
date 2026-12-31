import { ApiError } from './api'

/** Chuyển lỗi từ API/mạng thành câu tiếng Việt thân thiện cho người dùng. */
export function errorMessage(error: unknown): string {
  if (!(error instanceof ApiError)) return 'Đã có lỗi xảy ra. Vui lòng thử lại.'

  if (error.status === 0)
    return 'Không thể kết nối tới máy chủ. Hãy kiểm tra mạng của bạn rồi thử lại.'
  if (error.status === 429) {
    return error.retryAfter
      ? `Bạn thao tác quá nhanh. Vui lòng thử lại sau ${error.retryAfter} giây.`
      : 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.'
  }
  if (error.status === 401) return 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'
  if (error.status === 403) return 'Bạn không có quyền thực hiện thao tác này.'
  if (error.status === 404) return 'Không tìm thấy nội dung bạn cần.'
  if (error.status >= 500) return 'Máy chủ đang gặp sự cố. Vui lòng thử lại sau.'

  return error.message
}
