import { defineStore } from 'pinia'
import { ref } from 'vue'

export interface ConfirmOptions {
  title: string
  message: string
  details?: string[]
  confirmText: string
  cancelText: string
  type?: 'primary' | 'danger'
  icon?: string
}

export const useModalStore = defineStore('modal', () => {
  const isOpen = ref(false)
  const options = ref<ConfirmOptions | null>(null)
  let resolver: ((value: boolean) => void) | null = null

  function confirm(value: ConfirmOptions): Promise<boolean> {
    resolver?.(false)
    options.value = value
    isOpen.value = true

    return new Promise((resolve) => {
      resolver = resolve
    })
  }

  function close(result: boolean): void {
    isOpen.value = false
    resolver?.(result)
    resolver = null
  }

  return { isOpen, options, confirm, close }
})
