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
  <div class="orangehrm-background-container punch-page">
    <div class="punch-view-tabs" role="tablist">
      <button
        v-for="tab in viewTabs"
        :key="tab.id"
        type="button"
        role="tab"
        class="punch-view-tab"
        :class="{'--active': activeView === tab.id}"
        :aria-selected="activeView === tab.id"
        @click="setView(tab.id)"
      >
        {{ tab.label }}
      </button>
    </div>

    <div v-if="activeView === 'records'">
      <employee-punch-records embedded @view="onViewEmployeeRecords" />
    </div>

    <div v-else-if="activeView === 'summary'" class="punch-summary-view">
      <hours-summary-report :subunits="subunits" />
    </div>

    <oxd-table-filter
      v-if="activeView === 'daily'"
      filter-title="Daily Punch Report"
    >
      <oxd-form
        ref="formRef"
        :loading="isLoading"
        @submit-valid="fetchReport"
        @reset="onClickReset"
      >
        <oxd-form-row>
          <oxd-grid
            :cols="4"
            class="orangehrm-full-width-grid punch-filter-grid"
          >
            <oxd-grid-item>
              <date-input
                v-model="filters.fromDate"
                label="From Date"
                :rules="rules.fromDate"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <date-input
                v-model="filters.toDate"
                label="To Date"
                :rules="rules.toDate"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <employee-autocomplete
                v-model="filters.employee"
                :rules="rules.employee"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.status"
                type="select"
                label="Punch Status"
                :options="statusOptions"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <oxd-divider />

        <oxd-form-actions>
          <oxd-button
            display-type="ghost"
            label="Today"
            @click="onClickToday"
          />
          <oxd-button
            class="orangehrm-left-space"
            display-type="ghost"
            label="Reset"
            type="reset"
          />
          <oxd-button
            class="orangehrm-left-space"
            display-type="secondary"
            label="Search"
            type="submit"
          />
        </oxd-form-actions>
      </oxd-form>
    </oxd-table-filter>

    <div
      v-if="activeView === 'daily'"
      class="orangehrm-paper-container punch-report-card"
    >
      <div class="punch-toolbar">
        <div class="punch-toolbar-left">
          <oxd-button
            display-type="secondary"
            icon-name="download"
            label="Export CSV"
            :disabled="rows.length === 0"
            @click="exportCsv"
          />
          <oxd-text tag="span" class="punch-count-text">
            ({{ displayRows.length }})
            {{ displayRows.length === 1 ? 'Record' : 'Records' }} Found
          </oxd-text>
        </div>
      </div>

      <div class="punch-kpi-strip">
        <div class="punch-kpi">
          <p class="punch-kpi-lbl">Total Records</p>
          <p class="punch-kpi-val">{{ summary.totalRows }}</p>
        </div>
        <div class="punch-kpi --in">
          <p class="punch-kpi-lbl">Punched In (Live)</p>
          <p class="punch-kpi-val">{{ summary.punchedInCount }}</p>
        </div>
        <div class="punch-kpi --out">
          <p class="punch-kpi-lbl">Punched Out</p>
          <p class="punch-kpi-val">{{ summary.punchedOutCount }}</p>
        </div>
        <div class="punch-kpi --missed">
          <p class="punch-kpi-lbl">Not Punched</p>
          <p class="punch-kpi-val">{{ summary.notPunchedCount }}</p>
        </div>
        <div class="punch-kpi --hours">
          <p class="punch-kpi-lbl">Total Worked Hours</p>
          <p class="punch-kpi-val">{{ formatHm(totalWorkedWithLive) }}</p>
        </div>
      </div>

      <div class="punch-scroll-hint">
        Scroll horizontally to view all columns &rarr;
      </div>

      <div class="punch-table-wrap">
        <div class="punch-table-header">
          <div>Date</div>
          <div>Employee</div>
          <div>Day Type</div>
          <div>Punch In</div>
          <div>Punch Out</div>
          <div>Worked Hours</div>
          <div>Status</div>
          <div>Notes</div>
        </div>

        <div v-if="isLoading" class="punch-table-empty">
          <oxd-loading-spinner />
        </div>

        <div v-else-if="displayRows.length === 0" class="punch-table-empty">
          <oxd-text tag="p">No Records Found</oxd-text>
        </div>

        <div v-else class="punch-table-body">
          <div
            v-for="row in displayRows"
            :key="`${row.date}-${row.empNumber}`"
            class="punch-table-row"
          >
            <div class="punch-col-cell" data-label="Date">
              <p class="punch-cell-main">{{ row.date }}</p>
              <p class="punch-cell-sub">{{ row.dayName }}</p>
            </div>
            <div class="punch-col-cell" data-label="Employee">
              <p class="punch-cell-main">{{ row.employeeName }}</p>
              <p class="punch-cell-sub">
                ID: {{ row.employeeId || row.empNumber }}
              </p>
            </div>
            <div class="punch-col-cell" data-label="Day Type">
              <span class="punch-day-text">{{ row.dayContext }}</span>
            </div>
            <div class="punch-col-cell punch-time-cell" data-label="Punch In">
              {{ row.punchInTime }}
            </div>
            <div class="punch-col-cell punch-time-cell" data-label="Punch Out">
              {{ row.punchOutTime }}
            </div>
            <div class="punch-col-cell" data-label="Worked Hours">
              <span class="punch-hours-val" :class="{'--live': row.isLive}">
                {{ row.workedLabel }}
              </span>
            </div>
            <div class="punch-col-cell" data-label="Status">
              <span
                class="punch-status-badge"
                :class="statusClass(row.punchStatus, row.dayContext)"
              >
                {{ row.statusLabel }}
              </span>
            </div>
            <div
              class="punch-col-cell punch-note-cell"
              data-label="Notes"
              :title="row.note"
            >
              {{ row.note }}
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import {computed, nextTick, onBeforeUnmount, onMounted, ref} from 'vue';
import {OxdSpinner} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import useForm from '@/core/util/composable/useForm';
import EmployeeAutocomplete from '@/core/components/inputs/EmployeeAutocomplete.vue';
import ViewEmployeeAttendanceSummary from '@/orangehrmAttendancePlugin/pages/ViewEmployeeAttendanceSummary.vue';
import AttendanceSummaryReport from '@/orangehrmAttendancePlugin/pages/AttendanceSummaryReport.vue';
import {
  endDateShouldBeAfterStartDate,
  required,
  validDateFormat,
  validSelection,
} from '@ohrm/core/util/validation/rules';

const viewTabs = [
  {id: 'daily', label: 'Daily Punch Report'},
  {id: 'records', label: 'Employee Punch Records'},
  {id: 'summary', label: 'Hours Summary Report'},
];

const getInitialView = () => {
  const view = new URLSearchParams(window.location.search).get('view');
  return viewTabs.some((tab) => tab.id === view) ? view : 'daily';
};

const statusOptions = [
  {id: 'ALL', label: 'All'},
  {id: 'PUNCHED_IN', label: 'Punched In'},
  {id: 'PUNCHED_OUT', label: 'Punched Out'},
  {id: 'ON_LEAVE', label: 'On Approved Leave'},
  {id: 'NOT_PUNCHED', label: 'Not Punched'},
];

const getTodayYmd = () => {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
};

export default {
  name: 'DailyPunchReport',
  components: {
    'oxd-loading-spinner': OxdSpinner,
    'employee-autocomplete': EmployeeAutocomplete,
    'employee-punch-records': ViewEmployeeAttendanceSummary,
    'hours-summary-report': AttendanceSummaryReport,
  },
  props: {
    subunits: {
      type: Array,
      default: () => [],
    },
  },
  setup() {
    const {formRef} = useForm();
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/attendance/daily-punch-report',
    );
    const today = getTodayYmd();
    const activeView = ref(getInitialView());
    const isLoading = ref(false);
    const rows = ref([]);
    const tickOffset = ref(0);
    const summary = ref({
      fromDate: today,
      toDate: today,
      totalRows: 0,
      punchedInCount: 0,
      punchedOutCount: 0,
      onLeaveCount: 0,
      notPunchedCount: 0,
      totalWorkedSeconds: 0,
    });

    const filters = ref({
      fromDate: today,
      toDate: today,
      employee: null,
      status: statusOptions[0],
    });

    const rules = {
      employee: [validSelection],
      fromDate: [required, validDateFormat('yyyy-MM-dd')],
      toDate: [
        required,
        validDateFormat('yyyy-MM-dd'),
        endDateShouldBeAfterStartDate(
          () => filters.value.fromDate,
          'To Date should be after or equal to From Date',
          {allowSameDate: true},
        ),
      ],
    };

    const formatHms = (totalSecs) => {
      const s = Math.max(0, Math.floor(totalSecs));
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      const sec = s % 60;
      return `${String(h).padStart(2, '0')}:${String(m).padStart(
        2,
        '0',
      )}:${String(sec).padStart(2, '0')}`;
    };

    const formatHm = (totalSecs) => {
      const s = Math.max(0, Math.floor(totalSecs));
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      return `${h}h ${m}m`;
    };

    const displayRows = computed(() =>
      rows.value.map((r) => {
        const secs = r.isLive
          ? r.workedSeconds + tickOffset.value
          : r.workedSeconds;
        return {
          ...r,
          workedLabel: r.isLive
            ? formatHms(secs)
            : secs > 0
            ? formatHm(secs)
            : '0h 0m',
        };
      }),
    );

    const totalWorkedWithLive = computed(() => {
      const liveCount = rows.value.filter((r) => r.isLive).length;
      return (
        (summary.value.totalWorkedSeconds || 0) + liveCount * tickOffset.value
      );
    });

    const statusClass = (punchStatus, dayContext) => {
      if (punchStatus === 'PUNCHED_IN') return '--in';
      if (punchStatus === 'PUNCHED_OUT') return '--out';
      if (punchStatus === 'ON_LEAVE') return '--leave';
      if (dayContext && dayContext !== 'Working Day') return '--muted';
      return '--missed';
    };

    const fetchReport = () => {
      isLoading.value = true;
      const tzOffset = -(new Date().getTimezoneOffset() / 60);
      http
        .getAll({
          fromDate: filters.value.fromDate,
          toDate: filters.value.toDate,
          empNumber: filters.value.employee?.id || undefined,
          status: filters.value.status?.id || 'ALL',
          timezoneOffset: tzOffset,
        })
        .then(({data}) => {
          rows.value = data.data || [];
          tickOffset.value = 0;
          if (data.meta?.summary) {
            summary.value = data.meta.summary;
          }
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const onClickToday = async () => {
      const t = getTodayYmd();
      filters.value.fromDate = t;
      filters.value.toDate = t;
      await nextTick();
      formRef.value?.validate();
      fetchReport();
    };

    const onClickReset = async () => {
      const t = getTodayYmd();
      await nextTick();
      filters.value = {
        fromDate: t,
        toDate: t,
        employee: null,
        status: statusOptions[0],
      };
      await nextTick();
      if (formRef.value) {
        formRef.value.errorbag = [];
      }
      fetchReport();
    };

    const setView = (view) => {
      activeView.value = view;
      const url = new URL(window.location.href);
      if (view === 'daily') {
        url.searchParams.delete('view');
      } else {
        url.searchParams.set('view', view);
      }
      window.history.replaceState({}, '', url.toString());
    };

    const onViewEmployeeRecords = ({employee, date}) => {
      filters.value = {
        fromDate: date,
        toDate: date,
        employee,
        status: statusOptions[0],
      };
      setView('daily');
      fetchReport();
    };

    const escapeCsv = (val) => {
      const str = String(val ?? '');
      if (str.includes(',') || str.includes('"') || str.includes('\n')) {
        return `"${str.replace(/"/g, '""')}"`;
      }
      return str;
    };

    const exportCsv = () => {
      const cols = [
        'Date',
        'Day',
        'Day Type',
        'Employee ID',
        'Employee Name',
        'Job Title',
        'Sub Unit',
        'Punch In',
        'Punch Out',
        'Worked Hours',
        'Status',
        'Note',
      ];
      const csvRows = [cols.join(',')];
      for (const r of displayRows.value) {
        csvRows.push(
          [
            r.date,
            r.dayName,
            r.dayContext,
            r.employeeId,
            r.employeeName,
            r.jobTitle,
            r.subUnit,
            r.punchInTime,
            r.punchOutTime,
            r.workedLabel,
            r.statusLabel,
            r.note,
          ]
            .map(escapeCsv)
            .join(','),
        );
      }
      const blob = new Blob([csvRows.join('\n')], {
        type: 'text/csv;charset=utf-8;',
      });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `daily-punch-report-${filters.value.fromDate}-to-${filters.value.toDate}.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    };

    let tickTimer = null;

    onMounted(() => {
      fetchReport();
      tickTimer = setInterval(() => {
        tickOffset.value += 1;
      }, 1000);
    });

    onBeforeUnmount(() => {
      if (tickTimer) clearInterval(tickTimer);
    });

    return {
      formRef,
      isLoading,
      rows,
      displayRows,
      summary,
      totalWorkedWithLive,
      filters,
      rules,
      statusOptions,
      formatHm,
      statusClass,
      fetchReport,
      onClickToday,
      onClickReset,
      viewTabs,
      activeView,
      setView,
      onViewEmployeeRecords,
      exportCsv,
    };
  },
};
</script>

<style lang="scss" scoped>
.punch-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.punch-report-card {
  padding: 1.25rem 1.5rem 1.5rem;
}

.punch-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-bottom: 1rem;
  padding: 0;
}

.punch-toolbar-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.punch-count-text {
  font-size: 0.85rem;
  font-weight: 600;
  color: #64748b;
}

.punch-view-tabs {
  display: inline-flex;
  margin-bottom: 1rem;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.35rem;
  padding: 0.25rem;
  background-color: #f1f5f9;
  border-radius: 999px;
}

.punch-view-tab {
  border: 0;
  background-color: transparent;
  font-family: inherit;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  padding: 0.42rem 0.9rem;
  border-radius: 999px;
  font-size: 0.78rem;
  font-weight: 700;
  color: #475569;
  text-decoration: none;
  transition: background-color 0.15s ease, color 0.15s ease;

  &:hover {
    color: #0f172a;
    background-color: #e2e8f0;
  }

  &.--active {
    background-color: var(--oxd-secondary-four-color, #2b80cc);
    color: #ffffff;
    cursor: default;
  }
}

@media (max-width: 1180px) {
  ::v-deep(.punch-filter-grid) {
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
  }
}

@media (max-width: 600px) {
  ::v-deep(.punch-filter-grid) {
    grid-template-columns: 1fr !important;
  }
}

.punch-kpi-strip {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 0.75rem;
  margin-bottom: 1rem;
}

.punch-kpi {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  align-items: center;
  padding: 0.65rem 0.75rem;
  border-radius: 0.6rem;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  text-align: center;

  &.--in {
    background-color: #dcfce7;
    border-color: #bbf7d0;
  }
  &.--out {
    background-color: #e0f2fe;
    border-color: #bae6fd;
  }
  &.--missed {
    background-color: #fee2e2;
    border-color: #fecaca;
  }
  &.--hours {
    background-color: #f0f9ff;
    border-color: #bae6fd;
  }
}

.punch-kpi-lbl {
  margin: 0;
  font-size: 0.72rem;
  font-weight: 600;
  color: #475569;
  white-space: nowrap;
}

.punch-kpi-val {
  margin: 0.2rem 0 0 0;
  font-size: 1.1rem;
  font-weight: 800;
  color: #0f172a;
}

.punch-scroll-hint {
  display: none;
  font-size: 0.74rem;
  font-weight: 600;
  color: #64748b;
  text-align: right;
  margin-bottom: 0.35rem;
}

@media (min-width: 769px) and (max-width: 1180px) {
  .punch-scroll-hint {
    display: block;
  }
}

.punch-table-wrap {
  width: 100%;
  overflow-x: auto;
  scrollbar-width: thin;
  &::-webkit-scrollbar {
    height: 7px;
  }
  &::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 999px;
  }
}

.punch-table-header,
.punch-table-row {
  display: grid;
  grid-template-columns: 105px minmax(165px, 1.5fr) 105px 88px 92px 98px 120px minmax(
      140px,
      1.2fr
    );
  align-items: center;
  gap: 0.85rem;
  min-width: 880px;
}

.punch-table-header {
  padding: 0.65rem 1rem;
  background-color: #e8eaef;
  border-radius: 0.65rem;
  font-size: 0.75rem;
  font-weight: 700;
  color: #64728c;
  margin-bottom: 0.5rem;
}

.punch-table-body {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}

.punch-table-row {
  padding: 0.75rem 1rem;
  background-color: #ffffff;
  border: 1px solid #eef0f4;
  border-radius: 0.65rem;
  font-size: 0.82rem;
  color: #334155;

  &:hover {
    background-color: #f8fafc;
  }
}

.punch-cell-main {
  margin: 0;
  font-weight: 600;
  color: #1e293b;
}

.punch-cell-sub {
  margin: 0.1rem 0 0 0;
  font-size: 0.72rem;
  color: #64748b;
}

.punch-day-text {
  font-size: 0.78rem;
  color: #475569;
  white-space: nowrap;
}

.punch-time-cell {
  font-size: 0.8rem;
  color: #334155;
  white-space: nowrap;
}

.punch-hours-val {
  font-size: 0.8rem;
  font-weight: 700;
  color: #334155;

  &.--live {
    font-family: monospace;
    color: #15803d;
    background-color: #dcfce7;
    padding: 0.18rem 0.45rem;
    border-radius: 0.35rem;
  }
}

.punch-status-badge {
  display: inline-block;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  white-space: nowrap;

  &.--in {
    background-color: #dcfce7;
    color: #15803d;
  }
  &.--out {
    background-color: #e0f2fe;
    color: #0369a1;
  }
  &.--leave {
    background-color: #ede9fe;
    color: #6d28d9;
  }
  &.--missed {
    background-color: #fee2e2;
    color: #b91c1c;
  }
  &.--muted {
    background-color: #f1f5f9;
    color: #475569;
  }
}

.punch-note-cell {
  font-size: 0.78rem;
  color: #64748b;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.punch-table-empty {
  padding: 2rem;
  text-align: center;
  color: #64748b;
}

@media (max-width: 900px) {
  .punch-kpi-strip {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .punch-kpi.--hours {
    grid-column: 1 / -1;
  }
}

@media (max-width: 768px) {
  .punch-report-card {
    padding: 1rem;
  }
  .punch-table-wrap {
    overflow-x: visible;
  }
  .punch-table-header {
    display: none;
  }
  .punch-table-row {
    min-width: 0;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem 0.75rem;
    padding: 0.85rem;
    align-items: start;
  }
  .punch-col-cell::before {
    content: attr(data-label);
    display: block;
    font-size: 0.68rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #64728c;
    margin-bottom: 0.15rem;
  }
  .punch-note-cell {
    grid-column: 1 / -1;
    white-space: normal;
  }
}

.punch-summary-view ::v-deep(.orangehrm-background-container) {
  padding: 0;
}
</style>
