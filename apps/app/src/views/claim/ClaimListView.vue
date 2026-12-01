<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
          <h1 class="flex-grow-1 fs-3 fw-semibold my-2 my-sm-3">Claim Management</h1>
          <nav class="flex-shrink-0 my-2 my-sm-0 ms-sm-3" aria-label="breadcrumb">
            <ol class="breadcrumb">
              <li class="breadcrumb-item">App</li>
              <li class="breadcrumb-item active" aria-current="page">Claim</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>

    <div class="content pb-5">
      <!-- 4 KPI Tiles matching Dashmix Claim index -->
      <div class="row">
        <div class="col-md-6 col-xl-3">
          <a class="block block-rounded block-link-shadow" href="javascript:void(0)" @click="filterStatus('open')">
            <div class="block-content block-content-full d-flex align-items-center justify-content-between">
              <div class="item item-circle bg-body-light">
                <i class="fa fa-2x fa-chart-bar text-primary"></i>
              </div>
              <div class="ms-3 text-end">
                <p class="fs-2 fw-semibold mb-0">{{ tiles.open_claims }}</p>
                <p class="text-muted mb-0">Open Claims</p>
              </div>
            </div>
          </a>
        </div>

        <div class="col-md-6 col-xl-3">
          <div class="block block-rounded">
            <div class="block-content block-content-full d-flex align-items-center justify-content-between">
              <div class="item item-circle bg-body-light">
                <i class="fa fa-2x fa-comment-dollar text-success"></i>
              </div>
              <div class="ms-3 text-end">
                <span class="badge bg-primary p-1 mb-1">Open Claims</span>
                <p class="fs-5 fw-semibold mb-0">{{ formatMoney(tiles.open_claim_amount, 'USD') }}</p>
                <p class="text-muted mb-0 fs-sm">Total Claim Amount</p>
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-6 col-xl-3">
          <a class="block block-rounded block-link-shadow" href="javascript:void(0)" @click="filterStatus('notification')">
            <div class="block-content block-content-full d-flex align-items-center justify-content-between">
              <div class="item item-circle bg-body-light">
                <i class="fa fa-2x fa-clock text-danger"></i>
              </div>
              <div class="ms-3 text-end">
                <p class="fs-2 fw-semibold mb-0">{{ tiles.notif_claims }}</p>
                <p class="text-muted mb-0">Open Notifications</p>
              </div>
            </div>
          </a>
        </div>

        <div class="col-md-6 col-xl-3">
          <div class="block block-rounded">
            <div class="block-content block-content-full d-flex align-items-center justify-content-between">
              <div class="item item-circle bg-body-light">
                <i class="fa fa-2x fa-box text-warning"></i>
              </div>
              <div class="ms-3 text-end">
                <span class="badge bg-warning text-dark p-1 mb-1">Notification Amount</span>
                <p class="fs-5 fw-semibold mb-0">{{ formatMoney(tiles.notif_claim_amount, 'USD') }}</p>
                <p class="text-muted mb-0 fs-sm">USD Equivalent</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="block block-rounded">
        <div class="block-header block-header-default flex-wrap gap-2">
          <div class="d-flex flex-wrap gap-2 align-items-center flex-grow-1">
            <router-link to="/claims/create" class="btn btn-primary btn-sm">
              <i class="fa fa-plus me-1"></i> New Claim
            </router-link>
            <select v-model="filters.status" class="form-select form-select-sm w-auto" @change="fetchClaims(1)">
              <option value="">All Statuses</option>
              <option value="notification">Notification</option>
              <option value="open">Open</option>
              <option value="under_review">Under Review</option>
              <option value="settled">Settled</option>
              <option value="closed">Closed</option>
              <option value="rejected">Rejected</option>
            </select>
            <select v-model="filters.cause_of_loss_id" class="form-select form-select-sm w-auto" @change="fetchClaims(1)">
              <option value="">All Causes of Loss</option>
              <option v-for="col in master.causesOfLoss" :key="col.id" :value="col.id">{{ col.name }}</option>
            </select>
          </div>
          <div class="input-group input-group-sm" style="max-width: 280px;">
            <input
              v-model="filters.search"
              type="text"
              class="form-control"
              placeholder="Search claim no, policy, client..."
              @keyup.enter="fetchClaims(1)"
            />
            <button type="button" class="btn btn-alt-primary" @click="fetchClaims(1)">
              <i class="fa fa-search"></i>
            </button>
          </div>
        </div>

        <div class="block-content p-0">
          <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary"></div>
          </div>

          <div v-else class="table-responsive">
            <table class="table table-hover table-striped table-vcenter mb-0 fs-sm">
              <thead>
                <tr>
                  <th>Claim No</th>
                  <th>Policy &amp; Insured Party</th>
                  <th>Cause of Loss</th>
                  <th>Date of Loss</th>
                  <th class="text-end">Claim Amount</th>
                  <th class="text-end">Reserve</th>
                  <th class="text-end">Paid</th>
                  <th>Status</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!claims.length">
                  <td colspan="9" class="text-center text-muted py-4">No claims matched your criteria.</td>
                </tr>
                <tr v-for="clm in claims" :key="clm.x_id">
                  <td>
                    <router-link :to="`/claims/${clm.x_id}`" class="fw-semibold">{{ clm.claim_no }}</router-link>
                    <div class="text-muted fs-xs">{{ clm.insurer_claim_no || '—' }}</div>
                  </td>
                  <td>
                    <div class="fw-medium">{{ clm.client?.name }}</div>
                    <div class="text-muted fs-xs">{{ clm.policy?.policy_no }} &bull; {{ clm.policy?.risk_type?.name }}</div>
                  </td>
                  <td>{{ clm.cause_of_loss?.name }}</td>
                  <td>{{ formatDate(clm.date_of_loss) }}</td>
                  <td class="text-end fw-semibold">{{ formatMoney(clm.claim_amount, clm.currency?.code) }}</td>
                  <td class="text-end">{{ formatMoney(clm.reserve_amount, clm.currency?.code) }}</td>
                  <td class="text-end text-success">{{ formatMoney(clm.paid_amount, clm.currency?.code) }}</td>
                  <td>
                    <span class="badge text-uppercase" :class="statusBadgeClass(clm.status)">
                      {{ clm.status.replace('_', ' ') }}
                    </span>
                  </td>
                  <td class="text-end">
                    <router-link :to="`/claims/${clm.x_id}`" class="btn btn-sm btn-alt-primary">
                      View
                    </router-link>
                  </td>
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
import { onMounted, reactive, ref } from 'vue';
import api from '../../api/client';
import { useMasterStore } from '../../stores/master';
import { formatDate, formatMoney, statusBadgeClass } from '../../utils/format';

const master = useMasterStore();
const loading = ref(true);
const tiles = ref({ open_claims: 0, open_claim_amount: 0, notif_claims: 0, notif_claim_amount: 0 });
const claims = ref([]);
const filters = reactive({ search: '', status: '', cause_of_loss_id: '' });

async function fetchClaims(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/claims', {
      params: { ...filters, page },
    });
    tiles.value = data.data.tiles;
    claims.value = data.data.claims.data || [];
  } finally {
    loading.value = false;
  }
}

function filterStatus(status) {
  filters.status = filters.status === status ? '' : status;
  fetchClaims(1);
}

onMounted(async () => {
  await master.load();
  await fetchClaims(1);
});
</script>
