<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
          <h1 class="flex-grow-1 fs-3 fw-semibold my-2 my-sm-3">{{ title }}</h1>
          <nav class="flex-shrink-0 my-2 my-sm-0 ms-sm-3" aria-label="breadcrumb">
            <ol class="breadcrumb">
              <li class="breadcrumb-item">App</li>
              <li class="breadcrumb-item">Insured Party</li>
              <li class="breadcrumb-item active" aria-current="page">{{ title }}</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="content-heading border-0 mb-0 pt-0">
          Your {{ title }} <span class="badge bg-secondary ms-1">{{ pagination.total || 0 }}</span>
        </h2>
        <button type="button" class="btn btn-primary" @click="openCreateModal">
          <i class="fa fa-plus me-1"></i> Create {{ entityLabel }}
        </button>
      </div>

      <div class="row g-2 mb-3">
        <div class="col-md-7">
          <div class="input-group">
            <input
              v-model="filters.search"
              type="text"
              class="form-control"
              placeholder="Search by entity name, code, or city..."
              @keyup.enter="fetchEntities(1)"
            />
            <button type="button" class="btn btn-alt-primary" @click="fetchEntities(1)">
              <i class="fa fa-search"></i>
            </button>
          </div>
        </div>
        <div class="col-md-3">
          <select v-model="filters.role" class="form-select" @change="fetchEntities(1)">
            <option value="">All Roles</option>
            <option value="Owner">Owner</option>
            <option value="Admin">Admin</option>
            <option value="Member">Member</option>
            <option value="Partner">Partner</option>
          </select>
        </div>
        <div class="col-md-2">
          <select v-model="filters.verification_status" class="form-select" @change="fetchEntities(1)">
            <option value="">All Status</option>
            <option value="verified">Verified</option>
            <option value="pending">Pending</option>
            <option value="unverified">Unverified</option>
            <option value="rejected">Rejected</option>
          </select>
        </div>
      </div>

      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
      </div>

      <div v-else-if="!items.length" class="block block-rounded">
        <div class="block-content text-center py-5 text-muted">
          No {{ title.toLowerCase() }} matched your filters.
        </div>
      </div>

      <div v-else class="row g-3">
        <div v-for="item in items" :key="item.x_id" class="col-md-6 col-xl-4">
          <div class="block block-rounded h-100 mb-0 d-flex flex-column">
            <div class="block-header block-header-default">
              <div class="d-flex align-items-center gap-2 text-truncate">
                <span class="badge bg-dark">{{ item.code }}</span>
                <span v-if="item.is_verified" class="verified-badge" title="Verified Entity">
                  <i class="fa fa-certificate"></i>
                  <i class="fa fa-check"></i>
                </span>
              </div>
              <div class="block-options">
                <span class="badge text-uppercase" :class="statusBadgeClass(item.verification_status)">
                  {{ item.verification_status }}
                </span>
              </div>
            </div>
            <div class="block-content flex-grow-1">
              <h4 class="fs-5 fw-semibold mb-1">
                <router-link :to="`/insured-parties/${item.x_id}`" class="text-dark">
                  {{ item.name }}
                </router-link>
              </h4>
              <p v-if="item.parent" class="fs-xs text-muted mb-2">
                <i class="fa fa-sitemap me-1"></i> Parent: {{ item.parent.name }}
              </p>
              <div class="fs-sm text-muted mb-2">
                <div><i class="fa fa-industry fa-fw me-1"></i> {{ item.industry?.name || 'General Industry' }}</div>
                <div><i class="fa fa-location-dot fa-fw me-1"></i> {{ item.city || '—' }}<span v-if="item.country">, {{ item.country.name }}</span></div>
                <div><i class="fa fa-user-tag fa-fw me-1"></i> Role: <strong>{{ item.user_access_role }}</strong></div>
              </div>
            </div>
            <div class="block-content block-content-full bg-body-light d-flex justify-content-between align-items-center fs-xs">
              <span>
                <i class="fa fa-file-contract me-1"></i> {{ item.policies_count }} Policies
                &bull;
                <i class="fa fa-shield-halved ms-1 me-1"></i> {{ item.claims_count }} Claims
              </span>
              <router-link :to="`/insured-parties/${item.x_id}`" class="btn btn-sm btn-alt-primary">
                Manage <i class="fa fa-arrow-right ms-1"></i>
              </router-link>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <nav v-if="pagination.last_page > 1" class="mt-4 d-flex justify-content-end">
        <ul class="pagination pagination-sm">
          <li class="page-item" :class="{ disabled: pagination.current_page <= 1 }">
            <button class="page-link" @click="fetchEntities(pagination.current_page - 1)">Prev</button>
          </li>
          <li
            v-for="p in pagination.last_page"
            :key="p"
            class="page-item"
            :class="{ active: p === pagination.current_page }"
          >
            <button class="page-link" @click="fetchEntities(p)">{{ p }}</button>
          </li>
          <li class="page-item" :class="{ disabled: pagination.current_page >= pagination.last_page }">
            <button class="page-link" @click="fetchEntities(pagination.current_page + 1)">Next</button>
          </li>
        </ul>
      </nav>
    </div>

    <!-- Create Modal -->
    <div v-if="showCreateModal" class="modal d-block" style="background: rgba(0, 0, 0, 0.5);" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-primary-dark text-white">
            <h5 class="modal-title text-white">Create {{ entityLabel }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="showCreateModal = false"></button>
          </div>
          <form @submit.prevent="submitCreate">
            <div class="modal-body">
              <div v-if="formError" class="alert alert-danger py-2 fs-sm">{{ formError }}</div>
              <div class="row g-3">
                <div class="col-md-8">
                  <label class="form-label">Company / Entity Name *</label>
                  <input v-model="form.name" type="text" class="form-control" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Entity Code (optional)</label>
                  <input v-model="form.code" type="text" class="form-control" placeholder="Auto-generated" />
                </div>
                <div v-if="entityType !== 'HOLDING'" class="col-md-6">
                  <label class="form-label">Parent Holding / Group</label>
                  <select v-model="form.parent_id" class="form-select">
                    <option value="">— None —</option>
                    <option v-for="p in parentOptions" :key="p.id" :value="p.id">
                      {{ p.name }} ({{ p.code }})
                    </option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Industry</label>
                  <select v-model="form.industry_id" class="form-select">
                    <option value="">Select Industry</option>
                    <option v-for="ind in master.industries" :key="ind.id" :value="ind.id">{{ ind.name }}</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Country</label>
                  <select v-model="form.country_id" class="form-select">
                    <option value="">Select Country</option>
                    <option v-for="c in master.countries" :key="c.id" :value="c.id">{{ c.name }}</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">City</label>
                  <input v-model="form.city" type="text" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Primary Contact</label>
                  <input v-model="form.contact_name" type="text" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email</label>
                  <input v-model="form.email" type="email" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Phone</label>
                  <input v-model="form.phone" type="text" class="form-control" />
                </div>
                <div class="col-md-6">
                  <label class="form-label">Address</label>
                  <input v-model="form.address1" type="text" class="form-control" />
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-alt-secondary" @click="showCreateModal = false">Cancel</button>
              <button type="submit" class="btn btn-primary" :disabled="submitting">
                {{ submitting ? 'Saving...' : 'Create Entity' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import api from '../../api/client';
import { useMasterStore } from '../../stores/master';
import { extractErrorMessage, statusBadgeClass } from '../../utils/format';

const props = defineProps({
  entityType: { type: String, default: 'INSUREDPARTY' },
  title: { type: String, default: 'Insured Party Management' },
});

const master = useMasterStore();
const loading = ref(true);
const items = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const filters = reactive({ search: '', role: '', verification_status: '' });

const showCreateModal = ref(false);
const submitting = ref(false);
const formError = ref('');
const form = reactive({
  name: '',
  code: '',
  parent_id: '',
  industry_id: '',
  country_id: '',
  city: '',
  contact_name: '',
  email: '',
  phone: '',
  address1: '',
});

const entityLabel = computed(() => {
  if (props.entityType === 'HOLDING') return 'Holding Company';
  if (props.entityType === 'GROUP') return 'Insured Party Group';
  return 'Insured Party';
});

const parentOptions = computed(() => {
  if (props.entityType === 'GROUP') return master.holdings;
  return [...master.groups, ...master.holdings];
});

async function fetchEntities(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/insured-parties', {
      params: {
        type: props.entityType,
        search: filters.search,
        role: filters.role,
        verification_status: filters.verification_status,
        page,
      },
    });
    items.value = data.data.data || [];
    pagination.value = {
      current_page: data.data.current_page,
      last_page: data.data.last_page,
      total: data.data.total,
    };
  } finally {
    loading.value = false;
  }
}

function openCreateModal() {
  Object.assign(form, {
    name: '',
    code: '',
    parent_id: '',
    industry_id: '',
    country_id: '',
    city: '',
    contact_name: '',
    email: '',
    phone: '',
    address1: '',
  });
  formError.value = '';
  showCreateModal.value = true;
}

async function submitCreate() {
  submitting.value = true;
  formError.value = '';
  try {
    await api.post('/insured-parties', {
      ...form,
      type: props.entityType,
      parent_id: form.parent_id || null,
      industry_id: form.industry_id || null,
      country_id: form.country_id || null,
    });
    showCreateModal.value = false;
    await Promise.all([fetchEntities(1), master.load(true)]);
  } catch (err) {
    formError.value = extractErrorMessage(err);
  } finally {
    submitting.value = false;
  }
}

watch(() => props.entityType, () => {
  filters.search = '';
  filters.role = '';
  filters.verification_status = '';
  fetchEntities(1);
});

onMounted(async () => {
  await master.load();
  await fetchEntities(1);
});
</script>
