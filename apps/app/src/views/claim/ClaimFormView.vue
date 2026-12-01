<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex justify-content-between align-items-center">
          <h1 class="fs-3 fw-semibold my-2">{{ isEdit ? 'Edit Claim' : 'Register New Claim' }}</h1>
          <router-link to="/claims" class="btn btn-sm btn-alt-secondary">
            <i class="fa fa-arrow-left me-1"></i> Back to Claims
          </router-link>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">First Notice of Loss (FNOL) &amp; Financials</h3>
        </div>
        <div class="block-content p-4">
          <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

          <form @submit.prevent="submit">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Linked Policy *</label>
                <select v-model="form.policy_id" class="form-select" required @change="onPolicyChange">
                  <option value="">Select Policy</option>
                  <option v-for="p in policyOptions" :key="p.id" :value="p.id">
                    {{ p.policy_no }} — {{ p.client?.name }} ({{ p.risk_type?.name }})
                  </option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Insured Party (auto)</label>
                <input :value="selectedPolicy?.client?.name || 'Select a policy'" type="text" class="form-control" disabled />
              </div>
              <div class="col-md-3">
                <label class="form-label">Currency</label>
                <select v-model="form.currency_id" class="form-select" required>
                  <option v-for="cur in master.currencies" :key="cur.id" :value="cur.id">
                    {{ cur.code }} - {{ cur.name }}
                  </option>
                </select>
              </div>

              <div class="col-md-4">
                <label class="form-label">Claim Number *</label>
                <input v-model="form.claim_no" type="text" class="form-control" placeholder="CLM-2026-009" required />
              </div>
              <div class="col-md-4">
                <label class="form-label">Insurer Claim No</label>
                <input v-model="form.insurer_claim_no" type="text" class="form-control" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Status *</label>
                <select v-model="form.status" class="form-select" required>
                  <option value="notification">Notification</option>
                  <option value="open">Open</option>
                  <option value="under_review">Under Review</option>
                  <option value="settled">Settled</option>
                  <option value="closed">Closed</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>

              <div class="col-md-4">
                <label class="form-label">Cause of Loss *</label>
                <select v-model="form.cause_of_loss_id" class="form-select" required>
                  <option value="">Select Cause of Loss</option>
                  <option v-for="c in master.causesOfLoss" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Date of Loss *</label>
                <input v-model="form.date_of_loss" type="date" class="form-control" required />
              </div>
              <div class="col-md-4">
                <label class="form-label">Date Advised *</label>
                <input v-model="form.date_advised" type="date" class="form-control" required />
              </div>

              <div class="col-md-4">
                <label class="form-label">Loss Location</label>
                <input v-model="form.location" type="text" class="form-control" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Insured PIC</label>
                <input v-model="form.insured_pic" type="text" class="form-control" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Loss Adjuster</label>
                <input v-model="form.loss_adjuster_name" type="text" class="form-control" />
              </div>

              <div class="col-md-3">
                <label class="form-label">Claim Amount *</label>
                <input v-model.number="form.claim_amount" type="number" step="0.01" min="0" class="form-control" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Reserve Amount</label>
                <input v-model.number="form.reserve_amount" type="number" step="0.01" min="0" class="form-control" />
              </div>
              <div class="col-md-3">
                <label class="form-label">Deductible</label>
                <input v-model.number="form.deductible_amount" type="number" step="0.01" min="0" class="form-control" />
              </div>
              <div class="col-md-3">
                <label class="form-label">Paid Amount</label>
                <input v-model.number="form.paid_amount" type="number" step="0.01" min="0" class="form-control" />
              </div>

              <div class="col-12">
                <label class="form-label">Loss Description *</label>
                <textarea v-model="form.loss_description" class="form-control" rows="3" required></textarea>
              </div>
              <div class="col-12">
                <label class="form-label">Adjustment Notes / Claim Detail</label>
                <textarea v-model="form.claim_detail" class="form-control" rows="2"></textarea>
              </div>
            </div>

            <div class="mt-4 d-flex gap-2">
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving...' : isEdit ? 'Update Claim' : 'Register Claim' }}
              </button>
              <router-link to="/claims" class="btn btn-alt-secondary">Cancel</router-link>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api/client';
import { useMasterStore } from '../../stores/master';
import { extractErrorMessage } from '../../utils/format';

const route = useRoute();
const router = useRouter();
const master = useMasterStore();

const isEdit = computed(() => Boolean(route.params.id));
const policyOptions = ref([]);
const saving = ref(false);
const errorMsg = ref('');

const form = reactive({
  policy_id: '',
  currency_id: '',
  claim_no: '',
  insurer_claim_no: '',
  loss_adj_claim_no: '',
  cause_of_loss_id: '',
  date_of_loss: new Date().toISOString().slice(0, 10),
  date_advised: new Date().toISOString().slice(0, 10),
  location: '',
  insured_pic: '',
  loss_adjuster_name: '',
  status: 'notification',
  claim_amount: 0,
  reserve_amount: 0,
  deductible_amount: 0,
  paid_amount: 0,
  loss_description: '',
  claim_detail: '',
});

const selectedPolicy = computed(() =>
  policyOptions.value.find((p) => Number(p.id) === Number(form.policy_id) || p.x_id === form.policy_id)
);

function onPolicyChange() {
  if (selectedPolicy.value) {
    form.currency_id = selectedPolicy.value.currency_id;
  }
}

async function submit() {
  saving.value = true;
  errorMsg.value = '';
  try {
    if (isEdit.value) {
      const { data } = await api.put(`/claims/${route.params.id}`, form);
      router.push(`/claims/${data.data.x_id}`);
    } else {
      const { data } = await api.post('/claims', form);
      router.push(`/claims/${data.data.x_id}`);
    }
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  await master.load(true);
  const { data: polData } = await api.get('/policies/for-claim');
  policyOptions.value = polData.data || [];

  if (route.query.policy_id && !isEdit.value) {
    const matched = policyOptions.value.find((p) => p.x_id === route.query.policy_id);
    if (matched) {
      form.policy_id = matched.id;
      form.currency_id = matched.currency_id;
    }
  }

  if (isEdit.value) {
    const { data } = await api.get(`/claims/${route.params.id}`);
    const c = data.data;
    Object.assign(form, {
      policy_id: c.policy_id,
      currency_id: c.currency_id,
      claim_no: c.claim_no,
      insurer_claim_no: c.insurer_claim_no || '',
      loss_adj_claim_no: c.loss_adj_claim_no || '',
      cause_of_loss_id: c.cause_of_loss_id,
      date_of_loss: c.date_of_loss,
      date_advised: c.date_advised,
      location: c.location || '',
      insured_pic: c.insured_pic || '',
      loss_adjuster_name: c.loss_adjuster_name || '',
      status: c.status,
      claim_amount: c.claim_amount,
      reserve_amount: c.reserve_amount,
      deductible_amount: c.deductible_amount,
      paid_amount: c.paid_amount,
      loss_description: c.loss_description,
      claim_detail: c.claim_detail || '',
    });
  }
});
</script>
