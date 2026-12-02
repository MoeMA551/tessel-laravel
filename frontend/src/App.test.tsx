import { afterEach, describe, expect, it, vi } from 'vitest'
import { fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import App from './App.tsx'
import { AuthProvider } from './auth/AuthProvider.tsx'

type Reply = { status: number; body?: unknown }

// Fake server: answers "METHOD /path" with a status and JSON body
function mockApi(routes: Record<string, Reply>) {
  const fetchMock = vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
    const url = typeof input === 'string' ? input : input.toString()
    const reply = routes[`${init?.method ?? 'GET'} ${url}`] ?? { status: 404 }
    return Promise.resolve({
      ok: reply.status >= 200 && reply.status < 300,
      status: reply.status,
      json: () => Promise.resolve(reply.body),
    } as Response)
  })
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

function renderAt(path: string) {
  return render(
    <MemoryRouter initialEntries={[path]}>
      <AuthProvider>
        <App />
      </AuthProvider>
    </MemoryRouter>,
  )
}

const kenji = { id: 2, fullName: 'Kenji Sato', email: 'kenji.sato@example.com', role: 'EMPLOYEE', teamName: 'Front Desk' }
const aiko = { id: 1, fullName: 'Aiko Tanaka', email: 'aiko.tanaka@example.com', role: 'MANAGER', teamName: 'Front Desk' }

describe('App', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('sends people who are not logged in to the login page', async () => {
    mockApi({ 'GET /api/auth/me': { status: 401 } })
    renderAt('/manager')
    expect(await screen.findByText('Sign in to your account')).toBeInTheDocument()
  })

  it('sends an employee who opens /manager to their own home', async () => {
    mockApi({
      'GET /api/auth/me': { status: 200, body: kenji },
      'GET /api/employee/home': {
        status: 200,
        body: { fullName: 'Kenji Sato', teamName: 'Front Desk', managerName: 'Aiko Tanaka' },
      },
    })
    renderAt('/manager')
    expect(await screen.findByText('Hi, Kenji')).toBeInTheDocument()
    expect(screen.getByText('Manager: Aiko Tanaka')).toBeInTheDocument()
  })

  it('shows a manager their team', async () => {
    mockApi({
      'GET /api/auth/me': { status: 200, body: aiko },
      'GET /api/manager/team': {
        status: 200,
        body: { teamName: 'Front Desk', members: [{ id: 2, fullName: 'Kenji Sato', email: 'kenji.sato@example.com' }] },
      },
    })
    renderAt('/')
    expect(await screen.findByText('Front Desk team')).toBeInTheDocument()
    expect(screen.getByText('Kenji Sato')).toBeInTheDocument()
    expect(screen.getByText('1 person')).toBeInTheDocument()
  })

  it('shows an error for a wrong password', async () => {
    mockApi({
      'GET /api/auth/me': { status: 401 },
      'POST /api/auth/login': { status: 401, body: { error: 'Wrong email or password' } },
    })
    renderAt('/login')
    fireEvent.change(await screen.findByLabelText(/Email/), { target: { value: 'aiko.tanaka@example.com' } })
    fireEvent.change(screen.getByLabelText(/Password/), { target: { value: 'wrong' } })
    fireEvent.click(screen.getByRole('button', { name: 'Sign in' }))
    expect(await screen.findByText('Wrong email or password')).toBeInTheDocument()
  })

  it('logs in with a demo button and opens the right home', async () => {
    mockApi({
      'GET /api/auth/me': { status: 401 },
      'POST /api/auth/login': { status: 200, body: aiko },
      'GET /api/manager/team': { status: 200, body: { teamName: 'Front Desk', members: [] } },
    })
    renderAt('/login')
    fireEvent.click(await screen.findByRole('button', { name: 'Manager — Aiko Tanaka' }))
    expect(await screen.findByText('Front Desk team')).toBeInTheDocument()
  })
})
