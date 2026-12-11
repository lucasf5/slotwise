import { formatTime } from '@/lib/format'

interface SlotGridProps {
  slots: string[]
  timeZone: string
  selected: string | null
  onSelect: (slot: string) => void
}

export function SlotGrid({ slots, timeZone, selected, onSelect }: SlotGridProps) {
  if (slots.length === 0) {
    return (
      <p className="rounded-lg border border-dashed border-line px-5 py-8 text-forest-soft">
        Nenhum horário livre neste dia. Escolha outra data acima.
      </p>
    )
  }

  return (
    <ul className="grid grid-cols-3 gap-2 sm:grid-cols-4" aria-label="Horários disponíveis">
      {slots.map((slot) => {
        const isSelected = slot === selected
        return (
          <li key={slot}>
            <button
              type="button"
              aria-pressed={isSelected}
              onClick={() => onSelect(slot)}
              className={`w-full rounded-md py-3 text-2xl font-semibold tracking-tight tabular-nums transition-colors sm:text-3xl ${
                isSelected
                  ? 'bg-forest text-mist'
                  : 'bg-white text-forest ring-1 ring-line hover:ring-forest'
              }`}
            >
              {formatTime(slot, timeZone)}
            </button>
          </li>
        )
      })}
    </ul>
  )
}
