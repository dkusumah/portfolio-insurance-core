<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex justify-content-between align-items-center">
          <h1 class="fs-3 fw-semibold my-2">{{ title }}</h1>
          <button type="button" class="btn btn-primary btn-sm" @click="openModal()">
            <i class="fa fa-plus me-1"></i> Add Item
          </button>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded">
        <div class="block-content p-0">
          <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>
          <table v-else class="table table-hover table-striped table-vcenter mb-0 fs-sm">
            <thead>
              <tr>
                <th>Code</th>
                <th>Name</th>
                <th v-if="resource === 'risk-types' || resource === 'causes-of-loss'">Risk Group</th>
                <th v-if="resource === 'currencies'">Symbol &amp; USD Rate</th>
                <th v-else>Description</th>
                <th>Active</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="row in rows" :key="row.id">
                <td><span class="badge bg-dark">{{ row.code }}</span></td>
                <td class="fw-semibold">{{ row.name }}</td>
                <td v-if="resource === 'risk-types' || resource === 'causes-of-loss'">{{ row.risk_group?.name || 'All' }}</td>
                <td v-if="resource === 'currencies'">{{ row.symbol }} &bull; {{ row.exchange_rate_to_usd }}</td>
                <td v-else>{{ row.description || '—' }}</td>
                <td>
                  <span class="badge" :class="row.is_active ? 'bg-success' : 'bg-secondary'">
                    {{ row.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-alt-primary me-1" @click="openModal(row)">Edit</button>
                  <button type="button" class="btn btn-sm btn-alt-danger" @click="removeRow(row)">Delete</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal d-block" style="background: rgba(0,0,0,.5);" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title text-white">{{ editingId ? 'Edit' : 'Create' }} {{ title }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="showModal = false"></button>
          </div>
          <form @submit.prevent="save">
            <div class="modal-body">
              <div v-if="formError" class="alert alert-danger py-2 fs-sm">{{ formError }}</div>
              <div class="mb-3">
                <label class="form-label">Code *</label>
                <input v-model="form.code" type="text" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label">Name *</label>
                <input v-model="form.name" type="text" class="form-control" required />
              </div>
              <div v-if="resource === 'risk-types' || resource === 'causes-of-loss'" class="mb-3">
                <label class="form-label">Insurance Type Group</label>
                <select v-model="form.risk_group_id" class="form-select" :required="resource === 'risk-types'">
                  <option value="">All / Unassigned</option>
                  <option v-for="rg in adminStore.master.riskGroups" :key="rg.id" :value="rg.id">{{ rg.name }}</option>
                </select>
              </div>
              <template v-if="resource === 'currencies'">
                <div class="row g-2 mb-3">
                  <div class="col-6">
                    <label class="form-label">Symbol *</label>
                    <input v-model="form.symbol" type="text" class="form-control" required />
                  </div>
                  <div class="col-6">
                    <label class="form-label">Rate to USD *</label>
                    <input v-model.number="form.exchange_rate_to_usd" type="number" step="0.000001" class="form-control" required />
                  </div>
                </div>
              </template>
              <div v-else class="mb-3">
                <label class="form-label">Description</label>
                <textarea v-model="form.description" class="form-control" rows="2"></textarea>
              </div>
              <div class="form-check">
                <input id="refActive" v-model="form.is_active" class="form-check-input" type="checkbox" />
                <label class="form-check-label" for="refActive">Active</label>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-alt-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary">Save</button>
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
import { extractErrorMessage } from '../utils/format';

const props = defineProps({
  resource: { type: String, required: true },
  title: { type: String, required: true },
});

const adminStore = useAdminStore();
const loading = ref(true);
const rows = ref([]);
const showModal = ref(false);
const editingId = ref(null);
const formError = ref('');

const form = reactive({
  code: '',
  name: '',
  risk_group_id: '',
  symbol: '$',
  exchange_rate_to_usd: 1,
  description: '',
  is_active: true,
});

async function load() {
  loading.value = true;
  try {
    const { data } = await api.get(`/admin/references/${props.resource}`);
    rows.value = data.data || [];
  } finally {
    loading.value = false;
  }
}

function openModal(row = null) {
  formError.value = '';
  if (row) {
    editingId.value = row.x_id || row.id;
    Object.assign(form, {
      code: row.code,
      name: row.name,
      risk_group_id: row.risk_group_id || '',
      symbol: row.symbol || '$',
      exchange_rate_to_usd: row.exchange_rate_to_usd || 1,
      description: row.description || '',
      is_active: Boolean(row.is_active),
    });
  } else {
    editingId.value = null;
    Object.assign(form, {
      code: '',
      name: '',
      risk_group_id: '',
      symbol: '$',
      exchange_rate_to_usd: 1,
      description: '',
      is_active: true,
    });
  }
  showModal.value = true;
}

async function save() {
  formError.value = '';
  try {
    const payload = { ...form, risk_group_id: form.risk_group_id || null };
    if (editingId.value) {
      await api.put(`/admin/references/${props.resource}/${editingId.value}`, payload);
    } else {
      await api.post(`/admin/references/${props.resource}`, payload);
    }
    showModal.value = false;
    await Promise.all([load(), adminStore.loadMaster()]);
  } catch (err) {
    formError.value = extractErrorMessage(err);
  }
}

async function removeRow(row) {
  if (!window.confirm(`Delete ${row.name}?`)) return;
  await api.delete(`/admin/references/${props.resource}/${row.x_id || row.id}`);
  await load();
}

watch(() => props.resource, () => load());
onMounted(async () => {
  await adminStore.loadMaster();
  await load();
});
</script>
