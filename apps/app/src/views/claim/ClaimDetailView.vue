<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h1 class="fs-3 fw-semibold my-1">{{ claim?.claim_no || 'Claim Detail' }}</h1>
            <div v-if="claim" class="fs-sm text-muted">
              {{ claim.client?.name }} &bull; Policy {{ claim.policy?.policy_no }}
            </div>
          </div>
          <div v-if="claim" class="d-flex gap-2">
            <router-link to="/claims" class="btn btn-sm btn-alt-secondary">
              <i class="fa fa-arrow-left me-1"></i> Back
            </router-link>
            <router-link :to="`/claims/${claim.x_id}/edit`" class="btn btn-sm btn-primary">
              <i class="fa fa-pen me-1"></i> Edit
            </router-link>
            <button type="button" class="btn btn-sm btn-danger" @click="deleteClaim">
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

      <template v-else-if="claim">
        <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

        <div class="block block-rounded">
          <ul class="nav nav-tabs nav-tabs-block" role="tablist">
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'overview' }" @click="tab = 'overview'">
                Claim &amp; Loss Overview
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'reserves' }" @click="tab = 'reserves'">
                Reserve &amp; Settlement Ledger ({{ claim.reserves?.length || 0 }})
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link" :class="{ active: tab === 'comments' }" @click="tab = 'comments'">
                Comments ({{ claim.comments?.length || 0 }})
              </button>
            </li>
          </ul>

          <div class="block-content p-4">
            <!-- Overview -->
            <div v-if="tab === 'overview'" class="row g-4">
              <div class="col-md-6">
                <table class="table table-sm table-borderless fs-sm">
                  <tbody>
                    <tr><th class="w-40 text-muted">Status</th><td><span class="badge text-uppercase" :class="statusBadgeClass(claim.status)">{{ claim.status.replace('_', ' ') }}</span></td></tr>
                    <tr><th class="text-muted">Insured Party</th><td class="fw-semibold">{{ claim.client?.name }}</td></tr>
                    <tr>
                      <th class="text-muted">Linked Policy</th>
                      <td>
                        <router-link :to="`/policies/${claim.policy?.x_id}`" class="fw-semibold">{{ claim.policy?.policy_no }}</router-link>
                        ({{ claim.policy?.risk_type?.name }})
                      </td>
                    </tr>
                    <tr><th class="text-muted">Cause of Loss</th><td>{{ claim.cause_of_loss?.name }}</td></tr>
                    <tr><th class="text-muted">Date of Loss / Advised</th><td>{{ formatDate(claim.date_of_loss) }} / {{ formatDate(claim.date_advised) }}</td></tr>
                    <tr><th class="text-muted">Loss Location</th><td>{{ claim.location || '—' }}</td></tr>
                    <tr><th class="text-muted">Loss Adjuster</th><td>{{ claim.loss_adjuster_name || '—' }}</td></tr>
                  </tbody>
                </table>
              </div>

              <div class="col-md-6">
                <table class="table table-sm table-borderless fs-sm">
                  <tbody>
                    <tr><th class="w-40 text-muted">Claim Amount</th><td class="fw-bold text-primary">{{ formatMoney(claim.claim_amount, claim.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Outstanding Reserve</th><td class="fw-bold text-warning">{{ formatMoney(claim.reserve_amount, claim.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Policy Deductible</th><td>{{ formatMoney(claim.deductible_amount, claim.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Paid / Settled</th><td class="fw-bold text-success">{{ formatMoney(claim.paid_amount, claim.currency?.code) }}</td></tr>
                    <tr><th class="text-muted">Insurer Claim Ref</th><td>{{ claim.insurer_claim_no || '—' }}</td></tr>
                    <tr><th class="text-muted">Loss Description</th><td>{{ claim.loss_description }}</td></tr>
                    <tr><th class="text-muted">Adjustment Notes</th><td>{{ claim.claim_detail || '—' }}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Reserve & Settlement Ledger -->
            <div v-if="tab === 'reserves'">
              <form class="row g-2 align-items-end mb-4 border rounded p-3 bg-body-light" @submit.prevent="addReserve">
                <div class="col-md-3">
                  <label class="form-label">Entry Type</label>
                  <select v-model="reserveForm.entry_type" class="form-select">
                    <option value="Initial Reserve">Initial Reserve</option>
                    <option value="Reserve Adjustment">Reserve Adjustment</option>
                    <option value="Partial Settlement">Partial Settlement</option>
                    <option value="Final Settlement">Final Settlement</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Reserve Delta</label>
                  <input v-model.number="reserveForm.reserve_delta" type="number" step="0.01" class="form-control" required />
                </div>
                <div class="col-md-2">
                  <label class="form-label">Paid Amount</label>
                  <input v-model.number="reserveForm.paid_amount" type="number" step="0.01" min="0" class="form-control" required />
                </div>
                <div class="col-md-3">
                  <label class="form-label">Notes</label>
                  <input v-model="reserveForm.notes" type="text" class="form-control" placeholder="Adjustment rationale..." />
                </div>
                <div class="col-md-2">
                  <button type="submit" class="btn btn-primary w-100">Record Entry</button>
                </div>
              </form>

              <table class="table table-striped table-vcenter fs-sm">
                <thead>
                  <tr><th>Date</th><th>Entry Type</th><th class="text-end">Reserve Delta</th><th class="text-end">Paid</th><th>Notes</th><th>Recorded By</th></tr>
                </thead>
                <tbody>
                  <tr v-if="!claim.reserves?.length">
                    <td colspan="6" class="text-center text-muted py-3">No reserve movements recorded yet.</td>
                  </tr>
                  <tr v-for="r in claim.reserves" :key="r.id">
                    <td>{{ formatDate(r.created_at) }}</td>
                    <td><span class="badge bg-info">{{ r.entry_type }}</span></td>
                    <td class="text-end fw-semibold">{{ formatMoney(r.reserve_delta, claim.currency?.code) }}</td>
                    <td class="text-end text-success fw-semibold">{{ formatMoney(r.paid_amount, claim.currency?.code) }}</td>
                    <td>{{ r.notes || '—' }}</td>
                    <td>{{ r.recorder?.name || 'System' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Comments -->
            <div v-if="tab === 'comments'">
              <form class="mb-4" @submit.prevent="postComment">
                <div class="input-group">
                  <input v-model="commentBody" type="text" class="form-control" placeholder="Add adjuster update or claim note..." required />
                  <button type="submit" class="btn btn-primary">Post</button>
                </div>
              </form>
              <div v-for="c in claim.comments" :key="c.id" class="border rounded p-3 mb-2 d-flex justify-content-between">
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
import { extractErrorMessage, formatDate, formatMoney, statusBadgeClass } from '../../utils/format';

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const claim = ref(null);
const tab = ref('overview');
const errorMsg = ref('');
const commentBody = ref('');
const reserveForm = reactive({
  entry_type: 'Reserve Adjustment',
  reserve_delta: 0,
  paid_amount: 0,
  notes: '',
});

async function loadClaim() {
  loading.value = true;
  try {
    const { data } = await api.get(`/claims/${route.params.id}`);
    claim.value = data.data;
  } finally {
    loading.value = false;
  }
}

async function addReserve() {
  errorMsg.value = '';
  try {
    await api.post(`/claims/${route.params.id}/reserves`, reserveForm);
    reserveForm.reserve_delta = 0;
    reserveForm.paid_amount = 0;
    reserveForm.notes = '';
    await loadClaim();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  }
}

async function postComment() {
  await api.post(`/claims/${route.params.id}/comments`, { body: commentBody.value });
  commentBody.value = '';
  await loadClaim();
}

async function deleteComment(id) {
  await api.delete(`/claims/${route.params.id}/comments/${id}`);
  await loadClaim();
}

async function deleteClaim() {
  if (!window.confirm(`Delete claim ${claim.value.claim_no}?`)) return;
  await api.delete(`/claims/${route.params.id}`);
  router.push('/claims');
}

watch(() => route.params.id, () => loadClaim());
onMounted(() => loadClaim());
</script>
