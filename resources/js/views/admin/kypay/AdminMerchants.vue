<template>
  <div class="card">
    <div class="card-header border-0 pt-6">
      <div class="card-title d-flex gap-4 flex-wrap">
        <!-- Search -->
        <div class="d-flex align-items-center position-relative my-1">
          <i class="bi bi-search position-absolute ms-4 fs-4 text-muted"></i>
          <input
            v-model="searchQuery"
            type="text"
            class="form-control form-control-solid w-250px ps-12"
            placeholder="Cari merchant / kode..."
            @input="filterMerchants"
          />
        </div>

        <!-- Filter Kategori -->
        <select v-model="selectedCategory" class="form-select form-select-solid w-200px my-1" @change="fetchMerchants">
          <option value="">Semua Kategori</option>
          <option v-for="cat in categories" :key="cat.id" :value="cat.id">
            {{ cat.name }}
          </option>
        </select>
      </div>

      <div class="card-toolbar">
        <button class="btn btn-primary" @click="openCreate">
          <i class="bi bi-plus-lg me-2"></i> Tambah Merchant
        </button>
      </div>
    </div>

    <div class="card-body pt-0">
      <div v-if="loading" class="text-center py-15">
        <span class="spinner-border text-primary"></span>
      </div>

      <div v-else class="row g-5">
        <div v-for="m in filteredMerchants" :key="m.id" class="col-12 col-md-6 col-lg-4">
          <div class="card border h-100" :class="!m.is_active ? 'opacity-50' : ''">
            <div class="card-body p-6">
              <div class="d-flex justify-content-between align-items-start mb-4">
                <div class="d-flex align-items-center gap-3">
                  <div class="symbol symbol-50px flex-shrink-0">
                    <img
                      v-if="m.logo_url"
                      :src="m.logo_url"
                      alt=""
                      class="rounded-circle object-fit-contain w-50px h-50px p-1"
                      style="border: 2px solid #e4e6ef; background: #fff;"
                    />
                    <span v-else class="symbol-label bg-light-primary fw-bolder fs-4 text-primary">
                      {{ m.name.charAt(0) }}
                    </span>
                  </div>
                  <div>
                    <div class="fw-bolder fs-5">{{ m.name }}</div>
                    <span class="badge badge-light fs-8 me-1">{{ m.code }}</span>
                    <span
                      v-if="m.category"
                      class="badge text-white fs-8"
                      :style="{ backgroundColor: m.category.color_hex || '#1A5CDB' }"
                    >
                      {{ m.category.name }}
                    </span>
                  </div>
                </div>

                <div class="d-flex flex-column align-items-end gap-1">
                  <span class="badge" :class="m.is_active ? 'badge-light-success' : 'badge-light-danger'">
                    {{ m.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                  <span v-if="m.is_featured" class="badge badge-light-warning fs-9">
                    <i class="bi bi-star-fill text-warning me-1"></i> Populer
                  </span>
                </div>
              </div>

              <!-- Input Config Info -->
              <div class="bg-light rounded p-3 mb-4 fs-8">
                <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Jenis Input:</span>
                  <span class="fw-bold">{{ formatInputType(m.input_type) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Label Field:</span>
                  <span class="fw-bold">{{ m.input_label }}</span>
                </div>
                <div class="d-flex justify-content-between">
                  <span class="text-muted">Cek Tagihan (Inquiry):</span>
                  <span class="badge" :class="m.has_inquiry ? 'badge-light-info' : 'badge-light'">
                    {{ m.has_inquiry ? 'Ya' : 'Tidak' }}
                  </span>
                </div>
              </div>

              <div class="d-flex gap-2">
                <button class="btn btn-sm btn-light-primary flex-grow-1" @click="openEdit(m)">
                  <i class="bi bi-pencil me-1"></i> Edit
                </button>
                <button class="btn btn-sm btn-light-danger" @click="deleteMerchant(m)">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <div v-if="filteredMerchants.length === 0" class="col-12 text-center py-10">
          <i class="bi bi-shop fs-3x text-muted mb-4 d-block"></i>
          <div class="text-muted">Tidak ada merchant ditemukan</div>
        </div>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="formModal" class="modal fade show d-block" style="background:rgba(0,0,0,0.5)" @click.self="formModal = false">
      <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ editingId ? 'Edit' : 'Tambah' }} Merchant</h5>
            <button class="btn-close" @click="formModal = false"></button>
          </div>
          <div class="modal-body">
            <div v-if="errorMsg" class="alert alert-danger mb-4">{{ errorMsg }}</div>

            <div class="row g-4">
              <!-- Kategori -->
              <div class="col-12 col-md-6">
                <label class="form-label required fw-bold">Kategori Merchant</label>
                <select v-model="form.merchant_category_id" class="form-select">
                  <option value="" disabled>Pilih Kategori</option>
                  <option v-for="c in categories" :key="c.id" :value="c.id">
                    {{ c.name }}
                  </option>
                </select>
              </div>

              <!-- Kode -->
              <div class="col-12 col-md-6">
                <label class="form-label required fw-bold">Kode Unik (e.g. ML, PLN, TELKOMSEL)</label>
                <input v-model="form.code" type="text" class="form-control text-uppercase" placeholder="KODE" />
              </div>

              <!-- Nama Merchant -->
              <div class="col-12">
                <label class="form-label required fw-bold">Nama Merchant</label>
                <input v-model="form.name" type="text" class="form-control" placeholder="e.g. Mobile Legends, PLN Pascabayar" />
              </div>

              <!-- Logo File -->
              <div class="col-12">
                <label class="form-label fw-bold">Logo Merchant</label>
                <div class="d-flex align-items-center gap-4">
                  <div class="symbol symbol-65px flex-shrink-0">
                    <img
                      v-if="logoPreview"
                      :src="logoPreview"
                      alt="Preview"
                      class="rounded-circle object-fit-contain w-65px h-65px p-1"
                      style="border: 2px solid #e4e6ef; background: #fff;"
                    />
                    <span v-else class="symbol-label bg-light-secondary">
                      <i class="bi bi-image fs-2 text-muted"></i>
                    </span>
                  </div>
                  <div>
                    <input
                      ref="logoInput"
                      type="file"
                      accept="image/*"
                      class="form-control form-control-sm mb-2"
                      @change="onLogoChange"
                    />
                    <button
                      v-if="logoPreview"
                      type="button"
                      class="btn btn-sm btn-light-danger py-1 px-3"
                      @click="removeLogo"
                    >
                      <i class="bi bi-trash me-1"></i> Hapus Logo
                    </button>
                  </div>
                </div>
              </div>

              <!-- Konfigurasi Input Form Flutter -->
              <div class="col-12"><hr class="my-1" /><h6 class="fw-bold text-primary">Konfigurasi Form Input Aplikasi</h6></div>

              <div class="col-12 col-md-6">
                <label class="form-label required fw-bold">Jenis Input</label>
                <select v-model="form.input_type" class="form-select">
                  <option value="phone_number">Nomor HP / Seluler</option>
                  <option value="game_id">User ID Game</option>
                  <option value="customer_number">ID Pelanggan (PLN/PDAM)</option>
                  <option value="account_number">Nomor Akun / Virtual</option>
                </select>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label required fw-bold">Label Input</label>
                <input v-model="form.input_label" type="text" class="form-control" placeholder="e.g. Nomor HP, User ID" />
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label required fw-bold">Hint / Placeholder</label>
                <input v-model="form.input_hint" type="text" class="form-control" placeholder="e.g. 08xx..., Masukkan ID Game" />
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label fw-bold">Prefix Tetap (Opsional)</label>
                <input v-model="form.input_prefix" type="text" class="form-control" placeholder="e.g. 08, 62" />
              </div>

              <div class="col-6 col-md-3">
                <label class="form-label fw-bold">Min Panjang</label>
                <input v-model.number="form.input_min_length" type="number" class="form-control" />
              </div>

              <div class="col-6 col-md-3">
                <label class="form-label fw-bold">Max Panjang</label>
                <input v-model.number="form.input_max_length" type="number" class="form-control" />
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label fw-bold">Urutan Tampil (Sort Order)</label>
                <input v-model.number="form.sort_order" type="number" class="form-control" />
              </div>

              <!-- Options Checkboxes -->
              <div class="col-12"><hr class="my-1" /></div>

              <div class="col-12 col-md-4">
                <div class="form-check form-switch">
                  <input v-model="form.has_inquiry" type="checkbox" class="form-check-input" id="hasInquiryCheck" />
                  <label class="form-check-label fw-bold" for="hasInquiryCheck">Perlu Cek Tagihan</label>
                </div>
                <div class="form-text fs-9">Aktifkan untuk tagihan pascabayar / PDAM</div>
              </div>

              <div class="col-12 col-md-4">
                <div class="form-check form-switch">
                  <input v-model="form.is_featured" type="checkbox" class="form-check-input" id="isFeaturedCheck" />
                  <label class="form-check-label fw-bold" for="isFeaturedCheck">Merchant Unggulan</label>
                </div>
                <div class="form-text fs-9">Tampil di bagian Populer di beranda</div>
              </div>

              <div class="col-12 col-md-4">
                <div class="form-check form-switch">
                  <input v-model="form.is_active" type="checkbox" class="form-check-input" id="isMerchantActiveCheck" />
                  <label class="form-check-label fw-bold" for="isMerchantActiveCheck">Status Aktif</label>
                </div>
                <div class="form-text fs-9">Bisa diakses dan ditransaksikan</div>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button class="btn btn-light" @click="formModal = false">Batal</button>
            <button class="btn btn-primary" :disabled="actionLoading" @click="submitForm">
              <span v-if="actionLoading" class="spinner-border spinner-border-sm me-2"></span>
              {{ editingId ? 'Simpan Perubahan' : 'Tambah Merchant' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from "vue";
import ApiService from "@/core/services/ApiService";

interface MerchantCategory {
  id: number;
  code: string;
  name: string;
  color_hex: string;
}

interface MerchantItem {
  id: number;
  merchant_category_id: number;
  code: string;
  name: string;
  logo_url: string | null;
  input_type: string;
  input_label: string;
  input_hint: string;
  input_prefix: string | null;
  input_min_length: number;
  input_max_length: number;
  has_inquiry: boolean;
  is_active: boolean;
  is_featured: boolean;
  sort_order: number;
  category: MerchantCategory | null;
}

const merchants = ref<MerchantItem[]>([]);
const categories = ref<MerchantCategory[]>([]);
const loading = ref(false);
const actionLoading = ref(false);
const searchQuery = ref("");
const selectedCategory = ref("");

const formModal = ref(false);
const editingId = ref<number | null>(null);
const errorMsg = ref("");

const logoFile = ref<File | null>(null);
const logoPreview = ref("");
const logoRemoved = ref(false);
const logoInput = ref<HTMLInputElement | null>(null);

const defaultForm = () => ({
  merchant_category_id: "" as any,
  code: "",
  name: "",
  input_type: "phone_number",
  input_label: "Nomor HP",
  input_hint: "08xxxxxxxxxx",
  input_prefix: "",
  input_min_length: 5,
  input_max_length: 20,
  has_inquiry: false,
  is_active: true,
  is_featured: false,
  sort_order: 0,
});

const form = ref(defaultForm());

const formatInputType = (type: string) => {
  switch (type) {
    case "phone_number": return "Nomor HP";
    case "game_id": return "ID Game";
    case "customer_number": return "ID Pelanggan";
    case "account_number": return "Nomor Akun";
    default: return type;
  }
};

const filteredMerchants = computed(() => {
  if (!searchQuery.value) return merchants.value;
  const q = searchQuery.value.toLowerCase();
  return merchants.value.filter(
    (m) => m.name.toLowerCase().includes(q) || m.code.toLowerCase().includes(q)
  );
});

const filterMerchants = () => {};

const onLogoChange = (e: Event) => {
  const file = (e.target as HTMLInputElement).files?.[0];
  if (!file) return;

  if (file.size > 2 * 1024 * 1024) {
    alert("Ukuran file logo maksimal 2MB.");
    return;
  }

  logoFile.value = file;
  logoPreview.value = URL.createObjectURL(file);
  logoRemoved.value = false;
};

const removeLogo = () => {
  logoFile.value = null;
  logoPreview.value = "";
  logoRemoved.value = true;
  if (logoInput.value) logoInput.value.value = "";
};

const fetchCategories = async () => {
  try {
    const { data } = await ApiService.get("admin/merchant-categories", "");
    categories.value = data.data;
  } catch (e: any) {
    console.error("Gagal mengambil kategori:", e);
  }
};

const fetchMerchants = async () => {
  loading.value = true;
  try {
    const params = selectedCategory.value ? `category_id=${selectedCategory.value}` : "";
    const { data } = await ApiService.get("admin/merchants", params);
    merchants.value = data.data;
  } catch (e: any) {
    console.error("Gagal mengambil merchant:", e);
  } finally {
    loading.value = false;
  }
};

const openCreate = () => {
  editingId.value = null;
  form.value = defaultForm();
  if (categories.value.length > 0) {
    form.value.merchant_category_id = categories.value[0].id;
  }
  logoFile.value = null;
  logoPreview.value = "";
  logoRemoved.value = false;
  errorMsg.value = "";
  formModal.value = true;
};

const openEdit = (m: MerchantItem) => {
  editingId.value = m.id;
  form.value = {
    merchant_category_id: m.merchant_category_id,
    code: m.code,
    name: m.name,
    input_type: m.input_type,
    input_label: m.input_label,
    input_hint: m.input_hint,
    input_prefix: m.input_prefix || "",
    input_min_length: m.input_min_length,
    input_max_length: m.input_max_length,
    has_inquiry: m.has_inquiry,
    is_active: m.is_active,
    is_featured: m.is_featured,
    sort_order: m.sort_order,
  };
  logoFile.value = null;
  logoPreview.value = m.logo_url ?? "";
  logoRemoved.value = false;
  errorMsg.value = "";
  formModal.value = true;
};

const submitForm = async () => {
  if (!form.value.name || !form.value.code || !form.value.merchant_category_id) {
    errorMsg.value = "Kategori, Nama, dan Kode Merchant wajib diisi.";
    return;
  }

  actionLoading.value = true;
  errorMsg.value = "";

  try {
    const formData = new FormData();

    Object.entries(form.value as Record<string, any>).forEach(([key, val]) => {
      if (val !== null && val !== undefined) {
        if (typeof val === "boolean") {
          formData.append(key, val ? "1" : "0");
        } else {
          formData.append(key, String(val));
        }
      }
    });

    if (logoFile.value) {
      formData.append("logo", logoFile.value);
    } else if (logoRemoved.value) {
      formData.append("remove_logo", "1");
    }

    if (editingId.value) {
      formData.append("_method", "PUT");
      await ApiService.post(`admin/merchants/${editingId.value}`, formData);
    } else {
      await ApiService.post("admin/merchants", formData);
    }

    formModal.value = false;
    await fetchMerchants();
  } catch (e: any) {
    errorMsg.value = e.response?.data?.message ?? "Terjadi kesalahan saat menyimpan merchant.";
  } finally {
    actionLoading.value = false;
  }
};

const deleteMerchant = async (m: MerchantItem) => {
  if (!confirm(`Hapus merchant "${m.name}"?`)) return;

  try {
    await ApiService.delete(`admin/merchants/${m.id}`);
    await fetchMerchants();
  } catch (e: any) {
    alert(e.response?.data?.message ?? "Gagal menghapus merchant.");
  }
};

onMounted(async () => {
  await fetchCategories();
  await fetchMerchants();
});
</script>
