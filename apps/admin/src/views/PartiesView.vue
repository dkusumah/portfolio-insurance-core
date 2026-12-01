<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex justify-content-between align-items-center">
          <h1 class="fs-3 fw-semibold my-2">{{ title }}</h1>
          <button type="button" class="btn btn-primary btn-sm" @click="openModal()">
            <i class="fa fa-plus me-1"></i> Create Entity
          </button>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">{{ title }} Registry</h3>
          <div class="input-group input-group-sm" style="max-width: 280px;">
            <input v-model="search" type="text" class="form-control" placeholder="Search name, code, email..." @keyup.enter="load" />
            <button type="button" class="btn btn-alt-primary" @click="load"><i class="fa fa-search"></i></button>
          </div>
        </div>

        <div class="block-content p-0">
          <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>
          <div v-else class="table-responsive">
            <table class="table table-hover table-striped table-vcenter mb-0 fs-sm">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Name</th>
                  <th>Type</th>
                  <th>Country / City</th>
                  <th>Verification</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!items.length">
                  <td colspan="6" class="text-center text-muted py-4">No records found.</td>
                </tr>
                <tr v-for="item in items" :key="item.x_id">
                  <td><span class="badge bg-dark">{{ item.code }}</span></td>
                  <td>
                    <div class="fw-semibold d-flex align-items-center gap-1">
                      <span>{{ item.name }}</span>
                      <span v-if="item.is_verified" class="verified-badge"><i class="fa fa-certificate"></i><i class="fa fa-check"></i></span>
                    </div>
                    <div class="text-muted fs-xs">{{ item.email || '—' }}</div>
                  </td>
                  <td><span class="badge bg-info">{{ item.type }}</span></td>
                  <td>{{ item.city || '—' }}<span v-if="item.country">, {{ item.country.name }}</span></td>
                  <td>
                    <span class="badge text-uppercase" :class="statusBadgeClass(item.verification_status)">
                      {{ item.verification_status }}
                    </span>
                  </td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-alt-primary me-1" @click="openModal(item)">Edit</button>
                    <button type="button" class="btn btn-sm btn-alt-danger" @click="removeItem(item)">Delete</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <div v-if="showModal" class="modal d-block" style="background: rgba(0,0,0,.5);" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title text-white">{{ editingId ? 'Edit Entity' : 'Create Entity' }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="showModal = false"></button>
          </div>
          <form @submit.prevent="save">
            <div class="modal-body">
              <div v-if="formError" class="alert alert-danger py-2 fs-sm">{{ formError }}</div>
              <div class="row g-3">
                <div class="col-md-8">
                  <label class="form-label">Entity Name *</label>
                  <input v-model="form.name" type="text" class="form-control" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Code</label>
                  <input v-model="form.code" type="text" class="form-control" placeholder="Auto if empty" />
                </div>
                <div v-if="entityType === 'COUNTERPARTIES'" class="col-md-6">
                  <label class="form-label">Counterparty Type *</label>
                  <select v-model="form.type" class="form-select" required>
                    <option value="BROKER">BROKER</option>
                    <option value="UNDERWRITER">UNDERWRITER</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Country</label>
                  <select v-model="form.country_id" class="form-select">
                    <option value="">Select Country</option>
                    <option v-for="c in adminStore.master.countries" :key="c.id" :value="c.id">{{ c.name }}</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">City</label>
                  <input v-model="form.city" type="text" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email</label>
                  <input v-model="form.email" type="email" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Contact Person</label>
                  <input v-model="form.contact_name" type="text" class="form-control" />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-alt-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save' }}</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import api from '../api/client';
import { useAdminStore } from '../stores/admin';
import { extractErrorMessage, statusBadgeClass } from '../utils/format';

const props = defineProps({
  entityType: { type: String, required: true },
  title: { type: String, required: true },
});

const adminStore = useAdminStore();
const loading = ref(true);
const items = ref([]);
const search = ref('');
const showModal = ref(false);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');

const form = reactive({
  name: '',
  code: '',
  type: 'INSUREDPARTY',
  country_id: '',
  city: '',
  email: '',
  contact_name: '',
});

async function load() {
  loading.value = true;
  try {
    const { data } = await api.get('/admin/companies', {
      params: { type: props.entityType, search: search.value },
    });
    items.value = data.data.data || [];
  } finally {
    loading.value = false;
  }
}

function openModal(item = null) {
  formError.value = '';
  if (item) {
    editingId.value = item.x_id;
    Object.assign(form, {
      name: item.name,
      code: item.code,
      type: item.type,
      country_id: item.country_id || '',
      city: item.city || '',
      email: item.email || '',
      contact_name: item.contact_name || '',
    });
  } else {
    editingId.value = null;
    Object.assign(form, {
      name: '',
      code: '',
      type: props.entityType === 'COUNTERPARTIES' ? 'BROKER' : props.entityType,
      country_id: '',
      city: '',
      email: '',
      contact_name: '',
    });
  }
  showModal.value = true;
}

async function save() {
  saving.value = true;
  formError.value = '';
  try {
    const payload = { ...form, country_id: form.country_id || null };
    if (editingId.value) {
      await api.put(`/admin/companies/${editingId.value}`, payload);
    } else {
      await api.post('/admin/companies', payload);
    }
    showModal.value = false;
    await load();
  } catch (err) {
    formError.value = extractErrorMessage(err);
  } finally {
    saving.value = false;
  }
}

async function removeItem(item) {
  if (!window.confirm(`Delete ${item.name}?`)) return;
  await api.delete(`/admin/companies/${item.x_id}`);
  await load();
}

watch(() => props.entityType, () => {
  search.value = '';
  load();
});

onMounted(load);
</script>
