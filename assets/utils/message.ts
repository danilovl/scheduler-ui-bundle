import type { Message, Task } from '@/types'

function fieldValue(message: Message, name: string): string | null {
  const field = message.fields.find((item) => {
    return item.name === name
  })

  if (!field) {
    return null
  }

  return field.value.replace(/^"(.*)"$/s, '$1').replace(/\\\\/g, '\\')
}

function shortName(value: string): string {
  const parts = value.split('\\')

  return parts[parts.length - 1] ?? value
}

export function messageSummary(message: Message | null): string {
  if (!message) {
    return ''
  }

  const command = fieldValue(message, 'input')
  if (message.class.endsWith('RunCommandMessage') && command !== null) {
    return command
  }

  const serviceId = fieldValue(message, 'serviceId')
  if (message.class.endsWith('ServiceCallMessage') && serviceId !== null) {
    const method = fieldValue(message, 'method') ?? '__invoke'

    return `${shortName(serviceId)}::${method}()`
  }

  return message.fields
    .map((field) => {
      return `${field.name}: ${field.value}`
    })
    .join(', ')
}

export function taskDisplayName(task: Task): string {
  const message = task.messages[0] ?? null
  const isWrapper = message !== null && /(RunCommandMessage|ServiceCallMessage)$/.test(message.class)

  return isWrapper ? messageSummary(message) || task.title : task.title
}
