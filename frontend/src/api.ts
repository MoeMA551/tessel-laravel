export type Role = 'EMPLOYEE' | 'MANAGER'

export type Me = {
  id: number
  fullName: string
  email: string
  role: Role
  teamName: string
}

export type EmployeeHome = {
  fullName: string
  teamName: string
  managerName: string | null
}

export type TeamMember = {
  id: number
  fullName: string
  email: string
}

export type Team = {
  teamName: string
  members: TeamMember[]
}

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}

// Spring Security puts a CSRF token in the XSRF-TOKEN cookie.
// We send it back in a header on every request that changes something.
function readCsrfToken(): string | null {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : null
}

async function ensureCsrfToken(): Promise<string | null> {
  if (!readCsrfToken()) {
    await fetch('/api/health', { credentials: 'same-origin' }) // any response sets the cookie
  }
  return readCsrfToken()
}

async function send(path: string, init: RequestInit = {}): Promise<Response> {
  const method = init.method ?? 'GET'
  const headers = new Headers(init.headers)
  if (method !== 'GET') {
    const token = await ensureCsrfToken()
    if (token) headers.set('X-XSRF-TOKEN', token)
  }
  return fetch(path, { ...init, method, headers, credentials: 'same-origin' })
}

async function getJson<T>(path: string): Promise<T> {
  const response = await send(path)
  if (!response.ok) throw new ApiError(response.status, `${path} returned ${response.status}`)
  return (await response.json()) as T
}

export async function login(email: string, password: string): Promise<Me> {
  const response = await send('/api/auth/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ username: email, password }),
  })
  if (response.status === 401) throw new ApiError(401, 'Wrong email or password')
  if (!response.ok) throw new ApiError(response.status, 'Login failed, please try again')
  return (await response.json()) as Me
}

export async function logout(): Promise<void> {
  await send('/api/auth/logout', { method: 'POST' })
}

/** The logged-in user, or null if nobody is logged in. */
export async function fetchMe(): Promise<Me | null> {
  const response = await send('/api/auth/me')
  if (response.status === 401) return null
  if (!response.ok) throw new ApiError(response.status, `/api/auth/me returned ${response.status}`)
  return (await response.json()) as Me
}

export const fetchEmployeeHome = () => getJson<EmployeeHome>('/api/employee/home')
export const fetchTeam = () => getJson<Team>('/api/manager/team')
