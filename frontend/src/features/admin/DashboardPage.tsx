import { useOutletContext } from 'react-router'
import { capitalize, formatDate, formatMoney, formatTime } from '@/lib/format'
import type { User } from '@/lib/types'
import { useDashboard } from './queries'

const TEMPLATE_LABELS: Record<string, string> = {
  booking_confirmed: 'Confirmação',
  booking_reminder: 'Lembrete',
}

export function DashboardPage() {
  const user = useOutletContext<User>()
  const dashboard = useDashboard()
  const timeZone = user.tenant?.timezone ?? 'America/Sao_Paulo'

  if (!dashboard.data) return <p className="text-forest-soft">Carregando…</p>

  const data = dashboard.data

  return (
    <div className="max-w-5xl">
      <h1 className="text-3xl font-bold tracking-tight">Visão geral</h1>

      <section aria-label="Resultados" className="mt-8 rounded-xl bg-forest p-6 text-mist sm:p-8">
        <p className="opacity-70">Recebido no mês via Pix</p>
        <p className="mt-1 text-5xl font-bold tracking-tight tabular-nums sm:text-6xl">{formatMoney(data.revenue_month_cents)}</p>
        <dl className="mt-8 grid grid-cols-3 gap-4 border-t border-mist/15 pt-5">
          <Metric label="Atendimentos hoje" value={data.bookings_today} />
          <Metric label="Pix aguardando" value={data.pending_payments} />
          <Metric label="Estornos a fazer" value={data.refunds_pending} alert={data.refunds_pending > 0} />
        </dl>
      </section>

      <div className="mt-10 grid gap-10 lg:grid-cols-[1fr_320px]">
        <section aria-labelledby="upcoming">
          <h2 id="upcoming" className="mb-4 text-xl font-semibold">Próximos atendimentos</h2>
          {data.upcoming.length === 0 ? (
            <p className="text-forest-soft">Nenhum atendimento confirmado por enquanto. Compartilhe sua página de agendamento com os clientes.</p>
          ) : (
            <ol className="divide-y divide-line border-y border-line">
              {data.upcoming.map((booking) => (
                <li key={booking.id} className="grid grid-cols-[72px_1fr_auto] items-baseline gap-4 py-3">
                  <span className="text-2xl font-semibold tabular-nums">{formatTime(booking.starts_at, timeZone)}</span>
                  <span className="min-w-0">
                    <span className="block truncate font-medium">{booking.customer?.name}</span>
                    <span className="block truncate text-sm text-forest-soft">
                      {booking.service?.name} com {booking.professional?.name}
                    </span>
                  </span>
                  <span className="text-sm text-forest-soft">{capitalize(formatDate(booking.starts_at, timeZone, { weekday: 'short' }))}</span>
                </li>
              ))}
            </ol>
          )}
        </section>

        <section aria-labelledby="messages">
          <h2 id="messages" className="mb-4 text-xl font-semibold">Mensagens enviadas</h2>
          {data.recent_messages.length === 0 ? (
            <p className="text-forest-soft">As confirmações e lembretes de WhatsApp aparecem aqui.</p>
          ) : (
            <ul className="grid gap-3">
              {data.recent_messages.map((message) => (
                <li key={message.id} className="rounded-lg bg-white p-4 text-sm ring-1 ring-line">
                  <p className="flex justify-between gap-2 text-forest-soft">
                    <span>{TEMPLATE_LABELS[message.template] ?? message.template}</span>
                    <span className="tabular-nums">{message.recipient}</span>
                  </p>
                  <p className="mt-2">{message.body}</p>
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>

    </div>
  )
}

function Metric({ label, value, alert = false }: { label: string; value: number; alert?: boolean }) {
  return (
    <div>
      <dt className="text-sm opacity-70">{label}</dt>
      <dd className={`text-3xl font-semibold tabular-nums ${alert ? 'text-amber' : ''}`}>{value}</dd>
    </div>
  )
}
