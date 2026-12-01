import {
  loadVeratagAdminConfig,
  record,
  string,
  jsonValue,
  type AdminMethod,
} from '../config/loadVeratagAdminConfig'

/** The visitor disclosure language modes known to the vera[tag] backend. */
export type ChannelVisitorDisclosureLanguageMode = 'visitor_preferred' | 'server_preferred'

/** The BCP 47 tags of the disclosure languages supported by the vera[tag] backend. */
export type SupportedDisclosureLanguage =
  | 'bg'
  | 'hr'
  | 'cs'
  | 'da'
  | 'nl'
  | 'en'
  | 'et'
  | 'fi'
  | 'fr'
  | 'de'
  | 'el'
  | 'hu'
  | 'ga'
  | 'it'
  | 'lv'
  | 'lt'
  | 'mt'
  | 'pl'
  | 'pt'
  | 'ro'
  | 'sk'
  | 'sl'
  | 'es'
  | 'sv'

export const SUPPORTED_DISCLOSURE_LANGUAGES: readonly SupportedDisclosureLanguage[] = [
  'bg',
  'hr',
  'cs',
  'da',
  'nl',
  'en',
  'et',
  'fi',
  'fr',
  'de',
  'el',
  'hu',
  'ga',
  'it',
  'lv',
  'lt',
  'mt',
  'pl',
  'pt',
  'ro',
  'sk',
  'sl',
  'es',
  'sv',
]

/**
 * The backend-ground-truth visitor disclosure language settings for this
 * channel, synced via /pull-synchronization. `hasBeenSynced` is false only before
 * the very first successful sync has ever populated these — the admin UI
 * must not show the editable section until this is true, since there is no
 * meaningful local default to show or edit before then.
 */
export type ChannelVisitorDisclosureLanguageSettings = {
  preferredMode: ChannelVisitorDisclosureLanguageMode | ''
  fallbackLanguageBcp47: SupportedDisclosureLanguage | ''
  hasBeenSynced: boolean
}

declare global {
  interface WindowEventMap {
    'veratag:settings-updated': CustomEvent<SettingsResponse>
  }
}

type SettingsResponse = {
  apiKey: string
  channelDashboardUrl: string
  channelDisplayName: string
  channelVisitorDisclosureLanguageSettings: ChannelVisitorDisclosureLanguageSettings
  compatibility: CompatibilityStatus
  hasConnectedSuccessfullyAtLeastOnce: boolean
  /** Setup checklist from hosts that need one-time setup; absent on hosts that do not. */
  hostSetup?: HostSetupStatus
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  veratagDashboardBaseUrl: string
}

/** Whether this plugin's own release is still accepted by the vera[tag] backend. */
export type CompatibilityStatus = {
  status: 'ok' | 'update_required' | 'disabled'
  message: string | null
}


type VerificationFileState = { exists: boolean; token: string; url: string }

export type HostSetupCheck = {
  id: string
  label: string
  state: 'ok' | 'warning' | 'action_required'
  detail: string
}

/** Host-provided setup checklist. The host words every string; the UI only renders them. */
export type HostSetupStatus = {
  title: string
  checks: HostSetupCheck[]
  actionLabel: string
  actionRequired: boolean
}

type PullSynchronizationAttemptStatus = {
  httpResponseCode: number
  httpStatusText: string
  message: string
  ok: boolean
  receivedDisclosureEntryCount: number | null
  statusSource: 'local-plugin' | 'remote-backend-response' | 'remote-http-protocol'
  updated_at: string
}

const EMPTY_PULL_SYNCHRONIZATION_STATUS: PullSynchronizationAttemptStatus = {
  httpResponseCode: 0,
  httpStatusText: '',
  message: '',
  ok: false,
  receivedDisclosureEntryCount: null,
  statusSource: 'local-plugin',
  updated_at: '',
}

type PullSynchronizationStatusResponse = {
  entryCount: number | null
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  nextPullSynchronizationAt: string | null
  storedContentCount: number
  storedContentSynchronizedAt: string | null
}

type PullSynchronizationRunResponse = PullSynchronizationStatusResponse & {
  batchId: number | null
  message: string
  ok: boolean
}

type SettingsUpdatePayload = {
  apiKey?: string
}

type RawRenderScriptStatus = {
  fileName: string
  requiredVersion: string
  cachedVersion: string | null
  lastFetchOk: boolean
  lastFetchErrorMessage: string | null
  lastFetchAt: string | null
}

type RenderScriptSyncStatusResponse = {
  ok: boolean
  message: string
  statuses: RawRenderScriptStatus[]
}

type RawIssue = {
  id: number | null
  reason: string
  impact: string
  message: string
  detectedAt: string | null
}

type RawEmbeddedPushApiStatus = {
  configured: boolean
  enabled: boolean
  hasSecret: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: string | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
}

type RawConfigurationEntry = {
  name: string
  issues: RawIssue[]
  placementRefs: string[]
  slots: Record<string, Record<string, { templateRef: string } | { custom: string }>>
}

type RawPlacementEntry = {
  name: string
  issues: RawIssue[]
  schema: { schemaName: string; schemaVersion: string }
  renderScript: { fileName: string; scriptReleaseVersion: string }
  rawParams: unknown
  slotBindings: Record<string, string>
}

type RawTextTemplateEntry = {
  name: string
  issues: RawIssue[]
  texts: Record<string, string>
}

type RawContentItem = {
  contentId: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  shouldBeDisclosed: boolean | null
  issues: RawIssue[]
}

type RawPage = { pageUrl: string; content: RawContentItem[] }

export type ContentOverviewIssue = RawIssue

export type ContentOverviewItem = {
  id: string
  pageUrl: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  configurationName: string | null
  isDisclosed: boolean | null
  issues: ContentOverviewIssue[]
}

export type ContentOverviewPage = {
  content: ContentOverviewItem[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

export type ContentOverviewPageUrlOption = { pageUrl: string; contentCount: number }

export type ContentOverviewSortField =
  | 'ADDED_ORDER'
  | 'CONTENT_TYPE'
  | 'DISCLOSURE_TYPE'
  | 'PAGE_URL'
export type ContentOverviewSortDirection = 'asc' | 'desc'

export type ContentOverviewQuery = {
  searchText: string
  contentTypes: readonly string[]
  disclosureTypes: readonly string[]
  pageUrls: readonly string[]
  isDisclosed: boolean | null
  issueImpacts: readonly string[]
  sortBy: ContentOverviewSortField | null
  sortDir: ContentOverviewSortDirection
  pageNumber: number
  pageSize: number
}

/** Dashboard paths of the channel — every value is a path relative to veratagDashboardBaseUrl. */
type RawChannelPaths = {
  channelDashboardPath: string
  channelDisclosureConfigurationsPath: string
  channelDisclosureTextTemplatesPath: string
  channelDisclosurePlacementsPath: string
  channelContentManagementPath: string
  channelSettingsPath: string
}

type RawDisclosuresResponse = {
  channelDetails: {
    displayName: string | null
    paths: RawChannelPaths
    pushApiStatus: RawEmbeddedPushApiStatus | null
  }
  configurations: Record<string, RawConfigurationEntry>
  placements: Record<string, RawPlacementEntry>
  textTemplates: Record<string, RawTextTemplateEntry>
  pages: RawPage[]
}

type PushApiStatus = {
  configured: boolean
  enabled: boolean
  endpointUrl: string | null
  hasCredential: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: 'SUCCESS' | 'FAILURE' | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
  /** The fixed public route that receives pushes — always present, independent of `configured`/`endpointUrl`. */
  receivingUrl: string
}

type PushReceivedLogEntry = {
  id: number
  receivedAt: string
  instruction: string
  ref: string | null
  appliedSuccessfully: boolean
  errorMessage: string | null
}

export type PushReceivedLogPage = {
  content: PushReceivedLogEntry[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

const EMPTY_PUSH_API_STATUS: PushApiStatus = {
  configured: false,
  enabled: false,
  endpointUrl: null,
  hasCredential: false,
  secretStub: null,
  lastPushAttemptAt: null,
  lastPushAttemptStatus: null,
  lastPushAttemptStatusMessage: null,
  lastSuccessfulPushAt: null,
  lastSuccessfulPushMessage: null,
  receivingUrl: '',
}

function dispatchSettingsUpdatedEvent(settings: SettingsResponse): void {
  window.dispatchEvent(
    new CustomEvent<SettingsResponse>('veratag:settings-updated', { detail: settings }),
  )
}

function bool(v: unknown): boolean {
  if (typeof v !== 'boolean') throw new Error('Expected boolean.')
  return v
}
function integer(v: unknown): number {
  if (typeof v !== 'number' || !Number.isSafeInteger(v) || v < 0)
    throw new Error('Expected nonnegative integer.')
  return v
}
function nullable<T>(decode: (v: unknown) => T, v: unknown): T | null {
  return v === null ? null : decode(v)
}
function array<T>(decode: (v: unknown) => T, v: unknown): T[] {
  if (!Array.isArray(v)) throw new Error('Expected array.')
  return v.map(decode)
}
function dictionary<T>(decode: (v: unknown) => T, v: unknown): Record<string, T> {
  const out: Record<string, T> = {}
  for (const [key, value] of Object.entries(record(v)))
    Object.defineProperty(out, key, { value: decode(value), enumerable: true, writable: true })
  return out
}
function mode(v: unknown): ChannelVisitorDisclosureLanguageMode | '' {
  if (v === '' || v === 'visitor_preferred' || v === 'server_preferred') return v
  throw new Error('Invalid language mode.')
}
function fallback(v: unknown): SupportedDisclosureLanguage | '' {
  if (v === '') return v
  for (const key of SUPPORTED_DISCLOSURE_LANGUAGES) if (v === key) return key
  throw new Error('Invalid fallback language.')
}
function compatibilityValue(v: unknown): CompatibilityStatus['status'] {
  if (v === 'ok' || v === 'disabled' || v === 'update_required') return v
  throw new Error('Invalid compatibility status.')
}
function source(v: unknown): PullSynchronizationAttemptStatus['statusSource'] {
  if (v === 'local-plugin' || v === 'remote-backend-response' || v === 'remote-http-protocol')
    return v
  throw new Error('Invalid status source.')
}
function state(v: unknown): HostSetupCheck['state'] {
  if (v === 'ok' || v === 'warning' || v === 'action_required') return v
  throw new Error('Invalid setup status.')
}
function pushAttempt(v: unknown): 'SUCCESS' | 'FAILURE' {
  if (v === 'SUCCESS' || v === 'FAILURE') return v
  throw new Error('Invalid push status.')
}
function slot(v: unknown): { templateRef: string } | { custom: string } {
  const a = record(v)
  if ('templateRef' in a && !('custom' in a)) return { templateRef: string(a.templateRef) }
  if ('custom' in a && !('templateRef' in a)) return { custom: string(a.custom) }
  throw new Error('Invalid disclosure slot.')
}
function language(v: unknown): ChannelVisitorDisclosureLanguageSettings {
  const a = record(v)
  return {
    preferredMode: mode(a.preferredMode),
    fallbackLanguageBcp47: fallback(a.fallbackLanguageBcp47),
    hasBeenSynced: bool(a.hasBeenSynced),
  }
}
function compatibility(v: unknown): CompatibilityStatus {
  const a = record(v)
  return {
    status: compatibilityValue(a.status),
    message: nullable(string, a.message),
  }
}
function setupCheck(v: unknown): HostSetupCheck {
  const a = record(v)
  return {
    id: string(a.id),
    label: string(a.label),
    state: state(a.state),
    detail: string(a.detail),
  }
}
function setup(v: unknown): HostSetupStatus {
  const a = record(v)
  return {
    title: string(a.title),
    checks: array(setupCheck, a.checks),
    actionLabel: string(a.actionLabel),
    actionRequired: bool(a.actionRequired),
  }
}
function attempt(v: unknown): PullSynchronizationAttemptStatus {
  const a = record(v)
  return {
    httpResponseCode: integer(a.httpResponseCode),
    httpStatusText: string(a.httpStatusText),
    message: string(a.message),
    ok: bool(a.ok),
    receivedDisclosureEntryCount: nullable(integer, a.receivedDisclosureEntryCount),
    statusSource: source(a.statusSource),
    updated_at: string(a.updated_at),
  }
}
function settingsResponse(v: unknown): SettingsResponse {
  const a = record(v)
  return {
    apiKey: string(a.apiKey),
    channelDashboardUrl: string(a.channelDashboardUrl),
    channelDisplayName: string(a.channelDisplayName),
    channelVisitorDisclosureLanguageSettings: language(a.channelVisitorDisclosureLanguageSettings),
    compatibility: compatibility(a.compatibility),
    hasConnectedSuccessfullyAtLeastOnce: bool(a.hasConnectedSuccessfullyAtLeastOnce),
    ...(a.hostSetup === undefined ? {} : { hostSetup: setup(a.hostSetup) }),
    lastPullSynchronizationStatus: attempt(a.lastPullSynchronizationStatus),
    veratagDashboardBaseUrl: string(a.veratagDashboardBaseUrl),
  }
}
function verification(v: unknown): VerificationFileState {
  const a = record(v)
  return {
    exists: bool(a.exists),
    token: string(a.token),
    url: string(a.url),
  }
}
function verificationResponse(v: unknown): { verificationFile: VerificationFileState } {
  const a = record(v)
  return {
    verificationFile: verification(a.verificationFile),
  }
}
function pullStatus(v: unknown): PullSynchronizationStatusResponse {
  const a = record(v)
  return {
    entryCount: nullable(integer, a.entryCount),
    lastPullSynchronizationStatus: attempt(a.lastPullSynchronizationStatus),
    nextPullSynchronizationAt: nullable(string, a.nextPullSynchronizationAt),
    storedContentCount: integer(a.storedContentCount),
    storedContentSynchronizedAt: nullable(string, a.storedContentSynchronizedAt),
  }
}
function pullRun(v: unknown): PullSynchronizationRunResponse {
  const a = record(v)
  return {
    ...pullStatus(v),
    batchId: nullable(integer, a.batchId),
    message: string(a.message),
    ok: bool(a.ok),
  }
}
function renderStatusRow(v: unknown): RawRenderScriptStatus {
  const a = record(v)
  return {
    fileName: string(a.fileName),
    requiredVersion: string(a.requiredVersion),
    cachedVersion: nullable(string, a.cachedVersion),
    lastFetchOk: bool(a.lastFetchOk),
    lastFetchErrorMessage: nullable(string, a.lastFetchErrorMessage),
    lastFetchAt: nullable(string, a.lastFetchAt),
  }
}
function renderStatus(v: unknown): RenderScriptSyncStatusResponse {
  const a = record(v)
  return {
    ok: bool(a.ok),
    message: string(a.message),
    statuses: array(renderStatusRow, a.statuses),
  }
}
function issue(v: unknown): RawIssue {
  const a = record(v)
  return {
    id: nullable(integer, a.id),
    reason: string(a.reason),
    impact: string(a.impact),
    message: string(a.message),
    detectedAt: nullable(string, a.detectedAt),
  }
}
function embedded(v: unknown): RawEmbeddedPushApiStatus {
  const a = record(v)
  return {
    configured: bool(a.configured),
    enabled: bool(a.enabled),
    hasSecret: bool(a.hasSecret),
    secretStub: nullable(string, a.secretStub),
    lastPushAttemptAt: nullable(string, a.lastPushAttemptAt),
    lastPushAttemptStatus: nullable(string, a.lastPushAttemptStatus),
    lastPushAttemptStatusMessage: nullable(string, a.lastPushAttemptStatusMessage),
    lastSuccessfulPushAt: nullable(string, a.lastSuccessfulPushAt),
    lastSuccessfulPushMessage: nullable(string, a.lastSuccessfulPushMessage),
  }
}
function configuration(v: unknown): RawConfigurationEntry {
  const a = record(v)
  return {
    name: string(a.name),
    issues: array(issue, a.issues),
    placementRefs: array(string, a.placementRefs),
    slots: dictionary((value) => dictionary(slot, value), a.slots),
  }
}
function schema(v: unknown): RawPlacementEntry['schema'] {
  const a = record(v)
  return {
    schemaName: string(a.schemaName),
    schemaVersion: string(a.schemaVersion),
  }
}
function script(v: unknown): RawPlacementEntry['renderScript'] {
  const a = record(v)
  return {
    fileName: string(a.fileName),
    scriptReleaseVersion: string(a.scriptReleaseVersion),
  }
}
function placement(v: unknown): RawPlacementEntry {
  const a = record(v)
  return {
    name: string(a.name),
    issues: array(issue, a.issues),
    schema: schema(a.schema),
    renderScript: script(a.renderScript),
    rawParams: jsonValue(a.rawParams),
    slotBindings: dictionary(string, a.slotBindings),
  }
}
function template(v: unknown): RawTextTemplateEntry {
  const a = record(v)
  return {
    name: string(a.name),
    issues: array(issue, a.issues),
    texts: dictionary(string, a.texts),
  }
}
function rawContent(v: unknown): RawContentItem {
  const a = record(v)
  return {
    contentId: string(a.contentId),
    contentType: string(a.contentType),
    contentHtmlTag: string(a.contentHtmlTag),
    contentDisplay: jsonValue(a.contentDisplay),
    disclosureType: nullable(string, a.disclosureType),
    configurationRef: nullable(string, a.configurationRef),
    shouldBeDisclosed: nullable(bool, a.shouldBeDisclosed),
    issues: array(issue, a.issues),
  }
}
function rawPage(v: unknown): RawPage {
  const a = record(v)
  return {
    pageUrl: string(a.pageUrl),
    content: array(rawContent, a.content),
  }
}
function contentItem(v: unknown): ContentOverviewItem {
  const a = record(v)
  return {
    id: string(a.id),
    pageUrl: string(a.pageUrl),
    contentType: string(a.contentType),
    contentHtmlTag: string(a.contentHtmlTag),
    contentDisplay: jsonValue(a.contentDisplay),
    disclosureType: nullable(string, a.disclosureType),
    configurationRef: nullable(string, a.configurationRef),
    configurationName: nullable(string, a.configurationName),
    isDisclosed: nullable(bool, a.isDisclosed),
    issues: array(issue, a.issues),
  }
}
function pageUrl(v: unknown): ContentOverviewPageUrlOption {
  const a = record(v)
  return {
    pageUrl: string(a.pageUrl),
    contentCount: integer(a.contentCount),
  }
}
function pageUrls(v: unknown): { pageUrls: ContentOverviewPageUrlOption[] } {
  const a = record(v)
  return {
    pageUrls: array(pageUrl, a.pageUrls),
  }
}
function paths(v: unknown): RawChannelPaths {
  const a = record(v)
  return {
    channelDashboardPath: string(a.channelDashboardPath),
    channelDisclosureConfigurationsPath: string(a.channelDisclosureConfigurationsPath),
    channelDisclosureTextTemplatesPath: string(a.channelDisclosureTextTemplatesPath),
    channelDisclosurePlacementsPath: string(a.channelDisclosurePlacementsPath),
    channelContentManagementPath: string(a.channelContentManagementPath),
    channelSettingsPath: string(a.channelSettingsPath),
  }
}
function channel(v: unknown): RawDisclosuresResponse['channelDetails'] {
  const a = record(v)
  return {
    displayName: nullable(string, a.displayName),
    paths: paths(a.paths),
    pushApiStatus: nullable(embedded, a.pushApiStatus),
  }
}
function raw(v: unknown): RawDisclosuresResponse {
  const a = record(v)
  return {
    channelDetails: channel(a.channelDetails),
    configurations: dictionary(configuration, a.configurations),
    placements: dictionary(placement, a.placements),
    textTemplates: dictionary(template, a.textTemplates),
    pages: array(rawPage, a.pages),
  }
}
function pushStatus(v: unknown): PushApiStatus {
  const a = record(v)
  return {
    configured: bool(a.configured),
    enabled: bool(a.enabled),
    endpointUrl: nullable(string, a.endpointUrl),
    hasCredential: bool(a.hasCredential),
    secretStub: nullable(string, a.secretStub),
    lastPushAttemptAt: nullable(string, a.lastPushAttemptAt),
    lastPushAttemptStatus: nullable(pushAttempt, a.lastPushAttemptStatus),
    lastPushAttemptStatusMessage: nullable(string, a.lastPushAttemptStatusMessage),
    lastSuccessfulPushAt: nullable(string, a.lastSuccessfulPushAt),
    lastSuccessfulPushMessage: nullable(string, a.lastSuccessfulPushMessage),
    receivingUrl: string(a.receivingUrl),
  }
}
function receipt(v: unknown): PushReceivedLogEntry {
  const a = record(v)
  return {
    id: integer(a.id),
    receivedAt: string(a.receivedAt),
    instruction: string(a.instruction),
    ref: nullable(string, a.ref),
    appliedSuccessfully: bool(a.appliedSuccessfully),
    errorMessage: nullable(string, a.errorMessage),
  }
}
function contentPage(v: unknown): ContentOverviewPage {
  const a = record(v)
  return {
    content: array(contentItem, a.content),
    totalPages: integer(a.totalPages),
    totalElements: integer(a.totalElements),
    pageNumber: integer(a.pageNumber),
    pageSize: integer(a.pageSize),
    first: bool(a.first),
    last: bool(a.last),
    numberOfElements: integer(a.numberOfElements),
    empty: bool(a.empty),
  }
}
function receiptPage(v: unknown): PushReceivedLogPage {
  const a = record(v)
  return {
    content: array(receipt, a.content),
    totalPages: integer(a.totalPages),
    totalElements: integer(a.totalElements),
    pageNumber: integer(a.pageNumber),
    pageSize: integer(a.pageSize),
    first: bool(a.first),
    last: bool(a.last),
    numberOfElements: integer(a.numberOfElements),
    empty: bool(a.empty),
  }
}
function unregister(v: unknown): UnregisterFromChannelResult {
  const a = record(v)
  return {
    ok: bool(a.ok),
    backendRemovalWarning: nullable(string, a.backendRemovalWarning),
  }
}
async function requestAdminUiBridge<T>(
  path: string,
  decode: (value: unknown) => T,
  init: { method: AdminMethod; body?: string },
): Promise<T> {
  const body: unknown = init.body === undefined ? undefined : JSON.parse(init.body)
  const request = loadVeratagAdminConfig().request
  return decode(await request(path, init.method, body === undefined ? undefined : jsonValue(body)))
}

export async function loadAdminSettings(): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', settingsResponse, { method: 'GET' })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateAdminSettings(
  payload: SettingsUpdatePayload,
): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', settingsResponse, {
    body: JSON.stringify(payload),
    method: 'POST',
  })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateVisitorDisclosureLanguageSettings(
  preferredMode: ChannelVisitorDisclosureLanguageMode,
  fallbackLanguageBcp47: SupportedDisclosureLanguage,
): Promise<ChannelVisitorDisclosureLanguageSettings> {
  return requestAdminUiBridge('visitor-disclosure-language-settings', language, {
    body: JSON.stringify({ preferredMode, fallbackLanguageBcp47 }),
    method: 'PUT',
  })
}

/** Runs the host's one-click setup action and returns the refreshed checklist. */
export async function runHostSetup(): Promise<HostSetupStatus> {
  return requestAdminUiBridge('host-setup', setup, { body: JSON.stringify({}), method: 'POST' })
}

export async function loadVerificationFile(): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', verificationResponse, { method: 'GET' })
}
export async function configureVerificationFile(
  verificationFileToken: string,
): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge('verification-file', verificationResponse, {
    body: JSON.stringify({ verificationFileToken }),
    method: 'POST',
  })
}
export async function removeVerificationFile(): Promise<{
  verificationFile: VerificationFileState
}> {
  return requestAdminUiBridge('verification-file', verificationResponse, { method: 'DELETE' })
}

export async function runPullSynchronization(): Promise<PullSynchronizationRunResponse> {
  return requestAdminUiBridge('pull-synchronization/run', pullRun, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPullSynchronizationStatus(): Promise<PullSynchronizationStatusResponse> {
  return requestAdminUiBridge('pull-synchronization/status', pullStatus, { method: 'GET' })
}
export async function loadRawDisclosures(): Promise<RawDisclosuresResponse> {
  return requestAdminUiBridge('raw-disclosures', raw, { method: 'GET' })
}

function buildContentOverviewQueryString(query: ContentOverviewQuery): string {
  const params = new URLSearchParams()
  if (query.searchText.trim() !== '') params.set('searchText', query.searchText.trim())
  for (const contentType of query.contentTypes) params.append('contentType[]', contentType)
  for (const disclosureType of query.disclosureTypes)
    params.append('disclosureType[]', disclosureType)
  for (const pageUrl of query.pageUrls) params.append('pageUrl[]', pageUrl)
  if (query.isDisclosed !== null) params.set('isDisclosed', String(query.isDisclosed))
  for (const issueImpact of query.issueImpacts) params.append('issueImpact[]', issueImpact)
  if (query.sortBy !== null) {
    params.set('sortBy', query.sortBy)
    params.set('sortDir', query.sortDir)
  }
  params.set('pageNumber', String(query.pageNumber))
  params.set('pageSize', String(query.pageSize))
  return params.toString()
}

export async function loadContentOverviewPage(
  query: ContentOverviewQuery,
): Promise<ContentOverviewPage> {
  return requestAdminUiBridge(
    `content-overview?${buildContentOverviewQueryString(query)}`,
    contentPage,
    {
      method: 'GET',
    },
  )
}

export async function loadContentOverviewPageUrls(): Promise<{
  pageUrls: ContentOverviewPageUrlOption[]
}> {
  return requestAdminUiBridge('content-overview/page-urls', pageUrls, { method: 'GET' })
}

export async function loadRenderScriptSyncStatus(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/status', renderStatus, { method: 'GET' })
}
export async function runRenderScriptSync(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/pull', renderStatus, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadPushApiStatus(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', pushStatus, { method: 'GET' })
}
export async function configurePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', pushStatus, { body: JSON.stringify({}), method: 'PUT' })
}
export async function setPushApiEnabled(enabled: boolean): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api/enabled', pushStatus, {
    body: JSON.stringify({ enabled }),
    method: 'PATCH',
  })
}
export async function removePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', pushStatus, { method: 'DELETE' })
}

export type UnregisterFromChannelResult = {
  ok: boolean
  backendRemovalWarning: string | null
}

/**
 * Tells the backend to remove this channel's push API configuration, then
 * resets this plugin's own local state back to exactly how it was on a
 * fresh install — same local reset an authenticated CHANNEL_DELETE push
 * from the backend would trigger. After this resolves, every other
 * settings/status value this admin UI holds is stale and the page should
 * reload or re-fetch everything from scratch.
 */
export async function unregisterFromChannel(): Promise<UnregisterFromChannelResult> {
  return requestAdminUiBridge('unregister-from-channel', unregister, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPushReceivedLogPage(
  pageNumber: number,
  pageSize: number,
): Promise<PushReceivedLogPage> {
  return requestAdminUiBridge(
    `push-api/recent?pageNumber=${encodeURIComponent(String(pageNumber))}&pageSize=${encodeURIComponent(String(pageSize))}`,
    receiptPage,
    { method: 'GET' },
  )
}
export async function loadPushReceivedLog(limit = 50): Promise<PushReceivedLogEntry[]> {
  const page = await loadPushReceivedLogPage(1, limit)
  return page.content
}

export { EMPTY_PUSH_API_STATUS, EMPTY_PULL_SYNCHRONIZATION_STATUS }
export type {
  PullSynchronizationStatusResponse,
  PushApiStatus,
  PushReceivedLogEntry,
  RawChannelPaths,
  RawConfigurationEntry,
  RawContentItem,
  RawDisclosuresResponse,
  RawEmbeddedPushApiStatus,
  RawIssue,
  RawPage,
  RawPlacementEntry,
  RawRenderScriptStatus,
  RawTextTemplateEntry,
  RenderScriptSyncStatusResponse,
  SettingsResponse,
  PullSynchronizationRunResponse,
  PullSynchronizationAttemptStatus,
  VerificationFileState,
}
