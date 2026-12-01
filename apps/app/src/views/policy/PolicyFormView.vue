<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex justify-content-between align-items-center">
          <h1 class="fs-3 fw-semibold my-2">{{ isEdit ? 'Edit Policy' : 'Create New Policy' }}</h1>
          <router-link to="/policies" class="btn btn-sm btn-alt-secondary">
            <i class="fa fa-arrow-left me-1"></i> Back to Policies
          </router-link>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">Policy Schedule &amp; Coverage Details</h3>
        </div>
        <div class="block-content p-4">
          <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

          <form @submit.prevent="submit">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">Policy Number *</label>
                <input v-model="form.policy_no" type="text" class="form-control" placeholder="POL-2026-XXX-001" required />
              </div>
              <div class="col-md-4">
                <label class="form-label">Cover Note Number</label>
                <input v-model="form.cover_note_no" type="text" class="form-control" />
              </div>
              <div class="col-md-4">
                <label class="form-label">Placement Type *</label>
                <select v-model="form.policy_type" class="form-select" required>
                  <option value="Brokered">Brokered</option>
                  <option value="Direct">Direct</option>
                  <option value="Master">Master</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Insured Party *</label>
                <select v-model="form.client_id" class="form-select" required>
                  <option value="">Select Insured Party</option>
                  <option v-for="ip in master.insuredParties" :key="ip.id" :value="ip.id">
                    {{ ip.name }} ({{ ip.code }})
                  </option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Broker</label>
                <select v-model="form.broker_id" class="form-select">
                  <option value="">Direct / No Broker</option>
                  <option v-for="b in master.brokers" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
              </div>

              <div class="col-md-4">
                <label class="form-label">Insurance Type Group *</label>
                <select v-model="form.risk_group_id" class="form-select" required @change="onGroupChange">
                  <option value="">Select Group</option>
                  <option v-for="rg in master.riskGroups" :key="rg.id" :value="rg.id">{{ rg.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Insurance Type *</label>
                <select v-model="form.risk_type_id" class="form-select" required>
                  <option value="">Select Type</option>
                  <option v-for="rt in filteredRiskTypes" :key="rt.id" :value="rt.id">{{ rt.name }}</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Status *</label>
                <select v-model="form.status" class="form-select" required>
                  <option value="active">Active</option>
                  <option value="draft">Draft</option>
                  <option value="expired">Expired</option>
                  <option value="cancelled">Cancelled</option>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label">Period From *</label>
                <input v-model="form.period_from" type="date" class="form-control" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Period To *</label>
                <input v-model="form.period_to" type="date" class="form-control" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Currency *</label>
                <select v-model="form.currency_id" class="form-select" required>
                  <option value="">Select Currency</option>
                  <option v-for="cur in master.currencies" :key="cur.id" :value="cur.id">
                    {{ cur.code }} - {{ cur.name }}
                  </option>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Account Executive</label>
                <input v-model="form.account_executive" type="text" class="form-control" />
              </div>

              <div class="col-md-3">
                <label class="form-label">Sum Insured (VAR) *</label>
                <input v-model.number="form.sum_insured" type="number" step="0.01" min="0" class="form-control" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Total Limit</label>
                <input v-model.number="form.total_limit" type="number" step="0.01" min="0" class="form-control" />
              </div>
              <div class="col-md-3">
                <label class="form-label">Gross Premium *</label>
                <input v-model.number="form.gross_premium" type="number" step="0.01" min="0" class="form-control" required />
              </div>
              <div class="col-md-3">
                <label class="form-label">Net Premium</label>
                <input v-model.number="form.net_premium" type="number" step="0.01" min="0" class="form-control" />
              </div>

              <template v-if="!isEdit">
                <div class="col-md-6">
                  <label class="form-label">Lead Underwriter (optional)</label>
                  <select v-model="form.lead_underwriter_id" class="form-select">
                    <option value="">Assign later</option>
                    <option v-for="uw in master.underwriters" :key="uw.id" :value="uw.id">{{ uw.name }}</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Lead Share (%)</label>
                  <input v-model.number="form.lead_share_percentage" type="number" min="1" max="100" class="form-control" />
                </div>
              </template>

              <div class="col-md-6">
                <label class="form-label">Risk Location</label>
                <input v-model="form.location" type="text" class="form-control" />
              </div>
              <div class="col-md-6">
                <label class="form-label">Deductible Summary</label>
                <input v-model="form.deductible_summary" type="text" class="form-control" />
              </div>

              <div class="col-12">
                <label class="form-label">Remarks / Endorsements</label>
                <textarea v-model="form.remarks" class="form-control" rows="3"></textarea>
              </div>
            </div>

            <div class="mt-4 d-flex gap-2">
              <button type="submit" class="btn btn-primary" :disabled="saving">
                {{ saving ? 'Saving...' : isEdit ? 'Update Policy' : 'Create Policy' }}
              </button>
              <router-link to="/policies" class="btn btn-alt-secondary">Cancel</router-link>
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
const saving = ref(false);
const errorMsg = ref('');

const form = reactive({
  policy_no: '',
  cover_note_no: '',
  policy_type: 'Brokered',
  client_id: '',
  broker_id: '',
  risk_group_id: '',
  risk_type_id: '',
  currency_id: '',
  period_from: new Date().toISOString().slice(0, 10),
  period_to: new Date(Date.now() + 365 * 86400000).toISOString().slice(0, 10),
  sum_insured: 0,
  total_limit: 0,
  gross_premium: 0,
  net_premium: 0,
  deductible_summary: '',
  account_executive: '',
  location: '',
  remarks: '',
  status: 'active',
  lead_underwriter_id: '',
  lead_share_percentage: 100,
});

const filteredRiskTypes = computed(() => {
  if (!form.risk_group_id) return master.riskTypes;
  return master.riskTypes.filter((rt) => Number(rt.risk_group_id) === Number(form.risk_group_id));
});

function onGroupChange() {
  if (!filteredRiskTypes.value.some((rt) => Number(rt.id) === Number(form.risk_type_id))) {
    form.risk_type_id = '';
  }
}

async function submit() {
  saving.value = true;
  errorMsg.value = '';
  try {
    const payload = {
      ...form,
      broker_id: form.broker_id || null,
      lead_underwriter_id: form.lead_underwriter_id || null,
    };
    if (isEdit.value) {
      const { data } = await api.put(`/policies/${route.params.id}`, payload);
      router.push(`/policies/${data.data.x_id}`);
    } else {
      const { data } = await api.post('/policies', payload);
      router.push(`/policies/${data.data.x_id}`);
    }
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  await master.load(true);
  if (isEdit.value) {
    const { data } = await api.get(`/policies/${route.params.id}`);
    const p = data.data;
    Object.assign(form, {
      policy_no: p.policy_no,
      cover_note_no: p.cover_note_no || '',
      policy_type: p.policy_type,
      client_id: p.client_id,
      broker_id: p.broker_id || '',
      risk_group_id: p.risk_group_id,
      risk_type_id: p.risk_type_id,
      currency_id: p.currency_id,
      period_from: p.period_from,
      period_to: p.period_to,
      sum_insured: p.sum_insured,
      total_limit: p.total_limit,
      gross_premium: p.gross_premium,
      net_premium: p.net_premium,
      deductible_summary: p.deductible_summary || '',
      account_executive: p.account_executive || '',
      location: p.location || '',
      remarks: p.remarks || '',
      status: p.status,
    });
  }
});
</script>
