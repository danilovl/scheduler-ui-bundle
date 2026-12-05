<template>
  <div class="task-details">
    <div class="details-grid">
      <div class="details-panel details-panel-wide">
        <TaskStatsPanel :task="task" />
      </div>

      <div class="details-panel">
        <h3 class="panel-title">{{ t('message') }}</h3>
        <div v-for="(message, index) in task.messages" :key="index" class="message-block">
          <div class="message-class">
            <code class="mono">{{ message.class }}</code>
            <CopyButton :text="message.class" />
          </div>
          <p v-if="message.description" class="message-description">{{ message.description }}</p>
          <table v-if="message.fields.length" class="kv-table">
            <tbody>
              <tr v-for="field in message.fields" :key="field.name">
                <th scope="row">{{ field.name }}</th>
                <td>
                  <code class="mono">{{ field.value }}</code>
                  <span class="kv-type">{{ field.type }}</span>
                </td>
              </tr>
            </tbody>
          </table>
          <p v-else class="text-muted small">{{ t('noFields') }}</p>
          <div v-if="message.stamps.length" class="tag-line">
            <span class="tag-label">{{ t('stamps') }}</span>
            <span v-for="stamp in message.stamps" :key="stamp" class="tag tag-mono">{{ stamp }}</span>
          </div>
          <div v-if="message.redispatchTransports.length" class="tag-line">
            <span class="tag-label">{{ t('redispatchTo') }}</span>
            <span v-for="transport in message.redispatchTransports" :key="transport" class="tag tag-mono">
              {{ transport }}
            </span>
          </div>
        </div>
        <dl class="meta-list">
          <div>
            <dt>{{ t('provider') }}</dt>
            <dd class="mono">{{ task.provider }}</dd>
          </div>
          <div>
            <dt>ID</dt>
            <dd class="mono">{{ task.id }}</dd>
          </div>
        </dl>
      </div>

      <div class="details-panel">
        <h3 class="panel-title">{{ t('trigger') }}</h3>
        <p class="trigger-human-lg">{{ humanTrigger }}</p>
        <dl class="meta-list">
          <div v-if="task.trigger.expression">
            <dt>{{ t('expression') }}</dt>
            <dd>
              <code class="mono">{{ task.trigger.expression }}</code>
            </dd>
          </div>
          <div>
            <dt>{{ t('trigger') }}</dt>
            <dd class="mono">{{ task.trigger.description }}</dd>
          </div>
          <div v-if="task.trigger.timezone">
            <dt>{{ t('timezone') }}</dt>
            <dd>{{ task.trigger.timezone }}</dd>
          </div>
          <div v-if="task.trigger.jitterSeconds">
            <dt>{{ t('jitterLabel') }}</dt>
            <dd>{{ t('jitter', { seconds: task.trigger.jitterSeconds }) }}</dd>
          </div>
          <div v-if="task.trigger.decorators.length">
            <dt>{{ t('decorators') }}</dt>
            <dd class="mono">{{ task.trigger.decorators.join(' → ') }}</dd>
          </div>
          <div>
            <dt>{{ t('triggerClass') }}</dt>
            <dd class="mono">{{ shortClassName(task.trigger.class) }}</dd>
          </div>
        </dl>

        <h4 class="panel-subtitle">{{ t('upcomingRuns') }}</h4>
        <ol v-if="task.nextRuns.length" class="upcoming-list">
          <li v-for="run in task.nextRuns" :key="run">
            <span class="upcoming-date">{{ formatDateTime(run, currentLocale) }}</span>
            <RelativeTime :value="run" class="upcoming-relative" />
          </li>
        </ol>
        <p v-else class="text-muted small">{{ t('noNextRun') }}</p>
      </div>

      <div class="details-panel details-panel-wide">
        <RunHistory :task="task" />
      </div>
    </div>

    <div class="details-footer">
      <button type="button" class="btn btn-secondary" @click="store.collapseTask(task)">
        <Icon name="arrowUp" :size="14" />
        {{ t('collapse') }}
      </button>
      <button v-if="returnLabel" type="button" class="btn btn-ghost" @click="store.returnBack(task)">
        {{ returnLabel }}
      </button>
      <span class="text-muted small hide-mobile">{{ t('collapseHint') }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import CopyButton from '@/components/UI/CopyButton.vue'
import Icon from '@/components/UI/Icon.vue'
import { useSchedulerStore } from '@/stores/useSchedulerStore'
import RelativeTime from '@/components/UI/RelativeTime.vue'
import RunHistory from '@/components/Schedule/RunHistory.vue'
import TaskStatsPanel from '@/components/Schedule/TaskStatsPanel.vue'
import { useI18n } from '@/i18n/useI18n'
import { humanizeTrigger } from '@/utils/trigger'
import { formatDateTime, shortClassName } from '@/utils/format'
import type { Task } from '@/types'

const props = defineProps<{ task: Task }>()
const { t, currentLocale } = useI18n()
const store = useSchedulerStore()

const returnLabel = computed<string | null>(() => {
  if (store.returnTab === 'activity') {
    return t('backTo', { tab: t('tabActivity') })
  }

  if (store.returnTab === 'upcoming') {
    return t('backTo', { tab: t('tabUpcoming') })
  }

  return null
})

const humanTrigger = computed(() => {
  return humanizeTrigger(props.task.trigger, currentLocale.value, t)
})
</script>
