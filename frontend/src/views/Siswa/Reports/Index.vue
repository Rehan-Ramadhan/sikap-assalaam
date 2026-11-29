<template>
  <AppLayout>
    <div class="report-page">
      <!-- HEADER -->
      <div class="page-header">
        <div>
          <h1>Laporan Saya</h1>
          <p>Lihat riwayat data pelanggaran, prestasi, dan penanganan Anda.</p>
        </div>
      </div>

      <!-- TAB -->
      <div class="report-tabs">
        <button
          :class="{ active: activeTab === 'pelanggaran' }"
          @click="changeTab('pelanggaran')"
        >
          Pelanggaran Saya
        </button>

        <button
          :class="{ active: activeTab === 'prestasi' }"
          @click="changeTab('prestasi')"
        >
          Prestasi Saya
        </button>

        <button
          :class="{ active: activeTab === 'penanganan' }"
          @click="changeTab('penanganan')"
        >
          Penanganan Saya
        </button>
      </div>

      <!-- ERROR -->
      <div v-if="errorMessage" class="error-alert">
        {{ errorMessage }}
      </div>

      <!-- LOADING -->
      <div v-if="loading" class="loading-state">Memuat data laporan...</div>

      <!-- PELANGGARAN -->
      <div v-else-if="activeTab === 'pelanggaran'" class="report-card">
        <div class="card-header">
          <div>
            <h2>Pelanggaran Saya</h2>
            <p>Riwayat pelanggaran Anda.</p>
          </div>

          <div class="export-actions">
            <button
              class="btn-export excel"
              :disabled="exporting"
              @click="exportReport('violations', 'excel')"
            >
              {{ exporting ? "Export..." : "Export Excel" }}
            </button>

            <button
              class="btn-export pdf"
              :disabled="exporting"
              @click="exportReport('violations', 'pdf')"
            >
              {{ exporting ? "Export..." : "Export PDF" }}
            </button>
          </div>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Pelanggaran</th>
                <th>Poin</th>
                <th>Tanggal</th>
                <th>Status</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="(item, index) in violations" :key="item.id">
                <td>{{ rowNumber(index) }}</td>
                <td>{{ item.violation }}</td>

                <td>
                  <span class="point negative">
                    {{ item.points }}
                  </span>
                </td>

                <td>{{ item.date }}</td>

                <td>
                  <span class="status-badge">
                    {{ formatStatus(item.status) }}
                  </span>
                </td>
              </tr>

              <tr v-if="violations.length === 0">
                <td colspan="5" class="empty-state">
                  Belum ada data pelanggaran.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- PRESTASI -->
      <div v-else-if="activeTab === 'prestasi'" class="report-card">
        <div class="card-header">
          <div>
            <h2>Prestasi Saya</h2>
            <p>Riwayat prestasi Anda.</p>
          </div>

          <div class="export-actions">
            <button
              class="btn-export excel"
              :disabled="exporting"
              @click="exportReport('achievements', 'excel')"
            >
              {{ exporting ? "Export..." : "Export Excel" }}
            </button>

            <button
              class="btn-export pdf"
              :disabled="exporting"
              @click="exportReport('achievements', 'pdf')"
            >
              {{ exporting ? "Export..." : "Export PDF" }}
            </button>
          </div>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Prestasi</th>
                <th>Tingkat</th>
                <th>Poin</th>
                <th>Tanggal</th>
                <th>Status</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="(item, index) in achievements" :key="item.id">
                <td>{{ rowNumber(index) }}</td>
                <td>{{ item.achievement }}</td>
                <td>{{ item.level }}</td>

                <td>
                  <span class="point positive">
                    {{ item.points }}
                  </span>
                </td>

                <td>{{ item.date }}</td>

                <td>
                  <span class="status-badge">
                    {{ formatStatus(item.status) }}
                  </span>
                </td>
              </tr>

              <tr v-if="achievements.length === 0">
                <td colspan="6" class="empty-state">
                  Belum ada data prestasi.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- PENANGANAN -->
      <div v-else-if="activeTab === 'penanganan'" class="report-card">
        <div class="card-header">
          <div>
            <h2>Penanganan Saya</h2>
            <p>Riwayat proses penanganan Anda.</p>
          </div>

          <div class="export-actions">
            <button
              class="btn-export excel"
              :disabled="exporting"
              @click="exportReport('interventions', 'excel')"
            >
              {{ exporting ? "Export..." : "Export Excel" }}
            </button>

            <button
              class="btn-export pdf"
              :disabled="exporting"
              @click="exportReport('interventions', 'pdf')"
            >
              {{ exporting ? "Export..." : "Export PDF" }}
            </button>
          </div>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>No</th>
                <th>Tahap</th>
                <th>Poin Saat Penanganan</th>
                <th>Status</th>
                <th>Tanggal Mulai</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="(item, index) in interventions" :key="item.id">
                <td>{{ rowNumber(index) }}</td>
                <td>{{ formatStage(item.stage) }}</td>
                <td>{{ item.points }}</td>

                <td>
                  <span class="status-badge">
                    {{ formatStatus(item.status) }}
                  </span>
                </td>

                <td>{{ item.date }}</td>
              </tr>

              <tr v-if="interventions.length === 0">
                <td colspan="5" class="empty-state">
                  Belum ada data penanganan.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- PAGINATION -->
      <div v-if="!loading && pagination.lastPage > 1" class="report-pagination">
        <span>
          Halaman {{ pagination.currentPage }} dari
          {{ pagination.lastPage }}
        </span>

        <div class="pagination-actions">
          <button
            class="btn-reset"
            :disabled="pagination.currentPage <= 1"
            @click="changePage(pagination.currentPage - 1)"
          >
            Sebelumnya
          </button>

          <button
            class="btn-reset"
            :disabled="pagination.currentPage >= pagination.lastPage"
            @click="changePage(pagination.currentPage + 1)"
          >
            Selanjutnya
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, ref } from "vue";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api.js";

const activeTab = ref("pelanggaran");

const loading = ref(false);
const exporting = ref(false);
const errorMessage = ref("");

const perPage = 15;

const violations = ref([]);
const achievements = ref([]);
const interventions = ref([]);

const pagination = ref({
  currentPage: 1,
  lastPage: 1,
  total: 0,
});

const getResponseData = (response) => {
  return response?.data?.data ?? response?.data ?? {};
};

const formatDate = (date) => {
  if (!date) return "-";

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) {
    return date;
  }

  return parsedDate.toLocaleDateString("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  });
};

const formatStatus = (status) => {
  if (!status) return "-";

  return String(status)
    .replaceAll("_", " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
};

const formatStage = (stage) => {
  if (!stage) return "-";

  const stages = {
    wali_kelas: "Wali Kelas",
    bk: "BK",
    kesiswaan: "Kesiswaan",
    kepala_sekolah: "Kepala Sekolah",
  };

  return stages[stage] ?? formatStatus(stage);
};

const normalizeViolation = (item) => ({
  id: item.id,
  violation: item.category?.nama_pelanggaran ?? "-",
  points: Number(item.poin_tercatat ?? 0),
  date: formatDate(item.tanggal_kejadian),
  status: item.status ?? "-",
});

const normalizeAchievement = (item) => ({
  id: item.id,
  achievement: item.category?.nama_prestasi ?? "-",
  level: item.category?.tingkat ?? "-",
  points: Number(item.poin_tercatat ?? 0),
  date: formatDate(item.tanggal_prestasi),
  status: item.status ?? "-",
});

const normalizeIntervention = (item) => ({
  id: item.id,
  stage: item.tahap ?? item.threshold?.tahap ?? "-",
  points: Number(item.poin_saat_penanganan ?? 0),
  status: item.status ?? "-",
  date: formatDate(item.tanggal_mulai),
});

const rowNumber = (index) => {
  return (pagination.value.currentPage - 1) * perPage + index + 1;
};

const loadReport = async () => {
  loading.value = true;
  errorMessage.value = "";

  try {
    let endpoint = "";
    let target = null;
    let normalizer = null;

    if (activeTab.value === "pelanggaran") {
      endpoint = "/student/violations";
      target = violations;
      normalizer = normalizeViolation;
    } else if (activeTab.value === "prestasi") {
      endpoint = "/student/achievements";
      target = achievements;
      normalizer = normalizeAchievement;
    } else {
      endpoint = "/student/interventions";
      target = interventions;
      normalizer = normalizeIntervention;
    }

    const response = await api.get(endpoint, {
      params: {
        page: pagination.value.currentPage,
        per_page: perPage,
      },
    });

    const result = getResponseData(response);

    const records = Array.isArray(result) ? result : (result?.data ?? []);

    target.value = records.map(normalizer);

    pagination.value = {
      currentPage: Number(result?.current_page ?? 1),
      lastPage: Number(result?.last_page ?? 1),
      total: Number(result?.total ?? records.length),
    };
  } catch (error) {
    console.error("Gagal memuat laporan:", error);

    errorMessage.value =
      error?.response?.data?.message ??
      "Gagal memuat data laporan. Silakan coba lagi.";
  } finally {
    loading.value = false;
  }
};

const changeTab = async (tab) => {
  if (activeTab.value === tab) return;

  activeTab.value = tab;

  pagination.value.currentPage = 1;
  pagination.value.lastPage = 1;
  pagination.value.total = 0;

  await loadReport();
};

const changePage = async (page) => {
  if (page < 1 || page > pagination.value.lastPage || loading.value) {
    return;
  }

  pagination.value.currentPage = page;

  await loadReport();
};

const getExportEndpoint = (type, format) => {
  return `/student/reports/${type}/${format}`;
};

const getExportFilename = (type, format) => {
  const names = {
    violations: "laporan-pelanggaran-saya",
    achievements: "laporan-prestasi-saya",
    interventions: "laporan-intervention-saya",
  };

  return `${names[type]}.${format === "excel" ? "xlsx" : "pdf"}`;
};

const exportReport = async (type, format) => {
  exporting.value = true;
  errorMessage.value = "";

  try {
    const response = await api.get(getExportEndpoint(type, format), {
      responseType: "blob",
    });

    const blob = new Blob([response.data], {
      type:
        format === "excel"
          ? "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
          : "application/pdf",
    });

    const url = window.URL.createObjectURL(blob);

    const link = document.createElement("a");

    link.href = url;
    link.download = getExportFilename(type, format);

    document.body.appendChild(link);
    link.click();
    link.remove();

    window.URL.revokeObjectURL(url);
  } catch (error) {
    console.error("Gagal export laporan:", error);

    errorMessage.value = "Gagal mengexport laporan. Silakan coba lagi.";
  } finally {
    exporting.value = false;
  }
};

onMounted(() => {
  loadReport();
});
</script>

<style scoped>
.report-page {
  width: 100%;
}

.page-header {
  margin-bottom: 24px;
}

.page-header h1 {
  margin: 0 0 6px;
  font-size: 28px;
  font-weight: 700;
}

.page-header p {
  margin: 0;
  color: #64748b;
}

.report-tabs {
  display: flex;
  gap: 8px;
  margin-bottom: 20px;
  padding: 6px;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  overflow-x: auto;
}

.report-tabs button {
  border: 0;
  background: transparent;
  padding: 11px 18px;
  border-radius: 8px;
  color: #64748b;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
  transition: 0.2s;
}

.report-tabs button:hover {
  background: #f1f5f9;
}

.report-tabs button.active {
  background: #2563eb;
  color: #fff;
}

.report-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  margin-bottom: 20px;
  overflow: hidden;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 20px;
  border-bottom: 1px solid #e2e8f0;
}

.card-header h2 {
  margin: 0 0 5px;
  font-size: 18px;
}

.card-header p {
  margin: 0;
  color: #64748b;
  font-size: 14px;
}

.export-actions {
  display: flex;
  gap: 8px;
}

.btn-export {
  border: 0;
  padding: 9px 14px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
}

.btn-export:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-export.excel {
  background: #dcfce7;
  color: #166534;
}

.btn-export.pdf {
  background: #fee2e2;
  color: #991b1b;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  min-width: 650px;
}

th,
td {
  padding: 14px 18px;
  text-align: left;
  border-bottom: 1px solid #e2e8f0;
  font-size: 14px;
}

th {
  background: #f8fafc;
  color: #475569;
  font-weight: 700;
  white-space: nowrap;
}

td {
  color: #334155;
}

tbody tr:hover {
  background: #f8fafc;
}

.point {
  font-weight: 700;
}

.point.negative {
  color: #dc2626;
}

.point.positive {
  color: #16a34a;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border-radius: 999px;
  background: #eff6ff;
  color: #2563eb;
  font-size: 12px;
  font-weight: 600;
}

.empty-state {
  text-align: center;
  padding: 35px;
  color: #94a3b8;
}

.report-pagination {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 16px 20px;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  color: #64748b;
  font-size: 13px;
}

.pagination-actions {
  display: flex;
  gap: 8px;
}

.btn-reset {
  border: 1px solid #cbd5e1;
  background: #fff;
  color: #475569;
  padding: 9px 15px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
}

.btn-reset:hover:not(:disabled) {
  background: #f8fafc;
}

.btn-reset:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.loading-state {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 40px;
  text-align: center;
  color: #64748b;
  margin-bottom: 20px;
}

.error-alert {
  margin-bottom: 20px;
  padding: 13px 16px;
  border: 1px solid #fecaca;
  border-radius: 10px;
  background: #fef2f2;
  color: #b91c1c;
  font-size: 14px;
}

@media (max-width: 700px) {
  .card-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .export-actions {
    width: 100%;
  }

  .btn-export {
    flex: 1;
  }

  .report-tabs {
    margin-bottom: 16px;
  }

  .report-pagination {
    align-items: flex-start;
    flex-direction: column;
    padding: 15px;
  }

  .pagination-actions {
    width: 100%;
  }

  .pagination-actions button {
    flex: 1;
  }
}
</style>
