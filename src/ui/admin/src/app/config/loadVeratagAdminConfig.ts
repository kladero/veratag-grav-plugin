export type VeratagAdminPage = 'general' | 'disclosures' | 'synchronization' | 'settings'
export type AdminMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
export type JsonValue =
  | null
  | boolean
  | number
  | string
  | JsonValue[]
  | { [key: string]: JsonValue }
export type AdminRequest = (
  relativePath: string,
  method: AdminMethod,
  body?: JsonValue,
) => Promise<unknown>
export type VeratagAdminConfig = {
  cmsDisplayName: string
  integrationKind: string
  userLanguage: string
  assetsBaseUrl: string
  currentPage: VeratagAdminPage
  restApiBaseUrl: string
  request: AdminRequest
  channelDashboardUrl: string
  settingsPageUrl: string
  iconsBaseUrl: string
  statusIcons: { success: string; failure: string }
  formIcons: { selectChevron: string; server: string; userRound: string }
  currentUserDisplayName: string
  wordmarkUrl: string
}

export function record(value: unknown): Record<string, unknown> {
  if (typeof value !== 'object' || value === null || Array.isArray(value))
    throw new Error('Expected object in administration data.')
  const result: Record<string, unknown> = {}
  for (const [key, member] of Object.entries(value))
    Object.defineProperty(result, key, { value: member, enumerable: true, writable: true })
  return result
}
export function string(value: unknown): string {
  if (typeof value !== 'string') throw new Error('Expected string in administration data.')
  return value
}
export function jsonValue(value: unknown): JsonValue {
  if (value === null || typeof value === 'string' || typeof value === 'boolean') return value
  if (typeof value === 'number' && Number.isFinite(value)) return value
  if (Array.isArray(value)) return value.map(jsonValue)
  const result: { [key: string]: JsonValue } = {}
  for (const [key, member] of Object.entries(record(value)))
    Object.defineProperty(result, key, {
      value: jsonValue(member),
      enumerable: true,
      writable: true,
    })
  return result
}
export function loadVeratagAdminConfig(): VeratagAdminConfig {
  const value: unknown = Reflect.get(window, 'veratagAdminConfig')
  const c = record(value)
  const page = c.currentPage
  if (
    page !== 'general' &&
    page !== 'disclosures' &&
    page !== 'synchronization' &&
    page !== 'settings'
  )
    throw new Error('Invalid administration page.')
  const request = c.request
  if (typeof request !== 'function')
    throw new Error('Missing native administration request capability.')
  const form = record(c.formIcons),
    status = record(c.statusIcons)
  return {
    cmsDisplayName: string(c.cmsDisplayName),
    integrationKind: string(c.integrationKind),
    userLanguage: string(c.userLanguage),
    assetsBaseUrl: string(c.assetsBaseUrl),
    currentPage: page,
    restApiBaseUrl: string(c.restApiBaseUrl),
    request: async (path, method, body) => {
      const result: unknown = await request(path, method, body)
      return result
    },
    channelDashboardUrl: string(c.channelDashboardUrl),
    settingsPageUrl: string(c.settingsPageUrl),
    iconsBaseUrl: string(c.iconsBaseUrl),
    statusIcons: { success: string(status.success), failure: string(status.failure) },
    formIcons: {
      selectChevron: string(form.selectChevron),
      server: string(form.server),
      userRound: string(form.userRound),
    },
    currentUserDisplayName: string(c.currentUserDisplayName),
    wordmarkUrl: string(c.wordmarkUrl),
  }
}
