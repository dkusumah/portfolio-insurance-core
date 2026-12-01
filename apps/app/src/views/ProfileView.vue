<template>
  <div>
    <div class="bg-body-light">
      <div class="content content-full">
        <h1 class="fs-3 fw-semibold my-2">Profile Settings</h1>
      </div>
    </div>

    <div class="content">
      <div class="block block-rounded col-lg-8">
        <div class="block-header block-header-default">
          <h3 class="block-title">Account Information</h3>
        </div>
        <div class="block-content p-4">
          <div v-if="notice" class="alert alert-success py-2 fs-sm">{{ notice }}</div>
          <div v-if="errorMsg" class="alert alert-danger py-2 fs-sm">{{ errorMsg }}</div>

          <form @submit.prevent="save">
            <div class="mb-3">
              <label class="form-label">Full Name</label>
              <input v-model="form.name" type="text" class="form-control" required />
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input :value="auth.user?.email" type="email" class="form-control" disabled />
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Job Title</label>
                <input v-model="form.job_title" type="text" class="form-control" />
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Phone</label>
              <input v-model="form.phone" type="text" class="form-control" />
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">New Password (optional)</label>
                <input v-model="form.password" type="password" class="form-control" minlength="8" />
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Confirm New Password</label>
                <input v-model="form.password_confirmation" type="password" class="form-control" />
              </div>
            </div>
            <button type="submit" class="btn btn-primary" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save Changes' }}
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, watchEffect } from 'vue';
import api from '../api/client';
import { useAuthStore } from '../stores/auth';
import { extractErrorMessage } from '../utils/format';

const auth = useAuthStore();
const saving = ref(false);
const notice = ref('');
const errorMsg = ref('');

const form = reactive({
  name: '',
  job_title: '',
  phone: '',
  password: '',
  password_confirmation: '',
});

watchEffect(() => {
  if (auth.user) {
    form.name = auth.user.name || '';
    form.job_title = auth.user.job_title || '';
    form.phone = auth.user.phone || '';
  }
});

async function save() {
  saving.value = true;
  notice.value = '';
  errorMsg.value = '';
  try {
    const payload = {
      name: form.name,
      job_title: form.job_title,
      phone: form.phone,
    };
    if (form.password) {
      payload.password = form.password;
      payload.password_confirmation = form.password_confirmation;
    }
    const { data } = await api.put('/auth/profile', payload);
    auth.user = data.data;
    localStorage.setItem('rx_app_user', JSON.stringify(data.data));
    form.password = '';
    form.password_confirmation = '';
    notice.value = 'Profile updated successfully.';
  } catch (err) {
    errorMsg.value = extractErrorMessage(err);
  } finally {
    saving.value = false;
  }
}
</script>
