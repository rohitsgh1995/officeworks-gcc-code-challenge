import { afterEach, describe, expect, it, vi } from 'vitest'
import { ApiError, request } from './client'

function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
}

describe('request', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('calls the API under /api and returns the parsed body', async () => {
    const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ data: [1, 2] }))
    vi.stubGlobal('fetch', fetchMock)

    await expect(request('/products')).resolves.toEqual({ data: [1, 2] })

    const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit]
    expect(url).toBe('/api/products')
    expect(new Headers(init.headers).get('Accept')).toBe('application/json')
  })

  it('sends JSON bodies with a JSON content type', async () => {
    const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ message: 'ok' }, 202))
    vi.stubGlobal('fetch', fetchMock)

    await request('/enquiries', { method: 'POST', body: '{}' })

    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit]
    expect(new Headers(init.headers).get('Content-Type')).toBe('application/json')
  })

  it('turns validation failures into an ApiError carrying the field errors', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(jsonResponse({ message: 'Invalid.', errors: { email: ['Bad email.'] } }, 422)),
    )

    const error = await request('/enquiries').catch((e: unknown) => e)

    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({ status: 422, message: 'Invalid.', fieldErrors: { email: ['Bad email.'] } })
  })

  it('falls back to a generic message when the error body is not JSON', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('<html>Bad gateway</html>', { status: 502 })))

    await expect(request('/products')).rejects.toMatchObject({
      status: 502,
      message: 'Something went wrong. Please try again.',
    })
  })

  it('reports a network failure as status 0', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    await expect(request('/products')).rejects.toMatchObject({ status: 0 })
  })

  it('lets aborts through untouched so callers can ignore them', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new DOMException('Aborted', 'AbortError')))

    await expect(request('/products')).rejects.toMatchObject({ name: 'AbortError' })
  })
})
