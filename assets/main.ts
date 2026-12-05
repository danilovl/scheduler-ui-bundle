import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from '@/App.vue'
import { configureApi } from '@/services/api'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import type { AppConfig } from '@/types'
import '@/style/app.css'

function readConfig(element: HTMLElement): Partial<AppConfig> {
  try {
    return JSON.parse(element.dataset.config || '{}') as Partial<AppConfig>
  } catch {
    return {}
  }
}

const appElement = document.getElementById('app')

if (appElement) {
  configureApi(appElement.dataset.apiPrefix || '', appElement.dataset.csrfToken || '')

  const app = createApp(App)
  app.use(createPinia())

  const store = useSchedulerStore()
  store.config = { ...store.config, ...readConfig(appElement) }

  app.mount(appElement)

  void store.load()
}
