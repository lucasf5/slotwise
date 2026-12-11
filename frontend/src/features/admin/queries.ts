import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError, json } from '@/lib/api'
import type { AvailabilityWindow, Booking, BookingStatus, Dashboard, Paginated, Professional, Service, User } from '@/lib/types'

export function useMe() {
  return useQuery({
    queryKey: ['me'],
    retry: false,
    queryFn: async () => {
      try {
        return await api<{ data: User }>('/me').then((response) => response.data)
      } catch (error) {
        if (error instanceof ApiError && error.status === 401) return null
        throw error
      }
    },
  })
}

export function useLogin() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (credentials: { email: string; password: string }) =>
      api<{ data: User }>('/auth/login', { method: 'POST', body: json(credentials) }).then((response) => response.data),
    onSuccess: (user) => queryClient.setQueryData(['me'], user),
  })
}

export interface Registration {
  business_name: string
  slug: string
  city: string
  pix_key: string
  name: string
  email: string
  password: string
}

export function useRegister() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (payload: Registration) =>
      api<{ data: User }>('/auth/register', { method: 'POST', body: json(payload) }).then((response) => response.data),
    onSuccess: (user) => queryClient.setQueryData(['me'], user),
  })
}

export function useLogout() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: () => api<undefined>('/auth/logout', { method: 'POST' }),
    onSuccess: () => queryClient.clear(),
  })
}

export function useDashboard() {
  return useQuery({
    queryKey: ['dashboard'],
    queryFn: () => api<{ data: Dashboard }>('/dashboard').then((response) => response.data),
    refetchInterval: 15_000,
  })
}

export function useBookings(status: BookingStatus | 'all', page: number) {
  return useQuery({
    queryKey: ['bookings', status, page],
    queryFn: () => {
      const params = new URLSearchParams({ page: String(page), per_page: '20' })
      if (status !== 'all') params.set('status', status)
      return api<Paginated<Booking>>(`/bookings?${params}`)
    },
  })
}

export function useCancelBooking() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (id: string) => api<{ data: Booking }>(`/bookings/${id}/cancel`, { method: 'PATCH' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['bookings'] }),
  })
}

export function useServices() {
  return useQuery({
    queryKey: ['services'],
    queryFn: () => api<{ data: Service[] }>('/services').then((response) => response.data),
  })
}

export type ServiceInput = Pick<Service, 'name' | 'description' | 'duration_minutes' | 'price_cents' | 'is_active'>

export function useSaveService() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, ...payload }: ServiceInput & { id?: number }) =>
      api<{ data: Service }>(id ? `/services/${id}` : '/services', { method: id ? 'PUT' : 'POST', body: json(payload) }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['services'] }),
  })
}

export function useDeleteService() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: (id: number) => api<undefined>(`/services/${id}`, { method: 'DELETE' }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['services'] }),
  })
}

export function useProfessionals() {
  return useQuery({
    queryKey: ['professionals'],
    queryFn: () => api<{ data: Professional[] }>('/professionals').then((response) => response.data),
  })
}

export interface ProfessionalInput {
  id?: number
  name: string
  is_active: boolean
  service_ids: number[]
  availability: AvailabilityWindow[]
}

export function useSaveProfessional() {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: ({ id, ...payload }: ProfessionalInput) =>
      api<{ data: Professional }>(id ? `/professionals/${id}` : '/professionals', { method: id ? 'PUT' : 'POST', body: json(payload) }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['professionals'] })
      void queryClient.invalidateQueries({ queryKey: ['services'] })
    },
  })
}
