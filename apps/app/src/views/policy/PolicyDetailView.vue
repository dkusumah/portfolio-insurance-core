<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h1 class="fs-3 fw-semibold my-1">{{ policy?.policy_no || 'Policy Detail' }}</h1>
            <div v-if="policy" class="fs-sm text-muted">
              {{ policy.client?.name }} &bull; {{ policy.risk_type?.name }}
            </div>
          </div>
          <div v-if="policy" class="d-flex flex-wrap gap-2">
            <router-link to="/policies" class="btn btn-sm btn-alt-secondary">
              <i class="fa fa-arrow-left me-1"></i> Back
            </router-link>
            <button type="button" class="btn btn-sm btn-info" @click="renewPolicy">
              <i class="fa fa-rotate me-1"></i> Renew Policy
            </button>
            <router-link :to="`/policies/${policy.x_id}/edit`" class="btn btn-sm btn-primary">
              <i class="fa fa-pen me-1"></i> Edit
            </router-link>
            <button type="button" class="btn btn-sm btn-danger" @click="deletePolicy">
              <i class="fa fa-trash me-1"></i> Delete
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="content">
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary"></div>
      </div>

      <template v-else-if="policy">
        <div v-if="notice" class="alert alert-success py-2 fs-sm">{{ notice }}</div>
        <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

        <div class="block block-rounded">
          <ul class="nav nav-tabs nav-tabs-block" role="tablist">
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'overview' }" @click="tab = 'overview'">Overview &amp; Values</button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'insurers' }" @click="tab = 'insurers'">
                Co-Insurers ({{ policy.insurers?.length || 0 }})
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'installments' }" @click="tab = 'installments'">
                Installments ({{ policy.installments?.length || 0 }})
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'assets' }" @click="tab = 'assets'">
                Insured Assets ({{ policy.assets?.length || 0 }})
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'claims' }" @click="tab = 'claims'">
                Linked Claims ({{ policy.claims?.length || 0 }})
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'comments' }" @click="tab = 'comments'">
                Comments ({{ policy.comments?.length || 0 }})
              </button>
            </li>
          </ul>

          <div class="block-content p-4">
            <!-- Overview -->
            <div v-if="tab === 'overview'" class="row g-4">
              <div class="col-md-6">
                <table class="table table-sm table-borderless fs-sm">
                  <tbody>
                    <tr><th class="w-40 text-muted">Status</th><td><span class="badge text-uppercase" :class="statusBadgeClass(policy.status)">{{ policy.status }}</span></td></tr>
                    <tr><th class="text-muted">Insured Party</th><td class="fw-semibold">{{ policy.client?.name }}</td></tr>
                    <tr><th class="text-muted">Placement &amp; Broker</th><td>{{ policy.policy_type }} &bull; {{ policy.broker?.name || 'Direct' }}</td></tr>
                    <tr><th class="text-muted">Cover Note</th><td>{{ policy.cover_note_no || '—' }}</td></tr>
                    <tr><th class="text-muted">Period of Insurance</th><td>{{ formatDate(policy.period_from) }} to {{ formatDate(policy.period_to) }}</td></tr>
                    <tr><th class="text-muted">Account Executive</th><td>{{ policy.account_executive || '—' }}</td></tr>
                    <tr><th class="text-muted">Location</th><td>{{ policy.location || '—' }}</td></tr>
                  </tbody>
                </table>
              </div>
              <div class="col-md-6">
                <table class="table table-sm table-borderless fs-sm">
                  <tbody>
                    <tr><th class="w-40 text-muted">Currency</th><td>{{ policy.currency?.code }} ({{ policy.currency?.name }})</td></tr>
                    <tr><th class="text-muted">Sum Insured (VAR)</th><td class="fw-bold text-primary">{{ formatMoney(policy.sum_insured, policy.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Total Limit</th><td>{{ formatMoney(policy.total_limit, policy.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Gross Premium</th><td class="fw-bold text-success">{{ formatMoney(policy.gross_premium, policy.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Net Premium</th><td>{{ formatMoney(policy.net_premium, policy.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Deductible</th><td>{{ policy.deductible_summary || '—' }}</td></tr>
                    <tr><th class="text-muted">Remarks</th><td>{{ policy.remarks || '—' }}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Co-Insurers -->
            <div v-if="tab === 'insurers'">
              <form class="row g-2 align-items-end mb-4" @submit.prevent="addInsurer">
                <div class="col-md-4">
                  <label class="form-label">Underwriter</label>
                  <select v-model="insurerForm.underwriter_id" class="form-select" required>
                    <option value="">Select Underwriter</option>
                    <option v-for="uw in master.underwriters" :key="uw.id" :value="uw.id">{{ uw.name }}</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Role</label>
                  <select v-model="insurerForm.role" class="form-select">
                    <option value="Lead">Lead</option>
                    <option value="Co-Insurer">Co-Insurer</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Share %</label>
                  <input v-model.number="insurerForm.share_percentage" type="number" step="0.01" min="0.01" max="100" class="form-control" required />
                </div>
                <div class="col-md-2">
                  <label class="form-label">Reference No</label>
                  <input v-model="insurerForm.reference_no" type="text" class="form-control" />
                </div>
                <div class="col-md-2">
                  <button type="submit" class="btn btn-primary w-100">Add</button>
                </div>
              </form>

              <table class="table table-striped table-vcenter fs-sm">
                <thead>
                  <tr><th>Underwriter</th><th>Role</th><th>Share %</th><th>Reference</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                  <tr v-for="ins in policy.insurers" :key="ins.id">
                    <td class="fw-semibold">{{ ins.underwriter?.name }}</td>
                    <td><span class="badge" :class="ins.role === 'Lead' ? 'bg-primary' : 'bg-secondary'">{{ ins.role }}</span></td>
                    <td>{{ ins.share_percentage }}%</td>
                    <td>{{ ins.reference_no || '—' }}</td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-alt-danger" @click="removeInsurer(ins.id)">Remove</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Installments -->
            <div v-if="tab === 'installments'">
              <form class="row g-2 align-items-end mb-4" @submit.prevent="addInstallment">
                <div class="col-md-2">
                  <label class="form-label">#</label>
                  <input v-model.number="instForm.installment_no" type="number" min="1" class="form-control" required />
                </div>
                <div class="col-md-3">
                  <label class="form-label">Due Date</label>
                  <input v-model="instForm.due_date" type="date" class="form-control" required />
                </div>
                <div class="col-md-3">
                  <label class="form-label">Amount</label>
                  <input v-model.number="instForm.amount" type="number" step="0.01" min="0" class="form-control" required />
                </div>
                <div class="col-md-2">
                  <label class="form-label">Status</label>
                  <select v-model="instForm.payment_status" class="form-select">
                    <option value="pending">Pending</option>
                    <option value="paid">Paid</option>
                    <option value="overdue">Overdue</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <button type="submit" class="btn btn-primary w-100">Schedule</button>
                </div>
              </form>

              <table class="table table-striped table-vcenter fs-sm">
                <thead>
                  <tr><th>#</th><th>Due Date</th><th class="text-end">Amount</th><th>Status</th><th>Paid At</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                  <tr v-for="inst in policy.installments" :key="inst.id">
                    <td>{{ inst.installment_no }}</td>
                    <td>{{ formatDate(inst.due_date) }}</td>
                    <td class="text-end fw-semibold">{{ formatMoney(inst.amount, policy.currency?.code) }}</td>
                    <td><span class="badge text-uppercase" :class="statusBadgeClass(inst.payment_status)">{{ inst.payment_status }}</span></td>
                    <td>{{ formatDate(inst.paid_at) }}</td>
                    <td class="text-end">
                      <button v-if="inst.payment_status !== 'paid'" type="button" class="btn btn-sm btn-alt-success me-1" @click="markPaid(inst.id)">Mark Paid</button>
                      <button type="button" class="btn btn-sm btn-alt-danger" @click="removeInstallment(inst.id)">Delete</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Assets -->
            <div v-if="tab === 'assets'">
              <form class="row g-2 align-items-end mb-4" @submit.prevent="addAsset">
                <div class="col-md-4">
                  <label class="form-label">Asset Name</label>
                  <input v-model="assetForm.asset_name" type="text" class="form-control" required />
                </div>
                <div class="col-md-3">
                  <label class="form-label">Category</label>
                  <input v-model="assetForm.category" type="text" class="form-control" placeholder="Machinery / Stock" />
                </div>
                <div class="col-md-3">
                  <label class="form-label">Declared Value</label>
                  <input v-model.number="assetForm.declared_value" type="number" step="0.01" min="0" class="form-control" required />
                </div>
                <div class="col-md-2">
                  <button type="submit" class="btn btn-primary w-100">Add Asset</button>
                </div>
              </form>

              <table class="table table-striped table-vcenter fs-sm">
                <thead>
                  <tr><th>Asset</th><th>Category</th><th>Location</th><th class="text-end">Declared Value</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                  <tr v-for="asset in policy.assets" :key="asset.id">
                    <td class="fw-semibold">{{ asset.asset_name }}</td>
                    <td>{{ asset.category || '—' }}</td>
                    <td>{{ asset.location || '—' }}</td>
                    <td class="text-end">{{ formatMoney(asset.declared_value, policy.currency?.code) }}</td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-alt-danger" @click="removeAsset(asset.id)">Remove</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Linked Claims -->
            <div v-if="tab === 'claims'">
              <div class="mb-3">
                <router-link :to="`/claims/create?policy_id=${policy.x_id}`" class="btn btn-sm btn-primary">
                  <i class="fa fa-plus me-1"></i> Register Claim on Policy
                </router-link>
              </div>
              <table class="table table-hover table-vcenter fs-sm">
                <thead>
                  <tr><th>Claim No</th><th>Cause of Loss</th><th>Date of Loss</th><th>Status</th><th class="text-end">Claim Amount</th></tr>
                </thead>
                <tbody>
                  <tr v-if="!policy.claims?.length">
                    <td colspan="5" class="text-center text-muted py-3">No claims recorded under this policy.</td>
                  </tr>
                  <tr v-for="clm in policy.claims" :key="clm.x_id">
                    <td><router-link :to="`/claims/${clm.x_id}`" class="fw-semibold">{{ clm.claim_no }}</router-link></td>
                    <td>{{ clm.cause_of_loss?.name }}</td>
                    <td>{{ formatDate(clm.date_of_loss) }}</td>
                    <td><span class="badge text-uppercase" :class="statusBadgeClass(clm.status)">{{ clm.status.replace('_', ' ') }}</span></td>
                    <td class="text-end">{{ formatMoney(clm.claim_amount, clm.currency?.code) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Comments -->
            <div v-if="tab === 'comments'">
              <form class="mb-4" @submit.prevent="postComment">
                <div class="input-group">
                  <input v-model="commentBody" type="text" class="form-control" placeholder="Add underwriting note or endorsement comment..." required />
                  <button type="submit" class="btn btn-primary">Post</button>
                </div>
              </form>
              <div v-for="c in policy.comments" :key="c.id" class="border rounded p-3 mb-2 d-flex justify-content-between">
                <div>
                  <div class="fw-semibold fs-sm">{{ c.user?.name }} <span class="text-muted fw-normal fs-xs">&bull; {{ formatDate(c.created_at) }}</span></div>
                  <div class="fs-sm mt-1">{{ c.body }}</div>
                </div>
                <button type="button" class="btn btn-sm btn-alt-danger align-self-start" @click="deleteComment(c.id)">
                  <i class="fa fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api/client';
import { useMasterStore } from '../../stores/master';
import { extractErrorMessage, formatDate, formatMoney, statusBadgeClass } from '../../utils/format';

const route = useRoute();
const router = useRouter();
const master = useMasterStore();

const loading = ref(true);
const policy = ref(null);
const tab = ref('overview');
const notice = ref('');
const errorMsg = ref('');

const insurerForm = reactive({ underwriter_id: '', role: 'Co-Insurer', share_percentage: 25, reference_no: '' });
const instForm = reactive({ installment_no: 1, due_date: new Date().toISOString().slice(0, 10), amount: 0, payment_status: 'pending' });
const assetForm = reactive({ asset_name: '', category: '', location: '', declared_value: 0 });
const commentBody = ref('');

async function loadPolicy() {
  loading.value = true;
  try {
    const { data } = await api.get(`/policies/${route.params.id}`);
    policy.value = data.data;
    instForm.installment_no = (policy.value.installments?.length || 0) + 1;
  } finally {
    loading.value = false;
  }
}

async function renewPolicy() {
  if (!window.confirm(`Renew policy ${policy.value.policy_no} for another 12 months?`)) return;
  try {
    const { data } = await api.post(`/policies/${route.params.id}/renew`);
    router.push(`/policies/${data.data.x_id}`);
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  }
}

async function deletePolicy() {
  if (!window.confirm(`Delete policy ${policy.value.policy_no}?`)) return;
  await api.delete(`/policies/${route.params.id}`);
  router.push('/policies');
}

async function addInsurer() {
  errorMsg.value = '';
  try {
    await api.post(`/policies/${route.params.id}/insurers`, insurerForm);
    insurerForm.reference_no = '';
    await loadPolicy();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  }
}

async function removeInsurer(id) {
  await api.delete(`/policies/${route.params.id}/insurers/${id}`);
  await loadPolicy();
}

async function addInstallment() {
  await api.post(`/policies/${route.params.id}/installments`, instForm);
  await loadPolicy();
}

async function markPaid(id) {
  await api.put(`/policies/${route.params.id}/installments/${id}`, { payment_status: 'paid' });
  await loadPolicy();
}

async function removeInstallment(id) {
  await api.delete(`/policies/${route.params.id}/installments/${id}`);
  await loadPolicy();
}

async function addAsset() {
  await api.post(`/policies/${route.params.id}/assets`, assetForm);
  assetForm.asset_name = '';
  assetForm.declared_value = 0;
  await loadPolicy();
}

async function removeAsset(id) {
  await api.delete(`/policies/${route.params.id}/assets/${id}`);
  await loadPolicy();
}

async function postComment() {
  await api.post(`/policies/${route.params.id}/comments`, { body: commentBody.value });
  commentBody.value = '';
  await loadPolicy();
}

async function deleteComment(id) {
  await api.delete(`/policies/${route.params.id}/comments/${id}`);
  await loadPolicy();
}

watch(() => route.params.id, () => loadPolicy());

onMounted(async () => {
  await master.load();
  await loadPolicy();
});
</script>
