import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import BackendLayout from '../layouts/BackendLayout.vue';
import LoginView from '../views/auth/LoginView.vue';
import RegisterView from '../views/auth/RegisterView.vue';
import DashboardView from '../views/DashboardView.vue';
import InsuredPartyListView from '../views/insured-party/InsuredPartyListView.vue';
import InsuredPartyDetailView from '../views/insured-party/InsuredPartyDetailView.vue';
import PolicyListView from '../views/policy/PolicyListView.vue';
import PolicyFormView from '../views/policy/PolicyFormView.vue';
import PolicyDetailView from '../views/policy/PolicyDetailView.vue';
import ClaimListView from '../views/claim/ClaimListView.vue';
import ClaimFormView from '../views/claim/ClaimFormView.vue';
import ClaimDetailView from '../views/claim/ClaimDetailView.vue';
import ProfileView from '../views/ProfileView.vue';

const routes = [
  { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
  { path: '/register', name: 'register', component: RegisterView, meta: { guest: true } },
  {
    path: '/',
    component: BackendLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/dashboard' },
      { path: 'dashboard', name: 'dashboard', component: DashboardView },
      {
        path: 'insured-parties/holdings',
        name: 'holdings',
        component: InsuredPartyListView,
        props: { entityType: 'HOLDING', title: 'Holding Companies' },
      },
      {
        path: 'insured-parties/groups',
        name: 'groups',
        component: InsuredPartyListView,
        props: { entityType: 'GROUP', title: 'Insured Party Groups' },
      },
      {
        path: 'insured-parties',
        name: 'insured-parties',
        component: InsuredPartyListView,
        props: { entityType: 'INSUREDPARTY', title: 'Insured Party Management' },
      },
      {
        path: 'insured-parties/:id',
        name: 'insured-party-detail',
        component: InsuredPartyDetailView,
      },
      { path: 'policies', name: 'policies', component: PolicyListView },
      { path: 'policies/create', name: 'policy-create', component: PolicyFormView },
      { path: 'policies/:id/edit', name: 'policy-edit', component: PolicyFormView },
      { path: 'policies/:id', name: 'policy-detail', component: PolicyDetailView },
      { path: 'claims', name: 'claims', component: ClaimListView },
      { path: 'claims/create', name: 'claim-create', component: ClaimFormView },
      { path: 'claims/:id/edit', name: 'claim-edit', component: ClaimFormView },
      { path: 'claims/:id', name: 'claim-detail', component: ClaimDetailView },
      { path: 'profile', name: 'profile', component: ProfileView },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach((to) => {
  const auth = useAuthStore();
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' };
  }
  if (to.meta.guest && auth.isAuthenticated) {
    return { name: 'dashboard' };
  }
  return true;
});

export default router;
