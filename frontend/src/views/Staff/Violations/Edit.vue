<template>
  <AppLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div>
        <button
          type="button"
          class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-gray-500 transition hover:text-gray-900"
          @click="goBack"
        >
          <ArrowLeft class="h-4 w-4" />
          Kembali
        </button>

        <h1 class="text-2xl font-bold text-gray-900">Edit Pelanggaran</h1>

        <p class="mt-1 text-sm text-gray-500">
          Perbarui data pelanggaran siswa.
        </p>
      </div>

      <!-- Loading -->
      <div
        v-if="loading"
        class="flex min-h-[300px] items-center justify-center rounded-xl border border-gray-200 bg-white"
      >
        <div class="flex items-center gap-2 text-sm text-gray-500">
          <Loader2 class="h-5 w-5 animate-spin" />
          Memuat data...
        </div>
      </div>

      <!-- Error -->
      <div
        v-else-if="error"
        class="rounded-xl border border-red-200 bg-red-50 px-5 py-4"
      >
        <div class="flex items-start gap-3">
          <CircleAlert class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />

          <div>
            <p class="text-sm font-medium text-red-800">Terjadi kesalahan</p>

            <p class="mt-1 text-sm text-red-700">
              {{ error }}
            </p>
          </div>
        </div>
      </div>

      <!-- Content -->
      <template v-else>
        <!-- Cancelled warning -->
        <div
          v-if="form.status === 'dibatalkan'"
          class="rounded-xl border border-red-200 bg-red-50 px-5 py-4"
        >
          <div class="flex items-start gap-3">
            <Ban class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />

            <div>
              <p class="text-sm font-semibold text-red-800">
                Pelanggaran sudah dibatalkan
              </p>

              <p class="mt-1 text-sm text-red-700">
                Pelanggaran yang sudah dibatalkan tidak dapat diubah.
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
          <!-- Form -->
          <div class="lg:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
              <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-semibold text-gray-900">
                  Informasi Pelanggaran
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                  Ubah informasi yang diperlukan.
                </p>
              </div>

              <form class="space-y-5 p-5" @submit.prevent="submit">
                <!-- Student -->
                <div>
                  <label class="mb-2 block text-sm font-medium text-gray-700">
                    Siswa
                  </label>

                  <div
                    class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3"
                  >
                    <p class="text-sm font-medium text-gray-900">
                      {{ form.studentName || "-" }}
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                      NIS: {{ form.nis || "-" }}
                    </p>
                  </div>
                </div>

                <!-- Category -->
                <div>
                  <label
                    for="category"
                    class="mb-2 block text-sm font-medium text-gray-700"
                  >
                    Kategori Pelanggaran
                    <span class="text-red-500">*</span>
                  </label>

                  <select
                    id="category"
                    v-model="form.categoryId"
                    :disabled="form.status === 'dibatalkan'"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-gray-100"
                  >
                    <option value="" disabled>
                      Pilih kategori pelanggaran
                    </option>

                    <option
                      v-for="category in categories"
                      :key="category.id"
                      :value="String(category.id)"
                    >
                      {{ category.name }} · {{ category.points }} poin
                    </option>
                  </select>

                  <p v-if="selectedCategory" class="mt-2 text-xs text-gray-500">
                    Kategori:
                    <span class="font-medium">
                      {{ capitalize(selectedCategory.category) }}
                    </span>
                    ·
                    {{ selectedCategory.points }} poin
                  </p>
                </div>

                <!-- Date -->
                <div>
                  <label
                    for="date"
                    class="mb-2 block text-sm font-medium text-gray-700"
                  >
                    Tanggal Kejadian
                    <span class="text-red-500">*</span>
                  </label>

                  <input
                    id="date"
                    v-model="form.date"
                    type="date"
                    :disabled="form.status === 'dibatalkan'"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-gray-100"
                  />
                </div>

                <!-- Description -->
                <div>
                  <label
                    for="description"
                    class="mb-2 block text-sm font-medium text-gray-700"
                  >
                    Keterangan
                  </label>

                  <textarea
                    id="description"
                    v-model="form.description"
                    rows="5"
                    :disabled="form.status === 'dibatalkan'"
                    placeholder="Masukkan keterangan pelanggaran..."
                    class="w-full resize-none rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-gray-100"
                  />
                </div>

                <!-- Submit Error -->
                <div
                  v-if="submitError"
                  class="rounded-lg border border-red-200 bg-red-50 px-4 py-3"
                >
                  <div class="flex items-start gap-2">
                    <CircleAlert class="mt-0.5 h-4 w-4 shrink-0 text-red-600" />

                    <p class="text-sm text-red-700">
                      {{ submitError }}
                    </p>
                  </div>
                </div>

                <!-- Footer -->
                <div
                  class="flex flex-col-reverse gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:justify-end"
                >
                  <button
                    type="button"
                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                    :disabled="submitting"
                    @click="goBack"
                  >
                    Batal
                  </button>

                  <button
                    v-if="form.status !== 'dibatalkan'"
                    type="submit"
                    :disabled="submitting || !form.categoryId || !form.date"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                  >
                    <Loader2 v-if="submitting" class="h-4 w-4 animate-spin" />

                    <Save v-else class="h-4 w-4" />

                    {{ submitting ? "Menyimpan..." : "Simpan Perubahan" }}
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Preview -->
          <div>
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
              <div class="border-b border-gray-200 px-5 py-4">
                <h2 class="font-semibold text-gray-900">Ringkasan</h2>
              </div>

              <div class="space-y-4 p-5">
                <!-- Student -->
                <div>
                  <p class="text-xs font-medium uppercase text-gray-400">
                    Siswa
                  </p>

                  <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ form.studentName || "-" }}
                  </p>

                  <p class="mt-1 text-xs text-gray-500">
                    NIS: {{ form.nis || "-" }}
                  </p>
                </div>

                <!-- Category -->
                <div>
                  <p class="text-xs font-medium uppercase text-gray-400">
                    Pelanggaran
                  </p>

                  <p class="mt-1 text-sm font-medium text-gray-900">
                    {{ selectedCategory?.name || "-" }}
                  </p>
                </div>

                <!-- Category badge -->
                <div
                  v-if="selectedCategory"
                  class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-3"
                >
                  <span
                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                    :class="categoryClass(selectedCategory.category)"
                  >
                    {{ capitalize(selectedCategory.category) }}
                  </span>

                  <span class="text-sm font-bold text-gray-900">
                    {{ selectedCategory.points }} poin
                  </span>
                </div>

                <!-- Date -->
                <div>
                  <p class="text-xs font-medium uppercase text-gray-400">
                    Tanggal
                  </p>

                  <p class="mt-1 text-sm text-gray-700">
                    {{ formatDate(form.date) }}
                  </p>
                </div>

                <!-- Status -->
                <div>
                  <p class="text-xs font-medium uppercase text-gray-400">
                    Status
                  </p>

                  <span
                    class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                    :class="statusClass(form.status)"
                  >
                    {{ form.status === "aktif" ? "Aktif" : "Dibatalkan" }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Recorded By -->
            <div
              v-if="form.recordedBy"
              class="mt-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
            >
              <p class="text-xs font-medium uppercase text-gray-400">
                Dicatat oleh
              </p>

              <p class="mt-1 text-sm font-medium text-gray-900">
                {{ form.recordedBy }}
              </p>
            </div>
          </div>
        </div>
      </template>
    </div>
  </AppLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { ArrowLeft, Ban, CircleAlert, Loader2, Save } from "lucide-vue-next";

import api from "../../../utils/api";

import AppLayout from "../../../layouts/AppLayout.vue";

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const submitting = ref(false);
const error = ref("");
const submitError = ref("");

const categories = ref([]);

const form = reactive({
  studentId: null,
  studentName: "",
  nis: "",
  categoryId: "",
  date: "",
  description: "",
  status: "aktif",
  recordedBy: "",
});

const unwrapData = (response) => {
  const data = response?.data?.data ?? response?.data;

  if (Array.isArray(data)) {
    return data;
  }

  if (Array.isArray(data?.data)) {
    return data.data;
  }

  return data || null;
};

const normalizeCategory = (category) => ({
  id: category.id,

  name:
    category.nama_pelanggaran ||
    category.name ||
    category.nama ||
    category.nama_kategori ||
    "Kategori",

  category:
    category.kategori || category.category || category.tingkat || "ringan",

  points: Number(category.poin ?? category.points ?? 0),

  status: category.status,
});

const normalizeDate = (date) => {
  if (!date) {
    return "";
  }

  return String(date).slice(0, 10);
};

const loadCategories = async () => {
  const response = await api.get("/staff/violation-categories");

  const data = unwrapData(response);

  categories.value = (Array.isArray(data) ? data : [])
    .map(normalizeCategory)
    .filter(
      (category) =>
        category.status === undefined ||
        category.status === true ||
        category.status === 1 ||
        category.status === "aktif",
    );
};

const loadViolation = async () => {
  const response = await api.get(`/staff/violations/${route.params.id}`);

  const violation = unwrapData(response);

  if (!violation) {
    throw new Error("Data pelanggaran tidak ditemukan.");
  }

  form.studentId = violation.student_id ?? violation.student?.id ?? null;

  form.studentName =
    violation.student?.user?.name ||
    violation.student?.name ||
    violation.student?.nama ||
    "Siswa";

  form.nis = violation.student?.nis || "-";

  form.categoryId = violation.category_id
    ? String(violation.category_id)
    : violation.category?.id
      ? String(violation.category.id)
      : "";

  form.date = normalizeDate(violation.tanggal_kejadian);

  form.description = violation.keterangan || "";

  form.status = violation.status || "aktif";

  form.recordedBy = violation.staff?.user?.name || violation.staff?.name || "";
};

const selectedCategory = computed(() => {
  if (!form.categoryId) {
    return null;
  }

  return (
    categories.value.find(
      (category) => Number(category.id) === Number(form.categoryId),
    ) || null
  );
});

const submit = async () => {
  if (form.status === "dibatalkan") {
    return;
  }

  if (!form.categoryId || !form.date) {
    submitError.value = "Kategori dan tanggal kejadian wajib diisi.";

    return;
  }

  submitting.value = true;
  submitError.value = "";

  try {
    await api.put(`/staff/violations/${route.params.id}`, {
      category_id: Number(form.categoryId),
      tanggal_kejadian: form.date,
      keterangan: form.description.trim() || null,
    });

    window.alert("Pelanggaran berhasil diperbarui.");

    router.push(`/staf/pelanggaran/${route.params.id}`);
  } catch (err) {
    console.error("Gagal memperbarui pelanggaran:", err);

    submitError.value =
      err?.response?.data?.message || "Gagal memperbarui pelanggaran.";
  } finally {
    submitting.value = false;
  }
};

const goBack = () => {
  router.push(`/staf/pelanggaran/${route.params.id}`);
};

const formatDate = (date) => {
  if (!date) {
    return "-";
  }

  const parsedDate = new Date(date);

  if (Number.isNaN(parsedDate.getTime())) {
    return date;
  }

  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "long",
    year: "numeric",
  }).format(parsedDate);
};

const capitalize = (value) => {
  if (!value) {
    return "-";
  }

  return value.charAt(0).toUpperCase() + value.slice(1);
};

const categoryClass = (category) => {
  switch (category) {
    case "ringan":
      return "bg-green-50 text-green-700";

    case "sedang":
      return "bg-yellow-50 text-yellow-700";

    case "berat":
      return "bg-red-50 text-red-700";

    default:
      return "bg-gray-100 text-gray-700";
  }
};

const statusClass = (status) => {
  switch (status) {
    case "aktif":
      return "bg-green-50 text-green-700";

    case "dibatalkan":
      return "bg-red-50 text-red-700";

    default:
      return "bg-gray-100 text-gray-700";
  }
};

onMounted(async () => {
  loading.value = true;
  error.value = "";

  try {
    await Promise.all([loadCategories(), loadViolation()]);
  } catch (err) {
    console.error("Gagal memuat halaman edit pelanggaran:", err);

    error.value =
      err?.response?.data?.message ||
      err?.message ||
      "Gagal memuat data pelanggaran.";
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
/* Layout */
.flex {
  display: flex;
}
.inline-flex {
  display: inline-flex;
}
.grid {
  display: grid;
}
.block {
  display: block;
}
.flex-col-reverse {
  flex-direction: column-reverse;
}
.items-start {
  align-items: flex-start;
}
.items-center {
  align-items: center;
}
.justify-center {
  justify-content: center;
}
.justify-between {
  justify-content: space-between;
}
.shrink-0 {
  flex-shrink: 0;
}
.w-full {
  width: 100%;
}
.grid-cols-1 {
  grid-template-columns: repeat(1, minmax(0, 1fr));
}
.min-h-\[300px\] {
  min-height: 300px;
}

/* Gap & spacing */
.gap-2 {
  gap: 0.5rem;
}
.gap-3 {
  gap: 0.75rem;
}
.gap-6 {
  gap: 1.5rem;
}
.space-y-4 > * + * {
  margin-top: 1rem;
}
.space-y-5 > * + * {
  margin-top: 1.25rem;
}
.space-y-6 > * + * {
  margin-top: 1.5rem;
}
.mb-2 {
  margin-bottom: 0.5rem;
}
.mb-4 {
  margin-bottom: 1rem;
}
.mt-0\.5 {
  margin-top: 0.125rem;
}
.mt-1 {
  margin-top: 0.25rem;
}
.mt-2 {
  margin-top: 0.5rem;
}
.mt-4 {
  margin-top: 1rem;
}
.p-5 {
  padding: 1.25rem;
}
.px-2\.5 {
  padding-left: 0.625rem;
  padding-right: 0.625rem;
}
.px-3 {
  padding-left: 0.75rem;
  padding-right: 0.75rem;
}
.px-4 {
  padding-left: 1rem;
  padding-right: 1rem;
}
.px-5 {
  padding-left: 1.25rem;
  padding-right: 1.25rem;
}
.py-1 {
  padding-top: 0.25rem;
  padding-bottom: 0.25rem;
}
.py-2\.5 {
  padding-top: 0.625rem;
  padding-bottom: 0.625rem;
}
.py-3 {
  padding-top: 0.75rem;
  padding-bottom: 0.75rem;
}
.py-4 {
  padding-top: 1rem;
  padding-bottom: 1rem;
}
.pt-5 {
  padding-top: 1.25rem;
}

/* Size */
.h-4 {
  height: 1rem;
}
.w-4 {
  width: 1rem;
}
.h-5 {
  height: 1.25rem;
}
.w-5 {
  width: 1.25rem;
}

/* Typography */
.text-xs {
  font-size: 0.75rem;
  line-height: 1rem;
}
.text-sm {
  font-size: 0.875rem;
  line-height: 1.25rem;
}
.text-2xl {
  font-size: 1.5rem;
  line-height: 2rem;
}
.font-medium {
  font-weight: 500;
}
.font-semibold {
  font-weight: 600;
}
.font-bold {
  font-weight: 700;
}
.uppercase {
  text-transform: uppercase;
}

/* Colors */
.text-white {
  color: #fff;
}
.text-gray-400 {
  color: #9ca3af;
}
.text-gray-500 {
  color: #6b7280;
}
.text-gray-700 {
  color: #374151;
}
.text-gray-900 {
  color: #111827;
}
.text-red-500 {
  color: #ef4444;
}
.text-red-600 {
  color: #dc2626;
}
.text-red-700 {
  color: #b91c1c;
}
.text-red-800 {
  color: #991b1b;
}
.text-green-700 {
  color: #15803d;
}
.text-yellow-700 {
  color: #a16207;
}

.bg-white {
  background-color: #fff;
}
.bg-gray-50 {
  background-color: #f9fafb;
}
.bg-gray-100 {
  background-color: #f3f4f6;
}
.bg-red-50 {
  background-color: #fef2f2;
}
.bg-green-50 {
  background-color: #f0fdf4;
}
.bg-yellow-50 {
  background-color: #fefce8;
}
.bg-blue-600 {
  background-color: #2563eb;
}

/* Border, radius, shadow */
.border {
  border: 1px solid #e5e7eb;
}
.border-b {
  border-bottom: 1px solid #e5e7eb;
}
.border-t {
  border-top: 1px solid #e5e7eb;
}
.border-gray-200 {
  border-color: #e5e7eb;
}
.border-gray-300 {
  border-color: #d1d5db;
}
.border-red-200 {
  border-color: #fecaca;
}
.rounded-lg {
  border-radius: 0.5rem;
}
.rounded-xl {
  border-radius: 0.75rem;
}
.rounded-full {
  border-radius: 9999px;
}
.shadow-sm {
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

/* Form */
.outline-none {
  outline: none;
}
.resize-none {
  resize: none;
}
select.border-gray-300,
input.border-gray-300,
textarea.border-gray-300 {
  font-family: inherit;
}

.focus\:border-blue-500:focus {
  border-color: #3b82f6;
}
.focus\:ring-2:focus {
  box-shadow: 0 0 0 3px #dbeafe;
}

.disabled\:cursor-not-allowed:disabled {
  cursor: not-allowed;
}
.disabled\:bg-gray-100:disabled {
  background-color: #f3f4f6;
}
.disabled\:opacity-60:disabled {
  opacity: 0.6;
}

/* Interaction */
.transition {
  transition: all 0.2s ease;
}
button {
  cursor: pointer;
  background: none;
  border: none;
  font-family: inherit;
}
button:disabled {
  cursor: not-allowed;
}
button.border {
  border: 1px solid #d1d5db;
}
button.bg-blue-600 {
  background-color: #2563eb;
}

.hover\:text-gray-900:hover {
  color: #111827;
}
.hover\:bg-gray-50:hover {
  background-color: #f9fafb;
}
.hover\:bg-blue-700:hover {
  background-color: #1d4ed8;
}

/* Animation */
.animate-spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* Responsive */
@media (min-width: 640px) {
  .sm\:flex-row {
    flex-direction: row;
  }
  .sm\:justify-end {
    justify-content: flex-end;
  }
}

@media (min-width: 1024px) {
  .lg\:grid-cols-3 {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .lg\:col-span-2 {
    grid-column: span 2 / span 2;
  }
}
</style>
