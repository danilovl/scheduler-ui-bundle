import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface Toast {
  id: number
  message: string
  detail?: string
  type: 'success' | 'error' | 'warning' | 'info'
}

export const useToastStore = defineStore('toast', () => {
  const toasts = ref<Toast[]>([])
  let nextId = 0

  function add(type: Toast['type'], message: string, detail?: string, duration = 5000): void {
    const exists = toasts.value.some((toast) => {
      return toast.message === message && toast.type === type && toast.detail === detail
    })
    if (exists) {
      return
    }

    const id = nextId++
    toasts.value.push({ id, message, detail, type })

    if (duration > 0) {
      setTimeout(() => {
        remove(id)
      }, duration)
    }
  }

  function success(message: string, detail?: string): void {
    add('success', message, detail)
  }

  function error(message: string, detail?: string): void {
    add('error', message, detail, 9000)
  }

  function warning(message: string, detail?: string): void {
    add('warning', message, detail)
  }

  function info(message: string, detail?: string): void {
    add('info', message, detail)
  }

  function remove(id: number): void {
    const index = toasts.value.findIndex((toast) => {
      return toast.id === id
    })
    if (index !== -1) {
      toasts.value.splice(index, 1)
    }
  }

  return { toasts, success, error, warning, info, remove }
})
