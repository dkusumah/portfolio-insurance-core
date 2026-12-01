<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
          <div class="d-flex align-items-center gap-2">
            <h1 class="fs-3 fw-semibold my-2">{{ company?.name || 'Entity Detail' }}</h1>
            <span v-if="company?.is_verified" class="verified-badge" title="Verified Entity">
              <i class="fa fa-certificate"></i>
              <i class="fa fa-check"></i>
            </span>
          </div>
          <div class="d-flex gap-2">
            <router-link to="/insured-parties" class="btn btn-sm btn-alt-secondary">
              <i class="fa fa-arrow-left me-1"></i> Back
            </router-link>
            <button v-if="company" type="button" class="btn btn-sm btn-danger" @click="deleteEntity">
              <i class="fa fa-trash me-1"></i> Delete
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="content">
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
      </div>

      <div v-else-if="company" class="block block-rounded">
        <ul class="nav nav-tabs nav-tabs-block" role="tablist">
          <li class="nav-item">
            <button class="nav-link" :class="{ active: activeTab === 'info' }" @click="activeTab = 'info'">
              Company Info
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{ active: activeTab === 'children' }" @click="activeTab = 'children'">
              Child Entities ({{ company.children?.length || 0 }})
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{ active: activeTab === 'access' }" @click="activeTab = 'access'">
              Team &amp; User Access ({{ company.user_access?.length || 0 }})
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{ active: activeTab === 'verify' }" @click="activeTab = 'verify'">
              Legality &amp; Verification
            </button>
          </li>
        </ul>

        <div class="block-content p-4">
          <div v-if="notice" class="alert alert-success py-2 fs-sm">{{ notice }}</div>
          <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

          <!-- Tab 1: Company Info -->
          <form v-if="activeTab === 'info'" @submit.prevent="updateInfo">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">Code</label>
                <input v-model="editForm.code" type="text" class="form-control" required />
              </div>
              <div class="col-md-8">
                <label class="form-label">Entity Name</label>
                <input v-model="editForm.name" type="text" class="form-control" required />
              </div>
              <div class="col-md-4">
                <label class="form-label">Entity Type</label>
                <input :value="company.type" type="text" class="form-control" disabled />
              </div>
              <div class="col-md-4">
                <label class="form-label">Industry</label>
                <select v-model="editForm.industry_id" class="form-select">
                  <option value="">Select Industry</option>
                  <option v-for="ind in master.industries" :key="ind.id" :value="ind.id">{{ ind.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Country</label>
                <select v-model="editForm.country_id" class="form-select">
                  <option value="">Select Country</option>
                  <option v-for="c in master.countries" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Contact Person</label>
                <input v-model="editForm.contact_name" type="text" class="form-control" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Email</label>
                <input v-model="editForm.email" type="email" class="form-control" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Phone</label>
                <input v-model="editForm.phone" type="text" class="form-control" />
              </div>
              <div class="col-md-6">
                <label class="form-label">Address</label>
                <input v-model="editForm.address1" type="text" class="form-control" />
              </div>
              <div class="col-md-3">
                <label class="form-label">City</label>
                <input v-model="editForm.city" type="text" class="form-control" />
              </div>
              <div class="col-md-3">
                <label class="form-label">Employees</label>
                <input v-model="editForm.no_of_employees" type="number" class="form-control" min="1" />
              </div>
            </div>
            <div class="mt-4">
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving...' : 'Save Company Info' }}
              </button>
            </div>
          </form>

          <!-- Tab 2: Child Entities -->
          <div v-if="activeTab === 'children'">
            <p v-if="!company.children?.length" class="text-muted mb-0">
              No subsidiary groups or insured parties are linked under this entity.
            </p>
            <div v-else class="table-responsive">
              <table class="table table-bordered table-vcenter fs-sm">
                <thead>
                  <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>City</th>
                    <th>Verification</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="child in company.children" :key="child.x_id">
                    <td>{{ child.code }}</td>
                    <td>
                      <router-link :to="`/insured-parties/${child.x_id}`" class="fw-semibold">
                        {{ child.name }}
                      </router-link>
                    </td>
                    <td><span class="badge bg-secondary">{{ child.type }}</span></td>
                    <td>{{ child.city || '—' }}</td>
                    <td>
                      <span class="badge text-uppercase" :class="statusBadgeClass(child.verification_status)">
                        {{ child.verification_status }}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Tab 3: Team & Access -->
          <div v-if="activeTab === 'access'">
            <form class="row g-2 align-items-end mb-4" @submit.prevent="addAccess">
              <div class="col-md-6">
                <label class="form-label">User Email (registered in platform)</label>
                <input v-model="accessForm.email" type="email" class="form-control" placeholder="daniel.tan@northstar.demo" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Access Role</label>
                <select v-model="accessForm.access_role" class="form-select">
                  <option value="Admin">Admin</option>
                  <option value="Member">Member</option>
                  <option value="Partner">Partner</option>
                </select>
              </div>
              <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Grant Access</button>
              </div>
            </form>

            <table class="table table-striped table-vcenter fs-sm">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Job Title</th>
                  <th>Role</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="acc in company.user_access" :key="acc.id">
                  <td class="fw-semibold">{{ acc.user?.name }}</td>
                  <td>{{ acc.user?.email }}</td>
                  <td>{{ acc.user?.job_title || '—' }}</td>
                  <td><span class="badge bg-info">{{ acc.access_role }}</span></td>
                  <td class="text-end">
                    <button
                      v-if="acc.user_id !== company.owner_id"
                      type="button"
                      class="btn btn-sm btn-alt-danger"
                      @click="removeAccess(acc.id)"
                    >
                      Remove
                    </button>
                    <span v-else class="text-muted fs-xs">Primary Owner</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Tab 4: Verification -->
          <div v-if="activeTab === 'verify'">
            <div class="d-flex align-items-center justify-content-between p-3 bg-body-light rounded mb-4">
              <div>
                <div class="fw-semibold">Current KYC / Corporate Verification Status</div>
                <div class="text-muted fs-sm">
                  Verified entities display a trust badge across policy placements and claims.
                </div>
              </div>
              <span class="badge fs-6 text-uppercase" :class="statusBadgeClass(company.verification_status)">
                {{ company.verification_status }}
              </span>
            </div>

            <form
              v-if="company.verification_status !== 'verified' && company.verification_status !== 'pending'"
              class="border rounded p-3 mb-4"
              @submit.prevent="submitVerification"
            >
              <h5 class="mb-3">Submit Verification Request</h5>
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label">Document Type *</label>
                  <input v-model="verifyForm.document_type" type="text" class="form-control" placeholder="Certificate of Incorporation" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Registration / Tax Number *</label>
                  <input v-model="verifyForm.document_number" type="text" class="form-control" placeholder="UEN-202600123A" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label">Supporting Document Filename</label>
                  <input v-model="verifyForm.document_file_name" type="text" class="form-control" placeholder="company-registry.pdf" />
                </div>
                <div class="col-12">
                  <label class="form-label">Notes for Compliance Reviewer</label>
                  <textarea v-model="verifyForm.notes" class="form-control" rows="2"></textarea>
                </div>
              </div>
              <button type="submit" class="btn btn-primary mt-3">Submit for Admin Review</button>
            </form>

            <h5 class="fs-6 fw-semibold mb-2">Verification History</h5>
            <p v-if="!company.verification_requests?.length" class="text-muted fs-sm">
              No verification requests submitted yet.
            </p>
            <table v-else class="table table-bordered table-vcenter fs-sm">
              <thead>
                <tr>
                  <th>Document</th>
                  <th>Number</th>
                  <th>Status</th>
                  <th>Reviewed By</th>
                  <th>Notes / Reason</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="req in company.verification_requests" :key="req.x_id">
                  <td>{{ req.document_type }}</td>
                  <td>{{ req.document_number }}</td>
                  <td>
                    <span class="badge text-uppercase" :class="statusBadgeClass(req.status)">
                      {{ req.status }}
                    </span>
                  </td>
                  <td>{{ req.reviewer?.name || 'Pending Review' }}</td>
                  <td>{{ req.rejection_reason || req.notes || '—' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api/client';
import { useMasterStore } from '../../stores/master';
import { extractErrorMessage, statusBadgeClass } from '../../utils/format';

const route = useRoute();
const router = useRouter();
const master = useMasterStore();

const loading = ref(true);
const saving = ref(false);
const activeTab = ref('info');
const company = ref(null);
const notice = ref('');
const errorMsg = ref('');

const editForm = reactive({
  code: '',
  name: '',
  type: '',
  industry_id: '',
  country_id: '',
  contact_name: '',
  email: '',
  phone: '',
  address1: '',
  city: '',
  no_of_employees: '',
});

const accessForm = reactive({ email: '', access_role: 'Member' });
const verifyForm = reactive({
  document_type: 'Certificate of Incorporation',
  document_number: '',
  document_file_name: 'corporate-registry.pdf',
  notes: '',
});

async function loadDetail() {
  loading.value = true;
  notice.value = '';
  errorMsg.value = '';
  try {
    const { data } = await api.get(`/insured-parties/${route.params.id}`);
    company.value = data.data;
    Object.assign(editForm, {
      code: data.data.code || '',
      name: data.data.name || '',
      type: data.data.type,
      industry_id: data.data.industry_id || '',
      country_id: data.data.country_id || '',
      contact_name: data.data.contact_name || '',
      email: data.data.email || '',
      phone: data.data.phone || '',
      address1: data.data.address1 || '',
      city: data.data.city || '',
      no_of_employees: data.data.no_of_employees || '',
    });
  } finally {
    loading.value = false;
  }
}

async function updateInfo() {
  saving.value = true;
  notice.value = '';
  errorMsg.value = '';
  try {
    await api.put(`/insured-parties/${route.params.id}`, {
      ...editForm,
      industry_id: editForm.industry_id || null,
      country_id: editForm.country_id || null,
      no_of_employees: editForm.no_of_employees || null,
    });
    notice.value = 'Company information saved.';
    await loadDetail();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  } finally {
    saving.value = false;
  }
}

async function addAccess() {
  notice.value = '';
  errorMsg.value = '';
  try {
    await api.post(`/insured-parties/${route.params.id}/access`, accessForm);
    accessForm.email = '';
    notice.value = 'User access granted.';
    await loadDetail();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  }
}

async function removeAccess(accessId) {
  await api.delete(`/insured-parties/${route.params.id}/access/${accessId}`);
  notice.value = 'Access removed.';
  await loadDetail();
}

async function submitVerification() {
  notice.value = '';
  errorMsg.value = '';
  try {
    await api.post(`/insured-parties/${route.params.id}/verification-request`, verifyForm);
    notice.value = 'Verification request submitted for admin review.';
    await loadDetail();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  }
}

async function deleteEntity() {
  if (!window.confirm(`Delete ${company.value.name}?`)) return;
  await api.delete(`/insured-parties/${route.params.id}`);
  router.push('/insured-parties');
}

watch(() => route.params.id, () => loadDetail());

onMounted(async () => {
  await master.load();
  await loadDetail();
});
</script>
