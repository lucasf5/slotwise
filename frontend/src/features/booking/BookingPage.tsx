import { zodResolver } from '@hookform/resolvers/zod'
import type { ReactNode } from 'react'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useNavigate, useParams } from 'react-router'
import { z } from 'zod'
import { Button } from '@/components/Button'
import { Field } from '@/components/Field'
import { ApiError } from '@/lib/api'
import { capitalize, formatDate, formatDuration, formatMoney, formatTime } from '@/lib/format'
import type { Professional, Service, Tenant } from '@/lib/types'
import { DayPicker } from './DayPicker'
import { useCreateBooking, useSlots, useStorefront } from './queries'
import { SlotGrid } from './SlotGrid'

const customerSchema = z.object({
  name: z.string().trim().min(2, 'Informe seu nome.'),
  email: z.email('Informe um e-mail válido.'),
  phone: z
    .string()
    .transform((value) => value.replace(/[^\d+]/g, ''))
    .pipe(z.string().regex(/^\+?[1-9]\d{9,14}$/, 'Informe o celular com DDD.')),
})

type CustomerInput = z.input<typeof customerSchema>
type CustomerOutput = z.output<typeof customerSchema>

export function BookingPage() {
  const { slug = '' } = useParams()
  const storefront = useStorefront(slug)

  if (storefront.isPending) return <PageShell>Carregando agenda…</PageShell>
  if (storefront.isError) {
    return <PageShell>Não encontramos esta agenda. Confira o endereço com o estabelecimento.</PageShell>
  }

  return <BookingFlow slug={slug} tenant={storefront.data.tenant} services={storefront.data.services} professionals={storefront.data.professionals} />
}

function PageShell({ children }: { children: ReactNode }) {
  return <main className="mx-auto max-w-5xl px-5 py-16 text-lg text-forest-soft">{children}</main>
}

interface BookingFlowProps {
  slug: string
  tenant: Tenant
  services: Service[]
  professionals: Professional[]
}

function BookingFlow({ slug, tenant, services, professionals }: BookingFlowProps) {
  const navigate = useNavigate()
  const [serviceId, setServiceId] = useState<number | null>(null)
  const [professionalId, setProfessionalId] = useState<number | null>(null)
  const [day, setDay] = useState<string | null>(null)
  const [slot, setSlot] = useState<string | null>(null)
  const [slotTaken, setSlotTaken] = useState(false)

  const service = services.find((item) => item.id === serviceId) ?? null
  const professional = professionals.find((item) => item.id === professionalId) ?? null
  const eligible = professionals.filter((item) => service?.professional_ids?.includes(item.id))
  const slots = useSlots(slug, serviceId, professionalId, day)
  const createBooking = useCreateBooking(slug)

  const form = useForm<CustomerInput, unknown, CustomerOutput>({ resolver: zodResolver(customerSchema) })

  const chooseService = (id: number) => {
    setServiceId(id)
    const offered = services.find((item) => item.id === id)?.professional_ids ?? []
    setProfessionalId(offered.length === 1 ? (offered[0] ?? null) : null)
    setSlot(null)
  }

  const submit = form.handleSubmit(async (customer) => {
    if (!serviceId || !professionalId || !slot) return
    try {
      const booking = await createBooking.mutateAsync({ service_id: serviceId, professional_id: professionalId, starts_at: slot, customer })
      navigate(`/b/${slug}/agendamento/${booking.id}`)
    } catch (error) {
      if (error instanceof ApiError && error.status === 409) {
        setSlot(null)
        setSlotTaken(true)
        await slots.refetch()
      }
    }
  })

  const bookingError = createBooking.error instanceof ApiError && createBooking.error.status !== 409 ? createBooking.error : null

  return (
    <main className="mx-auto grid max-w-5xl gap-10 px-5 py-10 lg:grid-cols-[1fr_320px] lg:py-16">
      <div className="min-w-0">
        <header className="mb-10">
          <p className="text-forest-soft">{tenant.city}</p>
          <h1 className="text-4xl font-bold tracking-tight sm:text-5xl">{tenant.name}</h1>
        </header>

        <Step number={1} title="Serviço">
          <ul className="divide-y divide-line border-y border-line">
            {services.map((item) => (
              <li key={item.id}>
                <button
                  type="button"
                  aria-pressed={item.id === serviceId}
                  onClick={() => chooseService(item.id)}
                  className="flex w-full items-baseline justify-between gap-4 py-4 text-left aria-pressed:font-semibold"
                >
                  <span>
                    <span className="block text-lg">{item.name}</span>
                    <span className="text-sm text-forest-soft">{formatDuration(item.duration_minutes)}</span>
                  </span>
                  <span className="tabular-nums">{formatMoney(item.price_cents)}</span>
                </button>
              </li>
            ))}
          </ul>
        </Step>

        {service && (
          <Step number={2} title="Profissional">
            <div className="flex flex-wrap gap-2">
              {eligible.map((item) => (
                <Button
                  key={item.id}
                  variant={item.id === professionalId ? 'primary' : 'quiet'}
                  aria-pressed={item.id === professionalId}
                  onClick={() => {
                    setProfessionalId(item.id)
                    setSlot(null)
                  }}
                >
                  {item.name}
                </Button>
              ))}
            </div>
          </Step>
        )}

        {service && professional && (
          <Step number={3} title="Dia e horário">
            <DayPicker
              timeZone={tenant.timezone}
              selected={day}
              onSelect={(value) => {
                setDay(value)
                setSlot(null)
              }}
            />
            <div className="mt-5" aria-live="polite">
              {slotTaken && (
                <p role="alert" className="mb-4 text-rust">
                  Esse horário acabou de ser reservado por outra pessoa. Escolha outro.
                </p>
              )}
              {day === null ? (
                <p className="text-forest-soft">Escolha um dia para ver os horários.</p>
              ) : slots.isPending ? (
                <p className="text-forest-soft">Buscando horários…</p>
              ) : (
                <SlotGrid
                  slots={slots.data ?? []}
                  timeZone={tenant.timezone}
                  selected={slot}
                  onSelect={(value) => {
                    setSlot(value)
                    setSlotTaken(false)
                  }}
                />
              )}
            </div>
          </Step>
        )}

        {slot && (
          <Step number={4} title="Seus dados">
            <form onSubmit={submit} noValidate className="grid gap-4 sm:grid-cols-2">
              <Field label="Nome" autoComplete="name" className="sm:col-span-2" error={form.formState.errors.name?.message} {...form.register('name')} />
              <Field label="E-mail" type="email" autoComplete="email" error={form.formState.errors.email?.message} {...form.register('email')} />
              <Field
                label="Celular (WhatsApp)"
                type="tel"
                autoComplete="tel"
                placeholder="+55 85 99999-0000"
                hint="Enviamos a confirmação e o lembrete por aqui."
                error={form.formState.errors.phone?.message}
                {...form.register('phone')}
              />
              {bookingError && (
                <p role="alert" className="text-rust sm:col-span-2">
                  {bookingError.firstError()}
                </p>
              )}
              <Button type="submit" busy={createBooking.isPending} className="sm:col-span-2 sm:justify-self-start">
                Reservar e pagar com Pix
              </Button>
            </form>
          </Step>
        )}
      </div>

      <aside className="lg:sticky lg:top-10 lg:self-start">
        <Summary tenant={tenant} service={service} professional={professional} slot={slot} />
      </aside>
    </main>
  )
}

function Step({ number, title, children }: { number: number; title: string; children: ReactNode }) {
  return (
    <section className="mb-10" aria-labelledby={`step-${number}`}>
      <h2 id={`step-${number}`} className="mb-4 flex items-baseline gap-3 text-xl font-semibold">
        <span className="text-forest-soft tabular-nums">{number}.</span>
        {title}
      </h2>
      {children}
    </section>
  )
}

interface SummaryProps {
  tenant: Tenant
  service: Service | null
  professional: Professional | null
  slot: string | null
}

function Summary({ tenant, service, professional, slot }: SummaryProps) {
  return (
    <div className="rounded-xl bg-forest p-6 text-mist">
      <h2 className="text-sm opacity-70">Seu horário</h2>
      {slot ? (
        <p className="mt-2 text-6xl font-bold tracking-tight tabular-nums">{formatTime(slot, tenant.timezone)}</p>
      ) : (
        <p className="mt-2 text-6xl font-bold tracking-tight opacity-25">--:--</p>
      )}
      <p className="mt-1 opacity-80">{slot ? capitalize(formatDate(slot, tenant.timezone, { weekday: 'long', month: 'long' })) : 'Escolha um horário'}</p>
      <dl className="mt-6 grid gap-3 border-t border-mist/15 pt-4 text-sm">
        <div className="flex justify-between gap-4">
          <dt className="opacity-70">Serviço</dt>
          <dd className="text-right">{service?.name ?? '—'}</dd>
        </div>
        <div className="flex justify-between gap-4">
          <dt className="opacity-70">Profissional</dt>
          <dd className="text-right">{professional?.name ?? '—'}</dd>
        </div>
        <div className="flex justify-between gap-4 text-base font-semibold">
          <dt>Total</dt>
          <dd className="tabular-nums">{service ? formatMoney(service.price_cents) : '—'}</dd>
        </div>
      </dl>
    </div>
  )
}
