<template>
  <AppLayout>
    <div class="profile-page">
      <!-- Header -->
      <section class="page-header">
        <div>
          <span class="eyebrow">PROFIL SISWA</span>
          <h1>Profil Saya</h1>
          <p>Informasi pribadi dan data akademik kamu.</p>
        </div>
      </section>

      <!-- Loading -->
      <div v-if="loading" class="state-message">
        <div class="loading-spinner"></div>
        <span>Memuat data profil...</span>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="state-message error-message">
        <Info :size="22" />
        <p>{{ error }}</p>

        <button type="button" @click="fetchProfile">Coba Lagi</button>
      </div>

      <template v-else-if="student">
        <!-- Profile Overview -->
        <section class="profile-card">
          <div class="profile-cover"></div>

          <div class="profile-main">
            <div class="avatar">
              {{ getInitial(student.nama || profile.name) }}
            </div>

            <div class="profile-identity">
              <h2>{{ student.nama || profile.name || "-" }}</h2>
              <span>NIS {{ student.nis || "-" }}</span>
            </div>
          </div>
        </section>

        <!-- Information Grid -->
        <section class="information-grid">
          <!-- Data Pribadi -->
          <div class="information-card">
            <div class="card-header">
              <div>
                <h2>Data Pribadi</h2>
                <p>Informasi dasar siswa.</p>
              </div>

              <UserRound :size="20" />
            </div>

            <div class="information-list">
              <div class="information-item">
                <span>Nama Lengkap</span>
                <strong>{{ student.nama || profile.name || "-" }}</strong>
              </div>

              <div class="information-item">
                <span>NIS</span>
                <strong>{{ student.nis || "-" }}</strong>
              </div>

              <div class="information-item">
                <span>Jenis Kelamin</span>
                <strong>{{ jenisKelaminLabel }}</strong>
              </div>

              <div class="information-item">
                <span>Email</span>
                <strong>{{ profile.email || "-" }}</strong>
              </div>
            </div>
          </div>

          <!-- Data Akademik -->
          <div class="information-card">
            <div class="card-header">
              <div>
                <h2>Data Akademik</h2>
                <p>Informasi kelas dan jurusan.</p>
              </div>

              <GraduationCap :size="20" />
            </div>

            <div class="information-list">
              <div class="information-item">
                <span>Tingkat</span>
                <strong>
                  {{ student.tingkat ? `Kelas ${student.tingkat}` : "-" }}
                </strong>
              </div>

              <div class="information-item">
                <span>Jurusan</span>
                <strong>{{ student.jurusan || "-" }}</strong>
              </div>

              <div class="information-item">
                <span>Nomor Kelas</span>
                <strong>{{ student.nomor_kelas || "-" }}</strong>
              </div>

              <div class="information-item">
                <span>Tahun Masuk</span>
                <strong>{{ student.tahun_masuk || "-" }}</strong>
              </div>

              <div class="information-item">
                <span>Status</span>

                <span class="status-badge" :class="statusClass">
                  {{ statusLabel }}
                </span>
              </div>
            </div>
          </div>
        </section>

        <!-- Account Information -->
        <section class="information-card account-card">
          <div class="card-header">
            <div>
              <h2>Informasi Akun</h2>
              <p>Informasi akun yang digunakan untuk masuk.</p>
            </div>

            <ShieldCheck :size="20" />
          </div>

          <div class="information-list">
            <div class="information-item">
              <span>Email Akun</span>
              <strong>{{ profile.email || "-" }}</strong>
            </div>
          </div>

          <div class="account-notice">
            <Info :size="18" />

            <p>
              Password tidak ditampilkan untuk menjaga keamanan akun. Jika ingin
              mengubah informasi akun atau mengalami masalah, silakan hubungi
              pihak sekolah.
            </p>
          </div>
        </section>
      </template>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";

import { GraduationCap, Info, ShieldCheck, UserRound } from "lucide-vue-next";

import AppLayout from "../../layouts/AppLayout.vue";
import api from "../../utils/api";

/*
|--------------------------------------------------------------------------
| STATE
|--------------------------------------------------------------------------
*/

const loading = ref(true);
const error = ref("");

const profile = ref({});
const student = ref(null);

/*
|--------------------------------------------------------------------------
| COMPUTED
|--------------------------------------------------------------------------
*/

const jenisKelaminLabel = computed(() => {
  const gender = profile.value?.jenis_kelamin;

  if (gender === "L") return "Laki-laki";
  if (gender === "P") return "Perempuan";

  return "-";
});

const statusLabel = computed(() => {
  const status = student.value?.status;

  const labels = {
    aktif: "Aktif",
    lulus: "Lulus",
    pindah: "Pindah",
    keluar: "Keluar",
  };

  return labels[status] || status || "-";
});

const statusClass = computed(() => {
  const status = student.value?.status;

  const classes = {
    aktif: "status-active",
    lulus: "status-graduated",
    pindah: "status-moved",
    keluar: "status-inactive",
  };

  return classes[status] || "status-default";
});

/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/

const getInitial = (name) => {
  if (!name) return "?";

  return name
    .split(" ")
    .filter(Boolean)
    .map((word) => word.charAt(0))
    .slice(0, 2)
    .join("")
    .toUpperCase();
};

/*
|--------------------------------------------------------------------------
| FETCH PROFILE
|--------------------------------------------------------------------------
*/

const fetchProfile = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get("/profile");

    const data = response?.data?.data;

    if (!data) {
      throw new Error("Data profil tidak ditemukan.");
    }

    profile.value = data;
    student.value = data.student || null;

    if (!student.value) {
      error.value = "Data siswa tidak ditemukan pada akun ini.";
    }
  } catch (err) {
    console.error("Gagal mengambil profil:", err);

    error.value =
      err.response?.data?.message ||
      err.message ||
      "Data profil gagal dimuat. Silakan coba lagi.";
  } finally {
    loading.value = false;
  }
};

/*
|--------------------------------------------------------------------------
| LIFECYCLE
|--------------------------------------------------------------------------
*/

onMounted(() => {
  fetchProfile();
});
</script>

<style scoped>
.profile-page {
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

.state-message {
  padding: 24px;
  color: #6b7280;
  text-align: center;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
}

.error-message {
  color: #b91c1c;
}

.state-message button {
  margin-top: 10px;
  padding: 9px 16px;
  color: #ffffff;
  background: #2563eb;
  border: 0;
  border-radius: 8px;
  cursor: pointer;
}

.profile-card {
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.profile-cover {
  height: 110px;
  background: linear-gradient(135deg, #2563eb, #1d4ed8);
}

.profile-main {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 0 24px 22px;
}

.avatar {
  width: 76px;
  height: 76px;
  margin-top: -38px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  color: #2563eb;
  background: #ffffff;
  border: 4px solid #ffffff;
  border-radius: 50%;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
  font-size: 22px;
  font-weight: 700;
}

.profile-identity {
  padding-top: 16px;
}

.profile-identity h2 {
  margin: 0;
  color: #111827;
  font-size: 20px;
}

.profile-identity span {
  display: block;
  margin-top: 4px;
  color: #6b7280;
  font-size: 12px;
}

.information-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
}

.information-card {
  overflow: hidden;
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 18px 20px;
  border-bottom: 1px solid #f1f5f9;
}

.card-header h2 {
  margin: 0;
  color: #111827;
  font-size: 15px;
}

.card-header p {
  margin: 4px 0 0;
  color: #9ca3af;
  font-size: 11px;
}

.card-header > svg {
  flex-shrink: 0;
  color: #2563eb;
}

.information-list {
  padding: 4px 20px;
}

.information-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
  padding: 14px 0;
  border-bottom: 1px solid #f1f5f9;
}

.information-item:last-child {
  border-bottom: 0;
}

.information-item > span:first-child {
  color: #6b7280;
  font-size: 12px;
}

.information-item strong {
  color: #111827;
  font-size: 12px;
  text-align: right;
  word-break: break-word;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 700;
}

.status-badge.aktif {
  color: #166534;
  background: #dcfce7;
}

.status-badge.lulus {
  color: #1d4ed8;
  background: #dbeafe;
}

.status-badge.pindah,
.status-badge.keluar {
  color: #92400e;
  background: #fef3c7;
}

.account-card {
  margin-bottom: 4px;
}

.account-notice {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin: 18px 20px;
  padding: 14px;
  color: #1d4ed8;
  background: #eff6ff;
  border: 1px solid #dbeafe;
  border-radius: 10px;
}

.account-notice svg {
  flex-shrink: 0;
  margin-top: 1px;
}

.account-notice p {
  margin: 0;
  color: #475569;
  font-size: 11px;
  line-height: 1.6;
}

@media (max-width: 800px) {
  .information-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .page-header h1 {
    font-size: 22px;
  }

  .profile-main {
    align-items: flex-start;
    flex-direction: column;
  }

  .profile-identity {
    padding-top: 0;
  }

  .information-item {
    align-items: flex-start;
    flex-direction: column;
    gap: 5px;
  }

  .information-item strong {
    text-align: left;
  }
}
</style>
