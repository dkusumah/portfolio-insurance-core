<template>
  <div id="page-container">
    <main id="main-container">
      <div class="row g-0 justify-content-center bg-body-dark min-vh-100 align-items-center py-4">
        <div class="hero-static col-sm-10 col-md-8 col-lg-5 col-xl-4">
          <div class="block block-rounded block-themed mb-0 shadow-lg">
            <div class="block-header bg-primary-dark">
              <h3 class="block-title">RiskExchange Sign In</h3>
              <div class="block-options">
                <router-link class="btn-block-option fs-sm" to="/register">
                  <i class="fa fa-user-plus me-1"></i> Create Account
                </router-link>
              </div>
            </div>
            <div class="block-content p-4">
              <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center gap-2 mb-2">
                  <span class="badge bg-primary fs-5 px-3 py-2">RX</span>
                  <span class="fs-3 fw-bold text-dark">RiskExchange</span>
                </div>
                <p class="text-muted fs-sm mb-0">
                  Corporate Insurance, Policy &amp; Claims Management
                </p>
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
                  <label class="form-label fw-semibold">Email Address</label>
                  <input
                    v-model="form.email"
                    type="email"
                    class="form-control form-control-lg"
                    placeholder="demo@riskexchange.demo"
                    required
                  />
                </div>
                <div class="mb-3">
                  <label class="form-label fw-semibold">Password</label>
                  <input
                    v-model="form.password"
                    type="password"
                    class="form-control form-control-lg"
                    placeholder="Password"
                    required
                  />
                </div>
                <button type="submit" class="btn btn-lg btn-primary w-100 mb-3" :disabled="loading">
                  <i class="fa fa-sign-in-alt me-1"></i>
                  {{ loading ? 'Signing in...' : 'Sign In' }}
                </button>
              </form>

              <div class="border-top pt-3 mt-2">
                <div class="fs-xs text-uppercase fw-bold text-muted mb-2">
                  Portfolio Quick Demo Access
                </div>
                <div class="d-grid gap-2">
                  <button
                    type="button"
                    class="btn btn-sm btn-alt-primary"
                    @click="fillAndLogin('demo@riskexchange.demo', 'Password123!')"
                  >
                    Sign in as Demo Risk Manager (Marcus Chen)
                  </button>
                  <button
                    type="button"
                    class="btn btn-sm btn-alt-secondary"
                    @click="fillAndLogin('broker@riskexchange.demo', 'Password123!')"
                  >
                    Sign in as Demo Broker (Sarah Jenkins)
                  </button>
                </div>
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
import { useAuthStore } from '../../stores/auth';
import { extractErrorMessage } from '../../utils/format';

const auth = useAuthStore();
const router = useRouter();

const form = reactive({
  email: 'demo@riskexchange.demo',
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
    errorMsg.value = extractErrorMessage(err, 'Invalid credentials.');
  } finally {
    loading.value = false;
  }
}

function fillAndLogin(email, password) {
  form.email = email;
  form.password = password;
  submit();
}
</script>
