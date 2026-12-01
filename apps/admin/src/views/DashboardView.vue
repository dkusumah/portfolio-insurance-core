<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <div class="d-flex justify-content-between align-items-center">
          <h1 class="fs-3 fw-semibold my-2">Admin Dashboard</h1>
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
              <li class="breadcrumb-item">Admin</li>
              <li class="breadcrumb-item active">Dashboard</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded mb-4">
        <div class="block-header block-header-default">
          <h3 class="block-title">Hi {{ auth.user?.name }}, welcome to the RiskExchange Admin Panel</h3>
        </div>
        <div class="block-content">
          <p class="mb-0 text-muted">
            Govern insured party corporate hierarchies, review KYC verification requests, maintain insurance type &amp; cause-of-loss references, and manage user accounts via the REST API.
          </p>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3">
          <router-link class="block block-rounded block-link-shadow h-100 mb-0" to="/parties-management/insured-party">
            <div class="block-content block-content-full d-flex justify-content-between align-items-center">
              <i class="fa fa-2x fa-building text-primary"></i>
              <div class="text-end">
                <div class="fs-2 fw-bold">{{ stats.insured_parties_count || 0 }}</div>
                <div class="fs-sm text-muted">Insured Parties ({{ stats.verified_parties_count || 0 }} Verified)</div>
              </div>
            </div>
          </router-link>
        </div>
        <div class="col-md-6 col-xl-3">
          <router-link class="block block-rounded block-link-shadow h-100 mb-0" to="/parties-management/insured-party-verify">
            <div class="block-content block-content-full d-flex justify-content-between align-items-center">
              <i class="fa fa-2x fa-clipboard-check text-danger"></i>
              <div class="text-end">
                <div class="fs-2 fw-bold text-danger">{{ stats.pending_verifications_count || 0 }}</div>
                <div class="fs-sm text-muted">Pending Verifications</div>
              </div>
            </div>
          </router-link>
        </div>
        <div class="col-md-6 col-xl-3">
          <router-link class="block block-rounded block-link-shadow h-100 mb-0" to="/parties-management/counterparties">
            <div class="block-content block-content-full d-flex justify-content-between align-items-center">
              <i class="fa fa-2x fa-handshake text-success"></i>
              <div class="text-end">
                <div class="fs-2 fw-bold">{{ (stats.brokers_count || 0) + (stats.underwriters_count || 0) }}</div>
                <div class="fs-sm text-muted">Brokers &amp; Underwriters</div>
              </div>
            </div>
          </router-link>
        </div>
        <div class="col-md-6 col-xl-3">
          <router-link class="block block-rounded block-link-shadow h-100 mb-0" to="/user-management/active-user">
            <div class="block-content block-content-full d-flex justify-content-between align-items-center">
              <i class="fa fa-2x fa-users text-info"></i>
              <div class="text-end">
                <div class="fs-2 fw-bold">{{ stats.active_users_count || 0 }}</div>
                <div class="fs-sm text-muted">Active Users ({{ stats.inactive_users_count || 0 }} Inactive)</div>
              </div>
            </div>
          </router-link>
        </div>
      </div>

      <div class="block block-rounded">
        <div class="block-header block-header-default">
          <h3 class="block-title">Pending Insured Party Verification Queue</h3>
          <div class="block-options">
            <router-link to="/parties-management/insured-party-verify" class="btn btn-sm btn-primary">
              Open Verification Console
            </router-link>
          </div>
        </div>
        <div class="block-content p-0">
          <table class="table table-hover table-vcenter mb-0 fs-sm">
            <thead>
              <tr>
                <th>Entity</th>
                <th>Document Type</th>
                <th>Registration No</th>
                <th>Requested By</th>
                <th>Submitted</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!pending.length">
                <td colspan="6" class="text-center text-muted py-4">No pending verification requests.</td>
              </tr>
              <tr v-for="req in pending" :key="req.x_id">
                <td>
                  <div class="fw-semibold">{{ req.company?.name }}</div>
                  <div class="text-muted fs-xs">{{ req.company?.code }} &bull; {{ req.company?.country?.name }}</div>
                </td>
                <td>{{ req.document_type }}</td>
                <td><span class="badge bg-secondary">{{ req.document_number }}</span></td>
                <td>{{ req.requester?.name }}</td>
                <td>{{ formatDate(req.created_at) }}</td>
                <td class="text-end">
                  <router-link to="/parties-management/insured-party-verify" class="btn btn-sm btn-alt-primary">
                    Review
                  </router-link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useAdminAuthStore } from '../stores/auth';
import { useAdminStore } from '../stores/admin';
import { formatDate } from '../utils/format';

const auth = useAdminAuthStore();
const adminStore = useAdminStore();
const stats = ref({});
const pending = ref([]);

onMounted(async () => {
  const data = await adminStore.refreshBadges();
  stats.value = data.stats || {};
  pending.value = data.pending_verifications || [];
});
</script>
