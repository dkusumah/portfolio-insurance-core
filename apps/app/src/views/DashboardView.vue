<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
          <h1 class="flex-grow-1 fs-3 fw-semibold my-2 my-sm-3">Executive Risk Dashboard</h1>
          <nav class="flex-shrink-0 my-2 my-sm-0 ms-sm-3" aria-label="breadcrumb">
            <ol class="breadcrumb">
              <li class="breadcrumb-item">RiskExchange</li>
              <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>

    <div class="content">
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
      </div>

      <template v-else>
        <!-- KPI Tiles -->
        <div class="row">
          <div class="col-md-6 col-xl-3">
            <router-link class="block block-rounded block-link-shadow" to="/insured-parties">
              <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                <div class="item item-circle bg-body-light">
                  <i class="fa fa-2x fa-building text-primary"></i>
                </div>
                <div class="ms-3 text-end">
                  <p class="fs-2 fw-semibold mb-0">{{ summary.kpis.insured_parties_count }}</p>
                  <p class="text-muted mb-0 fs-sm">Insured Parties ({{ summary.kpis.verified_parties_count }} Verified)</p>
                </div>
              </div>
            </router-link>
          </div>

          <div class="col-md-6 col-xl-3">
            <router-link class="block block-rounded block-link-shadow" to="/policies">
              <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                <div class="item item-circle bg-body-light">
                  <i class="fa fa-2x fa-file-contract text-success"></i>
                </div>
                <div class="ms-3 text-end">
                  <p class="fs-2 fw-semibold mb-0">{{ summary.kpis.active_policies_count }}</p>
                  <p class="text-muted mb-0 fs-sm">Active Policies ({{ summary.kpis.due_for_renewal_count }} Renewing)</p>
                </div>
              </div>
            </router-link>
          </div>

          <div class="col-md-6 col-xl-3">
            <router-link class="block block-rounded block-link-shadow" to="/policies">
              <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                <div class="item item-circle bg-body-light">
                  <i class="fa fa-2x fa-sack-dollar text-warning"></i>
                </div>
                <div class="ms-3 text-end">
                  <p class="fs-4 fw-semibold mb-0">{{ formatMoney(summary.kpis.total_premium_usd, 'USD') }}</p>
                  <p class="text-muted mb-0 fs-sm">Active Premiums (USD Eq.)</p>
                </div>
              </div>
            </router-link>
          </div>

          <div class="col-md-6 col-xl-3">
            <router-link class="block block-rounded block-link-shadow" to="/claims">
              <div class="block-content block-content-full d-flex align-items-center justify-content-between">
                <div class="item item-circle bg-body-light">
                  <i class="fa fa-2x fa-shield-halved text-danger"></i>
                </div>
                <div class="ms-3 text-end">
                  <p class="fs-4 fw-semibold mb-0">{{ formatMoney(summary.kpis.open_claim_exposure_usd, 'USD') }}</p>
                  <p class="text-muted mb-0 fs-sm">{{ summary.kpis.open_claims_count }} Open / Notified Claims</p>
                </div>
              </div>
            </router-link>
          </div>
        </div>

        <div class="row">
          <!-- Policies Due for Renewal -->
          <div class="col-lg-6">
            <div class="block block-rounded">
              <div class="block-header block-header-default">
                <h3 class="block-title">Policies Due for Renewal (Next 60 Days)</h3>
                <div class="block-options">
                  <router-link class="btn btn-sm btn-alt-primary" to="/policies">View All</router-link>
                </div>
              </div>
              <div class="block-content p-0">
                <div class="table-responsive">
                  <table class="table table-hover table-vcenter mb-0 fs-sm">
                    <thead>
                      <tr>
                        <th>Policy No</th>
                        <th>Insured Party</th>
                        <th>Expiry</th>
                        <th class="text-end">Premium</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-if="!summary.due_for_renewal.length">
                        <td colspan="4" class="text-center text-muted py-4">No policies expiring in the next 60 days.</td>
                      </tr>
                      <tr v-for="pol in summary.due_for_renewal" :key="pol.x_id">
                        <td>
                          <router-link class="fw-semibold" :to="`/policies/${pol.x_id}`">{{ pol.policy_no }}</router-link>
                          <div class="text-muted fs-xs">{{ pol.risk_type?.name }}</div>
                        </td>
                        <td>{{ pol.client?.name }}</td>
                        <td>
                          <span class="badge bg-danger">{{ formatDate(pol.period_to) }}</span>
                        </td>
                        <td class="text-end fw-semibold">
                          {{ formatMoney(pol.gross_premium, pol.currency?.code) }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <!-- Recent Claims -->
          <div class="col-lg-6">
            <div class="block block-rounded">
              <div class="block-header block-header-default">
                <h3 class="block-title">Recent Claims Activity</h3>
                <div class="block-options">
                  <router-link class="btn btn-sm btn-alt-primary" to="/claims">View All</router-link>
                </div>
              </div>
              <div class="block-content p-0">
                <div class="table-responsive">
                  <table class="table table-hover table-vcenter mb-0 fs-sm">
                    <thead>
                      <tr>
                        <th>Claim No</th>
                        <th>Cause of Loss</th>
                        <th>Status</th>
                        <th class="text-end">Claim Amount</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="clm in summary.recent_claims" :key="clm.x_id">
                        <td>
                          <router-link class="fw-semibold" :to="`/claims/${clm.x_id}`">{{ clm.claim_no }}</router-link>
                          <div class="text-muted fs-xs">{{ clm.client?.name }}</div>
                        </td>
                        <td>{{ clm.cause_of_loss?.name }}</td>
                        <td>
                          <span class="badge text-uppercase" :class="statusBadgeClass(clm.status)">
                            {{ clm.status.replace('_', ' ') }}
                          </span>
                        </td>
                        <td class="text-end fw-semibold">
                          {{ formatMoney(clm.claim_amount, clm.currency?.code) }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Portfolio Exposure by Risk Group -->
        <div class="block block-rounded">
          <div class="block-header block-header-default">
            <h3 class="block-title">Active Portfolio Distribution by Insurance Group</h3>
            <div class="block-options fs-sm text-muted">
              Total Value at Risk: <strong>{{ formatMoney(summary.kpis.total_var_usd, 'USD') }}</strong>
            </div>
          </div>
          <div class="block-content">
            <div class="row g-3">
              <div v-for="group in summary.risk_breakdown" :key="group.name" class="col-md-3">
                <div class="p-3 border rounded bg-body-light">
                  <div class="fw-semibold">{{ group.name }}</div>
                  <div class="fs-4 fw-bold text-primary my-1">{{ group.policy_count }} Policies</div>
                  <div class="fs-xs text-muted">Raw Premium Sum: {{ formatMoney(group.total_premium, '') }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../api/client';
import { formatDate, formatMoney, statusBadgeClass } from '../utils/format';

const loading = ref(true);
const summary = ref({
  kpis: {},
  due_for_renewal: [],
  recent_claims: [],
  risk_breakdown: [],
});

onMounted(async () => {
  try {
    const { data } = await api.get('/dashboard/summary');
    summary.value = data.data;
  } finally {
    loading.value = false;
  }
});
</script>
