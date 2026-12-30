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
  <div class="orangehrm-background-container">
    <div class="orangehrm-paper-container alloc-card">
      <div class="orangehrm-header-container">
        <div>
          <oxd-text tag="h6" class="orangehrm-main-title">
            {{ $t('leave.add_leave_entitlement') }}
          </oxd-text>
          <p class="alloc-subtitle">
            Allocate leave days per month (e.g. January limit) or for a full
            annual leave period.
          </p>
        </div>
      </div>

      <div class="alloc-body">
        <oxd-form :loading="isLoading" @submit-valid="onSave">
          <!-- Mode Selectors (zero-overlap segmented controls) -->
          <div class="alloc-mode-grid">
            <div class="alloc-mode-group">
              <label class="alloc-field-label">{{ $t('leave.add_to') }}</label>
              <div class="alloc-seg-control" role="group">
                <button
                  type="button"
                  class="alloc-seg-btn"
                  :class="{'--active': leaveEntitlement.bulkAssign == 0}"
                  @click="leaveEntitlement.bulkAssign = 0"
                >
                  {{ $t('leave.individual_employee') }}
                </button>
                <button
                  type="button"
                  class="alloc-seg-btn"
                  :class="{'--active': leaveEntitlement.bulkAssign == 1}"
                  @click="leaveEntitlement.bulkAssign = 1"
                >
                  {{ $t('leave.multiple_employees') }}
                </button>
              </div>
            </div>

            <div class="alloc-mode-group">
              <label class="alloc-field-label">Allocation Basis</label>
              <div class="alloc-seg-control" role="group">
                <button
                  type="button"
                  class="alloc-seg-btn"
                  :class="{'--active': allocationMode === 'monthly'}"
                  @click="allocationMode = 'monthly'"
                >
                  Monthly Quota
                </button>
                <button
                  type="button"
                  class="alloc-seg-btn"
                  :class="{'--active': allocationMode === 'annual'}"
                  @click="allocationMode = 'annual'"
                >
                  Annual Period
                </button>
              </div>
            </div>
          </div>

          <!-- Target Employee(s) -->
          <oxd-form-row v-if="leaveEntitlement.bulkAssign == 0">
            <oxd-grid :cols="3" class="orangehrm-full-width-grid">
              <oxd-grid-item>
                <searchable-select
                  v-model="leaveEntitlement.employee"
                  :label="$t('general.employee_name')"
                  :options="employeeOptions"
                  :rules="rules.employee"
                  required
                />
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <div v-else class="alloc-bulk-section">
            <div class="alloc-bulk-filters">
              <div class="alloc-filter-grid">
                <div class="alloc-bulk-loc">
                  <oxd-input-field
                    v-model="leaveEntitlement.location"
                    type="select"
                    :label="$t('general.location')"
                    :options="locations"
                  />
                </div>
                <div class="alloc-bulk-loc">
                  <oxd-input-field
                    v-model="filterJobTitle"
                    type="select"
                    label="Job Title"
                    :options="jobTitleOptions"
                  />
                </div>
                <div class="alloc-bulk-loc">
                  <oxd-input-field
                    v-model="filterSubunit"
                    type="select"
                    label="Department"
                    :options="subunits"
                  />
                </div>
                <div class="alloc-fill-box">
                  <label class="alloc-field-label">Quick Fill Selected</label>
                  <div class="alloc-fill-row">
                    <input
                      v-model="bulkFillDays"
                      type="number"
                      min="0"
                      max="1000"
                      step="0.5"
                      class="alloc-fill-input"
                      placeholder="Days (e.g. 2)"
                    />
                    <button
                      type="button"
                      class="alloc-fill-btn"
                      @click="applyBulkFillToSelected"
                    >
                      Fill Checked
                    </button>
                  </div>
                </div>
              </div>
              <div class="alloc-bulk-summary">
                <span class="alloc-count-pill">
                  {{ selectedEmpNumbers.length }} of
                  {{ visibleBulkEmployees.length }} visible ({{
                    employees.length
                  }}
                  total)
                </span>
              </div>
            </div>

            <div class="bulk-emp-picker">
              <div class="bulk-emp-picker-header">
                <div class="bulk-emp-header-left">
                  <label class="bulk-emp-select-all">
                    <input
                      type="checkbox"
                      :checked="isAllFilteredSelected"
                      @change="toggleSelectAll"
                    />
                    <span>Select All Filtered</span>
                  </label>
                  <span class="bulk-emp-visible-count">
                    ({{ selectedVisibleCount }} /
                    {{ visibleBulkEmployees.length }})
                  </span>
                </div>

                <div class="bulk-emp-search-wrap">
                  <oxd-icon name="search" class="bulk-emp-search-icon" />
                  <input
                    v-model="employeeSearch"
                    type="text"
                    class="bulk-emp-search"
                    placeholder="Quick search name, ID, job, or location..."
                  />
                  <button
                    v-if="employeeSearch"
                    type="button"
                    class="bulk-emp-search-clear"
                    @click="employeeSearch = ''"
                  >
                    &times;
                  </button>
                </div>
              </div>

              <div
                v-if="visibleBulkEmployees.length > 0"
                class="bulk-emp-table-wrap"
              >
                <table class="bulk-emp-table">
                  <thead>
                    <tr>
                      <th class="col-check"></th>
                      <th>Employee Name</th>
                      <th class="col-id">Emp ID</th>
                      <th>Job Title</th>
                      <th>Department</th>
                      <th class="col-loc">Location</th>
                      <th class="col-days">Days (Editable Cell)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="emp in visibleBulkEmployees"
                      :key="emp.empNumber"
                      class="bulk-emp-tr"
                      :class="{
                        '--selected': selectedEmpNumbers.includes(
                          emp.empNumber,
                        ),
                      }"
                    >
                      <td class="col-check" @click.stop>
                        <input
                          v-model="selectedEmpNumbers"
                          type="checkbox"
                          class="bulk-emp-checkbox"
                          :value="emp.empNumber"
                        />
                      </td>
                      <td
                        class="col-name"
                        @click="toggleEmployeeSelection(emp.empNumber)"
                      >
                        <span class="bulk-emp-name">{{ emp.name }}</span>
                      </td>
                      <td class="col-id">
                        <span v-if="emp.employeeId" class="bulk-emp-id">
                          {{ emp.employeeId }}
                        </span>
                        <span v-else class="bulk-emp-muted">&mdash;</span>
                      </td>
                      <td>
                        <span v-if="emp.jobTitleName">
                          {{ emp.jobTitleName }}
                        </span>
                        <span v-else class="bulk-emp-muted">&mdash;</span>
                      </td>
                      <td>
                        <span v-if="emp.subunitName">
                          {{ emp.subunitName }}
                        </span>
                        <span v-else class="bulk-emp-muted">&mdash;</span>
                      </td>
                      <td class="col-loc">
                        <span v-if="emp.locationName" class="bulk-emp-loc">
                          {{ emp.locationName }}
                        </span>
                        <span v-else class="bulk-emp-muted">&mdash;</span>
                      </td>
                      <td class="col-days" @click.stop>
                        <input
                          v-model="spreadsheetDays[emp.empNumber]"
                          type="number"
                          min="0"
                          max="1000"
                          step="0.5"
                          class="sheet-days-input"
                          placeholder="0"
                          @input="ensureSelectedOnEdit(emp.empNumber)"
                        />
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <p v-else class="bulk-emp-empty">No matching employees found.</p>
            </div>
          </div>

          <!-- Leave Type + Period / Month -->
          <oxd-form-row>
            <oxd-grid :cols="3" class="orangehrm-full-width-grid">
              <oxd-grid-item>
                <leave-type-dropdown
                  v-model="leaveEntitlement.leaveType"
                  :empty-text="$t('leave.no_leave_types_defined')"
                  :rules="rules.leaveType"
                  :eligible-only="false"
                  required
                />
              </oxd-grid-item>

              <template v-if="allocationMode === 'monthly'">
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="selectedMonth"
                    type="select"
                    label="Allocation Month"
                    :options="monthOptions"
                    :rules="rules.month"
                    required
                  />
                </oxd-grid-item>
                <oxd-grid-item>
                  <oxd-input-field
                    v-model="selectedYear"
                    type="select"
                    label="Year"
                    :options="yearOptions"
                    :rules="rules.year"
                    required
                  />
                </oxd-grid-item>
              </template>

              <oxd-grid-item v-else>
                <leave-period-dropdown
                  v-model="leaveEntitlement.leavePeriod"
                  :rules="rules.leavePeriod"
                  required
                />
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <!-- Allocated Days + Window -->
          <oxd-form-row>
            <oxd-grid :cols="3" class="orangehrm-full-width-grid">
              <oxd-grid-item v-if="leaveEntitlement.bulkAssign == 0">
                <oxd-input-field
                  v-model="leaveEntitlement.entitlement"
                  :rules="rules.entitlement"
                  label="Allocated Days (Entitlement)"
                  placeholder="e.g. 2"
                  required
                />
              </oxd-grid-item>
              <oxd-grid-item
                v-if="
                  allocationMode === 'monthly' && leaveEntitlement.leavePeriod
                "
                class="alloc-window-cell"
              >
                <oxd-input-group label="Effective Month Window">
                  <div class="alloc-window-pill">
                    <span>
                      {{ leaveEntitlement.leavePeriod.startDate }} to
                      {{ leaveEntitlement.leavePeriod.endDate }}
                    </span>
                  </div>
                </oxd-input-group>
              </oxd-grid-item>
            </oxd-grid>
          </oxd-form-row>

          <oxd-divider />

          <oxd-form-actions>
            <required-text />
            <oxd-button
              display-type="ghost"
              :label="$t('general.cancel')"
              @click="onCancel"
            />
            <submit-button />
          </oxd-form-actions>
        </oxd-form>
      </div>
    </div>

    <entitlement-update-modal
      ref="updateModal"
      :data="leaveEntitlement"
    ></entitlement-update-modal>
    <entitlement-bulk-update-modal
      ref="bulkUpdateModal"
      :data="leaveEntitlement"
    ></entitlement-bulk-update-modal>
    <entitlement-no-match-modal ref="noMatchModal"></entitlement-no-match-modal>
  </div>
</template>

<script>
import {OxdIcon} from '@ohrm/oxd';
import {navigate} from '@ohrm/core/util/helper/navigation';
import {APIService} from '@ohrm/core/util/services/api.service';
import {required, max} from '@/core/util/validation/rules';
import LeaveTypeDropdown from '@/orangehrmLeavePlugin/components/LeaveTypeDropdown';
import LeavePeriodDropdown from '@/orangehrmLeavePlugin/components/LeavePeriodDropdown';
import EntitlementUpdateModal from '@/orangehrmLeavePlugin/components/EntitlementUpdateModal';
import EntitlementBulkUpdateModal from '@/orangehrmLeavePlugin/components/EntitlementBulkUpdateModal';
import EntitlementNoMatchModal from '@/orangehrmLeavePlugin/components/EntitlementNoMatchModal';

const MONTH_NAMES = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
];

const leaveEntitlementModel = {
  bulkAssign: 0,
  employee: null,
  leaveType: null,
  leavePeriod: null,
  entitlement: '',
  location: null,
  empNumbers: [],
};

export default {
  components: {
    'oxd-icon': OxdIcon,
    'leave-type-dropdown': LeaveTypeDropdown,
    'leave-period-dropdown': LeavePeriodDropdown,
    'entitlement-update-modal': EntitlementUpdateModal,
    'entitlement-bulk-update-modal': EntitlementBulkUpdateModal,
    'entitlement-no-match-modal': EntitlementNoMatchModal,
  },

  props: {
    locations: {
      type: Array,
      default: () => [],
    },
    subunits: {
      type: Array,
      default: () => [],
    },
    employees: {
      type: Array,
      default: () => [],
    },
    leavePeriod: {
      type: Object,
      required: false,
      default: () => null,
    },
  },

  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/leave/leave-entitlements',
    );
    return {
      http,
    };
  },

  data() {
    const now = new Date();
    const curYear = now.getFullYear();
    const curMonth = now.getMonth() + 1;
    const monthOptions = MONTH_NAMES.map((label, idx) => ({
      id: idx + 1,
      label,
    }));
    const yearOptions = [-1, 0, 1, 2].map((offset) => ({
      id: curYear + offset,
      label: String(curYear + offset),
    }));

    return {
      isLoading: false,
      allocationMode: 'monthly',
      monthOptions,
      yearOptions,
      selectedMonth:
        monthOptions.find((m) => m.id === curMonth) || monthOptions[0],
      selectedYear: yearOptions.find((y) => y.id === curYear) || yearOptions[1],
      leaveEntitlement: {...leaveEntitlementModel},
      employeeSearch: '',
      filterJobTitle: null,
      filterSubunit: null,
      bulkFillDays: '',
      spreadsheetDays: {},
      selectedEmpNumbers: [],
      rules: {
        employee: [required],
        leaveType: [required],
        leavePeriod: [required],
        month: [required],
        year: [required],
        entitlement: [
          required,
          (v) => {
            return (
              /^\d+(\.\d{1,2})?$/.test(v) ||
              this.$t('leave.should_be_a_number_with_2_decimal_places')
            );
          },
          max(10000),
        ],
      },
      empMatchCount: 0,
    };
  },

  computed: {
    employeeOptions() {
      return this.employees.map((emp) => ({
        id: emp.empNumber,
        label: emp.name,
      }));
    },
    jobTitleOptions() {
      const seen = new Map();
      this.employees.forEach((emp) => {
        if (emp.jobTitleId && emp.jobTitleName && !seen.has(emp.jobTitleId)) {
          seen.set(emp.jobTitleId, {
            id: emp.jobTitleId,
            label: emp.jobTitleName,
          });
        }
      });
      return Array.from(seen.values());
    },
    filteredByLocationEmployees() {
      const locId = this.leaveEntitlement.location?.id;
      const jobId = this.filterJobTitle?.id;
      const subId = this.filterSubunit?.id;
      return this.employees.filter((emp) => {
        if (
          locId &&
          (!Array.isArray(emp.locationIds) || !emp.locationIds.includes(locId))
        ) {
          return false;
        }
        if (jobId && emp.jobTitleId !== jobId) return false;
        if (subId && emp.subunitId !== subId) return false;
        return true;
      });
    },
    visibleBulkEmployees() {
      const q = this.employeeSearch.trim().toLowerCase();
      if (!q) return this.filteredByLocationEmployees;
      return this.filteredByLocationEmployees.filter(
        (emp) =>
          (emp.name || '').toLowerCase().includes(q) ||
          (emp.employeeId || '').toLowerCase().includes(q) ||
          (emp.jobTitleName || '').toLowerCase().includes(q) ||
          (emp.subunitName || '').toLowerCase().includes(q) ||
          (emp.locationName || '').toLowerCase().includes(q),
      );
    },
    selectedVisibleCount() {
      return this.visibleBulkEmployees.filter((emp) =>
        this.selectedEmpNumbers.includes(emp.empNumber),
      ).length;
    },
    isAllFilteredSelected() {
      if (this.visibleBulkEmployees.length === 0) return false;
      return this.visibleBulkEmployees.every((emp) =>
        this.selectedEmpNumbers.includes(emp.empNumber),
      );
    },
  },

  watch: {
    'leaveEntitlement.location': 'syncSelectedEmployees',
    allocationMode() {
      this.syncPeriodFromMode();
    },
    selectedMonth() {
      if (this.allocationMode === 'monthly') {
        this.syncPeriodFromMode();
      }
    },
    selectedYear() {
      if (this.allocationMode === 'monthly') {
        this.syncPeriodFromMode();
      }
    },
    selectedEmpNumbers: {
      handler(val) {
        this.leaveEntitlement.empNumbers = val;
        this.empMatchCount = val.length;
      },
      deep: true,
    },
  },

  beforeMount() {
    this.syncSelectedEmployees();
    this.syncPeriodFromMode();
  },

  methods: {
    syncPeriodFromMode() {
      if (this.allocationMode === 'monthly') {
        const month = Number(this.selectedMonth?.id || 1);
        const year = Number(this.selectedYear?.id || new Date().getFullYear());
        const lastDay = new Date(year, month, 0).getDate();
        const mm = String(month).padStart(2, '0');
        const dd = String(lastDay).padStart(2, '0');
        const startDate = `${year}-${mm}-01`;
        const endDate = `${year}-${mm}-${dd}`;
        this.leaveEntitlement.leavePeriod = {
          id: `${startDate}_${endDate}`,
          label: `${this.selectedMonth?.label || ''} ${year}`,
          startDate,
          endDate,
        };
      } else {
        this.leaveEntitlement.leavePeriod = this.leavePeriod || null;
      }
    },
    syncSelectedEmployees() {
      this.selectedEmpNumbers = this.filteredByLocationEmployees.map(
        (emp) => emp.empNumber,
      );
      this.empMatchCount = this.selectedEmpNumbers.length;
    },
    applyBulkFillToSelected() {
      const val = String(this.bulkFillDays ?? '').trim();
      if (val === '' || Number.isNaN(Number(val))) return;
      const targets =
        this.selectedEmpNumbers.length > 0
          ? this.selectedEmpNumbers
          : this.visibleBulkEmployees.map((e) => e.empNumber);
      targets.forEach((empNumber) => {
        this.spreadsheetDays[empNumber] = val;
      });
      if (this.selectedEmpNumbers.length === 0) {
        this.selectedEmpNumbers = [...targets];
      }
    },
    ensureSelectedOnEdit(empNumber) {
      const raw = String(this.spreadsheetDays[empNumber] ?? '').trim();
      if (raw !== '' && !this.selectedEmpNumbers.includes(empNumber)) {
        this.selectedEmpNumbers.push(empNumber);
      }
    },
    toggleEmployeeSelection(empNumber) {
      const idx = this.selectedEmpNumbers.indexOf(empNumber);
      if (idx === -1) {
        this.selectedEmpNumbers.push(empNumber);
      } else {
        this.selectedEmpNumbers.splice(idx, 1);
      }
    },
    toggleSelectAll(event) {
      const visibleIds = this.visibleBulkEmployees.map((emp) => emp.empNumber);
      if (event.target.checked) {
        this.selectedEmpNumbers = Array.from(
          new Set([...this.selectedEmpNumbers, ...visibleIds]),
        );
      } else {
        const visibleSet = new Set(visibleIds);
        this.selectedEmpNumbers = this.selectedEmpNumbers.filter(
          (id) => !visibleSet.has(id),
        );
      }
    },
    onCancel() {
      navigate('/leave/viewLeaveEntitlements');
    },
    async onSave() {
      let confirmation = null;
      this.isLoading = true;
      const isBulkAssign = this.leaveEntitlement.bulkAssign == 1;

      if (isBulkAssign) {
        const validRows = this.selectedEmpNumbers
          .map((empNumber) => ({
            empNumber,
            days: Number(this.spreadsheetDays[empNumber]),
          }))
          .filter((r) => !Number.isNaN(r.days) && r.days > 0);

        if (validRows.length === 0) {
          this.isLoading = false;
          this.$toast.warn({
            title: 'Enter Days',
            message:
              'Enter allocated days (> 0) for at least one checked employee or use Quick Fill Checked.',
          });
          return;
        }
        this.leaveEntitlement.empNumbers = validRows.map((r) => r.empNumber);
        this.leaveEntitlement.entitlement = String(validRows[0].days);
        confirmation = await this.$refs.bulkUpdateModal.showDialog();
        if (confirmation !== 'ok') {
          this.isLoading = false;
          return;
        }

        // Group employees sharing the same days count into bulk requests
        const groups = new Map();
        validRows.forEach(({empNumber, days}) => {
          const key = String(days);
          if (!groups.has(key)) groups.set(key, []);
          groups.get(key).push(empNumber);
        });

        try {
          const fromDate = this.leaveEntitlement.leavePeriod?.startDate;
          const toDate = this.leaveEntitlement.leavePeriod?.endDate;
          const leaveTypeId = this.leaveEntitlement.leaveType?.id;
          let allocatedCount = 0;
          for (const [daysKey, empNums] of groups.entries()) {
            const res = await this.http.create({
              bulkAssign: true,
              empNumbers: empNums,
              leaveTypeId,
              fromDate,
              toDate,
              entitlement: daysKey,
            });
            const d = res.data?.data;
            allocatedCount += Array.isArray(d) ? d.length : empNums.length;
          }
          await this.$toast.success({
            title: this.$t('general.success'),
            message: this.$t('leave.entitlement_added_to_n_employees', {
              count: allocatedCount,
            }),
          });
          navigate('/leave/viewLeaveEntitlements');
        } finally {
          this.isLoading = false;
        }
        return;
      } else {
        confirmation = await this.$refs.updateModal.showDialog();
      }

      if (confirmation !== 'ok') {
        this.isLoading = false;
        return;
      }

      const payload = {
        empNumber: undefined,
        bulkAssign: undefined,
        locationId: undefined,
        empNumbers: undefined,
        leaveTypeId: this.leaveEntitlement.leaveType?.id,
        fromDate: this.leaveEntitlement.leavePeriod?.startDate,
        toDate: this.leaveEntitlement.leavePeriod?.endDate,
        entitlement: this.leaveEntitlement.entitlement,
      };
      if (isBulkAssign) {
        payload.bulkAssign = true;
        payload.locationId = this.leaveEntitlement.location?.id;
        payload.empNumbers = [...this.selectedEmpNumbers];
      } else {
        payload.empNumber = this.leaveEntitlement.employee?.id;
      }
      this.http
        .create(payload)
        .then((response) => {
          let toast = null;
          let params = null;
          const {data} = response.data;
          if (Array.isArray(data)) {
            toast = this.$toast.success({
              title: this.$t('general.success'),
              message: this.$t('leave.entitlement_added_to_n_employees', {
                count: data.length,
              }),
            });
          } else {
            const yr = String(data.fromDate || '').slice(0, 4);
            params = {
              empNumber: data.employee.empNumber,
              leaveTypeId: data.leaveType.id,
              startDate: yr ? `${yr}-01-01` : data.fromDate,
              endDate: yr ? `${yr}-12-31` : data.toDate,
            };
            toast = this.$toast.saveSuccess();
          }
          return new Promise((resolve) => {
            toast.then(() => {
              resolve(params);
            });
          });
        })
        .then((params) => {
          if (params) {
            navigate('/leave/viewLeaveEntitlements', undefined, params);
          } else {
            navigate('/leave/viewLeaveEntitlements');
          }
        });
    },
  },
};
</script>

<style src="./add-entitlement.scss" lang="scss" scoped></style>

<style lang="scss" scoped>
.alloc-filter-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.75rem;
  width: 100%;
  align-items: end;
}

.alloc-fill-box {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.alloc-fill-row {
  display: flex;
  gap: 0.45rem;
  align-items: center;
}

.alloc-fill-input {
  height: 38px;
  width: 110px;
  padding: 0 0.65rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 13px;
  color: #0f172a;
  background: #ffffff;
}

.alloc-fill-btn {
  height: 38px;
  padding: 0 0.85rem;
  border-radius: 8px;
  border: 1px solid #0284c7;
  background: #e0f2fe;
  color: #0369a1;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;

  &:hover {
    background: #bae6fd;
  }
}

.col-days {
  width: 140px;
}

.sheet-days-input {
  width: 96px;
  height: 32px;
  padding: 0 0.55rem;
  border-radius: 7px;
  border: 1px solid #cbd5e1;
  font-size: 13px;
  font-weight: 600;
  color: #0f172a;
  background: #ffffff;

  &:focus {
    outline: none;
    border-color: #0284c7;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.12);
  }
}
</style>
