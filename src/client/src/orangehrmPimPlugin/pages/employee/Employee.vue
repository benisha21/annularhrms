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
  <div class="emp-page">
    <!-- Top Header Bar -->
    <div class="emp-page-header">
      <div>
        <h2 class="emp-page-title">Employee Directory</h2>
        <p class="emp-page-sub">
          Search, filter, and manage employee profiles and reporting lines
        </p>
      </div>

      <div class="emp-header-actions">
        <div class="emp-quick-search">
          <oxd-icon name="search" class="emp-search-icon" />
          <input
            v-model="quickSearch"
            type="text"
            class="emp-search-input"
            placeholder="Search name or ID..."
            @keyup.enter="applyQuickSearch"
          />
          <button
            v-if="quickSearch"
            type="button"
            class="emp-search-clear"
            title="Clear search"
            @click="clearQuickSearch"
          >
            &times;
          </button>
        </div>

        <button
          type="button"
          class="emp-btn --outline"
          :class="{'--active': showFilters || activeFilterCount > 0}"
          @click="showFilters = !showFilters"
        >
          <span>Filters</span>
          <span v-if="activeFilterCount > 0" class="emp-filter-badge">
            {{ activeFilterCount }}
          </span>
          <oxd-icon
            :name="showFilters ? 'chevron-up' : 'chevron-down'"
            class="emp-chevron-icon"
          />
        </button>

        <button
          v-if="$can.create('employee_list')"
          type="button"
          class="emp-btn --primary"
          @click="onClickAdd"
        >
          <oxd-icon name="plus" class="emp-plus-icon" />
          <span>Add Employee</span>
        </button>
      </div>
    </div>

    <!-- Collapsible Advanced Filters Card -->
    <div v-show="showFilters" class="emp-filter-card">
      <oxd-form @submit-valid="filterItems" @reset="onResetFilters">
        <oxd-form-row>
          <oxd-grid :cols="3" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <employee-autocomplete
                v-model="filters.employee"
                :rules="rules.employee"
                :params="{includeEmployees: filters.includeEmployees?.param}"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.employeeId"
                :label="$t('general.employee_id')"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <employment-status-dropdown v-model="filters.empStatusId" />
            </oxd-grid-item>
            <oxd-grid-item>
              <include-employee-dropdown
                v-model="filters.includeEmployees"
              ></include-employee-dropdown>
            </oxd-grid-item>
            <oxd-grid-item>
              <employee-autocomplete
                v-model="filters.supervisor"
                :rules="rules.supervisor"
                label="Reporting Manager"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <jobtitle-dropdown v-model="filters.jobTitleId" />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <oxd-divider class="emp-filter-divider" />

        <oxd-form-actions>
          <oxd-button
            display-type="ghost"
            :label="$t('general.reset')"
            type="reset"
          />
          <oxd-button
            class="orangehrm-left-space"
            display-type="secondary"
            :label="$t('general.search')"
            type="submit"
          />
        </oxd-form-actions>
      </oxd-form>
    </div>

    <!-- Unified Employee Directory Table Card -->
    <div class="emp-table-card">
      <div class="emp-table-toolbar">
        <div class="emp-toolbar-left">
          <template v-if="checkedIds.length > 0">
            <span class="emp-count-pill --selected">
              {{ checkedIds.length }} Selected
            </span>
            <button
              type="button"
              class="emp-btn --danger"
              @click="onClickDeleteSelected"
            >
              <oxd-icon name="trash" class="emp-btn-icon" />
              <span>Delete Selected</span>
            </button>
          </template>
          <template v-else>
            <span class="emp-toolbar-title">All Employees</span>
            <span class="emp-count-pill">{{ total }}</span>
          </template>
        </div>

        <div class="emp-include-tabs">
          <button
            type="button"
            class="emp-include-tab"
            :class="{
              '--active': filters.includeEmployees?.param === 'onlyCurrent',
            }"
            @click="setIncludeMode('onlyCurrent')"
          >
            Current
          </button>
          <button
            type="button"
            class="emp-include-tab"
            :class="{
              '--active': filters.includeEmployees?.param === 'currentAndPast',
            }"
            @click="setIncludeMode('currentAndPast')"
          >
            All
          </button>
          <button
            type="button"
            class="emp-include-tab"
            :class="{
              '--active': filters.includeEmployees?.param === 'onlyPast',
            }"
            @click="setIncludeMode('onlyPast')"
          >
            Past
          </button>
        </div>
      </div>

      <div v-if="isLoading" class="emp-loading-box">
        <oxd-loading-spinner />
      </div>

      <div v-else-if="rows.length === 0" class="emp-empty-box">
        <p class="emp-empty-title">No employees found</p>
        <p class="emp-empty-sub">
          Try adjusting your search or filter criteria.
        </p>
        <button type="button" class="emp-btn --outline" @click="onResetFilters">
          Reset Filters
        </button>
      </div>

      <div v-else class="emp-table-scroll">
        <table class="emp-table">
          <thead>
            <tr>
              <th v-if="$can.delete('employee_list')" class="emp-th-check">
                <input
                  type="checkbox"
                  class="emp-checkbox"
                  :checked="allSelectableChecked"
                  :disabled="selectableRowIds.length === 0"
                  aria-label="Select all employees"
                  @change="toggleSelectAll"
                />
              </th>
              <th
                class="emp-th-sort"
                @click="toggleSort('employee.employeeId')"
              >
                <span>ID</span>
                <span class="emp-sort-ind">
                  {{ sortIndicator('employee.employeeId') }}
                </span>
              </th>
              <th class="emp-th-sort" @click="toggleSort('employee.firstName')">
                <span>Employee</span>
                <span class="emp-sort-ind">
                  {{ sortIndicator('employee.firstName') }}
                </span>
              </th>
              <th
                class="emp-th-sort"
                @click="toggleSort('jobTitle.jobTitleName')"
              >
                <span>Job Title</span>
                <span class="emp-sort-ind">
                  {{ sortIndicator('jobTitle.jobTitleName') }}
                </span>
              </th>
              <th class="emp-th-sort" @click="toggleSort('empStatus.name')">
                <span>Status</span>
                <span class="emp-sort-ind">
                  {{ sortIndicator('empStatus.name') }}
                </span>
              </th>
              <th
                class="emp-th-sort"
                @click="toggleSort('supervisor.firstName')"
              >
                <span>Reporting Manager</span>
                <span class="emp-sort-ind">
                  {{ sortIndicator('supervisor.firstName') }}
                </span>
              </th>
              <th class="emp-th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in rows"
              :key="row.id"
              class="emp-tr"
              @click="onClickView(row)"
            >
              <td
                v-if="$can.delete('employee_list')"
                class="emp-td-check"
                @click.stop
              >
                <input
                  v-if="row.isSelectable"
                  type="checkbox"
                  class="emp-checkbox"
                  :checked="checkedIds.includes(row.id)"
                  :aria-label="`Select ${row.fullName}`"
                  @change="toggleRowSelect(row.id)"
                />
              </td>
              <td class="emp-td-id">
                <span class="emp-id-badge">{{ row.employeeId || '—' }}</span>
              </td>
              <td class="emp-td-name">
                <div class="emp-person-cell">
                  <span class="emp-avatar">{{ row.initials }}</span>
                  <div class="emp-person-info">
                    <p class="emp-person-name">
                      {{ row.fullName }}
                      <span v-if="row.isPast" class="emp-past-tag">Past</span>
                    </p>
                  </div>
                </div>
              </td>
              <td class="emp-td-job">
                <span v-if="row.jobTitle" class="emp-cell-text">
                  {{ row.jobTitle }}
                </span>
                <span v-else class="emp-cell-muted">&mdash;</span>
              </td>
              <td class="emp-td-status">
                <span
                  v-if="row.empStatus"
                  class="emp-status-pill"
                  :class="getStatusTone(row.empStatus)"
                >
                  <span class="emp-status-dot"></span>
                  {{ row.empStatus }}
                </span>
                <span v-else class="emp-cell-muted">&mdash;</span>
              </td>
              <td class="emp-td-mgr">
                <span v-if="row.supervisor" class="emp-mgr-text">
                  {{ row.supervisor }}
                </span>
                <span v-else class="emp-cell-muted">&mdash;</span>
              </td>
              <td class="emp-td-actions" @click.stop>
                <div class="emp-row-actions">
                  <button
                    type="button"
                    class="emp-icon-act"
                    title="View Profile"
                    @click="onClickView(row)"
                  >
                    <oxd-icon name="eye" />
                  </button>
                  <button
                    type="button"
                    class="emp-icon-act"
                    title="Edit Profile"
                    @click="onClickEdit(row)"
                  >
                    <oxd-icon name="pencil-fill" />
                  </button>
                  <button
                    v-if="$can.delete('employee_list') && row.isSelectable"
                    type="button"
                    class="emp-icon-act --danger"
                    title="Delete Employee"
                    @click="onClickDelete(row, $event)"
                  >
                    <oxd-icon name="trash" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="orangehrm-bottom-container">
        <oxd-pagination
          v-if="showPaginator"
          v-model:current="currentPage"
          :length="pages"
        />
      </div>
    </div>

    <delete-confirmation ref="deleteDialog"></delete-confirmation>
  </div>
</template>

<script>
import {computed, ref} from 'vue';
import {OxdIcon, OxdSpinner} from '@ohrm/oxd';
import DeleteConfirmationDialog from '@ohrm/components/dialogs/DeleteConfirmationDialog';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {navigate} from '@ohrm/core/util/helper/navigation';
import {APIService} from '@/core/util/services/api.service';
import EmployeeAutocomplete from '@/core/components/inputs/EmployeeAutocomplete';
import JobtitleDropdown from '@/orangehrmPimPlugin/components/JobtitleDropdown';
import EmploymentStatusDropdown from '@/orangehrmPimPlugin/components/EmploymentStatusDropdown';
import IncludeEmployeeDropdown from '@/core/components/dropdown/IncludeEmployeeDropdown';
import useSort from '@ohrm/core/util/composable/useSort';
import {
  shouldNotExceedCharLength,
  validSelection,
} from '@/core/util/validation/rules';
import usei18n from '@/core/util/composable/usei18n';

const defaultSortOrder = {
  'employee.employeeId': 'DEFAULT',
  'employee.firstName': 'ASC',
  'employee.lastName': 'DEFAULT',
  'jobTitle.jobTitleName': 'DEFAULT',
  'empStatus.name': 'DEFAULT',
  'supervisor.firstName': 'DEFAULT',
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'oxd-loading-spinner': OxdSpinner,
    'delete-confirmation': DeleteConfirmationDialog,
    'employee-autocomplete': EmployeeAutocomplete,
    'jobtitle-dropdown': JobtitleDropdown,
    'employment-status-dropdown': EmploymentStatusDropdown,
    'include-employee-dropdown': IncludeEmployeeDropdown,
  },

  props: {
    unselectableEmpNumbers: {
      type: Array,
      default: () => [],
    },
  },

  setup(props) {
    const {$t} = usei18n();
    const showFilters = ref(false);
    const quickSearch = ref('');
    const checkedIds = ref([]);

    const getInitials = (first, last) => {
      const a = first ? String(first).trim()[0] || '' : '';
      const b = last ? String(last).trim()[0] || '' : '';
      return (a + b).toUpperCase() || '?';
    };

    const dataNormalizer = (data) => {
      return data.map((item) => {
        const selectable = props.unselectableEmpNumbers.findIndex(
          (empNumber) => empNumber == item.empNumber,
        );
        const firstMiddle = [item.firstName, item.middleName]
          .filter((s) => s && String(s).trim() !== '')
          .join(' ');
        const fullName = [firstMiddle, item.lastName]
          .filter((s) => s && String(s).trim() !== '')
          .join(' ');
        return {
          id: item.empNumber,
          employeeId: item.employeeId,
          fullName,
          initials: getInitials(item.firstName, item.lastName),
          isPast: Boolean(item.terminationId),
          jobTitle: item.jobTitle?.isDeleted
            ? item.jobTitle.title + $t('general.deleted')
            : item.jobTitle?.title,
          empStatus: item.empStatus?.name,
          supervisor: item.supervisors
            ? item.supervisors
                .map((s) => `${s.firstName} ${s.lastName}`)
                .join(', ')
            : '',
          isSelectable: selectable === -1,
        };
      });
    };

    const filters = ref({
      employee: null,
      employeeId: '',
      empStatusId: null,
      supervisor: null,
      jobTitleId: null,
      includeEmployees: {
        id: 1,
        param: 'onlyCurrent',
        label: $t('general.current_employees_only'),
      },
    });

    const {sortDefinition, sortField, sortOrder, onSort} = useSort({
      sortDefinition: defaultSortOrder,
    });

    const serializedFilters = computed(() => {
      const quickTerm = quickSearch.value ? quickSearch.value.trim() : '';
      const employeeFilterNameOrId =
        typeof filters.value.employee === 'string'
          ? filters.value.employee
          : undefined;
      return {
        model: 'detailed',
        nameOrId: employeeFilterNameOrId || quickTerm || undefined,
        empNumber: filters.value.employee?.id,
        employeeId: filters.value.employeeId,
        empStatusId: filters.value.empStatusId?.id,
        includeEmployees: filters.value.includeEmployees?.param,
        supervisorEmpNumbers: filters.value.supervisor
          ? [filters.value.supervisor.id]
          : undefined,
        jobTitleId: filters.value.jobTitleId?.id,
        sortField: sortField.value,
        sortOrder: sortOrder.value,
      };
    });

    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/pim/employees',
    );
    const {
      showPaginator,
      currentPage,
      total,
      pages,
      pageSize,
      response,
      isLoading,
      execQuery,
    } = usePaginate(http, {
      query: serializedFilters,
      normalizer: dataNormalizer,
      toastNoRecords: false,
    });

    onSort(execQuery);

    const rows = computed(() => response.value?.data || []);

    const activeFilterCount = computed(() => {
      let count = 0;
      if (filters.value.employee) count += 1;
      if (filters.value.employeeId) count += 1;
      if (filters.value.empStatusId) count += 1;
      if (filters.value.supervisor) count += 1;
      if (filters.value.jobTitleId) count += 1;
      if (filters.value.includeEmployees?.param !== 'onlyCurrent') count += 1;
      return count;
    });

    const selectableRowIds = computed(() =>
      rows.value.filter((r) => r.isSelectable).map((r) => r.id),
    );

    const allSelectableChecked = computed(
      () =>
        selectableRowIds.value.length > 0 &&
        selectableRowIds.value.every((id) => checkedIds.value.includes(id)),
    );

    return {
      http,
      showFilters,
      quickSearch,
      checkedIds,
      rows,
      activeFilterCount,
      selectableRowIds,
      allSelectableChecked,
      showPaginator,
      currentPage,
      isLoading,
      total,
      pages,
      pageSize,
      execQuery,
      filters,
      sortDefinition,
      sortField,
      sortOrder,
    };
  },

  data() {
    return {
      rules: {
        employee: [shouldNotExceedCharLength(100)],
        supervisor: [shouldNotExceedCharLength(100), validSelection],
      },
    };
  },

  methods: {
    getStatusTone(status) {
      const s = String(status).toLowerCase();
      if (s.includes('permanent') || s.includes('full')) return '--emerald';
      if (s.includes('contract') || s.includes('intern')) return '--amber';
      if (s.includes('part') || s.includes('probation')) return '--sky';
      return '--slate';
    },
    toggleSort(field) {
      const current = this.sortDefinition[field] || 'DEFAULT';
      const next = current === 'ASC' ? 'DESC' : 'ASC';
      Object.keys(this.sortDefinition).forEach((key) => {
        this.sortDefinition[key] = key === field ? next : 'DEFAULT';
      });
    },
    sortIndicator(field) {
      const dir = this.sortDefinition[field];
      if (dir === 'ASC') return '↑';
      if (dir === 'DESC') return '↓';
      return '↕';
    },
    toggleSelectAll(event) {
      if (event.target.checked) {
        this.checkedIds = [...this.selectableRowIds];
      } else {
        this.checkedIds = [];
      }
    },
    toggleRowSelect(id) {
      const idx = this.checkedIds.indexOf(id);
      if (idx === -1) {
        this.checkedIds.push(id);
      } else {
        this.checkedIds.splice(idx, 1);
      }
    },
    setIncludeMode(param) {
      const map = {
        onlyCurrent: {
          id: 1,
          param: 'onlyCurrent',
          label: this.$t('general.current_employees_only'),
        },
        currentAndPast: {
          id: 2,
          param: 'currentAndPast',
          label: this.$t('general.current_and_past_employees'),
        },
        onlyPast: {
          id: 3,
          param: 'onlyPast',
          label: this.$t('general.past_employees_only'),
        },
      };
      this.filters.includeEmployees = map[param];
      this.filterItems();
    },
    applyQuickSearch() {
      this.currentPage = 1;
      this.filterItems();
    },
    clearQuickSearch() {
      this.quickSearch = '';
      this.currentPage = 1;
      this.filterItems();
    },
    onClickAdd() {
      navigate('/pim/addEmployee');
    },
    onClickView(row) {
      navigate('/pim/viewPersonalDetails/empNumber/{id}', {id: row.id});
    },
    onClickEdit(row) {
      navigate('/pim/viewPersonalDetails/empNumber/{id}?mode=edit', {
        id: row.id,
      });
    },
    onClickDeleteSelected() {
      const ids = [...this.checkedIds];
      this.$refs.deleteDialog.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          this.deleteItems(ids);
        }
      });
    },
    onClickDelete(item, $event) {
      $event.stopPropagation();
      const isSelectable = this.unselectableEmpNumbers.findIndex(
        (empNumber) => empNumber == item.id,
      );
      if (isSelectable > -1) {
        return this.$toast.cannotDelete();
      }
      this.$refs.deleteDialog.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          this.deleteItems([item.id]);
        }
      });
    },
    deleteItems(items) {
      if (Array.isArray(items) && items.length > 0) {
        this.isLoading = true;
        this.http
          .deleteAll({
            ids: items,
          })
          .then(() => {
            return this.$toast.deleteSuccess();
          })
          .then(() => {
            this.isLoading = false;
            this.resetDataTable();
          });
      }
    },
    async resetDataTable() {
      this.checkedIds = [];
      await this.execQuery();
    },
    async filterItems() {
      this.checkedIds = [];
      await this.execQuery();
    },
    async onResetFilters() {
      this.quickSearch = '';
      this.filters = {
        employee: null,
        employeeId: '',
        empStatusId: null,
        supervisor: null,
        jobTitleId: null,
        includeEmployees: {
          id: 1,
          param: 'onlyCurrent',
          label: this.$t('general.current_employees_only'),
        },
      };
      this.currentPage = 1;
      await this.filterItems();
    },
  },
};
</script>

<style lang="scss" scoped>
.emp-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 0.25rem 0 1.25rem;
  font-family: $oxd-font-family;
}

.emp-page-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.85rem;
}

.emp-page-title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #0f172a;
}

.emp-page-sub {
  margin: 0.2rem 0 0 0;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}

.emp-header-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
}

.emp-quick-search {
  position: relative;
  display: inline-flex;
  align-items: center;
  width: 230px;
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 0.5rem;
  padding: 0 0.65rem;
  height: 36px;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);

  &:focus-within {
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.1);
  }

  @media (max-width: 640px) {
    width: 100%;
  }
}

.emp-search-icon {
  font-size: 0.82rem;
  color: #94a3b8;
  margin-right: 0.4rem;
  flex-shrink: 0;
}

.emp-search-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-size: 0.78rem;
  color: #0f172a;

  &::placeholder {
    color: #94a3b8;
  }
}

.emp-search-clear {
  border: none;
  background: transparent;
  color: #94a3b8;
  font-size: 1rem;
  line-height: 1;
  cursor: pointer;
  padding: 0 0.15rem;

  &:hover {
    color: #475569;
  }
}

.emp-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  height: 36px;
  padding: 0 0.9rem;
  border-radius: 0.5rem;
  font-family: $oxd-font-family;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;

  &.--outline {
    background-color: #ffffff;
    border: 1px solid #e2e8f0;
    color: #334155;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);

    &:hover,
    &.--active {
      border-color: #bae6fd;
      background-color: #f0f9ff;
      color: #0284c7;
    }
  }

  &.--primary {
    background-color: #0284c7;
    border: 1px solid #0284c7;
    color: #ffffff;

    &:hover {
      background-color: #0369a1;
      border-color: #0369a1;
    }
  }

  &.--danger {
    height: 30px;
    padding: 0 0.65rem;
    background-color: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    font-size: 0.74rem;

    &:hover {
      background-color: #fee2e2;
    }
  }
}

::v-deep(.emp-btn.--primary .oxd-icon),
::v-deep(.emp-plus-icon) {
  color: #ffffff !important;
  font-size: 0.85rem;
}

.emp-chevron-icon,
.emp-btn-icon {
  font-size: 0.75rem;
}

.emp-filter-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 999px;
  background-color: #0284c7;
  color: #ffffff;
  font-size: 11px;
  font-weight: 500;
}

.emp-filter-card {
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  padding: 1.1rem 1.25rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.emp-filter-divider {
  margin: 0.5rem 0 0.9rem;
  border-color: #f1f5f9;
}

.emp-table-card {
  background-color: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}

.emp-table-toolbar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1.25rem;
  border-bottom: 1px solid #e5e7eb;
}

.emp-toolbar-left {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.emp-toolbar-title {
  font-size: 14px;
  font-weight: 500;
  color: #0f172a;
}

.emp-count-pill {
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.14rem 0.55rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #475569;
  font-variant-numeric: tabular-nums;

  &.--selected {
    background-color: #e0f2fe;
    color: #0369a1;
  }
}

.emp-include-tabs {
  display: inline-flex;
  padding: 0.2rem;
  border-radius: 0.5rem;
  background-color: #f1f5f9;
  gap: 0.2rem;
}

.emp-include-tab {
  border: none;
  background: transparent;
  padding: 0.3rem 0.75rem;
  border-radius: 0.4rem;
  font-family: $oxd-font-family;
  font-size: 12.5px;
  font-weight: 500;
  color: #64748b;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    color: #0f172a;
  }

  &.--active {
    background-color: #ffffff;
    color: #0f172a;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
  }
}

.emp-loading-box {
  display: flex;
  justify-content: center;
  padding: 3rem 1rem;
}

.emp-empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 3rem 1rem;
  text-align: center;
}

.emp-empty-title {
  margin: 0;
  font-size: 14px;
  font-weight: 500;
  color: #0f172a;
}

.emp-empty-sub {
  margin: 0.25rem 0 0.9rem;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}

.emp-table-scroll {
  width: 100%;
  overflow-x: auto;
}

.emp-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-family: $oxd-font-family;

  thead th {
    padding: 0.7rem 1rem;
    background-color: #f8fafc;
    border-bottom: 1px solid #e5e7eb;
    font-size: 12px;
    font-weight: 500;
    color: #64748b;
    white-space: nowrap;
  }

  tbody td {
    padding: 0.72rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    font-weight: 400;
    color: #1e293b;
    vertical-align: middle;
  }

  tbody tr:last-child td {
    border-bottom: none;
  }
}

.emp-th-check,
.emp-td-check {
  width: 40px;
  text-align: center;
}

.emp-th-sort {
  cursor: pointer;
  user-select: none;

  &:hover {
    color: #0f172a;
  }
}

.emp-sort-ind {
  margin-left: 0.25rem;
  font-size: 0.7rem;
  color: #94a3b8;
}

.emp-th-actions,
.emp-td-actions {
  width: 96px;
  text-align: right;
}

.emp-tr {
  cursor: pointer;
  transition: background-color 0.12s ease;

  &:hover {
    background-color: #f8fafc;
  }
}

.emp-checkbox {
  width: 15px;
  height: 15px;
  accent-color: #0284c7;
  cursor: pointer;
}

.emp-id-badge {
  display: inline-block;
  font-family: $oxd-font-family;
  font-size: 12.5px;
  font-weight: 500;
  color: #475569;
  background-color: #f1f5f9;
  padding: 0.16rem 0.5rem;
  border-radius: 0.35rem;
}

.emp-person-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.emp-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background-color: #eff6ff;
  color: #0284c7;
  font-size: 11.5px;
  font-weight: 500;
  flex-shrink: 0;
}

.emp-person-info {
  min-width: 0;
}

.emp-person-name {
  margin: 0;
  font-size: 13px;
  font-weight: 500;
  color: #0f172a;
}

.emp-past-tag {
  margin-left: 0.35rem;
  font-size: 11px;
  font-weight: 500;
  padding: 0.1rem 0.4rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #64748b;
}

.emp-cell-text {
  color: #334155;
  font-weight: 400;
}

.emp-cell-muted {
  color: #94a3b8;
}

.emp-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 12px;
  font-weight: 400;
  padding: 0.18rem 0.55rem;
  border-radius: 999px;
  white-space: nowrap;

  &.--emerald {
    background-color: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;
    .emp-status-dot {
      background-color: #10b981;
    }
  }
  &.--amber {
    background-color: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
    .emp-status-dot {
      background-color: #f59e0b;
    }
  }
  &.--sky {
    background-color: #f0f9ff;
    color: #0369a1;
    border: 1px solid #bae6fd;
    .emp-status-dot {
      background-color: #0ea5e9;
    }
  }
  &.--slate {
    background-color: #f8fafc;
    color: #475569;
    border: 1px solid #e2e8f0;
    .emp-status-dot {
      background-color: #64748b;
    }
  }
}

.emp-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.emp-mgr-text {
  font-size: 0.8rem;
  color: #475569;
}

.emp-row-actions {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.25rem;
}

.emp-icon-act {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 0.45rem;
  border: 1px solid transparent;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  transition: all 0.12s ease;

  &:hover {
    background-color: #eff6ff;
    border-color: #bae6fd;
    color: #0284c7;
  }

  &.--danger:hover {
    background-color: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
  }
}
</style>
