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
      <div class="doc-detail-header">
        <div>
          <oxd-text tag="h6" class="orangehrm-main-title">
            {{ doc.title || 'Document Approvals' }}
          </oxd-text>
          <oxd-text tag="p" class="doc-subtitle">
            Category: <b>{{ doc.category || 'General' }}</b> &bull; File:
            <b>{{ doc.fileName }}</b> &bull; Status:
            <b>{{ doc.isActive ? 'Visible to Employees' : 'Hidden' }}</b>
          </oxd-text>
          <oxd-text v-if="doc.description" tag="p" class="doc-desc">
            {{ doc.description }}
          </oxd-text>
        </div>
        <div class="doc-header-actions">
          <oxd-button display-type="ghost" label="Back" @click="goBack" />
          <oxd-button
            display-type="secondary"
            icon-name="download"
            label="View / Download PDF"
            @click="openPdf"
          />
        </div>
      </div>

      <oxd-divider />

      <oxd-grid :cols="4" class="orangehrm-full-width-grid">
        <oxd-grid-item>
          <div class="doc-stat-box">
            <oxd-text tag="p" class="doc-stat-label">Total Employees</oxd-text>
            <oxd-text tag="h5" class="doc-stat-value">
              {{ summary.totalEmployees }}
            </oxd-text>
          </div>
        </oxd-grid-item>
        <oxd-grid-item>
          <div class="doc-stat-box --approved">
            <oxd-text tag="p" class="doc-stat-label">Approved</oxd-text>
            <oxd-text tag="h5" class="doc-stat-value">
              {{ summary.approvedCount }}
            </oxd-text>
          </div>
        </oxd-grid-item>
        <oxd-grid-item>
          <div class="doc-stat-box --rejected">
            <oxd-text tag="p" class="doc-stat-label">Rejected</oxd-text>
            <oxd-text tag="h5" class="doc-stat-value">
              {{ summary.rejectedCount }}
            </oxd-text>
          </div>
        </oxd-grid-item>
        <oxd-grid-item>
          <div class="doc-stat-box --pending">
            <oxd-text tag="p" class="doc-stat-label">Pending Approval</oxd-text>
            <oxd-text tag="h5" class="doc-stat-value">
              {{ summary.pendingCount }}
            </oxd-text>
          </div>
        </oxd-grid-item>
      </oxd-grid>
    </div>

    <br />

    <oxd-table-filter filter-title="Employee Approval List">
      <oxd-form @submit-valid="fetchApprovals">
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.search"
                label="Employee Name / ID"
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.status"
                type="select"
                label="Approval Status"
                :options="statusOptions"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>
        <oxd-divider />
        <oxd-form-actions>
          <oxd-button
            display-type="ghost"
            label="Reset"
            @click="onClickReset"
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

    <br />

    <div class="orangehrm-paper-container">
      <table-header :total="items.length" :loading="isLoading" :selected="0" />
      <div class="orangehrm-container doc-approvals-table-wrap">
        <oxd-card-table
          :items="items"
          :headers="headers"
          :selectable="false"
          :clickable="false"
          :loading="isLoading"
          row-decorator="oxd-table-decorator-card"
        />
      </div>
    </div>
  </div>
</template>

<script>
import {h, onMounted, ref} from 'vue';
import {APIService} from '@/core/util/services/api.service';
import {navigate} from '@ohrm/core/util/helper/navigation';

const statusOptions = [
  {id: 'APPROVED', label: 'Approved'},
  {id: 'REJECTED', label: 'Rejected'},
  {id: 'PENDING', label: 'Pending'},
];

export default {
  name: 'DocumentApprovals',
  props: {
    documentId: {
      type: Number,
      required: true,
    },
  },
  setup(props) {
    const docHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/documents/documents',
    );
    const approvalsHttp = new APIService(
      window.appGlobal.baseUrl,
      `/api/v2/documents/documents/${props.documentId}/approvals`,
    );

    const isLoading = ref(false);
    const doc = ref({});
    const items = ref([]);
    const summary = ref({
      totalEmployees: 0,
      approvedCount: 0,
      rejectedCount: 0,
      pendingCount: 0,
    });
    const filters = ref({
      search: '',
      status: null,
    });

    const fetchDoc = () => {
      docHttp.get(props.documentId).then(({data}) => {
        doc.value = data.data || {};
      });
    };

    const fetchApprovals = () => {
      isLoading.value = true;
      approvalsHttp
        .getAll({
          search: filters.value.search || undefined,
          status: filters.value.status ? filters.value.status.id : undefined,
        })
        .then(({data}) => {
          const rows = data.data || [];
          items.value = rows.map((row) => ({
            ...row,
            statusLabel:
              row.status === 'APPROVED'
                ? 'Approved'
                : row.status === 'REJECTED'
                ? 'Rejected'
                : 'Pending Approval',
            approvedAtLabel: row.approvedAt || '-',
            commentLabel: row.comment || '-',
          }));
          if (data.meta) {
            summary.value = {
              totalEmployees: data.meta.totalEmployees ?? 0,
              approvedCount: data.meta.approvedCount ?? 0,
              rejectedCount: data.meta.rejectedCount ?? 0,
              pendingCount: data.meta.pendingCount ?? 0,
            };
          }
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const onClickReset = () => {
      filters.value = {search: '', status: null};
      fetchApprovals();
    };

    const goBack = () => {
      navigate('/documents/viewDocuments');
    };

    const openPdf = () => {
      window.open(
        `${window.appGlobal.baseUrl}/documents/download/${props.documentId}`,
        '_blank',
      );
    };

    onMounted(() => {
      fetchDoc();
      fetchApprovals();
    });

    return {
      isLoading,
      doc,
      items,
      summary,
      filters,
      statusOptions,
      fetchApprovals,
      onClickReset,
      goBack,
      openPdf,
    };
  },
  data() {
    return {
      headers: [
        {name: 'employeeId', title: 'Employee Id', style: {flex: 0.7}},
        {
          name: 'employeeName',
          slot: 'title',
          title: 'Employee Name',
          style: {flex: 1.3},
        },
        {name: 'jobTitle', title: 'Job Title', style: {flex: 1}},
        {
          name: 'statusLabel',
          title: 'Response Status',
          style: {flex: 0.9},
          cellRenderer: (...[, , , row]) => ({
            component: {
              props: {item: String},
              render() {
                const statusClass =
                  row?.status === 'APPROVED'
                    ? '--approved'
                    : row?.status === 'REJECTED'
                    ? '--rejected'
                    : '--pending';
                return h(
                  'span',
                  {class: ['doc-approval-pill', statusClass]},
                  this.item,
                );
              },
            },
          }),
        },
        {name: 'approvedAtLabel', title: 'Responded At', style: {flex: 1}},
        {name: 'commentLabel', title: 'Employee Comment', style: {flex: 1.2}},
      ],
    };
  },
};
</script>

<style lang="scss" scoped>
.doc-detail-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 1rem;
}
.doc-subtitle {
  font-size: 0.85rem;
  color: #64728c;
  margin-top: 0.25rem;
}
.doc-desc {
  font-size: 0.85rem;
  color: #64728c;
  margin-top: 0.35rem;
}
.doc-header-actions {
  display: flex;
  gap: 0.5rem;
}
.doc-stat-box {
  padding: 0.85rem 1rem;
  border-radius: 0.65rem;
  border: 1px solid #e8eaef;
  background-color: #f8fafc;

  &.--approved {
    background-color: #ecfdf5;
    border-color: #a7f3d0;
  }
  &.--rejected {
    background-color: #fef2f2;
    border-color: #fecaca;
  }
  &.--pending {
    background-color: #fffbeb;
    border-color: #fde68a;
  }
}
.doc-stat-label {
  font-size: 0.78rem;
  color: #64728c;
}
.doc-stat-value {
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e293b;
  margin-top: 0.2rem;
}
.doc-approvals-table-wrap {
  ::v-deep(.doc-approval-pill) {
    display: inline-block;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.18rem 0.55rem;
    border-radius: 999px;
    white-space: nowrap;
    &.--approved {
      background-color: #dcfce7;
      color: #15803d;
    }
    &.--rejected {
      background-color: #fee2e2;
      color: #b91c1c;
    }
    &.--pending {
      background-color: #fef3c7;
      color: #b45309;
    }
  }
}
</style>
