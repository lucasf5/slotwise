import { upcomingDays } from '@/lib/format'

interface DayPickerProps {
  timeZone: string
  selected: string | null
  onSelect: (day: string) => void
  days?: number
}

export function DayPicker({ timeZone, selected, onSelect, days = 21 }: DayPickerProps) {
  const weekday = new Intl.DateTimeFormat('pt-BR', { weekday: 'short', timeZone })
  const dayOfMonth = new Intl.DateTimeFormat('pt-BR', { day: 'numeric', timeZone })
  const month = new Intl.DateTimeFormat('pt-BR', { month: 'short', timeZone })

  return (
    <div className="-mx-5 overflow-x-auto px-5 pb-2 sm:mx-0 sm:px-0">
      <ul className="flex gap-2" aria-label="Datas">
        {upcomingDays(days, timeZone).map(({ key, date }) => {
          const isSelected = key === selected
          return (
            <li key={key}>
              <button
                type="button"
                aria-pressed={isSelected}
                aria-label={new Intl.DateTimeFormat('pt-BR', { dateStyle: 'full', timeZone }).format(date)}
                onClick={() => onSelect(key)}
                className={`flex w-16 flex-col items-center rounded-md py-2 transition-colors ${
                  isSelected ? 'bg-forest text-mist' : 'bg-white ring-1 ring-line hover:ring-forest'
                }`}
              >
                <span className="text-xs capitalize opacity-75">{weekday.format(date).replace('.', '')}</span>
                <span className="text-2xl font-semibold tabular-nums">{dayOfMonth.format(date)}</span>
                <span className="text-xs capitalize opacity-75">{month.format(date).replace('.', '')}</span>
              </button>
            </li>
          )
        })}
      </ul>
    </div>
  )
}
