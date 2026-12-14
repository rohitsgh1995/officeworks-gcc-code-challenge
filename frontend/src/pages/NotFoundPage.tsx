import { Link } from 'react-router'
import { useDocumentTitle } from '../hooks/useDocumentTitle'

export function NotFoundPage({ title = 'Page not found' }: { title?: string }) {
  useDocumentTitle(title)

  return (
    <>
      <h1>{title}</h1>
      <p>
        It may have been removed, or the link may be wrong. <Link to="/">Back to the home page</Link>
      </p>
    </>
  )
}
