import { ref } from 'vue'

const now = ref(Date.now())
let offset = 0
let timer: number | null = null

function tick(): void {
  now.value = Date.now() + offset
}

export function setServerTime(serverTime: number): void {
  offset = serverTime - Date.now()
  tick()
}

export function useNow() {
  if (timer === null) {
    timer = window.setInterval(tick, 1000)
  }

  return { now }
}
