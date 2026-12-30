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
    <!-- Executive Directory Header Card -->
    <div class="emp-dir-hero">
      <div class="emp-dir-accent"></div>

      <div class="emp-dir-hero-main">
        <div class="emp-dir-brand">
          <div class="emp-dir-badge-icon">
            <oxd-icon name="people-fill" />
          </div>
          <div>
            <div class="emp-dir-title-row">
              <h2 class="emp-page-title">Employee Directory</h2>
              <span class="emp-total-pill">{{ total }} Total</span>
            </div>
            <p class="emp-page-sub">
              Search, filter, and manage employee profiles, job titles, and
              reporting lines
            </p>
          </div>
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
            <oxd-icon name="funnel" class="emp-btn-icon" />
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
            v-if="canApproveRequests"
            type="button"
            class="emp-btn --outline"
            :class="{
              '--active': showApprovalPanel || pendingRequests.length > 0,
            }"
            @click="showApprovalPanel = !showApprovalPanel"
          >
            <oxd-icon name="bell" class="emp-btn-icon" />
            <span>Profile Requests</span>
            <span v-if="pendingRequests.length > 0" class="emp-req-badge">
              {{ pendingRequests.length }}
            </span>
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

      <!-- Directory Summary Metrics + Scope / View Controls -->
      <div class="emp-hero-footer">
        <div class="emp-metric-chips">
          <div class="emp-metric-chip">
            <span class="emp-metric-dot --sky"></span>
            <span class="emp-metric-label">Directory Scope:</span>
            <span class="emp-metric-val">{{ scopeLabel }}</span>
          </div>
          <div class="emp-metric-chip">
            <span class="emp-metric-dot --emerald"></span>
            <span class="emp-metric-label">Job Titles Assigned:</span>
            <span class="emp-metric-val">
              {{ assignedJobCount }} / {{ rows.length }}
            </span>
          </div>
          <div class="emp-metric-chip">
            <span class="emp-metric-dot --indigo"></span>
            <span class="emp-metric-label">Managers Mapped:</span>
            <span class="emp-metric-val">
              {{ assignedManagerCount }} / {{ rows.length }}
            </span>
          </div>
        </div>

        <div class="emp-hero-controls">
          <div class="emp-include-tabs" role="tablist" aria-label="Scope">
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
                '--active':
                  filters.includeEmployees?.param === 'currentAndPast',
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

          <select
            class="emp-quick-sort-select"
            :value="quickSortValue"
            aria-label="Quick Sort"
            @change="onQuickSortChange($event.target.value)"
          >
            <option value="employee.firstName:ASC">Sort: Name (A–Z)</option>
            <option value="employee.firstName:DESC">Sort: Name (Z–A)</option>
            <option value="employee.employeeId:ASC">Sort: ID (ASC)</option>
            <option value="employee.employeeId:DESC">Sort: ID (DESC)</option>
            <option value="jobTitle.jobTitleName:ASC">
              Sort: Job Title (A–Z)
            </option>
            <option value="empStatus.name:ASC">Sort: Status (A–Z)</option>
            <option value="supervisor.firstName:ASC">
              Sort: Manager (A–Z)
            </option>
          </select>

          <div class="emp-view-tabs" role="group" aria-label="View layout">
            <button
              type="button"
              class="emp-view-tab"
              :class="{'--active': viewMode === 'table'}"
              title="Table View"
              @click="setViewMode('table')"
            >
              <oxd-icon name="list-ul" class="emp-view-icon" />
              <span>List</span>
            </button>
            <button
              type="button"
              class="emp-view-tab"
              :class="{'--active': viewMode === 'cards'}"
              title="Card Grid View"
              @click="setViewMode('cards')"
            >
              <oxd-icon name="grid" class="emp-view-icon" />
              <span>Cards</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Collapsible Admin Profile Update Approval Queue -->
    <div
      v-if="
        canApproveRequests && (showApprovalPanel || pendingRequests.length > 0)
      "
      class="emp-approval-card"
    >
      <div class="emp-approval-head">
        <div>
          <h4 class="emp-approval-title">
            Employee Profile Update Requests
            <span v-if="pendingRequests.length > 0" class="emp-req-badge">
              {{ pendingRequests.length }} Pending
            </span>
          </h4>
          <p class="emp-filter-sub">
            Review requested changes from employees before applying them to the
            live directory
          </p>
        </div>
        <div class="emp-approval-controls">
          <button
            type="button"
            class="emp-link-btn"
            @click="loadProfileRequests"
          >
            Refresh
          </button>
          <button
            type="button"
            class="emp-link-btn"
            @click="showApprovalPanel = !showApprovalPanel"
          >
            {{ showApprovalPanel ? 'Collapse' : 'Review All' }}
          </button>
        </div>
      </div>

      <div
        v-if="showApprovalPanel || pendingRequests.length > 0"
        class="emp-approval-list"
      >
        <div v-if="pendingRequests.length === 0" class="emp-approval-empty">
          No pending employee profile update requests.
        </div>
        <div
          v-for="reqItem in pendingRequests"
          :key="reqItem.id"
          class="emp-req-item"
        >
          <div class="emp-req-item-top">
            <div class="emp-req-emp">
              <strong class="emp-req-name">
                {{ reqItem.employeeName }}
              </strong>
              <span v-if="reqItem.employeeId" class="emp-req-id">
                ID {{ reqItem.employeeId }}
              </span>
              <span class="emp-req-section">{{ reqItem.sectionLabel }}</span>
              <span class="emp-req-time">
                {{ String(reqItem.createdAt || '').slice(0, 16) }}
              </span>
            </div>
            <div class="emp-req-btns">
              <button
                type="button"
                class="emp-btn --outline"
                :disabled="reviewingId === reqItem.id"
                @click="reviewProfileRequest(reqItem.id, 'REJECT')"
              >
                Reject
              </button>
              <button
                type="button"
                class="emp-btn --primary"
                :disabled="reviewingId === reqItem.id"
                @click="reviewProfileRequest(reqItem.id, 'APPROVE')"
              >
                {{
                  reviewingId === reqItem.id ? 'Applying...' : 'Approve & Apply'
                }}
              </button>
            </div>
          </div>

          <div
            v-if="reqItem.changes && reqItem.changes.length > 0"
            class="emp-req-diff-wrap"
          >
            <table class="emp-req-diff-table">
              <thead>
                <tr>
                  <th>Field</th>
                  <th>Current Value</th>
                  <th>Requested Value</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="ch in reqItem.changes" :key="ch.field">
                  <td class="emp-req-diff-field">{{ ch.label }}</td>
                  <td class="emp-req-diff-old">{{ ch.oldValue }}</td>
                  <td class="emp-req-diff-new">{{ ch.newValue }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="emp-req-comment-row">
            <input
              v-model.trim="requestComments[reqItem.id]"
              type="text"
              class="emp-req-comment-input"
              placeholder="Optional comment / rejection reason..."
              maxlength="500"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Collapsible Advanced Filters Card -->
    <div v-show="showFilters" class="emp-filter-card">
      <div class="emp-filter-head">
        <div>
          <h4 class="emp-filter-title">Refine Employee Search</h4>
          <p class="emp-filter-sub">
            Filter by employee, ID, status, department manager, or job title
          </p>
        </div>
        <button
          v-if="activeFilterCount > 0"
          type="button"
          class="emp-link-btn"
          @click="onResetFilters"
        >
          Clear all filters
        </button>
      </div>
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

    <!-- Directory Content Card (Table or Grid Cards) -->
    <div class="emp-table-card">
      <div v-if="checkedIds.length > 0" class="emp-selection-bar">
        <div class="emp-toolbar-left">
          <span class="emp-count-pill --selected">
            {{ checkedIds.length }} Selected
          </span>
          <span class="emp-selection-hint">
            Ready to manage selected employee records
          </span>
        </div>
        <div class="emp-selection-actions">
          <button type="button" class="emp-link-btn" @click="checkedIds = []">
            Clear selection
          </button>
          <button
            type="button"
            class="emp-btn --danger"
            @click="onClickDeleteSelected"
          >
            <oxd-icon name="trash" class="emp-btn-icon" />
            <span>Delete Selected</span>
          </button>
        </div>
      </div>

      <div v-if="isLoading" class="emp-loading-box">
        <oxd-loading-spinner />
      </div>

      <div v-else-if="rows.length === 0" class="emp-empty-box">
        <div class="emp-empty-icon">
          <oxd-icon name="people" />
        </div>
        <p class="emp-empty-title">No employees found</p>
        <p class="emp-empty-sub">
          Try adjusting your search query or clearing active filters.
        </p>
        <button type="button" class="emp-btn --outline" @click="onResetFilters">
          Reset Filters
        </button>
      </div>

      <!-- Mode A: Executive Table View -->
      <div v-else-if="viewMode === 'table'" class="emp-table-scroll">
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
                class="emp-th-sort emp-th-id"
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
                <span>Job Title &amp; Team</span>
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
              <th>Login &amp; Role</th>
              <th class="emp-th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in rows"
              :key="row.id"
              class="emp-tr"
              :class="{'--checked': checkedIds.includes(row.id)}"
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
                  <div class="emp-person-info">
                    <p class="emp-person-name">
                      {{ row.fullName }}
                      <span v-if="row.isPast" class="emp-past-tag">Past</span>
                    </p>
                  </div>
                </div>
              </td>
              <td class="emp-td-job">
                <div v-if="row.jobTitle || row.subunit" class="emp-job-stack">
                  <span v-if="row.jobTitle" class="emp-cell-title">
                    {{ row.jobTitle }}
                  </span>
                  <span v-else class="emp-cell-unassigned">Not assigned</span>
                  <span v-if="row.subunit" class="emp-cell-sub">
                    {{ row.subunit }}
                  </span>
                </div>
                <span v-else class="emp-cell-unassigned">Not assigned</span>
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
                <span v-else class="emp-cell-unassigned">Not set</span>
              </td>
              <td class="emp-td-mgr">
                <span v-if="row.supervisor" class="emp-mgr-pill">
                  <span class="emp-mgr-name">{{ row.supervisor }}</span>
                </span>
                <span v-else class="emp-cell-unassigned">No manager</span>
              </td>
              <td class="emp-td-user">
                <div v-if="row.username" class="emp-job-stack">
                  <span class="emp-cell-title">{{ row.username }}</span>
                  <span v-if="row.userRole" class="emp-cell-sub">
                    {{ row.userRole }}
                    <template v-if="row.userDisabled"> (Disabled)</template>
                  </span>
                </div>
                <span v-else class="emp-cell-unassigned">No login</span>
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

      <!-- Mode B: Executive Card Grid View -->
      <div v-else class="emp-cards-grid-wrap">
        <div class="emp-cards-grid">
          <div
            v-for="row in rows"
            :key="row.id"
            class="emp-dir-card"
            :class="{'--checked': checkedIds.includes(row.id)}"
            @click="onClickView(row)"
          >
            <div class="emp-dir-card-top">
              <div class="emp-dir-card-check" @click.stop>
                <input
                  v-if="$can.delete('employee_list') && row.isSelectable"
                  type="checkbox"
                  class="emp-checkbox"
                  :checked="checkedIds.includes(row.id)"
                  :aria-label="`Select ${row.fullName}`"
                  @change="toggleRowSelect(row.id)"
                />
                <span v-else class="emp-id-badge">
                  {{ row.employeeId || '—' }}
                </span>
              </div>

              <span
                v-if="row.empStatus"
                class="emp-status-pill"
                :class="getStatusTone(row.empStatus)"
              >
                <span class="emp-status-dot"></span>
                {{ row.empStatus }}
              </span>
              <span v-else class="emp-status-pill --slate">
                <span class="emp-status-dot"></span>
                {{ row.isPast ? 'Past' : 'Active' }}
              </span>
            </div>

            <div class="emp-dir-card-identity">
              <div class="emp-card-person">
                <h4 class="emp-card-name">
                  {{ row.fullName }}
                  <span v-if="row.isPast" class="emp-past-tag">Past</span>
                </h4>
                <div class="emp-card-sub-row">
                  <span class="emp-id-badge"
                    >ID {{ row.employeeId || '—' }}</span
                  >
                  <span v-if="row.subunit" class="emp-card-team">
                    &middot; {{ row.subunit }}
                  </span>
                </div>
              </div>
            </div>

            <div class="emp-dir-card-meta">
              <div class="emp-card-meta-row">
                <span class="emp-card-meta-label">Job Title</span>
                <span v-if="row.jobTitle" class="emp-card-meta-val">
                  {{ row.jobTitle }}
                </span>
                <span v-else class="emp-cell-unassigned">Not assigned</span>
              </div>
              <div class="emp-card-meta-row">
                <span class="emp-card-meta-label">Reports To</span>
                <span v-if="row.supervisor" class="emp-card-meta-val">
                  {{ row.supervisor }}
                </span>
                <span v-else class="emp-cell-unassigned">No manager</span>
              </div>
              <div class="emp-card-meta-row">
                <span class="emp-card-meta-label">Login / Role</span>
                <span v-if="row.username" class="emp-card-meta-val">
                  {{ row.username }}
                  <template v-if="row.userRole">
                    ({{ row.userRole }})
                  </template>
                </span>
                <span v-else class="emp-cell-unassigned">No login</span>
              </div>
            </div>

            <div class="emp-dir-card-footer" @click.stop>
              <button
                type="button"
                class="emp-card-btn --view"
                @click="onClickView(row)"
              >
                <oxd-icon name="eye" class="emp-card-btn-icon" />
                <span>View</span>
              </button>
              <button
                type="button"
                class="emp-card-btn --edit"
                @click="onClickEdit(row)"
              >
                <oxd-icon name="pencil-fill" class="emp-card-btn-icon" />
                <span>Edit</span>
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
          </div>
        </div>
      </div>

      <div v-if="!isLoading && rows.length > 0" class="emp-table-footer">
        <span class="emp-footer-summary">
          Showing {{ rows.length }} of {{ total }}
          {{ total === 1 ? 'employee' : 'employees' }}
        </span>
        <div class="emp-footer-pager">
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
    canApproveRequests: {
      type: Boolean,
      default: false,
    },
  },

  setup(props) {
    const {$t} = usei18n();
    const showFilters = ref(false);
    const showApprovalPanel = ref(false);
    const pendingRequests = ref([]);
    const reviewingId = ref(null);
    const requestComments = ref({});
    const quickSearch = ref('');
    const checkedIds = ref([]);
    const savedMode =
      typeof window !== 'undefined'
        ? window.localStorage.getItem('ohrm_emp_dir_view')
        : null;
    const viewMode = ref(savedMode === 'cards' ? 'cards' : 'table');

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
          isPast: Boolean(item.terminationId),
          jobTitle: item.jobTitle?.isDeleted
            ? item.jobTitle.title + $t('general.deleted')
            : item.jobTitle?.title,
          subunit: item.subunit?.name || '',
          empStatus: item.empStatus?.name,
          supervisor: item.supervisors
            ? item.supervisors
                .map((s) => `${s.firstName} ${s.lastName}`)
                .join(', ')
            : '',
          username: item.userAccount?.username || '',
          userRole: item.userAccount?.userRole?.displayName || '',
          userDisabled: item.userAccount ? !item.userAccount.status : false,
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

    const assignedJobCount = computed(
      () => rows.value.filter((r) => Boolean(r.jobTitle)).length,
    );

    const assignedManagerCount = computed(
      () => rows.value.filter((r) => Boolean(r.supervisor)).length,
    );

    const scopeLabel = computed(() => {
      const p = filters.value.includeEmployees?.param;
      if (p === 'currentAndPast') return 'Current & Past';
      if (p === 'onlyPast') return 'Past Only';
      return 'Current Staff';
    });

    const selectableRowIds = computed(() =>
      rows.value.filter((r) => r.isSelectable).map((r) => r.id),
    );

    const allSelectableChecked = computed(
      () =>
        selectableRowIds.value.length > 0 &&
        selectableRowIds.value.every((id) => checkedIds.value.includes(id)),
    );

    const loadProfileRequests = () => {
      if (!props.canApproveRequests) return Promise.resolve();
      return http
        .request({
          method: 'GET',
          url: '/api/v2/pim/profile-update-requests',
          params: {status: 'PENDING'},
        })
        .then((res) => {
          pendingRequests.value = res.data?.data || [];
        })
        .catch(() => {
          pendingRequests.value = [];
        });
    };

    if (props.canApproveRequests) {
      loadProfileRequests();
    }

    return {
      http,
      showFilters,
      showApprovalPanel,
      pendingRequests,
      reviewingId,
      requestComments,
      loadProfileRequests,
      quickSearch,
      checkedIds,
      viewMode,
      rows,
      activeFilterCount,
      assignedJobCount,
      assignedManagerCount,
      scopeLabel,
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

  computed: {
    quickSortValue() {
      const f = this.sortField || 'employee.firstName';
      const o = this.sortOrder || 'ASC';
      return `${f}:${o}`;
    },
  },

  methods: {
    setViewMode(mode) {
      this.viewMode = mode;
      if (typeof window !== 'undefined') {
        window.localStorage.setItem('ohrm_emp_dir_view', mode);
      }
    },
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
      const updated = {};
      Object.keys(this.sortDefinition).forEach((key) => {
        updated[key] = key === field ? next : 'DEFAULT';
      });
      updated[field] = next;
      this.sortDefinition = updated;
    },
    reviewProfileRequest(id, action) {
      if (this.reviewingId) return;
      this.reviewingId = id;
      this.http
        .request({
          method: 'PUT',
          url: `/api/v2/pim/profile-update-requests/${id}`,
          data: {
            action,
            comment: this.requestComments[id] || null,
          },
        })
        .then(() => {
          this.$toast.success({
            title: action === 'APPROVE' ? 'Approved' : 'Rejected',
            message:
              action === 'APPROVE'
                ? 'Employee profile updated with requested changes.'
                : 'Profile update request rejected.',
          });
          return Promise.all([this.loadProfileRequests(), this.execQuery()]);
        })
        .finally(() => {
          this.reviewingId = null;
        });
    },

    onQuickSortChange(val) {
      const [field, order] = String(val || '').split(':');
      if (!field || !order) return;
      const updated = {};
      Object.keys(this.sortDefinition).forEach((key) => {
        updated[key] = key === field ? order : 'DEFAULT';
      });
      updated[field] = order;
      this.sortDefinition = updated;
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
  padding: 0.25rem 0 1.5rem;
  font-family: $oxd-font-family;
}

/* Executive Directory Banner Card */
.emp-dir-hero {
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 68%);
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}

.emp-dir-accent {
  height: 4px;
  width: 100%;
  background: linear-gradient(90deg, #0369a1 0%, #0284c7 52%, #38bdf8 100%);
}

.emp-dir-hero-main {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.15rem 1.35rem;
}

.emp-dir-brand {
  display: flex;
  align-items: center;
  gap: 0.9rem;
}

.emp-dir-badge-icon {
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

::v-deep(.emp-dir-badge-icon .oxd-icon) {
  color: #ffffff !important;
  font-size: 1.15rem;
}

.emp-dir-title-row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.emp-page-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #0f172a;
  letter-spacing: -0.01em;
}

.emp-total-pill {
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
  gap: 0.55rem;
}

.emp-quick-search {
  position: relative;
  display: inline-flex;
  align-items: center;
  width: 245px;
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

.emp-search-icon {
  font-size: 0.85rem;
  color: #94a3b8;
  margin-right: 0.45rem;
  flex-shrink: 0;
}

.emp-search-input {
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

::v-deep(.emp-btn.--primary .oxd-icon),
::v-deep(.emp-plus-icon) {
  color: #ffffff !important;
  font-size: 0.9rem;
}

.emp-chevron-icon,
.emp-btn-icon {
  font-size: 0.78rem;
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

/* Metrics + View Controls Bar */
.emp-hero-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 1.35rem;
  background-color: #ffffff;
  border-top: 1px solid #f1f5f9;
}

.emp-metric-chips {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem;
}

.emp-metric-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.7rem;
  border-radius: 999px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  font-size: 12px;
}

.emp-metric-dot {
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

.emp-metric-label {
  color: #64748b;
  font-weight: 400;
}

.emp-metric-val {
  color: #0f172a;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.emp-hero-controls {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.65rem;
}

.emp-include-tabs,
.emp-view-tabs {
  display: inline-flex;
  padding: 3px;
  border-radius: 9px;
  background-color: #f1f5f9;
  border: 1px solid #e2e8f0;
  gap: 2px;
}

.emp-include-tab,
.emp-view-tab {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border: none;
  background: transparent;
  padding: 0.32rem 0.75rem;
  border-radius: 7px;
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
    color: #0284c7;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
  }
}

.emp-view-icon {
  font-size: 0.8rem;
}

/* Filter Card */
.emp-filter-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 1.15rem 1.35rem;
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
}

.emp-filter-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.9rem;
}

.emp-filter-title {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #0f172a;
}

.emp-filter-sub {
  margin: 0.15rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.emp-link-btn {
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

.emp-filter-divider {
  margin: 0.5rem 0 0.9rem;
  border-color: #f1f5f9;
}

/* Directory Card */
.emp-table-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}

.emp-selection-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1.35rem;
  background-color: #f0f9ff;
  border-bottom: 1px solid #bae6fd;
}

.emp-toolbar-left,
.emp-selection-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
}

.emp-selection-hint {
  font-size: 12.5px;
  color: #0369a1;
}

.emp-count-pill {
  font-size: 11.5px;
  font-weight: 600;
  padding: 0.18rem 0.6rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #475569;
  font-variant-numeric: tabular-nums;

  &.--selected {
    background-color: #0284c7;
    color: #ffffff;
  }
}

.emp-loading-box {
  display: flex;
  justify-content: center;
  padding: 3.5rem 1rem;
}

.emp-empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 3.5rem 1rem;
  text-align: center;
}

.emp-empty-icon {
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

.emp-empty-title {
  margin: 0;
  font-size: 14.5px;
  font-weight: 600;
  color: #0f172a;
}

.emp-empty-sub {
  margin: 0.25rem 0 1rem;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}

/* Table View */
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
  width: 44px;
  text-align: center;
}

.emp-th-id,
.emp-td-id {
  width: 95px;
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
  width: 120px;
  text-align: right;
}

.emp-tr {
  cursor: pointer;
  transition: background-color 0.14s ease, box-shadow 0.14s ease;

  &:hover {
    background-color: #f8fbff;
    box-shadow: inset 3px 0 0 #0284c7;

    .emp-person-name {
      color: #0284c7;
    }
  }

  &.--checked {
    background-color: #f0f9ff;
    box-shadow: inset 3px 0 0 #0284c7;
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
  font-size: 12px;
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  color: #334155;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  padding: 0.16rem 0.55rem;
  border-radius: 6px;
}

.emp-person-cell {
  display: flex;
  align-items: center;
}

.emp-person-info {
  min-width: 0;
}

.emp-person-name {
  margin: 0;
  font-size: 13.5px;
  font-weight: 600;
  color: #0f172a;
  transition: color 0.14s ease;
}

.emp-past-tag {
  margin-left: 0.4rem;
  font-size: 10.5px;
  font-weight: 500;
  padding: 0.1rem 0.45rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #64748b;
}

.emp-job-stack {
  display: flex;
  flex-direction: column;
  gap: 0.12rem;
}

.emp-cell-title {
  font-size: 13px;
  font-weight: 500;
  color: #1e293b;
}

.emp-cell-sub {
  font-size: 11.5px;
  color: #64748b;
}

.emp-cell-unassigned {
  font-size: 12px;
  color: #94a3b8;
}

.emp-status-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.38rem;
  font-size: 12px;
  font-weight: 500;
  padding: 0.22rem 0.62rem;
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

.emp-mgr-pill {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem 0.65rem;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 999px;
}

.emp-mgr-name {
  font-size: 12.5px;
  font-weight: 500;
  color: #334155;
  white-space: nowrap;
}

.emp-row-actions {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.35rem;
}

.emp-icon-act {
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

/* Card Grid View */
.emp-cards-grid-wrap {
  padding: 1.25rem;
  background-color: #f8fafc;
}

.emp-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(285px, 1fr));
  gap: 1rem;
}

.emp-dir-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 13px;
  padding: 1.05rem 1.1rem;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  cursor: pointer;
  transition: all 0.16s ease;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);

  &:hover {
    border-color: #bae6fd;
    box-shadow: 0 8px 20px rgba(2, 132, 199, 0.08);
    transform: translateY(-2px);

    .emp-card-name {
      color: #0284c7;
    }
  }

  &.--checked {
    border-color: #0284c7;
    background-color: #f0f9ff;
  }
}

.emp-dir-card-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.emp-dir-card-check {
  display: inline-flex;
  align-items: center;
}

.emp-dir-card-identity {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.emp-card-person {
  min-width: 0;
  flex: 1;
}

.emp-card-name {
  margin: 0;
  font-size: 14.5px;
  font-weight: 600;
  color: #0f172a;
  transition: color 0.14s ease;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.emp-card-sub-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin-top: 0.3rem;
}

.emp-card-team {
  font-size: 12px;
  color: #64748b;
}

.emp-dir-card-meta {
  display: flex;
  flex-direction: column;
  border-top: 1px solid #f1f5f9;
  border-bottom: 1px solid #f1f5f9;
  padding: 0.55rem 0;
  gap: 0.4rem;
}

.emp-card-meta-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  font-size: 12.5px;
}

.emp-card-meta-label {
  color: #64748b;
  font-weight: 400;
}

.emp-card-meta-val {
  color: #0f172a;
  font-weight: 500;
  text-align: right;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.emp-dir-card-footer {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.emp-card-btn {
  flex: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  height: 32px;
  border-radius: 8px;
  font-family: $oxd-font-family;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.14s ease;

  &.--view {
    background-color: #f0f9ff;
    border: 1px solid #bae6fd;
    color: #0369a1;

    &:hover {
      background-color: #e0f2fe;
    }
  }

  &.--edit {
    background-color: #ffffff;
    border: 1px solid #e2e8f0;
    color: #334155;

    &:hover {
      border-color: #cbd5e1;
      background-color: #f8fafc;
    }
  }
}

.emp-card-btn-icon {
  font-size: 0.75rem;
}

/* Table Footer / Pagination */
.emp-table-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.8rem 1.35rem;
  background-color: #ffffff;
  border-top: 1px solid #e2e8f0;
}

.emp-footer-summary {
  font-size: 12.5px;
  color: #64748b;
  font-variant-numeric: tabular-nums;
}

.emp-footer-pager {
  display: flex;
  align-items: center;
}

::v-deep(.emp-footer-pager .oxd-pagination-page-item--page.--selected) {
  background-color: #0284c7;
  color: #ffffff;
}

.emp-quick-sort-select {
  height: 36px;
  padding: 0 0.7rem;
  border-radius: 9px;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #334155;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;

  &:focus {
    outline: none;
    border-color: #0284c7;
  }
}

.emp-req-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 0.45rem;
  border-radius: 999px;
  background-color: #f59e0b;
  color: #ffffff;
  font-size: 11px;
  font-weight: 700;
}

.emp-approval-card {
  border-radius: 14px;
  border: 1px solid #fde68a;
  background-color: #fffbeb;
  padding: 1rem 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.emp-approval-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.emp-approval-title {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: #0f172a;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.emp-approval-controls {
  display: flex;
  gap: 0.9rem;
}

.emp-approval-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.emp-approval-empty {
  font-size: 13px;
  color: #64748b;
  padding: 0.4rem 0;
}

.emp-req-item {
  border-radius: 10px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  padding: 0.85rem 1rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.emp-req-item-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.emp-req-emp {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.emp-req-name {
  font-size: 13.5px;
  color: #0f172a;
}

.emp-req-id,
.emp-req-section {
  font-size: 11.5px;
  font-weight: 600;
  padding: 0.15rem 0.5rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #334155;
}

.emp-req-section {
  background-color: #e0f2fe;
  color: #0369a1;
}

.emp-req-time {
  font-size: 11.5px;
  color: #64748b;
}

.emp-req-btns {
  display: flex;
  gap: 0.5rem;
}

.emp-req-diff-wrap {
  overflow-x: auto;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
}

.emp-req-diff-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;

  th {
    text-align: left;
    padding: 0.4rem 0.65rem;
    background-color: #f8fafc;
    color: #475569;
    font-size: 11.5px;
    font-weight: 600;
    border-bottom: 1px solid #e2e8f0;
  }

  td {
    padding: 0.4rem 0.65rem;
    border-bottom: 1px solid #f1f5f9;
  }

  tr:last-child td {
    border-bottom: none;
  }
}

.emp-req-diff-field {
  font-weight: 600;
  color: #0f172a;
}

.emp-req-diff-old {
  color: #64748b;
}

.emp-req-diff-new {
  color: #0369a1;
  font-weight: 600;
}

.emp-req-comment-row {
  display: flex;
}

.emp-req-comment-input {
  width: 100%;
  height: 32px;
  padding: 0 0.65rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 12.5px;
  color: #0f172a;
}
</style>
