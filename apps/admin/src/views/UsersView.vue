<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex justify-content-between align-items-center">
          <h1 class="fs-3 fw-semibold my-2">{{ title }}</h1>
          <button type="button" class="btn btn-primary btn-sm" @click="openModal()">
            <i class="fa fa-user-plus me-1"></i> New User
          </button>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">{{ title }}</h3>
          <div class="input-group input-group-sm" style="max-width: 260px;">
            <input v-model="search" type="text" class="form-control" placeholder="Search name or email..." @keyup.enter="load" />
            <button type="button" class="btn btn-alt-primary" @click="load"><i class="fa fa-search"></i></button>
          </div>
        </div>
        <div class="block-content p-0">
          <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>
          <table v-else class="table table-hover table-striped table-vcenter mb-0 fs-sm">
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Job Title</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!users.length">
                <td colspan="6" class="text-center text-muted py-4">No users found.</td>
              </tr>
              <tr v-for="u in users" :key="u.x_id">
                <td class="fw-semibold">{{ u.name }}</td>
                <td>{{ u.email }}</td>
                <td><span class="badge bg-info text-uppercase">{{ u.role }}</span></td>
                <td>{{ u.job_title || '—' }}</td>
                <td>
                  <span class="badge" :class="u.is_active ? 'bg-success' : 'bg-secondary'">
                    {{ u.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-alt-primary me-1" @click="openModal(u)">Edit</button>
                  <button
                    type="button"
                    class="btn btn-sm"
                    :class="u.is_active ? 'btn-alt-warning' : 'btn-alt-success'"
                    @click="toggleStatus(u)"
                  >
                    {{ u.is_active ? 'Deactivate' : 'Activate' }}
                  </button>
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
            <h5 class="modal-title text-white">{{ editingId ? 'Edit User' : 'Create User' }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="showModal = false"></button>
          </div>
          <form @submit.prevent="save">
            <div class="modal-body">
              <div v-if="formError" class="alert alert-danger py-2 fs-sm">{{ formError }}</div>
              <div class="mb-3">
                <label class="form-label">Full Name *</label>
                <input v-model="form.name" type="text" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label">Email *</label>
                <input v-model="form.email" type="email" class="form-control" required />
              </div>
              <div class="row g-2 mb-3">
                <div class="col-6">
                  <label class="form-label">Role *</label>
                  <select v-model="form.role" class="form-select" required>
                    <option value="client">Client</option>
                    <option value="broker">Broker</option>
                    <option value="underwriter">Underwriter</option>
                    <option value="admin">Admin</option>
                  </select>
                </div>
                <div class="col-6">
                  <label class="form-label">Job Title</label>
                  <input v-model="form.job_title" type="text" class="form-control" />
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">{{ editingId ? 'New Password (optional)' : 'Password *' }}</label>
                <input v-model="form.password" type="password" class="form-control" :required="!editingId" minlength="8" />
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-alt-secondary" @click="showModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary">Save User</button>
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
import { extractErrorMessage } from '../utils/format';

const props = defineProps({
  statusFilter: { type: String, default: 'active' },
  title: { type: String, default: 'Users' },
});

const loading = ref(true);
const users = ref([]);
const search = ref('');
const showModal = ref(false);
const editingId = ref(null);
const formError = ref('');

const form = reactive({
  name: '',
  email: '',
  role: 'client',
  job_title: '',
  password: '',
});

async function load() {
  loading.value = true;
  try {
    const { data } = await api.get('/admin/users', {
      params: { status: props.statusFilter, search: search.value },
    });
    users.value = data.data.data || [];
  } finally {
    loading.value = false;
  }
}

function openModal(u = null) {
  formError.value = '';
  if (u) {
    editingId.value = u.x_id;
    Object.assign(form, {
      name: u.name,
      email: u.email,
      role: u.role,
      job_title: u.job_title || '',
      password: '',
    });
  } else {
    editingId.value = null;
    Object.assign(form, {
      name: '',
      email: '',
      role: 'client',
      job_title: '',
      password: '',
    });
  }
  showModal.value = true;
}

async function save() {
  formError.value = '';
  try {
    const payload = { ...form };
    if (editingId.value && !payload.password) delete payload.password;
    if (editingId.value) {
      await api.put(`/admin/users/${editingId.value}`, payload);
    } else {
      await api.post('/admin/users', payload);
    }
    showModal.value = false;
    await load();
  } catch (err) {
    formError.value = extractErrorMessage(err);
  }
}

async function toggleStatus(u) {
  try {
    await api.post(`/admin/users/${u.x_id}/toggle-status`);
    await load();
  } catch (err) {
    window.alert(extractErrorMessage(err));
  }
}

watch(() => props.statusFilter, () => {
  search.value = '';
  load();
});

onMounted(load);
</script>
