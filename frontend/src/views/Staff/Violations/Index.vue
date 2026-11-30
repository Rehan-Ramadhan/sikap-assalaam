<script setup>
import { ref, computed, onMounted } from "vue";
import { useRouter } from "vue-router";
import api from "../../../utils/api.js";
import AppLayout from "../../../layouts/AppLayout.vue";

import {
  Search,
  Plus,
  Eye,
  Pencil,
  Ban,
  RotateCcw,
  FileWarning,
  ChevronLeft,
  ChevronRight,
  X,
  Loader2,
} from "lucide-vue-next";

const router = useRouter();

/* =========================
   DATA
========================= */

const violations = ref([]);
const categories = ref([]);

const loading = ref(false);
const errorMessage = ref("");

/* =========================
   FILTER
========================= */

const search = ref("");
const selectedCategory = ref("");
const selectedStatus = ref("");

/* =========================
   PAGINATION
========================= */

const currentPage = ref(1);
const lastPage = ref(1);
const totalData = ref(0);
const fromData = ref(0);
const toData = ref(0);

const perPage = ref(15);

/* =========================
   MODAL
========================= */

const showCancelModal = ref(false);
const selectedViolation = ref(null);
const cancelReason = ref("");
const cancelLoading = ref(false);
const cancelError = ref("");

/* =========================
   FETCH CATEGORIES
========================= */

const fetchCategories = async () => {
  try {
    const response = await api.get("/staff/violation-categories");

    console.log("Response API kategori pelanggaran:", response.data);

    const data = response.data?.data ?? [];

    categories.value = data.map((category) => ({
      id: category.id,
      nama: category.nama_pelanggaran ?? category.name ?? category.nama ?? "-",
      kategori: category.kategori ?? category.category ?? "-",
      poin: category.poin ?? category.points ?? 0,
      status: category.status,
    }));
  } catch (error) {
    console.error("Gagal mengambil kategori pelanggaran:", error);
  }
};

/* =========================
   FETCH VIOLATIONS
========================= */

const fetchViolations = async (page = 1) => {
  loading.value = true;
  errorMessage.value = "";

  try {
    const params = {
      page,
      per_page: perPage.value,
    };

    if (selectedCategory.value) {
      params.category_id = selectedCategory.value;
    }

    if (selectedStatus.value) {
      params.status = selectedStatus.value;
    }

    const response = await api.get("/staff/violations", {
      params,
    });

    console.log("Response API pelanggaran:", response.data);

    const result = response.data?.data;

    const data = result?.data ?? [];

    violations.value = data.map((violation) => ({
      id: violation.id,

      studentName:
        violation.student?.user?.name ?? violation.student?.name ?? "-",

      nis: violation.student?.nis ?? "-",

      violationName:
        violation.category?.nama_pelanggaran ?? violation.category?.name ?? "-",

      category:
        violation.category?.kategori ?? violation.category?.category ?? "-",

      points: violation.poin_tercatat ?? violation.category?.poin ?? 0,

      date: violation.tanggal_kejadian ?? "-",

      description: violation.keterangan ?? "-",

      status: violation.status ?? "-",
    }));

    currentPage.value = result?.current_page ?? 1;
    lastPage.value = result?.last_page ?? 1;
    totalData.value = result?.total ?? violations.value.length;
    fromData.value = result?.from ?? 0;
    toData.value = result?.to ?? 0;
  } catch (error) {
    console.error("Gagal mengambil data pelanggaran:", error);

    if (error.response?.status === 401) {
      errorMessage.value = "Sesi login sudah tidak valid.";
    } else if (error.response?.status === 403) {
      errorMessage.value = "Anda tidak memiliki akses ke data pelanggaran.";
    } else {
      errorMessage.value =
        error.response?.data?.message ??
        "Gagal mengambil data pelanggaran dari server.";
    }
  } finally {
    loading.value = false;
  }
};

/* =========================
   SEARCH
========================= */

const filteredViolations = computed(() => {
  const keyword = search.value.toLowerCase().trim();

  if (!keyword) {
    return violations.value;
  }

  return violations.value.filter((violation) => {
    return (
      violation.studentName.toLowerCase().includes(keyword) ||
      violation.nis.toLowerCase().includes(keyword) ||
      violation.violationName.toLowerCase().includes(keyword)
    );
  });
});

/* =========================
   STATS
========================= */

const stats = computed(() => {
  const active = violations.value.filter(
    (violation) => violation.status === "aktif",
  ).length;

  const cancelled = violations.value.filter(
    (violation) => violation.status === "dibatalkan",
  ).length;

  const totalPoints = violations.value.reduce(
    (total, violation) => total + Number(violation.points || 0),
    0,
  );

  return {
    total: totalData.value,
    active,
    cancelled,
    totalPoints,
  };
});

/* =========================
   FILTER ACTION
========================= */

const applyFilter = () => {
  currentPage.value = 1;
  fetchViolations(1);
};

const resetFilters = () => {
  search.value = "";
  selectedCategory.value = "";
  selectedStatus.value = "";

  fetchViolations(1);
};

/* =========================
   PAGINATION
========================= */

const changePage = (page) => {
  if (page < 1 || page > lastPage.value) {
    return;
  }

  if (page === currentPage.value) {
    return;
  }

  fetchViolations(page);
};

const visiblePages = computed(() => {
  const current = currentPage.value;
  const last = lastPage.value;

  if (last <= 5) {
    return Array.from({ length: last }, (_, index) => index + 1);
  }

  if (current <= 3) {
    return [1, 2, 3, 4, 5];
  }

  if (current >= last - 2) {
    return [last - 4, last - 3, last - 2, last - 1, last];
  }

  return [current - 2, current - 1, current, current + 1, current + 2];
});

/* =========================
   NAVIGATION
========================= */

const goToCreate = () => {
  router.push("/staf/pelanggaran/create");
};

const goToShow = (id) => {
  router.push(`/staf/pelanggaran/${id}`);
};

const goToEdit = (id) => {
  router.push(`/staf/pelanggaran/${id}/edit`);
};

/* =========================
   CANCEL
========================= */

const openCancelModal = (violation) => {
  selectedViolation.value = violation;
  cancelReason.value = "";
  cancelError.value = "";
  showCancelModal.value = true;
};

const closeCancelModal = () => {
  if (cancelLoading.value) {
    return;
  }

  showCancelModal.value = false;
  selectedViolation.value = null;
  cancelReason.value = "";
  cancelError.value = "";
};

const cancelViolation = async () => {
  if (!selectedViolation.value) {
    return;
  }

  if (!cancelReason.value.trim()) {
    cancelError.value = "Alasan pembatalan wajib diisi.";
    return;
  }

  cancelLoading.value = true;
  cancelError.value = "";

  try {
    await api.post(`/staff/violations/${selectedViolation.value.id}/cancel`, {
      cancel_reason: cancelReason.value.trim(),
    });

    closeCancelModal();

    await fetchViolations(currentPage.value);
  } catch (error) {
    console.error("Gagal membatalkan pelanggaran:", error);

    cancelError.value =
      error.response?.data?.message ?? "Gagal membatalkan pelanggaran.";
  } finally {
    cancelLoading.value = false;
  }
};

/* =========================
   HELPERS
========================= */

const formatDate = (date) => {
  if (!date || date === "-") {
    return "-";
  }

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) {
    return date;
  }

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  }).format(parsedDate);
};

const capitalize = (value) => {
  if (!value || value === "-") {
    return "-";
  }

  return value.charAt(0).toUpperCase() + value.slice(1);
};

const getCategoryClass = (category) => {
  if (category === "ringan") {
    return "light";
  }

  if (category === "sedang") {
    return "medium";
  }

  if (category === "berat") {
    return "heavy";
  }

  return "";
};

const getStatusClass = (status) => {
  if (status === "aktif") {
    return "active";
  }

  if (status === "dibatalkan") {
    return "cancelled";
  }

  return "";
};

/* =========================
   INITIAL LOAD
========================= */

onMounted(async () => {
  await Promise.all([fetchCategories(), fetchViolations(1)]);
});
</script>

<template>
  <AppLayout role="staff" title="Pelanggaran">
    <div class="page-header">
      <div>
        <span class="section-label">DATA KEDISIPLINAN</span>

        <h1>Pelanggaran</h1>

        <p>Kelola data pelanggaran siswa.</p>
      </div>

      <button class="add-btn" @click="goToCreate">
        <Plus :size="17" />
        Tambah Pelanggaran
      </button>
    </div>

    <!-- =========================
         STATS
    ========================== -->

    <div class="stats-grid">
      <div class="stat-card">
        <div>
          <span>Total Data</span>
          <strong>{{ stats.total }}</strong>
        </div>

        <div class="stat-icon blue">
          <FileWarning :size="20" />
        </div>
      </div>

      <div class="stat-card">
        <div>
          <span>Aktif</span>
          <strong>{{ stats.active }}</strong>
        </div>

        <div class="stat-icon orange">
          <FileWarning :size="20" />
        </div>
      </div>

      <div class="stat-card">
        <div>
          <span>Dibatalkan</span>
          <strong>{{ stats.cancelled }}</strong>
        </div>

        <div class="stat-icon red">
          <Ban :size="20" />
        </div>
      </div>

      <div class="stat-card">
        <div>
          <span>Total Poin</span>
          <strong>{{ stats.totalPoints }}</strong>
        </div>

        <div class="stat-icon purple">
          <FileWarning :size="20" />
        </div>
      </div>
    </div>

    <!-- =========================
         FILTER
    ========================== -->

    <div class="filter-card">
      <div class="filter-grid">
        <!-- SEARCH -->

        <div class="search-group">
          <label>Cari</label>

          <div class="search-box">
            <Search :size="16" />

            <input
              v-model="search"
              type="text"
              placeholder="Cari nama siswa, NIS, atau pelanggaran..."
              @keyup.enter="applyFilter"
            />
          </div>
        </div>

        <!-- CATEGORY -->

        <div class="filter-group">
          <label>Kategori</label>

          <select v-model="selectedCategory" @change="applyFilter">
            <option value="">Semua kategori</option>

            <option
              v-for="category in categories"
              :key="category.id"
              :value="category.id"
            >
              {{ category.nama }}
            </option>
          </select>
        </div>

        <!-- STATUS -->

        <div class="filter-group">
          <label>Status</label>

          <select v-model="selectedStatus" @change="applyFilter">
            <option value="">Semua status</option>
            <option value="aktif">Aktif</option>
            <option value="dibatalkan">Dibatalkan</option>
          </select>
        </div>

        <!-- RESET -->

        <div class="filter-action">
          <button class="reset-btn" type="button" @click="resetFilters">
            <RotateCcw :size="15" />
            Reset
          </button>
        </div>
      </div>
    </div>

    <!-- =========================
         ERROR
    ========================== -->

    <div v-if="errorMessage" class="error-box">
      <FileWarning :size="17" />

      <span>{{ errorMessage }}</span>
    </div>

    <!-- =========================
         TABLE
    ========================== -->

    <div class="table-card">
      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>No</th>
              <th>Siswa</th>
              <th>Pelanggaran</th>
              <th>Kategori</th>
              <th>Poin</th>
              <th>Tanggal</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>

          <tbody>
            <!-- LOADING -->

            <tr v-if="loading">
              <td colspan="8">
                <div class="loading-state">
                  <Loader2 :size="22" class="loading-icon" />

                  <span>Memuat data pelanggaran...</span>
                </div>
              </td>
            </tr>

            <!-- EMPTY -->

            <tr v-else-if="filteredViolations.length === 0">
              <td colspan="8">
                <div class="empty-state">
                  <div class="empty-icon">
                    <FileWarning :size="25" />
                  </div>

                  <strong> Tidak ada data pelanggaran </strong>

                  <span> Belum ada data yang sesuai dengan filter. </span>
                </div>
              </td>
            </tr>

            <!-- DATA -->

            <tr
              v-for="(violation, index) in filteredViolations"
              v-else
              :key="violation.id"
            >
              <!-- NO -->

              <td>
                {{ (currentPage - 1) * perPage + index + 1 }}
              </td>

              <!-- SISWA -->

              <td>
                <div class="student-name">
                  <div class="student-avatar">
                    {{
                      violation.studentName
                        .split(" ")
                        .map((word) => word[0])
                        .slice(0, 2)
                        .join("")
                        .toUpperCase()
                    }}
                  </div>

                  <div>
                    <strong>
                      {{ violation.studentName }}
                    </strong>

                    <span> NIS {{ violation.nis }} </span>
                  </div>
                </div>
              </td>

              <!-- PELANGGARAN -->

              <td>
                <div class="violation-name">
                  <strong>
                    {{ violation.violationName }}
                  </strong>

                  <span
                    v-if="
                      violation.description && violation.description !== '-'
                    "
                  >
                    {{ violation.description }}
                  </span>
                </div>
              </td>

              <!-- KATEGORI -->

              <td>
                <span
                  class="category-badge"
                  :class="getCategoryClass(violation.category)"
                >
                  {{ capitalize(violation.category) }}
                </span>
              </td>

              <!-- POIN -->

              <td>
                <span class="point-value">
                  {{ violation.points }}
                </span>
              </td>

              <!-- TANGGAL -->

              <td>
                {{ formatDate(violation.date) }}
              </td>

              <!-- STATUS -->

              <td>
                <div class="status-wrapper">
                  <span
                    class="status-badge"
                    :class="getStatusClass(violation.status)"
                  >
                    {{
                      violation.status === "aktif"
                        ? "Aktif"
                        : violation.status === "dibatalkan"
                          ? "Dibatalkan"
                          : violation.status
                    }}
                  </span>
                </div>
              </td>

              <!-- AKSI -->

              <td>
                <div class="action-buttons">
                  <button
                    class="detail-btn"
                    title="Lihat detail"
                    @click="goToShow(violation.id)"
                  >
                    <Eye :size="15" />
                  </button>

                  <button
                    v-if="violation.status !== 'dibatalkan'"
                    class="edit-btn"
                    title="Edit pelanggaran"
                    @click="goToEdit(violation.id)"
                  >
                    <Pencil :size="15" />
                  </button>

                  <button
                    v-if="violation.status !== 'dibatalkan'"
                    class="cancel-btn"
                    title="Batalkan pelanggaran"
                    @click="openCancelModal(violation)"
                  >
                    <Ban :size="15" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- =========================
           PAGINATION
      ========================== -->

      <div v-if="lastPage > 1" class="pagination">
        <div class="pagination-info">
          Menampilkan
          <strong>{{ fromData }}</strong>
          -
          <strong>{{ toData }}</strong>
          dari
          <strong>{{ totalData }}</strong>
          data
        </div>

        <div class="pagination-buttons">
          <button
            :disabled="currentPage <= 1"
            @click="changePage(currentPage - 1)"
          >
            <ChevronLeft :size="15" />
          </button>

          <button
            v-for="page in visiblePages"
            :key="page"
            :class="{
              active: page === currentPage,
            }"
            @click="changePage(page)"
          >
            {{ page }}
          </button>

          <button
            :disabled="currentPage >= lastPage"
            @click="changePage(currentPage + 1)"
          >
            <ChevronRight :size="15" />
          </button>
        </div>
      </div>
    </div>

    <!-- =========================
         CANCEL MODAL
    ========================== -->

    <div
      v-if="showCancelModal"
      class="modal-overlay"
      @click.self="closeCancelModal"
    >
      <div class="cancel-modal">
        <div class="modal-header">
          <div>
            <span class="section-label"> KONFIRMASI </span>

            <h2>Batalkan Pelanggaran</h2>

            <p>Data yang sudah dibatalkan tidak dapat dikembalikan.</p>
          </div>

          <button class="close-btn" @click="closeCancelModal">
            <X :size="18" />
          </button>
        </div>

        <div class="modal-content">
          <div v-if="selectedViolation" class="selected-violation">
            <strong>
              {{ selectedViolation.violationName }}
            </strong>

            <span>
              {{ selectedViolation.studentName }}
              · NIS
              {{ selectedViolation.nis }}
            </span>
          </div>

          <div class="form-group">
            <label> Alasan Pembatalan </label>

            <textarea
              v-model="cancelReason"
              rows="4"
              placeholder="Masukkan alasan pembatalan..."
            ></textarea>
          </div>

          <div v-if="cancelError" class="modal-error">
            {{ cancelError }}
          </div>
        </div>

        <div class="modal-footer">
          <button
            class="modal-close-btn"
            :disabled="cancelLoading"
            @click="closeCancelModal"
          >
            Batal
          </button>

          <button
            class="modal-cancel-btn"
            :disabled="cancelLoading || !cancelReason.trim()"
            @click="cancelViolation"
          >
            <Loader2 v-if="cancelLoading" :size="15" class="loading-icon" />

            <Ban v-else :size="15" />

            {{ cancelLoading ? "Membatalkan..." : "Batalkan" }}
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
/* =========================
   PAGE HEADER
========================= */

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 20px;
}

.page-header h1 {
  margin: 0;
  font-size: 25px;
  color: #0f172a;
}

.page-header p {
  margin: 5px 0 0;
  color: #94a3b8;
  font-size: 12px;
}

.section-label {
  display: inline-block;
  margin-bottom: 5px;
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 1px;
  color: #2563eb;
}

/* =========================
   ADD BUTTON
========================= */

.add-btn {
  display: flex;
  align-items: center;
  gap: 7px;

  border: none;
  border-radius: 10px;

  padding: 10px 15px;

  background: #2563eb;
  color: white;

  font-size: 12px;
  font-weight: 600;

  cursor: pointer;

  box-shadow: 0 5px 14px rgba(37, 99, 235, 0.2);

  transition: all 0.2s ease;
}

.add-btn:hover {
  background: #1d4ed8;
  transform: translateY(-1px);
}

/* =========================
   STATS
========================= */

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 18px;
}

.stat-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 74px;
  min-height: 0;
  box-sizing: border-box;

  padding: 17px;

  background: white;

  border: 1px solid #e8edf5;
  border-radius: 15px;

  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
}


.stat-card span {
  display: block;
  margin-bottom: 6px;

  color: #94a3b8;
  font-size: 11px;
}

.stat-card strong {
  color: #0f172a;
  font-size: 22px;
}

.stat-icon {
  width: 42px;
  height: 42px;

  display: flex;
  align-items: center;
  justify-content: center;

  border-radius: 11px;
}

.stat-icon.blue {
  background: #eff6ff;
  color: #2563eb;
}

.stat-icon.orange {
  background: #fff7ed;
  color: #ea580c;
}

.stat-icon.red {
  background: #fff1f2;
  color: #e11d48;
}

.stat-icon.purple {
  background: #f5f3ff;
  color: #7c3aed;
}

/* =========================
   FILTER
========================= */

.filter-card {
  margin-bottom: 18px;

  padding: 18px;

  background: white;

  border: 1px solid #e8edf5;
  border-radius: 16px;

  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
}

.filter-grid {
  display: grid;
  grid-template-columns: minmax(250px, 2fr) 1fr 1fr auto;
  align-items: end;
  gap: 14px;
}

.search-group,
.filter-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.search-group label,
.filter-group label {
  font-size: 10px;
  font-weight: 600;
  color: #64748b;
}

.search-box {
  height: 38px;

  display: flex;
  align-items: center;
  gap: 8px;

  padding: 0 11px;

  border: 1px solid #e2e8f0;
  border-radius: 8px;

  background: #fff;

  color: #94a3b8;
}

.search-box:focus-within {
  border-color: #60a5fa;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.07);
}

.search-box input {
  width: 100%;

  border: none;
  outline: none;

  background: transparent;

  color: #334155;

  font-size: 11px;
}

.search-box input::placeholder {
  color: #94a3b8;
}

.filter-group select {
  height: 38px;

  padding: 0 10px;

  border: 1px solid #e2e8f0;
  border-radius: 8px;

  outline: none;

  background: white;

  color: #475569;

  font-size: 11px;

  cursor: pointer;
}

.filter-group select:focus {
  border-color: #60a5fa;
}

.filter-action {
  display: flex;
  justify-content: flex-end;
}

.reset-btn {
  height: 38px;

  display: flex;
  align-items: center;
  gap: 6px;

  padding: 0 12px;

  border: 1px solid #e2e8f0;
  border-radius: 8px;

  background: white;

  color: #64748b;

  font-size: 11px;
  font-weight: 600;

  cursor: pointer;

  transition: all 0.2s ease;
}

.reset-btn:hover {
  background: #f8fafc;
  color: #2563eb;
}

/* =========================
   ERROR
========================= */

.error-box {
  display: flex;
  align-items: center;
  gap: 8px;

  margin-bottom: 18px;

  padding: 12px 14px;

  border: 1px solid #fecaca;
  border-radius: 10px;

  background: #fef2f2;

  color: #dc2626;

  font-size: 11px;
}

/* =========================
   TABLE
========================= */

.table-card {
  overflow: hidden;

  background: white;

  border: 1px solid #e8edf5;
  border-radius: 18px;

  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  min-width: 1050px;

  border-collapse: collapse;
}

thead {
  background: #f8fafc;
}

th {
  padding: 13px 16px;

  text-align: left;

  border-bottom: 1px solid #eef2f7;

  color: #64748b;

  font-size: 9px;
  font-weight: 700;

  white-space: nowrap;
}

td {
  padding: 13px 16px;

  border-bottom: 1px solid #f1f5f9;

  color: #475569;

  font-size: 11px;

  vertical-align: middle;
}

tbody tr {
  transition: background 0.15s ease;
}

tbody tr:hover {
  background: #f8fbff;
}

tbody tr:last-child td {
  border-bottom: none;
}

/* =========================
   STUDENT
========================= */

.student-name {
  display: flex;
  align-items: center;
  gap: 9px;
}

.student-avatar {
  width: 32px;
  height: 32px;

  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  border-radius: 9px;

  background: #eff6ff;
  color: #2563eb;

  font-size: 9px;
  font-weight: 700;
}

.student-name strong {
  display: block;

  color: #1e293b;

  font-size: 11px;
}

.student-name span {
  display: block;

  margin-top: 3px;

  color: #94a3b8;

  font-size: 9px;
}

/* =========================
   VIOLATION
========================= */

.violation-name strong {
  display: block;

  max-width: 220px;

  overflow: hidden;

  color: #1e293b;

  font-size: 11px;

  text-overflow: ellipsis;

  white-space: nowrap;
}

.violation-name span {
  display: block;

  max-width: 220px;

  margin-top: 3px;

  overflow: hidden;

  color: #94a3b8;

  font-size: 9px;

  text-overflow: ellipsis;

  white-space: nowrap;
}

/* =========================
   BADGES
========================= */

.category-badge,
.status-badge {
  display: inline-flex;
  align-items: center;

  width: fit-content;

  padding: 4px 8px;

  border-radius: 6px;

  font-size: 9px;
  font-weight: 600;
}

.category-badge.light {
  background: #ecfdf5;
  color: #15803d;
}

.category-badge.medium {
  background: #fffbeb;
  color: #a16207;
}

.category-badge.heavy {
  background: #fef2f2;
  color: #dc2626;
}

.status-badge.active {
  background: #ecfdf5;
  color: #15803d;
}

.status-badge.cancelled {
  background: #fef2f2;
  color: #dc2626;
}

.point-value {
  font-weight: 700;
  color: #334155;
}

.status-wrapper {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 3px;
}

.handling-status {
  color: #94a3b8;
  font-size: 8px;
}

/* =========================
   ACTION
========================= */

.action-buttons {
  display: flex;
  align-items: center;
  gap: 5px;
}

.detail-btn,
.edit-btn,
.cancel-btn {
  width: 30px;
  height: 30px;

  display: inline-flex;
  align-items: center;
  justify-content: center;

  border: none;
  border-radius: 7px;

  cursor: pointer;

  transition: all 0.2s ease;
}

.detail-btn {
  background: #eff6ff;
  color: #2563eb;
}

.detail-btn:hover {
  background: #dbeafe;
}

.edit-btn {
  background: #fffbeb;
  color: #d97706;
}

.edit-btn:hover {
  background: #fef3c7;
}

.cancel-btn {
  background: #fff1f2;
  color: #e11d48;
}

.cancel-btn:hover {
  background: #ffe4e6;
}

/* =========================
   LOADING
========================= */

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;

  gap: 8px;

  padding: 55px 20px;

  color: #94a3b8;

  font-size: 11px;
}

.loading-icon {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }

  to {
    transform: rotate(360deg);
  }
}

/* =========================
   EMPTY
========================= */

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;

  padding: 55px 20px;
}

.empty-icon {
  width: 50px;
  height: 50px;

  display: flex;
  align-items: center;
  justify-content: center;

  margin-bottom: 12px;

  border-radius: 13px;

  background: #eff6ff;
  color: #2563eb;
}

.empty-state strong {
  color: #334155;
  font-size: 12px;
}

.empty-state span {
  margin-top: 4px;

  color: #94a3b8;

  font-size: 10px;
}

/* =========================
   PAGINATION
========================= */

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;

  gap: 15px;

  padding: 15px 18px;

  border-top: 1px solid #eef2f7;
}

.pagination-info {
  color: #94a3b8;
  font-size: 10px;
}

.pagination-info strong {
  color: #475569;
}

.pagination-buttons {
  display: flex;
  align-items: center;
  gap: 4px;
}

.pagination-buttons button {
  min-width: 29px;
  height: 29px;

  display: flex;
  align-items: center;
  justify-content: center;

  border: 1px solid #e2e8f0;
  border-radius: 7px;

  background: white;

  color: #64748b;

  font-size: 10px;

  cursor: pointer;

  transition: all 0.15s ease;
}

.pagination-buttons button:hover:not(:disabled) {
  background: #f8fafc;
  color: #2563eb;
}

.pagination-buttons button.active {
  border-color: #2563eb;
  background: #2563eb;
  color: white;
}

.pagination-buttons button:disabled {
  cursor: not-allowed;
  opacity: 0.4;
}

/* =========================
   MODAL
========================= */

.modal-overlay {
  position: fixed;
  inset: 0;

  z-index: 1000;

  display: flex;
  align-items: center;
  justify-content: center;

  padding: 20px;

  background: rgba(15, 23, 42, 0.45);

  backdrop-filter: blur(3px);
}

.cancel-modal {
  width: 100%;
  max-width: 500px;

  overflow: hidden;

  background: white;

  border-radius: 17px;

  box-shadow: 0 25px 60px rgba(15, 23, 42, 0.2);
}

.modal-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;

  padding: 20px;

  border-bottom: 1px solid #eef2f7;
}

.modal-header h2 {
  margin: 0;

  color: #0f172a;

  font-size: 18px;
}

.modal-header p {
  margin: 5px 0 0;

  color: #94a3b8;

  font-size: 10px;
}

.close-btn {
  width: 31px;
  height: 31px;

  display: flex;
  align-items: center;
  justify-content: center;

  border: none;
  border-radius: 8px;

  background: #f8fafc;

  color: #64748b;

  cursor: pointer;
}

.close-btn:hover {
  background: #f1f5f9;
}

.modal-content {
  padding: 20px;
}

.selected-violation {
  display: flex;
  flex-direction: column;
  gap: 4px;

  margin-bottom: 16px;

  padding: 13px;

  border-radius: 10px;

  background: #f8fafc;
}

.selected-violation strong {
  color: #334155;
  font-size: 11px;
}

.selected-violation span {
  color: #94a3b8;
  font-size: 9px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.form-group label {
  color: #475569;

  font-size: 10px;
  font-weight: 600;
}

.form-group textarea {
  width: 100%;
  box-sizing: border-box;

  resize: vertical;

  padding: 10px;

  border: 1px solid #e2e8f0;
  border-radius: 9px;

  outline: none;

  color: #334155;

  font-family: inherit;

  font-size: 11px;
}

.form-group textarea:focus {
  border-color: #60a5fa;

  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.07);
}

.modal-error {
  margin-top: 10px;

  color: #dc2626;

  font-size: 10px;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;

  padding: 15px 20px;

  border-top: 1px solid #eef2f7;
}

.modal-close-btn,
.modal-cancel-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;

  border: none;
  border-radius: 8px;

  padding: 9px 13px;

  font-size: 10px;
  font-weight: 600;

  cursor: pointer;
}

.modal-close-btn {
  background: #f1f5f9;
  color: #475569;
}

.modal-cancel-btn {
  background: #dc2626;
  color: white;
}

.modal-cancel-btn:hover:not(:disabled) {
  background: #b91c1c;
}

.modal-close-btn:disabled,
.modal-cancel-btn:disabled {
  cursor: not-allowed;
  opacity: 0.5;
}

/* =========================
   RESPONSIVE
========================= */

@media (max-width: 1000px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .filter-grid {
    grid-template-columns: 1fr 1fr;
  }

  .search-group {
    grid-column: 1 / -1;
  }

  .filter-action {
    justify-content: flex-start;
  }
}

@media (max-width: 650px) {
  .page-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .add-btn {
    width: 100%;
    justify-content: center;
  }

  .stats-grid {
    grid-template-columns: 1fr;
  }

  .filter-grid {
    grid-template-columns: 1fr;
  }

  .search-group {
    grid-column: auto;
  }

  .filter-action {
    justify-content: stretch;
  }

  .reset-btn {
    width: 100%;
    justify-content: center;
  }

  .pagination {
    align-items: flex-start;
    flex-direction: column;
  }

  .pagination-buttons {
    width: 100%;
    justify-content: flex-end;
  }
}
</style>
