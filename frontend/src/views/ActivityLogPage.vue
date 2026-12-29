<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import AppLayout from '@/components/AppLayout.vue'
import api from '@/utils/axios'
import * as XLSX from 'xlsx'

const auth   = useAuthStore()
const router = useRouter()

interface LogEntry {
  id: number
  actor_name: string
  actor_role: string
  tenant?: { id: number; name: string }
  action: string
  model: string | null
  model_id: number | null
  description: string
  before: Record<string, unknown> | null
  after: Record<string, unknown> | null
  ip_address: string | null
  created_at: string
}

interface PaginatedResponse {
  data: LogEntry[]
  current_page: number
  last_page: number
  total: number
  per_page: number
}

const logs     = ref<LogEntry[]>([])
const loading  = ref(true)
const error    = ref('')
const page     = ref(1)
const lastPage = ref(1)
const total    = ref(0)
const expanded = ref<number | null>(null)

// Filters
const search   = ref('')
const filterAction = ref('')
const filterRole   = ref('')
const dateFrom = ref('')
const dateTo   = ref('')

const actionColors: Record<string, string> = {
  CREATE:  '#dcfce7|#15803d',
  UPDATE:  '#fef3c7|#d97706',
  DELETE:  '#fee2e2|#dc2626',
  LOGIN:   '#eff6ff|#2563eb',
  LOGOUT:  '#f1f5f9|#475569',
  OPEN:    '#f0fdf4|#16a34a',
  CLOSE:   '#fff7ed|#c2410c',
}

function getActionStyle(action: string) {
  const val = actionColors[action] ?? '#f8fafc|#64748b'
  const [bg, color] = val.split('|')
  return { background: bg, color }
}

const actions = computed(() => {
  const all = new Set(logs.value.map(l => l.action))
  return ['', ...Array.from(all)]
})

async function load(p = 1) {
  loading.value = true; error.value = ''
  try {
    const params: Record<string, string | number> = { page: p }
    if (search.value)      params.search    = search.value
    if (filterAction.value) params.action   = filterAction.value
    if (filterRole.value)  params.role      = filterRole.value
    if (dateFrom.value)    params.date_from = dateFrom.value
    if (dateTo.value)      params.date_to   = dateTo.value

    const res = await api.get<PaginatedResponse>('/activity-logs', { params })
    logs.value  = res.data.data
    page.value  = res.data.current_page
    lastPage.value = res.data.last_page
    total.value = res.data.total
  } catch (e: any) {
    error.value = e.response?.data?.message ?? 'Gagal memuat log.'
  } finally { loading.value = false }
}

function fmtDate(d: string) {
  return new Date(d).toLocaleString('id-ID', {
    day: '2-digit', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit',
  })
}

function modelName(m: string | null) {
  if (!m) return '—'
  return m.split('\\').pop() ?? m
}

function toggleExpand(id: number) {
  expanded.value = expanded.value === id ? null : id
}

function exportExcel() {
  if (!logs.value.length) return

  const header = ['Waktu', 'Aktor', 'Role', 'Toko', 'Aksi', 'Deskripsi', 'Model', 'IP Address']
  const rows = logs.value.map(l => [
    fmtDate(l.created_at),
    l.actor_name,
    l.actor_role,
    l.tenant?.name ?? '—',
    l.action,
    l.description,
    l.model ? (l.model.split('\\').pop() ?? l.model) + (l.model_id ? ` #${l.model_id}` : '') : '—',
    l.ip_address ?? '—',
  ])

  const ws = XLSX.utils.aoa_to_sheet([header, ...rows])
  ws['!cols'] = [{ wch: 22 }, { wch: 20 }, { wch: 12 }, { wch: 18 }, { wch: 14 }, { wch: 50 }, { wch: 20 }, { wch: 16 }]

  const wb = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(wb, ws, 'Log Aktivitas')

  const now = new Date().toISOString().slice(0, 10)
  XLSX.writeFile(wb, `Log_Aktivitas_${now}.xlsx`)
}

onMounted(async () => {
  await auth.fetchUser()
  if (!auth.isSuperAdmin.value) { router.replace('/dashboard'); return }
  load()
})
</script>

<template>
  <AppLayout>
    <template #title>Log Aktivitas</template>

    <!-- Header -->
    <div class="page-head">
      <div>
        <h1>Log Aktivitas</h1>
        <p>Rekam jejak semua aksi yang terjadi di platform. Total: <strong>{{ total }}</strong> entri</p>
      </div>
      <div style="display:flex;gap:8px;align-items:center;">
        <button class="btn-export" @click="exportExcel" :disabled="!logs.length">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/>
            <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
          </svg>
          Export Excel
        </button>
        <button class="btn-refresh" @click="load(1)" :disabled="loading">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
            :style="loading ? 'animation:spin .7s linear infinite' : ''">
            <polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/>
            <path d="M3.51 9a9 9 0 0114.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0020.49 15"/>
          </svg>
          Refresh
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="filters">
      <div class="search-box">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input v-model="search" @keyup.enter="load(1)" type="search" placeholder="Cari deskripsi atau nama aktor…" />
      </div>

      <select v-model="filterAction" @change="load(1)" class="filter-sel">
        <option value="">Semua Aksi</option>
        <option v-for="a in actions.filter(Boolean)" :key="a" :value="a">{{ a }}</option>
      </select>

      <select v-model="filterRole" @change="load(1)" class="filter-sel">
        <option value="">Semua Role</option>
        <option value="super_admin">Super Admin</option>
        <option value="admin">Admin</option>
        <option value="user">Kasir</option>
      </select>

      <input v-model="dateFrom" @change="load(1)" type="date" class="filter-date" />
      <span class="date-sep">—</span>
      <input v-model="dateTo"   @change="load(1)" type="date" class="filter-date" />

      <button class="btn-clear" @click="search='';filterAction='';filterRole='';dateFrom='';dateTo='';load(1)">
        Reset
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="alert-err">{{ error }}</div>

    <!-- Table -->
    <div class="tcard">
      <div v-if="loading" class="empty-state">
        <span class="spin-ring"></span> Memuat log...
      </div>
      <div v-else-if="!logs.length" class="empty-state">Tidak ada entri ditemukan.</div>

      <div v-else>
        <div v-for="log in logs" :key="log.id" class="log-row">
          <!-- Main row -->
          <div class="log-main" @click="(log.before || log.after) && toggleExpand(log.id)">
            <div class="log-time">{{ fmtDate(log.created_at) }}</div>

            <div class="log-actor">
              <div class="actor-av">{{ log.actor_name.charAt(0).toUpperCase() }}</div>
              <div>
                <p class="actor-name">{{ log.actor_name }}</p>
                <p class="actor-role">{{ log.actor_role }}</p>
              </div>
            </div>

            <span class="log-action" :style="getActionStyle(log.action)">{{ log.action }}</span>

            <div class="log-desc">
              <p>{{ log.description }}</p>
              <span v-if="log.model" class="log-model">{{ modelName(log.model) }}{{ log.model_id ? ` #${log.model_id}` : '' }}</span>
            </div>

            <div class="log-tenant">{{ log.tenant?.name ?? '—' }}</div>
            <div class="log-ip">{{ log.ip_address ?? '—' }}</div>

            <div v-if="log.before || log.after" class="log-expand" :class="{ open: expanded === log.id }">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"/>
              </svg>
            </div>
          </div>

          <!-- Expanded diff -->
          <Transition name="expand">
            <div v-if="expanded === log.id" class="log-diff">
              <div v-if="log.before" class="diff-col before">
                <p class="diff-label">Sebelum</p>
                <pre>{{ JSON.stringify(log.before, null, 2) }}</pre>
              </div>
              <div v-if="log.after" class="diff-col after">
                <p class="diff-label">Sesudah</p>
                <pre>{{ JSON.stringify(log.after, null, 2) }}</pre>
              </div>
            </div>
          </Transition>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="lastPage > 1" class="pagination">
      <button :disabled="page <= 1" @click="load(page - 1)">← Sebelumnya</button>
      <span>Halaman {{ page }} dari {{ lastPage }}</span>
      <button :disabled="page >= lastPage" @click="load(page + 1)">Selanjutnya →</button>
    </div>

  </AppLayout>
</template>

<style scoped>
.page-head { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
.page-head h1 { font-size: 20px; font-weight: 800; letter-spacing: -.5px; color: var(--ink); }
.page-head p  { font-size: 13px; color: var(--muted); margin-top: 2px; }
.page-head strong { color: var(--ink); }

.btn-refresh {
  display: flex; align-items: center; gap: 6px;
  background: none; border: 1.5px solid var(--border); color: var(--muted);
  padding: 8px 14px; border-radius: 8px; font-size: 13px; cursor: pointer;
  transition: border-color .15s, color .15s;
}
.btn-refresh:hover { border-color: var(--accent); color: var(--accent); }
.btn-refresh:disabled { opacity: .5; cursor: not-allowed; }

.btn-export {
  display: flex; align-items: center; gap: 6px;
  background: #16a34a; color: #fff; border: none;
  padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;
  transition: background .15s;
}
.btn-export:hover:not(:disabled) { background: #15803d; }
.btn-export:disabled { opacity: .5; cursor: not-allowed; }

/* Filters */
.filters {
  display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 14px;
}

.search-box {
  display: flex; align-items: center; gap: 8px;
  background: var(--white); border: 1px solid var(--border);
  border-radius: 8px; padding: 0 12px; flex: 1; min-width: 200px; max-width: 360px;
  transition: border-color .15s;
}
.search-box:focus-within { border-color: var(--accent); }
.search-box svg { color: #9ca3af; flex-shrink: 0; }
.search-box input { border: none; outline: none; font-size: 13px; background: transparent; color: var(--ink); height: 38px; width: 100%; }

.filter-sel, .filter-date {
  height: 38px; padding: 0 10px; border: 1px solid var(--border);
  border-radius: 8px; font-size: 13px; color: var(--ink);
  background: var(--white); outline: none; cursor: pointer;
  transition: border-color .15s;
}
.filter-sel:focus, .filter-date:focus { border-color: var(--accent); }

.date-sep { font-size: 12px; color: var(--muted); }

.btn-clear {
  background: none; border: 1px solid var(--border); color: var(--muted);
  padding: 8px 14px; border-radius: 8px; font-size: 13px; cursor: pointer;
  transition: all .15s;
}
.btn-clear:hover { border-color: #ef4444; color: #ef4444; }

/* Alert */
.alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; font-size: 13px; padding: 10px 14px; border-radius: 7px; margin-bottom: 12px; }

/* Table */
.tcard { background: var(--white); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
.empty-state { display: flex; align-items: center; gap: 10px; justify-content: center; padding: 52px; color: #d1d5db; font-size: 14px; }
.spin-ring { width: 20px; height: 20px; border: 2.5px solid var(--border); border-top-color: var(--accent); border-radius: 50%; animation: spin .7s linear infinite; flex-shrink: 0; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Log row */
.log-row { border-bottom: 1px solid var(--border); }
.log-row:last-child { border-bottom: none; }

.log-main {
  display: grid;
  grid-template-columns: 140px 160px 80px 1fr 120px 100px 24px;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  cursor: pointer;
  transition: background .12s;
}
.log-main:hover { background: var(--surface); }

.log-time  { font-size: 11.5px; color: var(--muted); font-variant-numeric: tabular-nums; }

.log-actor { display: flex; align-items: center; gap: 8px; min-width: 0; }
.actor-av  {
  width: 28px; height: 28px; border-radius: 50%;
  background: var(--accent-bg); color: var(--accent);
  font-size: 11px; font-weight: 800;
  display: flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.actor-name { font-size: 13px; font-weight: 600; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.actor-role { font-size: 11px; color: var(--muted); text-transform: capitalize; }

.log-action {
  display: inline-block; padding: 3px 9px; border-radius: 5px;
  font-size: 10.5px; font-weight: 800; letter-spacing: .5px;
  text-transform: uppercase; white-space: nowrap;
}

.log-desc { min-width: 0; }
.log-desc p { font-size: 13px; color: var(--ink); line-height: 1.4; }
.log-model { font-size: 11px; color: var(--subtle); font-family: monospace; }

.log-tenant { font-size: 12px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.log-ip     { font-size: 11px; color: var(--subtle); font-family: monospace; }

.log-expand { color: var(--muted); display: flex; align-items: center; justify-content: center; transition: transform .2s; }
.log-expand.open { transform: rotate(180deg); }

/* Diff */
.log-diff {
  display: grid; grid-template-columns: 1fr 1fr; gap: 12px;
  padding: 12px 16px; background: #0f172a; overflow: hidden;
}

.diff-col { min-width: 0; }
.diff-label {
  font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
  margin-bottom: 6px;
}
.before .diff-label { color: #f87171; }
.after  .diff-label { color: #4ade80; }

pre {
  font-size: 11px; line-height: 1.5; color: #94a3b8;
  white-space: pre-wrap; word-break: break-all;
  max-height: 200px; overflow-y: auto;
  font-family: 'Courier New', monospace;
}

/* Expand animation */
.expand-enter-active { transition: all .2s ease-out; max-height: 400px; }
.expand-leave-active  { transition: all .16s ease-in; }
.expand-enter-from   { opacity: 0; max-height: 0; }
.expand-leave-to     { opacity: 0; max-height: 0; }

/* Pagination */
.pagination {
  display: flex; align-items: center; justify-content: center; gap: 16px;
  margin-top: 16px; font-size: 13px; color: var(--muted);
}
.pagination button {
  background: none; border: 1.5px solid var(--border); color: var(--ink);
  padding: 7px 14px; border-radius: 7px; cursor: pointer; font-size: 13px;
  transition: border-color .15s;
}
.pagination button:hover:not(:disabled) { border-color: var(--accent); color: var(--accent); }
.pagination button:disabled { opacity: .4; cursor: not-allowed; }

@media (max-width: 900px) {
  .log-main { grid-template-columns: 120px 1fr 70px; }
  .log-actor, .log-tenant, .log-ip, .log-time { display: none; }
  .log-diff { grid-template-columns: 1fr; }
}
</style>
