<!--
/**
 * OrangeHRM is a comprehensive Human Resource Management (HRM) System that captures
 * all the essential functionalities required for any enterprise.
 * Copyright (C) 2006 OrangeHRM Inc., http://www.orangehrm.com
 *
 * OrangeHRM is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either
 * version 3 of the License, or (at your option) any later version.
 *
 * OrangeHRM is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with OrangeHRM.
 * If not, see <https://www.gnu.org/licenses/>.
 */
 -->

<template>
  <div v-if="selectedRole" class="role-preview-card">
    <div class="role-preview-header">
      <div>
        <span class="role-preview-title">
          Access Preview: {{ selectedRole.displayName || selectedRole.name }}
        </span>
        <span class="role-preview-badge">
          {{
            selectedRole.isPredefined
              ? selectedRole.name === 'Admin'
                ? 'Full System Access'
                : 'ESS Self-Service'
              : `${(selectedRole.screens || []).length} Screens Selected`
          }}
        </span>
      </div>
      <a
        v-if="!selectedRole.isPredefined"
        class="role-preview-manage-link"
        :href="userRolesUrl"
      >
        Edit Role Screens
      </a>
    </div>

    <div
      v-if="selectedRole.isPredefined && selectedRole.name === 'Admin'"
      class="role-preview-note"
    >
      Full access to all Admin, Employee Details, Leave, Time & Attendance,
      Documents, and Punch Report screens.
    </div>
    <div
      v-else-if="
        (selectedRole.isPredefined && selectedRole.name === 'ESS') ||
        groupedScreens.length === 0
      "
      class="role-preview-note"
    >
      ESS Self-Service only (Dashboard, My Info, Apply/My Leave, My Timesheets,
      My Documents).
      <span v-if="!selectedRole.isPredefined" class="role-preview-warn">
        No extra admin/manager screens are enabled on this role yet—use "Edit
        Role Screens" to grant screen access.
      </span>
    </div>
    <div v-else class="role-preview-groups">
      <div
        v-for="group in groupedScreens"
        :key="group.id"
        class="role-preview-group"
      >
        <span class="role-preview-module">{{ group.label }}:</span>
        <span
          v-for="scr in group.screens"
          :key="scr.key"
          class="role-preview-chip"
        >
          {{ scr.label }}
        </span>
      </div>
    </div>
  </div>
</template>

<script>
import {computed} from 'vue';

export default {
  name: 'RoleAccessPreview',
  props: {
    roleId: {
      type: [Number, String, null],
      default: null,
    },
    roleDetails: {
      type: Array,
      default: () => [],
    },
    permissionTree: {
      type: Array,
      default: () => [],
    },
  },
  setup(props) {
    const selectedRole = computed(() => {
      if (!props.roleId) return null;
      return (
        props.roleDetails.find((r) => Number(r.id) === Number(props.roleId)) ||
        null
      );
    });

    const groupedScreens = computed(() => {
      if (!selectedRole.value) return [];
      const allowedSet = new Set(selectedRole.value.screens || []);
      return props.permissionTree
        .map((mod) => ({
          id: mod.id,
          label: mod.label,
          screens: (mod.screens || []).filter((s) => allowedSet.has(s.key)),
        }))
        .filter((mod) => mod.screens.length > 0);
    });

    const userRolesUrl = `${window.appGlobal.baseUrl}/admin/viewUserRoles`;

    return {
      selectedRole,
      groupedScreens,
      userRolesUrl,
    };
  },
};
</script>

<style lang="scss" scoped>
.role-preview-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-left: 3px solid var(--oxd-primary-one-color, #0ea5e9);
  border-radius: 0.65rem;
  padding: 0.85rem 1rem;
  margin-bottom: 1.25rem;
}
.role-preview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.5rem;
}
.role-preview-title {
  font-size: 0.82rem;
  font-weight: 700;
  color: #0f172a;
  margin-right: 0.5rem;
}
.role-preview-badge {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 600;
  color: #0369a1;
  background: #e0f2fe;
  padding: 0.15rem 0.55rem;
  border-radius: 999px;
}
.role-preview-manage-link {
  font-size: 0.76rem;
  font-weight: 600;
  color: var(--oxd-primary-one-color, #0ea5e9);
  text-decoration: none;
  &:hover {
    text-decoration: underline;
  }
}
.role-preview-note {
  font-size: 0.78rem;
  color: #475569;
  line-height: 1.45;
}
.role-preview-warn {
  display: block;
  margin-top: 0.3rem;
  color: #b45309;
  font-weight: 500;
}
.role-preview-groups {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
.role-preview-group {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem;
}
.role-preview-module {
  font-size: 0.76rem;
  font-weight: 700;
  color: #334155;
  margin-right: 0.15rem;
}
.role-preview-chip {
  font-size: 0.72rem;
  background: #ffffff;
  border: 1px solid #cbd5e1;
  color: #1e293b;
  padding: 0.12rem 0.5rem;
  border-radius: 0.4rem;
}
</style>
