<template>
  <AppLayout>
    <div class="page-header">
      <div>
        <h1>Penanganan Saya</h1>
        <p>Informasi proses penanganan yang sedang atau telah dilakukan.</p>
      </div>
    </div>

    <!-- Summary -->
    <div class="summary-grid">
      <div class="summary-card">
        <div class="summary-icon blue">
          <ClipboardList :size="22" />
        </div>

        <div>
          <span>Total Penanganan</span>
          <strong>{{ summary.total }}</strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon orange">
          <Clock3 :size="22" />
        </div>

        <div>
          <span>Sedang Diproses</span>
          <strong>{{ summary.processing }}</strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon green">
          <CircleCheck :size="22" />
        </div>

        <div>
          <span>Selesai</span>
          <strong>{{ summary.completed }}</strong>
        </div>
      </div>
    </div>

    <!-- Filter -->
    <div class="filter-card">
      <div class="filter-group">
        <label for="status">Status</label>

        <select id="status" v-model="selectedStatus">
          <option value="">Semua Status</option>
          <option value="menunggu">Menunggu</option>
          <option value="diproses">Diproses</option>
          <option value="selesai">Selesai</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="card-header">
        <div>
          <h2>Daftar Penanganan</h2>
          <p>Riwayat proses penanganan yang tercatat untuk Anda.</p>
        </div>
      </div>

      <div v-if="loading" class="empty-state">
        <ClipboardList :size="40" />
        <h3>Memuat data penanganan...</h3>
        <p>Mohon tunggu sebentar.</p>
      </div>

      <div v-else-if="error" class="empty-state">
        <ClipboardList :size="40" />
        <h3>Gagal memuat data</h3>
        <p>{{ error }}</p>

        <button type="button" class="retry-button" @click="fetchInterventions">
          Coba Lagi
        </button>
      </div>

      <div v-else class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Tahap</th>
              <th>Poin Saat Penanganan</th>
              <th>Tanggal Mulai</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>

          <tbody v-if="filteredInterventions.length">
            <tr
              v-for="(intervention, index) in filteredInterventions"
              :key="intervention.id"
            >
              <td>{{ index + 1 }}</td>

              <td>
                <div class="stage-cell">
                  <div class="stage-icon">
                    <ShieldCheck :size="17" />
                  </div>

                  <strong>{{ intervention.stageLabel }}</strong>
                </div>
              </td>

              <td>
                <strong class="point-value">
                  {{ intervention.points }} Poin
                </strong>
              </td>

              <td>{{ intervention.startDate }}</td>

              <td>
                <span
                  class="status-badge"
                  :class="`status-${intervention.status}`"
                >
                  {{ intervention.statusLabel }}
                </span>
              </td>

              <td>
                <RouterLink
                  :to="`/siswa/penanganan/${intervention.id}`"
                  class="action-link"
                >
                  Detail
                  <ArrowRight :size="15" />
                </RouterLink>
              </td>
            </tr>
          </tbody>

          <tbody v-else>
            <tr>
              <td colspan="6">
                <div class="empty-state">
                  <ClipboardList :size="40" />
                  <h3>Penanganan tidak ditemukan</h3>
                  <p>Tidak ada penanganan yang sesuai dengan filter.</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import {
  ClipboardList,
  Clock3,
  CircleCheck,
  ShieldCheck,
  ArrowRight,
} from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const selectedStatus = ref("");
const interventions = ref([]);

const loading = ref(true);
const error = ref("");

const formatDate = (date) => {
  if (!date) return "-";

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) {
    return date;
  }

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(parsedDate);
};

const formatStage = (stage) => {
  if (!stage) return "-";

  const stages = {
    wali_kelas: "Wali Kelas",
    bk: "BK",
    kesiswaan: "Kesiswaan",
  };

  if (stages[stage]) {
    return stages[stage];
  }

  return String(stage)
    .replaceAll("_", " ")
    .replace(/\b\w/g, (letter) => letter.toUpperCase());
};

const formatStatus = (status) => {
  const statuses = {
    menunggu: "Menunggu",
    diproses: "Diproses",
    selesai: "Selesai",
  };

  return statuses[status] ?? status ?? "-";
};

const fetchInterventions = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get("/student/interventions", {
      params: {
        per_page: 100,
      },
    });

    const result = response.data.data;

    interventions.value = (result.data || []).map((item) => ({
      id: item.id,
      stage: item.tahap ?? item.threshold?.tahap ?? "-",
      stageLabel: formatStage(item.tahap ?? item.threshold?.tahap),
      points: Number(item.poin_saat_penanganan ?? 0),
      startDate: formatDate(item.tanggal_mulai),
      status: item.status,
      statusLabel: formatStatus(item.status),
    }));
  } catch (err) {
    console.error("Gagal mengambil data intervensi:", err);

    error.value =
      err.response?.data?.message || "Gagal mengambil data intervensi.";

    interventions.value = [];
  } finally {
    loading.value = false;
  }
};

const summary = computed(() => ({
  total: interventions.value.length,

  processing: interventions.value.filter((item) => item.status === "diproses")
    .length,

  completed: interventions.value.filter((item) => item.status === "selesai")
    .length,
}));

const filteredInterventions = computed(() => {
  if (!selectedStatus.value) {
    return interventions.value;
  }

  return interventions.value.filter(
    (item) => item.status === selectedStatus.value,
  );
});

onMounted(fetchInterventions);
</script>

<style scoped>
.page-header {
  margin-bottom: 24px;
}

.page-header h1 {
  margin: 0 0 6px;
  color: #0f172a;
  font-size: 28px;
}

.page-header p {
  margin: 0;
  color: #64748b;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-bottom: 20px;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
}

.summary-icon {
  width: 46px;
  height: 46px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
}

.summary-icon.blue {
  color: #2563eb;
  background: #dbeafe;
}

.summary-icon.orange {
  color: #c2410c;
  background: #ffedd5;
}

.summary-icon.green {
  color: #15803d;
  background: #dcfce7;
}

.summary-card span {
  display: block;
  margin-bottom: 4px;
  color: #64748b;
  font-size: 13px;
}

.summary-card strong {
  color: #0f172a;
  font-size: 22px;
}

.filter-card {
  margin-bottom: 20px;
  padding: 18px 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
}

.filter-group {
  width: 240px;
}

.filter-group label {
  display: block;
  margin-bottom: 7px;
  color: #334155;
  font-size: 13px;
  font-weight: 600;
}

.filter-group select {
  width: 100%;
  height: 40px;
  padding: 0 12px;
  color: #334155;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  outline: none;
}

.filter-group select:focus {
  border-color: #2563eb;
}

.card {
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.card-header {
  padding: 22px 24px;
  border-bottom: 1px solid #e2e8f0;
}

.card-header h2 {
  margin: 0 0 5px;
  color: #0f172a;
  font-size: 18px;
}

.card-header p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  min-width: 850px;
  border-collapse: collapse;
}

th {
  padding: 13px 18px;
  color: #64748b;
  background: #f8fafc;
  font-size: 12px;
  font-weight: 700;
  text-align: left;
  white-space: nowrap;
}

td {
  padding: 16px 18px;
  color: #475569;
  font-size: 13px;
  border-top: 1px solid #f1f5f9;
  vertical-align: middle;
}

.stage-cell {
  display: flex;
  align-items: center;
  gap: 10px;
}

.stage-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 9px;
}

.stage-cell strong {
  color: #0f172a;
}

.point-value {
  color: #dc2626;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

.status-menunggu {
  color: #b45309;
  background: #fef3c7;
}

.status-diproses {
  color: #1d4ed8;
  background: #dbeafe;
}

.status-selesai {
  color: #15803d;
  background: #dcfce7;
}

.action-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: #2563eb;
  text-decoration: none;
  font-weight: 600;
}

.action-link:hover {
  color: #1d4ed8;
}

.empty-state {
  min-height: 260px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 24px;
  color: #94a3b8;
  text-align: center;
}

.empty-state h3 {
  margin: 14px 0 5px;
  color: #0f172a;
}

.empty-state p {
  margin: 0;
  color: #64748b;
}

.retry-button {
  margin-top: 14px;
  padding: 9px 16px;
  color: #ffffff;
  background: #2563eb;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.retry-button:hover {
  background: #1d4ed8;
}

@media (max-width: 800px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .page-header h1 {
    font-size: 24px;
  }

  .filter-group {
    width: 100%;
  }
}
</style>
