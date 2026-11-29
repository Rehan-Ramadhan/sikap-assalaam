<template>
  <AppLayout>
    <div class="violations-page">
      <section class="page-header">
        <div>
          <span class="eyebrow">Pelanggaran</span>
          <h1>Pelanggaran Saya</h1>
          <p>
            Lihat riwayat pelanggaran dan poin yang tercatat pada akun kamu.
          </p>
        </div>
      </section>

      <section class="summary-grid">
        <div class="summary-card">
          <div class="summary-icon danger">
            <TriangleAlert :size="21" />
          </div>
          <div>
            <span>Total Pelanggaran</span>
            <strong>{{ summary.total }}</strong>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon point">
            <CircleAlert :size="21" />
          </div>
          <div>
            <span>Total Poin</span>
            <strong>{{ summary.points }}</strong>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon warning">
            <Clock3 :size="21" />
          </div>
          <div>
            <span>Dibatalkan</span>
            <strong>{{ summary.cancelled }}</strong>
          </div>
        </div>
      </section>

      <section class="table-card">
        <div class="table-header">
          <div>
            <h2>Riwayat Pelanggaran</h2>
            <p>Daftar pelanggaran yang tercatat pada akun kamu.</p>
          </div>

          <div class="filter-wrapper">
            <select id="status" v-model="selectedStatus">
              <option value="">Semua Status</option>
              <option value="aktif">Aktif</option>
              <option value="dibatalkan">Dibatalkan</option>
            </select>
          </div>
        </div>

        <div v-if="loading" class="empty-state">
          <strong>Memuat data pelanggaran...</strong>
        </div>

        <div v-else-if="error" class="empty-state">
          <strong>Gagal memuat data</strong>
          <p>{{ error }}</p>
          <button type="button" @click="fetchViolations">Coba Lagi</button>
        </div>

        <div v-else-if="filteredViolations.length" class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th class="col-no">No</th>
                <th>Pelanggaran</th>
                <th class="col-date">Tanggal</th>
                <th class="col-point">Poin</th>
                <th class="col-status">Status</th>
                <th class="col-action">Aksi</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(violation, index) in filteredViolations"
                :key="violation.id"
              >
                <td>{{ index + 1 }}</td>

                <td>
                  <div class="violation-name">
                    <strong>{{ violation.category }}</strong>
                    <span>{{ violation.description }}</span>
                  </div>
                </td>

                <td>{{ violation.date }}</td>

                <td>
                  <span class="point-badge">
                    {{ violation.points }}
                  </span>
                </td>

                <td>
                  <span
                    class="status-badge"
                    :class="`status-${violation.status}`"
                  >
                    {{ violation.status === "aktif" ? "Aktif" : "Dibatalkan" }}
                  </span>
                </td>

                <td>
                  <RouterLink
                    :to="`/siswa/pelanggaran/${violation.id}`"
                    class="action-button"
                    title="Lihat detail"
                  >
                    <Eye :size="16" />
                  </RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-else class="empty-state">
          <TriangleAlert :size="30" />
          <strong>Tidak ada pelanggaran</strong>
          <p>Tidak ditemukan data pelanggaran dengan filter tersebut.</p>
        </div>
      </section>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { TriangleAlert, CircleAlert, Clock3, Eye } from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const selectedStatus = ref("");
const violations = ref([]);

const loading = ref(true);
const error = ref("");

const formatDate = (date) => {
  if (!date) return "-";

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) return date;

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(parsedDate);
};

const fetchViolations = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get("/student/violations", {
      params: {
        per_page: 100,
      },
    });

    const result = response.data.data;

    violations.value = (result.data || []).map((item) => ({
      id: item.id,
      category: item.category?.nama_pelanggaran ?? "-",
      description: item.keterangan ?? "-",
      date: formatDate(item.tanggal_kejadian),
      points: Number(item.poin_tercatat ?? 0),
      status: item.status,
    }));
  } catch (err) {
    console.error("Gagal mengambil data pelanggaran:", err);

    error.value =
      err.response?.data?.message || "Gagal mengambil data pelanggaran.";

    violations.value = [];
  } finally {
    loading.value = false;
  }
};

const summary = computed(() => ({
  total: violations.value.length,

  points: violations.value
    .filter((item) => item.status === "aktif")
    .reduce((total, item) => total + item.points, 0),

  cancelled: violations.value.filter((item) => item.status === "dibatalkan")
    .length,
}));

const filteredViolations = computed(() => {
  if (!selectedStatus.value) {
    return violations.value;
  }

  return violations.value.filter(
    (item) => item.status === selectedStatus.value,
  );
});

onMounted(fetchViolations);
</script>

<style scoped>
.violations-page {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.page-header {
  display: flex;
  align-items: flex-start;
}

.eyebrow {
  display: inline-block;
  margin-bottom: 6px;
  color: #2563eb;
  font-size: 13px;
  font-weight: 700;
}

.page-header h1 {
  margin: 0;
  color: #111827;
  font-size: 26px;
  line-height: 1.3;
}

.page-header p {
  margin: 7px 0 0;
  color: #6b7280;
  font-size: 13px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 18px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.summary-icon {
  width: 44px;
  height: 44px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 11px;
}

.summary-icon.danger {
  color: #dc2626;
  background: #fef2f2;
}

.summary-icon.point {
  color: #2563eb;
  background: #eff6ff;
}

.summary-icon.warning {
  color: #d97706;
  background: #fffbeb;
}

.summary-card span {
  display: block;
  margin-bottom: 4px;
  color: #6b7280;
  font-size: 11px;
}

.summary-card strong {
  color: #111827;
  font-size: 22px;
}

.table-card {
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.table-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 20px;
  border-bottom: 1px solid #f1f5f9;
}

.table-header h2 {
  margin: 0;
  color: #111827;
  font-size: 15px;
}

.table-header p {
  margin: 5px 0 0;
  color: #9ca3af;
  font-size: 11px;
}

.filter-wrapper select {
  height: 36px;
  padding: 0 12px;
  color: #374151;
  background: #ffffff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  outline: none;
  font-size: 12px;
}

.filter-wrapper select:focus {
  border-color: #2563eb;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
}

th,
td {
  padding: 13px 16px;
  text-align: left;
  border-bottom: 1px solid #f1f5f9;
  font-size: 12px;
}

th {
  color: #6b7280;
  background: #f8fafc;
  font-size: 11px;
  font-weight: 700;
}

td {
  color: #4b5563;
}

tbody tr:last-child td {
  border-bottom: 0;
}

.col-no {
  width: 55px;
}

.col-date {
  width: 130px;
}

.col-point {
  width: 70px;
  text-align: center;
}

.col-status {
  width: 125px;
}

.col-action {
  width: 65px;
  text-align: center;
}

.violation-name {
  min-width: 0;
}

.violation-name strong {
  display: block;
  color: #111827;
  font-size: 12px;
}

.violation-name span {
  display: block;
  margin-top: 3px;
  color: #9ca3af;
  font-size: 10px;
  line-height: 1.4;
}

.point-badge {
  display: inline-flex;
  justify-content: center;
  min-width: 28px;
  padding: 5px 7px;
  color: #dc2626;
  background: #fef2f2;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
}

.status-badge {
  display: inline-flex;
  padding: 5px 8px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 700;
}

.status-badge.dibatalkan {
  color: #92400e;
  background: #fef3c7;
}

.status-badge.aktif {
  color: #166534;
  background: #dcfce7;
}

.action-button {
  width: 30px;
  height: 30px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 8px;
  text-decoration: none;
  transition: 0.2s ease;
}

.action-button:hover {
  color: #ffffff;
  background: #2563eb;
}

.empty-state {
  min-height: 230px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 7px;
  color: #9ca3af;
  padding: 20px;
  text-align: center;
}

.empty-state strong {
  color: #6b7280;
  font-size: 13px;
}

.empty-state p {
  margin: 0;
  font-size: 11px;
}

.empty-state button {
  margin-top: 8px;
  padding: 8px 14px;
  color: #ffffff;
  background: #2563eb;
  border: 0;
  border-radius: 8px;
  font-size: 12px;
  cursor: pointer;
}

.empty-state button:hover {
  background: #1d4ed8;
}

@media (max-width: 800px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .table-header {
    align-items: flex-start;
    flex-direction: column;
  }

  table {
    min-width: 720px;
  }
}
</style>
