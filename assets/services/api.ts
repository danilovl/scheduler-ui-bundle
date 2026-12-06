import axios, { AxiosError } from 'axios'
import type { Activity, AppConfig, History, Overview, RunRecord, RunResult } from '@/types'

let apiPrefix = ''
let csrfToken = ''

const client = axios.create({
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

export function configureApi(prefix: string, token: string): void {
  apiPrefix = prefix.replace(/\/$/, '')
  csrfToken = token
}

export function getErrorKey(error: unknown): string {
  if (error instanceof AxiosError) {
    const message = error.response?.data?.message
    if (typeof message === 'string') {
      return message
    }

    const status = error.response?.status
    if (status === 401 || status === 403) {
      return 'accessDenied'
    }

    if (status !== undefined && status >= 500) {
      return 'serverError'
    }
  }

  return 'unknownError'
}

function taskUrl(scheduleName: string, taskId: string): string {
  return `${apiPrefix}/schedules/${encodeURIComponent(scheduleName)}/tasks/${encodeURIComponent(taskId)}`
}

export async function fetchConfig(): Promise<AppConfig> {
  const response = await client.get<AppConfig>(`${apiPrefix}/config`)

  return response.data
}

export async function fetchOverview(): Promise<Overview> {
  const response = await client.get<Overview>(`${apiPrefix}/schedules`)

  return response.data
}

export async function fetchHistory(scheduleName: string, taskId: string): Promise<History> {
  const response = await client.get<History>(`${taskUrl(scheduleName, taskId)}/history`)

  return response.data
}

export async function runTask(scheduleName: string, taskId: string): Promise<RunResult> {
  const response = await client.post<RunResult>(`${taskUrl(scheduleName, taskId)}/run`, null, {
    headers: { 'X-CSRF-Token': csrfToken },
  })

  return response.data
}

export async function clearHistory(scheduleName: string, taskId: string): Promise<void> {
  await client.delete(`${taskUrl(scheduleName, taskId)}/history`, {
    headers: { 'X-CSRF-Token': csrfToken },
  })
}

function runUrl(scheduleName: string, taskId: string, runId: string): string {
  return `${taskUrl(scheduleName, taskId)}/history/${encodeURIComponent(runId)}`
}

export async function interruptRun(scheduleName: string, taskId: string, runId: string): Promise<RunRecord> {
  const response = await client.post<RunRecord>(`${runUrl(scheduleName, taskId, runId)}/interrupt`, null, {
    headers: { 'X-CSRF-Token': csrfToken },
  })

  return response.data
}

export async function deleteRun(scheduleName: string, taskId: string, runId: string): Promise<void> {
  await client.delete(runUrl(scheduleName, taskId, runId), {
    headers: { 'X-CSRF-Token': csrfToken },
  })
}

export async function pauseTask(scheduleName: string, taskId: string): Promise<void> {
  await client.post(`${taskUrl(scheduleName, taskId)}/pause`, null, {
    headers: { 'X-CSRF-Token': csrfToken },
  })
}

export async function resumeTask(scheduleName: string, taskId: string): Promise<void> {
  await client.delete(`${taskUrl(scheduleName, taskId)}/pause`, {
    headers: { 'X-CSRF-Token': csrfToken },
  })
}

export async function fetchActivity(hours: number): Promise<Activity> {
  const response = await client.get<Activity>(`${apiPrefix}/activity`, { params: { hours } })

  return response.data
}
