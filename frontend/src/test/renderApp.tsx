import { render } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useEffect } from 'react'
import { MemoryRouter, useLocation } from 'react-router'
import { App } from '../App'

function LocationProbe({ onChange }: { onChange: (location: string) => void }) {
  const { pathname, search } = useLocation()

  useEffect(() => {
    onChange(`${pathname}${search}`)
  }, [pathname, search, onChange])

  return null
}

/** Mounts the whole app (layout, routes, pages) at `path`, as a user would land on it. */
export function renderApp(path = '/') {
  const user = userEvent.setup()
  let currentLocation = path
  const trackLocation = (location: string) => {
    currentLocation = location
  }

  const result = render(
    <MemoryRouter initialEntries={[path]}>
      <App />
      <LocationProbe onChange={trackLocation} />
    </MemoryRouter>,
  )

  return { ...result, user, location: () => currentLocation }
}
