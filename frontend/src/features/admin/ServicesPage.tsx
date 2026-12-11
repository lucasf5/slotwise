import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useOutletContext } from 'react-router'
import { z } from 'zod'
import { Button } from '@/components/Button'
import { Field } from '@/components/Field'
import { ApiError } from '@/lib/api'
import { formatDuration, formatMoney } from '@/lib/format'
import type { Service, User } from '@/lib/types'
import { useDeleteService, useSaveService, useServices } from './queries'

const serviceSchema = z.object({
  name: z.string().trim().min(2, 'Informe o nome.'),
  description: z.string().trim().max(1000),
  duration_minutes: z.coerce.number<string>().int().min(5, 'Mínimo de 5 minutos.').max(480, 'Máximo de 8 horas.'),
  price: z.coerce.number<string>().min(1, 'Valor mínimo de R$ 1,00.'),
  is_active: z.boolean(),
})

type ServiceForm = z.input<typeof serviceSchema>
type ServiceValues = z.output<typeof serviceSchema>

export function ServicesPage() {
  const user = useOutletContext<User>()
  const services = useServices()
  const [editing, setEditing] = useState<Service | 'new' | null>(null)
  const canManage = user.role === 'owner'

  return (
    <div className="max-w-4xl">
      <div className="flex items-center justify-between gap-4">
        <h1 className="text-3xl font-bold tracking-tight">Serviços</h1>
        {canManage && editing === null && <Button onClick={() => setEditing('new')}>Novo serviço</Button>}
      </div>

      {editing !== null && (
        <ServiceEditor key={editing === 'new' ? 'new' : editing.id} service={editing === 'new' ? null : editing} onDone={() => setEditing(null)} />
      )}

      <ul className="mt-8 divide-y divide-line border-y border-line">
        {services.data?.map((service) => (
          <li key={service.id} className="flex items-center justify-between gap-4 py-4">
            <div className={service.is_active ? '' : 'opacity-50'}>
              <p className="text-lg font-medium">{service.name}</p>
              <p className="text-sm text-forest-soft">
                {formatDuration(service.duration_minutes)}
                {service.is_active ? '' : ', inativo'}
              </p>
            </div>
            <div className="flex items-center gap-4">
              <span className="tabular-nums">{formatMoney(service.price_cents)}</span>
              {canManage && (
                <Button variant="quiet" onClick={() => setEditing(service)}>
                  Editar
                </Button>
              )}
            </div>
          </li>
        ))}
      </ul>
      {services.data?.length === 0 && <p className="py-8 text-forest-soft">Cadastre o primeiro serviço para abrir a agenda.</p>}
    </div>
  )
}

function ServiceEditor({ service, onDone }: { service: Service | null; onDone: () => void }) {
  const save = useSaveService()
  const remove = useDeleteService()
  const form = useForm<ServiceForm, unknown, ServiceValues>({
    resolver: zodResolver(serviceSchema),
    defaultValues: {
      name: service?.name ?? '',
      description: service?.description ?? '',
      duration_minutes: String(service?.duration_minutes ?? 60),
      price: service ? (service.price_cents / 100).toFixed(2) : '',
      is_active: service?.is_active ?? true,
    },
  })
  const errors = form.formState.errors
  const serverError = save.error instanceof ApiError ? save.error.firstError() : null

  const submit = form.handleSubmit(async ({ price, description, ...values }) => {
    await save
      .mutateAsync({
        ...values,
        id: service?.id,
        description: description === '' ? null : description,
        price_cents: Math.round(price * 100),
      })
      .then(onDone)
      .catch(() => undefined)
  })

  return (
    <form onSubmit={submit} noValidate className="mt-6 grid gap-4 rounded-xl bg-white p-6 ring-1 ring-line sm:grid-cols-2">
      <h2 className="text-xl font-semibold sm:col-span-2">{service ? `Editar ${service.name}` : 'Novo serviço'}</h2>
      <Field label="Nome" className="sm:col-span-2" error={errors.name?.message} {...form.register('name')} />
      <Field label="Descrição" className="sm:col-span-2" error={errors.description?.message} {...form.register('description')} />
      <Field label="Duração (minutos)" type="number" inputMode="numeric" min={5} step={5} error={errors.duration_minutes?.message} {...form.register('duration_minutes')} />
      <Field label="Preço (R$)" type="number" inputMode="decimal" min={1} step="0.01" error={errors.price?.message} {...form.register('price')} />
      <label className="flex items-center gap-2 sm:col-span-2">
        <input type="checkbox" className="size-4 accent-forest" {...form.register('is_active')} />
        Disponível para agendamento
      </label>
      {serverError && (
        <p role="alert" className="text-rust sm:col-span-2">
          {serverError}
        </p>
      )}
      <div className="flex flex-wrap gap-2 sm:col-span-2">
        <Button type="submit" busy={save.isPending}>
          Salvar serviço
        </Button>
        <Button type="button" variant="quiet" onClick={onDone}>
          Fechar
        </Button>
        {service && (
          <Button
            type="button"
            variant="danger"
            className="ml-auto"
            busy={remove.isPending}
            onClick={() => {
              if (window.confirm(`Remover ${service.name}? Serviços com histórico ficam inativos.`)) remove.mutate(service.id, { onSuccess: onDone })
            }}
          >
            Remover
          </Button>
        )}
      </div>
    </form>
  )
}
