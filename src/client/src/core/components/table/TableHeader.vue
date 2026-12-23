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
  <div v-if="!loading" class="ohrm-table-subheader">
    <oxd-divider v-if="showDivider" class="ohrm-table-subheader-divider" />
    <div class="ohrm-table-subheader-inner">
      <div v-if="selected > 0" class="ohrm-table-selected-bar">
        <oxd-text tag="span" class="ohrm-table-count-text">
          {{ $t('general.n_records_selected', {count: selected}) }}
        </oxd-text>
        <oxd-button
          :label="$t('general.delete_selected')"
          icon-name="trash-fill"
          display-type="label-danger"
          class="orangehrm-left-space"
          @click="$emit('delete', $event)"
        />
      </div>
      <oxd-text v-else tag="span" class="ohrm-table-count-text">
        {{ $t(recordsFoundLangString, {count: total}) }}
      </oxd-text>
    </div>
  </div>
</template>

<script>
export default {
  name: 'TableHeader',

  props: {
    loading: {
      type: Boolean,
      required: true,
    },
    selected: {
      type: Number,
      required: true,
    },
    total: {
      type: Number,
      required: true,
    },
    showDivider: {
      type: Boolean,
      required: false,
      default: true,
    },
    recordsFoundLangString: {
      type: String,
      required: false,
      default: 'general.n_records_found',
    },
  },

  emits: ['delete'],
};
</script>

<style scoped>
.ohrm-table-subheader-divider {
  margin: 0 1.25rem;
  border-color: #f1f5f9;
}
.ohrm-table-subheader-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.75rem 1.25rem;
}
.ohrm-table-selected-bar {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}
.ohrm-table-count-text {
  font-size: 0.8rem;
  font-weight: 600;
  color: #475569;
  font-variant-numeric: tabular-nums;
}
</style>
