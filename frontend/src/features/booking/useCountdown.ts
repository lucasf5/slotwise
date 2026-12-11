import { useEffect, useState } from 'react'

export function useCountdown(target: string | undefined): number {
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    if (!target) return
    const timer = window.setInterval(() => setNow(Date.now()), 1000)
    return () => window.clearInterval(timer)
  }, [target])

  return target ? Math.max(0, Math.floor((new Date(target).getTime() - now) / 1000)) : 0
}
