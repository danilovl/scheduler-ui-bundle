<template>
  <Transition name="fade">
    <div v-if="open" class="modal-overlay" @click.self="emit('close')">
      <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="shortcuts-title">
        <div class="modal-header">
          <h2 id="shortcuts-title" class="modal-title">
            <span class="modal-icon"><Icon name="keyboard" :size="16" /></span>
            {{ t('shortcuts') }}
          </h2>
          <button
            ref="closeButton"
            type="button"
            class="btn btn-ghost btn-icon"
            :aria-label="t('close')"
            @click="emit('close')"
          >
            <Icon name="close" :size="16" />
          </button>
        </div>
        <div class="modal-body">
          <dl class="shortcut-list">
            <div v-for="item in items" :key="item.key" class="shortcut-item">
              <dt>
                <kbd class="kbd">{{ item.key }}</kbd>
              </dt>
              <dd>{{ item.label }}</dd>
            </div>
          </dl>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import Icon from '@/components/UI/Icon.vue'
import { useI18n } from '@/i18n/useI18n'

const props = defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()
const { t } = useI18n()
const closeButton = ref<HTMLButtonElement | null>(null)

const items = computed(() => {
  return [
    { key: '1 2 3', label: t('shortcutTabs') },
    { key: '/', label: t('shortcutSearch') },
    { key: 'R', label: t('shortcutRefresh') },
    { key: 'G', label: t('shortcutGroup') },
    { key: 'T', label: t('shortcutTheme') },
    { key: '?', label: t('shortcutHelp') },
    { key: 'Esc', label: t('shortcutEscape') },
  ]
})

watch(
  () => {
    return props.open
  },
  async (open) => {
    if (open) {
      await nextTick()
      closeButton.value?.focus()
    }
  },
)
</script>
