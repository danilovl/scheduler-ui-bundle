<template>
  <Transition name="fade">
    <div v-if="modal.isOpen && modal.options" class="modal-overlay" @click.self="modal.close(false)">
      <div
        ref="dialog"
        class="modal"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="titleId"
        @keydown.esc.prevent.stop="modal.close(false)"
        @keydown.tab="trapFocus"
      >
        <div class="modal-header">
          <h2 :id="titleId" class="modal-title">
            <span :class="['modal-icon', { 'modal-icon-danger': modal.options.type === 'danger' }]">
              <Icon :name="modal.options.icon ?? (modal.options.type === 'danger' ? 'trash' : 'play')" :size="16" />
            </span>
            {{ modal.options.title }}
          </h2>
          <button type="button" class="btn btn-ghost btn-icon" :aria-label="t('close')" @click="modal.close(false)">
            <Icon name="close" :size="16" />
          </button>
        </div>
        <div class="modal-body">
          <p>{{ modal.options.message }}</p>
          <ul v-if="modal.options.details?.length" class="modal-details">
            <li v-for="detail in modal.options.details" :key="detail">
              <code>{{ detail }}</code>
            </li>
          </ul>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" @click="modal.close(false)">
            {{ modal.options.cancelText }}
          </button>
          <button
            ref="confirmButton"
            type="button"
            :class="['btn', modal.options.type === 'danger' ? 'btn-danger' : 'btn-primary']"
            @click="modal.close(true)"
          >
            {{ modal.options.confirmText }}
            <kbd class="kbd kbd-inverse">↵</kbd>
          </button>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { nextTick, ref, watch } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useModalStore } from '@/stores/useModalStore'
import { useI18n } from '@/i18n/useI18n'

const modal = useModalStore()
const { t } = useI18n()
const dialog = ref<HTMLElement | null>(null)
const confirmButton = ref<HTMLButtonElement | null>(null)
const titleId = 'confirm-modal-title'
let previousFocus: HTMLElement | null = null

watch(
  () => {
    return modal.isOpen
  },
  async (open) => {
    if (open) {
      previousFocus = document.activeElement as HTMLElement | null
      await nextTick()
      confirmButton.value?.focus()

      return
    }

    previousFocus?.focus()
  },
)

function trapFocus(event: KeyboardEvent): void {
  const focusable = dialog.value?.querySelectorAll<HTMLElement>('button')
  if (!focusable || focusable.length === 0) {
    return
  }

  const first = focusable[0]
  const last = focusable[focusable.length - 1]

  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault()
    first.focus()
  }
}
</script>
