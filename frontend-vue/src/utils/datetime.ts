const DEFAULT_LOCALE = 'it-IT'
const DEFAULT_TIMEZONE = import.meta.env.VITE_DEFAULT_TIMEZONE ?? 'Europe/Rome'

export function formatDateTime(value: string | Date | null | undefined): string {
  if (!value) {
    return 'n/d'
  }

  const date = value instanceof Date ? value : new Date(value)

  return new Intl.DateTimeFormat(DEFAULT_LOCALE, {
    timeZone: DEFAULT_TIMEZONE,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  }).format(date)
}
