<template>
  <Teleport to="body">
    <Transition name="lm-help">
      <div v-if="open" class="lm-help" @mousedown.self="open = false">
        <aside class="lm-help__panel" role="dialog" aria-modal="true" aria-label="Help">
          <header class="lm-help__head">
            <div class="lm-help__title">
              <span class="lm-help__badge"><v-icon icon="mdi-lifebuoy" size="22" /></span>
              <div>
                <h2>Help</h2>
                <p>{{ page ? `You are on ${page.title}` : 'How Rider works' }}</p>
              </div>
              <button type="button" class="lm-help__close" aria-label="Close help" @click="open = false">
                <v-icon icon="mdi-close" size="20" />
              </button>
            </div>
            <label class="lm-help__search">
              <v-icon icon="mdi-magnify" size="18" />
              <input ref="searchInput" v-model="query" type="search" placeholder="Search help, e.g. top up, CR, budget" aria-label="Search help">
            </label>
          </header>

          <div class="lm-help__body">
            <template v-if="needle">
              <p class="lm-help__label">{{ found.length ? `${found.length} ${found.length === 1 ? 'answer' : 'answers'}` : 'Nothing found' }}</p>
              <article v-for="item in found" :key="item.q" class="lm-help__hit">
                <span class="lm-help__topic-chip"><v-icon :icon="item.icon" size="13" />{{ item.topic }}</span>
                <strong>
                  <template v-for="(part, index) in mark(item.q)" :key="index"><mark v-if="part.hit">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template>
                </strong>
                <p v-for="line in item.a" :key="line">
                  <template v-for="(part, index) in mark(line)" :key="index"><mark v-if="part.hit">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template>
                </p>
              </article>
              <div v-if="!found.length" class="lm-help__none">
                <p>Try other words: “top up”, “withdraw”, “CR”, “budget”, “CRM”.</p>
              </div>
            </template>

            <template v-else>
              <section v-if="page" class="lm-help__page">
                <div class="lm-help__page-head">
                  <span class="lm-help__page-icon"><v-icon :icon="page.icon" size="18" /></span>
                  <strong>On this page</strong>
                </div>
                <ul>
                  <li v-for="fact in page.facts" :key="fact">{{ fact }}</li>
                </ul>
                <div v-if="page.actions.length" class="lm-help__page-actions">
                  <UiButton v-for="action in page.actions" :key="action.label" variant="outline" :icon="action.icon" @click="go(action.to)">
                    {{ action.label }}
                  </UiButton>
                </div>
              </section>

              <section class="lm-help__section">
                <p class="lm-help__label">How it works</p>
                <ol class="lm-help__flow">
                  <li v-for="(step, index) in flow" :key="step.title">
                    <button type="button" @click="go(step.to)">
                      <span class="lm-help__flow-icon">
                        <v-icon :icon="step.icon" size="18" />
                        <em>{{ index + 1 }}</em>
                      </span>
                      <strong>{{ step.title }}</strong>
                      <small>{{ step.text }}</small>
                    </button>
                  </li>
                </ol>
              </section>

              <section class="lm-help__section">
                <p class="lm-help__label">Questions</p>
                <div class="lm-help__tabs" role="tablist">
                  <button
                    v-for="topic in topicList"
                    :key="topic.key"
                    type="button"
                    role="tab"
                    :aria-selected="topic.key === activeTopic"
                    :class="{ 'lm-help__tab--on': topic.key === activeTopic }"
                    @click="activeTopic = topic.key"
                  >
                    <v-icon :icon="topic.icon" size="15" />{{ topic.title }}
                  </button>
                </div>
                <article
                  v-for="(answer, index) in currentTopic?.answers ?? []"
                  :key="answer.q"
                  class="lm-help__answer"
                  :class="{ 'lm-help__answer--open': openAnswer === index }"
                >
                  <button type="button" class="lm-help__q" :aria-expanded="openAnswer === index" @click="openAnswer = openAnswer === index ? -1 : index">
                    <strong>{{ answer.q }}</strong>
                    <v-icon :icon="openAnswer === index ? 'mdi-minus' : 'mdi-plus'" size="18" />
                  </button>
                  <div v-if="openAnswer === index" class="lm-help__a">
                    <p v-for="line in answer.a" :key="line">{{ line }}</p>
                  </div>
                </article>
              </section>

              <section class="lm-help__section">
                <p class="lm-help__label">Words you will see</p>
                <dl class="lm-help__terms">
                  <div v-for="item in terms" :key="item.term">
                    <dt>{{ item.term }}</dt>
                    <dd>{{ item.meaning }}</dd>
                  </div>
                </dl>
              </section>
            </template>
          </div>

          <footer class="lm-help__foot">
            <template v-if="owner">
              <span class="lm-help__foot-icon"><v-icon icon="mdi-account-tie-outline" size="18" /></span>
              <span class="lm-help__foot-text">
                <strong>Need access or money?</strong>
                <span>Ask the account owner · <CopyableText :text="owner" toast-label="Email" /></span>
              </span>
            </template>
            <template v-else>
              <span class="lm-help__foot-icon"><v-icon icon="mdi-keyboard-outline" size="18" /></span>
              <span class="lm-help__foot-text">
                <strong>Jump anywhere</strong>
                <span>Press <kbd>Ctrl</kbd> <kbd>K</kbd> and type a page, a lead or an order</span>
              </span>
            </template>
          </footer>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter, type RouteLocationRaw } from 'vue-router'
import CopyableText from '@/components/CopyableText.vue'
import UiButton from '@/components/ui/UiButton.vue'
import { useHelp } from '@/composables/useHelp'
import { glossary, pageHelp, steps, topics, type HelpRole } from '@/helpContent'
import { useFundsStore } from '@/stores/funds'
import { useSessionStore } from '@/stores/session'
import { useTeamStore } from '@/stores/team'
import { TEAM_PATH } from '@/team'

const { open } = useHelp()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const funds = useFundsStore()
const team = useTeamStore()

const query = ref('')
const searchInput = ref<HTMLInputElement | null>(null)
const activeTopic = ref('money')
const openAnswer = ref(0)

const role = computed((): HelpRole => (session.payload?.user?.role === 'buyer' ? 'buyer' : 'partner'))
const page = computed(() => pageHelp(role.value, route.path))
const flow = computed(() => steps(role.value))
const terms = computed(() => glossary(role.value))
const topicList = computed(() => topics({
  role: role.value,
  methods: (funds.overview?.methods ?? []).map((method) => method.label),
  roles: (team.roster?.roles ?? []).map((item) => ({ label: item.label, description: item.description })),
}))
const currentTopic = computed(() => topicList.value.find((topic) => topic.key === activeTopic.value) ?? topicList.value[0])
const owner = computed(() => {
  const roster = team.roster
  if (!roster || roster.viewer.realOwner) return ''
  return roster.owner.email
})

const needle = computed(() => query.value.trim().toLowerCase())
const words = computed(() => needle.value.split(/\s+/).filter(Boolean).map((word) => word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')))

function scoreOf(text: string, word: string): number {
  if (new RegExp(`(^|[^a-z0-9])${word}([^a-z0-9]|$)`, 'i').test(text)) return 2
  if (new RegExp(`(^|[^a-z0-9])${word}`, 'i').test(text)) return 1
  return 0
}

const found = computed(() => {
  if (!words.value.length) return []
  const answers = topicList.value.flatMap((topic) => topic.answers.map((answer) => ({ ...answer, topic: topic.title, icon: topic.icon })))
  const fromTerms = terms.value.map((item) => ({ q: item.term, a: [item.meaning], topic: 'Words', icon: 'mdi-book-open-variant' }))
  const scored = [...answers, ...fromTerms].map((item) => {
    const scores = words.value.map((word) => Math.max(scoreOf(item.q, word) * 2, scoreOf(item.a.join(' '), word)))
    return { item, scores, total: scores.reduce((sum, value) => sum + value, 0) }
  }).filter((entry) => entry.scores.every((value) => value > 0))
  const exact = scored.filter((entry) => entry.scores.every((value) => value === 2 || value === 4))
  return (exact.length ? exact : scored).sort((left, right) => right.total - left.total).map((entry) => entry.item)
})

function mark(text: string): { text: string, hit: boolean }[] {
  if (!words.value.length) return [{ text, hit: false }]
  const pattern = new RegExp(`(^|[^a-z0-9])(${words.value.join('|')})`, 'gi')
  const parts: { text: string, hit: boolean }[] = []
  let last = 0
  for (const match of text.matchAll(pattern)) {
    const start = (match.index ?? 0) + (match[1]?.length ?? 0)
    if (start > last) parts.push({ text: text.slice(last, start), hit: false })
    parts.push({ text: match[2] ?? '', hit: true })
    last = start + (match[2]?.length ?? 0)
  }
  if (last < text.length) parts.push({ text: text.slice(last), hit: false })
  return parts
}

watch(open, (value) => {
  if (!value) return
  query.value = ''
  openAnswer.value = 0
  activeTopic.value = topicForPage(route.path)
  if (!funds.overview && !funds.loading && session.can('wallet.view')) void funds.load()
  if (!team.roster && session.canOpen(TEAM_PATH)) void team.load()
  void nextTick(() => searchInput.value?.focus())
})

watch(activeTopic, () => {
  openAnswer.value = 0
})

watch(() => route.path, () => {
  open.value = false
})

function topicForPage(path: string): string {
  if (path === '/leads' || path === '/reports' || path === '/dashboard') return role.value === 'buyer' ? 'money' : 'statuses'
  if (path === '/stock' || path === '/orders' || path === '/integration') return role.value === 'buyer' ? 'money' : 'leads'
  if (path === TEAM_PATH) return 'team'
  return 'money'
}

function go(to: RouteLocationRaw): void {
  open.value = false
  void router.push(to)
}

function onKey(event: KeyboardEvent): void {
  if (event.key === 'Escape' && open.value) open.value = false
}

onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<style scoped>
.lm-help {
  background: rgb(16 19 45 / 34%);
  display: flex;
  inset: 0;
  justify-content: flex-end;
  position: fixed;
  z-index: 2400;
}

.lm-help__panel {
  background: var(--lm-bg);
  box-shadow: -20px 0 50px #1a154a33;
  display: flex;
  flex-direction: column;
  height: 100%;
  max-width: 100vw;
  width: 460px;
}

.lm-help__head {
  background:
    radial-gradient(circle at 100% 0%, #e3ddff 0, transparent 55%),
    #fff;
  border-bottom: 1px solid var(--lm-border);
  padding: 20px 20px 16px;
}

.lm-help__title {
  align-items: center;
  display: flex;
  gap: 12px;
}

.lm-help__badge {
  align-items: center;
  background: linear-gradient(135deg, #6f5cf2, #4a33d6);
  border-radius: 13px;
  box-shadow: 0 6px 16px #5b45e840;
  color: #fff;
  display: inline-flex;
  flex: 0 0 44px;
  height: 44px;
  justify-content: center;
}

.lm-help__title h2 {
  font-size: 20px;
  letter-spacing: -0.4px;
  margin: 0;
}

.lm-help__title p {
  color: var(--lm-muted);
  font-size: 13px;
  margin: 1px 0 0;
}

.lm-help__close {
  align-items: center;
  background: none;
  border: 0;
  border-radius: 10px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  height: 36px;
  justify-content: center;
  margin-left: auto;
  width: 36px;
}

.lm-help__close:hover {
  background: var(--lm-lavender);
  color: var(--lm-primary);
}

.lm-help__search {
  align-items: center;
  background: #fff;
  border: 1px solid #cdd0e6;
  border-radius: 11px;
  color: var(--lm-primary);
  display: flex;
  gap: 8px;
  height: 42px;
  margin-top: 14px;
  padding: 0 12px;
}

.lm-help__search:focus-within {
  border-color: #9486ff;
  box-shadow: 0 0 0 3px rgb(148 134 255 / 25%);
}

.lm-help__search input {
  background: none;
  border: 0;
  color: var(--lm-foreground);
  flex: 1;
  font: inherit;
  font-size: 14px;
  min-width: 0;
  outline: none;
}

.lm-help__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 18px;
  overflow-y: auto;
  padding: 18px 20px 24px;
}

.lm-help__body > * {
  flex-shrink: 0;
}

.lm-help__hit {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-top: -8px;
  padding: 12px 14px 10px;
}

.lm-help__hit .lm-help__topic-chip {
  align-self: flex-start;
  margin: 0;
}

.lm-help__hit strong {
  font-size: 14px;
  line-height: 1.35;
}

.lm-help__hit p {
  color: #3a4068;
  font-size: 13px;
  line-height: 1.55;
  margin: 0;
}

.lm-help__hit mark {
  background: #fff1c2;
  border-radius: 3px;
  color: inherit;
  padding: 0 1px;
}

.lm-help__label {
  color: var(--lm-muted);
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.05em;
  margin: 0 0 8px;
  text-transform: uppercase;
}

.lm-help__page {
  background: linear-gradient(135deg, #5b45e8, #3a24c4);
  border-radius: 16px;
  box-shadow: 0 10px 24px #3412b933;
  color: #fff;
  padding: 16px 16px 14px;
}

.lm-help__page-head {
  align-items: center;
  display: flex;
  gap: 10px;
  margin-bottom: 8px;
}

.lm-help__page-icon {
  align-items: center;
  background: rgb(255 255 255 / 16%);
  border-radius: 9px;
  display: inline-flex;
  height: 32px;
  justify-content: center;
  width: 32px;
}

.lm-help__page-head strong {
  font-size: 15px;
}

.lm-help__page ul {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin: 0;
  padding-left: 18px;
}

.lm-help__page li {
  color: #e9e5ff;
  font-size: 13px;
  line-height: 1.45;
}

.lm-help__page-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-top: 12px;
}

.lm-help__page-actions :deep(.ui-btn) {
  background: #fff !important;
  border-color: #fff !important;
}

.lm-help__flow {
  display: grid;
  gap: 8px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  list-style: none;
  margin: 0;
  padding: 0;
}

.lm-help__flow button {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  color: inherit;
  column-gap: 10px;
  cursor: pointer;
  display: grid;
  font: inherit;
  grid-template-columns: 34px minmax(0, 1fr);
  grid-template-rows: auto auto;
  row-gap: 1px;
  height: 100%;
  padding: 10px;
  text-align: left;
  transition: border-color 0.15s ease, transform 0.15s ease;
  width: 100%;
}

.lm-help__flow button:hover {
  border-color: #9486ff;
  transform: translateY(-1px);
}

.lm-help__flow-icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 9px;
  color: var(--lm-primary);
  display: inline-flex;
  grid-row: 1 / 3;
  height: 34px;
  justify-content: center;
  position: relative;
  width: 34px;
}

.lm-help__flow-icon em {
  align-items: center;
  background: var(--lm-primary);
  border: 2px solid #fff;
  border-radius: 50%;
  color: #fff;
  display: inline-flex;
  font-size: 9px;
  font-style: normal;
  font-weight: 700;
  height: 17px;
  justify-content: center;
  left: -6px;
  position: absolute;
  top: -6px;
  width: 17px;
}

.lm-help__flow strong {
  font-size: 13px;
}

.lm-help__flow small {
  color: var(--lm-muted);
  font-size: 11.5px;
  line-height: 1.35;
}

.lm-help__tabs {
  display: flex;
  gap: 6px;
  margin: 0 -20px 10px;
  overflow-x: auto;
  padding: 2px 20px;
  scrollbar-width: none;
}

.lm-help__tabs::-webkit-scrollbar {
  display: none;
}

.lm-help__tabs button {
  align-items: center;
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 999px;
  color: var(--lm-muted);
  cursor: pointer;
  display: inline-flex;
  font: inherit;
  font-size: 12.5px;
  flex: 0 0 auto;
  font-weight: 600;
  gap: 6px;
  padding: 5px 12px;
  white-space: nowrap;
}

.lm-help__tabs .lm-help__tab--on {
  background: var(--lm-primary);
  border-color: var(--lm-primary);
  color: #fff;
}

.lm-help__answer {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  margin-bottom: 8px;
  overflow: hidden;
}

.lm-help__answer--open {
  border-color: color-mix(in srgb, var(--lm-primary) 35%, var(--lm-border));
  box-shadow: 0 6px 18px #5b45e812;
}

.lm-help__q {
  align-items: center;
  background: none;
  border: 0;
  color: inherit;
  cursor: pointer;
  display: flex;
  font: inherit;
  gap: 10px;
  justify-content: space-between;
  padding: 12px 14px;
  text-align: left;
  width: 100%;
}

.lm-help__q strong {
  font-size: 14px;
}

.lm-help__q .v-icon {
  color: var(--lm-primary);
  flex: 0 0 auto;
}

.lm-help__a {
  border-top: 1px solid var(--lm-lavender);
  padding: 10px 14px 12px;
}

.lm-help__a p {
  color: #3a4068;
  font-size: 13px;
  line-height: 1.55;
  margin: 0 0 6px;
}

.lm-help__a p:last-child {
  margin-bottom: 0;
}

.lm-help__topic-chip {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 999px;
  color: var(--lm-primary-deep);
  display: inline-flex;
  font-size: 11px;
  font-weight: 700;
  gap: 4px;
  margin: 12px 14px 0;
  padding: 2px 8px;
}

.lm-help__none p {
  color: var(--lm-muted);
  font-size: 13px;
}

.lm-help__terms {
  background: #fff;
  border: 1px solid var(--lm-border);
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  margin: 0;
}

.lm-help__terms > div {
  border-bottom: 1px solid var(--lm-lavender);
  display: grid;
  gap: 10px;
  grid-template-columns: 96px minmax(0, 1fr);
  padding: 10px 14px;
}

.lm-help__terms > div:last-child {
  border-bottom: 0;
}

.lm-help__terms dt {
  color: var(--lm-primary-deep);
  font-size: 13px;
  font-weight: 700;
}

.lm-help__terms dd {
  color: #3a4068;
  font-size: 13px;
  line-height: 1.45;
  margin: 0;
}

.lm-help__foot {
  align-items: center;
  background: #fff;
  border-top: 1px solid var(--lm-border);
  display: flex;
  gap: 12px;
  padding: 14px 20px;
}

.lm-help__foot-icon {
  align-items: center;
  background: var(--lm-lavender);
  border-radius: 10px;
  color: var(--lm-primary);
  display: inline-flex;
  flex: 0 0 36px;
  height: 36px;
  justify-content: center;
}

.lm-help__foot-text {
  display: flex;
  flex-direction: column;
  font-size: 13px;
  min-width: 0;
}

.lm-help__foot-text span {
  color: var(--lm-muted);
}

kbd {
  background: #f4f2ff;
  border: 1px solid var(--lm-border);
  border-bottom-width: 2px;
  border-radius: 6px;
  color: var(--lm-primary-deep);
  font-family: inherit;
  font-size: 11px;
  font-weight: 700;
  padding: 0 5px;
}

.lm-help-enter-active,
.lm-help-leave-active {
  transition: background-color 0.2s ease;
}

.lm-help-enter-active .lm-help__panel,
.lm-help-leave-active .lm-help__panel {
  transition: transform 0.22s ease;
}

.lm-help-enter-from,
.lm-help-leave-to {
  background-color: transparent;
}

.lm-help-enter-from .lm-help__panel,
.lm-help-leave-to .lm-help__panel {
  transform: translateX(100%);
}

@media (max-width: 420px) {
  .lm-help__flow {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
