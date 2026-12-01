import { createRouter, createWebHistory } from 'vue-router';
import { useAdminAuthStore } from '../stores/auth';

import AdminLayout from '../layouts/AdminLayout.vue';
import LoginView from '../views/LoginView.vue';
import DashboardView from '../views/DashboardView.vue';
import PartiesView from '../views/PartiesView.vue';
import VerificationListView from '../views/VerificationListView.vue';
import ReferencesView from '../views/ReferencesView.vue';
import UsersView from '../views/UsersView.vue';

const routes = [
  { path: '/login', name: 'login', component: LoginView, meta: { guest: true } },
  {
    path: '/',
    component: AdminLayout,
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/dashboard' },
      { path: 'dashboard', name: 'dashboard', component: DashboardView },
      {
        path: 'parties-management/insured-party-holding',
        name: 'holdings',
        component: PartiesView,
        props: { entityType: 'HOLDING', title: 'Holding Companies' },
      },
      {
        path: 'parties-management/insured-party-group',
        name: 'groups',
        component: PartiesView,
        props: { entityType: 'GROUP', title: 'Insured Party Groups' },
      },
      {
        path: 'parties-management/insured-party',
        name: 'insured-parties',
        component: PartiesView,
        props: { entityType: 'INSUREDPARTY', title: 'Insured Parties' },
      },
      {
        path: 'parties-management/counterparties',
        name: 'counterparties',
        component: PartiesView,
        props: { entityType: 'COUNTERPARTIES', title: 'Brokers & Underwriters' },
      },
      {
        path: 'parties-management/insured-party-verify',
        name: 'verifications',
        component: VerificationListView,
      },
      {
        path: 'references/risk-type-group',
        name: 'ref-risk-groups',
        component: ReferencesView,
        props: { resource: 'risk-groups', title: 'Insurance Type Groups' },
      },
      {
        path: 'references/risk-type',
        name: 'ref-risk-types',
        component: ReferencesView,
        props: { resource: 'risk-types', title: 'Insurance Types' },
      },
      {
        path: 'references/cause-of-loss',
        name: 'ref-causes',
        component: ReferencesView,
        props: { resource: 'causes-of-loss', title: 'Causes of Loss' },
      },
      {
        path: 'references/currencies',
        name: 'ref-currencies',
        component: ReferencesView,
        props: { resource: 'currencies', title: 'Currencies & FX Rates' },
      },
      {
        path: 'user-management/active-user',
        name: 'active-users',
        component: UsersView,
        props: { statusFilter: 'active', title: 'Active Users' },
      },
      {
        path: 'user-management/inactive-user',
        name: 'inactive-users',
        component: UsersView,
        props: { statusFilter: 'inactive', title: 'Inactive Users' },
      },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach((to) => {
  const auth = useAdminAuthStore();
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login' };
  }
  if (to.meta.guest && auth.isAuthenticated) {
    return { name: 'dashboard' };
  }
  return true;
});

export default router;
