<template>
  <div id="page-container">
    <main id="main-container">
      <div class="row g-0 justify-content-center bg-body-dark min-vh-100 align-items-center py-4">
        <div class="hero-static col-sm-10 col-md-8 col-lg-5">
          <div class="block block-rounded block-themed mb-0 shadow-lg">
            <div class="block-header bg-primary-dark">
              <h3 class="block-title">Create RiskExchange Account</h3>
              <div class="block-options">
                <router-link class="btn-block-option fs-sm" to="/login">
                  <i class="fa fa-sign-in-alt me-1"></i> Sign In
                </router-link>
              </div>
            </div>
            <div class="block-content p-4">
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
                  <label class="form-label">Full Name</label>
                  <input v-model="form.name" type="text" class="form-control" required />
                </div>
                <div class="mb-3">
                  <label class="form-label">Job Title</label>
                  <input v-model="form.job_title" type="text" class="form-control" placeholder="Risk Manager" />
                </div>
                <div class="mb-3">
                  <label class="form-label">Email Address</label>
                  <input v-model="form.email" type="email" class="form-control" required />
                </div>
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Password</label>
                    <input v-model="form.password" type="password" class="form-control" minlength="8" required />
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input v-model="form.password_confirmation" type="password" class="form-control" minlength="8" required />
                  </div>
                </div>
                <button type="submit" class="btn btn-primary w-100" :disabled="loading">
                  {{ loading ? 'Creating account...' : 'Register Account' }}
                </button>
              </form>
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
  name: '',
  job_title: '',
  email: '',
  password: '',
  password_confirmation: '',
});
const loading = ref(false);
const errorMsg = ref('');

async function submit() {
  loading.value = true;
  errorMsg.value = '';
  try {
    await auth.register(form);
    router.push('/dashboard');
  } catch (err) {
    errorMsg.value = extractErrorMessage(err, 'Registration failed.');
  } finally {
    loading.value = false;
  }
}
</script>
