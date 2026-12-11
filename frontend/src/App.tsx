import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { createBrowserRouter, Navigate, RouterProvider } from 'react-router'
import { BookingPage } from '@/features/booking/BookingPage'
import { PixPaymentPage } from '@/features/booking/PixPaymentPage'

const queryClient = new QueryClient({
  defaultOptions: { queries: { staleTime: 10_000, refetchOnWindowFocus: false } },
})

const router = createBrowserRouter([
  { path: '/', element: <Navigate to="/entrar" replace /> },
  { path: '/entrar', lazy: () => import('@/features/admin/AuthPages').then((module) => ({ Component: module.LoginPage })) },
  { path: '/cadastro', lazy: () => import('@/features/admin/AuthPages').then((module) => ({ Component: module.RegisterPage })) },
  { path: '/b/:slug', element: <BookingPage /> },
  { path: '/b/:slug/agendamento/:bookingId', element: <PixPaymentPage /> },
  {
    path: '/painel',
    lazy: () => import('@/features/admin/AdminLayout').then((module) => ({ Component: module.AdminLayout })),
    children: [
      { index: true, lazy: () => import('@/features/admin/DashboardPage').then((module) => ({ Component: module.DashboardPage })) },
      { path: 'agenda', lazy: () => import('@/features/admin/AgendaPage').then((module) => ({ Component: module.AgendaPage })) },
      { path: 'servicos', lazy: () => import('@/features/admin/ServicesPage').then((module) => ({ Component: module.ServicesPage })) },
      { path: 'equipe', lazy: () => import('@/features/admin/TeamPage').then((module) => ({ Component: module.TeamPage })) },
    ],
  },
  { path: '*', element: <p className="p-10 text-lg">Página não encontrada.</p> },
])

export function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  )
}
