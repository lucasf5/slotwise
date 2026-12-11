import { NavLink, Navigate, Outlet, useNavigate } from 'react-router'
import { useLogout, useMe } from './queries'

const NAV = [
  { to: '/painel', label: 'Visão geral', end: true },
  { to: '/painel/agenda', label: 'Agenda', end: false },
  { to: '/painel/servicos', label: 'Serviços', end: false },
  { to: '/painel/equipe', label: 'Equipe', end: false },
]

export function AdminLayout() {
  const me = useMe()
  const logout = useLogout()
  const navigate = useNavigate()

  if (me.isPending) return <p className="p-10 text-forest-soft">Carregando…</p>
  if (!me.data) return <Navigate to="/entrar" replace />

  const tenant = me.data.tenant

  return (
    <div className="min-h-dvh lg:grid lg:grid-cols-[240px_1fr]">
      <aside className="flex flex-col gap-6 border-b border-line bg-white px-5 py-5 lg:min-h-dvh lg:border-r lg:border-b-0 lg:py-8">
        <div>
          <p className="text-lg font-bold">Slotwise</p>
          <p className="truncate text-sm text-forest-soft">{tenant?.name}</p>
        </div>
        <nav aria-label="Painel" className="-mx-2 flex gap-1 overflow-x-auto lg:flex-col">
          {NAV.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              className={({ isActive }) =>
                `rounded-md px-3 py-2 whitespace-nowrap transition-colors ${isActive ? 'bg-forest text-mist' : 'hover:bg-mist'}`
              }
            >
              {item.label}
            </NavLink>
          ))}
        </nav>
        <div className="mt-auto hidden text-sm lg:block">
          {tenant && (
            <a className="block underline underline-offset-4" href={`/b/${tenant.slug}`} target="_blank" rel="noreferrer">
              Abrir página de agendamento
            </a>
          )}
          <p className="mt-4 text-forest-soft">{me.data.name}</p>
          <button
            type="button"
            className="mt-1 underline underline-offset-4"
            onClick={() => logout.mutate(undefined, { onSuccess: () => navigate('/entrar') })}
          >
            Sair
          </button>
        </div>
      </aside>
      <main className="min-w-0 px-5 py-8 lg:px-10 lg:py-10">
        <Outlet context={me.data} />
      </main>
    </div>
  )
}
