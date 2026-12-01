<template>
  <div
    id="page-container"
    :class="[
      'enable-page-overlay side-scroll page-header-fixed',
      sidebarOpen ? 'sidebar-o sidebar-o-xs' : '',
      sidebarDark ? 'sidebar-dark' : '',
      darkMode ? 'dark-mode sidebar-dark page-header-dark' : 'page-header-dark',
    ]"
  >
    <!-- Sidebar -->
    <nav id="sidebar" aria-label="Main Navigation">
      <div class="bg-header-dark">
        <div class="content-header bg-white-5">
          <router-link class="fw-semibold text-white tracking-wide" to="/dashboard">
            <span class="smini-visible">RX</span>
            <span class="smini-hidden">
              RiskExchange <span class="opacity-75">Admin</span>
            </span>
          </router-link>

          <div class="d-flex align-items-center gap-1">
            <button
              type="button"
              class="btn btn-sm btn-alt-secondary"
              title="Toggle Sidebar Theme"
              @click="sidebarDark = !sidebarDark"
            >
              <i class="fa" :class="sidebarDark ? 'fa-toggle-on' : 'fa-toggle-off'"></i>
            </button>
            <button
              type="button"
              class="btn btn-sm btn-alt-secondary"
              title="Toggle Dark Mode"
              @click="darkMode = !darkMode"
            >
              <i class="far fa-moon"></i>
            </button>
          </div>
        </div>
      </div>

      <div class="js-sidebar-scroll">
        <div class="content-side content-side-full">
          <ul class="nav-main">
            <li class="nav-main-item">
              <router-link class="nav-main-link" active-class="active" to="/dashboard">
                <i class="nav-main-link-icon fa fa-location-arrow"></i>
                <span class="nav-main-link-name">Dashboard</span>
              </router-link>
            </li>

            <li class="nav-main-heading">Platform</li>

            <li class="nav-main-item" :class="{ open: partiesMenuOpen }">
              <a
                class="nav-main-link nav-main-link-submenu"
                href="javascript:void(0)"
                @click="partiesMenuOpen = !partiesMenuOpen"
              >
                <i class="nav-main-link-icon fa fa-building-shield"></i>
                <span class="nav-main-link-name">Parties Management</span>
                <span
                  v-if="adminStore.pendingVerificationsCount > 0"
                  class="nav-main-link-badge badge rounded-pill bg-danger"
                >
                  {{ adminStore.pendingVerificationsCount }}
                </span>
              </a>
              <ul class="nav-main-submenu">
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/parties-management/insured-party-holding">
                    <span class="nav-main-link-name">Holdings</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/parties-management/insured-party-group">
                    <span class="nav-main-link-name">Groups</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/parties-management/insured-party">
                    <span class="nav-main-link-name">Insured Parties</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/parties-management/insured-party-verify">
                    <span class="nav-main-link-name">Verification Requests</span>
                    <span
                      v-if="adminStore.pendingVerificationsCount > 0"
                      class="nav-main-link-badge badge rounded-pill bg-danger"
                    >
                      {{ adminStore.pendingVerificationsCount }}
                    </span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/parties-management/counterparties">
                    <span class="nav-main-link-name">Brokers &amp; Underwriters</span>
                  </router-link>
                </li>
              </ul>
            </li>

            <li class="nav-main-item" :class="{ open: referencesMenuOpen }">
              <a
                class="nav-main-link nav-main-link-submenu"
                href="javascript:void(0)"
                @click="referencesMenuOpen = !referencesMenuOpen"
              >
                <i class="nav-main-link-icon fa fa-lightbulb"></i>
                <span class="nav-main-link-name">References</span>
              </a>
              <ul class="nav-main-submenu">
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/references/risk-type-group">
                    <span class="nav-main-link-name">Insurance Type Group</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/references/risk-type">
                    <span class="nav-main-link-name">Insurance Type</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/references/cause-of-loss">
                    <span class="nav-main-link-name">Cause Of Loss</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/references/currencies">
                    <span class="nav-main-link-name">Currencies</span>
                  </router-link>
                </li>
              </ul>
            </li>

            <li class="nav-main-item" :class="{ open: usersMenuOpen }">
              <a
                class="nav-main-link nav-main-link-submenu"
                href="javascript:void(0)"
                @click="usersMenuOpen = !usersMenuOpen"
              >
                <i class="nav-main-link-icon fa fa-users"></i>
                <span class="nav-main-link-name">User Management</span>
              </a>
              <ul class="nav-main-submenu">
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/user-management/active-user">
                    <span class="nav-main-link-name">Active Users</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/user-management/inactive-user">
                    <span class="nav-main-link-name">Inactive Users</span>
                  </router-link>
                </li>
              </ul>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Header -->
    <header id="page-header">
      <div class="content-header">
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-alt-secondary" @click="sidebarOpen = !sidebarOpen">
            <i class="fa fa-fw fa-bars"></i>
          </button>
          <span class="d-none d-md-inline-block text-white-75 fs-sm">
            Platform Governance &amp; Master Administration
          </span>
        </div>

        <div class="dropdown d-inline-block">
          <button type="button" class="btn btn-alt-secondary" @click="userMenuOpen = !userMenuOpen">
            <i class="fa fa-fw fa-user-shield me-1"></i>
            <span>{{ auth.user?.name || 'Admin' }}</span>
            <i class="fa fa-fw fa-angle-down opacity-50 ms-1"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end p-0" :class="{ show: userMenuOpen }" style="right: 0;">
            <div class="bg-primary-dark rounded-top fw-semibold text-white text-center p-3">
              <div>{{ auth.user?.name }}</div>
              <div class="fs-xs opacity-75">Platform Administrator</div>
            </div>
            <div class="p-2">
              <a class="dropdown-item text-danger" href="javascript:void(0)" @click="handleLogout">
                <i class="far fa-fw fa-arrow-alt-circle-left me-1"></i> Sign Out
              </a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <main id="main-container">
      <router-view />
    </main>

    <footer id="page-footer" class="bg-body-light">
      <div class="content py-3 fs-sm d-flex justify-content-between">
        <span><span class="fw-semibold">RiskExchange</span> Admin Panel</span>
        <span class="text-muted">Frontend SPA &rarr; Laravel REST API</span>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAdminAuthStore } from '../stores/auth';
import { useAdminStore } from '../stores/admin';

const auth = useAdminAuthStore();
const adminStore = useAdminStore();
const router = useRouter();

const sidebarOpen = ref(true);
const sidebarDark = ref(true);
const darkMode = ref(false);
const userMenuOpen = ref(false);
const partiesMenuOpen = ref(true);
const referencesMenuOpen = ref(true);
const usersMenuOpen = ref(true);

async function handleLogout() {
  userMenuOpen.value = false;
  await auth.logout();
  router.push('/login');
}

onMounted(() => {
  adminStore.refreshBadges().catch(() => null);
  adminStore.loadMaster().catch(() => null);
});
</script>
