<template>
  <AppLayout>
    <div class="page-header">
      <div>
        <h1>Prestasi Saya</h1>
        <p>Daftar prestasi yang telah tercatat pada sistem.</p>
      </div>
    </div>

    <!-- Summary -->
    <div class="summary-grid">
      <div class="summary-card">
        <div class="summary-icon blue">
          <Trophy :size="22" />
        </div>

        <div>
          <span>Total Prestasi</span>
          <strong>{{ summary.total }}</strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon green">
          <Award :size="22" />
        </div>

        <div>
          <span>Total Poin</span>
          <strong>{{ summary.points }}</strong>
        </div>
      </div>

      <div class="summary-card">
        <div class="summary-icon orange">
          <Medal :size="22" />
        </div>

        <div>
          <span>Prestasi Aktif</span>
          <strong>{{ summary.active }}</strong>
        </div>
      </div>
    </div>

    <!-- Filter -->
    <div class="filter-card">
      <div class="filter-group">
        <label for="level"> Tingkat Prestasi </label>

        <select id="level" v-model="selectedLevel">
          <option value="">Semua Tingkat</option>
          <option value="sekolah">Sekolah</option>
          <option value="kecamatan">Kecamatan</option>
          <option value="kabupaten">Kabupaten</option>
          <option value="provinsi">Provinsi</option>
          <option value="nasional">Nasional</option>
          <option value="internasional">Internasional</option>
        </select>
      </div>
    </div>

    <!-- Table -->
    <div class="card">
      <div class="card-header">
        <div>
          <h2>Daftar Prestasi</h2>
          <p>Riwayat prestasi yang tercatat pada akun Anda.</p>
        </div>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Prestasi</th>
              <th>Tingkat</th>
              <th>Tanggal</th>
              <th>Poin</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>

          <tbody v-if="filteredAchievements.length">
            <tr
              v-for="(achievement, index) in filteredAchievements"
              :key="achievement.id"
            >
              <td>{{ index + 1 }}</td>

              <td>
                <div class="achievement-name">
                  <div class="achievement-icon">
                    <Trophy :size="17" />
                  </div>

                  <div>
                    <strong>{{ achievement.name }}</strong>
                    <span>{{ achievement.description }}</span>
                  </div>
                </div>
              </td>

              <td>
                <span class="level-badge">
                  {{ achievement.levelLabel }}
                </span>
              </td>

              <td>
                {{ achievement.date }}
              </td>

              <td>
                <strong class="point-value"> +{{ achievement.points }} </strong>
              </td>

              <td>
                <span
                  class="status-badge"
                  :class="`status-${achievement.status}`"
                >
                  {{ achievement.statusLabel }}
                </span>
              </td>

              <td>
                <RouterLink
                  :to="`/siswa/prestasi/${achievement.id}`"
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
              <td colspan="7">
                <div class="empty-state">
                  <Trophy :size="40" />

                  <h3>Prestasi tidak ditemukan</h3>

                  <p>Tidak ada prestasi yang sesuai dengan filter.</p>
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
import { Trophy, Award, Medal, ArrowRight } from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const selectedLevel = ref("");
const achievements = ref([]);
const paginationTotal = ref(0);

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

const formatLevel = (level) => {
  if (!level) return "-";

  return String(level)
    .replace(/_/g, " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
};

const fetchAchievements = async () => {
  try {
    const response = await api.get("/student/achievements", {
      params: {
        per_page: 1000,
      },
    });

    const result = response?.data?.data;
    const data = result?.data || [];

    paginationTotal.value = result?.total ?? data.length;

    achievements.value = data.map((item) => {
      const category = item.category;
      const status = item.status || "";

      const achievement = {
        namaPrestasi:
          category?.nama_prestasi ||
          category?.namaPrestasi ||
          category?.nama_kategori ||
          category?.nama ||
          category?.name ||
          "Prestasi",

        tingkat:
          category?.tingkat ||
          category?.level ||
          category?.tingkat_prestasi ||
          "",
      };

      return {
        id: item.id,
        name: achievement.namaPrestasi,
        description: item.keterangan || "-",
        level: achievement.tingkat,
        levelLabel: formatLevel(achievement.tingkat),
        date: formatDate(item.tanggal_prestasi),
        points: Number(item.poin_tercatat ?? 0),
        status,
        statusLabel: formatLevel(status),
      };
    });
  } catch (error) {
    console.error("Gagal mengambil data prestasi:", error);

    achievements.value = [];
    paginationTotal.value = 0;
  }
};

const summary = computed(() => ({
  total: paginationTotal.value,

  points: achievements.value.reduce(
    (total, achievement) => total + achievement.points,
    0,
  ),

  active: achievements.value.filter(
    (achievement) => achievement.status === "aktif",
  ).length,
}));

const filteredAchievements = computed(() => {
  if (!selectedLevel.value) {
    return achievements.value;
  }

  return achievements.value.filter(
    (achievement) =>
      String(achievement.level).toLowerCase() ===
      selectedLevel.value.toLowerCase(),
  );
});

onMounted(fetchAchievements);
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

.summary-icon.green {
  color: #15803d;
  background: #dcfce7;
}

.summary-icon.orange {
  color: #c2410c;
  background: #ffedd5;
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
  display: flex;
  align-items: flex-end;
  gap: 16px;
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
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 16px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
  overflow: hidden;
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
  min-width: 900px;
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

.achievement-name {
  display: flex;
  align-items: center;
  gap: 11px;
  min-width: 260px;
}

.achievement-icon {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #2563eb;
  background: #eff6ff;
  border-radius: 9px;
}

.achievement-name strong {
  display: block;
  margin-bottom: 3px;
  color: #0f172a;
  font-size: 13px;
}

.achievement-name span {
  display: block;
  color: #94a3b8;
  font-size: 12px;
}

.level-badge,
.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

.level-badge {
  color: #1d4ed8;
  background: #dbeafe;
}

.status-aktif {
  color: #15803d;
  background: #dcfce7;
}

.point-value {
  color: #15803d;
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

@media (max-width: 800px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .page-header h1 {
    font-size: 24px;
  }

  .filter-card {
    display: block;
  }

  .filter-group {
    width: 100%;
  }
}
</style>
