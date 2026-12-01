<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
          <h1 class="flex-grow-1 fs-3 fw-semibold my-2 my-sm-3">Policy Management</h1>
          <nav class="flex-shrink-0 my-2 my-sm-0 ms-sm-3" aria-label="breadcrumb">
            <ol class="breadcrumb">
              <li class="breadcrumb-item">App</li>
              <li class="breadcrumb-item active" aria-current="page">Policy</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>

    <div class="content pb-5">
      <!-- 4 KPI Tiles matching Dashmix layout -->
      <div class="row">
        <div class="col-md-6 col-xl-3">
          <a
            class="block block-rounded block-link-shadow"
            href="javascript:void(0)"
            @click="filterByTile('active')"
          >
            <div class="block-content block-content-full d-flex align-items-center justify-content-between">
              <div class="item item-circle bg-body-light">
                <i class="fa fa-2x fa-chart-bar text-primary"></i>
              </div>
              <div class="ms-3 text-end">
                <p class="fs-2 fw-semibold mb-0">{{ tiles.active_policies }}</p>
                <p class="text-muted mb-0">Active Policies</p>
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
                <span class="badge bg-primary p-1 mb-1">USD Eq.</span>
                <p class="fs-5 fw-semibold mb-0">{{ formatMoney(tiles.total_premiums, 'USD') }}</p>
                <p class="text-muted mb-0 fs-sm">Total Premiums</p>
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-6 col-xl-3">
          <a
            class="block block-rounded block-link-shadow"
            href="javascript:void(0)"
            @click="filterByTile('due')"
          >
            <div class="block-content block-content-full d-flex align-items-center justify-content-between">
              <div class="item item-circle bg-body-light">
                <i class="fa fa-2x fa-clock text-danger"></i>
              </div>
              <div class="ms-3 text-end">
                <span class="badge bg-danger p-1 mb-1">Next 60 Days</span>
                <p class="fs-3 fw-semibold mb-0">{{ tiles.due_for_renewal }}</p>
                <p class="text-muted mb-0 fs-sm">Due for Renewal</p>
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
                <span class="badge bg-primary p-1 mb-1">Active Portfolio</span>
                <p class="fs-5 fw-semibold mb-0">{{ formatMoney(tiles.total_var, 'USD') }}</p>
                <p class="text-muted mb-0 fs-sm">Total VAR</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Filter & Data Table Block -->
      <div class="block block-rounded">
        <div class="block-header block-header-default flex-wrap gap-2">
          <div class="d-flex flex-wrap gap-2 align-items-center flex-grow-1">
            <router-link to="/policies/create" class="btn btn-primary btn-sm">
              <i class="fa fa-plus me-1"></i> New Policy
            </router-link>
            <select v-model="filters.status" class="form-select form-select-sm w-auto" @change="fetchPolicies(1)">
              <option value="">All Statuses</option>
              <option value="active">Active</option>
              <option value="draft">Draft</option>
              <option value="renewed">Renewed</option>
              <option value="expired">Expired</option>
              <option value="cancelled">Cancelled</option>
            </select>
            <select v-model="filters.risk_group_id" class="form-select form-select-sm w-auto" @change="fetchPolicies(1)">
              <option value="">All Insurance Groups</option>
              <option v-for="rg in master.riskGroups" :key="rg.id" :value="rg.id">{{ rg.name }}</option>
            </select>
            <div class="form-check form-switch ms-2 mb-0">
              <input
                id="dueSwitch"
                v-model="filters.due_renewal"
                class="form-check-input"
                type="checkbox"
                @change="fetchPolicies(1)"
              />
              <label class="form-check-label fs-sm" for="dueSwitch">Expiring &le; 60d</label>
            </div>
          </div>
          <div class="input-group input-group-sm" style="max-width: 280px;">
            <input
              v-model="filters.search"
              type="text"
              class="form-control"
              placeholder="Search policy no or client..."
              @keyup.enter="fetchPolicies(1)"
            />
            <button type="button" class="btn btn-alt-primary" @click="fetchPolicies(1)">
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
                  <th>Policy No</th>
                  <th>Insured Party</th>
                  <th>Insurance Type</th>
                  <th>Period</th>
                  <th class="text-end">Sum Insured (VAR)</th>
                  <th class="text-end">Gross Premium</th>
                  <th>Status</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!policies.length">
                  <td colspan="8" class="text-center text-muted py-4">No policies matched your criteria.</td>
                </tr>
                <tr v-for="pol in policies" :key="pol.x_id">
                  <td>
                    <router-link :to="`/policies/${pol.x_id}`" class="fw-semibold">
                      {{ pol.policy_no }}
                    </router-link>
                    <div class="text-muted fs-xs">{{ pol.policy_type }} &bull; {{ pol.broker?.name || 'Direct' }}</div>
                  </td>
                  <td>
                    <span class="fw-medium">{{ pol.client?.name }}</span>
                  </td>
                  <td>
                    <div>{{ pol.risk_type?.name }}</div>
                    <div class="text-muted fs-xs">{{ pol.risk_group?.name }}</div>
                  </td>
                  <td>
                    <div>{{ formatDate(pol.period_from) }} &rarr; {{ formatDate(pol.period_to) }}</div>
                    <div
                      v-if="pol.status === 'active' && daysUntil(pol.period_to) !== null && daysUntil(pol.period_to) <= 60"
                      class="text-danger fs-xs fw-semibold"
                    >
                      Expires in {{ daysUntil(pol.period_to) }} days
                    </div>
                  </td>
                  <td class="text-end">{{ formatMoney(pol.sum_insured, pol.currency?.code) }}</td>
                  <td class="text-end fw-semibold">{{ formatMoney(pol.gross_premium, pol.currency?.code) }}</td>
                  <td>
                    <span class="badge text-uppercase" :class="statusBadgeClass(pol.status)">
                      {{ pol.status }}
                    </span>
                  </td>
                  <td class="text-end">
                    <router-link :to="`/policies/${pol.x_id}`" class="btn btn-sm btn-alt-primary">
                      View
                    </router-link>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-if="pagination.last_page > 1" class="block-content block-content-full bg-body-light d-flex justify-content-end">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item" :class="{ disabled: pagination.current_page <= 1 }">
              <button class="page-link" @click="fetchPolicies(pagination.current_page - 1)">Prev</button>
            </li>
            <li
              v-for="p in pagination.last_page"
              :key="p"
              class="page-item"
              :class="{ active: p === pagination.current_page }"
            >
              <button class="page-link" @click="fetchPolicies(p)">{{ p }}</button>
            </li>
            <li class="page-item" :class="{ disabled: pagination.current_page >= pagination.last_page }">
              <button class="page-link" @click="fetchPolicies(pagination.current_page + 1)">Next</button>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import api from '../../api/client';
import { useMasterStore } from '../../stores/master';
import { daysUntil, formatDate, formatMoney, statusBadgeClass } from '../../utils/format';

const master = useMasterStore();
const loading = ref(true);
const tiles = ref({ active_policies: 0, total_premiums: 0, due_for_renewal: 0, total_var: 0 });
const policies = ref([]);
const pagination = ref({ current_page: 1, last_page: 1, total: 0 });
const filters = reactive({ search: '', status: '', risk_group_id: '', due_renewal: false });

async function fetchPolicies(page = 1) {
  loading.value = true;
  try {
    const { data } = await api.get('/policies', {
      params: {
        search: filters.search,
        status: filters.status,
        risk_group_id: filters.risk_group_id,
        due_renewal: filters.due_renewal ? 1 : 0,
        page,
      },
    });
    tiles.value = data.data.tiles;
    policies.value = data.data.policies.data || [];
    pagination.value = {
      current_page: data.data.policies.current_page,
      last_page: data.data.policies.last_page,
      total: data.data.policies.total,
    };
  } finally {
    loading.value = false;
  }
}

function filterByTile(mode) {
  if (mode === 'active') {
    filters.status = 'active';
    filters.due_renewal = false;
  } else if (mode === 'due') {
    filters.status = 'active';
    filters.due_renewal = true;
  }
  fetchPolicies(1);
}

onMounted(async () => {
  await master.load();
  await fetchPolicies(1);
});
</script>
