<template>
  <div id="page-container">
    <main id="main-container">
      <div class="row g-0 justify-content-center bg-body-dark min-vh-100 align-items-center py-4">
        <div class="hero-static col-sm-10 col-md-8 col-lg-5 col-xl-4">
          <div class="block block-rounded block-themed mb-0 shadow-lg">
            <div class="block-header bg-dark">
              <h3 class="block-title">RiskExchange Admin Panel</h3>
            </div>
            <div class="block-content p-4">
              <div class="text-center mb-4">
                <span class="badge bg-dark fs-6 px-3 py-2 mb-2">RX ADMIN</span>
                <h4 class="fw-bold mb-1">Platform Governance</h4>
                <p class="text-muted fs-sm mb-0">Sign in with an administrator account</p>
              </div>

              <div
                class="alert alert-warning d-flex align-items-start gap-2 py-2 px-3 mb-3 fs-xs"
                role="note"
              >
                <i class="fa fa-circle-info mt-1 flex-shrink-0"></i>
                <div>
                  <div class="fw-bold mb-1">Portfolio Disclaimer</div>
                  <div>
                    This application is a simplified replica of the <strong>ARX Platform</strong>,
                    re-implemented and deployed <strong>strictly for personal portfolio and demonstration purposes only</strong>.
                    It is non-commercial, uses synthetic sample data, and is not affiliated with or endorsed by the official ARX Platform.
                  </div>
                </div>
              </div>

              <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

              <form @submit.prevent="submit">
                <div class="mb-3">
                  <label class="form-label fw-semibold">Admin Email</label>
                  <input v-model="form.email" type="email" class="form-control form-control-lg" required />
                </div>
                <div class="mb-3">
                  <label class="form-label fw-semibold">Password</label>
                  <input v-model="form.password" type="password" class="form-control form-control-lg" required />
                </div>
                <button type="submit" class="btn btn-lg btn-dark w-100 mb-3" :disabled="loading">
                  {{ loading ? 'Authenticating...' : 'Sign In to Admin' }}
                </button>
              </form>

              <div class="border-top pt-3">
                <button
                  type="button"
                  class="btn btn-sm btn-alt-primary w-100"
                  @click="fillDemoAdmin"
                >
                  Sign in as Demo Platform Admin (Elena Vance)
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAdminAuthStore } from '../stores/auth';
import { extractErrorMessage } from '../utils/format';

const auth = useAdminAuthStore();
const router = useRouter();

const form = reactive({
  email: 'admin@riskexchange.demo',
  password: 'Password123!',
});
const loading = ref(false);
const errorMsg = ref('');

async function submit() {
  loading.value = true;
  errorMsg.value = '';
  try {
    await auth.login(form);
    router.push('/dashboard');
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Admin authentication failed.');
  } finally {
    loading.value = false;
  }
}

function fillDemoAdmin() {
  form.email = 'admin@riskexchange.demo';
  form.password = 'Password123!';
  submit();
}
</script>
