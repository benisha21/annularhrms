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
  <div role="tablist" class="orangehrm-tabs">
    <div
      v-for="tab in tabs"
      :key="tab.name"
      role="tab"
      class="orangehrm-tabs-wrapper"
    >
      <a
        :class="{'orangehrm-tabs-item': true, '--active': tab.active}"
        :href="getTabUrl(tab.url)"
      >
        <span class="orangehrm-tabs-icon-badge">
          <oxd-icon :name="getTabIcon(tab.name)" class="orangehrm-tabs-icon" />
        </span>
        <span>{{ tab.name }}</span>
      </a>
    </div>
  </div>
</template>

<script>
import {OxdIcon} from '@ohrm/oxd';
import useEmployeeEditMode from '@/orangehrmPimPlugin/util/composable/useEmployeeEditMode';

export default {
  name: 'TabsNavigation',
  components: {
    'oxd-icon': OxdIcon,
  },
  props: {
    tabs: {
      type: Array,
      required: true,
    },
  },
  setup() {
    const {isEditMode} = useEmployeeEditMode();

    const getTabUrl = (rawUrl) => {
      if (!isEditMode.value) {
        return rawUrl;
      }
      const sep = String(rawUrl).includes('?') ? '&' : '?';
      return `${rawUrl}${sep}mode=edit`;
    };

    const getTabIcon = (name) => {
      const lower = String(name || '').toLowerCase();
      if (lower.includes('personal')) return 'person';
      if (lower.includes('contact')) return 'telephone';
      if (lower.includes('emergency')) return 'exclamation-circle';
      if (lower.includes('dependent')) return 'people';
      if (lower.includes('job')) return 'briefcase';
      if (lower.includes('report')) return 'diagram-3';
      if (lower.includes('qualification')) return 'mortarboard';
      return 'file-text';
    };

    return {
      getTabUrl,
      getTabIcon,
    };
  },
};
</script>

<style lang="scss" scoped>
.orangehrm-tabs {
  display: flex;
  flex-wrap: nowrap;
  &-wrapper {
    display: flex;
  }
  &-item {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    height: 46px;
    padding: 0 0.95rem;
    color: #64748b;
    text-decoration: none;
    font-size: 13px;
    font-family: $oxd-font-family;
    font-weight: 500;
    white-space: nowrap;
    border-bottom: 2.5px solid transparent;
    transition: color 0.16s ease, border-color 0.16s ease,
      background-color 0.16s ease;

    &.--active {
      color: #0284c7;
      border-bottom-color: #0284c7;
      font-weight: 600;
      .orangehrm-tabs-icon-badge {
        background-color: #e0f2fe;
        color: #0284c7;
      }
    }

    &:not(.--active):hover {
      color: #0f172a;
      background-color: #f8fafc;
      .orangehrm-tabs-icon-badge {
        color: #0f172a;
      }
    }
  }
  &-icon-badge {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background-color: #f1f5f9;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: all 0.16s ease;
  }
  &-icon {
    font-size: 12.5px;
    flex-shrink: 0;
  }
  flex-direction: row;
  overflow-x: auto;
  overflow-y: hidden;
  gap: 0.25rem;
  @include oxd-scrollbar();
}
</style>
