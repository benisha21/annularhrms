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
    <div class="orangehrm-card-container">
      <oxd-text class="orangehrm-main-title">
        {{ $t('leave.add_leave_entitlement') }}
      </oxd-text>

      <oxd-divider />

      <oxd-form :loading="isLoading" @submit-valid="onSave">
        <oxd-form-row>
          <oxd-grid :cols="3" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-group
                :label="$t('leave.add_to')"
                :classes="{wrapper: '--grouped-field'}"
              >
                <oxd-input-field
                  v-model="leaveEntitlement.bulkAssign"
                  type="radio"
                  :option-label="$t('leave.individual_employee')"
                  value="0"
                />
                <oxd-input-field
                  v-model="leaveEntitlement.bulkAssign"
                  type="radio"
                  :option-label="$t('leave.multiple_employees')"
                  value="1"
                />
              </oxd-input-group>
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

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

        <oxd-form-row v-else>
          <oxd-grid :cols="3" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="leaveEntitlement.location"
                type="select"
                :label="$t('general.location')"
                :options="locations"
              />
            </oxd-grid-item>
            <oxd-grid-item class="orangehrm-leave-entitled">
              <oxd-text class="orangehrm-leave-entitled-text" type="subtitle-2">
                Selected {{ selectedEmpNumbers.length }} of
                {{ filteredByLocationEmployees.length }} employee(s)
              </oxd-text>
            </oxd-grid-item>
          </oxd-grid>

          <div class="bulk-emp-picker">
            <div class="bulk-emp-picker-header">
              <label class="bulk-emp-select-all">
                <input
                  type="checkbox"
                  :checked="isAllFilteredSelected"
                  @change="toggleSelectAll"
                />
                <span>
                  Select All ({{ selectedVisibleCount }} /
                  {{ visibleBulkEmployees.length }})
                </span>
              </label>
              <input
                v-model="employeeSearch"
                type="text"
                class="bulk-emp-search"
                placeholder="Filter by employee name or ID..."
              />
            </div>

            <div
              v-if="visibleBulkEmployees.length > 0"
              class="bulk-emp-picker-list"
            >
              <label
                v-for="emp in visibleBulkEmployees"
                :key="emp.empNumber"
                class="bulk-emp-row"
                :class="{
                  '--selected': selectedEmpNumbers.includes(emp.empNumber),
                }"
              >
                <input
                  v-model="selectedEmpNumbers"
                  type="checkbox"
                  :value="emp.empNumber"
                />
                <div class="bulk-emp-info">
                  <span class="bulk-emp-name">{{ emp.name }}</span>
                  <div
                    v-if="emp.employeeId || emp.locationName"
                    class="bulk-emp-meta"
                  >
                    <span v-if="emp.employeeId" class="bulk-emp-id">
                      ID: {{ emp.employeeId }}
                    </span>
                    <span v-if="emp.locationName" class="bulk-emp-loc">
                      {{ emp.locationName }}
                    </span>
                  </div>
                </div>
              </label>
            </div>
            <p v-else class="bulk-emp-empty">No matching employees found.</p>
          </div>
        </oxd-form-row>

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
            <oxd-grid-item>
              <leave-period-dropdown
                v-model="leaveEntitlement.leavePeriod"
                :rules="rules.leavePeriod"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="leaveEntitlement.entitlement"
                :rules="rules.entitlement"
                :label="$t('leave.entitlement')"
                required
              />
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
import {navigate} from '@ohrm/core/util/helper/navigation';
import {APIService} from '@ohrm/core/util/services/api.service';
import {required, max} from '@/core/util/validation/rules';
import LeaveTypeDropdown from '@/orangehrmLeavePlugin/components/LeaveTypeDropdown';
import LeavePeriodDropdown from '@/orangehrmLeavePlugin/components/LeavePeriodDropdown';
import EntitlementUpdateModal from '@/orangehrmLeavePlugin/components/EntitlementUpdateModal';
import EntitlementBulkUpdateModal from '@/orangehrmLeavePlugin/components/EntitlementBulkUpdateModal';
import EntitlementNoMatchModal from '@/orangehrmLeavePlugin/components/EntitlementNoMatchModal';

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
    return {
      isLoading: false,
      leaveEntitlement: {...leaveEntitlementModel},
      leavePeriodDefined: false,
      employeeSearch: '',
      selectedEmpNumbers: [],
      rules: {
        employee: [required],
        leaveType: [required],
        leavePeriod: [required],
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
    filteredByLocationEmployees() {
      const locId = this.leaveEntitlement.location?.id;
      if (!locId) return this.employees;
      return this.employees.filter(
        (emp) =>
          Array.isArray(emp.locationIds) && emp.locationIds.includes(locId),
      );
    },
    visibleBulkEmployees() {
      const q = this.employeeSearch.trim().toLowerCase();
      if (!q) return this.filteredByLocationEmployees;
      return this.filteredByLocationEmployees.filter(
        (emp) =>
          (emp.name || '').toLowerCase().includes(q) ||
          (emp.employeeId || '').toLowerCase().includes(q),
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
    if (this.leavePeriod) {
      this.leaveEntitlement.leavePeriod = this.leavePeriod;
    }
  },

  methods: {
    syncSelectedEmployees() {
      this.selectedEmpNumbers = this.filteredByLocationEmployees.map(
        (emp) => emp.empNumber,
      );
      this.empMatchCount = this.selectedEmpNumbers.length;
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
        if (this.selectedEmpNumbers.length === 0) {
          this.isLoading = false;
          return this.$refs.noMatchModal.showDialog();
        }
        this.leaveEntitlement.empNumbers = [...this.selectedEmpNumbers];
        confirmation = await this.$refs.bulkUpdateModal.showDialog();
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
            params = {
              empNumber: data.employee.empNumber,
              leaveTypeId: data.leaveType.id,
              startDate: data.fromDate,
              endDate: data.toDate,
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
