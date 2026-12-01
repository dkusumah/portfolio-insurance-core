import { defineStore } from 'pinia';
import api from '../api/client';

export const useAdminAuthStore = defineStore('adminAuth', {
  state: () => ({
    token: localStorage.getItem('rx_admin_token') || null,
    user: JSON.parse(localStorage.getItem('rx_admin_user') || 'null'),
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.token && state.user?.role === 'admin'),
  },
  actions: {
    async login(credentials) {
      const { data } = await api.post('/auth/login', credentials);
      const user = data.data.user;
      if (user.role !== 'admin') {
        throw new Error('Administrator privileges are required to access the Admin Panel.');
      }
      this.token = data.data.token;
      this.user = user;
      localStorage.setItem('rx_admin_token', this.token);
      localStorage.setItem('rx_admin_user', JSON.stringify(this.user));
      return user;
    },
    async logout() {
      try {
        if (this.token) await api.post('/auth/logout');
      } catch {
        // Ignore logout errors
      } finally {
        this.token = null;
        this.user = null;
        localStorage.removeItem('rx_admin_token');
        localStorage.removeItem('rx_admin_user');
      }
    },
  },
});
