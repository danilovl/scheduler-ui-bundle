export type TaskState =
  'ok' | 'failed' | 'running' | 'queued' | 'overdue' | 'never' | 'finished' | 'error' | 'paused' | 'stalled'

export type RunStatus = 'running' | 'queued' | 'success' | 'failed' | 'skipped' | 'interrupted'

export type RunSource = 'scheduler' | 'manual'

export type RunMode = 'sync' | 'async'

export type WorkerState = 'running' | 'stopped' | 'stale' | 'unknown'

export type TriggerType = 'cron' | 'periodic' | 'callback' | 'custom'

export type StateFilter = 'all' | TaskState

export type ViewMode = 'grouped' | 'table'

export type AppTab = 'tasks' | 'activity' | 'upcoming'

export type SortKey = 'default' | 'name' | 'status' | 'nextRun' | 'lastRun' | 'duration' | 'successRate'

export type SortDirection = 'asc' | 'desc'

export interface RunRecord {
  id: string
  scheduleName: string
  taskId: string
  source: RunSource
  status: RunStatus
  startedAt: string
  finishedAt: string | null
  durationMs: number | null
  scheduledAt: string | null
  messageClass: string | null
  transport: string | null
  error: string | null
  pid: number | null
}

export interface Trigger {
  type: TriggerType
  class: string
  description: string
  expression: string | null
  intervalSeconds: number | null
  jitterSeconds: number | null
  timezone: string | null
  decorators: string[]
}

export interface MessageField {
  name: string
  value: string
  type: string
}

export interface Message {
  class: string
  shortClass: string
  description: string | null
  fields: MessageField[]
  stamps: string[]
  redispatchTransports: string[]
}

export interface TaskStats {
  total: number
  success: number
  failed: number
  skipped: number
  successRate: number | null
  averageDurationMs: number | null
  maxDurationMs: number | null
  recentStatuses: RunStatus[]
  lastFailure: RunRecord | null
}

export interface Task {
  id: string
  scheduleName: string
  title: string
  provider: string
  trigger: Trigger
  state: TaskState
  messages: Message[]
  nextRunAt: string | null
  nextRuns: string[]
  expectedRunAt: string | null
  overdue: boolean
  lastRun: RunRecord | null
  error: string | null
  paused: boolean
  pausedAt: string | null
  stats: TaskStats
  stalled: boolean
}

export interface Worker {
  state: WorkerState
  transport: string
  command: string
  startedAt: string | null
  lastSeenAt: string | null
  pid: number | null
}

export interface Schedule {
  name: string
  transport: string
  worker: Worker
  providerClass: string | null
  stateful: boolean
  lock: string | null
  processOnlyLastMissedRun: boolean
  tasks: Task[]
  error: string | null
}

export interface Overview {
  generatedAt: string
  schedules: Schedule[]
}

export interface AppConfig {
  allowManualRun: boolean
  allowPause: boolean
  runMode: RunMode
  refreshInterval: number
  historySize: number
  nextRunsCount: number
  overdueTolerance: number
}

export interface RunResult {
  success: boolean
  records: RunRecord[]
}

export interface History {
  scheduleName: string
  taskId: string
  items: RunRecord[]
}

export interface UpcomingRun {
  scheduleName: string
  taskId: string
  runAt: string
}

export interface Activity {
  generatedAt: string
  until: string
  hours: number
  runs: RunRecord[]
  upcoming: UpcomingRun[]
  upcomingTruncated: boolean
}
