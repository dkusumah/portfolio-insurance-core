<template>
  <div
    id="page-container"
    :class="[
      'enable-page-overlay side-scroll page-header-fixed',
      sidebarOpen ? 'sidebar-o sidebar-o-xs' : '',
      sidebarMini ? 'sidebar-mini' : '',
      sidebarDark ? 'sidebar-dark' : '',
      headerDark ? 'page-header-dark' : '',
      darkMode ? 'dark-mode sidebar-dark page-header-dark' : '',
      sideOverlayOpen ? 'side-overlay-o' : '',
    ]"
  >
    <!-- Side Overlay -->
    <aside id="side-overlay">
      <div class="bg-image" style="background-image: url('/media/various/bg_side_overlay_header.jpg');">
        <div class="bg-primary-op">
          <div class="content-header">
            <img class="img-avatar img-avatar48" src="/media/avatars/avatar10.jpg" alt="Avatar" />
            <div class="ms-2">
              <div class="text-white fw-semibold">{{ auth.user?.name || 'User' }}</div>
              <div class="text-white-75 fs-sm">{{ auth.user?.job_title || 'Risk Manager' }}</div>
            </div>
            <a class="ms-auto text-white" href="javascript:void(0)" @click="sideOverlayOpen = false">
              <i class="fa fa-times-circle"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="content-side">
        <div class="block pull-x mb-0">
          <div class="block-content block-content-sm block-content-full bg-body">
            <span class="text-uppercase fs-sm fw-bold">Color Themes</span>
          </div>
          <div class="block-content block-content-full">
            <div class="row g-sm text-center">
              <div v-for="t in themes" :key="t.name" class="col-4 mb-1">
                <a
                  class="d-block py-3 text-white fs-sm fw-semibold"
                  :class="t.bg"
                  href="javascript:void(0)"
                  @click="setTheme(t.href)"
                >
                  {{ t.label }}
                </a>
              </div>
            </div>
          </div>

          <div class="block-content block-content-sm block-content-full bg-body">
            <span class="text-uppercase fs-sm fw-bold">Layout Preferences</span>
          </div>
          <div class="block-content block-content-full">
            <div class="row g-sm text-center">
              <div class="col-6 mb-1">
                <button type="button" class="btn w-100 py-2 bg-body-dark fw-semibold" @click="sidebarDark = !sidebarDark">
                  {{ sidebarDark ? 'Light Sidebar' : 'Dark Sidebar' }}
                </button>
              </div>
              <div class="col-6 mb-1">
                <button type="button" class="btn w-100 py-2 bg-body-dark fw-semibold" @click="darkMode = !darkMode">
                  {{ darkMode ? 'Light Mode' : 'Dark Mode' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </aside>

    <!-- Sidebar -->
    <nav id="sidebar" aria-label="Main Navigation">
      <div class="bg-header-dark">
        <div class="content-header bg-white-5">
          <router-link class="fw-semibold text-white tracking-wide" to="/dashboard">
            <span class="smini-visible">
              R<span class="opacity-75">X</span>
            </span>
            <span class="smini-hidden d-inline-flex align-items-center gap-2">
              <span class="badge bg-primary px-2 py-1">RX</span>
              <span>Risk<span class="opacity-75">Exchange</span></span>
            </span>
          </router-link>

          <div class="d-flex align-items-center gap-1">
            <button
              type="button"
              class="btn btn-sm btn-alt-secondary"
              title="Toggle Sidebar Style"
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
            <button
              type="button"
              class="btn btn-sm btn-alt-secondary d-lg-none"
              @click="sidebarOpen = false"
            >
              <i class="fa fa-times-circle"></i>
            </button>
          </div>
        </div>
      </div>

      <div class="js-sidebar-scroll">
        <div class="content-side content-side-full">
          <ul class="nav-main">
            <li class="nav-main-item">
              <router-link class="nav-main-link" active-class="active" to="/dashboard">
                <i class="nav-main-link-icon fa fa-gauge-high"></i>
                <span class="nav-main-link-name">Dashboard</span>
              </router-link>
            </li>

            <li class="nav-main-heading">Core Modules</li>

            <li class="nav-main-item" :class="{ open: insuredMenuOpen }">
              <a
                class="nav-main-link nav-main-link-submenu"
                :class="{ active: route.path.startsWith('/insured-parties') }"
                href="javascript:void(0)"
                @click="insuredMenuOpen = !insuredMenuOpen"
              >
                <i class="nav-main-link-icon fa fa-building"></i>
                <span class="nav-main-link-name">Insured Party</span>
              </a>
              <ul class="nav-main-submenu">
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/insured-parties/holdings">
                    <span class="nav-main-link-name">Holdings</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/insured-parties/groups">
                    <span class="nav-main-link-name">Groups</span>
                  </router-link>
                </li>
                <li class="nav-main-item">
                  <router-link class="nav-main-link" active-class="active" to="/insured-parties">
                    <span class="nav-main-link-name">Insured Parties</span>
                  </router-link>
                </li>
              </ul>
            </li>

            <li class="nav-main-item">
              <router-link
                class="nav-main-link"
                :class="{ active: route.path.startsWith('/policies') }"
                to="/policies"
              >
                <i class="nav-main-link-icon fa fa-file-contract"></i>
                <span class="nav-main-link-name">Policy Management</span>
              </router-link>
            </li>

            <li class="nav-main-item">
              <router-link
                class="nav-main-link"
                :class="{ active: route.path.startsWith('/claims') }"
                to="/claims"
              >
                <i class="nav-main-link-icon fa fa-shield-halved"></i>
                <span class="nav-main-link-name">Claim Management</span>
              </router-link>
            </li>

            <li class="nav-main-heading">Account</li>
            <li class="nav-main-item">
              <router-link class="nav-main-link" active-class="active" to="/profile">
                <i class="nav-main-link-icon fa fa-user-gear"></i>
                <span class="nav-main-link-name">Profile Settings</span>
              </router-link>
            </li>
          </ul>
        </div>
      </div>

      <div class="text-center py-2 border-top border-white-10 fs-xs text-muted">
        RiskExchange v1.0 Portfolio
      </div>
    </nav>

    <!-- Header -->
    <header id="page-header">
      <div class="content-header">
        <div class="space-x-1 d-flex align-items-center">
          <button
            type="button"
            class="btn btn-alt-secondary"
            @click="toggleSidebar"
          >
            <i class="fa fa-fw fa-bars"></i>
          </button>
          <span class="d-none d-md-inline-block text-white-75 fs-sm ms-2">
            Corporate Insurance &amp; Risk Management Workspace
          </span>
        </div>

        <div class="space-x-2 d-flex align-items-center">
          <div class="dropdown d-inline-block">
            <button
              type="button"
              class="btn btn-alt-secondary"
              @click="userMenuOpen = !userMenuOpen"
            >
              <i class="fa fa-fw fa-user me-1"></i>
              <span class="d-none d-sm-inline-block">{{ auth.user?.name || 'Account' }}</span>
              <i class="fa fa-fw fa-angle-down opacity-50 ms-1"></i>
            </button>
            <div
              class="dropdown-menu dropdown-menu-end p-0"
              :class="{ show: userMenuOpen }"
              style="right: 0;"
            >
              <div class="bg-primary-dark rounded-top fw-semibold text-white text-center p-3">
                <div>{{ auth.user?.name }}</div>
                <div class="fs-xs opacity-75 text-uppercase">{{ auth.user?.role }}</div>
              </div>
              <div class="p-2">
                <router-link class="dropdown-item" to="/profile" @click="userMenuOpen = false">
                  <i class="far fa-fw fa-user me-1"></i> Profile
                </router-link>
                <div role="separator" class="dropdown-divider"></div>
                <a class="dropdown-item text-danger" href="javascript:void(0)" @click="handleLogout">
                  <i class="far fa-fw fa-arrow-alt-circle-left me-1"></i> Sign Out
                </a>
              </div>
            </div>
          </div>

          <button type="button" class="btn btn-alt-secondary" @click="sideOverlayOpen = !sideOverlayOpen">
            <i class="far fa-fw fa-list-alt"></i>
          </button>
        </div>
      </div>
    </header>

    <!-- Main Container -->
    <main id="main-container">
      <router-view />
    </main>

    <!-- Footer -->
    <footer id="page-footer" class="bg-body-light">
      <div class="content py-3">
        <div class="row fs-sm">
          <div class="col-sm-6 order-sm-2 py-1 text-center text-sm-end">
            Insured Party &bull; Policy &bull; Claim Microservices
          </div>
          <div class="col-sm-6 order-sm-1 py-1 text-center text-sm-start">
            <span class="fw-semibold">RiskExchange</span> &copy; {{ new Date().getFullYear() }}
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { useMasterStore } from '../stores/master';

const auth = useAuthStore();
const master = useMasterStore();
const route = useRoute();
const router = useRouter();

const sidebarOpen = ref(true);
const sidebarMini = ref(false);
const sidebarDark = ref(false);
const headerDark = ref(true);
const darkMode = ref(false);
const sideOverlayOpen = ref(false);
const userMenuOpen = ref(false);
const insuredMenuOpen = ref(true);

const themes = [
  { name: 'default', label: 'Default', bg: 'bg-default', href: '' },
  { name: 'xwork', label: 'xWork', bg: 'bg-xwork', href: '/css/themes/xwork.css' },
  { name: 'xmodern', label: 'xModern', bg: 'bg-xmodern', href: '/css/themes/xmodern.css' },
  { name: 'xeco', label: 'xEco', bg: 'bg-xeco', href: '/css/themes/xeco.css' },
  { name: 'xsmooth', label: 'xSmooth', bg: 'bg-xsmooth', href: '/css/themes/xsmooth.css' },
  { name: 'xinspire', label: 'xInspire', bg: 'bg-xinspire', href: '/css/themes/xinspire.css' },
  { name: 'xdream', label: 'xDream', bg: 'bg-xdream', href: '/css/themes/xdream.css' },
  { name: 'xpro', label: 'xPro', bg: 'bg-xpro', href: '/css/themes/xpro.css' },
  { name: 'xplay', label: 'xPlay', bg: 'bg-xplay', href: '/css/themes/xplay.css' },
];

function setTheme(href) {
  const link = document.getElementById('css-theme');
  if (link) link.setAttribute('href', href);
}

function toggleSidebar() {
  if (window.innerWidth < 992) {
    sidebarOpen.value = !sidebarOpen.value;
  } else {
    sidebarOpen.value = !sidebarOpen.value;
  }
}

async function handleLogout() {
  userMenuOpen.value = false;
  await auth.logout();
  router.push('/login');
}

onMounted(async () => {
  await Promise.all([auth.fetchMe().catch(() => null), master.load().catch(() => null)]);
});
</script>
