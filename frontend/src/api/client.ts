const BASE_URL = import.meta.env.VITE_API_BASE_URL ?? '/api'

export type FieldErrors = Record<string, string[]>

export class ApiError extends Error {
  /** HTTP status, or 0 when the request never reached the server. */
  readonly status: number
  readonly fieldErrors: FieldErrors

  constructor(status: number, message: string, fieldErrors: FieldErrors = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fieldErrors = fieldErrors
  }

  get isNotFound(): boolean {
    return this.status === 404
  }
}

interface ErrorBody {
  message?: unknown
  errors?: unknown
}

export async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')
  if (init.body !== undefined) {
    headers.set('Content-Type', 'application/json')
  }

  let response: Response
  try {
    response = await fetch(`${BASE_URL}${path}`, { ...init, headers })
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error
    }
    throw new ApiError(0, 'We could not reach the server. Check your connection and try again.')
  }

  const body: unknown = await response.json().catch(() => null)

  if (!response.ok) {
    const { message, errors } = (body ?? {}) as ErrorBody
    throw new ApiError(
      response.status,
      typeof message === 'string' ? message : 'Something went wrong. Please try again.',
      isFieldErrors(errors) ? errors : {},
    )
  }

  return body as T
}

function isFieldErrors(value: unknown): value is FieldErrors {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}
