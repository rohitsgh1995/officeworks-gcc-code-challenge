import type { ReactNode } from 'react'
import { ApiError } from '../api/client'
import type { AsyncState } from '../hooks/useAsync'

interface Props<T> {
  state: AsyncState<T> & { retry: () => void }
  children: (data: T) => ReactNode
  /** Rendered instead of the generic error when the API answers 404. */
  notFound?: ReactNode
}

export function AsyncContent<T>({ state, children, notFound }: Props<T>) {
  if (state.status === 'loading') {
    return (
      <p className="status" role="status">
        Loading…
      </p>
    )
  }

  if (state.status === 'error') {
    if (notFound && state.error instanceof ApiError && state.error.isNotFound) {
      return notFound
    }

    return (
      <div className="status status--error" role="alert">
        <p>{state.error.message}</p>
        <button type="button" className="button button--secondary" onClick={state.retry}>
          Try again
        </button>
      </div>
    )
  }

  return children(state.data)
}
