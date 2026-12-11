import { zodResolver } from '@hookform/resolvers/zod'
import type { ReactNode } from 'react'
import { useForm } from 'react-hook-form'
import { Link, Navigate, useNavigate } from 'react-router'
import { z } from 'zod'
import { Button } from '@/components/Button'
import { Field } from '@/components/Field'
import { ApiError } from '@/lib/api'
import { useLogin, useMe, useRegister } from './queries'

function AuthShell({ title, children, footer }: { title: string; children: ReactNode; footer: ReactNode }) {
  const me = useMe()
  if (me.data) return <Navigate to="/painel" replace />

  return (
    <main className="grid min-h-dvh lg:grid-cols-2">
      <div className="hidden flex-col justify-between bg-forest p-12 text-mist lg:flex">
        <p className="text-xl font-bold">Slotwise</p>
        <p className="max-w-md text-4xl leading-tight font-semibold">
          A agenda que cobra sozinha: o cliente escolhe o horário, paga no Pix e recebe a confirmação no WhatsApp.
        </p>
        <p className="opacity-60">Para salões, clínicas e estúdios.</p>
      </div>
      <div className="flex items-center justify-center px-5 py-12">
        <div className="w-full max-w-md">
          <h1 className="mb-8 text-3xl font-bold tracking-tight">{title}</h1>
          {children}
          <p className="mt-8 text-forest-soft">{footer}</p>
        </div>
      </div>
    </main>
  )
}

const DEMO_MODE = import.meta.env.VITE_DEMO_MODE === 'true'

const loginSchema = z.object({
  email: z.email('Informe um e-mail válido.'),
  password: z.string().min(1, 'Informe a senha.'),
})

export function LoginPage() {
  const login = useLogin()
  const navigate = useNavigate()
  const form = useForm<z.infer<typeof loginSchema>>({
    resolver: zodResolver(loginSchema),
    defaultValues: DEMO_MODE ? { email: 'owner@slotwise.test', password: 'slotwise-demo-2026' } : undefined,
  })

  const submit = form.handleSubmit(async (values) => {
    await login.mutateAsync(values).then(() => navigate('/painel')).catch(() => undefined)
  })

  return (
    <AuthShell
      title="Entrar no painel"
      footer={
        <>
          Ainda não tem conta? <Link className="font-medium text-forest underline underline-offset-4" to="/cadastro">Cadastre seu negócio</Link>
        </>
      }
    >
      <form onSubmit={submit} noValidate className="grid gap-4">
        <Field label="E-mail" type="email" autoComplete="email" error={form.formState.errors.email?.message} {...form.register('email')} />
        <Field label="Senha" type="password" autoComplete="current-password" error={form.formState.errors.password?.message} {...form.register('password')} />
        {login.error && (
          <p role="alert" className="text-rust">
            {login.error instanceof ApiError ? login.error.firstError() : 'Não foi possível entrar.'}
          </p>
        )}
        <Button type="submit" busy={login.isPending}>
          Entrar
        </Button>
        {DEMO_MODE && <p className="text-sm text-forest-soft">Os dados de demonstração já vêm preenchidos.</p>}
      </form>
    </AuthShell>
  )
}

const registerSchema = z.object({
  business_name: z.string().trim().min(2, 'Informe o nome do negócio.'),
  slug: z.string().regex(/^[a-z0-9]+(?:-[a-z0-9]+)*$/, 'Use letras minúsculas, números e hífens.'),
  city: z.string().trim().min(2, 'Informe a cidade.'),
  pix_key: z.string().trim().min(3, 'Informe a chave Pix.'),
  name: z.string().trim().min(2, 'Informe seu nome.'),
  email: z.email('Informe um e-mail válido.'),
  password: z.string().min(10, 'Use pelo menos 10 caracteres, com letras e números.'),
})

export function RegisterPage() {
  const register = useRegister()
  const navigate = useNavigate()
  const form = useForm<z.infer<typeof registerSchema>>({ resolver: zodResolver(registerSchema) })
  const errors = form.formState.errors
  const serverErrors = register.error instanceof ApiError ? register.error.errors : {}

  const submit = form.handleSubmit(async (values) => {
    await register.mutateAsync(values).then(() => navigate('/painel')).catch(() => undefined)
  })

  return (
    <AuthShell
      title="Cadastre seu negócio"
      footer={
        <>
          Já tem conta? <Link className="font-medium text-forest underline underline-offset-4" to="/entrar">Entrar</Link>
        </>
      }
    >
      <form onSubmit={submit} noValidate className="grid gap-4 sm:grid-cols-2">
        <Field label="Nome do negócio" className="sm:col-span-2" error={errors.business_name?.message ?? serverErrors.business_name?.[0]} {...form.register('business_name')} />
        <Field label="Endereço da agenda" hint="Seus clientes acessam /b/seu-endereco" error={errors.slug?.message ?? serverErrors.slug?.[0]} {...form.register('slug')} />
        <Field label="Cidade" error={errors.city?.message} {...form.register('city')} />
        <Field label="Chave Pix" className="sm:col-span-2" error={errors.pix_key?.message} {...form.register('pix_key')} />
        <Field label="Seu nome" autoComplete="name" error={errors.name?.message} {...form.register('name')} />
        <Field label="E-mail" type="email" autoComplete="email" error={errors.email?.message ?? serverErrors.email?.[0]} {...form.register('email')} />
        <Field label="Senha" type="password" autoComplete="new-password" className="sm:col-span-2" error={errors.password?.message ?? serverErrors.password?.[0]} {...form.register('password')} />
        <Button type="submit" busy={register.isPending} className="sm:col-span-2">
          Criar conta
        </Button>
      </form>
    </AuthShell>
  )
}
