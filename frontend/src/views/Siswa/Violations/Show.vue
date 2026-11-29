<template>
  <AppLayout>
    <div class="page-header">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/siswa/pelanggaran"> Pelanggaran Saya </RouterLink>
          <span>/</span>
          <span>Detail</span>
        </div>

        <h1>Detail Pelanggaran</h1>
        <p>Informasi lengkap mengenai pelanggaran yang tercatat.</p>
      </div>

      <RouterLink to="/siswa/pelanggaran" class="btn btn-secondary">
        Kembali
      </RouterLink>
    </div>

    <div v-if="loading" class="card empty-state">
      <p>Memuat detail pelanggaran...</p>
    </div>

    <div v-else-if="error" class="card empty-state">
      <CircleAlert :size="40" />
      <h2>Gagal memuat data</h2>
      <p>{{ error }}</p>

      <button class="btn btn-primary" type="button" @click="fetchViolation">
        Coba Lagi
      </button>
    </div>

    <div v-else-if="violation" class="detail-grid">
      <!-- Informasi Pelanggaran -->
      <section class="card">
        <div class="card-header">
          <div>
            <h2>Informasi Pelanggaran</h2>
            <p>Data pelanggaran yang tercatat pada sistem.</p>
          </div>

          <span class="status-badge" :class="`status-${violation.status}`">
            {{ violation.statusLabel }}
          </span>
        </div>

        <div class="info-list">
          <div class="info-item">
            <span class="info-label">Jenis Pelanggaran</span>
            <strong>{{ violation.category }}</strong>
          </div>

          <div class="info-item">
            <span class="info-label">Tanggal Kejadian</span>
            <strong>{{ violation.date }}</strong>
          </div>

          <div class="info-item">
            <span class="info-label">Poin Pelanggaran</span>
            <strong class="point-value"> {{ violation.points }} Poin </strong>
          </div>

          <div class="info-item">
            <span class="info-label">Keterangan</span>
            <p>{{ violation.description }}</p>
          </div>
        </div>
      </section>

      <!-- Status Pelanggaran -->
      <section class="card">
        <div class="card-header">
          <div>
            <h2>Status Pelanggaran</h2>
            <p>Informasi status pencatatan pelanggaran.</p>
          </div>
        </div>

        <div class="handling-box">
          <div class="handling-icon" :class="`handling-${violation.status}`">
            <CircleCheck v-if="violation.status === 'aktif'" :size="22" />

            <CircleAlert v-else :size="22" />
          </div>

          <div>
            <strong>{{ violation.statusLabel }}</strong>

            <p v-if="violation.status === 'aktif'">
              Pelanggaran ini masih tercatat aktif pada sistem sekolah.
            </p>

            <p v-else>Pelanggaran ini telah dibatalkan oleh pihak sekolah.</p>
          </div>
        </div>

        <div class="info-list staff-info">
          <div class="info-item">
            <span class="info-label">Dicatat oleh</span>
            <strong>{{ violation.staff }}</strong>
          </div>
        </div>
      </section>
    </div>

    <div v-else class="card empty-state">
      <CircleAlert :size="40" />
      <h2>Data tidak ditemukan</h2>
      <p>Pelanggaran yang kamu cari tidak tersedia.</p>

      <RouterLink to="/siswa/pelanggaran" class="btn btn-primary">
        Kembali ke Pelanggaran
      </RouterLink>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute } from "vue-router";
import { CircleAlert, CircleCheck } from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const route = useRoute();

const violation = ref(null);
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

const fetchViolation = async () => {
  loading.value = true;
  error.value = "";
  violation.value = null;

  try {
    const response = await api.get(`/student/violations/${route.params.id}`);

    const item = response.data.data;

    if (!item) {
      violation.value = null;
      return;
    }

    violation.value = {
      id: item.id,
      category: item.category?.nama_pelanggaran ?? "-",
      description: item.keterangan || "-",
      date: formatDate(item.tanggal_kejadian),
      points: Number(item.poin_tercatat ?? 0),
      status: item.status,
      statusLabel:
        item.status === "aktif"
          ? "Aktif"
          : item.status === "dibatalkan"
            ? "Dibatalkan"
            : (item.status ?? "-"),
      staff: item.staff?.user?.name ?? "-",
    };
  } catch (err) {
    console.error("Gagal mengambil detail pelanggaran:", err);

    error.value =
      err.response?.data?.message || "Gagal mengambil detail pelanggaran.";
  } finally {
    loading.value = false;
  }
};

onMounted(fetchViolation);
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
  font-size: 13px;
  color: #94a3b8;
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
  grid-template-columns: minmax(0, 1.4fr) minmax(300px, 0.8fr);
  gap: 20px;
}

.card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  padding-bottom: 20px;
  border-bottom: 1px solid #e2e8f0;
}

.card-header h2 {
  margin: 0 0 5px;
  font-size: 18px;
  color: #0f172a;
}

.card-header p {
  margin: 0;
  font-size: 13px;
  color: #64748b;
}

.info-list {
  display: flex;
  flex-direction: column;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 18px 0;
  border-bottom: 1px solid #f1f5f9;
}

.info-item:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}

.info-label {
  font-size: 13px;
  color: #64748b;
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

.point-value {
  color: #dc2626 !important;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.status-aktif {
  color: #166534;
  background: #dcfce7;
}

.status-dibatalkan {
  color: #92400e;
  background: #fef3c7;
}

.handling-box {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  margin-top: 20px;
  padding: 18px;
  border-radius: 12px;
  background: #f8fafc;
}

.handling-icon {
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
}

.handling-aktif {
  color: #166534;
  background: #dcfce7;
}

.handling-dibatalkan {
  color: #92400e;
  background: #fef3c7;
}

.handling-box strong {
  display: block;
  margin-bottom: 5px;
  color: #0f172a;
}

.handling-box p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.staff-info {
  margin-top: 4px;
}

.empty-state {
  min-height: 300px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  color: #94a3b8;
}

.empty-state h2 {
  margin: 16px 0 6px;
  color: #0f172a;
}

.empty-state p {
  margin: 0 0 20px;
  color: #64748b;
}

.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40px;
  padding: 0 16px;
  border-radius: 9px;
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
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
  border: none;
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

  .card {
    padding: 18px;
  }

  .card-header {
    flex-direction: column;
  }
}
</style>
