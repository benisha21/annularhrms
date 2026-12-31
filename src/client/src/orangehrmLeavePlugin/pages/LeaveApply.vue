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
    <employee-leave-overview-card
      v-if="employeeOverview"
      :overview="employeeOverview"
    />
    <leave-conflict
      v-if="showLeaveConflict"
      :workshift-exceeded="isWorkShiftExceeded"
      :data="leaveConflictData"
    ></leave-conflict>
    <div class="orangehrm-card-container">
      <oxd-text tag="h6" class="orangehrm-main-title">
        {{ $t('leave.apply_leave') }}
      </oxd-text>

      <oxd-divider />

      <oxd-text v-if="!isLoading && leaveTypes.length === 0" type="subtitle-2">
        {{ $t('leave.no_leave_types_with_leave_balance') }}
      </oxd-text>

      <oxd-form
        v-else
        ref="formRef"
        :loading="isLoading"
        @submit-valid="onSave"
      >
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="leave.type"
                type="select"
                :rules="rules.type"
                :options="leaveTypes"
                :label="$t('leave.leave_type')"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <leave-balance :leave-data="leave"></leave-balance>
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <div
          v-if="leave.type && allocatedPeriods.length > 0"
          class="apply-quotas-box"
        >
          <span class="apply-quotas-label">Allocated Leave Quotas:</span>
          <div class="apply-quotas-pills">
            <span
              v-for="item in allocatedPeriods"
              :key="item.id"
              class="apply-quota-pill"
              :class="{
                '--depleted': item.remaining <= 0,
              }"
            >
              <span class="apply-quota-period">{{ item.periodLabel }}</span>
              <span class="apply-quota-days">
                {{ item.remaining.toFixed(2) }} /
                {{ item.entitled.toFixed(2) }} days left
              </span>
            </span>
          </div>
        </div>

        <oxd-form-row>
          <oxd-grid :cols="4" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <date-input
                v-model="leave.fromDate"
                :label="$t('general.from_date')"
                :rules="rules.fromDate"
                :years="yearsArray"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <date-input
                v-model="leave.toDate"
                :label="$t('general.to_date')"
                :rules="rules.toDate"
                :years="yearsArray"
                required
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <!-- Single Day|Duration -->
        <oxd-form-row v-if="appliedLeaveDuration == 1">
          <oxd-grid :cols="4" class="orangehrm-full-width-grid">
            <leave-duration-input
              v-model:duration="leave.duration.type"
              v-model:fromTime="leave.duration.fromTime"
              v-model:toTime="leave.duration.toTime"
              :label="$t('general.duration')"
              :work-shift="workShift"
            ></leave-duration-input>
          </oxd-grid>
        </oxd-form-row>
        <!-- Single Day|Duration -->

        <!-- Partial Day|Duration -->
        <oxd-form-row v-if="appliedLeaveDuration > 1">
          <oxd-grid :cols="4" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="leave.partialOptions"
                type="select"
                :label="$t('leave.partial_days')"
                :options="partialOptions"
              />
            </oxd-grid-item>
            <leave-duration-input
              v-if="showDuration"
              v-model:duration="leave.duration.type"
              v-model:fromTime="leave.duration.fromTime"
              v-model:toTime="leave.duration.toTime"
              :partial="true"
              :label="$t('general.duration')"
              :work-shift="workShift"
            ></leave-duration-input>
            <leave-duration-input
              v-if="showStartDay"
              v-model:duration="leave.duration.type"
              v-model:fromTime="leave.duration.fromTime"
              v-model:toTime="leave.duration.toTime"
              :partial="true"
              :label="$t('leave.start_day')"
              :work-shift="workShift"
            ></leave-duration-input>
            <leave-duration-input
              v-if="showEndDay"
              v-model:duration="leave.endDuration.type"
              v-model:fromTime="leave.endDuration.fromTime"
              v-model:toTime="leave.endDuration.toTime"
              :partial="true"
              :label="$t('leave.end_day')"
              :work-shift="workShift"
            ></leave-duration-input>
          </oxd-grid>
        </oxd-form-row>
        <!-- Partial Day|Duration -->

        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="leave.comment"
                type="textarea"
                :label="$t('general.comments')"
                :rules="rules.comment"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <oxd-divider />

        <oxd-form-actions>
          <required-text />
          <submit-button :label="$t('general.apply')" />
        </oxd-form-actions>
      </oxd-form>
    </div>

    <div
      v-if="leaveStatuses && leaveStatuses.length > 0"
      class="apply-history-section"
    >
      <leave-list-table
        :key="`apply-history-${historyRefreshKey}`"
        :leave-statuses="leaveStatuses"
        :my-leave-list="true"
        :toast-no-records="false"
      >
        <template #default="{filters, filterItems, rules: histRules, onReset}">
          <oxd-table-filter filter-title="My Leave Application History">
            <oxd-form @submit-valid="filterItems" @reset="onReset">
              <oxd-form-row>
                <oxd-grid :cols="4" class="orangehrm-full-width-grid">
                  <oxd-grid-item>
                    <date-input
                      v-model="filters.fromDate"
                      :label="$t('general.from_date')"
                      :rules="histRules.fromDate"
                    />
                  </oxd-grid-item>
                  <oxd-grid-item>
                    <date-input
                      v-model="filters.toDate"
                      :label="$t('general.to_date')"
                      :rules="histRules.toDate"
                    />
                  </oxd-grid-item>
                  <oxd-grid-item>
                    <oxd-input-field
                      v-model="filters.statuses"
                      value="Select"
                      type="multiselect"
                      :label="$t('leave.show_leave_with_status')"
                      :options="leaveStatuses"
                      :rules="histRules.statuses"
                      required
                    />
                  </oxd-grid-item>
                  <oxd-grid-item>
                    <leave-type-dropdown
                      v-model="filters.leaveType"
                      :eligible-only="true"
                      :include-allocated="true"
                    />
                  </oxd-grid-item>
                </oxd-grid>
              </oxd-form-row>

              <oxd-divider />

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
          </oxd-table-filter>
        </template>
      </leave-list-table>
    </div>
  </div>
</template>

<script>
import {
  required,
  validDateFormat,
  shouldNotExceedCharLength,
  endDateShouldBeAfterStartDate,
} from '@/core/util/validation/rules';
import {yearRange} from '@ohrm/core/util/helper/year-range';
import {
  diffInDays,
  freshDate,
  formatDate,
  parseDate,
} from '@ohrm/core/util/helper/datefns';
import {APIService} from '@ohrm/core/util/services/api.service';
import LeaveDurationInput from '@/orangehrmLeavePlugin/components/LeaveDurationInput';
import LeaveBalance from '@/orangehrmLeavePlugin/components/LeaveBalance';
import LeaveConflict from '@/orangehrmLeavePlugin/components/LeaveConflict';
import LeaveListTable from '@/orangehrmLeavePlugin/components/LeaveListTable';
import LeaveTypeDropdown from '@/orangehrmLeavePlugin/components/LeaveTypeDropdown';
import EmployeeLeaveOverviewCard from '@/orangehrmLeavePlugin/components/EmployeeLeaveOverviewCard';
import useLeaveValidators from '@/orangehrmLeavePlugin/util/composable/useLeaveValidators';
import useForm from '@ohrm/core/util/composable/useForm';
import useDateFormat from '@/core/util/composable/useDateFormat';

const createLeaveModel = () => {
  const today = formatDate(freshDate(), 'yyyy-MM-dd');
  return {
    type: null,
    fromDate: today,
    toDate: today,
    comment: '',
    partialOptions: null,
    duration: {
      type: null,
      fromTime: null,
      toTime: null,
    },
    endDuration: {
      type: null,
      fromTime: null,
      toTime: null,
    },
  };
};

export default {
  name: 'LeaveApply',

  components: {
    'leave-duration-input': LeaveDurationInput,
    'leave-balance': LeaveBalance,
    'leave-conflict': LeaveConflict,
    'leave-list-table': LeaveListTable,
    'leave-type-dropdown': LeaveTypeDropdown,
    'employee-leave-overview-card': EmployeeLeaveOverviewCard,
  },

  props: {
    workShift: {
      type: Object,
      default: () => ({}),
    },
    employeeOverview: {
      type: Object,
      default: null,
    },
    leaveStatuses: {
      type: Array,
      default: () => [],
    },
  },

  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/leave/leave-requests',
    );
    const {serializeBody, validateOverlapLeaves} = useLeaveValidators(http);
    const {formRef, reset} = useForm();
    const {userDateFormat} = useDateFormat();

    return {
      http,
      reset,
      formRef,
      serializeBody,
      userDateFormat,
      validateOverlapLeaves,
    };
  },

  data() {
    return {
      isLoading: false,
      historyRefreshKey: 0,
      leave: createLeaveModel(),
      rules: {
        type: [required],
        fromDate: [
          required,
          validDateFormat(this.userDateFormat),
          (v) => {
            if (!v) return true;
            const picked = parseDate(v, 'yyyy-MM-dd');
            if (!picked) return true;
            const today = freshDate();
            today.setHours(0, 0, 0, 0);
            const minAllowed = new Date(today);
            minAllowed.setDate(today.getDate() - 2);
            if (picked < minAllowed) {
              return 'Backdated leave can only be applied within 2 days (until day after tomorrow EOD).';
            }
            return true;
          },
        ],
        toDate: [
          required,
          validDateFormat(this.userDateFormat),
          endDateShouldBeAfterStartDate(
            () => this.leave.fromDate,
            this.$t('general.to_date_should_be_after_from_date'),
            {allowSameDate: true},
          ),
        ],
        comment: [shouldNotExceedCharLength(250)],
      },
      partialOptions: [
        {id: 1, label: this.$t('leave.all_days'), key: 'all'},
        {id: 2, label: this.$t('leave.start_day_only'), key: 'start'},
        {id: 3, label: this.$t('leave.end_day_only'), key: 'end'},
        {id: 4, label: this.$t('leave.start_and_end_day'), key: 'start_end'},
      ],
      showLeaveConflict: false,
      isWorkShiftExceeded: false,
      leaveConflictData: null,
      yearsArray: [...yearRange()],
      leaveTypes: [],
      allocatedPeriods: [],
    };
  },

  computed: {
    appliedLeaveDuration() {
      return diffInDays(this.leave.fromDate, this.leave.toDate);
    },
    showDuration() {
      const id = this.leave.partialOptions?.id;
      return id && id === 1;
    },
    showStartDay() {
      const id = this.leave.partialOptions?.id;
      return id && (id === 2 || id === 4);
    },
    showEndDay() {
      const id = this.leave.partialOptions?.id;
      return id && (id === 3 || id === 4);
    },
  },

  watch: {
    appliedLeaveDuration: {
      // From and to dates are defaulted to today, hence duration also should be set initially
      immediate: true,
      handler(duration) {
        if (duration === 1) {
          this.leave.duration.type = {
            id: 1,
            label: 'Full Day',
            key: 'full_day',
          };
        } else {
          this.leave.duration.type = null;
        }
      },
    },
    'leave.fromDate': function (fromDate) {
      if (!fromDate || this.leave.toDate) return;
      this.leave.toDate = fromDate;
    },
    'leave.type': function (newType) {
      if (!newType?.id) {
        this.allocatedPeriods = [];
        return;
      }
      this.loadAllocatedPeriods(newType.id);
    },
  },

  beforeMount() {
    this.isLoading = true;
    this.http
      .request({
        method: 'GET',
        url: '/api/v2/leave/leave-types/eligible',
      })
      .then((response) => {
        const {data} = response.data;
        this.leaveTypes = data.map((item) => {
          return {
            id: item.id,
            label: item.name,
            isLop: Boolean(item.isLop),
            allowWithoutEntitlement: Boolean(item.allowWithoutEntitlement),
          };
        });
      })
      .finally(() => {
        this.isLoading = false;
      });
  },

  methods: {
    formatAllocationPeriod(fromDate, toDate) {
      if (!fromDate || !toDate) return '';
      const f = String(fromDate);
      const t = String(toDate);
      const ym = f.slice(0, 7);
      const monthNames = [
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'May',
        'Jun',
        'Jul',
        'Aug',
        'Sep',
        'Oct',
        'Nov',
        'Dec',
      ];
      if (f.endsWith('-01') && t.slice(0, 7) === ym) {
        const y = Number(f.slice(0, 4));
        const m = Number(f.slice(5, 7));
        const lastDay = String(new Date(y, m, 0).getDate()).padStart(2, '0');
        if (t.endsWith(`-${lastDay}`) && m >= 1 && m <= 12) {
          return `${monthNames[m - 1]} ${y}`;
        }
      }
      return `${f} – ${t}`;
    },
    loadAllocatedPeriods(leaveTypeId) {
      const curYear = new Date().getFullYear();
      this.http
        .request({
          method: 'GET',
          url: '/api/v2/leave/leave-entitlements',
          params: {
            leaveTypeId,
            fromDate: `${curYear}-01-01`,
            toDate: `${curYear + 1}-12-31`,
            limit: 24,
          },
        })
        .then((response) => {
          const rows = response.data?.data || [];
          this.allocatedPeriods = rows.map((row) => {
            const entitled = parseFloat(row.entitlement || 0);
            const used = parseFloat(row.daysUsed || 0);
            return {
              id: row.id,
              periodLabel: this.formatAllocationPeriod(
                row.fromDate,
                row.toDate,
              ),
              entitled,
              remaining: Math.max(0, entitled - used),
            };
          });
        })
        .catch(() => {
          this.allocatedPeriods = [];
        });
    },
    onSave() {
      this.isLoading = true;
      this.showLeaveConflict = false;
      this.leaveConflictData = null;

      this.validateOverlapLeaves(this.leave)
        .then(({isConflict, isOverWorkshift, data}) => {
          if (isConflict) {
            this.leaveConflictData = data;
            this.showLeaveConflict = true;
            this.isWorkShiftExceeded = isOverWorkshift;
            return Promise.reject();
          }
          return this.http.create(this.serializeBody(this.leave));
        })
        .then(() => {
          this.$toast.saveSuccess();
          const savedTypeId = this.leave.type?.id;
          this.leave = createLeaveModel();
          this.reset();
          this.historyRefreshKey += 1;
          if (savedTypeId) {
            this.loadAllocatedPeriods(savedTypeId);
          }
        })
        .catch((err) => {
          if (this.showLeaveConflict) {
            this.$toast.warn({
              title: this.$t('general.warning'),
              message: this.$t('leave.failed_to_submit'),
            });
          } else if (err?.response?.data?.error?.message) {
            this.$toast.warn({
              title: this.$t('general.warning'),
              message: err.response.data.error.message,
            });
          }
        })
        .finally(() => {
          this.isLoading = false;
        });
    },
  },
};
</script>

<style lang="scss" scoped>
.apply-quotas-box {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem 0.75rem;
  padding: 0.65rem 0.9rem;
  margin-bottom: 1rem;
  border-radius: 10px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
}

.apply-quotas-label {
  font-size: 12px;
  font-weight: 600;
  color: #475569;
}

.apply-quotas-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.apply-quota-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.24rem 0.65rem;
  border-radius: 999px;
  background-color: #f0f9ff;
  border: 1px solid #bae6fd;
  font-size: 12px;

  &.--depleted {
    background-color: #f8fafc;
    border-color: #e2e8f0;

    .apply-quota-period,
    .apply-quota-days {
      color: #64748b;
    }
  }
}

.apply-quota-period {
  font-weight: 600;
  color: #0369a1;
}

.apply-quota-days {
  color: #0f172a;
  font-variant-numeric: tabular-nums;
}

.apply-history-section {
  margin-top: 1.25rem;
}

::v-deep(.apply-history-section > .orangehrm-background-container) {
  padding: 0;
}
</style>
