export type BookingStatus = 'pending_payment' | 'confirmed' | 'cancelled' | 'completed'
export type PaymentStatus = 'pending' | 'paid' | 'expired' | 'refund_pending'
export type Role = 'owner' | 'staff'

export interface Tenant {
  name: string
  slug: string
  timezone: string
  currency: string
  city: string
}

export interface User {
  id: number
  name: string
  email: string
  role: Role
  tenant?: Tenant
}

export interface Service {
  id: number
  name: string
  description: string | null
  duration_minutes: number
  price_cents: number
  is_active: boolean
  professional_ids?: number[]
}

export interface AvailabilityWindow {
  weekday: number
  starts_at: string
  ends_at: string
}

export interface Professional {
  id: number
  name: string
  is_active: boolean
  service_ids?: number[]
  availability?: AvailabilityWindow[]
}

export interface Payment {
  status: PaymentStatus
  amount_cents: number
  pix_code?: string
  expires_at: string
  paid_at: string | null
}

export interface Booking {
  id: string
  status: BookingStatus
  starts_at: string
  ends_at: string
  price_cents: number
  service?: { id: number; name: string }
  professional?: { id: number; name: string }
  customer?: { name: string; email: string; phone: string }
  payment?: Payment
  cancelled_at: string | null
}

export interface Storefront {
  tenant: Tenant
  services: Service[]
  professionals: Professional[]
}

export interface OutboundMessage {
  id: number
  channel: string
  template: string
  recipient: string
  body: string
  sent_at: string | null
}

export interface Dashboard {
  revenue_month_cents: number
  bookings_today: number
  pending_payments: number
  refunds_pending: number
  upcoming: Booking[]
  recent_messages: OutboundMessage[]
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number }
}
