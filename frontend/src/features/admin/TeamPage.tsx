import { useState } from 'react'
import { useOutletContext } from 'react-router'
import { Button } from '@/components/Button'
import { Field } from '@/components/Field'
import { ApiError } from '@/lib/api'
import { WEEKDAYS } from '@/lib/format'
import type { AvailabilityWindow, Professional, Service, User } from '@/lib/types'
import { useProfessionals, useSaveProfessional, useServices } from './queries'

export function TeamPage() {
  const user = useOutletContext<User>()
  const professionals = useProfessionals()
  const services = useServices()
  const [editing, setEditing] = useState<Professional | 'new' | null>(null)
  const canManage = user.role === 'owner'
  const serviceNames = new Map(services.data?.map((service) => [service.id, service.name]))

  return (
    <div className="max-w-4xl">
      <div className="flex items-center justify-between gap-4">
        <h1 className="text-3xl font-bold tracking-tight">Equipe</h1>
        {canManage && editing === null && <Button onClick={() => setEditing('new')}>Adicionar profissional</Button>}
      </div>

      {editing !== null && services.data && (
        <ProfessionalEditor
          key={editing === 'new' ? 'new' : editing.id}
          professional={editing === 'new' ? null : editing}
          services={services.data}
          onDone={() => setEditing(null)}
        />
      )}

      <ul className="mt-8 divide-y divide-line border-y border-line">
        {professionals.data?.map((professional) => (
          <li key={professional.id} className="flex items-center justify-between gap-4 py-4">
            <div className={professional.is_active ? '' : 'opacity-50'}>
              <p className="text-lg font-medium">{professional.name}</p>
              <p className="text-sm text-forest-soft">
                {professional.service_ids?.map((id) => serviceNames.get(id)).filter(Boolean).join(', ') || 'Nenhum serviço'}
              </p>
            </div>
            {canManage && (
              <Button variant="quiet" onClick={() => setEditing(professional)}>
                Editar
              </Button>
            )}
          </li>
        ))}
      </ul>
    </div>
  )
}

interface EditorProps {
  professional: Professional | null
  services: Service[]
  onDone: () => void
}

function ProfessionalEditor({ professional, services, onDone }: EditorProps) {
  const save = useSaveProfessional()
  const [name, setName] = useState(professional?.name ?? '')
  const [isActive, setIsActive] = useState(professional?.is_active ?? true)
  const [serviceIds, setServiceIds] = useState<number[]>(professional?.service_ids ?? [])
  const [availability, setAvailability] = useState<AvailabilityWindow[]>(professional?.availability ?? [])
  const serverError = save.error instanceof ApiError ? save.error.firstError() : null

  const toggleService = (id: number) =>
    setServiceIds((current) => (current.includes(id) ? current.filter((value) => value !== id) : [...current, id]))

  const updateWindow = (index: number, patch: Partial<AvailabilityWindow>) =>
    setAvailability((current) => current.map((window, position) => (position === index ? { ...window, ...patch } : window)))

  return (
    <form
      noValidate
      className="mt-6 grid gap-6 rounded-xl bg-white p-6 ring-1 ring-line"
      onSubmit={(event) => {
        event.preventDefault()
        save.mutate({ id: professional?.id, name, is_active: isActive, service_ids: serviceIds, availability }, { onSuccess: onDone })
      }}
    >
      <h2 className="text-xl font-semibold">{professional ? `Editar ${professional.name}` : 'Novo profissional'}</h2>
      <Field label="Nome" value={name} onChange={(event) => setName(event.target.value)} required />

      <fieldset>
        <legend className="mb-2 font-medium">Serviços que atende</legend>
        <div className="flex flex-wrap gap-x-6 gap-y-2">
          {services.map((service) => (
            <label key={service.id} className="flex items-center gap-2">
              <input type="checkbox" className="size-4 accent-forest" checked={serviceIds.includes(service.id)} onChange={() => toggleService(service.id)} />
              {service.name}
            </label>
          ))}
        </div>
      </fieldset>

      <fieldset>
        <legend className="mb-2 font-medium">Horários de atendimento</legend>
        <ul className="grid gap-2">
          {availability.map((window, index) => (
            <li key={index} className="flex flex-wrap items-center gap-2">
              <select
                aria-label="Dia da semana"
                className="rounded-md border border-field bg-white px-3 py-2"
                value={window.weekday}
                onChange={(event) => updateWindow(index, { weekday: Number(event.target.value) })}
              >
                {WEEKDAYS.map((label, weekday) => (
                  <option key={label} value={weekday}>
                    {label}
                  </option>
                ))}
              </select>
              <input
                type="time"
                aria-label="Início"
                className="rounded-md border border-field px-3 py-2 tabular-nums"
                value={window.starts_at}
                onChange={(event) => updateWindow(index, { starts_at: event.target.value })}
              />
              <span className="text-forest-soft">até</span>
              <input
                type="time"
                aria-label="Fim"
                className="rounded-md border border-field px-3 py-2 tabular-nums"
                value={window.ends_at}
                onChange={(event) => updateWindow(index, { ends_at: event.target.value })}
              />
              <Button type="button" variant="quiet" onClick={() => setAvailability((current) => current.filter((_, position) => position !== index))}>
                Remover
              </Button>
            </li>
          ))}
        </ul>
        <Button
          type="button"
          variant="quiet"
          className="mt-3"
          onClick={() => setAvailability((current) => [...current, { weekday: 1, starts_at: '09:00', ends_at: '18:00' }])}
        >
          Adicionar horário
        </Button>
      </fieldset>

      <label className="flex items-center gap-2">
        <input type="checkbox" className="size-4 accent-forest" checked={isActive} onChange={(event) => setIsActive(event.target.checked)} />
        Recebendo agendamentos
      </label>

      {serverError && (
        <p role="alert" className="text-rust">
          {serverError}
        </p>
      )}

      <div className="flex gap-2">
        <Button type="submit" busy={save.isPending}>
          Salvar profissional
        </Button>
        <Button type="button" variant="quiet" onClick={onDone}>
          Fechar
        </Button>
      </div>
    </form>
  )
}
