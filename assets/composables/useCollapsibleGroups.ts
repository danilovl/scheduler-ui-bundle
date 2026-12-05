import { ref } from 'vue'

const STORAGE_PREFIX = 'danilovl.scheduler_ui.open_days.'

function readKeys(storageKey: string): Set<string> {
  try {
    const value: unknown = JSON.parse(localStorage.getItem(storageKey) ?? '[]')
    const keys = Array.isArray(value)
      ? value.filter((item): item is string => {
          return typeof item === 'string'
        })
      : []

    return new Set(keys)
  } catch {
    return new Set()
  }
}

export function useCollapsibleGroups(name: string) {
  const storageKey = `${STORAGE_PREFIX}${name}`
  const openKeys = ref<Set<string>>(readKeys(storageKey))

  function save(keys: Set<string>): void {
    openKeys.value = keys
    localStorage.setItem(storageKey, JSON.stringify([...keys]))
  }

  function isOpen(key: string): boolean {
    return openKeys.value.has(key)
  }

  function toggle(key: string): void {
    const keys = new Set(openKeys.value)

    if (keys.has(key)) {
      keys.delete(key)
    } else {
      keys.add(key)
    }

    save(keys)
  }

  function openAll(keys: string[]): void {
    save(new Set(keys))
  }

  function closeAll(): void {
    save(new Set())
  }

  return { isOpen, toggle, openAll, closeAll }
}
