import { useCallback, useEffect, useEffectEvent, useState } from 'react'

export type AsyncState<T> =
  | { status: 'loading' }
  | { status: 'success'; data: T }
  | { status: 'error'; error: Error }

interface Settled<T> {
  requestKey: string
  state: AsyncState<T>
}

/**
 * Loads data for `key` and reloads whenever the key changes. Stale responses are
 * dropped by aborting the previous request, so fast navigation can't show the wrong page.
 */
export function useAsync<T>(
  key: string,
  load: (signal: AbortSignal) => Promise<T>,
): AsyncState<T> & { retry: () => void } {
  const [attempt, setAttempt] = useState(0)
  const [settled, setSettled] = useState<Settled<T> | null>(null)
  const requestKey = `${key}#${attempt}`
  const runLoad = useEffectEvent(load)

  useEffect(() => {
    const controller = new AbortController()

    runLoad(controller.signal).then(
      (data) => {
        if (!controller.signal.aborted) {
          setSettled({ requestKey, state: { status: 'success', data } })
        }
      },
      (error: unknown) => {
        if (!controller.signal.aborted) {
          const normalised = error instanceof Error ? error : new Error(String(error))
          setSettled({ requestKey, state: { status: 'error', error: normalised } })
        }
      },
    )

    return () => controller.abort()
  }, [requestKey])

  const retry = useCallback(() => setAttempt((n) => n + 1), [])

  // Anything settled for a previous key is stale: show loading until the new request lands.
  const state: AsyncState<T> = settled?.requestKey === requestKey ? settled.state : { status: 'loading' }

  return { ...state, retry }
}
