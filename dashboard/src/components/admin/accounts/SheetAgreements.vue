<template>
  <section class="sheet-agreements">
    <header>
      <h3>Agreements</h3>
      <p>What was agreed with the company, and the markets we accept from them.</p>
    </header>

    <div class="sheet-agreements__markets">
      <UiLabeledField label="Accepted geos">
        <UiSelect v-model="countries" :items="countryItems" placeholder="No geo accepted yet" multiple searchable search-placeholder="Search country">
          <template #option="{ item }">
            <CountryFlag :code="String(item.value)" :size="16" />
            <span>{{ item.title }}</span>
          </template>
        </UiSelect>
      </UiLabeledField>
      <UiLabeledField label="Accepted verticals">
        <UiSelect v-model="verticals" :items="verticalItems" placeholder="No vertical accepted yet" multiple />
      </UiLabeledField>
    </div>

    <ul v-if="account.agreements.length" class="sheet-agreements__list">
      <li v-for="note in notes" :key="note.id">
        <p>{{ note.text }}</p>
        <small>{{ personName(demo.world, note.by) }} · {{ stamp(note.at) }}</small>
      </li>
    </ul>
    <UiEmpty v-else icon="mdi-handshake-outline" title="Nothing written down yet" text="Add what was promised on the call: prices, caps, payment terms." compact plain />

    <form class="sheet-agreements__add" @submit.prevent="add">
      <UiTextarea v-model="draft" :rows="2" placeholder="Fixed 8% fee for the first month, weekly payouts" />
      <UiButton icon="mdi-plus" :disabled="draft.trim().length < 3" @click="add">Add note</UiButton>
    </form>
  </section>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { VERTICALS, type DemoAccount } from '@/adminDemo'
import { accountTarget, personName } from '@/components/admin/accounts/accountFacts'
import CountryFlag from '@/components/CountryFlag.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiEmpty from '@/components/ui/UiEmpty.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { showToast } from '@/composables/useToast'
import { COUNTRY_SELECT_ITEMS, countryName } from '@/countries'
import { stamp } from '@/dates'
import { useAdminDemoStore } from '@/stores/adminDemo'
import { useSessionStore } from '@/stores/session'

const props = defineProps<{
  account: DemoAccount
}>()

const demo = useAdminDemoStore()
const session = useSessionStore()
const draft = ref('')

const countryItems = COUNTRY_SELECT_ITEMS
const verticalItems = computed(() => [...new Set([...VERTICALS, ...props.account.verticals])].map((item) => ({ title: item, value: item })))
const notes = computed(() => [...props.account.agreements].sort((left, right) => right.at - left.at))

function summary(list: string[], title: (value: string) => string): string {
  return list.length ? list.map(title).join(', ') : 'None'
}

const countries = computed({
  get: () => props.account.countries,
  set: (value: string[]) => {
    const before = summary(props.account.countries, countryName)
    props.account.countries = value
    demo.log('accounts', `Changed accepted geos of ${props.account.name}`, accountTarget(props.account), [{ field: 'Accepted geos', from: before, to: summary(value, countryName) }])
  },
})

const verticals = computed({
  get: () => props.account.verticals,
  set: (value: string[]) => {
    const before = summary(props.account.verticals, (item) => item)
    props.account.verticals = value
    demo.log('accounts', `Changed accepted verticals of ${props.account.name}`, accountTarget(props.account), [{ field: 'Accepted verticals', from: before, to: summary(value, (item) => item) }])
  },
})

function add(): void {
  const text = draft.value.trim()
  if (text.length < 3) return
  props.account.agreements.unshift({ id: crypto.randomUUID(), at: Date.now(), by: session.payload?.user?.email ?? 'admin', text })
  demo.log('accounts', `Added an agreement note for ${props.account.name}`, accountTarget(props.account))
  draft.value = ''
  showToast('Note added')
}
</script>

<style scoped>
.sheet-agreements {
  border: 1px solid var(--lm-border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
}

.sheet-agreements h3 {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.2px;
  margin: 0;
}

.sheet-agreements header p {
  color: var(--lm-muted);
  font-size: 12.5px;
  margin: 3px 0 0;
}

.sheet-agreements__markets {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.sheet-agreements__list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.sheet-agreements__list li {
  background: #f8f7ff;
  border-radius: 10px;
  padding: 10px 12px;
}

.sheet-agreements__list p {
  font-size: 13.5px;
  line-height: 1.45;
  margin: 0;
  overflow-wrap: anywhere;
}

.sheet-agreements__list small {
  color: var(--lm-muted);
  font-size: 12px;
}

.sheet-agreements__add {
  align-items: flex-end;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.sheet-agreements__add > :first-child {
  flex: 1 1 240px;
  min-width: 0;
}

@container (max-width: 520px) {
  .sheet-agreements__markets {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
