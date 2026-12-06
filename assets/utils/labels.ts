import type { TranslationKey } from '@/i18n/translations'
import type { RunStatus, TaskState } from '@/types'

export const TASK_LABELS: Record<TaskState, TranslationKey> = {
  ok: 'stateOk',
  failed: 'stateFailed',
  running: 'stateRunning',
  queued: 'stateQueued',
  overdue: 'stateOverdue',
  never: 'stateNever',
  finished: 'stateFinished',
  error: 'stateError',
  paused: 'statePaused',
  stalled: 'stateStalled',
}

export const RUN_LABELS: Record<RunStatus, TranslationKey> = {
  success: 'statusSuccess',
  failed: 'statusFailed',
  running: 'statusRunning',
  queued: 'statusQueued',
  skipped: 'statusSkipped',
  interrupted: 'statusInterrupted',
}

export const STATUS_VARIANTS: Record<TaskState | RunStatus, string> = {
  ok: 'success',
  success: 'success',
  failed: 'danger',
  error: 'danger',
  overdue: 'warning',
  running: 'info',
  queued: 'info',
  never: 'muted',
  finished: 'muted',
  paused: 'muted',
  skipped: 'muted',
  stalled: 'warning',
  interrupted: 'danger',
}
