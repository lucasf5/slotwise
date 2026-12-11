import { useState } from 'react'
import { useOutletContext } from 'react-router'
import { Button } from '@/components/Button'
import { StatusBadge } from '@/components/StatusBadge'
import { ApiError } from '@/lib/api'
import { formatDate, formatMoney, formatTime } from '@/lib/format'
import type { BookingStatus, User } from '@/lib/types'
import { useBookings, useCancelBooking } from './queries'

const FILTERS: { value: BookingStatus | 'all'; label: string }[] = [
  { value: 'all', label: 'Todos' },
  { value: 'confirmed', label: 'Confirmados' },
  { value: 'pending_payment', label: 'Aguardando Pix' },
  { value: 'cancelled', label: 'Cancelados' },
]

export function AgendaPage() {
  const user = useOutletContext<User>()
  const timeZone = user.tenant?.timezone ?? 'America/Sao_Paulo'
  const [status, setStatus] = useState<BookingStatus | 'all'>('all')
  const [page, setPage] = useState(1)
  const bookings = useBookings(status, page)
  const cancel = useCancelBooking()

  return (
    <div className="max-w-5xl">
      <h1 className="text-3xl font-bold tracking-tight">Agenda</h1>

      <div role="group" aria-label="Filtrar por status" className="mt-6 flex flex-wrap gap-2">
        {FILTERS.map((filter) => (
          <Button
            key={filter.value}
            variant={status === filter.value ? 'primary' : 'quiet'}
            aria-pressed={status === filter.value}
            onClick={() => {
              setStatus(filter.value)
              setPage(1)
            }}
          >
            {filter.label}
          </Button>
        ))}
      </div>

      {cancel.error instanceof ApiError && (
        <p role="alert" className="mt-4 text-rust">
          {cancel.error.firstError()}
        </p>
      )}

      <div className="mt-6 overflow-x-auto">
        <table className="w-full min-w-[720px] text-left">
          <thead className="border-b border-line text-sm text-forest-soft">
            <tr>
              <th className="py-2 pr-4 font-normal">Quando</th>
              <th className="py-2 pr-4 font-normal">Cliente</th>
              <th className="py-2 pr-4 font-normal">Serviço</th>
              <th className="py-2 pr-4 font-normal">Valor</th>
              <th className="py-2 pr-4 font-normal">Status</th>
              <th className="py-2 font-normal">
                <span className="sr-only">Ações</span>
              </th>
            </tr>
          </thead>
          <tbody className="divide-y divide-line">
            {bookings.data?.data.map((booking) => (
              <tr key={booking.id}>
                <td className="py-3 pr-4 whitespace-nowrap">
                  <span className="font-semibold tabular-nums">{formatTime(booking.starts_at, timeZone)}</span>{' '}
                  <span className="text-forest-soft">{formatDate(booking.starts_at, timeZone)}</span>
                </td>
                <td className="py-3 pr-4">
                  <span className="block">{booking.customer?.name}</span>
                  <span className="text-sm text-forest-soft tabular-nums">{booking.customer?.phone}</span>
                </td>
                <td className="py-3 pr-4">
                  <span className="block">{booking.service?.name}</span>
                  <span className="text-sm text-forest-soft">{booking.professional?.name}</span>
                </td>
                <td className="py-3 pr-4 tabular-nums">{formatMoney(booking.price_cents)}</td>
                <td className="py-3 pr-4">
                  <StatusBadge status={booking.payment?.status === 'refund_pending' ? 'refund_pending' : booking.status} />
                </td>
                <td className="py-3 text-right">
                  {(booking.status === 'confirmed' || booking.status === 'pending_payment') && (
                    <Button
                      variant="danger"
                      busy={cancel.isPending && cancel.variables === booking.id}
                      onClick={() => {
                        if (window.confirm(`Cancelar o horário de ${booking.customer?.name}?`)) cancel.mutate(booking.id)
                      }}
                    >
                      Cancelar
                    </Button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
        {bookings.data?.data.length === 0 && <p className="py-10 text-forest-soft">Nenhum agendamento com este filtro.</p>}
      </div>

      {bookings.data && bookings.data.meta.last_page > 1 && (
        <nav aria-label="Paginação" className="mt-6 flex items-center gap-3">
          <Button variant="quiet" disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>
            Anterior
          </Button>
          <span className="text-forest-soft tabular-nums">
            {page} de {bookings.data.meta.last_page}
          </span>
          <Button variant="quiet" disabled={page >= bookings.data.meta.last_page} onClick={() => setPage((value) => value + 1)}>
            Próxima
          </Button>
        </nav>
      )}
    </div>
  )
}
