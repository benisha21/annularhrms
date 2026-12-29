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
  <div class="adm-page">
    <!-- Executive Header Banner Card -->
    <div class="adm-hero">
      <div class="adm-hero-accent"></div>

      <div class="adm-hero-main">
        <div class="adm-hero-brand">
          <div class="adm-hero-badge">
            <oxd-icon name="person-badge-fill" />
          </div>
          <div>
            <div class="adm-title-row">
              <h2 class="adm-page-title">User Login Accounts</h2>
              <span v-if="hasSearched" class="adm-total-pill">
                {{ total }} {{ total === 1 ? 'Account' : 'Accounts' }}
              </span>
            </div>
            <p class="adm-page-sub">
              Search and manage login credentials and role access for employees
              (create new employees under
              <a class="users-inline-link" :href="addEmployeeUrl"
                >Employee Details</a
              >)
            </p>
          </div>
        </div>

        <div class="adm-hero-actions">
          <span class="adm-role-summary-pill">
            <span class="adm-metric-dot --indigo"></span>
            Available Roles: <strong>{{ userRoles.length }}</strong>
          </span>

          <button type="button" class="adm-btn --primary" @click="onClickAdd">
            <oxd-icon name="plus" class="adm-plus-icon" />
            <span>Add Login Account</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Search & Filter Card (Always visible for easy lookup) -->
    <div class="adm-filter-card">
      <div class="adm-filter-head">
        <div>
          <h4 class="adm-filter-title">Search Login Accounts</h4>
          <p class="adm-filter-sub">
            Look up accounts by username, user role, employee name, or status
          </p>
        </div>
        <button
          v-if="activeFilterCount > 0 || hasSearched"
          type="button"
          class="adm-link-btn"
          @click="onClickReset"
        >
          Clear search &amp; filters
        </button>
      </div>

      <oxd-form @submit-valid="filterItems">
        <oxd-form-row>
          <oxd-grid :cols="4" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.username"
                :label="$t('general.username')"
                placeholder="Enter username..."
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.userRoleId"
                type="select"
                :label="$t('general.user_role')"
                :options="userRoles"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <employee-autocomplete
                v-model="filters.empNumber"
                :rules="rules.employee"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.status"
                type="select"
                :label="$t('general.status')"
                :options="userStatuses"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <oxd-divider class="adm-filter-divider" />

        <div class="adm-search-bar-footer">
          <div class="adm-quick-pills">
            <span class="adm-quick-label">Quick Search:</span>
            <button
              type="button"
              class="adm-quick-pill"
              :class="{
                '--active': hasSearched && activeFilterCount === 0,
              }"
              @click="quickSearchPreset('all')"
            >
              All Accounts
            </button>
            <button
              type="button"
              class="adm-quick-pill"
              :class="{'--active': hasSearched && filters.status?.id === 1}"
              @click="quickSearchPreset('enabled')"
            >
              Enabled
            </button>
            <button
              type="button"
              class="adm-quick-pill"
              :class="{'--active': hasSearched && filters.status?.id === 0}"
              @click="quickSearchPreset('disabled')"
            >
              Disabled
            </button>
          </div>

          <div class="adm-filter-btn-group">
            <button
              type="button"
              class="adm-btn --outline"
              @click="onClickReset"
            >
              {{ $t('general.reset') }}
            </button>
            <button type="submit" class="adm-btn --primary">
              <oxd-icon name="search" class="adm-btn-icon --white" />
              <span>{{ $t('general.search') }}</span>
            </button>
          </div>
        </div>
      </oxd-form>
    </div>

    <!-- Search Ready Prompt (Shown before searching) -->
    <div v-if="!hasSearched" class="adm-search-prompt-card">
      <div class="adm-prompt-icon">
        <oxd-icon name="search" />
      </div>
      <h3 class="adm-prompt-title">Search to View User Login Accounts</h3>
      <p class="adm-prompt-sub">
        Enter a username, choose a role or employee above and click
        <strong>Search</strong> — or use a quick search option to inspect
        accounts.
      </p>
      <div class="adm-prompt-actions">
        <button
          type="button"
          class="adm-btn --outline"
          @click="quickSearchPreset('all')"
        >
          <oxd-icon name="search" class="adm-btn-icon" />
          <span>Show All Accounts</span>
        </button>
        <button type="button" class="adm-btn --primary" @click="onClickAdd">
          <oxd-icon name="plus" class="adm-plus-icon" />
          <span>Add Login Account</span>
        </button>
      </div>
    </div>

    <!-- Users Table Card (shown only after search) -->
    <div v-else class="adm-table-card">
      <div class="adm-results-summary-bar">
        <div class="adm-metric-chips">
          <div class="adm-metric-chip">
            <span class="adm-metric-dot --sky"></span>
            <span class="adm-metric-label">Accounts Found:</span>
            <span class="adm-metric-val">{{ total }}</span>
          </div>
          <div class="adm-metric-chip">
            <span class="adm-metric-dot --emerald"></span>
            <span class="adm-metric-label">Enabled on Page:</span>
            <span class="adm-metric-val">
              {{ enabledCount }} / {{ rows.length }}
            </span>
          </div>
        </div>
      </div>
      <div v-if="checkedIds.length > 0" class="adm-selection-bar">
        <div class="adm-toolbar-left">
          <span class="adm-count-pill --selected">
            {{ checkedIds.length }} Selected
          </span>
          <span class="adm-selection-hint">
            Selected login accounts ready for bulk action
          </span>
        </div>
        <div class="adm-selection-actions">
          <button type="button" class="adm-link-btn" @click="checkedIds = []">
            Clear selection
          </button>
          <button
            type="button"
            class="adm-btn --danger"
            @click="onClickDeleteSelected"
          >
            <oxd-icon name="trash" class="adm-btn-icon" />
            <span>Delete Selected</span>
          </button>
        </div>
      </div>

      <div v-if="isLoading" class="adm-loading-box">
        <oxd-loading-spinner />
      </div>

      <div v-else-if="rows.length === 0" class="adm-empty-box">
        <div class="adm-empty-icon">
          <oxd-icon name="person-badge" />
        </div>
        <p class="adm-empty-title">No matching login accounts found</p>
        <p class="adm-empty-sub">
          Try adjusting your filters or click "+ Add Login Account" to link a
          login to an employee.
        </p>
        <button type="button" class="adm-btn --outline" @click="onClickReset">
          Reset Filters
        </button>
      </div>

      <div v-else class="adm-table-scroll">
        <table class="adm-table">
          <thead>
            <tr>
              <th class="adm-th-check">
                <input
                  type="checkbox"
                  class="adm-checkbox"
                  :checked="allSelectableChecked"
                  :disabled="selectableRowIds.length === 0"
                  aria-label="Select all accounts"
                  @change="toggleSelectAll"
                />
              </th>
              <th class="adm-th-sort" @click="toggleSort('u.userName')">
                <span>{{ $t('general.username') }}</span>
                <span class="adm-sort-ind">
                  {{ sortIndicator('u.userName') }}
                </span>
              </th>
              <th class="adm-th-sort" @click="toggleSort('r.displayName')">
                <span>{{ $t('general.user_role') }}</span>
                <span class="adm-sort-ind">
                  {{ sortIndicator('r.displayName') }}
                </span>
              </th>
              <th class="adm-th-sort" @click="toggleSort('e.firstName')">
                <span>{{ $t('general.employee_name') }}</span>
                <span class="adm-sort-ind">
                  {{ sortIndicator('e.firstName') }}
                </span>
              </th>
              <th class="adm-th-sort" @click="toggleSort('u.status')">
                <span>{{ $t('general.status') }}</span>
                <span class="adm-sort-ind">
                  {{ sortIndicator('u.status') }}
                </span>
              </th>
              <th class="adm-th-actions">{{ $t('general.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in rows"
              :key="row.id"
              class="adm-tr --clickable"
              :class="{'--checked': checkedIds.includes(row.id)}"
              @click="onClickEdit(row)"
            >
              <td class="adm-td-check" @click.stop>
                <input
                  v-if="row.isSelectable"
                  type="checkbox"
                  class="adm-checkbox"
                  :checked="checkedIds.includes(row.id)"
                  :aria-label="`Select ${row.userName}`"
                  @change="toggleRowSelect(row.id)"
                />
              </td>
              <td>
                <span class="adm-username">{{ row.userName }}</span>
              </td>
              <td>
                <span
                  class="adm-role-pill"
                  :class="row.isAdminRole ? '--admin' : '--custom'"
                >
                  {{ row.role }}
                </span>
              </td>
              <td>
                <span class="adm-emp-name">{{ row.empName || '—' }}</span>
              </td>
              <td>
                <span
                  class="adm-status-pill"
                  :class="row.isEnabled ? '--emerald' : '--rose'"
                >
                  <span class="adm-status-dot"></span>
                  {{ row.status }}
                </span>
              </td>
              <td class="adm-td-actions" @click.stop>
                <div class="adm-row-actions">
                  <button
                    type="button"
                    class="adm-icon-act"
                    title="Edit Account"
                    @click="onClickEdit(row)"
                  >
                    <oxd-icon name="pencil-fill" />
                  </button>
                  <button
                    v-if="row.isSelectable"
                    type="button"
                    class="adm-icon-act --danger"
                    title="Delete Account"
                    @click="onClickDelete(row)"
                  >
                    <oxd-icon name="trash" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="!isLoading && rows.length > 0" class="adm-table-footer">
        <span class="adm-footer-summary">
          Showing {{ rows.length }} of {{ total }}
          {{ total === 1 ? 'account' : 'accounts' }}
        </span>
        <div class="adm-footer-pager">
          <oxd-pagination
            v-if="showPaginator"
            v-model:current="currentPage"
            :length="pages"
          />
        </div>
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
import useSort from '@ohrm/core/util/composable/useSort';
import {
  shouldNotExceedCharLength,
  validSelection,
} from '@/core/util/validation/rules';
import useEmployeeNameTranslate from '@/core/util/composable/useEmployeeNameTranslate';
import usei18n from '@/core/util/composable/usei18n';

const defaultFilters = {
  username: '',
  userRoleId: null,
  empNumber: null,
  status: null,
};

const defaultSortOrder = {
  'u.userName': 'ASC',
  'r.displayName': 'DEFAULT',
  'e.firstName': 'DEFAULT',
  'u.status': 'DEFAULT',
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'oxd-loading-spinner': OxdSpinner,
    'delete-confirmation': DeleteConfirmationDialog,
    'employee-autocomplete': EmployeeAutocomplete,
  },
  props: {
    unselectableIds: {
      type: Array,
      default: () => [],
    },
    userRoles: {
      type: Array,
      default: () => [],
    },
  },

  setup(props) {
    const {$t} = usei18n();
    const {$tEmpName} = useEmployeeNameTranslate();
    const hasSearched = ref(false);
    const checkedIds = ref([]);

    const userdataNormalizer = (data) => {
      return data.map((item) => {
        const selectable = props.unselectableIds.findIndex(
          (id) => id == item.id,
        );
        const rawDisplayName =
          item.userRole?.displayName || item.userRole?.name || '';
        const role =
          item.userRole?.displayName === 'Admin'
            ? $t('general.admin')
            : item.userRole?.displayName === 'ESS'
            ? $t('general.ess')
            : rawDisplayName;
        return {
          id: item.id,
          userName: item.userName,
          role,
          isAdminRole: item.userRole?.name === 'Admin',
          empName: $tEmpName(item.employee, {includeMiddle: false}),
          isEnabled: Boolean(item.status),
          status: item.status ? $t('general.enabled') : $t('general.disabled'),
          isSelectable: selectable === -1,
        };
      });
    };

    const filters = ref({...defaultFilters});

    const {sortDefinition, sortField, sortOrder, onSort} = useSort({
      sortDefinition: defaultSortOrder,
    });
    const serializedFilters = computed(() => {
      return {
        username: filters.value.username,
        userRoleId: filters.value.userRoleId?.id,
        empNumber: filters.value.empNumber?.id,
        status: filters.value.status?.id,
        sortField: sortField.value,
        sortOrder: sortOrder.value,
      };
    });
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/admin/users',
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
      normalizer: userdataNormalizer,
      prefetch: false,
      toastNoRecords: false,
    });

    onSort(() => {
      if (hasSearched.value) {
        execQuery();
      }
    });

    const rows = computed(() => response.value?.data || []);

    const activeFilterCount = computed(() => {
      let count = 0;
      if (filters.value.username && filters.value.username.trim() !== '') {
        count += 1;
      }
      if (filters.value.userRoleId) count += 1;
      if (filters.value.empNumber) count += 1;
      if (filters.value.status) count += 1;
      return count;
    });

    const enabledCount = computed(
      () => rows.value.filter((r) => r.isEnabled).length,
    );

    const selectableRowIds = computed(() =>
      rows.value.filter((r) => r.isSelectable).map((r) => r.id),
    );

    const allSelectableChecked = computed(
      () =>
        selectableRowIds.value.length > 0 &&
        selectableRowIds.value.every((id) => checkedIds.value.includes(id)),
    );

    const addEmployeeUrl = `${window.appGlobal.baseUrl}/pim/addEmployee`;

    return {
      http,
      hasSearched,
      checkedIds,
      rows,
      activeFilterCount,
      enabledCount,
      selectableRowIds,
      allSelectableChecked,
      showPaginator,
      currentPage,
      response,
      isLoading,
      total,
      pages,
      pageSize,
      execQuery,
      filters,
      sortDefinition,
      addEmployeeUrl,
    };
  },

  data() {
    return {
      userStatuses: [
        {id: 1, label: this.$t('general.enabled')},
        {id: 0, label: this.$t('general.disabled')},
      ],
      rules: {
        employee: [shouldNotExceedCharLength(100), validSelection],
      },
    };
  },

  methods: {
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
    quickSearchPreset(preset) {
      this.filters = {...defaultFilters};
      if (preset === 'enabled') {
        this.filters.status = this.userStatuses[0];
      } else if (preset === 'disabled') {
        this.filters.status = this.userStatuses[1];
      }
      this.filterItems();
    },
    onClickAdd() {
      navigate('/admin/saveSystemUser');
    },
    onClickEdit(item) {
      navigate('/admin/saveSystemUser/{id}', {id: item.id});
    },
    onClickDeleteSelected() {
      const ids = [...this.checkedIds];
      this.$refs.deleteDialog.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          this.deleteItems(ids);
        }
      });
    },
    onClickDelete(item) {
      const isSelectable = this.unselectableIds.findIndex(
        (id) => id == item.id,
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
      if (this.hasSearched) {
        await this.execQuery();
      }
    },
    async filterItems() {
      this.checkedIds = [];
      this.hasSearched = true;
      if (this.currentPage !== 1) {
        this.currentPage = 1;
        return;
      }
      await this.execQuery();
    },
    onClickReset() {
      this.filters = {...defaultFilters};
      this.checkedIds = [];
      this.hasSearched = false;
      this.response = {};
      this.total = 0;
      this.pages = 0;
      this.showPaginator = false;
      if (this.currentPage !== 1) {
        this.currentPage = 1;
      }
    },
  },
};
</script>

<style lang="scss" scoped>
.adm-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 0.25rem 0 1.5rem;
  font-family: $oxd-font-family;
}

.adm-hero {
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 68%);
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}

.adm-hero-accent {
  height: 4px;
  width: 100%;
  background: linear-gradient(90deg, #0369a1 0%, #0284c7 52%, #38bdf8 100%);
}

.adm-hero-main {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.15rem 1.35rem;
}

.adm-hero-brand {
  display: flex;
  align-items: center;
  gap: 0.9rem;
}

.adm-hero-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
  color: #ffffff;
  font-size: 1.15rem;
  flex-shrink: 0;
  box-shadow: 0 4px 10px rgba(2, 132, 199, 0.22);
}

::v-deep(.adm-hero-badge .oxd-icon) {
  color: #ffffff !important;
  font-size: 1.15rem;
}

.adm-title-row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.adm-page-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #0f172a;
  letter-spacing: -0.01em;
}

.adm-total-pill {
  display: inline-flex;
  align-items: center;
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.14rem 0.55rem;
  border-radius: 999px;
  background-color: #e0f2fe;
  color: #0369a1;
  font-variant-numeric: tabular-nums;
}

.adm-page-sub {
  margin: 0.2rem 0 0;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}

.users-inline-link {
  color: #0284c7;
  text-decoration: none;
  font-weight: 500;

  &:hover {
    text-decoration: underline;
  }
}

.adm-hero-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.55rem;
}

.adm-quick-search {
  position: relative;
  display: inline-flex;
  align-items: center;
  width: 230px;
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 9px;
  padding: 0 0.7rem;
  height: 38px;
  transition: all 0.15s ease;

  &:focus-within {
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
  }

  @media (max-width: 640px) {
    width: 100%;
  }
}

.adm-search-icon {
  font-size: 0.85rem;
  color: #94a3b8;
  margin-right: 0.45rem;
  flex-shrink: 0;
}

.adm-search-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-family: $oxd-font-family;
  font-size: 13px;
  color: #0f172a;

  &::placeholder {
    color: #94a3b8;
  }
}

.adm-search-clear {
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

.adm-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  height: 38px;
  padding: 0 0.95rem;
  border-radius: 9px;
  font-family: $oxd-font-family;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;

  &.--outline {
    background-color: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;

    &:hover,
    &.--active {
      border-color: #bae6fd;
      background-color: #f0f9ff;
      color: #0284c7;
    }
  }

  &.--primary {
    background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
    border: 1px solid #0284c7;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25);

    &:hover {
      background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
      border-color: #0369a1;
    }
  }

  &.--danger {
    height: 32px;
    padding: 0 0.75rem;
    background-color: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    font-size: 12.5px;

    &:hover {
      background-color: #fee2e2;
    }
  }
}

::v-deep(.adm-btn.--primary .oxd-icon),
::v-deep(.adm-plus-icon) {
  color: #ffffff !important;
  font-size: 0.9rem;
}

.adm-chevron-icon,
.adm-btn-icon {
  font-size: 0.78rem;
}

.adm-filter-badge {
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

.adm-hero-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 1.35rem;
  background-color: #ffffff;
  border-top: 1px solid #f1f5f9;
}

.adm-metric-chips {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem;
}

.adm-metric-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.7rem;
  border-radius: 999px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  font-size: 12px;
}

.adm-metric-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;

  &.--sky {
    background-color: #0ea5e9;
  }
  &.--emerald {
    background-color: #10b981;
  }
  &.--indigo {
    background-color: #6366f1;
  }
}

.adm-metric-label {
  color: #64748b;
  font-weight: 400;
}

.adm-metric-val {
  color: #0f172a;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.adm-filter-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.15rem 1.35rem;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
}

.adm-filter-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.9rem;
}

.adm-filter-title {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #0f172a;
}

.adm-filter-sub {
  margin: 0.15rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.adm-link-btn {
  border: none;
  background: transparent;
  font-family: $oxd-font-family;
  font-size: 12.5px;
  font-weight: 500;
  color: #0284c7;
  cursor: pointer;
  padding: 0;

  &:hover {
    text-decoration: underline;
  }
}

.adm-filter-divider {
  margin: 0.5rem 0 0.9rem;
  border-color: #f1f5f9;
}

.adm-table-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}

.adm-selection-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1.35rem;
  background-color: #f0f9ff;
  border-bottom: 1px solid #bae6fd;
}

.adm-toolbar-left,
.adm-selection-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
}

.adm-selection-hint {
  font-size: 12.5px;
  color: #0369a1;
}

.adm-count-pill {
  font-size: 11.5px;
  font-weight: 600;
  padding: 0.18rem 0.6rem;
  border-radius: 999px;

  &.--selected {
    background-color: #0284c7;
    color: #ffffff;
  }
}

.adm-loading-box,
.adm-empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3.5rem 1rem;
  text-align: center;
}

.adm-empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background-color: #f0f9ff;
  color: #0284c7;
  font-size: 1.35rem;
  margin-bottom: 0.75rem;
}

.adm-empty-title {
  margin: 0;
  font-size: 14.5px;
  font-weight: 600;
  color: #0f172a;
}

.adm-empty-sub {
  margin: 0.25rem 0 1rem;
  font-size: 12.5px;
  color: #64748b;
}

.adm-table-scroll {
  width: 100%;
  overflow-x: auto;
}

.adm-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-family: $oxd-font-family;

  thead th {
    padding: 0.8rem 1rem;
    background-color: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    font-size: 11.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
    white-space: nowrap;
  }

  tbody td {
    padding: 0.85rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: #1e293b;
    vertical-align: middle;
  }

  tbody tr:last-child td {
    border-bottom: none;
  }
}

.adm-th-check,
.adm-td-check {
  width: 44px;
  text-align: center;
}

.adm-th-sort {
  cursor: pointer;
  user-select: none;

  &:hover {
    color: #0f172a;
  }
}

.adm-sort-ind {
  margin-left: 0.25rem;
  font-size: 0.7rem;
  color: #94a3b8;
}

.adm-th-actions,
.adm-td-actions {
  width: 110px;
  text-align: right;
}

.adm-tr {
  transition: background-color 0.14s ease, box-shadow 0.14s ease;

  &.--clickable {
    cursor: pointer;
  }

  &:hover {
    background-color: #f8fbff;
    box-shadow: inset 3px 0 0 #0284c7;

    .adm-username {
      color: #0284c7;
    }
  }

  &.--checked {
    background-color: #f0f9ff;
    box-shadow: inset 3px 0 0 #0284c7;
  }
}

.adm-checkbox {
  width: 15px;
  height: 15px;
  accent-color: #0284c7;
  cursor: pointer;
}

.adm-username {
  font-size: 13.5px;
  font-weight: 600;
  color: #0f172a;
  transition: color 0.14s ease;
}

.adm-role-pill {
  display: inline-flex;
  align-items: center;
  font-size: 12px;
  font-weight: 500;
  padding: 0.2rem 0.62rem;
  border-radius: 999px;

  &.--admin {
    background-color: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
  }

  &.--custom {
    background-color: #f8fafc;
    color: #334155;
    border: 1px solid #e2e8f0;
  }
}

.adm-emp-name {
  font-size: 13px;
  color: #334155;
}

.adm-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.38rem;
  font-size: 12px;
  font-weight: 500;
  padding: 0.2rem 0.62rem;
  border-radius: 999px;

  &.--emerald {
    background-color: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;

    .adm-status-dot {
      background-color: #10b981;
    }
  }

  &.--rose {
    background-color: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;

    .adm-status-dot {
      background-color: #ef4444;
    }
  }
}

.adm-status-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
}

.adm-row-actions {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.35rem;
}

.adm-icon-act {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background-color: #f8fafc;
  color: #475569;
  cursor: pointer;
  transition: all 0.14s ease;

  &:hover {
    background-color: #f0f9ff;
    border-color: #bae6fd;
    color: #0284c7;
  }

  &.--danger:hover {
    background-color: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
  }
}

.adm-table-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.8rem 1.35rem;
  background-color: #ffffff;
  border-top: 1px solid #e2e8f0;
}

.adm-footer-summary {
  font-size: 12.5px;
  color: #64748b;
  font-variant-numeric: tabular-nums;
}

.adm-footer-pager {
  display: flex;
  align-items: center;
}

::v-deep(.adm-footer-pager .oxd-pagination-page-item--page.--selected) {
  background-color: #0284c7;
  color: #ffffff;
}

.adm-role-summary-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  height: 38px;
  padding: 0 0.85rem;
  border-radius: 9px;
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  font-size: 12.5px;
  color: #475569;

  strong {
    color: #0f172a;
    font-weight: 600;
  }
}

.adm-search-bar-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.85rem;
}

.adm-quick-pills {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.45rem;
}

.adm-quick-label {
  font-size: 12px;
  font-weight: 500;
  color: #64748b;
  margin-right: 0.15rem;
}

.adm-quick-pill {
  height: 30px;
  padding: 0 0.75rem;
  border-radius: 999px;
  border: 1px solid #e2e8f0;
  background-color: #f8fafc;
  color: #334155;
  font-family: $oxd-font-family;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    border-color: #bae6fd;
    background-color: #f0f9ff;
    color: #0284c7;
  }

  &.--active {
    border-color: #0284c7;
    background-color: #e0f2fe;
    color: #0369a1;
  }
}

.adm-filter-btn-group {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
}

::v-deep(.adm-btn-icon.--white) {
  color: #ffffff !important;
}

.adm-search-prompt-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 3rem 1.5rem;
  background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
  border: 1px dashed #cbd5e1;
  border-radius: 14px;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
}

.adm-prompt-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border-radius: 14px;
  background-color: #e0f2fe;
  color: #0284c7;
  font-size: 1.35rem;
  margin-bottom: 0.9rem;
}

::v-deep(.adm-prompt-icon .oxd-icon) {
  color: #0284c7 !important;
  font-size: 1.3rem;
}

.adm-prompt-title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #0f172a;
}

.adm-prompt-sub {
  margin: 0.4rem 0 1.25rem;
  max-width: 480px;
  font-size: 13px;
  line-height: 1.5;
  color: #64748b;
}

.adm-prompt-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.65rem;
}

.adm-results-summary-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 1.35rem;
  background-color: #ffffff;
  border-bottom: 1px solid #f1f5f9;
}
</style>
