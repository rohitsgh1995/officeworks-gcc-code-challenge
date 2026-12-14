import { useRef, useState, type FormEvent } from 'react'
import { createSearchParams, useNavigate, useSearchParams } from 'react-router'

export function SearchForm() {
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const currentQuery = params.get('q') ?? ''
  const [term, setTerm] = useState(currentQuery)
  const [syncedQuery, setSyncedQuery] = useState(currentQuery)
  const inputRef = useRef<HTMLInputElement>(null)

  // Keep the box in step with the URL (back/forward, links) without an effect.
  if (currentQuery !== syncedQuery) {
    setSyncedQuery(currentQuery)
    setTerm(currentQuery)
  }

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const trimmed = term.trim()

    if (trimmed === '') {
      inputRef.current?.focus()
      return
    }

    navigate({ pathname: '/search', search: `?${createSearchParams({ q: trimmed })}` })
  }

  return (
    <form role="search" className="search-form" onSubmit={handleSubmit}>
      <label htmlFor="search-term" className="visually-hidden">
        Search products
      </label>
      <input
        ref={inputRef}
        id="search-term"
        type="search"
        name="q"
        value={term}
        onChange={(event) => setTerm(event.target.value)}
        placeholder="Search products"
        maxLength={100}
        autoComplete="off"
      />
      <button type="submit" className="button">
        Search
      </button>
    </form>
  )
}
