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
  <div class="ohrm-pagination-bar">
    <div v-if="showPageSize" class="ohrm-pagination-size">
      <label class="ohrm-pagination-label">Rows per page</label>
      <select
        :value="globalPageSize"
        class="ohrm-pagination-select"
        aria-label="Rows per page"
        @change="onChangePageSize"
      >
        <option v-for="size in pageSizeOptions" :key="size" :value="size">
          {{ size }}
        </option>
      </select>
      <span class="ohrm-pagination-info">
        Page {{ current }} of {{ Math.max(1, length) }}
      </span>
    </div>

    <base-oxd-pagination
      :length="length"
      :max="max"
      :current="current"
      @update:current="$emit('update:current', $event)"
      @previous="$emit('previous', $event)"
      @next="$emit('next', $event)"
      @click-page="$emit('clickPage', $event)"
    />
  </div>
</template>

<script>
import {OxdPagination} from '@ohrm/oxd';
import {
  globalPageSize,
  setGlobalPageSize,
  PAGE_SIZE_OPTIONS,
} from '@ohrm/core/util/composable/usePaginate';

export default {
  name: 'PaginationBar',
  components: {
    'base-oxd-pagination': OxdPagination,
  },
  props: {
    length: {
      type: Number,
      required: true,
    },
    max: {
      type: Number,
      default: 5,
    },
    current: {
      type: Number,
      default: 1,
    },
    showPageSize: {
      type: Boolean,
      default: true,
    },
  },
  emits: ['update:current', 'previous', 'next', 'clickPage'],
  setup() {
    const onChangePageSize = (event) => {
      const next = parseInt(event.target.value, 10);
      setGlobalPageSize(next);
    };

    return {
      globalPageSize,
      pageSizeOptions: PAGE_SIZE_OPTIONS,
      onChangePageSize,
    };
  },
};
</script>

<style lang="scss" scoped>
.ohrm-pagination-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  width: 100%;
}
.ohrm-pagination-size {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}
.ohrm-pagination-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: #64748b;
  margin: 0;
}
.ohrm-pagination-select {
  height: 30px;
  padding: 0 0.5rem;
  border-radius: 0.45rem;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #0f172a;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  outline: none;

  &:focus {
    border-color: #0284c7;
  }
}
.ohrm-pagination-info {
  font-size: 0.75rem;
  font-weight: 600;
  color: #475569;
  margin-left: 0.25rem;
  font-variant-numeric: tabular-nums;
}
</style>
