<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <h1 class="fs-3 fw-semibold my-2">Verify Insured Party</h1>
      </div>
    </div>

    <div class="content">
      <div v-if="notice" class="alert alert-success py-2 fs-sm">{{ notice }}</div>
      <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

      <div class="block block-rounded">
        <ul class="nav nav-tabs nav-tabs-block">
          <li class="nav-item">
            <button class="nav-link" :class="{ active: bucket === 'pending' }" @click="switchBucket('pending')">
              Active Requests
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" :class="{ active: bucket === 'history' }" @click="switchBucket('history')">
              Histories
            </button>
          </li>
        </ul>

        <div class="block-content p-0">
          <div v-if="loading" class="text-center py-5"><div class="spinner-border text-primary"></div></div>
          <div v-else class="table-responsive">
            <table class="table table-hover table-vcenter mb-0 fs-sm">
              <thead>
                <tr>
                  <th>Insured Party</th>
                  <th>Document &amp; Registration</th>
                  <th>Submitted By</th>
                  <th>Status</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!requests.length">
                  <td colspan="5" class="text-center text-muted py-4">No verification requests in this queue.</td>
                </tr>
                <tr v-for="req in requests" :key="req.x_id">
                  <td>
                    <div class="fw-semibold">{{ req.company?.name }}</div>
                    <div class="text-muted fs-xs">{{ req.company?.code }} &bull; {{ req.company?.city }}</div>
                  </td>
                  <td>
                    <div>{{ req.document_type }}</div>
                    <div class="text-muted fs-xs">Ref: {{ req.document_number }} ({{ req.document_file_name }})</div>
                  </td>
                  <td>
                    <div>{{ req.requester?.name }}</div>
                    <div class="text-muted fs-xs">{{ formatDate(req.created_at) }}</div>
                  </td>
                  <td>
                    <span class="badge text-uppercase" :class="statusBadgeClass(req.status)">{{ req.status }}</span>
                    <div v-if="req.rejection_reason" class="text-danger fs-xs mt-1">{{ req.rejection_reason }}</div>
                  </td>
                  <td class="text-end">
                    <button type="button" class="btn btn-sm btn-alt-primary" @click="selected = req">
                      Inspect &amp; Review
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Verification Inspection Modal -->
    <div v-if="selected" class="modal d-block" style="background: rgba(0,0,0,.5);" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title text-white">Verification Review: {{ selected.company?.name }}</h5>
            <button type="button" class="btn-close btn-close-white" @click="closeModal"></button>
          </div>
          <div class="modal-body fs-sm">
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <strong>Entity Code:</strong> {{ selected.company?.code }}
              </div>
              <div class="col-md-6">
                <strong>Location:</strong> {{ selected.company?.city }}, {{ selected.company?.country?.name }}
              </div>
              <div class="col-md-6">
                <strong>Document Type:</strong> {{ selected.document_type }}
              </div>
              <div class="col-md-6">
                <strong>Document Number:</strong> {{ selected.document_number }}
              </div>
              <div class="col-12">
                <strong>Submitted File:</strong> <code>{{ selected.document_file_name }}</code>
              </div>
              <div class="col-12">
                <strong>Applicant Notes:</strong> {{ selected.notes || '—' }}
              </div>
            </div>

            <div v-if="selected.status === 'pending'" class="border-top pt-3">
              <label class="form-label fw-semibold">Rejection Reason (required only if rejecting)</label>
              <textarea v-model="rejectionReason" class="form-control" rows="2" placeholder="Provide reason if rejecting..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-alt-secondary" @click="closeModal">Close</button>
            <template v-if="selected.status === 'pending'">
              <button type="button" class="btn btn-danger" :disabled="processing" @click="reject(selected.x_id)">
                Reject
              </button>
              <button type="button" class="btn btn-success" :disabled="processing" @click="approve(selected.x_id)">
                <i class="fa fa-check me-1"></i> Verify &amp; Approve
              </button>
            </template>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../api/client';
import { useAdminStore } from '../stores/admin';
import { extractErrorMessage, formatDate, statusBadgeClass } from '../utils/format';

const adminStore = useAdminStore();
const bucket = ref('pending');
const loading = ref(true);
const requests = ref([]);
const selected = ref(null);
const rejectionReason = ref('');
const processing = ref(false);
const notice = ref('');
const errorMsg = ref('');

async function load() {
  loading.value = true;
  try {
    const { data } = await api.get('/admin/verifications', { params: { bucket: bucket.value } });
    requests.value = data.data.requests.data || [];
    adminStore.pendingVerificationsCount = data.data.pending_count || 0;
  } finally {
    loading.value = false;
  }
}

function switchBucket(next) {
  bucket.value = next;
  load();
}

function closeModal() {
  selected.value = null;
  rejectionReason.value = '';
}

async function approve(xId) {
  processing.value = true;
  errorMsg.value = '';
  try {
    await api.post(`/admin/verifications/${xId}/approve`);
    notice.value = 'Insured party verified successfully.';
    closeModal();
    await load();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  } finally {
    processing.value = false;
  }
}

async function reject(xId) {
  if (!rejectionReason.value.trim()) {
    errorMsg.value = 'Please enter a rejection reason.';
    return;
  }
  processing.value = true;
  errorMsg.value = '';
  try {
    await api.post(`/admin/verifications/${xId}/reject`, { rejection_reason: rejectionReason.value });
    notice.value = 'Verification request rejected.';
    closeModal();
    await load();
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  } finally {
    processing.value = false;
  }
}

onMounted(load);
</script>
