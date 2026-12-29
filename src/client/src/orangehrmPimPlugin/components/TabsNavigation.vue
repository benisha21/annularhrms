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
        <oxd-icon :name="getTabIcon(tab.name)" class="orangehrm-tabs-icon" />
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
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    height: 38px;
    line-height: 38px;
    padding: 0 0.9rem;
    border-radius: 8px;
    flex: 100%;
    color: #475569;
    text-decoration: none;
    font-size: 13px;
    font-family: $oxd-font-family;
    font-weight: 400;
    transition: all 0.15s ease;
    @include oxd-respond-to('xs') {
      margin-right: 0.25rem;
      background-color: $oxd-background-pastel-white-color;
      white-space: nowrap;
      &.--active,
      &:hover {
        background-color: $oxd-primary-one-color;
        color: $oxd-white-color;
        font-weight: 500;
      }
    }
    @include oxd-respond-to('md') {
      margin-right: unset;
      margin-bottom: 0.25rem;
      background-color: unset;
      white-space: nowrap;
      &.--active {
        background-color: #e0f2fe;
        color: #0284c7;
        font-weight: 500;
      }
      &:hover {
        background-color: #f1f5f9;
        color: #0f172a;
      }
    }
  }
  &-icon {
    font-size: 14px;
    flex-shrink: 0;
  }
  @include oxd-respond-to('xs') {
    flex-direction: row;
    overflow: auto hidden;
    padding-bottom: 6px;
    padding-right: 1.5rem;
    -webkit-mask-image: linear-gradient(
      to right,
      #000 0%,
      #000 calc(100% - 28px),
      transparent 100%
    );
    mask-image: linear-gradient(
      to right,
      #000 0%,
      #000 calc(100% - 28px),
      transparent 100%
    );
  }
  @include oxd-respond-to('md') {
    flex-direction: column;
    overflow: visible;
    padding-bottom: unset;
    padding-right: unset;
    -webkit-mask-image: none;
    mask-image: none;
  }
  @include oxd-scrollbar();
}
</style>
