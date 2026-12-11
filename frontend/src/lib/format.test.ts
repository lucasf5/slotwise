import { describe, expect, it } from 'vitest'
import { formatDuration, formatMoney, formatTime, localDateKey, upcomingDays } from './format'

describe('format', () => {
  it('formats cents as Brazilian reais', () => {
    expect(formatMoney(15050).replace(/\s/g, ' ')).toBe('R$ 150,50')
  })

  it('formats times in the business timezone, not the browser timezone', () => {
    expect(formatTime('2030-03-05T12:00:00Z', 'America/Fortaleza')).toBe('09:00')
    expect(formatTime('2030-03-05T12:00:00Z', 'Asia/Tokyo')).toBe('21:00')
  })

  it('formats durations for humans', () => {
    expect(formatDuration(45)).toBe('45 min')
    expect(formatDuration(60)).toBe('1 h')
    expect(formatDuration(90)).toBe('1 h 30 min')
  })

  it('derives calendar days in the business timezone', () => {
    const lateEvening = new Date('2030-03-05T02:30:00Z')
    expect(localDateKey(lateEvening, 'America/Sao_Paulo')).toBe('2030-03-04')
    expect(upcomingDays(3, 'America/Sao_Paulo', lateEvening).map((day) => day.key)).toEqual(['2030-03-04', '2030-03-05', '2030-03-06'])
  })
})
