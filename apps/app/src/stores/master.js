import { defineStore } from 'pinia';
import api from '../api/client';

export const useMasterStore = defineStore('master', {
  state: () => ({
    loaded: false,
    currencies: [],
    countries: [],
    industries: [],
    riskGroups: [],
    riskTypes: [],
    causesOfLoss: [],
    brokers: [],
    underwriters: [],
    insuredParties: [],
    holdings: [],
    groups: [],
  }),
  actions: {
    async load(force = false) {
      if (this.loaded && !force) return;
      const { data } = await api.get('/master/bootstrap');
      const d = data.data;
      this.currencies = d.currencies || [];
      this.countries = d.countries || [];
      this.industries = d.industries || [];
      this.riskGroups = d.risk_groups || [];
      this.riskTypes = d.risk_types || [];
      this.causesOfLoss = d.causes_of_loss || [];
      this.brokers = d.brokers || [];
      this.underwriters = d.underwriters || [];
      this.insuredParties = d.insured_parties || [];
      this.holdings = d.holdings || [];
      this.groups = d.groups || [];
      this.loaded = true;
    },
  },
});
