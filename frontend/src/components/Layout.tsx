import { Link, NavLink, Outlet } from 'react-router'
import { getCategories } from '../api/catalogue'
import { useAsync } from '../hooks/useAsync'
import { SearchForm } from './SearchForm'

export function Layout() {
  // The nav is a convenience: if categories fail to load, the rest of the page still works.
  const categories = useAsync('categories', getCategories)

  return (
    <>
      <a href="#main" className="skip-link">
        Skip to content
      </a>
      <header className="site-header">
        <div className="site-header__inner">
          <Link to="/" className="site-header__brand">
            Product Catalogue
          </Link>
          <SearchForm />
        </div>
        {categories.status === 'success' && categories.data.length > 0 && (
          <nav aria-label="Categories" className="category-nav">
            <ul>
              {categories.data.map((category) => (
                <li key={category.slug}>
                  <NavLink to={`/categories/${category.slug}`}>{category.name}</NavLink>
                </li>
              ))}
            </ul>
          </nav>
        )}
      </header>
      <main id="main" className="site-main" tabIndex={-1}>
        <Outlet />
      </main>
    </>
  )
}
