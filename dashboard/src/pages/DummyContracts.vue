<template>
  <div class="dummy-page" :class="tableListLayoutClass">
    <div class="page-head">
      <div>
        <h1>Dummy contracts</h1>
        <p>
          How the tracking dummy answers a CRM adapter: the path picks the contract, a push returns the push response,
          a poll returns the status template filled once per accepted lead.
        </p>
      </div>
      <UiButton icon="mdi-plus" @click="openDialog()">New contract</UiButton>
    </div>

    <v-alert v-if="store.error" type="error" variant="tonal" class="mb-4" closable @click:close="store.error = ''">
      {{ store.error }}
    </v-alert>

    <UiTableCard title="Contracts">
      <template #actions>
        <UiButton variant="outline" icon="mdi-refresh" :loading="store.loadingContracts" @click="store.loadContracts()">Refresh</UiButton>
      </template>
      <UiDataTable
        v-model:page="page"
        v-model:items-per-page="itemsPerPage"
        :headers="headers"
        :items="store.contracts"
        :loading="store.loadingContracts"
        :no-data-text="store.loadingContracts ? 'Loading...' : 'No contracts yet'"
        item-value="slug"
        hover
        fixed-header
        :items-per-page-options="PER_PAGE"
        :cell-copy="false"
      >
        <template v-for="key in pathKeys" :key="key" #[`item.${key}`]="{ item }">
          <code v-if="item[key]">{{ item[key] }}</code>
          <span v-else class="text-medium-emphasis">—</span>
        </template>

        <template v-for="key in listKeys" :key="key" #[`item.${key}`]="{ item }">
          <span v-if="item[key].length === 0" class="text-medium-emphasis">—</span>
          <div v-else class="d-flex flex-wrap ga-1">
            <StatusChip v-for="name in item[key]" :key="name" :status="name" tone="default" />
          </div>
        </template>

        <template #item.actions="{ item }">
          <v-btn
            icon="mdi-pencil-outline"
            variant="text"
            size="small"
            title="Edit"
            :aria-label="`Edit ${item.slug}`"
            :disabled="store.saving"
            @click="openDialog(item)"
          />
        </template>

        <template #bottom>
          <UiTablePagination
            :page="page"
            :page-count="pageCount"
            :items-length="store.contracts.length"
            :items-per-page="itemsPerPage"
            :items-per-page-options="PER_PAGE"
            @update:page="page = $event"
            @update:items-per-page="itemsPerPage = $event"
          />
        </template>
      </UiDataTable>
    </UiTableCard>

    <FormDialog
      v-model="dialog"
      :title="editing ? `Edit ${editing.slug}` : 'New contract'"
      submit-label="Save"
      :loading="store.saving"
      :error="formError"
      :max-width="840"
      @submit="save"
    >
      <UiLabeledField label="Adapter slug">
        <UiInput v-model="form.slug" placeholder="trackbox" :disabled="Boolean(editing)" aria-label="Adapter slug" />
        <small v-if="errors.slug" class="dummy-error">{{ errors.slug }}</small>
      </UiLabeledField>

      <UiLabeledField label="Push path">
        <UiInput v-model="form.ingest_path" placeholder="/api/v3/integration?api_token=any" aria-label="Push path" />
        <small v-if="errors.ingest_path" class="dummy-error">{{ errors.ingest_path }}</small>
        <small v-else class="dummy-hint">POST path of a new lead. Query keys are required; value <code>any</code> accepts any non-empty token, otherwise it must match exactly.</small>
      </UiLabeledField>

      <UiLabeledField label="Status path">
        <UiInput v-model="form.status_path" placeholder="/api/v3/get-leads?api_token=any" aria-label="Status path" />
        <small v-if="errors.status_path" class="dummy-error">{{ errors.status_path }}</small>
        <small v-else class="dummy-hint">Poll path, GET or POST. The query is checked the same way as the push path.</small>
      </UiLabeledField>

      <UiLabeledField label="Deposit path">
        <UiInput v-model="form.deposit_path" placeholder="/api/pull/customers?type=4" aria-label="Deposit path" />
        <small v-if="errors.deposit_path" class="dummy-error">{{ errors.deposit_path }}</small>
        <small v-else class="dummy-hint">Optional separate poll for deposits. May share the status pathname if it has extra query or body keys.</small>
      </UiLabeledField>

      <UiLabeledField label="Required headers">
        <UiTagsInput v-model="form.required_headers" />
        <small class="dummy-hint">Names only, for example <code>x-trackbox-username</code>. Required on push, and on poll unless the path carries a token.</small>
      </UiLabeledField>

      <UiLabeledField label="Required body fields">
        <UiTagsInput v-model="form.required_fields" />
        <small class="dummy-hint">JSON keys of the pushed lead, for example <code>link_id</code>. Enter adds one.</small>
      </UiLabeledField>

      <UiLabeledField label="Partner statuses">
        <UiTagsInput v-model="form.status_values" />
        <small class="dummy-hint">What you can pick on Dummy leads. Empty means new, approved, unavailable, not_interested, invalid_data.</small>
      </UiLabeledField>

      <UiLabeledField label="Push response">
        <JsonEditor v-if="dialog" v-model="templates.ingest" label="Push response" class="dummy-json" />
        <small v-if="templateErrors.ingest" class="dummy-error">{{ templateErrors.ingest }}</small>
        <small v-else class="dummy-hint">Body after a successful push; it must satisfy the adapter push schema. Macros: <code v-pre>{{lead.id}}</code>, <code v-pre>{{lead.external_id}}</code>, <code v-pre>{{lead.login_url}}</code> and any key of the pushed body.</small>
      </UiLabeledField>

      <UiLabeledField label="Push reject">
        <JsonEditor v-if="dialog" v-model="templates.reject" label="Push reject" placeholder="Empty: the dummy answers 422" class="dummy-json" />
        <small v-if="templateErrors.reject" class="dummy-error">{{ templateErrors.reject }}</small>
        <small v-else class="dummy-hint">HTTP 200 that fails the adapter <code>ok</code> rule. Used with the query <code>reject=1</code> or the header <code>X-Dummy-Reject</code>.</small>
      </UiLabeledField>

      <UiLabeledField label="Status response">
        <JsonEditor v-if="dialog" v-model="templates.status" label="Status response" class="dummy-json" />
        <small v-if="templateErrors.status" class="dummy-error">{{ templateErrors.status }}</small>
        <small v-else class="dummy-hint">What a poll returns. The first array whose items use <code v-pre>{{lead.*}}</code> is repeated once per accepted lead: <code v-pre>{{lead.id}}</code>, <code v-pre>{{lead.link_id}}</code>, <code v-pre>{{lead.status}}</code>, <code v-pre>{{lead.acq}}</code> (deposit, 1 or 0), <code v-pre>{{lead.created_at}}</code>.</small>
      </UiLabeledField>

      <UiLabeledField label="Deposit response">
        <JsonEditor v-if="dialog" v-model="templates.deposit" label="Deposit response" placeholder="Empty: the status template" class="dummy-json" />
        <small v-if="templateErrors.deposit" class="dummy-error">{{ templateErrors.deposit }}</small>
        <small v-else class="dummy-hint">What the deposit poll returns, repeated once per lead marked FTD. <code v-pre>{{lead.deposited}}</code> is 1 or 0.</small>
      </UiLabeledField>
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import FormDialog from '@/components/FormDialog.vue'
import JsonEditor from '@/components/postbacks/JsonEditor.vue'
import StatusChip from '@/components/StatusChip.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiDataTable from '@/components/ui/UiDataTable.vue'
import UiInput from '@/components/ui/UiInput.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiTagsInput from '@/components/ui/UiTagsInput.vue'
import UiTableCard from '@/components/ui/UiTableCard.vue'
import UiTablePagination from '@/components/ui/UiTablePagination.vue'
import { useTableListLayout } from '@/composables/useTableListLayout'
import { showToast } from '@/composables/useToast'
import { useTrackingDummyStore } from '@/stores/trackingDummy'
import { prepareTableHeaders } from '@/tableHeaders'
import {
  defaultDepositTemplate,
  defaultIngestTemplate,
  defaultStatusTemplate,
  defaultStatusValues,
  type DummyContract,
  type DummyTemplate,
} from '@/trackingDummy'

const store = useTrackingDummyStore()

const pathKeys = ['ingest_path', 'status_path', 'deposit_path'] as const
const listKeys = ['required_headers', 'required_fields'] as const

const headers = prepareTableHeaders(
  [
    { title: 'Slug', key: 'slug' },
    { title: 'Push', key: 'ingest_path' },
    { title: 'Status', key: 'status_path' },
    { title: 'Deposits', key: 'deposit_path' },
    { title: 'Required headers', key: 'required_headers', sortable: false },
    { title: 'Required fields', key: 'required_fields', sortable: false },
    { title: '', key: 'actions', sortable: false, align: 'end' as const },
  ],
  { slug: 130, ingest_path: 240, status_path: 240, deposit_path: 200, required_headers: 200, required_fields: 200, actions: 120 },
)

const PER_PAGE = [100, 200, 500]
const page = ref(1)
const itemsPerPage = ref(100)
const pageCount = computed(() => Math.max(1, Math.ceil(store.contracts.length / itemsPerPage.value)))
const { tableListLayoutClass } = useTableListLayout()

const dialog = ref(false)
const editing = ref<DummyContract | null>(null)
const formError = ref('')
const form = ref(emptyForm())
const errors = reactive({ slug: '', ingest_path: '', status_path: '', deposit_path: '' })
const templates = reactive({ ingest: '', reject: '', status: '', deposit: '' })
const templateErrors = reactive({ ingest: '', reject: '', status: '', deposit: '' })

function emptyForm() {
  return {
    slug: '',
    ingest_path: '',
    status_path: '',
    deposit_path: '',
    required_headers: [] as string[],
    required_fields: [] as string[],
    status_values: [...defaultStatusValues],
  }
}

const filled = (value: DummyTemplate | null | undefined): value is DummyTemplate =>
  Boolean(value) && (Array.isArray(value) || Object.keys(value as object).length > 0)

const show = (value: DummyTemplate | null | undefined, fallback?: DummyTemplate): string =>
  filled(value) ? JSON.stringify(value, null, 2) : fallback ? JSON.stringify(fallback, null, 2) : ''

function openDialog(contract?: DummyContract): void {
  editing.value = contract ?? null
  formError.value = ''
  form.value = contract
    ? {
        slug: contract.slug,
        ingest_path: contract.ingest_path ?? '',
        status_path: contract.status_path ?? '',
        deposit_path: contract.deposit_path ?? '',
        required_headers: [...contract.required_headers],
        required_fields: [...contract.required_fields],
        status_values: [...(contract.status_values?.length ? contract.status_values : defaultStatusValues)],
      }
    : emptyForm()
  templates.ingest = show(contract?.ingest_template, defaultIngestTemplate)
  templates.reject = show(contract?.ingest_reject_template)
  templates.status = show(contract?.status_template, defaultStatusTemplate)
  templates.deposit = contract ? show(contract.deposit_template) : ''
  Object.assign(errors, { slug: '', ingest_path: '', status_path: '', deposit_path: '' })
  Object.assign(templateErrors, { ingest: '', reject: '', status: '', deposit: '' })
  dialog.value = true
}

function pathProblem(value: string): string {
  const path = value.trim()
  if (path === '') return ''
  if (/^https?:\/\//i.test(path)) {
    try {
      return new URL(path).pathname.startsWith('/') ? '' : 'URL must include a path'
    } catch {
      return 'Invalid URL'
    }
  }

  return path.startsWith('/') ? '' : 'Must start with /'
}

function slugProblem(slug: string): string {
  if (slug === '') return 'Slug is required'
  if (slug.length > 64) return 'Max 64 characters'

  return /^[a-z0-9][a-z0-9_-]*$/.test(slug) ? '' : 'Use lowercase letters, digits, _ and -'
}

function template(raw: string, label: string): DummyTemplate | null {
  const text = raw.trim()
  if (text === '' || text === 'null') return null
  const parsed: unknown = JSON.parse(text)
  if (parsed === null) return null
  if (typeof parsed !== 'object') throw new SyntaxError(`${label} must be a JSON object or array`)

  return parsed as DummyTemplate
}

const clean = (values: unknown): string[] => [...new Set(
  (Array.isArray(values) ? values : []).filter((value): value is string => typeof value === 'string').map((value) => value.trim()).filter(Boolean),
)]

const orNull = (value: string): string | null => value.trim() || null

async function save(): Promise<void> {
  const slug = form.value.slug.trim()
  errors.slug = slugProblem(slug)
  errors.ingest_path = pathProblem(form.value.ingest_path)
  errors.status_path = pathProblem(form.value.status_path)
  errors.deposit_path = pathProblem(form.value.deposit_path)

  const parsed: Record<string, DummyTemplate | null> = {}
  for (const [key, label] of [['ingest', 'Push response'], ['reject', 'Push reject'], ['status', 'Status response'], ['deposit', 'Deposit response']] as const) {
    templateErrors[key] = ''
    try {
      parsed[key] = template(templates[key], label)
    } catch (failure) {
      templateErrors[key] = failure instanceof Error ? failure.message : 'Invalid JSON'
    }
  }
  if (Object.values(errors).some(Boolean) || Object.values(templateErrors).some(Boolean)) return

  formError.value = ''
  try {
    await store.saveContract(slug, {
      ingest_path: orNull(form.value.ingest_path),
      status_path: orNull(form.value.status_path),
      deposit_path: orNull(form.value.deposit_path),
      required_headers: clean(form.value.required_headers),
      required_fields: clean(form.value.required_fields),
      status_values: clean(form.value.status_values),
      ingest_template: parsed.ingest ?? null,
      ingest_reject_template: parsed.reject ?? null,
      status_template: parsed.status ?? null,
      deposit_template: parsed.deposit ?? null,
    })
  } catch (failure) {
    formError.value = failure instanceof Error ? failure.message : 'Failed to save the contract'
    return
  }
  dialog.value = false
  showToast('Contract saved')
}

onMounted(() => void store.loadContracts())
</script>

<style scoped>
.dummy-hint,
.dummy-error {
  font-size: 12px;
  line-height: 1.4;
}

.dummy-hint {
  color: #6b6f86;
}

.dummy-error {
  color: #c0392b;
}

.dummy-json {
  height: 200px;
}

code {
  font-size: 0.92em;
}
</style>
