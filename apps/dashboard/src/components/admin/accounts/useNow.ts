import { onMounted, onUnmounted, readonly, ref, type Ref } from 'vue'

const now = ref(Date.now())
let timer: ReturnType<typeof setInterval> | undefined
let watchers = 0

export function useNow(): Readonly<Ref<number>> {
  onMounted(() => {
    watchers += 1
    now.value = Date.now()
    if (timer === undefined) {
      timer = setInterval(() => {
        now.value = Date.now()
      }, 30_000)
    }
  })
  onUnmounted(() => {
    watchers -= 1
    if (watchers === 0 && timer !== undefined) {
      clearInterval(timer)
      timer = undefined
    }
  })
  return readonly(now)
}

export function tick(): void {
  now.value = Date.now()
}
