import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.tsx'
import { loadVeratagAdminConfig } from './app/config/loadVeratagAdminConfig'
import { cmsText } from './app/config/cmsText'

const rootElement = document.getElementById('veratag-admin-root')

if (rootElement === null) throw new Error('Missing administration root.')

document.title = cmsText.documentTitle
try {
  loadVeratagAdminConfig()
  createRoot(rootElement).render(
    <StrictMode>
      <App />
    </StrictMode>,
  )
} catch (error: unknown) {
  rootElement.textContent =
    error instanceof Error ? error.message : 'Cannot initialize administration.'
}
