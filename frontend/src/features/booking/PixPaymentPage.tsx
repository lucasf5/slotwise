import { useQueryClient } from '@tanstack/react-query'
import { QRCodeSVG } from 'qrcode.react'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { Button } from '@/components/Button'
import { capitalize, formatDate, formatMoney, formatTime } from '@/lib/format'
import type { Booking, Tenant } from '@/lib/types'
import { useBooking, useSimulatePayment, useStorefront } from './queries'
import { useCountdown } from './useCountdown'

export function PixPaymentPage() {
  const { slug = '', bookingId = '' } = useParams()
  const storefront = useStorefront(slug)
  const booking = useBooking(slug, bookingId)

  if (booking.isError) {
    return <main className="mx-auto max-w-xl px-5 py-16 text-lg">Não encontramos este agendamento.</main>
  }

  if (!booking.data || !storefront.data) {
    return <main className="mx-auto max-w-xl px-5 py-16 text-forest-soft">Carregando…</main>
  }

  return (
    <main className="mx-auto max-w-xl px-5 py-10 sm:py-16">
      <Link to={`/b/${slug}`} className="text-forest-soft underline-offset-4 hover:underline">
        {storefront.data.tenant.name}
      </Link>
      <BookingOutcome slug={slug} booking={booking.data} tenant={storefront.data.tenant} />
    </main>
  )
}

function BookingOutcome({ slug, booking, tenant }: { slug: string; booking: Booking; tenant: Tenant }) {
  const when = capitalize(`${formatDate(booking.starts_at, tenant.timezone, { weekday: 'long', month: 'long' })}, ${formatTime(booking.starts_at, tenant.timezone)}`)

  if (booking.status === 'confirmed') {
    return (
      <section className="mt-8" aria-live="polite">
        <h1 className="text-4xl font-bold tracking-tight">Horário confirmado</h1>
        <p className="mt-3 text-lg">{when}</p>
        <p className="mt-1 text-forest-soft">
          {booking.service?.name} com {booking.professional?.name}. Enviamos a confirmação no seu WhatsApp e um lembrete na véspera.
        </p>
      </section>
    )
  }

  if (booking.status !== 'pending_payment') {
    return (
      <section className="mt-8" aria-live="polite">
        <h1 className="text-4xl font-bold tracking-tight">O prazo do Pix acabou</h1>
        <p className="mt-3 text-forest-soft">O horário foi liberado. Se ainda estiver livre, você pode reservar de novo.</p>
        <Link to={`/b/${slug}`} className="mt-6 inline-block rounded-md bg-forest px-4 py-2.5 font-medium text-mist">
          Escolher outro horário
        </Link>
      </section>
    )
  }

  return <PendingPix slug={slug} booking={booking} when={when} />
}

function PendingPix({ slug, booking, when }: { slug: string; booking: Booking; when: string }) {
  const queryClient = useQueryClient()
  const simulate = useSimulatePayment(slug, booking.id)
  const remaining = useCountdown(booking.payment?.expires_at)
  const [copied, setCopied] = useState(false)
  const code = booking.payment?.pix_code ?? ''

  const copy = async () => {
    await navigator.clipboard.writeText(code)
    setCopied(true)
    window.setTimeout(() => setCopied(false), 2500)
  }

  const minutes = String(Math.floor(remaining / 60)).padStart(2, '0')
  const seconds = String(remaining % 60).padStart(2, '0')

  return (
    <section className="mt-8">
      <h1 className="text-4xl font-bold tracking-tight">Pague com Pix para confirmar</h1>
      <p className="mt-3 text-lg">{when}</p>
      <p className="text-forest-soft">
        {booking.service?.name} com {booking.professional?.name}
      </p>

      <div className="mt-8 grid gap-6 rounded-xl bg-white p-6 ring-1 ring-line sm:grid-cols-[auto_1fr] sm:items-center">
        <QRCodeSVG value={code} size={176} marginSize={0} fgColor="#123524" title="QR Code Pix" className="mx-auto" />
        <div>
          <p className="text-3xl font-bold tabular-nums">{formatMoney(booking.price_cents)}</p>
          <p className="mt-1 text-forest-soft" aria-live="off">
            Reservado por <span className="font-semibold tabular-nums text-forest">{minutes}:{seconds}</span>
          </p>
          <Button variant="quiet" className="mt-4 w-full" onClick={copy}>
            {copied ? 'Código copiado' : 'Copiar código Pix'}
          </Button>
        </div>
      </div>

      <p className="mt-4 text-sm text-forest-soft" aria-live="polite">
        Assim que o pagamento cair, esta página confirma sozinha.
      </p>

      <div className="mt-10 border-t border-dashed border-line pt-6">
        <p className="text-sm text-forest-soft">Ambiente de demonstração: nenhum pagamento real é feito.</p>
        <Button
          variant="quiet"
          className="mt-3"
          busy={simulate.isPending}
          onClick={async () => {
            const updated = await simulate.mutateAsync()
            queryClient.setQueryData(['booking', slug, booking.id], updated)
          }}
        >
          Simular pagamento
        </Button>
      </div>
    </section>
  )
}
