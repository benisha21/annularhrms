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
  <div v-if="activeRequest" class="pur-card" :class="`--${statusTone}`">
    <div class="pur-head">
      <div class="pur-head-left">
        <span class="pur-badge" :class="`--${statusTone}`">
          {{ statusText }}
        </span>
        <span class="pur-meta">
          {{ activeRequest.sectionLabel }} &bull; Submitted
          {{ formatTimestamp(activeRequest.createdAt) }}
        </span>
      </div>
    </div>

    <p v-if="activeRequest.status === 'PENDING'" class="pur-note">
      {{
        canApproveRequests
          ? 'This employee submitted profile changes awaiting your Admin review.'
          : 'Waiting for Admin approval. Your live profile will update automatically once approved.'
      }}
    </p>
    <p v-else-if="activeRequest.status === 'REJECTED'" class="pur-note">
      Admin rejected this update request
      <span v-if="activeRequest.reviewComment">
        : "{{ activeRequest.reviewComment }}"
      </span>
      <span v-else>.</span>
    </p>

    <div
      v-if="activeRequest.changes && activeRequest.changes.length > 0"
      class="pur-table-wrap"
    >
      <table class="pur-table">
        <thead>
          <tr>
            <th>Field</th>
            <th>Current Value</th>
            <th>Requested Value</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ch in activeRequest.changes" :key="ch.field">
            <td class="pur-field">{{ ch.label }}</td>
            <td class="pur-old">{{ ch.oldValue }}</td>
            <td class="pur-new">{{ ch.newValue }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p v-else class="pur-note">No changed fields recorded in this request.</p>

    <div
      v-if="canApproveRequests && activeRequest.status === 'PENDING'"
      class="pur-actions"
    >
      <input
        v-model.trim="reviewComment"
        type="text"
        class="pur-comment-input"
        placeholder="Optional Admin note / reason..."
        maxlength="500"
      />
      <div class="pur-btns">
        <button
          type="button"
          class="pur-btn --reject"
          :disabled="isSubmitting"
          @click="submitReview('REJECT')"
        >
          Reject
        </button>
        <button
          type="button"
          class="pur-btn --approve"
          :disabled="isSubmitting"
          @click="submitReview('APPROVE')"
        >
          {{ isSubmitting ? 'Applying...' : 'Approve & Apply' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script>
import {APIService} from '@ohrm/core/util/services/api.service';

export default {
  name: 'ProfileUpdateRequestBanner',
  props: {
    empNumber: {
      type: [String, Number],
      required: true,
    },
    section: {
      type: String,
      required: true,
    },
    requiresApproval: {
      type: Boolean,
      default: false,
    },
    canApproveRequests: {
      type: Boolean,
      default: false,
    },
  },
  emits: ['reviewed'],
  data() {
    return {
      http: new APIService(
        window.appGlobal.baseUrl,
        '/api/v2/pim/profile-update-requests',
      ),
      activeRequest: null,
      reviewComment: '',
      isSubmitting: false,
    };
  },
  computed: {
    statusTone() {
      const s = this.activeRequest?.status;
      if (s === 'PENDING') return 'pending';
      if (s === 'REJECTED') return 'rejected';
      return 'approved';
    },
    statusText() {
      const s = this.activeRequest?.status;
      if (s === 'PENDING') return 'Pending Admin Approval';
      if (s === 'REJECTED') return 'Update Rejected';
      return 'Approved';
    },
  },
  mounted() {
    this.refresh();
  },
  methods: {
    refresh() {
      if (!this.empNumber) return Promise.resolve();
      return this.http
        .request({
          method: 'GET',
          params: {
            empNumber: this.empNumber,
            section: this.section,
            status: 'ALL',
          },
        })
        .then((res) => {
          const items = res.data?.data || [];
          const pending = items.find((r) => r.status === 'PENDING');
          if (pending) {
            this.activeRequest = pending;
            return;
          }
          const latestRejected = items.find((r) => r.status === 'REJECTED');
          this.activeRequest =
            this.requiresApproval && latestRejected ? latestRejected : null;
        })
        .catch(() => {
          this.activeRequest = null;
        });
    },
    formatTimestamp(ts) {
      if (!ts) return '';
      return String(ts).slice(0, 16);
    },
    submitReview(action) {
      if (!this.activeRequest || this.isSubmitting) return;
      this.isSubmitting = true;
      this.http
        .request({
          method: 'PUT',
          url: `/api/v2/pim/profile-update-requests/${this.activeRequest.id}`,
          data: {
            action,
            comment: this.reviewComment || null,
          },
        })
        .then(() => {
          this.reviewComment = '';
          this.$toast.success({
            title: action === 'APPROVE' ? 'Approved' : 'Rejected',
            message:
              action === 'APPROVE'
                ? 'Employee profile updated with the approved changes.'
                : 'Profile update request was rejected.',
          });
          this.$emit('reviewed', action);
          return this.refresh();
        })
        .finally(() => {
          this.isSubmitting = false;
        });
    },
  },
};
</script>

<style lang="scss" scoped>
.pur-card {
  border-radius: 12px;
  padding: 0.9rem 1.05rem;
  border: 1px solid #fde68a;
  background-color: #fffbeb;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;

  &.--rejected {
    border-color: #fecaca;
    background-color: #fef2f2;
  }
}

.pur-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.pur-head-left {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.pur-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem 0.65rem;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;

  &.--pending {
    background-color: #fef3c7;
    color: #b45309;
    border: 1px solid #fcd34d;
  }

  &.--rejected {
    background-color: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fca5a5;
  }
}

.pur-meta {
  font-size: 12px;
  color: #64748b;
}

.pur-note {
  margin: 0;
  font-size: 12.5px;
  color: #334155;
}

.pur-table-wrap {
  overflow-x: auto;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
}

.pur-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;

  th {
    text-align: left;
    padding: 0.45rem 0.7rem;
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    font-size: 11.5px;
    border-bottom: 1px solid #e2e8f0;
  }

  td {
    padding: 0.45rem 0.7rem;
    border-bottom: 1px solid #f1f5f9;
  }

  tr:last-child td {
    border-bottom: none;
  }
}

.pur-field {
  font-weight: 600;
  color: #0f172a;
}

.pur-old {
  color: #64748b;
}

.pur-new {
  color: #0369a1;
  font-weight: 600;
}

.pur-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
  align-items: center;
  justify-content: space-between;
}

.pur-comment-input {
  flex: 1 1 240px;
  height: 34px;
  padding: 0 0.7rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  background: #ffffff;
  font-size: 12.5px;
  color: #0f172a;
}

.pur-btns {
  display: flex;
  gap: 0.5rem;
}

.pur-btn {
  height: 34px;
  padding: 0 0.9rem;
  border-radius: 8px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;

  &:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  &.--approve {
    background-color: #0284c7;
    color: #ffffff;

    &:hover:not(:disabled) {
      background-color: #0369a1;
    }
  }

  &.--reject {
    background-color: #ffffff;
    border-color: #fecaca;
    color: #dc2626;

    &:hover:not(:disabled) {
      background-color: #fef2f2;
    }
  }
}
</style>
