<template>
  <div class="card">
    <div class="card-header border-0 pt-6">
      <div class="card-title">
        <div class="d-flex align-items-center position-relative my-1">
          <i class="bi bi-search position-absolute ms-4 fs-4 text-muted"></i>
          <input
            v-model="searchQuery"
            type="text"
            class="form-control form-control-solid w-250px ps-12"
            placeholder="Cari kategori..."
            @input="filterCategories"
          />
        </div>
      </div>
      <div class="card-toolbar">
        <button class="btn btn-primary" @click="openCreate">
          <i class="bi bi-plus-lg me-2"></i> Tambah Kategori
        </button>
      </div>
    </div>

    <div class="card-body pt-0">
      <div v-if="loading" class="text-center py-15">
        <span class="spinner-border text-primary"></span>
      </div>

      <div v-else class="row g-5">
        <div v-for="cat in filteredCategories" :key="cat.id" class="col-12 col-md-6 col-lg-4">
          <div class="card border h-100" :class="!cat.is_active ? 'opacity-50' : ''">
            <div class="card-body p-6">
              <div class="d-flex justify-content-between align-items-start mb-4">
                <div class="d-flex align-items-center gap-3">
                  <div
                    class="w-45px h-45px rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm"
                    :style="{ backgroundColor: cat.color_hex || '#1A5CDB' }"
                  >
                    <i v-if="cat.icon_url && cat.icon_url.startsWith('bi-')" :class="cat.icon_url" class="fs-4"></i>
                    <span v-else class="fs-4">{{ cat.name.charAt(0).toUpperCase() }}</span>
                  </div>
                  <div>
                    <div class="fw-bolder fs-5">{{ cat.name }}</div>
                    <span class="badge badge-light fs-8">{{ cat.code }}</span>
                  </div>
                </div>
                <span class="badge" :class="cat.is_active ? 'badge-light-success' : 'badge-light-danger'">
                  {{ cat.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>

              <div class="d-flex justify-content-between text-muted fs-8 mb-4 border-top border-bottom py-2">
                <span>Total Merchant: <strong>{{ cat.merchants_count }}</strong></span>
                <span>Urutan: <strong>#{{ cat.sort_order }}</strong></span>
              </div>

              <div class="d-flex gap-2">
                <button class="btn btn-sm btn-light-primary flex-grow-1" @click="openEdit(cat)">
                  <i class="bi bi-pencil me-1"></i> Edit
                </button>
                <button class="btn btn-sm btn-light-danger" @click="deleteCategory(cat)">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <div v-if="filteredCategories.length === 0" class="col-12 text-center py-10">
          <i class="bi bi-grid-3x3-gap fs-3x text-muted mb-4 d-block"></i>
          <div class="text-muted">Tidak ada kategori ditemukan</div>
        </div>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="formModal" class="modal fade show d-block" style="background:rgba(0,0,0,0.5)" @click.self="formModal = false">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ editingId ? 'Edit' : 'Tambah' }} Kategori Merchant</h5>
            <button class="btn-close" @click="formModal = false"></button>
          </div>
          <div class="modal-body">
            <div v-if="errorMsg" class="alert alert-danger mb-4">{{ errorMsg }}</div>

            <div class="mb-4">
              <label class="form-label required fw-bold">Nama Kategori</label>
              <input v-model="form.name" type="text" class="form-control" placeholder="e.g. Game, Pulsa & Data" />
            </div>

            <div class="mb-4">
              <label class="form-label required fw-bold">Kode Slug (Unik)</label>
              <input v-model="form.code" type="text" class="form-control" placeholder="e.g. game, pulsa, tagihan" />
            </div>

            <div class="mb-4">
              <label class="form-label fw-bold">Warna Tema (HEX)</label>
              <div class="d-flex align-items-center gap-3">
                <input v-model="form.color_hex" type="color" class="form-control form-control-color" />
                <input v-model="form.color_hex" type="text" class="form-control" placeholder="#1A5CDB" />
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label fw-bold">Ikon Class / URL</label>
              <input v-model="form.icon_url" type="text" class="form-control" placeholder="e.g. bi-controller atau URL gambar" />
              <div class="form-text">Gunakan icon Bootstrap Icons (misal: bi-controller, bi-phone) atau URL gambar.</div>
            </div>

            <div class="row g-4 mb-4">
              <div class="col-6">
                <label class="form-label fw-bold">Urutan Tampil</label>
                <input v-model.number="form.sort_order" type="number" class="form-control" />
              </div>
              <div class="col-6 d-flex align-items-center pt-6">
                <div class="form-check form-switch">
                  <input v-model="form.is_active" type="checkbox" class="form-check-input" id="isActiveCheck" />
                  <label class="form-check-label fw-bold" for="isActiveCheck">Status Aktif</label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-light" @click="formModal = false">Batal</button>
            <button class="btn btn-primary" :disabled="actionLoading" @click="submitForm">
              <span v-if="actionLoading" class="spinner-border spinner-border-sm me-2"></span>
              {{ editingId ? 'Simpan Perubahan' : 'Tambah Kategori' }}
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

interface Category {
  id: number;
  code: string;
  name: string;
  icon_url: string | null;
  color_hex: string;
  is_active: boolean;
  sort_order: number;
  merchants_count: number;
}

const categories = ref<Category[]>([]);
const loading = ref(false);
const actionLoading = ref(false);
const searchQuery = ref("");
const formModal = ref(false);
const editingId = ref<number | null>(null);
const errorMsg = ref("");

const defaultForm = () => ({
  name: "",
  code: "",
  color_hex: "#1A5CDB",
  icon_url: "",
  sort_order: 0,
  is_active: true,
});

const form = ref(defaultForm());

const filteredCategories = computed(() => {
  if (!searchQuery.value) return categories.value;
  const q = searchQuery.value.toLowerCase();
  return categories.value.filter(
    (c) => c.name.toLowerCase().includes(q) || c.code.toLowerCase().includes(q)
  );
});

const filterCategories = () => {};

const fetchCategories = async () => {
  loading.value = true;
  try {
    const { data } = await ApiService.get("admin/merchant-categories", "");
    categories.value = data.data;
  } catch (e: any) {
    console.error("Gagal memuat kategori:", e);
  } finally {
    loading.value = false;
  }
};

const openCreate = () => {
  editingId.value = null;
  form.value = defaultForm();
  errorMsg.value = "";
  formModal.value = true;
};

const openEdit = (cat: Category) => {
  editingId.value = cat.id;
  form.value = {
    name: cat.name,
    code: cat.code,
    color_hex: cat.color_hex || "#1A5CDB",
    icon_url: cat.icon_url || "",
    sort_order: cat.sort_order,
    is_active: cat.is_active,
  };
  errorMsg.value = "";
  formModal.value = true;
};

const submitForm = async () => {
  if (!form.value.name || !form.value.code) {
    errorMsg.value = "Nama dan Kode Kategori wajib diisi.";
    return;
  }

  actionLoading.value = true;
  errorMsg.value = "";

  try {
    if (editingId.value) {
      await ApiService.put(`admin/merchant-categories/${editingId.value}`, form.value);
    } else {
      await ApiService.post("admin/merchant-categories", form.value);
    }
    formModal.value = false;
    await fetchCategories();
  } catch (e: any) {
    errorMsg.value = e.response?.data?.message ?? "Terjadi kesalahan saat menyimpan kategori.";
  } finally {
    actionLoading.value = false;
  }
};

const deleteCategory = async (cat: Category) => {
  if (!confirm(`Hapus kategori "${cat.name}"?`)) return;

  try {
    await ApiService.delete(`admin/merchant-categories/${cat.id}`);
    await fetchCategories();
  } catch (e: any) {
    alert(e.response?.data?.message ?? "Gagal menghapus kategori.");
  }
};

onMounted(fetchCategories);
</script>
