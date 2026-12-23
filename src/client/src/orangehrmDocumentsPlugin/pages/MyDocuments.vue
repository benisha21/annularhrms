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
    <div v-if="summary.pendingCount > 0" class="my-doc-alert-banner">
      <div class="my-doc-alert-left">
        <oxd-icon name="exclamation-triangle-fill" class="my-doc-alert-icon" />
        <div>
          <p class="my-doc-alert-title">
            Action Required: {{ summary.pendingCount }} document(s) pending your
            response
          </p>
          <p class="my-doc-alert-sub">
            Click <b>Open Document to Review</b> to read the PDF first. The
            <b>Approve</b> and <b>Reject</b> buttons appear at the bottom inside
            the opened document.
          </p>
        </div>
      </div>
    </div>

    <div class="orangehrm-paper-container">
      <div class="orangehrm-header-container">
        <oxd-text tag="h6" class="orangehrm-main-title">
          My Documents & Policy Approvals
        </oxd-text>
        <div class="my-doc-summary-pills">
          <span class="my-doc-sum-pill --pending">
            Pending: <b>{{ summary.pendingCount }}</b>
          </span>
          <span class="my-doc-sum-pill --approved">
            Approved: <b>{{ summary.approvedCount }}</b>
          </span>
          <span class="my-doc-sum-pill --rejected">
            Rejected: <b>{{ summary.rejectedCount }}</b>
          </span>
        </div>
      </div>
      <oxd-divider />

      <div v-if="isLoading" class="my-doc-loader">
        <oxd-loading-spinner />
      </div>

      <div v-else-if="documents.length === 0" class="my-doc-empty">
        <oxd-text tag="p">No company documents uploaded yet.</oxd-text>
      </div>

      <div v-else class="my-doc-list">
        <div
          v-for="doc in documents"
          :key="doc.id"
          class="my-doc-card"
          :class="{'--needs-action': doc.status === 'PENDING'}"
        >
          <div class="my-doc-info">
            <div class="my-doc-title-row">
              <oxd-text tag="h6" class="my-doc-title">{{ doc.title }}</oxd-text>
              <span class="my-doc-badge" :class="badgeClass(doc.status)">
                {{ statusLabel(doc.status) }}
              </span>
            </div>
            <oxd-text tag="p" class="my-doc-meta">
              Category: <b>{{ doc.category || 'General' }}</b> &bull; File:
              <b>{{ doc.fileName }}</b> &bull; Uploaded:
              {{ doc.createdAt ? doc.createdAt.slice(0, 10) : '' }}
            </oxd-text>
            <oxd-text v-if="doc.description" tag="p" class="my-doc-desc">
              {{ doc.description }}
            </oxd-text>
            <oxd-text
              v-if="doc.status !== 'PENDING' && doc.approvedAt"
              tag="p"
              class="my-doc-decision-note"
              :class="doc.status === 'APPROVED' ? '--approved' : '--rejected'"
            >
              {{ doc.status === 'APPROVED' ? 'Approved' : 'Rejected' }} on
              {{ doc.approvedAt }}
              <span v-if="doc.comment"> — "{{ doc.comment }}"</span>
            </oxd-text>
          </div>
          <div class="my-doc-actions">
            <oxd-button
              :display-type="doc.status === 'PENDING' ? 'secondary' : 'ghost'"
              icon-name="eye-fill"
              :label="
                doc.status === 'PENDING'
                  ? 'Open Document to Review'
                  : 'View Document'
              "
              @click="openViewer(doc)"
            />
          </div>
        </div>
      </div>
    </div>

    <oxd-dialog
      v-if="viewingDoc"
      class="my-doc-viewer-modal"
      @update:show="closeViewer"
    >
      <div class="my-doc-viewer-header">
        <div>
          <div class="my-doc-title-row">
            <oxd-text type="card-title">{{ viewingDoc.title }}</oxd-text>
            <span class="my-doc-badge" :class="badgeClass(viewingDoc.status)">
              {{ statusLabel(viewingDoc.status) }}
            </span>
          </div>
          <p class="my-doc-viewer-sub">
            {{ viewingDoc.category || 'Document' }} &bull;
            {{ viewingDoc.fileName }}
          </p>
        </div>
        <a
          :href="downloadUrl(viewingDoc.id)"
          target="_blank"
          rel="noopener"
          class="my-doc-dl-link"
        >
          Download Copy
        </a>
      </div>

      <oxd-divider />

      <div class="my-doc-viewer-frame-wrap">
        <img
          v-if="isImageFile(viewingDoc)"
          :src="inlineUrl(viewingDoc.id)"
          :alt="viewingDoc.title"
          class="my-doc-viewer-img"
        />
        <iframe
          v-else-if="isInlinePreviewable(viewingDoc)"
          :src="inlineUrl(viewingDoc.id)"
          class="my-doc-viewer-iframe"
          title="Document Preview"
        ></iframe>
        <div v-else class="my-doc-viewer-fallback">
          <p>
            Inline preview is not supported for <b>{{ viewingDoc.fileName }}</b
            >.
          </p>
          <a
            :href="inlineUrl(viewingDoc.id)"
            target="_blank"
            rel="noopener"
            class="my-doc-open-tab-link"
          >
            Open File in Browser Tab &rarr;
          </a>
        </div>
      </div>

      <oxd-divider />

      <div
        v-if="viewingDoc.status === 'PENDING'"
        class="my-doc-viewer-action-panel"
      >
        <div class="my-doc-comment-box">
          <label class="my-doc-comment-label">
            Comment / Rejection Reason
            <span class="my-doc-comment-hint">
              (Optional for Approve, Required for Reject)
            </span>
          </label>
          <textarea
            v-model="actionComment"
            rows="2"
            maxlength="500"
            class="my-doc-textarea"
            :class="{'--error': commentError}"
            placeholder="Enter optional acknowledgement comment or required rejection reason..."
          ></textarea>
          <p v-if="commentError" class="my-doc-err-text">{{ commentError }}</p>
        </div>

        <div class="my-doc-viewer-buttons">
          <oxd-button
            display-type="ghost"
            label="Close"
            :disabled="isSaving"
            @click="closeViewer"
          />
          <oxd-button
            display-type="danger"
            icon-name="x-lg"
            label="Reject"
            :disabled="isSaving"
            @click="submitDecision('REJECTED')"
          />
          <oxd-button
            display-type="secondary"
            icon-name="check-lg"
            label="Approve"
            :disabled="isSaving"
            @click="submitDecision('APPROVED')"
          />
        </div>
      </div>

      <div v-else class="my-doc-viewer-readonly-footer">
        <span
          class="my-doc-decision-note"
          :class="
            viewingDoc.status === 'APPROVED' ? '--approved' : '--rejected'
          "
        >
          {{ viewingDoc.status === 'APPROVED' ? 'Approved' : 'Rejected' }} on
          {{ viewingDoc.approvedAt || '' }}
          <span v-if="viewingDoc.comment"> — "{{ viewingDoc.comment }}"</span>
        </span>
        <oxd-button display-type="ghost" label="Close" @click="closeViewer" />
      </div>
    </oxd-dialog>
  </div>
</template>

<script>
import {onMounted, ref} from 'vue';
import {OxdDialog, OxdIcon, OxdSpinner} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';

export default {
  name: 'MyDocuments',
  components: {
    'oxd-dialog': OxdDialog,
    'oxd-icon': OxdIcon,
    'oxd-loading-spinner': OxdSpinner,
  },
  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/documents/my-documents',
    );
    const isLoading = ref(false);
    const isSaving = ref(false);
    const documents = ref([]);
    const summary = ref({
      pendingCount: 0,
      approvedCount: 0,
      rejectedCount: 0,
    });
    const viewingDoc = ref(null);
    const actionComment = ref('');
    const commentError = ref('');

    const fetchDocuments = () => {
      isLoading.value = true;
      http
        .getAll()
        .then(({data}) => {
          documents.value = data.data || [];
          if (data.meta) {
            summary.value = {
              pendingCount: data.meta.pendingCount ?? 0,
              approvedCount: data.meta.approvedCount ?? 0,
              rejectedCount: data.meta.rejectedCount ?? 0,
            };
          }
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const inlineUrl = (docId) =>
      `${window.appGlobal.baseUrl}/documents/download/${docId}`;

    const downloadUrl = (docId) =>
      `${window.appGlobal.baseUrl}/documents/download/${docId}?download=1`;

    const isImageFile = (doc) =>
      (doc.fileType || '').toLowerCase().startsWith('image/');

    const isInlinePreviewable = (doc) => {
      const ft = (doc.fileType || '').toLowerCase();
      const name = (doc.fileName || '').toLowerCase();
      return (
        ft.includes('pdf') ||
        ft.startsWith('text/') ||
        name.endsWith('.pdf') ||
        name.endsWith('.txt')
      );
    };

    const openViewer = (doc) => {
      viewingDoc.value = doc;
      actionComment.value = '';
      commentError.value = '';
    };

    const closeViewer = () => {
      if (isSaving.value) return;
      viewingDoc.value = null;
      actionComment.value = '';
      commentError.value = '';
    };

    const badgeClass = (status) => {
      if (status === 'APPROVED') return '--approved';
      if (status === 'REJECTED') return '--rejected';
      return '--pending';
    };

    const statusLabel = (status) => {
      if (status === 'APPROVED') return 'Approved';
      if (status === 'REJECTED') return 'Rejected';
      return 'Pending Action';
    };

    onMounted(fetchDocuments);

    return {
      http,
      isLoading,
      isSaving,
      documents,
      summary,
      viewingDoc,
      actionComment,
      commentError,
      fetchDocuments,
      inlineUrl,
      downloadUrl,
      isImageFile,
      isInlinePreviewable,
      openViewer,
      closeViewer,
      badgeClass,
      statusLabel,
    };
  },
  methods: {
    submitDecision(status) {
      if (!this.viewingDoc) return;
      const trimmedComment = (this.actionComment || '').trim();
      if (status === 'REJECTED' && !trimmedComment) {
        this.commentError = 'Please enter a reason before rejecting.';
        return;
      }
      this.commentError = '';
      this.isSaving = true;
      this.http
        .update(this.viewingDoc.id, {
          status,
          comment: trimmedComment || null,
        })
        .then(() => {
          this.$toast.saveSuccess();
          this.viewingDoc = null;
          this.actionComment = '';
          this.fetchDocuments();
          window.dispatchEvent(new Event('ohrm:documents-updated'));
        })
        .finally(() => {
          this.isSaving = false;
        });
    },
  },
};
</script>

<style lang="scss" scoped>
.my-doc-alert-banner {
  margin-bottom: 1rem;
  padding: 0.9rem 1.25rem;
  border-radius: 0.75rem;
  background-color: #fffbeb;
  border: 1px solid #f59e0b;
  color: #92400e;
}
.my-doc-alert-left {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}
.my-doc-alert-icon {
  font-size: 1.35rem;
  color: #d97706;
  flex-shrink: 0;
}
.my-doc-alert-title {
  margin: 0;
  font-size: 0.9rem;
  font-weight: 800;
}
.my-doc-alert-sub {
  margin: 0.15rem 0 0 0;
  font-size: 0.8rem;
}
.my-doc-summary-pills {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.my-doc-sum-pill {
  font-size: 0.78rem;
  padding: 0.25rem 0.65rem;
  border-radius: 999px;

  &.--pending {
    background-color: #fef3c7;
    color: #b45309;
  }
  &.--approved {
    background-color: #dcfce7;
    color: #15803d;
  }
  &.--rejected {
    background-color: #fee2e2;
    color: #b91c1c;
  }
}
.my-doc-loader,
.my-doc-empty {
  padding: 2rem;
  text-align: center;
  color: #64728c;
}
.my-doc-list {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  padding: 1rem 1.5rem 1.5rem;
}
.my-doc-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border: 1px solid #e8eaef;
  border-radius: 0.75rem;
  background-color: #ffffff;

  &.--needs-action {
    border-color: #fbbf24;
    background-color: #fffdf5;
  }
}
.my-doc-info {
  flex: 1;
  min-width: 240px;
}
.my-doc-title-row {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
}
.my-doc-title {
  font-size: 1rem;
  font-weight: 700;
  color: #1e293b;
}
.my-doc-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.2rem 0.65rem;
  border-radius: 999px;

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
.my-doc-meta {
  font-size: 0.8rem;
  color: #64728c;
  margin-top: 0.3rem;
}
.my-doc-desc {
  font-size: 0.82rem;
  color: #475569;
  margin-top: 0.35rem;
}
.my-doc-decision-note {
  font-size: 0.78rem;
  margin-top: 0.35rem;

  &.--approved {
    color: #15803d;
  }
  &.--rejected {
    color: #b91c1c;
  }
}
.my-doc-actions {
  display: flex;
  gap: 0.5rem;
  flex-shrink: 0;
}
::v-deep(.my-doc-viewer-modal .oxd-dialog-container-default) {
  width: 92vw;
  max-width: 940px;
}
.my-doc-viewer-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
}
.my-doc-viewer-sub {
  margin: 0.2rem 0 0 0;
  font-size: 0.78rem;
  color: #64728c;
}
.my-doc-dl-link {
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--oxd-primary-one-color, #0ea5e9);
  text-decoration: none;
}
.my-doc-viewer-frame-wrap {
  margin: 0.75rem 0;
  border: 1px solid #cbd5e1;
  border-radius: 0.65rem;
  background-color: #f8fafc;
  overflow: hidden;
}
.my-doc-viewer-iframe {
  width: 100%;
  height: 55vh;
  min-height: 360px;
  border: none;
  display: block;
}
.my-doc-viewer-img {
  max-width: 100%;
  max-height: 55vh;
  display: block;
  margin: 0 auto;
}
.my-doc-viewer-fallback {
  padding: 2rem;
  text-align: center;
  font-size: 0.85rem;
  color: #475569;
}
.my-doc-open-tab-link {
  display: inline-block;
  margin-top: 0.5rem;
  font-weight: 700;
  color: var(--oxd-primary-one-color, #0ea5e9);
  text-decoration: none;
}
.my-doc-viewer-action-panel {
  margin-top: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.my-doc-comment-label {
  display: block;
  font-size: 0.78rem;
  font-weight: 700;
  color: #334155;
  margin-bottom: 0.3rem;
}
.my-doc-comment-hint {
  font-weight: 400;
  color: #64728c;
}
.my-doc-textarea {
  width: 100%;
  box-sizing: border-box;
  padding: 0.55rem 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 0.55rem;
  font-size: 0.82rem;
  font-family: inherit;
  resize: vertical;

  &.--error {
    border-color: #ef4444;
  }
}
.my-doc-err-text {
  margin: 0.25rem 0 0 0;
  font-size: 0.74rem;
  color: #dc2626;
  font-weight: 600;
}
.my-doc-viewer-buttons {
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
}
.my-doc-viewer-readonly-footer {
  margin-top: 0.75rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.75rem;
}
</style>
