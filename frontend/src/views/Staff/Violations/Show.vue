<template>
  <AppLayout>
    <div>
      <!-- Header -->
      <div class="page-header">
        <button type="button" class="back-btn" @click="goBack">
          <ArrowLeft :size="16" />
          Kembali
        </button>

        <div class="page-header-row">
          <div>
            <h1>Detail Pelanggaran</h1>
            <p>Informasi lengkap mengenai pelanggaran siswa.</p>
          </div>

          <div class="header-actions">
            <button
              v-if="violation?.status !== 'dibatalkan'"
              type="button"
              class="edit-btn"
              @click="goToEdit"
            >
              <Pencil :size="15" />
              Edit
            </button>

            <button
              v-if="violation?.status !== 'dibatalkan'"
              type="button"
              class="cancel-btn"
              @click="openCancelModal"
            >
              <Ban :size="15" />
              Batalkan
            </button>
          </div>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="loading-state">
        <Loader2 :size="18" class="loading-icon" />
        Memuat detail pelanggaran...
      </div>

      <!-- Error -->
      <div v-else-if="error" class="error-box">
        <CircleAlert :size="18" />

        <div>
          <strong>Gagal memuat data</strong>
          <div>{{ error }}</div>
        </div>
      </div>

      <!-- Content -->
      <template v-else-if="violation">
        <!-- Cancelled Alert -->
        <div v-if="violation.status === 'dibatalkan'" class="cancelled-alert">
          <Ban :size="18" />

          <div>
            <strong>Pelanggaran dibatalkan</strong>

            <span>
              Pelanggaran ini sudah dibatalkan dan tidak dapat diubah.
            </span>

            <span v-if="violation.cancelReason">
              <strong>Alasan:</strong>
              {{ violation.cancelReason }}
            </span>
          </div>
        </div>

        <div class="detail-grid">
          <!-- Main Content -->
          <div class="main-content">
            <!-- Student -->
            <div class="detail-card">
              <div class="card-header">
                <h2>Informasi Siswa</h2>
              </div>

              <div class="card-body">
                <div class="student-info">
                  <div class="student-avatar">
                    <User :size="20" />
                  </div>

                  <div>
                    <strong>{{ violation.studentName }}</strong>
                    <span>NIS: {{ violation.nis }}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Violation Detail -->
            <div class="detail-card">
              <div class="card-header">
                <h2>Informasi Pelanggaran</h2>
              </div>

              <div class="card-body">
                <div class="info-grid">
                  <!-- Violation -->
                  <div class="info-item full">
                    <span class="info-label">Jenis Pelanggaran</span>

                    <div class="info-value strong">
                      {{ violation.violationName }}
                    </div>
                  </div>

                  <!-- Category -->
                  <div class="info-item">
                    <span class="info-label">Kategori</span>

                    <span
                      class="category-badge"
                      :class="categoryClass(violation.category)"
                    >
                      {{ capitalize(violation.category) }}
                    </span>
                  </div>

                  <!-- Points -->
                  <div class="info-item">
                    <span class="info-label">Poin</span>

                    <div class="info-value points">
                      {{ violation.points }}
                      <span>poin</span>
                    </div>
                  </div>

                  <!-- Date -->
                  <div class="info-item">
                    <span class="info-label">Tanggal Kejadian</span>

                    <div class="info-value">
                      {{ formatDate(violation.date) }}
                    </div>
                  </div>

                  <!-- Status -->
                  <div class="info-item">
                    <span class="info-label">Status</span>

                    <span
                      class="status-badge"
                      :class="statusClass(violation.status)"
                    >
                      {{ formatStatus(violation.status) }}
                    </span>
                  </div>

                  <!-- Description -->
                  <div class="info-item full">
                    <span class="info-label">Keterangan</span>

                    <div
                      class="description-box"
                      :class="{ empty: !violation.description }"
                    >
                      {{ violation.description || "Tidak ada keterangan." }}
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Handling -->
            <div class="detail-card">
              <div class="card-header">
                <h2>Penanganan</h2>
              </div>

              <div class="card-body">
                <div class="handling-text">
                  {{
                    violation.status === "dibatalkan"
                      ? "Pelanggaran ini tidak memiliki penanganan aktif karena sudah dibatalkan."
                      : "Informasi penanganan akan tersedia apabila pelanggaran mencapai threshold penanganan."
                  }}
                </div>
              </div>
            </div>

            <!-- Cancellation -->
            <div v-if="violation.status === 'dibatalkan'" class="detail-card">
              <div class="card-header">
                <h2>Informasi Pembatalan</h2>
              </div>

              <div class="card-body">
                <div class="info-grid">
                  <div class="info-item full">
                    <span class="info-label">Alasan Pembatalan</span>

                    <div class="cancel-reason">
                      {{ violation.cancelReason || "-" }}
                    </div>
                  </div>

                  <div class="info-item">
                    <span class="info-label">Dibatalkan Oleh</span>

                    <div class="info-value">
                      {{ violation.cancelledBy || "-" }}
                    </div>
                  </div>

                  <div class="info-item">
                    <span class="info-label">Waktu Pembatalan</span>

                    <div class="info-value">
                      {{ formatDateTime(violation.cancelledAt) }}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="sidebar">
            <!-- Status -->
            <div class="detail-card">
              <div class="card-header">
                <h2>Status</h2>
              </div>

              <div class="card-body">
                <div class="status-list">
                  <div class="status-item">
                    <span class="info-label">Status Pelanggaran</span>

                    <span
                      class="status-badge"
                      :class="statusClass(violation.status)"
                    >
                      {{ formatStatus(violation.status) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Recorded Information -->
            <div class="detail-card">
              <div class="card-header">
                <h2>Informasi Pencatatan</h2>
              </div>

              <div class="card-body">
                <div class="record-list">
                  <div class="record-item">
                    <span class="info-label">Dicatat Oleh</span>

                    <strong>
                      {{ violation.recordedBy || "-" }}
                    </strong>
                  </div>

                  <div class="record-item">
                    <span class="info-label">Dibuat Pada</span>

                    <strong>
                      {{ formatDateTime(violation.createdAt) }}
                    </strong>
                  </div>

                  <div v-if="violation.updatedAt" class="record-item">
                    <span class="info-label">Terakhir Diperbarui</span>

                    <strong>
                      {{ formatDateTime(violation.updatedAt) }}
                    </strong>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>

      <!-- Cancel Modal -->
      <div
        v-if="cancelModal.open"
        class="modal-overlay"
        @click.self="closeCancelModal"
      >
        <div class="cancel-modal">
          <div class="modal-header">
            <div>
              <h2>Batalkan Pelanggaran</h2>

              <p>Masukkan alasan pembatalan pelanggaran.</p>
            </div>

            <button
              type="button"
              class="close-btn"
              :disabled="cancelModal.loading"
              @click="closeCancelModal"
            >
              <X :size="16" />
            </button>
          </div>

          <div class="modal-content">
            <div class="selected-violation">
              <strong>
                {{ violation?.violationName }}
              </strong>

              <span>
                {{ violation?.studentName }}
                ·
                {{ violation?.nis }}
              </span>
            </div>

            <div class="form-group">
              <label for="cancelReason"> Alasan Pembatalan </label>

              <textarea
                id="cancelReason"
                v-model="cancelModal.reason"
                rows="4"
                maxlength="1000"
                placeholder="Masukkan alasan pembatalan..."
                :disabled="cancelModal.loading"
              />

              <div class="field-hint">{{ cancelModal.reason.length }}/1000</div>
            </div>

            <div v-if="cancelModal.error" class="modal-error">
              {{ cancelModal.error }}
            </div>
          </div>

          <div class="modal-footer">
            <button
              type="button"
              class="modal-close-btn"
              :disabled="cancelModal.loading"
              @click="closeCancelModal"
            >
              Batal
            </button>

            <button
              type="button"
              class="modal-cancel-btn"
              :disabled="cancelModal.loading || !cancelModal.reason.trim()"
              @click="cancelViolation"
            >
              <Loader2
                v-if="cancelModal.loading"
                :size="14"
                class="loading-icon"
              />

              <Ban v-else :size="14" />

              {{
                cancelModal.loading ? "Membatalkan..." : "Batalkan Pelanggaran"
              }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  ArrowLeft,
  Ban,
  CircleAlert,
  Loader2,
  Pencil,
  User,
  X,
} from "lucide-vue-next";
import api from "../../../utils/api";
import AppLayout from "../../../layouts/AppLayout.vue";

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const error = ref("");
const violation = ref(null);

const cancelModal = reactive({
  open: false,
  loading: false,
  reason: "",
  error: "",
});

const unwrapData = (response) => {
  const data = response?.data?.data ?? response?.data;

  if (Array.isArray(data)) {
    return data[0] ?? null;
  }

  if (Array.isArray(data?.data)) {
    return data.data[0] ?? null;
  }

  return data || null;
};

const normalizeViolation = (data) => ({
  id: data.id,

  studentName:
    data.student?.user?.name ||
    data.student?.name ||
    data.student?.nama ||
    "Siswa",

  nis: data.student?.nis || "-",

  violationName:
    data.category?.nama_pelanggaran ||
    data.category?.name ||
    data.category?.nama ||
    data.category?.nama_kategori ||
    "Pelanggaran",

  category:
    data.category?.kategori ||
    data.category?.category ||
    data.category?.tingkat ||
    "ringan",

  points: Number(data.poin_tercatat ?? data.category?.poin ?? data.points ?? 0),

  date: data.tanggal_kejadian || data.date || null,

  description: data.keterangan || data.description || "",

  status: data.status || "aktif",

  recordedBy: data.staff?.user?.name || data.staff?.name || "-",

  createdAt: data.created_at || data.createdAt || null,

  updatedAt: data.updated_at || data.updatedAt || null,

  cancelReason: data.cancel_reason || data.cancelReason || null,

  cancelledBy:
    data.cancelled_by?.name ||
    data.cancelledBy?.name ||
    data.cancelledBy?.user?.name ||
    null,

  cancelledAt: data.cancelled_at || data.cancelledAt || null,
});

const fetchViolation = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await api.get(`/staff/violations/${route.params.id}`);

    const data = unwrapData(response);

    if (!data) {
      throw new Error("Data pelanggaran tidak ditemukan.");
    }

    violation.value = normalizeViolation(data);
  } catch (err) {
    console.error("Gagal mengambil detail pelanggaran:", err);

    error.value =
      err?.response?.data?.message ||
      err?.message ||
      "Gagal mengambil detail pelanggaran.";
  } finally {
    loading.value = false;
  }
};

const goBack = () => {
  router.push("/staf/pelanggaran");
};

const goToEdit = () => {
  router.push(`/staf/pelanggaran/${route.params.id}/edit`);
};

const openCancelModal = () => {
  cancelModal.open = true;
  cancelModal.loading = false;
  cancelModal.reason = "";
  cancelModal.error = "";
};

const closeCancelModal = () => {
  if (cancelModal.loading) {
    return;
  }

  cancelModal.open = false;
  cancelModal.reason = "";
  cancelModal.error = "";
};

const cancelViolation = async () => {
  if (!violation.value) {
    return;
  }

  const reason = cancelModal.reason.trim();

  if (!reason) {
    cancelModal.error = "Alasan pembatalan wajib diisi.";
    return;
  }

  cancelModal.loading = true;
  cancelModal.error = "";

  try {
    const response = await api.post(
      `/staff/violations/${violation.value.id}/cancel`,
      {
        cancel_reason: reason,
      },
    );

    const data = unwrapData(response);

    if (data) {
      violation.value = normalizeViolation(data);
    } else {
      await fetchViolation();
    }

    cancelModal.open = false;
    cancelModal.reason = "";
    cancelModal.error = "";

    window.alert("Pelanggaran berhasil dibatalkan.");
  } catch (err) {
    console.error("Gagal membatalkan pelanggaran:", err);

    cancelModal.error =
      err?.response?.data?.message || "Gagal membatalkan pelanggaran.";
  } finally {
    cancelModal.loading = false;
  }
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

const formatDateTime = (date) => {
  if (!date) {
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
    hour: "2-digit",
    minute: "2-digit",
  }).format(parsedDate);
};

const capitalize = (value) => {
  if (!value) {
    return "-";
  }

  return value.charAt(0).toUpperCase() + value.slice(1);
};

const formatStatus = (status) => {
  const labels = {
    aktif: "Aktif",
    dibatalkan: "Dibatalkan",
  };

  return (
    labels[status] || capitalize(String(status || "").replaceAll("_", " "))
  );
};

const categoryClass = (category) => {
  switch (category) {
    case "ringan":
      return "light";

    case "sedang":
      return "medium";

    case "berat":
      return "heavy";

    default:
      return "";
  }
};

const statusClass = (status) => {
  switch (status) {
    case "aktif":
      return "active";

    case "dibatalkan":
      return "cancelled";

    default:
      return "";
  }
};

onMounted(() => {
  fetchViolation();
});
</script>

<style scoped>
/* =========================
   PAGE HEADER
========================= */

.page-header {
  margin-bottom: 20px;
}

.page-header-row {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
}

.page-header h1 {
  margin: 0;
  color: #0f172a;
  font-size: 25px;
}

.page-header p {
  margin: 5px 0 0;
  color: #94a3b8;
  font-size: 12px;
}

.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;

  margin-bottom: 14px;

  border: none;
  background: transparent;

  color: #94a3b8;

  font-size: 11px;
  font-weight: 600;

  cursor: pointer;

  transition: color 0.2s ease;
}

.back-btn:hover {
  color: #2563eb;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 7px;
}

.edit-btn,
.cancel-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;

  height: 36px;

  padding: 0 13px;

  border-radius: 9px;

  font-size: 11px;
  font-weight: 600;

  cursor: pointer;

  transition: all 0.2s ease;
}

.edit-btn {
  border: 1px solid #e2e8f0;

  background: white;

  color: #475569;
}

.edit-btn:hover {
  background: #f8fafc;
  color: #2563eb;
}

.cancel-btn {
  border: 1px solid #dc2626;

  background: #dc2626;

  color: white;
}

.cancel-btn:hover {
  background: #b91c1c;
}

/* =========================
   CANCELLED ALERT
========================= */

.cancelled-alert {
  display: flex;
  align-items: flex-start;
  gap: 10px;

  margin-bottom: 18px;

  padding: 13px 15px;

  border: 1px solid #fecaca;
  border-radius: 10px;

  background: #fef2f2;

  color: #dc2626;
}

.cancelled-alert > svg {
  flex-shrink: 0;
  margin-top: 1px;
}

.cancelled-alert strong {
  display: block;

  margin-bottom: 3px;

  color: #b91c1c;

  font-size: 11px;
}

.cancelled-alert span {
  display: block;

  color: #dc2626;

  font-size: 10px;

  line-height: 1.6;
}

.cancelled-alert span strong {
  display: inline;

  margin: 0;

  font-size: inherit;
}

/* =========================
   CONTENT GRID
========================= */

.detail-grid {
  display: grid;

  grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);

  gap: 18px;
}

.main-content,
.sidebar {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

/* =========================
   CARD
========================= */

.detail-card {
  overflow: hidden;

  background: white;

  border: 1px solid #e8edf5;
  border-radius: 16px;

  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
}

.card-header {
  padding: 15px 18px;

  border-bottom: 1px solid #eef2f7;
}

.card-header h2 {
  margin: 0;

  color: #1e293b;

  font-size: 13px;
  font-weight: 700;
}

.card-header p {
  margin: 4px 0 0;

  color: #94a3b8;

  font-size: 10px;
}

.card-body {
  padding: 18px;
}

/* =========================
   STUDENT
========================= */

.student-info {
  display: flex;
  align-items: center;
  gap: 11px;
}

.student-avatar {
  width: 42px;
  height: 42px;

  display: flex;
  align-items: center;
  justify-content: center;

  flex-shrink: 0;

  border-radius: 11px;

  background: #eff6ff;
  color: #2563eb;
}

.student-info strong {
  display: block;

  color: #1e293b;

  font-size: 12px;
}

.student-info span {
  display: block;

  margin-top: 4px;

  color: #94a3b8;

  font-size: 10px;
}

/* =========================
   DETAIL GRID
========================= */

.info-grid {
  display: grid;

  grid-template-columns: repeat(2, 1fr);

  gap: 18px;
}

.info-item {
  min-width: 0;
}

.info-item.full {
  grid-column: 1 / -1;
}

.info-label {
  display: block;

  margin-bottom: 6px;

  color: #94a3b8;

  font-size: 9px;
  font-weight: 700;

  letter-spacing: 0.8px;
  text-transform: uppercase;
}

.info-value {
  color: #334155;

  font-size: 11px;
  line-height: 1.6;
}

.info-value.strong {
  color: #0f172a;

  font-size: 12px;
  font-weight: 700;
}

.info-value.points {
  color: #0f172a;

  font-size: 20px;
  font-weight: 700;
}

.info-value.points span {
  color: #94a3b8;

  font-size: 10px;
  font-weight: 400;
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

/* =========================
   DESCRIPTION
========================= */

.description-box {
  padding: 12px 14px;

  border-radius: 9px;

  background: #f8fafc;

  color: #475569;

  font-size: 11px;

  line-height: 1.7;

  white-space: pre-wrap;
}

.description-box.empty {
  color: #94a3b8;

  font-style: italic;
}

/* =========================
   HANDLING
========================= */

.handling-text {
  padding: 12px 14px;

  border: 1px solid #e0ecff;
  border-radius: 9px;

  background: #f8fbff;

  color: #64748b;

  font-size: 11px;

  line-height: 1.7;
}

/* =========================
   CANCELLATION
========================= */

.cancel-reason {
  padding: 12px 14px;

  border-radius: 9px;

  background: #fef2f2;

  color: #b91c1c;

  font-size: 11px;

  line-height: 1.7;

  white-space: pre-wrap;
}

/* =========================
   SIDEBAR
========================= */

.status-list,
.record-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.status-item,
.record-item {
  display: flex;
  flex-direction: column;
}

.record-item strong,
.status-item strong {
  display: block;

  margin-top: 5px;

  color: #334155;

  font-size: 11px;

  line-height: 1.5;
}

/* =========================
   LOADING
========================= */

.loading-state {
  min-height: 350px;

  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;

  background: white;

  border: 1px solid #e8edf5;
  border-radius: 16px;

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
   ERROR
========================= */

.error-box {
  display: flex;
  align-items: flex-start;
  gap: 9px;

  padding: 13px 15px;

  border: 1px solid #fecaca;
  border-radius: 10px;

  background: #fef2f2;

  color: #dc2626;

  font-size: 11px;
}

.error-box > svg {
  flex-shrink: 0;
  margin-top: 1px;
}

.error-box strong {
  display: block;

  margin-bottom: 3px;

  color: #b91c1c;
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

  flex-shrink: 0;

  border: none;
  border-radius: 8px;

  background: #f8fafc;

  color: #64748b;

  cursor: pointer;

  transition: all 0.2s ease;
}

.close-btn:hover:not(:disabled) {
  background: #f1f5f9;
  color: #334155;
}

.close-btn:disabled {
  cursor: not-allowed;
  opacity: 0.5;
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

  min-height: 100px;

  resize: vertical;

  padding: 10px;

  border: 1px solid #e2e8f0;
  border-radius: 9px;

  outline: none;

  background: white;

  color: #334155;

  font-family: inherit;

  font-size: 11px;

  line-height: 1.6;

  transition: all 0.2s ease;
}

.form-group textarea::placeholder {
  color: #94a3b8;
}

.form-group textarea:focus {
  border-color: #60a5fa;

  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.07);
}

.form-group textarea:disabled {
  background: #f8fafc;

  cursor: not-allowed;

  opacity: 0.7;
}

.field-hint {
  align-self: flex-end;

  margin-top: -2px;

  color: #94a3b8;

  font-size: 9px;
}

.modal-error {
  margin-top: 10px;

  color: #dc2626;

  font-size: 10px;

  line-height: 1.5;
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

  min-height: 35px;

  border: none;
  border-radius: 8px;

  padding: 9px 13px;

  font-size: 10px;
  font-weight: 600;

  cursor: pointer;

  transition: all 0.2s ease;
}

.modal-close-btn {
  background: #f1f5f9;
  color: #475569;
}

.modal-close-btn:hover:not(:disabled) {
  background: #e2e8f0;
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

@media (max-width: 900px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 650px) {
  .page-header-row {
    align-items: flex-start;
    flex-direction: column;
    gap: 14px;
  }

  .header-actions {
    width: 100%;
  }

  .edit-btn,
  .cancel-btn {
    flex: 1;
  }

  .info-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }

  .info-item.full {
    grid-column: auto;
  }

  .card-body {
    padding: 16px;
  }

  .modal-overlay {
    padding: 12px;
  }

  .modal-footer {
    flex-direction: column-reverse;
  }

  .modal-close-btn,
  .modal-cancel-btn {
    width: 100%;
  }
}
</style>
