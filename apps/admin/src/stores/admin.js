import { defineStore } from 'pinia';
import api from '../api/client';

export const useAdminStore = defineStore('adminState', {
  state: () => ({
    pendingVerificationsCount: 0,
    master: {
      countries: [],
      industries: [],
      riskGroups: [],
      holdings: [],
      groups: [],
    },
  }),
  actions: {
    async refreshBadges() {
      const { data } = await api.get('/admin/dashboard');
      this.pendingVerificationsCount = data.data.stats.pending_verifications_count || 0;
      return data.data;
    },
    async loadMaster() {
      const { data } = await api.get('/master/bootstrap');
      const d = data.data;
      this.master.countries = d.countries || [];
      this.master.industries = d.industries || [];
      this.master.riskGroups = d.risk_groups || [];
      this.master.holdings = d.holdings || [];
      this.master.groups = d.groups || [];
    },
  },
});
