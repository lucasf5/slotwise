import { useMutation, useQuery } from '@tanstack/react-query'
import { api, json } from '@/lib/api'
import type { Booking, Storefront } from '@/lib/types'

export interface NewBooking {
  service_id: number
  professional_id: number
  starts_at: string
  customer: { name: string; email: string; phone: string }
}

export function useStorefront(slug: string) {
  return useQuery({
    queryKey: ['storefront', slug],
    queryFn: () => api<{ data: Storefront }>(`/public/${slug}`).then((response) => response.data),
  })
}

export function useSlots(slug: string, serviceId: number | null, professionalId: number | null, date: string | null) {
  return useQuery({
    queryKey: ['slots', slug, serviceId, professionalId, date],
    enabled: serviceId !== null && professionalId !== null && date !== null,
    queryFn: () => {
      const params = new URLSearchParams({
        service_id: String(serviceId),
        professional_id: String(professionalId),
        date: String(date),
      })
      return api<{ data: string[] }>(`/public/${slug}/slots?${params}`).then((response) => response.data)
    },
  })
}

export function useCreateBooking(slug: string) {
  return useMutation({
    mutationFn: (payload: NewBooking) =>
      api<{ data: Booking }>(`/public/${slug}/bookings`, { method: 'POST', body: json(payload) }).then((response) => response.data),
  })
}

export function useBooking(slug: string, id: string) {
  return useQuery({
    queryKey: ['booking', slug, id],
    queryFn: () => api<{ data: Booking }>(`/public/${slug}/bookings/${id}`).then((response) => response.data),
    refetchInterval: (query) => (query.state.data?.status === 'pending_payment' ? 3000 : false),
  })
}

export function useSimulatePayment(slug: string, id: string) {
  return useMutation({
    mutationFn: () =>
      api<{ data: Booking }>(`/public/${slug}/bookings/${id}/simulate-payment`, { method: 'POST' }).then((response) => response.data),
  })
}
