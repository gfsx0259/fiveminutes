<template>
  <div
    ref="rootEl"
    class="period-picker"
    :class="{ 'period-picker--open': open, 'period-picker--left': align === 'left', 'period-picker--bar': bar }"
  >
    <button type="button" class="period-picker__button" :aria-expanded="open" @click="toggle">
      <template v-if="bar">
        <span class="period-picker__label">
          <v-icon icon="mdi-calendar-month-outline" size="20" />
          Date Range
        </span>
        <span class="period-picker__interval">
          {{ title }}
          <v-icon icon="mdi-chevron-down" size="18" class="period-picker__chevron" />
        </span>
        <span class="period-picker__dates">
          <span>{{ all ? 'All time' : dates }}</span>
        </span>
        <span class="period-picker__zone" :title="activeZone">
          <GlobeIcon :size="19" class="period-picker__zone-icon" />
          <span>{{ zoneShort }}</span>
          <v-icon icon="mdi-chevron-down" size="18" class="period-picker__chevron" />
        </span>
      </template>
      <template v-else>
        <v-icon icon="mdi-calendar-range" size="18" />
        <span class="period-picker__title">{{ title }}</span>
        <span v-if="!all" class="period-picker__dates">{{ dates }}</span>
        <v-icon icon="mdi-chevron-down" size="18" class="period-picker__chevron" />
      </template>
    </button>

    <Teleport to="body" :disabled="!mobileModal">
    <div
      v-if="open && mobileModal"
      class="period-picker__scrim"
      @mousedown="close"
    />
    <Transition name="period-picker-pop">
    <div
      v-if="open"
      ref="panelEl"
      class="period-picker__popup"
      :class="{
        'period-picker__popup--bar': bar,
        'period-picker__popup--cal': !!fieldCal,
        'period-picker__popup--modal': mobileModal,
      }"
      role="dialog"
      aria-label="Choose period"
      aria-modal="true"
    >
      <header v-if="mobileModal" class="period-picker__modal-head">
        <h2>Date Range</h2>
        <button type="button" class="period-picker__modal-close" aria-label="Close" @click="close">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>
      <div class="period-picker__sheet">
      <div class="period-picker__body">
        <div class="period-picker__presets">
          <p v-if="bar" class="period-picker__heading">Quick Ranges</p>
          <button
            v-if="allowAll"
            type="button"
            :class="{ 'period-picker__preset--on': selectedAll }"
            @click="pickAll"
          >
            <v-icon v-if="bar" icon="mdi-calendar-blank-outline" size="18" />
            <span>All time</span>
            <v-icon v-if="bar && selectedAll" icon="mdi-check" size="17" class="period-picker__check" />
          </button>
          <button
            v-for="item in periodItems"
            :key="item.value"
            type="button"
            :class="{ 'period-picker__preset--on': !selectedAll && selectedKey === item.value }"
            @click="pickPreset(item.value)"
          >
            <v-icon v-if="bar" :icon="presetIcon(item.value)" size="18" />
            <span>{{ item.title }}</span>
            <v-icon
              v-if="bar && !selectedAll && selectedKey === item.value"
              icon="mdi-check"
              size="17"
              class="period-picker__check"
            />
          </button>
          <button
            type="button"
            :class="{ 'period-picker__preset--on': !selectedAll && selectedKey === 'custom' }"
            @click="pickCustom"
          >
            <v-icon v-if="bar" icon="mdi-calendar-month-outline" size="18" />
            <span>Custom range</span>
            <v-icon
              v-if="bar && !selectedAll && selectedKey === 'custom'"
              icon="mdi-check"
              size="17"
              class="period-picker__check"
            />
          </button>
        </div>

        <div v-if="bar" class="period-picker__editor" :class="{ 'period-picker__editor--solo': !hasZone }">
          <div class="period-picker__dates-col">
            <p class="period-picker__heading">Date Range</p>
            <label class="period-picker__field">
              <span>From</span>
              <span
                ref="fromAnchorEl"
                class="period-picker__date-input"
                :class="{ 'period-picker__date-input--bad': fromInvalid }"
              >
                <button type="button" aria-label="Choose From date" @click.stop="toggleFieldCal('from')">
                  <v-icon icon="mdi-calendar-month-outline" size="19" />
                </button>
                <input
                  :value="fromText"
                  inputmode="decimal"
                  maxlength="10"
                  placeholder="DD.MM.YYYY"
                  autocomplete="off"
                  aria-label="From"
                  @focus="openFieldCal('from')"
                  @click="openFieldCal('from')"
                  @keydown.arrow-down.prevent="openFieldCal('from')"
                  @input="onFromInput"
                >
              </span>
            </label>
            <label class="period-picker__field">
              <span>To</span>
              <span
                ref="toAnchorEl"
                class="period-picker__date-input"
                :class="{ 'period-picker__date-input--bad': toInvalid }"
              >
                <button type="button" aria-label="Choose To date" @click.stop="toggleFieldCal('to')">
                  <v-icon icon="mdi-calendar-month-outline" size="19" />
                </button>
                <input
                  :value="toText"
                  inputmode="decimal"
                  maxlength="10"
                  placeholder="DD.MM.YYYY"
                  autocomplete="off"
                  aria-label="To"
                  @focus="openFieldCal('to')"
                  @click="openFieldCal('to')"
                  @keydown.arrow-down.prevent="openFieldCal('to')"
                  @input="onToInput"
                >
              </span>
            </label>
            <p v-if="rangeError" class="period-picker__error" role="alert">{{ rangeError }}</p>
          </div>

          <div v-if="hasZone" class="period-picker__settings">
            <p class="period-picker__heading">Settings</p>
            <div class="period-picker__field">
              <span>Timezone</span>
              <UiSelect
                v-model="draftZone"
                :items="zones"
                searchable
                search-placeholder="Search timezone"
                aria-label="Timezone"
                class="period-picker__zone-select"
              >
                <template #value="{ items }">
                  <span class="period-picker__zone-ico period-picker__zone-ico--lg" aria-hidden="true"><GlobeIcon :size="19" /></span>
                  <span>{{ items[0]?.title }}</span>
                </template>
                <template #option="{ item }">
                  <span class="period-picker__zone-ico" aria-hidden="true"><GlobeIcon :size="16" /></span>
                  <span>{{ item.title }}</span>
                </template>
              </UiSelect>
            </div>
            <p class="period-picker__hint">Days start and end at midnight in this zone.</p>
          </div>
        </div>

        <template v-else>
          <div class="period-picker__calendar">
            <div class="period-picker__caption">
              <button type="button" aria-label="Previous month" @click="cursor = shiftMonth(cursor.year, cursor.month, -1)">
                <v-icon icon="mdi-chevron-left" size="18" />
              </button>
              <strong>{{ monthTitle(cursor.year, cursor.month) }}</strong>
              <button
                type="button"
                aria-label="Next month"
                :disabled="!future && lastMonth"
                @click="cursor = shiftMonth(cursor.year, cursor.month, 1)"
              >
                <v-icon icon="mdi-chevron-right" size="18" />
              </button>
            </div>
            <div class="period-picker__weekdays">
              <span v-for="name in weekdays" :key="name">{{ name }}</span>
            </div>
            <div class="period-picker__days" @mouseleave="hover = ''">
              <button
                v-for="day in days"
                :key="day.iso"
                type="button"
                class="period-picker__day"
                :class="dayClass(day.iso, day.outside)"
                :disabled="!future && day.iso > today"
                @mouseenter="hover = day.iso"
                @click="pickDay(day.iso)"
              >
                {{ day.number }}
              </button>
            </div>
            <p class="period-picker__hint">{{ anchor ? 'Pick the last day' : 'Pick the first day, then the last' }}</p>
          </div>
          <div v-if="hasZone" class="period-picker__settings period-picker__settings--plain">
            <p class="period-picker__heading">Settings</p>
            <div class="period-picker__field">
              <span>Timezone</span>
              <UiSelect
                v-model="zoneModel"
                :items="zones"
                searchable
                search-placeholder="Search timezone"
                aria-label="Timezone"
                class="period-picker__zone-select"
              >
                <template #value="{ items }">
                  <span class="period-picker__zone-ico period-picker__zone-ico--lg" aria-hidden="true"><GlobeIcon :size="19" /></span>
                  <span>{{ items[0]?.title }}</span>
                </template>
                <template #option="{ item }">
                  <span class="period-picker__zone-ico" aria-hidden="true"><GlobeIcon :size="16" /></span>
                  <span>{{ item.title }}</span>
                </template>
              </UiSelect>
            </div>
            <p class="period-picker__hint">Days start and end at midnight in this zone.</p>
          </div>
        </template>
      </div>

      </div>
      <footer v-if="bar" class="period-picker__footer">
        <button type="button" class="period-picker__cancel" @click="close">Cancel</button>
        <button type="button" class="period-picker__apply" :disabled="!!rangeError" @click="apply">Apply</button>
      </footer>
    </div>
    </Transition>
    </Teleport>

    <Teleport to="body">
      <div
        v-if="open && bar && fieldCal"
        ref="miniEl"
        class="period-picker__mini period-picker__mini--float"
        :style="miniStyle"
        @mousedown.stop
      >
        <div class="period-picker__caption">
          <button type="button" aria-label="Previous month" @click="cursor = shiftMonth(cursor.year, cursor.month, -1)">
            <v-icon icon="mdi-chevron-left" size="18" />
          </button>
          <strong>{{ monthTitle(cursor.year, cursor.month) }}</strong>
          <button
            type="button"
            aria-label="Next month"
            :disabled="!future && lastMonth"
            @click="cursor = shiftMonth(cursor.year, cursor.month, 1)"
          >
            <v-icon icon="mdi-chevron-right" size="18" />
          </button>
        </div>
        <div class="period-picker__weekdays">
          <span v-for="name in weekdays" :key="name">{{ name }}</span>
        </div>
        <div class="period-picker__days">
          <button
            v-for="day in days"
            :key="day.iso"
            type="button"
            class="period-picker__day"
            :class="miniDayClass(day.iso, day.outside, miniSelected)"
            :disabled="!future && day.iso > today"
            @click="pickFieldDay(fieldCal, day.iso)"
          >
            {{ day.number }}
          </button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { monthGrid, monthTitle, shiftMonth, weekdays } from '@/calendar'
import GlobeIcon from '@/components/GlobeIcon.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import { periodItems, type PeriodChoice, type PeriodKey } from '@/purchases'
import { useViewport } from '@/viewport'
import { browserZone, dayIn, zoneLabel, zoneOptions, zonedRange } from '@/zonedPeriod'

const props = defineProps<{
  now: number
  /** Adds the "All time" choice: the page then shows no period filter. */
  allowAll?: boolean
  /** True while "All time" is the current choice. */
  all?: boolean
  /** Lets the calendar reach days after today, for lists that hold future dates. */
  future?: boolean
  /** The side the calendar opens to. */
  align?: 'left' | 'right'
  /** A wide strip for the filter row of a list: a label, the choice and the dates side by side. */
  bar?: boolean
}>()

const emit = defineEmits<{ clear: [] }>()

const model = defineModel<PeriodChoice>({ required: true })
/** The time zone days are counted in. A page that binds it gets the zone picker in the popup. */
const zoneModel = defineModel<string>('zone')

const { mobile } = useViewport()
const rootEl = ref<HTMLElement | null>(null)
const panelEl = ref<HTMLElement | null>(null)
const fromAnchorEl = ref<HTMLElement | null>(null)
const toAnchorEl = ref<HTMLElement | null>(null)
const miniEl = ref<HTMLElement | null>(null)
const miniStyle = ref<Record<string, string>>({})
const open = ref(false)
/** Bar picker on a phone opens a centered modal, same as the LM prototype. */
const mobileModal = computed(() => !!props.bar && mobile.value)
const anchor = ref('')
const hover = ref('')
const fieldCal = ref<'from' | 'to' | null>(null)
const draft = ref<PeriodChoice>({ ...model.value })
const draftAll = ref(false)
const draftZone = ref(zoneModel.value ?? browserZone)
const fromText = ref('')
const toText = ref('')
const cursor = ref({ year: 2026, month: 0 })

const hasZone = computed(() => zoneModel.value !== undefined)
const activeZone = computed(() => zoneModel.value ?? browserZone)
const today = computed(() => dayIn(props.now, props.bar ? draftZone.value : activeZone.value))
const range = computed(() => zonedRange(model.value, props.now, activeZone.value))
const first = computed(() => range.value.first)
const last = computed(() => (props.future || range.value.last <= dayIn(props.now, activeZone.value) ? range.value.last : dayIn(props.now, activeZone.value)))
const days = computed(() => monthGrid(cursor.value.year, cursor.value.month))
const lastMonth = computed(() => `${cursor.value.year}-${String(cursor.value.month + 1).padStart(2, '0')}` >= today.value.slice(0, 7))
const zoneShort = computed(() => zoneLabel(activeZone.value, props.now))
const zones = computed(() => zoneOptions(props.now, props.bar ? draftZone.value : activeZone.value))

const selectedAll = computed(() => (props.bar ? draftAll.value : !!props.all))
const selectedKey = computed(() => (props.bar ? draft.value.key : model.value.key))
const title = computed(() => (props.all ? 'All time' : periodItems.find((item) => item.value === model.value.key)?.title ?? 'Custom range'))

const dates = computed(() => {
  const short = (iso: string) => new Date(`${iso}T12:00:00`).toLocaleDateString('en-US', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
  if (first.value === last.value) return short(first.value)
  return `${short(first.value)} – ${short(last.value)}`
})

const fromIso = computed(() => parseDisplayDate(fromText.value))
const toIso = computed(() => parseDisplayDate(toText.value))
const miniSelected = computed(() => (fieldCal.value === 'to' ? toIso.value : fromIso.value) || '')
const fromInvalid = computed(() => props.bar && !draftAll.value && fromText.value !== '' && !fromIso.value)
const toInvalid = computed(() => props.bar && !draftAll.value && toText.value !== '' && !toIso.value)
const rangeError = computed(() => {
  if (!props.bar || draftAll.value) return ''
  if (!fromIso.value || !toIso.value) return 'Enter a valid From and To date (DD.MM.YYYY).'
  if (fromIso.value > toIso.value) return 'From must be on or before To.'
  if (!props.future && (fromIso.value > today.value || toIso.value > today.value)) return 'Dates cannot be in the future.'
  return ''
})

const selection = computed(() => {
  if (!anchor.value) return props.all ? ['', ''] : [first.value, last.value]
  const end = hover.value || anchor.value
  return anchor.value <= end ? [anchor.value, end] : [end, anchor.value]
})

function displayDate(iso: string): string {
  const [year = '', month = '', day = ''] = iso.split('-')
  return `${day}.${month}.${year}`
}

function parseDisplayDate(value: string): string | null {
  const match = /^(\d{2})\.(\d{2})\.(\d{4})$/.exec(value)
  if (!match) return null
  const day = Number(match[1])
  const month = Number(match[2])
  const year = Number(match[3])
  if (month < 1 || month > 12 || day < 1 || day > 31) return null
  const iso = `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`
  const check = new Date(`${iso}T12:00:00Z`)
  if (Number.isNaN(check.getTime()) || check.getUTCFullYear() !== year || check.getUTCMonth() + 1 !== month || check.getUTCDate() !== day) {
    return null
  }
  return iso
}

function presetIcon(key: PeriodKey): string {
  return key === 'today' || key === 'yesterday' ? 'mdi-clock-outline' : 'mdi-calendar-month-outline'
}

function syncTexts(choice: PeriodChoice, all: boolean, zone: string): void {
  if (all) {
    fromText.value = ''
    toText.value = ''
    return
  }
  const next = zonedRange(choice, props.now, zone)
  fromText.value = displayDate(next.first)
  toText.value = displayDate(next.last)
}

function beginDraft(): void {
  draft.value = { ...model.value }
  draftAll.value = !!props.all
  draftZone.value = zoneModel.value ?? browserZone
  syncTexts(draft.value, draftAll.value, draftZone.value)
  const shown = draftAll.value ? today.value : zonedRange(draft.value, props.now, draftZone.value).last
  cursor.value = { year: Number(shown.slice(0, 4)), month: Number(shown.slice(5, 7)) - 1 }
  fieldCal.value = null
  anchor.value = ''
  hover.value = ''
}

function pickAll(): void {
  if (props.bar) {
    draftAll.value = true
    draft.value = { key: 'custom', from: '', to: '' }
    syncTexts(draft.value, true, draftZone.value)
    fieldCal.value = null
    return
  }
  emit('clear')
  close()
}

function pickPreset(key: PeriodKey): void {
  if (props.bar) {
    draftAll.value = false
    draft.value = { key, from: '', to: '' }
    syncTexts(draft.value, false, draftZone.value)
    fieldCal.value = null
    return
  }
  model.value = { key, from: '', to: '' }
  close()
}

function pickCustom(): void {
  if (props.bar) {
    draftAll.value = false
    const from = fromIso.value || first.value
    const to = toIso.value || last.value
    draft.value = { key: 'custom', from, to }
    syncTexts(draft.value, false, draftZone.value)
    fieldCal.value = null
    return
  }
  anchor.value = ''
}

function onFromInput(event: Event): void {
  const value = (event.target as HTMLInputElement).value
  if (!/^[\d.]*$/.test(value)) return
  fromText.value = value
  draftAll.value = false
  const iso = parseDisplayDate(value)
  if (iso) {
    const to = toIso.value || iso
    draft.value = { key: 'custom', from: iso, to }
  } else {
    draft.value = { key: 'custom', from: draft.value.from, to: draft.value.to }
  }
}

function onToInput(event: Event): void {
  const value = (event.target as HTMLInputElement).value
  if (!/^[\d.]*$/.test(value)) return
  toText.value = value
  draftAll.value = false
  const iso = parseDisplayDate(value)
  if (iso) {
    const from = fromIso.value || iso
    draft.value = { key: 'custom', from, to: iso }
  } else {
    draft.value = { key: 'custom', from: draft.value.from, to: draft.value.to }
  }
}

function placeMini(): void {
  const anchorEl = fieldCal.value === 'from' ? fromAnchorEl.value : toAnchorEl.value
  if (!anchorEl) return
  const rect = anchorEl.getBoundingClientRect()
  const gap = 6
  const pad = 12
  const mini = miniEl.value
  const height = mini?.offsetHeight || 280
  const width = mini?.offsetWidth || 292
  let top = rect.bottom + gap
  if (top + height > window.innerHeight - pad && rect.top - gap - height >= pad) {
    top = rect.top - gap - height
  }
  let left = rect.left
  left = Math.min(left, window.innerWidth - pad - width)
  left = Math.max(pad, left)
  miniStyle.value = {
    position: 'fixed',
    top: `${Math.round(top)}px`,
    left: `${Math.round(left)}px`,
    zIndex: '2600',
  }
}

function onMiniReposition(): void {
  if (fieldCal.value) placeMini()
}

function openFieldCal(which: 'from' | 'to'): void {
  const iso = which === 'from' ? fromIso.value : toIso.value
  const shown = iso || today.value
  cursor.value = { year: Number(shown.slice(0, 4)), month: Number(shown.slice(5, 7)) - 1 }
  fieldCal.value = which
}

function toggleFieldCal(which: 'from' | 'to'): void {
  if (fieldCal.value === which) {
    fieldCal.value = null
    return
  }
  openFieldCal(which)
}

function pickFieldDay(which: 'from' | 'to', iso: string): void {
  draftAll.value = false
  if (which === 'from') {
    fromText.value = displayDate(iso)
    const to = toIso.value && toIso.value >= iso ? toIso.value : iso
    toText.value = displayDate(to)
    draft.value = { key: 'custom', from: iso, to }
  } else {
    toText.value = displayDate(iso)
    const from = fromIso.value && fromIso.value <= iso ? fromIso.value : iso
    fromText.value = displayDate(from)
    draft.value = { key: 'custom', from, to: iso }
  }
  fieldCal.value = null
}

function apply(): void {
  if (rangeError.value) return
  if (hasZone.value) zoneModel.value = draftZone.value
  if (draftAll.value) {
    emit('clear')
    close()
    return
  }
  if (draft.value.key === 'custom') {
    model.value = { key: 'custom', from: fromIso.value!, to: toIso.value! }
  } else {
    model.value = { key: draft.value.key, from: '', to: '' }
  }
  close()
}

function dayClass(iso: string, outside: boolean): Record<string, boolean> {
  const [from, to] = selection.value as [string, string]
  return {
    'period-picker__day--outside': outside,
    'period-picker__day--today': iso === today.value,
    'period-picker__day--inside': iso > from && iso < to,
    'period-picker__day--edge': iso === from || iso === to,
  }
}

function miniDayClass(iso: string, outside: boolean, selected: string | null): Record<string, boolean> {
  return {
    'period-picker__day--outside': outside,
    'period-picker__day--today': iso === today.value,
    'period-picker__day--edge': !!selected && iso === selected,
  }
}

function pickDay(iso: string): void {
  if (!anchor.value) {
    anchor.value = iso
    return
  }
  const [from, to] = anchor.value <= iso ? [anchor.value, iso] : [iso, anchor.value]
  model.value = { key: 'custom', from, to }
  close()
}

function toggle(): void {
  if (open.value) {
    close()
    return
  }
  if (props.bar) beginDraft()
  else {
    const shown = last.value
    cursor.value = { year: Number(shown.slice(0, 4)), month: Number(shown.slice(5, 7)) - 1 }
    anchor.value = ''
  }
  open.value = true
}

function close(): void {
  open.value = false
  anchor.value = ''
  hover.value = ''
  fieldCal.value = null
}

function onPointerDown(event: MouseEvent): void {
  const target = event.target as Element | null
  if (!target) return
  if (miniEl.value?.contains(target) || target.closest?.('.period-picker__mini')) return
  if (fieldCal.value) {
    const onFrom = !!fromAnchorEl.value?.contains(target)
    const onTo = !!toAnchorEl.value?.contains(target)
    if (!onFrom && !onTo) fieldCal.value = null
    if (onFrom || onTo || mobileModal.value) return
  }
  if (mobileModal.value) return
  if (rootEl.value?.contains(target)) return
  if (panelEl.value?.contains(target)) return
  // UiSelect menus teleport outside the picker; picking a zone must not close it.
  if (target.closest?.('.ui-select-menu')) return
  close()
}

function onKey(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    if (fieldCal.value) {
      fieldCal.value = null
      return
    }
    close()
  }
}

watch(open, (value) => {
  if (value) {
    document.addEventListener('mousedown', onPointerDown)
    document.addEventListener('keydown', onKey)
    return
  }
  document.removeEventListener('mousedown', onPointerDown)
  document.removeEventListener('keydown', onKey)
})

watch(fieldCal, async (which, prev) => {
  if (which) {
    await nextTick()
    placeMini()
    requestAnimationFrame(() => placeMini())
    if (!prev) {
      window.addEventListener('scroll', onMiniReposition, true)
      window.addEventListener('resize', onMiniReposition)
    }
    return
  }
  if (prev) {
    window.removeEventListener('scroll', onMiniReposition, true)
    window.removeEventListener('resize', onMiniReposition)
  }
})

watch([open, mobileModal], ([isOpen, isModal]) => {
  document.body.style.overflow = isOpen && isModal ? 'hidden' : ''
})

watch(mobileModal, (modal) => {
  // Switching breakpoint while open: drop the panel so it remounts in the right host.
  if (open.value && modal) {
    fieldCal.value = null
  }
})

watch(draftZone, (zone) => {
  if (!props.bar || !open.value || draftAll.value) return
  if (draft.value.key === 'custom') return
  syncTexts(draft.value, false, zone)
})

onBeforeUnmount(() => {
  document.body.style.overflow = ''
  window.removeEventListener('scroll', onMiniReposition, true)
  window.removeEventListener('resize', onMiniReposition)
  document.removeEventListener('mousedown', onPointerDown)
  document.removeEventListener('keydown', onKey)
})
</script>

<style scoped>
.period-picker {
  display: inline-block;
  position: relative;
}

.period-picker__button {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 11px;
  box-shadow: 0 2px 4px #27206405;
  color: var(--lm-foreground);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 13px;
  gap: 8px;
  height: 42px;
  padding: 0 12px;
  text-align: left;
  white-space: nowrap;
}

.period-picker__button:hover,
.period-picker--open .period-picker__button {
  background: #fdfcff;
  border-color: #9685ff;
}

.period-picker__button > .v-icon:first-child {
  color: var(--lm-primary-deep);
}

.period-picker__title {
  color: var(--lm-primary-deep);
  font-weight: 700;
}

.period-picker__dates {
  color: var(--lm-muted);
  font-variant-numeric: tabular-nums;
}

.period-picker__chevron {
  color: var(--lm-muted);
  flex: 0 0 auto;
  transition: transform 0.15s;
}

.period-picker--open .period-picker__chevron {
  transform: rotate(180deg);
}

.period-picker__popup {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  box-shadow: 0 12px 32px #27206424, var(--lm-shadow);
  display: flex;
  flex-direction: column;
  margin-top: 6px;
  min-width: 0;
  position: absolute;
  right: 0;
  top: 100%;
  transform-origin: top center;
  z-index: 40;
}

.period-picker-pop-enter-active,
.period-picker-pop-leave-active {
  transition:
    opacity 160ms ease-out,
    transform 160ms ease-out;
}

.period-picker-pop-enter-from,
.period-picker-pop-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.98);
}

.period-picker__sheet {
  display: contents;
}

.period-picker__scrim {
  background: #11162c70;
  inset: 0;
  position: fixed;
  z-index: 2400;
}

.period-picker__popup--modal {
  border-radius: 18px;
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  height: fit-content;
  left: 50%;
  margin: 0;
  max-height: calc(100dvh - 24px);
  max-width: none;
  overflow: hidden;
  padding: 20px;
  position: fixed;
  right: auto;
  top: 50%;
  transform: translate(-50%, -50%);
  transform-origin: center center;
  width: min(480px, calc(100vw - 24px));
  z-index: 2401;
}

.period-picker__popup--modal.period-picker__popup--cal {
  overflow: hidden;
}

.period-picker-pop-enter-from.period-picker__popup--modal,
.period-picker-pop-leave-to.period-picker__popup--modal {
  transform: translate(-50%, -50%) scale(0.98);
}

.period-picker__modal-head {
  align-items: center;
  display: flex;
  flex-shrink: 0;
  gap: 12px;
  justify-content: space-between;
  margin-bottom: 16px;
  padding-right: 4px;
}

.period-picker__modal-head h2 {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.3px;
  margin: 0;
}

.period-picker__modal-close {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 6px;
  color: #626680;
  cursor: pointer;
  display: inline-flex;
  flex-shrink: 0;
  height: 30px;
  justify-content: center;
  margin: -4px -4px -4px 0;
  padding: 0;
  width: 30px;
}

.period-picker__modal-close:hover {
  background: #f3f2f8;
  color: var(--lm-foreground);
}

.period-picker__popup--modal .period-picker__sheet {
  display: block;
  flex: 1 1 auto;
  min-height: 0;
  overflow: auto;
}

.period-picker__popup--modal .period-picker__presets {
  border-bottom: 1px solid var(--lm-border);
  margin-bottom: 0;
  max-width: none;
  padding: 0 0 16px;
  width: auto;
}

.period-picker__popup--modal .period-picker__editor {
  padding: 18px 0 0;
}

.period-picker__popup--modal .period-picker__footer {
  border-radius: 0;
  border-top: 1px solid var(--lm-border);
  margin-top: 16px;
  padding: 16px 0 0;
}

.period-picker__popup--bar {
  border-radius: 16px;
  max-width: calc(100vw - 24px);
  /* Clips square child fills so the 16px corners stay clean. */
  overflow: hidden;
  width: 860px;
}

.period-picker__popup--bar.period-picker__popup--cal {
  /* Mini day picker hangs below From/To and must paint outside the card. */
  overflow: visible;
}

.period-picker__popup--bar.period-picker__popup--modal.period-picker__popup--cal {
  overflow: hidden;
}

.period-picker__body {
  display: flex;
  min-width: 0;
}

.period-picker__popup--bar .period-picker__body {
  display: grid;
  grid-template-columns: 190px minmax(0, 1fr);
}

.period-picker__presets {
  border-right: 1px solid var(--lm-border);
  box-sizing: border-box;
  display: flex;
  flex: 0 0 auto;
  flex-direction: column;
  gap: 3px;
  min-width: 170px;
  padding: 10px;
}

.period-picker__popup--bar .period-picker__presets {
  flex: none;
  max-width: 190px;
  min-width: 0;
  padding: 22px 20px 18px 24px;
  width: 190px;
}

.period-picker__presets button {
  align-items: center;
  align-self: stretch;
  background: none;
  border: 0;
  border-radius: 8px;
  box-sizing: border-box;
  color: var(--lm-foreground);
  cursor: pointer;
  display: flex;
  font: inherit;
  font-size: 13px;
  gap: 10px;
  min-height: 34px;
  min-width: 0;
  padding: 6px 9px;
  text-align: left;
  width: 100%;
}

.period-picker__presets button > span {
  flex: 1 1 auto;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.period-picker__presets button > .v-icon:first-child {
  color: #6655ab;
  flex: 0 0 auto;
}

.period-picker__presets button:hover {
  background: #f7f5ff;
}

.period-picker__presets .period-picker__preset--on {
  background: var(--lm-lavender);
  color: var(--lm-primary);
  font-weight: 600;
}

.period-picker__presets .period-picker__preset--on > .v-icon {
  color: var(--lm-primary);
}

.period-picker__check {
  flex: 0 0 auto;
}

.period-picker__editor {
  display: grid;
  flex: 1 1 auto;
  gap: 0 32px;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  min-width: 0;
  padding: 22px 24px 18px 0;
  position: relative;
}

.period-picker__editor::before {
  background: var(--lm-border);
  bottom: 18px;
  content: "";
  left: 50%;
  pointer-events: none;
  position: absolute;
  top: 22px;
  width: 1px;
}

.period-picker__editor--solo {
  grid-template-columns: minmax(0, 1fr);
  max-width: 320px;
}

.period-picker__editor--solo::before {
  display: none;
}

.period-picker__dates-col,
.period-picker__settings {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
  padding-left: 24px;
}

.period-picker__calendar {
  padding: 12px;
}

.period-picker__caption {
  align-items: center;
  display: flex;
  justify-content: space-between;
  margin-bottom: 6px;
}

.period-picker__caption strong {
  font-size: 13px;
  font-weight: 600;
}

.period-picker__caption button {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary);
  cursor: pointer;
  display: flex;
  height: 30px;
  justify-content: center;
  width: 30px;
}

.period-picker__caption button:hover:not(:disabled) {
  background: var(--lm-lavender);
}

.period-picker__caption button:disabled {
  cursor: default;
  opacity: 0.3;
}

.period-picker__weekdays,
.period-picker__days {
  display: grid;
  grid-template-columns: repeat(7, 36px);
  row-gap: 2px;
}

.period-picker__weekdays span {
  color: var(--lm-muted);
  font-size: 12px;
  height: 26px;
  line-height: 26px;
  text-align: center;
}

.period-picker__day {
  background: none;
  border: 0;
  color: var(--lm-foreground);
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-variant-numeric: tabular-nums;
  height: 34px;
  padding: 0;
}

.period-picker__day:hover:not(:disabled) {
  border-radius: 8px;
  box-shadow: inset 0 0 0 2px #9486ff;
}

.period-picker__day--outside {
  color: var(--lm-muted);
}

.period-picker__day--today {
  color: var(--lm-primary);
  font-weight: 700;
}

.period-picker__day--inside {
  background: var(--lm-lavender);
}

.period-picker__day--edge {
  background: var(--lm-primary);
  border-radius: 8px;
  color: #fff;
  font-weight: 700;
}

.period-picker__day:disabled {
  cursor: default;
  opacity: 0.3;
}

.period-picker__hint {
  color: var(--lm-muted);
  font-size: 12px;
  line-height: 1.5;
  margin: 0;
}

.period-picker__error {
  color: #972d51;
  font-size: 12px;
  line-height: 1.5;
  margin: 0;
}

.period-picker--bar {
  display: block;
  flex: 1 1 auto;
  min-width: 0;
}

.period-picker--bar .period-picker__button {
  flex-wrap: wrap;
  gap: 0;
  height: auto;
  min-height: 42px;
  row-gap: 8px;
  width: 100%;
}

.period-picker--bar .period-picker__button > span {
  align-items: center;
  display: flex;
  min-width: 0;
}

.period-picker--bar .period-picker__button > span:not(:last-child) {
  border-right: 1px solid var(--lm-border);
  margin-right: 16px;
  padding-right: 16px;
}

.period-picker__label {
  color: var(--lm-foreground);
  flex-shrink: 0;
  font-weight: 500;
  gap: 9px;
}

.period-picker__label .v-icon {
  color: var(--lm-primary-deep);
}

.period-picker__interval {
  flex-shrink: 0;
  font-weight: 700;
  gap: 18px;
}

.period-picker__heading {
  color: var(--lm-foreground);
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.3px;
  line-height: 22px;
  margin: 0;
}

.period-picker__settings--plain {
  border-left: 1px solid var(--lm-border);
  min-width: 250px;
  padding: 12px;
}

.period-picker__field {
  color: #26264c;
  display: grid;
  font-size: 13px;
  gap: 6px;
  grid-template-rows: 18px auto;
  line-height: 18px;
  min-width: 0;
}

.period-picker__field > span:first-child {
  align-items: center;
  display: flex;
  height: 18px;
}

.period-picker__date-input {
  align-items: center;
  background: #fff;
  border: 1px solid #cfd0e4;
  border-radius: 9px;
  display: flex;
  height: 40px;
  min-width: 0;
  position: relative;
  width: 100%;
}

.period-picker__date-input:focus-within {
  border-color: #9685ff;
}

.period-picker__date-input--bad {
  border-color: #d391a6;
}

.period-picker__date-input > button {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 8px;
  color: var(--lm-primary-deep);
  cursor: pointer;
  display: flex;
  flex-shrink: 0;
  height: 36px;
  justify-content: center;
  width: 36px;
}

.period-picker__date-input > button:hover {
  background: var(--lm-lavender);
}

.period-picker__date-input input {
  background: transparent;
  border: 0;
  border-radius: 8px;
  color: var(--lm-foreground);
  flex: 1;
  font: inherit;
  font-size: 13px;
  height: 38px;
  min-width: 0;
  outline: none;
  padding: 0 10px 0 2px;
}

.period-picker__mini {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  box-shadow: 0 8px 24px #27206414, var(--lm-shadow);
  padding: 12px;
  width: max-content;
}

.period-picker__mini--float {
  position: fixed;
  z-index: 2600;
}

.period-picker__zone-select {
  min-width: 0;
  width: 100%;
}

.period-picker__zone-icon {
  color: var(--lm-primary-deep);
  flex: 0 0 auto;
}

.period-picker__zone-ico {
  align-items: center;
  color: #6655ab;
  display: inline-flex;
  flex: 0 0 auto;
  height: 16px;
  justify-content: center;
  overflow: visible;
  width: 16px;
}

.period-picker__zone-ico--lg {
  color: var(--lm-primary-deep);
  height: 19px;
  width: 19px;
}

.period-picker__zone-ico :deep(svg),
.period-picker__zone-ico svg {
  display: block;
  flex: 0 0 auto;
  height: 100%;
  width: 100%;
}

.period-picker__zone {
  flex-shrink: 0;
  gap: 9px;
}

.period-picker__zone .v-icon:first-child {
  color: var(--lm-primary-deep);
}

.period-picker--bar .period-picker__dates {
  color: var(--lm-foreground);
  flex-shrink: 0;
}

.period-picker--bar .period-picker__dates > span {
  background: var(--lm-lavender);
  border-radius: 20px;
  padding: 4px 10px;
  white-space: nowrap;
}

.period-picker__footer {
  background: #fff;
  border-radius: 0 0 16px 16px;
  display: flex;
  flex-shrink: 0;
  gap: 10px;
  justify-content: flex-end;
  padding: 4px 24px 20px;
}

.period-picker__cancel,
.period-picker__apply {
  border-radius: 10px;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  height: 36px;
  min-width: 90px;
  padding: 0 14px;
}

.period-picker__cancel {
  background: #fff;
  border: 1px solid var(--lm-primary);
  color: var(--lm-primary);
}

.period-picker__cancel:hover {
  background: #f7f5ff;
}

.period-picker__apply {
  background: var(--lm-primary);
  border: 1px solid var(--lm-primary);
  color: #fff;
}

.period-picker__apply:hover:not(:disabled) {
  filter: brightness(0.96);
}

.period-picker__apply:disabled {
  cursor: default;
  opacity: 0.45;
}

.period-picker--left .period-picker__popup {
  left: 0;
  right: auto;
}

@media (max-width: 767px) {
  .period-picker,
  .period-picker__button {
    width: 100%;
  }

  /* Prototype mobile trigger: 2×2 — label/dates left, interval/zone right. */
  .period-picker--bar .period-picker__button {
    display: grid;
    gap: 9px 12px;
    grid-template-columns: minmax(0, 1fr) auto;
    height: auto;
    min-height: 0;
    padding: 10px 12px;
    row-gap: 9px;
    white-space: normal;
  }

  .period-picker--bar .period-picker__button > span:not(:last-child) {
    border-right: 0;
    margin-right: 0;
    padding-right: 0;
  }

  .period-picker--bar .period-picker__label {
    grid-column: 1;
    grid-row: 1;
  }

  .period-picker--bar .period-picker__interval {
    gap: 8px;
    grid-column: 2;
    grid-row: 1;
    justify-content: flex-end;
  }

  .period-picker--bar .period-picker__dates {
    grid-column: 1;
    grid-row: 2;
  }

  .period-picker--bar .period-picker__dates > span {
    background: transparent;
    border-radius: 0;
    line-height: 1.5;
    padding: 0;
    white-space: normal;
  }

  .period-picker--bar .period-picker__zone {
    gap: 6px;
    grid-column: 2;
    grid-row: 2;
    justify-content: flex-end;
    max-width: 110px;
  }

  .period-picker--bar .period-picker__zone > span:not(.period-picker__zone-icon) {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .period-picker__popup--bar:not(.period-picker__popup--modal) {
    left: 0;
    max-height: calc(100dvh - 24px);
    overflow: auto;
    right: auto;
    width: min(480px, calc(100vw - 24px));
  }

  .period-picker__popup--bar:not(.period-picker__popup--modal).period-picker__popup--cal {
    overflow: visible;
  }

  .period-picker__body {
    flex-direction: column;
  }

  .period-picker__popup--bar .period-picker__body {
    display: flex;
    flex-direction: column;
    grid-template-columns: none;
  }

  .period-picker__presets {
    border-bottom: 1px solid var(--lm-border);
    border-right: 0;
  }

  .period-picker__popup--bar .period-picker__presets {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    max-width: none;
    padding: 16px 16px 12px;
    width: auto;
  }

  .period-picker__popup--bar .period-picker__presets .period-picker__heading {
    grid-column: 1 / -1;
  }

  .period-picker__editor {
    gap: 14px;
    grid-template-columns: minmax(0, 1fr);
    padding: 0 16px 16px;
  }

  .period-picker__editor::before {
    display: none;
  }

  .period-picker__dates-col,
  .period-picker__settings {
    padding-left: 0;
  }

  .period-picker__settings--plain {
    border-left: 0;
    border-top: 1px solid var(--lm-border);
    min-width: 0;
  }

  .period-picker__footer {
    padding: 16px;
  }

  .period-picker__footer button {
    flex: 1;
  }
}
</style>

<!-- Teleported UiSelect menu is outside scoped tree; keep selected icon color in sync. -->
<style>
.ui-select__option--selected .period-picker__zone-ico {
  color: var(--lm-primary);
}
</style>
