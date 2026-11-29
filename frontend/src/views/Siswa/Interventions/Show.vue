<template>
  <AppLayout>
    <div class="page-header">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/siswa/intervensi"> Penanganan Saya </RouterLink>
          <span>/</span>
          <span>Detail</span>
        </div>

        <h1>Detail Penanganan</h1>
        <p>Informasi lengkap mengenai proses penanganan Anda.</p>
      </div>

      <RouterLink to="/siswa/intervensi" class="btn btn-secondary">
        Kembali
      </RouterLink>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="card state-message">
      <p>Memuat data penanganan...</p>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="card empty-state">
      <CircleAlert :size="40" />

      <h2>Gagal Memuat Data</h2>

      <p>{{ error }}</p>

      <button class="btn btn-primary" @click="fetchIntervention">
        Coba Lagi
      </button>
    </div>

    <!-- Detail Penanganan -->
    <div v-else-if="intervention" class="detail-grid">
      <!-- Informasi Penanganan -->
      <section class="card">
        <div class="card-header">
          <div>
            <h2>Informasi Penanganan</h2>
            <p>Data proses penanganan yang tercatat pada sistem.</p>
          </div>

          <span class="status-badge" :class="`status-${intervention.status}`">
            {{ intervention.statusLabel }}
          </span>
        </div>

        <div class="info-list">
          <div class="info-item">
            <span class="info-label">Tahap Penanganan</span>

            <div class="stage-value">
              <div class="stage-icon">
                <ShieldCheck :size="18" />
              </div>

              <strong>{{ intervention.stageLabel }}</strong>
            </div>
          </div>

          <div class="info-item">
            <span class="info-label">Poin Saat Penanganan</span>

            <strong class="point-value">
              {{ intervention.points }} Poin
            </strong>
          </div>

          <div class="info-item">
            <span class="info-label">Tanggal Mulai</span>

            <strong>{{ intervention.startDate }}</strong>
          </div>

          <div class="info-item">
            <span class="info-label">Tanggal Selesai</span>

            <strong>
              {{ intervention.endDate || "Belum selesai" }}
            </strong>
          </div>

          <div class="info-item">
            <span class="info-label">Catatan</span>

            <p>{{ intervention.note || "Tidak ada catatan." }}</p>
          </div>
        </div>
      </section>

      <!-- Timeline -->
      <section class="card">
        <div class="card-header">
          <div>
            <h2>Riwayat Penanganan</h2>
            <p>Riwayat perubahan status penanganan.</p>
          </div>
        </div>

        <div v-if="intervention.logs.length" class="timeline">
          <div
            v-for="(log, index) in intervention.logs"
            :key="log.id"
            class="timeline-item"
          >
            <div class="timeline-marker">
              <CircleCheck v-if="log.status === 'selesai'" :size="16" />

              <Clock3 v-else-if="log.status === 'diproses'" :size="16" />

              <CircleAlert v-else :size="16" />
            </div>

            <div class="timeline-content">
              <div class="timeline-top">
                <strong>{{ log.statusLabel }}</strong>
                <span>{{ log.date }}</span>
              </div>

              <p>{{ log.note || "Tidak ada catatan." }}</p>

              <small> Ditangani oleh {{ log.staff }} </small>
            </div>

            <div
              v-if="index < intervention.logs.length - 1"
              class="timeline-line"
            ></div>
          </div>
        </div>

        <div v-else class="timeline-empty">
          <p>Belum ada riwayat penanganan.</p>
        </div>
      </section>
    </div>

    <!-- Data Tidak Ditemukan -->
    <div v-else class="card empty-state">
      <CircleAlert :size="40" />

      <h2>Data Tidak Ditemukan</h2>

      <p>Penanganan yang Anda cari tidak tersedia.</p>

      <RouterLink to="/siswa/intervensi" class="btn btn-primary">
        Kembali ke Penanganan
      </RouterLink>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRoute } from "vue-router";
import { ShieldCheck, CircleCheck, Clock3, CircleAlert } from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const route = useRoute();

const intervention = ref(null);
const loading = ref(true);
const error = ref("");

const formatDate = (date) => {
  if (!date) return "-";

  const dateString = String(date);
  let parsedDate;

  // Menghindari pergeseran tanggal untuk format YYYY-MM-DD.
  const dateOnly = dateString.match(/^(\d{4})-(\d{2})-(\d{2})$/);

  if (dateOnly) {
    parsedDate = new Date(
      Number(dateOnly[1]),
      Number(dateOnly[2]) - 1,
      Number(dateOnly[3]),
    );
  } else {
    parsedDate = new Date(dateString);
  }

  if (Number.isNaN(parsedDate.getTime())) return "-";

  return new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(parsedDate);
};

const formatStage = (stage) => {
  const stages = {
    wali_kelas: "Wali Kelas",
    bk: "Bimbingan Konseling (BK)",
    kesiswaan: "Kesiswaan",
  };

  if (!stage) return "-";

  return (
    stages[stage] ||
    String(stage)
      .replace(/_/g, " ")
      .replace(/\b\w/g, (char) => char.toUpperCase())
  );
};

const formatStatus = (status) => {
  const statuses = {
    menunggu: "Menunggu",
    diproses: "Diproses",
    selesai: "Selesai",
  };

  return statuses[status] || status || "-";
};

const mapLog = (log) => ({
  id: log.id,
  status: log.status,
  statusLabel: formatStatus(log.status),
  date: formatDate(log.created_at),
  note: log.catatan ?? "",
  staff: log.staff?.user?.name ?? log.staff?.nama ?? "-",
});

const fetchIntervention = async () => {
  loading.value = true;
  error.value = "";
  intervention.value = null;

  try {
    const response = await api.get(`/student/interventions/${route.params.id}`);

    const item = response.data?.data;

    if (!response.data?.success || !item) {
      intervention.value = null;
      return;
    }

    const logs = Array.isArray(item.logs) ? item.logs : [];

    intervention.value = {
      id: item.id,
      stage: item.tahap ?? item.threshold?.tahap ?? "-",
      stageLabel: formatStage(item.tahap ?? item.threshold?.tahap),
      points: Number(item.poin_saat_penanganan ?? 0),
      startDate: formatDate(item.tanggal_mulai),
      endDate: item.tanggal_selesai ? formatDate(item.tanggal_selesai) : null,
      status: item.status,
      statusLabel: formatStatus(item.status),
      note: item.catatan ?? "",
      logs: logs.map(mapLog).sort((a, b) => {
        const logA = logs.find((log) => log.id === a.id);
        const logB = logs.find((log) => log.id === b.id);

        return (
          new Date(logA?.created_at || 0) - new Date(logB?.created_at || 0)
        );
      }),
    };
  } catch (err) {
    console.error("Gagal mengambil detail penanganan:", err);

    if (err.response?.status === 404) {
      intervention.value = null;
    } else {
      error.value =
        err.response?.data?.message ||
        "Terjadi kesalahan saat mengambil data penanganan.";
    }
  } finally {
    loading.value = false;
  }
};

onMounted(fetchIntervention);
</script>

<style scoped>
.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px;
  margin-bottom: 24px;
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
  color: #94a3b8;
  font-size: 13px;
}

.breadcrumb a {
  color: #2563eb;
  text-decoration: none;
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

.detail-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(360px, 0.9fr);
  gap: 20px;
}

.card {
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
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

.info-list {
  padding: 0 24px 20px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 7px;
  padding: 18px 0;
  border-bottom: 1px solid #f1f5f9;
}

.info-item:last-child {
  border-bottom: 0;
}

.info-label {
  color: #64748b;
  font-size: 13px;
}

.info-item strong {
  color: #0f172a;
  font-size: 15px;
}

.info-item p {
  margin: 0;
  color: #475569;
  line-height: 1.6;
}

.stage-value {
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

.point-value {
  color: #dc2626 !important;
  font-size: 17px !important;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  width: fit-content;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 12px;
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

.timeline {
  position: relative;
  padding: 24px;
}

.timeline-item {
  position: relative;
  display: flex;
  gap: 14px;
  padding-bottom: 28px;
}

.timeline-item:last-child {
  padding-bottom: 0;
}

.timeline-marker {
  position: relative;
  z-index: 2;
  width: 34px;
  height: 34px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-radius: 50%;
}

.timeline-item:first-child .timeline-marker {
  color: #b45309;
  background: #fffbeb;
  border-color: #fde68a;
}

.timeline-item:last-child .timeline-marker {
  color: #15803d;
  background: #f0fdf4;
  border-color: #bbf7d0;
}

.timeline-content {
  min-width: 0;
  padding-top: 2px;
}

.timeline-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 7px;
}

.timeline-top strong {
  color: #0f172a;
  font-size: 14px;
}

.timeline-top span {
  color: #94a3b8;
  font-size: 11px;
  white-space: nowrap;
}

.timeline-content p {
  margin: 0 0 6px;
  color: #475569;
  font-size: 13px;
  line-height: 1.6;
}

.timeline-content small {
  color: #94a3b8;
  font-size: 11px;
}

.timeline-line {
  position: absolute;
  top: 34px;
  bottom: 0;
  left: 16px;
  width: 1px;
  background: #e2e8f0;
}

.timeline-empty {
  padding: 24px;
  color: #94a3b8;
  font-size: 13px;
  text-align: center;
}

.timeline-empty p {
  margin: 0;
}

.empty-state {
  min-height: 300px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 24px;
  color: #94a3b8;
  text-align: center;
}

.empty-state h2 {
  margin: 16px 0 6px;
  color: #0f172a;
}

.empty-state p {
  margin: 0 0 20px;
  color: #64748b;
}

.state-message {
  padding: 32px;
  color: #64748b;
  text-align: center;
}

.state-message p {
  margin: 0;
}

.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40px;
  padding: 0 16px;
  border-radius: 9px;
  font-size: 14px;
  font-weight: 600;
  text-decoration: none;
  transition: 0.2s ease;
  cursor: pointer;
}

.btn-secondary {
  color: #334155;
  background: #ffffff;
  border: 1px solid #cbd5e1;
}

.btn-secondary:hover {
  background: #f8fafc;
}

.btn-primary {
  color: #ffffff;
  background: #2563eb;
  border: 0;
}

.btn-primary:hover {
  background: #1d4ed8;
}

@media (max-width: 900px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .page-header {
    align-items: stretch;
    flex-direction: column;
  }

  .page-header h1 {
    font-size: 24px;
  }

  .card-header {
    flex-direction: column;
  }

  .info-list {
    padding-left: 18px;
    padding-right: 18px;
  }

  .timeline {
    padding: 20px 18px;
  }

  .timeline-top {
    align-items: flex-start;
    flex-direction: column;
    gap: 4px;
  }
}
</style>
