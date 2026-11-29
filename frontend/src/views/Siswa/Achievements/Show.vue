<template>
  <AppLayout>
    <div class="page-header">
      <div>
        <div class="breadcrumb">
          <RouterLink to="/siswa/prestasi">Prestasi Saya</RouterLink>
          <span>/</span>
          <span>Detail</span>
        </div>

        <h1>Detail Prestasi</h1>
        <p>Informasi lengkap mengenai prestasi yang telah dicatat.</p>
      </div>

      <RouterLink to="/siswa/prestasi" class="btn btn-secondary">
        Kembali
      </RouterLink>
    </div>

    <div v-if="loading" class="card empty-state">
      <p>Memuat detail prestasi...</p>
    </div>

    <div v-else-if="error" class="card empty-state">
      <CircleAlert :size="40" />
      <h2>Gagal memuat data</h2>
      <p>{{ error }}</p>

      <RouterLink to="/siswa/prestasi" class="btn btn-primary">
        Kembali ke Prestasi
      </RouterLink>
    </div>

    <div v-else-if="achievement" class="detail-grid">
      <!-- Informasi Prestasi -->
      <section class="card">
        <div class="card-header">
          <div class="title-wrapper">
            <div class="achievement-icon">
              <Trophy :size="22" />
            </div>

            <div>
              <h2>{{ achievement.name }}</h2>
              <p>{{ achievement.description }}</p>
            </div>
          </div>

          <span class="status-badge" :class="achievement.statusClass">
            {{ achievement.statusLabel }}
          </span>
        </div>

        <div class="info-list">
          <div class="info-item">
            <span class="info-label">Nama Prestasi</span>
            <strong>{{ achievement.name }}</strong>
          </div>

          <div class="info-item">
            <span class="info-label">Tingkat Prestasi</span>
            <span class="level-badge">
              {{ achievement.levelLabel }}
            </span>
          </div>

          <div class="info-item">
            <span class="info-label">Tanggal Prestasi</span>
            <strong>{{ achievement.date }}</strong>
          </div>

          <div class="info-item">
            <span class="info-label">Poin Prestasi</span>
            <strong class="point-value">
              +{{ achievement.points }} Poin
            </strong>
          </div>

          <div class="info-item">
            <span class="info-label">Dicatat Oleh</span>
            <strong>{{ achievement.staffName }}</strong>
          </div>

          <div class="info-item">
            <span class="info-label">Keterangan</span>
            <p>{{ achievement.description }}</p>
          </div>
        </div>
      </section>

      <!-- Ringkasan -->
      <section class="card">
        <div class="card-header">
          <div>
            <h2>Ringkasan Prestasi</h2>
            <p>Informasi singkat pencatatan prestasi.</p>
          </div>
        </div>

        <div class="summary-box">
          <div class="summary-icon">
            <Award :size="24" />
          </div>

          <div>
            <span>Tingkat</span>
            <strong>{{ achievement.levelLabel }}</strong>
          </div>
        </div>

        <div class="summary-box">
          <div class="summary-icon">
            <Star :size="24" />
          </div>

          <div>
            <span>Poin Diperoleh</span>
            <strong>+{{ achievement.points }} Poin</strong>
          </div>
        </div>

        <div class="summary-box">
          <div class="summary-icon">
            <CalendarDays :size="24" />
          </div>

          <div>
            <span>Tanggal</span>
            <strong>{{ achievement.date }}</strong>
          </div>
        </div>

        <div class="notice">
          <CircleCheck :size="18" />

          <p>Informasi prestasi ini diambil langsung dari sistem sekolah.</p>
        </div>
      </section>
    </div>

    <div v-else class="card empty-state">
      <CircleAlert :size="40" />
      <h2>Data tidak ditemukan</h2>
      <p>Prestasi yang Anda cari tidak tersedia.</p>

      <RouterLink to="/siswa/prestasi" class="btn btn-primary">
        Kembali ke Prestasi
      </RouterLink>
    </div>
  </AppLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRoute } from "vue-router";
import {
  Trophy,
  Award,
  Star,
  CalendarDays,
  CircleCheck,
  CircleAlert,
} from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const route = useRoute();

const achievement = ref(null);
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

const formatLabel = (value) => {
  if (!value) return "-";

  return String(value)
    .replace(/_/g, " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
};

const fetchAchievement = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get(`/student/achievements/${route.params.id}`);

    const data = response?.data?.data;

    if (!data) {
      achievement.value = null;
      return;
    }

    const category = data.category;
    const staffUser = data.staff?.user;
    const status = data.status || "";

    achievement.value = {
      id: data.id,

      name:
        category?.nama_prestasi ||
        category?.namaPrestasi ||
        category?.nama_kategori ||
        category?.nama ||
        category?.name ||
        "Prestasi",

      description: data.keterangan || "-",

      category: category?.nama || category?.name || "-",

      levelLabel: formatLabel(
        category?.tingkat || category?.level || category?.tingkat_prestasi,
      ),

      date: formatDate(data.tanggal_prestasi),

      points: Number(data.poin_tercatat ?? 0),

      statusLabel: formatLabel(status),

      statusClass: status.toLowerCase(),

      staffName: staffUser?.name || "-",
    };
  } catch (err) {
    console.error("Gagal mengambil detail prestasi:", err);

    if (err.response?.status === 404) {
      error.value = "Prestasi tidak ditemukan.";
    } else if (err.response?.status === 403) {
      error.value = "Anda tidak memiliki akses ke prestasi ini.";
    } else {
      error.value =
        err.response?.data?.message ||
        "Terjadi kesalahan saat mengambil detail prestasi.";
    }
  } finally {
    loading.value = false;
  }
};

onMounted(fetchAchievement);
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

.title-wrapper {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.achievement-icon {
  width: 46px;
  height: 46px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 12px;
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
  line-height: 1.5;
}

.info-list {
  display: flex;
  flex-direction: column;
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
  padding-bottom: 0;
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

.point-value {
  color: #15803d !important;
  font-size: 17px !important;
}

.level-badge,
.status-badge {
  display: inline-flex;
  align-items: center;
  width: fit-content;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
}

.level-badge {
  color: #1d4ed8;
  background: #dbeafe;
}

.status-badge {
  color: #15803d;
  background: #dcfce7;
  white-space: nowrap;
}

.status-badge.dibatalkan,
.status-badge.nonaktif {
  color: #b91c1c;
  background: #fee2e2;
}

.summary-box {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 16px 0;
  border-bottom: 1px solid #f1f5f9;
}

.summary-box:last-of-type {
  border-bottom: 0;
}

.summary-icon {
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 10px;
}

.summary-box span {
  display: block;
  margin-bottom: 4px;
  color: #64748b;
  font-size: 12px;
}

.summary-box strong {
  color: #0f172a;
  font-size: 14px;
}

.notice {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-top: 20px;
  padding: 14px;
  color: #166534;
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 10px;
}

.notice svg {
  flex-shrink: 0;
  margin-top: 1px;
}

.notice p {
  margin: 0;
  font-size: 12px;
  line-height: 1.6;
}

.empty-state {
  min-height: 300px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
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
