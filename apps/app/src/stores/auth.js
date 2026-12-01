import { defineStore } from 'pinia';
import api from '../api/client';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('rx_app_token') || null,
    user: JSON.parse(localStorage.getItem('rx_app_user') || 'null'),
  }),
  getters: {
    isAuthenticated: (state) => Boolean(state.token),
  },
  actions: {
    setSession(token, user) {
      this.token = token;
      this.user = user;
      localStorage.setItem('rx_app_token', token);
      localStorage.setItem('rx_app_user', JSON.stringify(user));
    },
    async login(credentials) {
      const { data } = await api.post('/auth/login', credentials);
      this.setSession(data.data.token, data.data.user);
      return data.data.user;
    },
    async register(payload) {
      const { data } = await api.post('/auth/register', payload);
      this.setSession(data.data.token, data.data.user);
      return data.data.user;
    },
    async fetchMe() {
      if (!this.token) return null;
      const { data } = await api.get('/auth/me');
      this.user = data.data;
      localStorage.setItem('rx_app_user', JSON.stringify(this.user));
      return this.user;
    },
    async logout() {
      try {
        if (this.token) await api.post('/auth/logout');
      } catch {
        // Ignore token revocation errors on client logout
      } finally {
        this.token = null;
        this.user = null;
        localStorage.removeItem('rx_app_token');
        localStorage.removeItem('rx_app_user');
      }
    },
  },
});
