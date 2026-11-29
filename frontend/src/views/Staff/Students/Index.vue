<template>
  <AppLayout>
    <div class="student-page">
      <!-- HEADER -->
      <div class="page-header">
        <div>
          <h1>Data Siswa</h1>
          <p>Kelola data siswa yang terdaftar di SIKAP Assalaam.</p>
        </div>

        <button class="btn-primary" @click="goToCreate">
          <Plus :size="18" />
          <span>Tambah Siswa</span>
        </button>
      </div>

      <!-- ERROR -->
      <div v-if="errorMessage" class="alert alert-error">
        <CircleAlert :size="18" />
        <span>{{ errorMessage }}</span>

        <button type="button" class="retry-btn" @click="fetchStudents">
          Coba lagi
        </button>
      </div>

      <!-- FILTER -->
      <div class="filter-card">
        <div class="search-box">
          <Search :size="18" />

          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama siswa atau NIS..."
            :disabled="loading"
          />
        </div>

        <div class="filter-grid">
          <div class="filter-group">
            <label for="filter-tingkat">Tingkat</label>
            <select id="filter-tingkat" v-model="selectedLevel">
              <option value="">Semua Tingkat</option>
              <option value="10">Kelas 10</option>
              <option value="11">Kelas 11</option>
              <option value="12">Kelas 12</option>
            </select>
          </div>

          <div class="filter-group">
            <label for="filter-jurusan">Jurusan</label>
            <select id="filter-jurusan" v-model="selectedMajor">
              <option value="">Semua Jurusan</option>
              <option value="RPL">RPL</option>
              <option value="TSM">TSM</option>
              <option value="TKR">TKR</option>
            </select>
          </div>

          <div class="filter-group">
            <label for="filter-status">Status</label>
            <select id="filter-status" v-model="selectedStatus">
              <option value="">Semua Status</option>
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
              <option value="lulus">Lulus</option>
            </select>
          </div>

          <div class="filter-group">
            <label for="sort-by">Urutkan Berdasarkan</label>
            <select id="sort-by" v-model="sortBy">
              <option value="nama">Nama Siswa</option>
              <option value="nis">NIS</option>
              <option value="tingkat">Tingkat</option>
              <option value="jurusan">Jurusan</option>
              <option value="nomor_kelas">Nomor Kelas</option>
              <option value="tahun_masuk">Tahun Masuk</option>
              <option value="status">Status</option>
            </select>
          </div>

          <div class="filter-group">
            <label for="sort-order">Urutan</label>
            <select id="sort-order" v-model="sortOrder">
              <option value="asc">A - Z</option>
              <option value="desc">Z - A</option>
            </select>
          </div>
        </div>
      </div>

      <!-- TABLE -->
      <div class="table-card">
        <div class="table-header">
          <div>
            <h2>Daftar Siswa</h2>
            <span v-if="!loading">
              {{ pagination.total }} data siswa ditemukan
            </span>
            <span v-else>Memuat data siswa...</span>
          </div>
        </div>

        <div v-if="loading" class="loading-state">
          <LoaderCircle :size="26" class="spin" />
          <span>Memuat data siswa...</span>
        </div>

        <div v-else class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th class="col-no">No</th>
                <th>Siswa</th>
                <th>Tingkat</th>
                <th>Jurusan</th>
                <th>Kelas</th>
                <th>Jenis Kelamin</th>
                <th class="col-action">Aksi</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="(student, index) in students" :key="student.id">
                <td class="text-center">
                  {{
                    (pagination.currentPage - 1) * pagination.perPage +
                    index +
                    1
                  }}
                </td>

                <td>
                  <div class="student-info">
                    <div class="student-avatar">
                      {{ getInitial(student.nama) }}
                    </div>

                    <div class="student-details">
                      <strong>{{ student.nama }}</strong>
                      <span>{{ student.nis }}</span>
                    </div>
                  </div>
                </td>

                <td>
                  <span class="level-badge"> Kelas {{ student.tingkat }} </span>
                </td>

                <td>
                  <span class="jurusan-text">
                    {{ student.jurusan }}
                  </span>
                </td>

                <td>{{ student.nomorKelas }}</td>

                <td>{{ student.jenisKelamin }}</td>

                <td>
                  <div class="action-buttons">
                    <button
                      class="action-btn view"
                      title="Lihat detail"
                      @click="goToShow(student.id)"
                    >
                      <Eye :size="17" />
                    </button>

                    <button
                      class="action-btn edit"
                      title="Edit siswa"
                      @click="goToEdit(student.id)"
                    >
                      <Pencil :size="17" />
                    </button>

                    <button
                      class="action-btn delete"
                      title="Hapus siswa"
                      :disabled="deleting"
                      @click="deleteStudent(student)"
                    >
                      <LoaderCircle v-if="deleting" :size="17" class="spin" />
                      <Trash2 v-else :size="17" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="students.length === 0">
                <td colspan="7">
                  <div class="empty-state">
                    <div class="empty-icon">
                      <Users :size="28" />
                    </div>

                    <strong>Data siswa tidak ditemukan</strong>
                    <span> Tidak ada siswa yang sesuai dengan pencarian. </span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- PAGINATION -->
        <div v-if="!loading" class="pagination">
          <div class="pagination-info">
            Menampilkan
            <strong>{{
              pagination.total === 0
                ? 0
                : (pagination.currentPage - 1) * pagination.perPage + 1
            }}</strong>
            -
            <strong>
              {{
                Math.min(
                  pagination.currentPage * pagination.perPage,
                  pagination.total,
                )
              }}
            </strong>
            dari
            <strong>{{ pagination.total }}</strong>
            siswa
          </div>

          <div class="pagination-controls">
            <button
              class="page-btn"
              :disabled="pagination.currentPage <= 1"
              @click="changePage(pagination.currentPage - 1)"
            >
              Sebelumnya
            </button>

            <button
              v-for="page in pageNumbers"
              :key="page"
              class="page-btn page-number"
              :class="{ active: page === pagination.currentPage }"
              @click="changePage(page)"
            >
              {{ page }}
            </button>

            <button
              class="page-btn"
              :disabled="pagination.currentPage >= pagination.lastPage"
              @click="changePage(pagination.currentPage + 1)"
            >
              Selanjutnya
            </button>
          </div>

          <div class="per-page">
            <label for="per-page">Data per halaman</label>

            <select id="per-page" v-model.number="perPage">
              <option :value="10">10</option>
              <option :value="15">15</option>
              <option :value="25">25</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { useRouter } from "vue-router";

import {
  Plus,
  Search,
  Eye,
  Pencil,
  Trash2,
  Users,
  LoaderCircle,
  CircleAlert,
} from "lucide-vue-next";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

const router = useRouter();

// FILTER
const searchQuery = ref("");
const selectedLevel = ref("");
const selectedMajor = ref("");
const selectedStatus = ref("");

const sortBy = ref("nama");
const sortOrder = ref("asc");

const perPage = ref(10);
const currentPage = ref(1);

// DATA
const students = ref([]);

const loading = ref(false);
const deleting = ref(false);
const errorMessage = ref("");

const pagination = ref({
  currentPage: 1,
  lastPage: 1,
  perPage: 10,
  total: 0,
});

let searchTimer = null;
let requestController = null;

// NOMOR HALAMAN
const pageNumbers = computed(() => {
  const total = pagination.value.lastPage;
  const current = pagination.value.currentPage;

  const start = Math.max(1, current - 2);
  const end = Math.min(total, current + 2);

  return Array.from(
    { length: Math.max(0, end - start + 1) },
    (_, index) => start + index,
  );
});

// NORMALISASI
const normalizeGender = (gender) => {
  if (!gender) return "-";

  const value = String(gender).toLowerCase();

  if (["l", "laki-laki", "male"].includes(value)) {
    return "Laki-laki";
  }

  if (["p", "perempuan", "female"].includes(value)) {
    return "Perempuan";
  }

  return gender;
};

const normalizeStatus = (status) => {
  if (!status) return "-";

  const value = String(status).toLowerCase();

  if (["aktif", "active"].includes(value)) return "Aktif";
  if (["nonaktif", "inactive"].includes(value)) return "Nonaktif";
  if (["lulus", "graduated"].includes(value)) return "Lulus";

  return status;
};

const normalizeStudent = (student) => ({
  id: student?.id,
  nama: student?.user?.name ?? student?.name ?? student?.nama ?? "-",
  nis: student?.nis ?? "-",
  tingkat: String(student?.tingkat ?? student?.level ?? "-"),
  jurusan: student?.jurusan ?? student?.major ?? "-",
  nomorKelas:
    student?.nomor_kelas ?? student?.nomorKelas ?? student?.class_number ?? "-",
  jenisKelamin: normalizeGender(
    student?.user?.jenis_kelamin ??
      student?.jenis_kelamin ??
      student?.jenisKelamin ??
      student?.gender,
  ),
  tahunMasuk:
    student?.tahun_masuk ?? student?.tahunMasuk ?? student?.entry_year ?? "-",
  status: normalizeStatus(student?.status),
  email: student?.user?.email ?? student?.email ?? "-",
});

// AMBIL DATA SISWA
const fetchStudents = async () => {
  if (requestController) {
    requestController.abort();
  }

  requestController = new AbortController();

  loading.value = true;
  errorMessage.value = "";

  try {
    const response = await api.get("/staff/students", {
      params: {
        search: searchQuery.value.trim() || undefined,
        tingkat: selectedLevel.value || undefined,
        jurusan: selectedMajor.value || undefined,
        status: selectedStatus.value || undefined,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
        per_page: perPage.value,
        page: currentPage.value,
      },
      signal: requestController.signal,
    });

    const paginator = response.data?.data;

    students.value = Array.isArray(paginator?.data)
      ? paginator.data.map(normalizeStudent)
      : [];

    pagination.value = {
      currentPage: paginator?.current_page ?? 1,
      lastPage: paginator?.last_page ?? 1,
      perPage: paginator?.per_page ?? perPage.value,
      total: paginator?.total ?? 0,
    };

    currentPage.value = pagination.value.currentPage;
  } catch (error) {
    if (error.code === "ERR_CANCELED") return;

    console.error("Gagal mengambil data siswa:", error);

    students.value = [];

    errorMessage.value =
      error.response?.data?.message ||
      "Tidak dapat mengambil data siswa dari server Laravel.";
  } finally {
    if (!requestController?.signal.aborted) {
      loading.value = false;
    }
  }
};

// WATCHER FILTER, PENCARIAN, SORTING, DAN PAGINATION
watch(
  [
    searchQuery,
    selectedLevel,
    selectedMajor,
    selectedStatus,
    sortBy,
    sortOrder,
    perPage,
  ],
  () => {
    currentPage.value = 1;
  },
);

watch(
  [
    searchQuery,
    selectedLevel,
    selectedMajor,
    selectedStatus,
    sortBy,
    sortOrder,
    perPage,
    currentPage,
  ],
  () => {
    clearTimeout(searchTimer);

    searchTimer = setTimeout(() => {
      fetchStudents();
    }, 350);
  },
);

// PAGINATION
const changePage = (page) => {
  if (
    page < 1 ||
    page > pagination.value.lastPage ||
    page === currentPage.value
  ) {
    return;
  }

  currentPage.value = page;
};

// HELPER
const getInitial = (name) => {
  if (!name || name === "-") return "?";

  return name
    .split(" ")
    .filter(Boolean)
    .map((word) => word.charAt(0))
    .slice(0, 2)
    .join("")
    .toUpperCase();
};

// NAVIGASI
const goToCreate = () => {
  router.push("/staf/siswa/create");
};

const goToShow = (id) => {
  router.push(`/staf/siswa/${id}`);
};

const goToEdit = (id) => {
  router.push(`/staf/siswa/${id}/edit`);
};

// HAPUS SISWA
const deleteStudent = async (student) => {
  const confirmed = window.confirm(
    `Apakah kamu yakin ingin menghapus siswa "${student.nama}"?`,
  );

  if (!confirmed) return;

  deleting.value = true;
  errorMessage.value = "";

  try {
    await api.delete(`/staff/students/${student.id}`);

    if (students.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1;
    } else {
      await fetchStudents();
    }
  } catch (error) {
    console.error("Gagal menghapus siswa:", error);

    errorMessage.value =
      error.response?.data?.message || "Gagal menghapus data siswa.";
  } finally {
    deleting.value = false;
  }
};

onMounted(fetchStudents);

onUnmounted(() => {
  clearTimeout(searchTimer);
  requestController?.abort();
});
</script>

<style scoped>
.student-page {
  width: 100%;
}

/* HEADER */
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 24px;
}

.page-header h1 {
  margin: 0 0 6px;
  font-size: 25px;
  font-weight: 700;
  color: #172033;
}

.page-header p {
  margin: 0;
  color: #7b8497;
  font-size: 14px;
}

/* BUTTON */
.btn-primary {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border: none;
  border-radius: 10px;
  padding: 11px 17px;
  background: #2563eb;
  color: #ffffff;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: 0.2s ease;
}

.btn-primary:hover {
  background: #1d4ed8;
  transform: translateY(-1px);
}

/* FILTER */
.filter-card {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding: 16px;
  margin-bottom: 18px;
  background: #ffffff;
  border: 1px solid #e8ebf2;
  border-radius: 13px;
}

.search-box {
  width: 100%;
  max-width: 420px;
  height: 42px;
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 0 13px;
  box-sizing: border-box;
  border: 1px solid #dfe3eb;
  border-radius: 9px;
  color: #8992a5;
  transition: 0.2s ease;
}

.search-box:focus-within {
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.08);
}

.search-box input {
  width: 100%;
  height: 100%;
  border: none;
  outline: none;
  background: transparent;
  color: #172033;
  font-size: 13px;
}

.search-box input::placeholder {
  color: #9ca3af;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 12px;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
}

.filter-group label {
  color: #667085;
  font-size: 12px;
  font-weight: 600;
}

.filter-group select,
.per-page select {
  width: 100%;
  height: 40px;
  padding: 0 11px;
  border: 1px solid #dfe3eb;
  border-radius: 8px;
  outline: none;
  background: #ffffff;
  color: #344054;
  font-size: 12px;
  cursor: pointer;
}

.filter-group select:focus,
.per-page select:focus {
  border-color: #3b82f6;
}

/* TABLE */
.table-card {
  background: #ffffff;
  border: 1px solid #e8ebf2;
  border-radius: 13px;
  overflow: hidden;
  box-shadow: 0 3px 12px rgba(30, 41, 59, 0.04);
}

.table-header {
  padding: 18px 20px;
  border-bottom: 1px solid #edf0f4;
}

.table-header h2 {
  margin: 0 0 4px;
  font-size: 16px;
  font-weight: 600;
  color: #172033;
}

.table-header span {
  font-size: 12px;
  color: #8992a5;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
}

thead {
  background: #f8faff;
}

th {
  padding: 13px 14px;
  text-align: left;
  color: #667085;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
  border-bottom: 1px solid #edf0f4;
}

td {
  padding: 14px;
  color: #475467;
  font-size: 13px;
  font-weight: 400;
  white-space: nowrap;
  border-bottom: 1px solid #f0f2f5;
}

tbody tr {
  transition: 0.15s ease;
}

tbody tr:hover {
  background: #fafcff;
}

tbody tr:last-child td {
  border-bottom: none;
}

.col-no {
  width: 55px;
}

.col-action {
  width: 125px;
}

.text-center {
  text-align: center;
}

/* STUDENT */
.student-info {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 190px;
}

.student-avatar {
  width: 35px;
  height: 35px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  background: #eaf1ff;
  color: #2563eb;
  font-size: 11px;
  font-weight: 700;
}

.student-details {
  min-width: 0;
}

.student-details strong {
  display: block;
  margin-bottom: 3px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #172033;
  font-size: 13px;
  font-weight: 500;
}

.student-details span {
  display: block;
  color: #98a1b2;
  font-size: 11px;
}

.level-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 9px;
  border-radius: 20px;
  background: #eaf1ff;
  color: #2563eb;
  font-size: 11px;
  font-weight: 600;
}

.jurusan-text {
  color: #344054;
  font-weight: 500;
}

/* ACTION */
.action-buttons {
  display: flex;
  align-items: center;
  gap: 6px;
}

.action-btn {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #e3e7ee;
  border-radius: 8px;
  background: #ffffff;
  cursor: pointer;
  transition: 0.15s ease;
}

.action-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.action-btn.view {
  color: #2563eb;
}

.action-btn.view:hover {
  background: #eff6ff;
  border-color: #bfdbfe;
}

.action-btn.edit {
  color: #d97706;
}

.action-btn.edit:hover {
  background: #fffbeb;
  border-color: #fde68a;
}

.action-btn.delete {
  color: #dc2626;
}

.action-btn.delete:hover {
  background: #fef2f2;
  border-color: #fecaca;
}

/* LOADING */
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 50px 20px;
  color: #667085;
  font-size: 13px;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* EMPTY */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 55px 20px;
}

.empty-icon {
  width: 58px;
  height: 58px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
  border-radius: 50%;
  background: #f2f4f7;
  color: #98a2b3;
}

.empty-state strong {
  margin-bottom: 5px;
  color: #344054;
  font-size: 14px;
  font-weight: 600;
}

.empty-state span {
  color: #98a2b3;
  font-size: 12px;
}

/* PAGINATION */
.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
  padding: 16px 20px;
  border-top: 1px solid #edf0f4;
}

.pagination-info {
  color: #8992a5;
  font-size: 12px;
}

.pagination-info strong {
  color: #344054;
  font-weight: 600;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 5px;
}

.page-btn {
  min-width: 34px;
  height: 34px;
  padding: 0 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #e3e7ee;
  border-radius: 7px;
  background: #ffffff;
  color: #667085;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: 0.15s ease;
}

.page-btn:hover:not(:disabled) {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #2563eb;
}

.page-btn.active {
  background: #2563eb;
  border-color: #2563eb;
  color: #ffffff;
}

.page-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.per-page {
  display: flex;
  align-items: center;
  gap: 9px;
}

.per-page label {
  color: #8992a5;
  font-size: 12px;
  white-space: nowrap;
}

.per-page select {
  width: 70px;
}

/* ALERT */
.alert {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 13px 15px;
  margin-bottom: 18px;
  border-radius: 9px;
  font-size: 13px;
}

.alert-error {
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #b91c1c;
}

.retry-btn {
  margin-left: auto;
  border: none;
  background: transparent;
  color: #b91c1c;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

/* RESPONSIVE */
@media (max-width: 1100px) {
  .filter-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  table {
    min-width: 850px;
  }
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .btn-primary {
    width: 100%;
  }

  .filter-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .pagination {
    flex-direction: column;
    align-items: stretch;
  }

  .pagination-controls {
    justify-content: center;
    flex-wrap: wrap;
  }

  .per-page {
    justify-content: space-between;
  }
}

@media (max-width: 480px) {
  .filter-grid {
    grid-template-columns: 1fr;
  }
}
</style>
