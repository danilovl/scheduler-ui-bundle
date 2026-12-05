import { ref, watchEffect } from 'vue'

type Theme = 'light' | 'dark'

const STORAGE_KEY = 'danilovl.scheduler_ui.theme'

function detectTheme(): Theme {
  const stored = localStorage.getItem(STORAGE_KEY)
  if (stored === 'light' || stored === 'dark') {
    return stored
  }

  return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

const currentTheme = ref<Theme>(detectTheme())

watchEffect(() => {
  document.documentElement.classList.toggle('dark', currentTheme.value === 'dark')
})

function toggleTheme(): void {
  currentTheme.value = currentTheme.value === 'light' ? 'dark' : 'light'
  localStorage.setItem(STORAGE_KEY, currentTheme.value)
}

export function useTheme() {
  return { currentTheme, toggleTheme }
}
