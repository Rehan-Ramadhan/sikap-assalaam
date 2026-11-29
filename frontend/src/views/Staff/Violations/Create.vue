<template>
  <AppLayout>
    <div class="form-page">
      <div class="page-header">
        <div>
          <span class="eyebrow">PELANGGARAN</span>
          <h1>Tambah Pelanggaran</h1>
          <p>Catat pelanggaran yang dilakukan oleh siswa.</p>
        </div>

        <button type="button" class="back-btn" @click="goBack">
          <ArrowLeft :size="17" />
          Kembali
        </button>
      </div>

      <div v-if="error" class="error-box">
        <AlertCircle :size="18" />
        <span>{{ error }}</span>
      </div>

      <div v-if="loading" class="loading-card">
        <LoaderCircle :size="28" class="loading-icon" />
        <strong>Memuat data formulir...</strong>
        <span>Silakan tunggu sebentar.</span>
      </div>

      <form v-else class="form-card" @submit.prevent="saveViolation">
        <!-- Informasi Siswa -->
        <div class="form-section">
          <div class="section-heading">
            <div class="section-icon">
              <UserRound :size="18" />
            </div>
            <div>
              <h2>Informasi Siswa</h2>
              <p>Filter kelas terlebih dahulu untuk menemukan siswa.</p>
            </div>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="major">Jurusan <span>*</span></label>
              <select
                id="major"
                v-model="selectedMajor"
                required
                :disabled="submitting"
                @change="onMajorChange"
              >
                <option value="">Pilih jurusan</option>
                <option v-for="major in majors" :key="major" :value="major">
                  {{ major }}
                </option>
              </select>
            </div>

            <div class="form-group">
              <label for="level">Tingkat <span>*</span></label>
              <select
                id="level"
                v-model="selectedLevel"
                required
                :disabled="!selectedMajor || loadingLevels || submitting"
                @change="onLevelChange"
              >
                <option value="">
                  {{ loadingLevels ? "Memuat tingkat..." : "Pilih tingkat" }}
                </option>
                <option v-for="level in levels" :key="level" :value="level">
                  Kelas {{ level }}
                </option>
              </select>
            </div>

            <div class="form-group">
              <label for="class-number">Nomor Kelas <span>*</span></label>
              <select
                id="class-number"
                v-model="selectedClass"
                required
                :disabled="!selectedLevel || loadingClasses || submitting"
                @change="onClassChange"
              >
                <option value="">
                  {{ loadingClasses ? "Memuat kelas..." : "Pilih nomor kelas" }}
                </option>
                <option
                  v-for="classNumber in classes"
                  :key="classNumber"
                  :value="classNumber"
                >
                  Kelas {{ selectedLevel }} - {{ classNumber }}
                </option>
              </select>
            </div>

            <div class="form-group full">
              <label for="student">Nama Siswa <span>*</span></label>
              <select
                id="student"
                v-model="form.studentId"
                required
                :disabled="
                  !selectedClass ||
                  loadingStudents ||
                  submitting ||
                  students.length === 0
                "
              >
                <option value="">
                  {{
                    loadingStudents
                      ? "Memuat daftar siswa..."
                      : !selectedClass
                        ? "Pilih jurusan, tingkat, dan kelas dahulu"
                        : students.length === 0
                          ? "Tidak ada siswa tersedia"
                          : "Pilih nama siswa"
                  }}
                </option>
                <option
                  v-for="student in students"
                  :key="student.id"
                  :value="String(student.id)"
                >
                  {{ student.name }} — {{ student.nis }}
                </option>
              </select>

              <small v-if="students.length > 0" class="field-hint">
                {{ students.length }} siswa ditemukan.
              </small>

              <small
                v-else-if="selectedClass && !loadingStudents"
                class="field-hint error-text"
              >
                Tidak ada siswa yang sesuai dengan pilihan kelas ini.
              </small>
            </div>
          </div>
        </div>

        <!-- Detail Pelanggaran -->
        <div class="form-section">
          <div class="section-heading">
            <div class="section-icon">
              <AlertTriangle :size="18" />
            </div>
            <div>
              <h2>Detail Pelanggaran</h2>
              <p>Masukkan informasi pelanggaran siswa.</p>
            </div>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="category">
                Kategori Pelanggaran <span>*</span>
              </label>
              <select
                id="category"
                v-model="form.categoryId"
                required
                :disabled="submitting"
              >
                <option value="">Pilih pelanggaran</option>
                <option
                  v-for="category in categories"
                  :key="category.id"
                  :value="String(category.id)"
                >
                  {{ category.name }} — {{ category.points }} poin
                </option>
              </select>

              <small
                v-if="categories.length === 0"
                class="field-hint error-text"
              >
                Tidak ada kategori pelanggaran aktif yang tersedia.
              </small>
            </div>

            <div class="form-group">
              <label for="date">Tanggal Kejadian <span>*</span></label>
              <input
                id="date"
                v-model="form.date"
                type="date"
                required
                :disabled="submitting"
              />
            </div>

            <div class="form-group full">
              <label for="description">Keterangan</label>
              <textarea
                id="description"
                v-model="form.description"
                rows="5"
                placeholder="Tambahkan keterangan jika diperlukan..."
                :disabled="submitting"
              ></textarea>
            </div>
          </div>
        </div>

        <!-- Preview -->
        <div v-if="selectedCategory" class="preview-box">
          <div class="preview-icon">
            <AlertTriangle :size="19" />
          </div>
          <div>
            <strong>{{ selectedCategory.name }}</strong>
            <span>
              Kategori {{ capitalize(selectedCategory.category) }} ·
              {{ selectedCategory.points }} poin
            </span>
          </div>
        </div>

        <!-- Footer -->
        <div class="form-footer">
          <button
            type="button"
            class="secondary-btn"
            :disabled="submitting"
            @click="goBack"
          >
            Batal
          </button>

          <button
            type="submit"
            class="primary-btn"
            :disabled="
              submitting || !form.studentId || !form.categoryId || !form.date
            "
          >
            <LoaderCircle v-if="submitting" :size="17" class="button-loading" />
            <Save v-else :size="17" />
            {{ submitting ? "Menyimpan..." : "Simpan Pelanggaran" }}
          </button>
        </div>
      </form>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useRouter } from "vue-router";

import AppLayout from "../../../layouts/AppLayout.vue";
import api from "../../../utils/api";

import {
  ArrowLeft,
  UserRound,
  AlertTriangle,
  AlertCircle,
  Save,
  LoaderCircle,
} from "lucide-vue-next";

const router = useRouter();

// DATA SISWA
const majors = ["RPL", "TSM", "TKR"];

const selectedMajor = ref("");
const selectedLevel = ref("");
const selectedClass = ref("");

const levels = ref([]);
const classes = ref([]);
const students = ref([]);
const categories = ref([]);

const loading = ref(true);
const loadingLevels = ref(false);
const loadingClasses = ref(false);
const loadingStudents = ref(false);
const submitting = ref(false);

const error = ref("");

const form = ref({
  studentId: "",
  categoryId: "",
  date: new Date().toISOString().split("T")[0],
  description: "",
});

// NORMALISASI DATA
const normalizeStudent = (student) => ({
  id: Number(student?.id),
  name: student?.user?.name || student?.name || student?.nama || "Siswa",
  nis: student?.nis || "-",
});

const normalizeCategory = (category) => ({
  id: Number(category?.id),
  name:
    category?.nama_pelanggaran ||
    category?.name ||
    category?.nama ||
    category?.nama_kategori ||
    "Kategori",
  category:
    category?.kategori || category?.tingkat || category?.category || "ringan",
  points: Number(category?.poin ?? category?.points ?? 0),
  status: category?.status,
});

// LOAD KATEGORI
const loadData = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get("/staff/violation-categories", {
      params: { per_page: 100 },
    });

    const data = response.data?.data;

    const categoryData = Array.isArray(data)
      ? data
      : Array.isArray(data?.data)
        ? data.data
        : [];

    categories.value = categoryData
      .map(normalizeCategory)
      .filter((category) => {
        const status = category.status;

        return (
          category.id &&
          (status === undefined ||
            status === true ||
            status === 1 ||
            status === "1" ||
            status === "aktif")
        );
      });
  } catch (err) {
    console.error("Gagal memuat kategori:", err);
    error.value =
      err?.response?.data?.message || "Kategori pelanggaran gagal dimuat.";
  } finally {
    loading.value = false;
  }
};

// RESET PILIHAN SISWA
const resetStudentSelection = () => {
  selectedLevel.value = "";
  selectedClass.value = "";

  levels.value = [];
  classes.value = [];
  students.value = [];

  form.value.studentId = "";
};

// PILIH JURUSAN
const onMajorChange = async () => {
  resetStudentSelection();
  error.value = "";

  if (!selectedMajor.value) return;

  loadingLevels.value = true;

  try {
    const response = await api.get("/staff/students/filter-options", {
      params: {
        jurusan: selectedMajor.value,
      },
    });

    levels.value = (response.data?.data?.tingkat ?? []).map(String);
  } catch (err) {
    console.error("Gagal memuat tingkat:", err);
    error.value =
      err?.response?.data?.message || "Pilihan tingkat gagal dimuat.";
  } finally {
    loadingLevels.value = false;
  }
};

// PILIH TINGKAT
const onLevelChange = async () => {
  selectedClass.value = "";
  classes.value = [];
  students.value = [];
  form.value.studentId = "";
  error.value = "";

  if (!selectedMajor.value || !selectedLevel.value) return;

  loadingClasses.value = true;

  try {
    const response = await api.get("/staff/students/filter-options", {
      params: {
        jurusan: selectedMajor.value,
        tingkat: selectedLevel.value,
      },
    });

    classes.value = (response.data?.data?.nomor_kelas ?? []).map(String);
  } catch (err) {
    console.error("Gagal memuat nomor kelas:", err);
    error.value =
      err?.response?.data?.message || "Pilihan nomor kelas gagal dimuat.";
  } finally {
    loadingClasses.value = false;
  }
};

// PILIH NOMOR KELAS
const onClassChange = async () => {
  students.value = [];
  form.value.studentId = "";
  error.value = "";

  if (!selectedMajor.value || !selectedLevel.value || !selectedClass.value) {
    return;
  }

  loadingStudents.value = true;

  try {
    const response = await api.get("/staff/students", {
      params: {
        jurusan: selectedMajor.value,
        tingkat: selectedLevel.value,
        nomor_kelas: selectedClass.value,
        belum_lulus: 1,
        sort_by: "nama",
        sort_order: "asc",
        per_page: 100,
      },
    });

    const paginator = response.data?.data;

    const studentData = Array.isArray(paginator?.data)
      ? paginator.data
      : Array.isArray(paginator)
        ? paginator
        : [];

    students.value = studentData
      .map(normalizeStudent)
      .filter((student) => student.id);
  } catch (err) {
    console.error("Gagal memuat siswa:", err);
    error.value = err?.response?.data?.message || "Daftar siswa gagal dimuat.";
  } finally {
    loadingStudents.value = false;
  }
};

// KATEGORI TERPILIH
const selectedCategory = computed(() => {
  const categoryId = Number(form.value.categoryId);

  if (!categoryId) return null;

  return categories.value.find((category) => category.id === categoryId);
});

// HELPER
const capitalize = (value) => {
  if (!value) return "";

  return value.charAt(0).toUpperCase() + value.slice(1);
};

// NAVIGASI
const goBack = () => {
  router.push("/staf/pelanggaran");
};

// SIMPAN PELANGGARAN
const saveViolation = async () => {
  if (submitting.value) return;

  error.value = "";

  if (
    !selectedMajor.value ||
    !selectedLevel.value ||
    !selectedClass.value ||
    !form.value.studentId
  ) {
    error.value = "Silakan pilih siswa terlebih dahulu.";
    return;
  }

  if (!form.value.categoryId) {
    error.value = "Silakan pilih kategori pelanggaran.";
    return;
  }

  if (!form.value.date) {
    error.value = "Tanggal kejadian wajib diisi.";
    return;
  }

  submitting.value = true;

  try {
    const payload = {
      student_id: Number(form.value.studentId),
      category_id: Number(form.value.categoryId),
      tanggal_kejadian: form.value.date,
      keterangan: form.value.description.trim() || null,
    };

    await api.post("/staff/violations", payload);

    window.alert("Pelanggaran berhasil dicatat.");
    router.push("/staf/pelanggaran");
  } catch (err) {
    console.error("Gagal menyimpan pelanggaran:", err);

    const responseData = err?.response?.data;

    if (responseData?.errors) {
      const validationErrors = Object.values(responseData.errors).flat();

      error.value =
        validationErrors[0] ||
        responseData.message ||
        "Data pelanggaran tidak valid.";
    } else {
      error.value = responseData?.message || "Pelanggaran gagal dicatat.";
    }
  } finally {
    submitting.value = false;
  }
};

onMounted(loadData);
</script>

<style scoped>
.form-page {
  padding: 28px;
  max-width: 950px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 24px;
}

.eyebrow {
  display: block;
  margin-bottom: 7px;
  color: #2563eb;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
}

.page-header h1 {
  margin: 0;
  color: #172033;
  font-size: 27px;
  font-weight: 600;
  letter-spacing: -0.02em;
}

.page-header p {
  margin: 7px 0 0;
  color: #64748b;
  font-size: 14px;
}

.back-btn,
.secondary-btn,
.primary-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  border-radius: 9px;
  font-family: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.back-btn {
  padding: 10px 14px;
  border: 1px solid #dfe5ed;
  background: white;
  color: #475569;
}

.form-card {
  overflow: hidden;
  border: 1px solid #e8edf5;
  border-radius: 14px;
  background: white;
}

.form-section {
  padding: 24px;
  border-bottom: 1px solid #edf1f6;
}

.section-heading {
  display: flex;
  gap: 12px;
  margin-bottom: 22px;
}

.section-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: #eff6ff;
  color: #2563eb;
}

.section-heading h2 {
  margin: 0;
  color: #172033;
  font-size: 16px;
  font-weight: 600;
}

.section-heading p {
  margin: 4px 0 0;
  color: #94a3b8;
  font-size: 12px;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.form-group.full {
  grid-column: 1 / -1;
}

.form-group label {
  color: #475569;
  font-size: 13px;
  font-weight: 500;
}

.form-group label span {
  color: #dc2626;
}

.form-group input,
.form-group select,
.form-group textarea {
  box-sizing: border-box;
  width: 100%;
  border: 1px solid #dfe5ed;
  border-radius: 9px;
  outline: none;
  background: white;
  color: #172033;
  font-family: inherit;
  font-size: 13px;
  transition:
    border-color 0.2s,
    box-shadow 0.2s;
}

.form-group input,
.form-group select {
  height: 42px;
  padding: 0 12px;
}

.form-group textarea {
  padding: 12px;
  resize: vertical;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px #eff6ff;
}

.form-group select:disabled {
  cursor: not-allowed;
  background: #f8fafc;
  color: #94a3b8;
}

.field-hint {
  color: #94a3b8;
  font-size: 11px;
  line-height: 1.5;
}

.error-text {
  color: #dc2626;
}

.error-box {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 18px;
  padding: 13px 16px;
  border: 1px solid #fecaca;
  border-radius: 9px;
  background: #fef2f2;
  color: #b91c1c;
  font-size: 13px;
}

.loading-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  padding: 48px 20px;
  border: 1px solid #e8edf5;
  border-radius: 14px;
  background: white;
  color: #64748b;
  font-size: 13px;
}

.loading-card strong {
  color: #172033;
}

.loading-icon,
.button-loading {
  animation: spin 1s linear infinite;
}

.preview-box {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 20px 24px 0;
  padding: 14px;
  border: 1px solid #dbeafe;
  border-radius: 10px;
  background: #eff6ff;
}

.preview-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 9px;
  background: white;
  color: #2563eb;
}

.preview-box strong {
  display: block;
  margin-bottom: 3px;
  color: #1e3a8a;
  font-size: 13px;
}

.preview-box span {
  color: #64748b;
  font-size: 12px;
}

.form-footer {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding: 18px 24px;
  background: #fafbfc;
}

.secondary-btn {
  padding: 10px 16px;
  border: 1px solid #dfe5ed;
  background: white;
  color: #475569;
}

.primary-btn {
  padding: 10px 16px;
  border: none;
  background: #2563eb;
  color: white;
}

.primary-btn:hover {
  background: #1d4ed8;
}

.primary-btn:disabled,
.secondary-btn:disabled {
  cursor: not-allowed;
  opacity: 0.6;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 650px) {
  .form-page {
    padding: 18px;
  }

  .page-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .form-grid {
    grid-template-columns: 1fr;
  }

  .form-group.full {
    grid-column: auto;
  }
}
</style>
