import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { SlotGrid } from './SlotGrid'

describe('SlotGrid', () => {
  const slots = ['2030-03-05T12:00:00+00:00', '2030-03-05T12:15:00+00:00']

  it('shows each slot in the business timezone and reports the choice', async () => {
    const onSelect = vi.fn()
    render(<SlotGrid slots={slots} timeZone="America/Fortaleza" selected={null} onSelect={onSelect} />)

    await userEvent.click(screen.getByRole('button', { name: '09:15' }))

    expect(screen.getByRole('button', { name: '09:00' })).toHaveAttribute('aria-pressed', 'false')
    expect(onSelect).toHaveBeenCalledWith('2030-03-05T12:15:00+00:00')
  })

  it('marks the selected slot', () => {
    render(<SlotGrid slots={slots} timeZone="America/Fortaleza" selected={slots[0] ?? null} onSelect={() => undefined} />)

    expect(screen.getByRole('button', { name: '09:00' })).toHaveAttribute('aria-pressed', 'true')
  })

  it('tells the customer what to do when the day is full', () => {
    render(<SlotGrid slots={[]} timeZone="America/Fortaleza" selected={null} onSelect={() => undefined} />)

    expect(screen.getByText(/Escolha outra data/)).toBeInTheDocument()
  })
})
