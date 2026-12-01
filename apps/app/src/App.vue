<template>
  <router-view />
</template>

<style>
.verified-badge {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #3498db;
  font-size: 1.25rem;
}

.verified-badge .fa-check {
  position: absolute;
  color: #fff;
  font-size: 0.62rem;
}

.cursor-pointer {
  cursor: pointer;
}
</style>
