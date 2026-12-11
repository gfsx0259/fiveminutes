<template>
  <v-dialog
    :model-value="prospect !== null"
    class="prospect-dialog"
    content-class="prospect-overlay"
    :fullscreen="mobile"
    transition="slide-x-reverse-transition"
    @update:model-value="!$event && emit('close')"
  >
    <section v-if="shown" class="psheet" :aria-label="shown.name">
      <header class="psheet__head">
        <AccountAvatar :name="shown.name" :role="shown.role" size="large" />
        <div class="psheet__title">
          <h2>{{ shown.name }}</h2>
          <p>{{ ROLE_TITLE[shown.role] }} prospect · {{ stageTitle }} for {{ days === 0 ? 'less than a day' : `${days} d` }}</p>
        </div>
        <button type="button" class="psheet__close" aria-label="Close" @click="emit('close')">
          <v-icon icon="mdi-close" size="20" />
        </button>
      </header>

      <div class="psheet__body">
        <dl class="psheet__facts">
          <div>
            <dt><v-icon icon="mdi-email-outline" size="16" />Contact</dt>
            <dd><a :href="`mailto:${shown.contact}`">{{ shown.contact }}</a></dd>
          </div>
          <div>
            <dt><v-icon icon="mdi-send-outline" size="16" />Telegram</dt>
            <dd>{{ shown.telegram || 'Not given' }}</dd>
          </div>
        </dl>

        <UiLabeledField label="Manager">
          <UiSelect :model-value="shown.manager" :items="managerItems" placeholder="No manager" @update:model-value="setManager(String($event ?? ''))" />
        </UiLabeledField>

        <UiField label="Note">
          <UiTextarea v-model="note" :rows="3" placeholder="What they want, what was agreed" />
        </UiField>
        <UiButton v-if="note.trim() !== shown.note" variant="outline" icon="mdi-content-save-outline" class="psheet__save" @click="saveNote">Save note</UiButton>

        <section class="psheet__checks" :data-found="overlaps.length > 0">
          <h3><v-icon :icon="overlaps.length ? 'mdi-vector-intersection' : 'mdi-shield-check-outline'" size="18" />Checks</h3>
          <p v-if="overlaps.length === 0">Telegram and email domain do not match any company we know.</p>
          <ul v-else>
            <li v-for="item in overlaps" :key="`${item.kind}:${item.otherId}:${item.value}`">
              <span>Same {{ KIND_TITLE[item.kind] }} <b>{{ item.value }}</b> as</span>
              <AccountLink :id="item.otherId" />
            </li>
          </ul>
          <small v-if="overlaps.length">A signal for you, not a block: decide after the talk.</small>
        </section>
      </div>

      <footer class="psheet__foot">
        <UiActionMenu :items="moveItems" :menu-min-width="200" @select="emit('move', shown, $event)">
          <template #activator="{ menuProps }">
            <UiButton v-bind="menuProps" variant="outline" icon="mdi-arrow-right-bold-outline">Move to…</UiButton>
          </template>
        </UiActionMenu>
        <UiButton icon="mdi-account-key-outline" @click="emit('create', shown)">Create owner account</UiButton>
      </footer>
    </section>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { overlapsOf, ROLE_TITLE, type DemoProspect, type DemoWorld } from '@/adminDemo'
import AccountAvatar from '@/components/admin/accounts/AccountAvatar.vue'
import AccountLink from '@/components/admin/AccountLink.vue'
import { daysIn, indexOf, prospectAsAccount } from '@/components/admin/pipeline/pipelineModel'
import UiActionMenu from '@/components/ui/UiActionMenu.vue'
import UiButton from '@/components/ui/UiButton.vue'
import UiField from '@/components/ui/UiField.vue'
import UiLabeledField from '@/components/ui/UiLabeledField.vue'
import UiSelect from '@/components/ui/UiSelect.vue'
import UiTextarea from '@/components/ui/UiTextarea.vue'
import { useViewport } from '@/viewport'

const KIND_TITLE = { wallet: 'wallet', telegram: 'Telegram', ip: 'IP', domain: 'email domain' }

const props = defineProps<{
  prospect: DemoProspect | null
  world: DemoWorld
  now: number
}>()

const emit = defineEmits<{
  close: []
  create: [prospect: DemoProspect]
  move: [prospect: DemoProspect, stageId: string]
  manager: [prospect: DemoProspect, email: string]
  note: [prospect: DemoProspect, text: string]
}>()

const { mobile } = useViewport()
const shown = ref<DemoProspect | null>(null)
const note = ref('')

watch(() => props.prospect, (value) => {
  if (value) {
    shown.value = value
    note.value = value.note
  }
}, { immediate: true })

const stages = computed(() => (shown.value ? props.world.pipelines[shown.value.role] : []))
const stageTitle = computed(() => (shown.value ? stages.value[indexOf(stages.value, shown.value.stage)]?.title ?? '' : ''))
const days = computed(() => (shown.value ? daysIn(shown.value.stageSince, props.now) : 0))
const managerItems = computed(() => props.world.managers.map((item) => ({ title: item.name, value: item.email })))
const moveItems = computed(() => stages.value.filter((stage) => stage.id !== shown.value?.stage).map((stage) => ({ id: stage.id, title: stage.title })))

const overlaps = computed(() => (shown.value ? overlapsOf(props.world, prospectAsAccount(shown.value, props.now)) : []))

function setManager(email: string): void {
  if (shown.value && email !== shown.value.manager) emit('manager', shown.value, email)
}

function saveNote(): void {
  if (shown.value) emit('note', shown.value, note.value.trim())
}
</script>

<style scoped>
.psheet {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 18px;
  box-shadow: 0 20px 70px #10153533;
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  height: 100%;
  min-height: 0;
  overflow: hidden;
  width: 100%;
}

.psheet__head {
  align-items: center;
  border-bottom: 1px solid var(--lm-lavender);
  display: flex;
  flex: 0 0 auto;
  gap: 14px;
  padding: 20px 20px 16px 24px;
}

.psheet__title {
  flex: 1;
  min-width: 0;
}

.psheet__title h2 {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.4px;
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.psheet__title p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 3px 0 0;
}

.psheet__close {
  align-items: center;
  align-self: flex-start;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 34px;
  justify-content: center;
  width: 34px;
}

.psheet__close:hover {
  background: var(--lm-lavender);
}

.psheet__body {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 16px;
  min-height: 0;
  overflow-y: auto;
  padding: 20px 24px;
}

.psheet__facts {
  display: grid;
  gap: 10px;
  margin: 0;
}

.psheet__facts > div {
  align-items: center;
  background: #f7f7ff;
  border-radius: 12px;
  display: flex;
  gap: 12px;
  justify-content: space-between;
  min-width: 0;
  padding: 10px 14px;
}

.psheet__facts dt {
  align-items: center;
  color: var(--lm-muted);
  display: flex;
  flex: 0 0 auto;
  font-size: 13px;
  gap: 6px;
}

.psheet__facts dd {
  font-size: 14px;
  font-weight: 600;
  margin: 0;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.psheet__facts a {
  color: var(--lm-primary);
  text-decoration: none;
}

.psheet__save {
  align-self: flex-start;
  margin-top: -8px;
}

.psheet__checks {
  background: var(--success-soft);
  border-radius: 12px;
  color: var(--success-strong);
  padding: 12px 14px;
}

.psheet__checks[data-found='true'] {
  background: var(--yellow-soft);
  color: var(--yellow-strong);
}

.psheet__checks h3 {
  align-items: center;
  display: flex;
  font-size: 14px;
  gap: 6px;
  margin: 0 0 6px;
}

.psheet__checks p,
.psheet__checks small {
  display: block;
  font-size: 13px;
  line-height: 1.45;
  margin: 0;
}

.psheet__checks ul {
  display: flex;
  flex-direction: column;
  gap: 6px;
  list-style: none;
  margin: 0 0 6px;
  padding: 0;
}

.psheet__checks li {
  align-items: center;
  color: var(--lm-foreground);
  display: flex;
  flex-wrap: wrap;
  font-size: 13px;
  gap: 4px 8px;
}

.psheet__foot {
  align-items: center;
  border-top: 1px solid var(--lm-lavender);
  display: flex;
  flex: 0 0 auto;
  flex-wrap: wrap;
  gap: 8px;
  justify-content: space-between;
  padding: 14px 24px;
}

@media (max-width: 480px) {
  .psheet__foot {
    flex-direction: column-reverse;
    align-items: stretch;
  }
}
</style>

<style>
.v-dialog.prospect-dialog {
  align-items: stretch;
  justify-content: flex-end;
}

.v-dialog.prospect-dialog > .v-overlay__content.prospect-overlay {
  height: calc(100dvh - 24px);
  margin: 12px;
  max-height: calc(100dvh - 24px);
  max-width: calc(100vw - 24px);
  width: 460px;
}

.v-dialog.prospect-dialog.v-dialog--fullscreen > .v-overlay__content.prospect-overlay {
  height: 100dvh;
  margin: 0;
  max-height: 100dvh;
  max-width: 100vw;
  width: 100vw;
}

.v-dialog.prospect-dialog.v-dialog--fullscreen .psheet {
  border: 0;
  border-radius: 0;
}
</style>
