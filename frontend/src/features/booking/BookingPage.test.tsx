import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { BookingPage } from './BookingPage'

const storefront = {
  data: {
    tenant: { name: 'Studio Aurora', slug: 'studio-aurora', timezone: 'America/Fortaleza', currency: 'BRL', city: 'Fortaleza' },
    services: [
      { id: 1, name: 'Corte feminino', description: null, duration_minutes: 60, price_cents: 12000, is_active: true, professional_ids: [7] },
    ],
    professionals: [{ id: 7, name: 'Ana Ribeiro', is_active: true }],
  },
}

type Handler = (url: string, init?: RequestInit) => { status: number; body?: unknown }

function mockFetch(handler: Handler) {
  return vi.spyOn(globalThis, 'fetch').mockImplementation(async (input, init) => {
    const { status, body } = handler(String(input), init)
    return new Response(body === undefined ? null : JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
  })
}

function renderPage() {
  const router = createMemoryRouter(
    [
      { path: '/b/:slug', element: <BookingPage /> },
      { path: '/b/:slug/agendamento/:bookingId', element: <p>Página do Pix</p> },
    ],
    { initialEntries: ['/b/studio-aurora'] },
  )
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  render(
    <QueryClientProvider client={client}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

async function chooseSlot() {
  const user = userEvent.setup()
  await user.click(await screen.findByRole('button', { name: /Corte feminino/ }))
  const days = within(screen.getByRole('list', { name: 'Datas' })).getAllByRole('button')
  await user.click(days[1] as HTMLElement)
  await user.click(await screen.findByRole('button', { name: '09:00' }))
  return user
}

describe('BookingPage', () => {
  beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=test-token'
  })

  afterEach(() => vi.restoreAllMocks())

  it('walks the customer from service to Pix', async () => {
    const fetchMock = mockFetch((url, init) => {
      if (url.includes('/slots')) return { status: 200, body: { data: ['2030-03-05T12:00:00+00:00'] } }
      if (init?.method === 'POST') return { status: 201, body: { data: { id: 'abc-123' } } }
      return { status: 200, body: storefront }
    })
    renderPage()

    const user = await chooseSlot()

    expect(screen.getByRole('button', { name: 'Ana Ribeiro' })).toHaveAttribute('aria-pressed', 'true')
    expect(screen.getByRole('complementary')).toHaveTextContent('R$')

    await user.type(screen.getByLabelText('Nome'), 'Maria Souza')
    await user.type(screen.getByLabelText('E-mail'), 'maria@example.com')
    await user.type(screen.getByLabelText('Celular (WhatsApp)'), '+55 85 99999-0000')
    await user.click(screen.getByRole('button', { name: 'Reservar e pagar com Pix' }))

    expect(await screen.findByText('Página do Pix')).toBeInTheDocument()

    const [, init] = fetchMock.mock.calls.find(([, options]) => options?.method === 'POST') ?? []
    expect(JSON.parse(String(init?.body))).toEqual({
      service_id: 1,
      professional_id: 7,
      starts_at: '2030-03-05T12:00:00+00:00',
      customer: { name: 'Maria Souza', email: 'maria@example.com', phone: '+5585999990000' },
    })
    expect(new Headers(init?.headers).get('X-XSRF-TOKEN')).toBe('test-token')
  })

  it('validates the customer details before calling the API', async () => {
    const fetchMock = mockFetch((url) =>
      url.includes('/slots') ? { status: 200, body: { data: ['2030-03-05T12:00:00+00:00'] } } : { status: 200, body: storefront },
    )
    renderPage()

    const user = await chooseSlot()
    await user.click(screen.getByRole('button', { name: 'Reservar e pagar com Pix' }))

    expect(await screen.findByText('Informe seu nome.')).toBeInTheDocument()
    expect(screen.getByText('Informe o celular com DDD.')).toBeInTheDocument()
    expect(fetchMock.mock.calls.some(([, options]) => options?.method === 'POST')).toBe(false)
  })

  it('asks for another time when the slot was just taken', async () => {
    mockFetch((url, init) => {
      if (url.includes('/slots')) return { status: 200, body: { data: ['2030-03-05T12:00:00+00:00'] } }
      if (init?.method === 'POST') return { status: 409, body: { message: 'This time slot is no longer available.' } }
      return { status: 200, body: storefront }
    })
    renderPage()

    const user = await chooseSlot()
    await user.type(screen.getByLabelText('Nome'), 'Maria Souza')
    await user.type(screen.getByLabelText('E-mail'), 'maria@example.com')
    await user.type(screen.getByLabelText('Celular (WhatsApp)'), '85999990000')
    await user.click(screen.getByRole('button', { name: 'Reservar e pagar com Pix' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Esse horário acabou de ser reservado')
  })

  it('explains when the storefront does not exist', async () => {
    mockFetch(() => ({ status: 404, body: { message: 'Not found' } }))
    renderPage()

    expect(await screen.findByText(/Não encontramos esta agenda/)).toBeInTheDocument()
  })
})
