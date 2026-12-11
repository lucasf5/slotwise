export class ApiError extends Error {
  readonly status: number
  readonly errors: Record<string, string[]>

  constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }

  firstError(): string {
    return Object.values(this.errors)[0]?.[0] ?? this.message
  }
}

const MUTATING = new Set(['POST', 'PUT', 'PATCH', 'DELETE'])

function readCookie(name: string): string | null {
  const match = document.cookie.split('; ').find((entry) => entry.startsWith(`${name}=`))
  return match ? decodeURIComponent(match.slice(name.length + 1)) : null
}

async function ensureCsrfCookie(): Promise<void> {
  if (readCookie('XSRF-TOKEN')) return
  await fetch('/sanctum/csrf-cookie', { credentials: 'include' })
}

export async function api<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? 'GET').toUpperCase()
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')

  if (init.body !== undefined) headers.set('Content-Type', 'application/json')

  if (MUTATING.has(method)) {
    await ensureCsrfCookie()
    const token = readCookie('XSRF-TOKEN')
    if (token) headers.set('X-XSRF-TOKEN', token)
  }

  const response = await fetch(`/api${path}`, { ...init, method, headers, credentials: 'include' })

  if (response.status === 204) return undefined as T

  const body: unknown = await response.json().catch(() => null)

  if (!response.ok) {
    const payload = (body ?? {}) as { message?: string; errors?: Record<string, string[]> }
    throw new ApiError(response.status, payload.message ?? 'Não foi possível concluir a operação.', payload.errors)
  }

  return body as T
}

export const json = (data: unknown): string => JSON.stringify(data)
