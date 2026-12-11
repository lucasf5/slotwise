import type { InputHTMLAttributes, Ref } from 'react'
import { useId } from 'react'

interface FieldProps extends InputHTMLAttributes<HTMLInputElement> {
  label: string
  error?: string
  hint?: string
  ref?: Ref<HTMLInputElement>
}

export function Field({ label, error, hint, className = '', ref, ...props }: FieldProps) {
  const id = useId()
  const describedBy = error ? `${id}-error` : hint ? `${id}-hint` : undefined

  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1 block text-sm font-medium">
        {label}
      </label>
      <input
        ref={ref}
        id={id}
        aria-invalid={error ? true : undefined}
        aria-describedby={describedBy}
        className="w-full rounded-md border border-line bg-white px-3 py-2.5 text-base outline-none transition-colors focus:border-forest aria-invalid:border-rust"
        {...props}
      />
      {error ? (
        <p id={`${id}-error`} className="mt-1 text-sm text-rust">
          {error}
        </p>
      ) : hint ? (
        <p id={`${id}-hint`} className="mt-1 text-sm text-forest-soft">
          {hint}
        </p>
      ) : null}
    </div>
  )
}
