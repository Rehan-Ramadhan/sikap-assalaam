<script setup>
import { computed, onMounted, ref } from "vue";
import {
  ArrowRight,
  ClipboardList,
  TriangleAlert,
  Trophy,
  UserRoundCheck,
} from "lucide-vue-next";

import { RouterLink } from "vue-router";
import AppLayout from "../../layouts/AppLayout.vue";
import { getUser } from "../../utils/auth";
import api from "../../utils/api";

const user = getUser();

const loading = ref(true);
const error = ref("");

const dashboard = ref({
  student: null,
  summary: {
    violation_points: 0,
    achievement_points: 0,
    total_violations: 0,
    total_achievements: 0,
    active_interventions: 0,
  },
  recent_violations: [],
  recent_achievements: [],
  interventions: [],
});

const studentName = computed(() => {
  const student = dashboard.value.student;

  return (
    student?.nama ||
    student?.user?.name ||
    user?.student?.nama ||
    user?.name ||
    user?.username ||
    "Siswa"
  );
});

const summary = computed(() => ({
  totalViolationPoints: dashboard.value.summary.violation_points ?? 0,
  totalViolations: dashboard.value.summary.total_violations ?? 0,
  totalAchievements: dashboard.value.summary.total_achievements ?? 0,
  activeInterventions: dashboard.value.summary.active_interventions ?? 0,
}));

const formatDate = (date) => {
  if (!date) return "-";

  const dateOnly = String(date).split("T")[0];
  const [year, month, day] = dateOnly.split("-");

  if (!year || !month || !day) return date;

  const months = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
  ];

  return `${Number(day)} ${months[Number(month) - 1]} ${year}`;
};

const recentViolations = computed(() =>
  dashboard.value.recent_violations.map((item) => ({
    id: item.id,
    category:
      item.category?.nama ||
      item.category?.nama_kategori ||
      item.category?.nama_pelanggaran ||
      "Pelanggaran",
    date: formatDate(item.tanggal_kejadian),
    description: item.keterangan || item.deskripsi || "Tidak ada keterangan.",
    points: item.poin_tercatat ?? 0,
  })),
);

const recentAchievements = computed(() =>
  dashboard.value.recent_achievements.map((item) => ({
    id: item.id,
    category:
      item.category?.nama ||
      item.category?.nama_kategori ||
      item.category?.nama_prestasi ||
      "Prestasi",
    date: formatDate(item.tanggal_prestasi),
    description:
      item.keterangan || item.deskripsi || "Prestasi berhasil dicatat.",
    points: item.poin_tercatat ?? 0,
  })),
);

const activeIntervention = computed(() => {
  const intervention = dashboard.value.interventions.find((item) =>
    ["menunggu", "diproses"].includes(item.status),
  );

  if (!intervention) return null;

  const statusLabels = {
    menunggu: "Menunggu Diproses",
    diproses: "Sedang Diproses",
  };

  return {
    stage:
      intervention.threshold?.nama_tahap ||
      intervention.threshold?.nama ||
      intervention.threshold?.tahap ||
      "Penanganan",
    description:
      intervention.keterangan ||
      intervention.deskripsi ||
      "Kamu sedang menjalani proses penanganan oleh pihak sekolah.",
    status: intervention.status,
    statusLabel: statusLabels[intervention.status] || intervention.status,
    startDate: formatDate(
      intervention.tanggal_mulai || intervention.created_at,
    ),
  };
});

const fetchDashboard = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get("/student/dashboard");

    dashboard.value = response.data.data;
  } catch (err) {
    console.error("Gagal mengambil data dashboard:", err);

    error.value =
      err.response?.data?.message ||
      "Data dashboard gagal dimuat. Silakan coba lagi.";
  } finally {
    loading.value = false;
  }
};

onMounted(fetchDashboard);
</script>

<template>
  <AppLayout>
    <div class="student-dashboard">
      <!-- Header -->
      <section class="dashboard-header">
        <div>
          <span class="eyebrow">Dashboard Siswa</span>

          <h1>Selamat datang, {{ studentName }} 👋</h1>

          <p>
            Pantau pelanggaran, prestasi, dan penanganan kamu melalui SIKAP
            Assalaam.
          </p>
        </div>
      </section>

      <!-- Loading -->
      <div v-if="loading" class="empty-state">
        <p>Memuat data dashboard...</p>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="empty-state">
        <p>{{ error }}</p>
        <button type="button" @click="fetchDashboard">Coba Lagi</button>
      </div>

      <template v-else>
        <!-- Summary Cards -->
        <section class="summary-grid">
          <div class="summary-card">
            <div class="summary-icon violation">
              <TriangleAlert :size="22" />
            </div>

            <div class="summary-content">
              <span>Total Poin Pelanggaran</span>
              <strong>{{ summary.totalViolationPoints }}</strong>
              <small>poin</small>
            </div>
          </div>

          <div class="summary-card">
            <div class="summary-icon danger">
              <ClipboardList :size="22" />
            </div>

            <div class="summary-content">
              <span>Total Pelanggaran</span>
              <strong>{{ summary.totalViolations }}</strong>
              <small>pelanggaran</small>
            </div>
          </div>

          <div class="summary-card">
            <div class="summary-icon achievement">
              <Trophy :size="22" />
            </div>

            <div class="summary-content">
              <span>Total Prestasi</span>
              <strong>{{ summary.totalAchievements }}</strong>
              <small>prestasi</small>
            </div>
          </div>

          <div class="summary-card">
            <div class="summary-icon intervention">
              <UserRoundCheck :size="22" />
            </div>

            <div class="summary-content">
              <span>Penanganan Aktif</span>
              <strong>{{ summary.activeInterventions }}</strong>
              <small>proses</small>
            </div>
          </div>
        </section>

        <!-- Main Grid -->
        <section class="dashboard-grid">
          <!-- Recent Violations -->
          <div class="dashboard-card">
            <div class="card-header">
              <div>
                <h2>Pelanggaran Terbaru</h2>
                <p>Riwayat pelanggaran terbaru kamu.</p>
              </div>

              <RouterLink to="/siswa/pelanggaran" class="view-all">
                Lihat Semua
                <ArrowRight :size="16" />
              </RouterLink>
            </div>

            <div v-if="recentViolations.length" class="activity-list">
              <div
                v-for="violation in recentViolations"
                :key="violation.id"
                class="activity-item"
              >
                <div class="activity-icon violation">
                  <TriangleAlert :size="18" />
                </div>

                <div class="activity-content">
                  <strong>{{ violation.category }}</strong>

                  <span>{{ violation.date }}</span>

                  <small>{{ violation.description }}</small>
                </div>

                <div class="activity-point">-{{ violation.points }}</div>
              </div>
            </div>

            <div v-else class="empty-state">
              <TriangleAlert :size="28" />
              <p>Belum ada data pelanggaran.</p>
            </div>
          </div>

          <!-- Recent Achievements -->
          <div class="dashboard-card">
            <div class="card-header">
              <div>
                <h2>Prestasi Terbaru</h2>
                <p>Riwayat prestasi terbaru kamu.</p>
              </div>

              <RouterLink to="/siswa/prestasi" class="view-all">
                Lihat Semua
                <ArrowRight :size="16" />
              </RouterLink>
            </div>

            <div v-if="recentAchievements.length" class="activity-list">
              <div
                v-for="achievement in recentAchievements"
                :key="achievement.id"
                class="activity-item"
              >
                <div class="activity-icon achievement">
                  <Trophy :size="18" />
                </div>

                <div class="activity-content">
                  <strong>{{ achievement.category }}</strong>

                  <span>{{ achievement.date }}</span>

                  <small>{{ achievement.description }}</small>
                </div>

                <div class="activity-point achievement-point">
                  +{{ achievement.points }}
                </div>
              </div>
            </div>

            <div v-else class="empty-state">
              <Trophy :size="28" />
              <p>Belum ada data prestasi.</p>
            </div>
          </div>
        </section>

        <!-- Intervention -->
        <section class="dashboard-card intervention-card">
          <div class="card-header">
            <div>
              <h2>Status Penanganan</h2>
              <p>Pantau proses penanganan yang sedang berjalan.</p>
            </div>

            <RouterLink to="/siswa/intervensi" class="view-all">
              Lihat Detail
              <ArrowRight :size="16" />
            </RouterLink>
          </div>

          <div v-if="activeIntervention" class="intervention-content">
            <div class="intervention-info">
              <span class="label">Tahap Penanganan</span>

              <strong>{{ activeIntervention.stage }}</strong>

              <p>{{ activeIntervention.description }}</p>
            </div>

            <div class="intervention-status">
              <span class="status-badge" :class="activeIntervention.status">
                {{ activeIntervention.statusLabel }}
              </span>

              <span class="intervention-date">
                Mulai {{ activeIntervention.startDate }}
              </span>
            </div>
          </div>

          <div v-else class="empty-state">
            <UserRoundCheck :size="28" />
            <p>Tidak ada penanganan yang sedang berjalan.</p>
          </div>
        </section>
      </template>
    </div>
  </AppLayout>
</template>

<style scoped>
.student-dashboard {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.eyebrow {
  display: inline-block;
  margin-bottom: 8px;
  color: #2563eb;
  font-size: 13px;
  font-weight: 700;
}

.dashboard-header h1 {
  margin: 0;
  color: #111827;
  font-size: 28px;
  line-height: 1.3;
}

.dashboard-header p {
  margin: 8px 0 0;
  color: #6b7280;
  font-size: 14px;
  line-height: 1.6;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 20px;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.summary-icon {
  width: 46px;
  height: 46px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
}

.summary-icon.violation {
  color: #dc2626;
  background: #fef2f2;
}

.summary-icon.danger {
  color: #ea580c;
  background: #fff7ed;
}

.summary-icon.achievement {
  color: #2563eb;
  background: #eff6ff;
}

.summary-icon.intervention {
  color: #7c3aed;
  background: #f5f3ff;
}

.summary-content {
  min-width: 0;
}

.summary-content span {
  display: block;
  margin-bottom: 5px;
  color: #6b7280;
  font-size: 12px;
}

.summary-content strong {
  color: #111827;
  font-size: 24px;
  line-height: 1;
}

.summary-content small {
  margin-left: 5px;
  color: #9ca3af;
  font-size: 11px;
}

.dashboard-grid {
  display: grid;
  grid-template-columns: 1.3fr 1fr;
  gap: 20px;
}

.dashboard-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding: 20px;
  border-bottom: 1px solid #f1f5f9;
}

.card-header h2 {
  margin: 0;
  color: #111827;
  font-size: 16px;
}

.card-header p {
  margin: 5px 0 0;
  color: #9ca3af;
  font-size: 12px;
}

.view-all {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  flex-shrink: 0;
  color: #2563eb;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
}

.view-all:hover {
  color: #1d4ed8;
}

.activity-list,
.notification-list {
  display: flex;
  flex-direction: column;
}

.activity-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px 20px;
  border-bottom: 1px solid #f1f5f9;
}

.activity-item:last-child,
.notification-item:last-child {
  border-bottom: 0;
}

.activity-icon {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
}

.activity-icon.violation {
  color: #dc2626;
  background: #fef2f2;
}

.activity-content {
  min-width: 0;
  flex: 1;
}

.activity-content strong {
  display: block;
  color: #111827;
  font-size: 13px;
}

.activity-content span {
  display: block;
  margin-top: 3px;
  color: #9ca3af;
  font-size: 11px;
}

.activity-content small {
  display: block;
  margin-top: 5px;
  color: #6b7280;
  font-size: 11px;
  line-height: 1.5;
}

.activity-point {
  flex-shrink: 0;
  color: #dc2626;
  font-size: 13px;
  font-weight: 700;
}

.notification-item {
  display: flex;
  gap: 12px;
  padding: 16px 20px;
  border-bottom: 1px solid #f1f5f9;
}

.notification-item.unread {
  background: #f8fbff;
}

.notification-icon {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 10px;
}

.notification-content {
  min-width: 0;
}

.notification-content strong {
  display: block;
  color: #111827;
  font-size: 13px;
}

.notification-content p {
  margin: 4px 0;
  color: #6b7280;
  font-size: 11px;
  line-height: 1.5;
}

.notification-content span {
  color: #9ca3af;
  font-size: 10px;
}

.intervention-card {
  margin-bottom: 4px;
}

.intervention-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding: 20px;
}

.intervention-info {
  min-width: 0;
}

.intervention-info .label {
  display: block;
  margin-bottom: 5px;
  color: #9ca3af;
  font-size: 11px;
}

.intervention-info strong {
  color: #111827;
  font-size: 18px;
}

.intervention-info p {
  max-width: 700px;
  margin: 6px 0 0;
  color: #6b7280;
  font-size: 12px;
  line-height: 1.5;
}

.intervention-status {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
  flex-shrink: 0;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 6px 10px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
}

.status-badge.diproses {
  color: #1d4ed8;
  background: #dbeafe;
}

.intervention-date {
  color: #9ca3af;
  font-size: 10px;
}

.empty-state {
  min-height: 150px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  color: #9ca3af;
}

.empty-state p {
  margin: 0;
  font-size: 12px;
}

@media (max-width: 1100px) {
  .summary-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .dashboard-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }

  .dashboard-header h1 {
    font-size: 22px;
  }

  .card-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .intervention-content {
    align-items: flex-start;
    flex-direction: column;
  }

  .intervention-status {
    align-items: flex-start;
  }
}
</style>
