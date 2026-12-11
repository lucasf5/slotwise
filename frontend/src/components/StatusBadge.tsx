import type { BookingStatus, PaymentStatus } from '@/lib/types'

const LABELS: Record<BookingStatus | PaymentStatus, string> = {
  pending_payment: 'Aguardando Pix',
  confirmed: 'Confirmado',
  cancelled: 'Cancelado',
  completed: 'Concluído',
  pending: 'Pendente',
  paid: 'Pago',
  expired: 'Expirado',
  refund_pending: 'Estorno pendente',
}

const TONES: Record<BookingStatus | PaymentStatus, string> = {
  pending_payment: 'bg-amber/15 text-[#8a5a12]',
  pending: 'bg-amber/15 text-[#8a5a12]',
  confirmed: 'bg-leaf/15 text-leaf-deep',
  paid: 'bg-leaf/15 text-leaf-deep',
  completed: 'bg-forest/10 text-forest',
  cancelled: 'bg-forest/5 text-forest-soft line-through',
  expired: 'bg-forest/5 text-forest-soft',
  refund_pending: 'bg-rust/10 text-rust',
}

export function StatusBadge({ status }: { status: BookingStatus | PaymentStatus }) {
  return <span className={`inline-block rounded px-2 py-0.5 text-sm font-medium ${TONES[status]}`}>{LABELS[status]}</span>
}
