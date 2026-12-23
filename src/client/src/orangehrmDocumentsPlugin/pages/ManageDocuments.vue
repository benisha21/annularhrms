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
    <oxd-table-filter filter-title="Company Documents (PDF / NDA / Policies)">
      <oxd-form @submit-valid="filterItems">
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field v-model="filters.title" label="Document Title" />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="filters.category"
                type="select"
                label="Category"
                :options="categoryOptions"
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
      <div class="orangehrm-header-container doc-actions-bar">
        <oxd-button
          label="Upload Document"
          icon-name="plus"
          display-type="secondary"
          @click="openUploadModal"
        />
        <oxd-button
          label="Manage Categories"
          icon-name="list-ul"
          display-type="ghost"
          @click="openCategoryModal"
        />
      </div>
      <table-header
        :total="total"
        :loading="isLoading"
        :selected="checkedItems.length"
        @delete="onClickDeleteSelected"
      />
      <div class="orangehrm-container doc-table-wrap">
        <oxd-card-table
          v-model:selected="checkedItems"
          v-model:order="sortDefinition"
          :items="items.data"
          :headers="headers"
          :selectable="true"
          :clickable="false"
          :loading="isLoading"
          row-decorator="oxd-table-decorator-card"
        />
      </div>
      <div class="orangehrm-bottom-container">
        <oxd-pagination
          v-if="showPaginator"
          v-model:current="currentPage"
          :length="pages"
        />
      </div>
    </div>

    <oxd-dialog
      v-if="showModal"
      class="orangehrm-dialog-modal"
      @update:show="closeModal"
    >
      <div class="orangehrm-modal-header">
        <oxd-text type="card-title">
          {{ editingId ? 'Edit Document' : 'Upload Company Document' }}
        </oxd-text>
      </div>
      <oxd-divider />
      <oxd-form :loading="isSaving" @submit-valid="onSaveDocument">
        <oxd-form-row>
          <oxd-input-field
            v-model="form.title"
            label="Document Title"
            :rules="rules.title"
            required
          />
        </oxd-form-row>
        <oxd-form-row>
          <oxd-input-field
            v-model="form.category"
            type="select"
            label="Category"
            :options="uploadCategoryOptions"
          />
        </oxd-form-row>
        <oxd-form-row v-if="form.category && form.category.id === '__NEW__'">
          <oxd-input-field
            v-model="form.customCategory"
            label="New Category Name"
            placeholder="e.g. NDA, Offer Letter, SOP"
            :rules="rules.customCategory"
            required
          />
        </oxd-form-row>
        <oxd-form-row>
          <oxd-input-field
            v-model="form.description"
            type="textarea"
            label="Description"
            placeholder="Instructions or summary for employees"
          />
        </oxd-form-row>

        <oxd-form-row v-if="editingId">
          <div class="doc-current-file">
            <oxd-text tag="p" class="doc-current-file-name">
              Current File: <b>{{ currentFileName }}</b>
            </oxd-text>
            <div class="doc-radio-group">
              <oxd-input-field
                v-model="form.currentAttachment"
                type="radio"
                option-label="Keep Current"
                value="keepCurrent"
              />
              <oxd-input-field
                v-model="form.currentAttachment"
                type="radio"
                option-label="Replace File"
                value="replaceCurrent"
              />
            </div>
          </div>
        </oxd-form-row>

        <oxd-form-row
          v-if="!editingId || form.currentAttachment === 'replaceCurrent'"
        >
          <oxd-input-field
            v-model="form.attachment"
            type="file"
            label="Document File (PDF / Doc)"
            button-label="Browse"
            :rules="rules.attachment"
            required
          />
          <oxd-text tag="p" class="orangehrm-input-hint">
            Accepts PDF, DOC, DOCX, TXT, PNG, JPG up to 5MB
          </oxd-text>
        </oxd-form-row>

        <oxd-form-row>
          <div class="doc-switch-row">
            <oxd-text tag="p" class="doc-switch-label">
              Visible to All Employees
            </oxd-text>
            <oxd-switch-input v-model="form.isActive" />
          </div>
        </oxd-form-row>

        <oxd-divider />
        <oxd-form-actions>
          <required-text />
          <oxd-button display-type="ghost" label="Cancel" @click="closeModal" />
          <submit-button />
        </oxd-form-actions>
      </oxd-form>
    </oxd-dialog>

    <oxd-dialog
      v-if="showCategoryModal"
      class="orangehrm-dialog-modal"
      @update:show="closeCategoryModal"
    >
      <div class="orangehrm-modal-header">
        <oxd-text type="card-title">Manage Document Categories</oxd-text>
      </div>
      <oxd-divider />
      <oxd-form
        ref="categoryFormRef"
        :loading="isSavingCategory"
        @submit-valid="onSaveCategory"
      >
        <div class="cat-inline-form">
          <div class="cat-inline-input">
            <oxd-input-field
              v-model="categoryForm.name"
              :label="categoryForm.id ? 'Rename Category' : 'New Category Name'"
              placeholder="e.g. NDA, Offer Letter, Tax Form"
              :rules="rules.customCategory"
              required
            />
          </div>
          <div class="cat-form-actions">
            <oxd-button
              v-if="categoryForm.id"
              display-type="ghost"
              label="Cancel Edit"
              @click="resetCategoryForm"
            />
            <oxd-button
              display-type="secondary"
              :label="categoryForm.id ? 'Update Category' : '+ Add Category'"
              type="submit"
            />
          </div>
        </div>
      </oxd-form>

      <oxd-divider />

      <div class="cat-list">
        <div v-for="cat in categoryList" :key="cat.id" class="cat-list-item">
          <oxd-text tag="span" class="cat-list-name">{{ cat.name }}</oxd-text>
          <div class="cat-list-actions">
            <oxd-icon-button
              name="pencil-fill"
              title="Rename Category"
              @click="editCategory(cat)"
            />
            <oxd-icon-button
              name="trash"
              title="Delete Category"
              @click="deleteCategory(cat)"
            />
          </div>
        </div>
      </div>

      <oxd-divider />
      <oxd-form-actions>
        <oxd-button
          display-type="ghost"
          label="Close"
          @click="closeCategoryModal"
        />
      </oxd-form-actions>
    </oxd-dialog>

    <delete-confirmation ref="deleteDialog" />
  </div>
</template>

<script>
import {computed, h, nextTick, onMounted, ref} from 'vue';
import {OxdDialog, OxdSwitchInput} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import useForm from '@/core/util/composable/useForm';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import useSort from '@ohrm/core/util/composable/useSort';
import {navigate} from '@ohrm/core/util/helper/navigation';
import DeleteConfirmationDialog from '@ohrm/components/dialogs/DeleteConfirmationDialog.vue';
import {
  maxFileSize,
  required,
  shouldNotExceedCharLength,
  validFileTypes,
} from '@ohrm/core/util/validation/rules';

const allowedTypes = [
  'application/pdf',
  'application/x-pdf',
  'application/msword',
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  'text/plain',
  'image/png',
  'image/jpeg',
];

const defaultSortOrder = {
  'd.createdAt': 'DESC',
  'd.title': 'DEFAULT',
  'd.category': 'DEFAULT',
  'd.isActive': 'DEFAULT',
};

export default {
  name: 'ManageDocuments',
  components: {
    'oxd-dialog': OxdDialog,
    'oxd-switch-input': OxdSwitchInput,
    'delete-confirmation': DeleteConfirmationDialog,
  },
  setup() {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/documents/documents',
    );
    const categoryHttp = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/documents/categories',
    );
    const {formRef: categoryFormRef, reset: resetCategoryOxdForm} = useForm();
    const deleteDialog = ref(null);
    const checkedItems = ref([]);
    const showModal = ref(false);
    const showCategoryModal = ref(false);
    const isSaving = ref(false);
    const isSavingCategory = ref(false);
    const editingId = ref(null);
    const currentFileName = ref('');
    const categoryList = ref([]);

    const categoryForm = ref({
      id: null,
      name: '',
    });

    const filters = ref({
      title: '',
      category: null,
    });

    const form = ref({
      title: '',
      category: null,
      customCategory: '',
      description: '',
      attachment: null,
      currentAttachment: 'keepCurrent',
      isActive: true,
    });

    const rules = {
      title: [required, shouldNotExceedCharLength(200)],
      customCategory: [required, shouldNotExceedCharLength(100)],
      attachment: [
        required,
        validFileTypes(allowedTypes),
        maxFileSize(5242880),
      ],
    };

    const categoryOptions = computed(() =>
      categoryList.value.map((c) => ({id: c.name, label: c.name})),
    );

    const uploadCategoryOptions = computed(() => [
      ...categoryOptions.value,
      {id: '__NEW__', label: '+ Add New Category'},
    ]);

    const fetchCategories = () => {
      categoryHttp.getAll().then(({data}) => {
        categoryList.value = data.data || [];
      });
    };

    onMounted(fetchCategories);

    const {sortDefinition, sortField, sortOrder, onSort} = useSort({
      sortDefinition: defaultSortOrder,
    });

    const serializedFilters = computed(() => ({
      title: filters.value.title || undefined,
      category: filters.value.category ? filters.value.category.id : undefined,
      sortField: sortField.value,
      sortOrder: sortOrder.value,
    }));

    const {
      showPaginator,
      currentPage,
      total,
      pages,
      response,
      isLoading,
      execQuery,
    } = usePaginate(http, {
      query: serializedFilters,
      normalizer: (data) =>
        data.map((item) => ({
          ...item,
          categoryLabel: item.category || '-',
          approvalSummary: `${item.approvedCount} Approved · ${
            item.rejectedCount ?? 0
          } Rejected / ${item.totalEmployees}`,
          statusLabel: item.isActive ? 'Active' : 'Hidden',
          uploadedDate: item.createdAt ? item.createdAt.slice(0, 10) : '',
        })),
    });

    onSort(execQuery);

    const openUploadModal = () => {
      editingId.value = null;
      currentFileName.value = '';
      form.value = {
        title: '',
        category: categoryOptions.value[0] || null,
        customCategory: '',
        description: '',
        attachment: null,
        currentAttachment: 'keepCurrent',
        isActive: true,
      };
      showModal.value = true;
    };

    const openEditModal = (item) => {
      editingId.value = item.id;
      currentFileName.value = item.fileName;
      form.value = {
        title: item.title,
        category:
          categoryOptions.value.find((c) => c.id === item.category) || null,
        customCategory: '',
        description: item.description || '',
        attachment: null,
        currentAttachment: 'keepCurrent',
        isActive: Boolean(item.isActive),
      };
      showModal.value = true;
    };

    const closeModal = () => {
      showModal.value = false;
    };

    const openCategoryModal = () => {
      categoryForm.value = {id: null, name: ''};
      showCategoryModal.value = true;
      fetchCategories();
    };

    const closeCategoryModal = () => {
      showCategoryModal.value = false;
    };

    const resetCategoryForm = async () => {
      categoryForm.value.id = null;
      resetCategoryOxdForm();
      await nextTick();
      categoryForm.value = {id: null, name: ''};
    };

    const editCategory = (cat) => {
      categoryForm.value = {id: cat.id, name: cat.name};
    };

    const onClickViewApprovals = (item) => {
      navigate('/documents/viewDocument/id/{id}', {id: item.id});
    };

    const onClickPreviewPdf = (item) => {
      window.open(
        `${window.appGlobal.baseUrl}/documents/download/${item.id}`,
        '_blank',
      );
    };

    const onClickDelete = (item) => {
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids: [item.id]})
            .then(() => {
              checkedItems.value = [];
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const onClickDeleteSelected = () => {
      const ids = checkedItems.value.map((idx) => response.value.data[idx].id);
      if (ids.length === 0) return;
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids})
            .then(() => {
              checkedItems.value = [];
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const filterItems = () => {
      currentPage.value = 1;
      execQuery();
    };

    const onClickReset = () => {
      filters.value = {title: '', category: null};
      filterItems();
    };

    return {
      http,
      categoryHttp,
      categoryFormRef,
      deleteDialog,
      checkedItems,
      showModal,
      showCategoryModal,
      isSaving,
      isSavingCategory,
      editingId,
      currentFileName,
      categoryList,
      categoryForm,
      filters,
      form,
      rules,
      categoryOptions,
      uploadCategoryOptions,
      sortDefinition,
      showPaginator,
      currentPage,
      total,
      pages,
      items: response,
      isLoading,
      execQuery,
      fetchCategories,
      openUploadModal,
      openEditModal,
      closeModal,
      openCategoryModal,
      closeCategoryModal,
      resetCategoryForm,
      editCategory,
      onClickViewApprovals,
      onClickPreviewPdf,
      onClickDelete,
      onClickDeleteSelected,
      filterItems,
      onClickReset,
    };
  },
  data() {
    const cellConfig = {
      view: {
        onClick: this.onClickViewApprovals,
        props: {
          name: 'eye-fill',
          title: 'View Employee Approvals',
        },
      },
      download: {
        onClick: this.onClickPreviewPdf,
        props: {
          name: 'download',
          title: 'View / Download PDF',
        },
      },
      edit: {
        onClick: this.onClickEdit,
        props: {
          name: 'pencil-fill',
          title: 'Edit Document',
        },
      },
      delete: {
        onClick: this.onClickDelete,
        component: 'oxd-icon-button',
        props: {
          name: 'trash',
          title: 'Delete Document',
        },
      },
    };

    return {
      headers: [
        {
          name: 'title',
          slot: 'title',
          title: 'Document Title',
          style: {flex: 1.1, minWidth: 0},
          sortField: 'd.title',
        },
        {
          name: 'categoryLabel',
          title: 'Category',
          style: {flex: 0.8, minWidth: 0},
          sortField: 'd.category',
        },
        {
          name: 'fileName',
          title: 'File',
          style: {flex: 1.1, minWidth: 0},
          cellRenderer: () => ({
            component: {
              props: {item: String},
              render() {
                return h(
                  'div',
                  {class: 'doc-file-cell', title: this.item || ''},
                  this.item || '-',
                );
              },
            },
          }),
        },
        {
          name: 'approvalSummary',
          title: 'Employee Approvals',
          style: {flex: 1.1, minWidth: 0},
          cellRenderer: () => ({
            component: {
              props: {item: String},
              render() {
                return h('div', {class: 'doc-approval-cell'}, this.item || '-');
              },
            },
          }),
        },
        {
          name: 'statusLabel',
          title: 'Status',
          style: {flex: '0 0 74px'},
          sortField: 'd.isActive',
          cellRenderer: (...[, , , row]) => ({
            component: {
              props: {item: String},
              render() {
                return h(
                  'span',
                  {
                    class: [
                      'doc-status-pill',
                      row?.isActive ? '--active' : '--hidden',
                    ],
                  },
                  this.item,
                );
              },
            },
          }),
        },
        {
          name: 'uploadedDate',
          title: 'Uploaded',
          style: {flex: '0 0 92px'},
          sortField: 'd.createdAt',
          cellRenderer: () => ({
            component: {
              props: {item: String},
              render() {
                return h('div', {class: 'doc-nowrap-cell'}, this.item || '-');
              },
            },
          }),
        },
        {
          name: 'actions',
          title: 'Actions',
          slot: 'action',
          style: {flex: '0 0 132px'},
          cellType: 'oxd-table-cell-actions',
          cellConfig,
        },
      ],
    };
  },
  methods: {
    onClickEdit(item) {
      this.openEditModal(item);
    },
    onSaveDocument() {
      this.isSaving = true;
      let resolvedCategory = null;
      if (this.form.category) {
        resolvedCategory =
          this.form.category.id === '__NEW__'
            ? this.form.customCategory.trim()
            : this.form.category.id;
      }
      const payload = {
        title: this.form.title,
        category: resolvedCategory || null,
        description: this.form.description || null,
        isActive: this.form.isActive,
      };

      const request = this.editingId
        ? this.http.update(this.editingId, {
            ...payload,
            currentAttachment: this.form.currentAttachment,
            attachment:
              this.form.currentAttachment === 'replaceCurrent'
                ? this.form.attachment
                : undefined,
          })
        : this.http.create({
            ...payload,
            attachment: this.form.attachment,
          });

      request
        .then(() => {
          this.$toast.saveSuccess();
          this.showModal = false;
          this.fetchCategories();
          this.execQuery();
        })
        .finally(() => {
          this.isSaving = false;
        });
    },
    onSaveCategory() {
      const name = this.categoryForm.name.trim();
      if (!name) return;
      this.isSavingCategory = true;
      const req = this.categoryForm.id
        ? this.categoryHttp.update(this.categoryForm.id, {name})
        : this.categoryHttp.create({name});

      req
        .then(() => {
          this.$toast.saveSuccess();
          this.resetCategoryForm();
          this.fetchCategories();
          this.execQuery();
        })
        .finally(() => {
          this.isSavingCategory = false;
        });
    },
    deleteCategory(cat) {
      this.deleteDialog.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          this.isSavingCategory = true;
          this.categoryHttp
            .deleteAll({ids: [cat.id]})
            .then(() => {
              this.$toast.deleteSuccess();
              if (this.categoryForm.id === cat.id) {
                this.resetCategoryForm();
              }
              this.fetchCategories();
              this.execQuery();
            })
            .finally(() => {
              this.isSavingCategory = false;
            });
        }
      });
    },
  },
};
</script>

<style lang="scss" scoped>
.doc-actions-bar {
  display: flex;
  justify-content: flex-start;
  gap: 0.75rem;
}
.doc-current-file {
  margin-bottom: 0.5rem;
}
.doc-current-file-name {
  font-size: 0.82rem;
  margin-bottom: 0.35rem;
}
.doc-radio-group {
  display: flex;
  gap: 1.5rem;
}
.doc-table-wrap {
  overflow-x: auto;
  ::v-deep(.oxd-table-th),
  ::v-deep(.oxd-table-cell) {
    min-width: 0;
  }
  ::v-deep(.oxd-table-cell-actions) {
    flex-wrap: nowrap;
    gap: 0.15rem;
    justify-content: flex-start;
  }
  ::v-deep(.oxd-table-cell-action-space) {
    width: 28px;
    height: 28px;
    margin-left: 0;
    margin-right: 0;
  }
  ::v-deep(.doc-file-cell) {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  ::v-deep(.doc-approval-cell) {
    font-size: 0.78rem;
    line-height: 1.3;
  }
  ::v-deep(.doc-nowrap-cell) {
    white-space: nowrap;
  }
  ::v-deep(.doc-status-pill) {
    display: inline-block;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.18rem 0.55rem;
    border-radius: 999px;
    white-space: nowrap;
    &.--active {
      background-color: #dcfce7;
      color: #15803d;
    }
    &.--hidden {
      background-color: #f1f5f9;
      color: #475569;
    }
  }
}
.doc-switch-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.5rem 0;
}
.doc-switch-label {
  font-size: 0.82rem;
  font-weight: 600;
  color: #334155;
}
.cat-inline-form {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 0.75rem;
}
.cat-inline-input {
  flex: 1 1 240px;
}
.cat-form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding-bottom: 1rem;
}
.cat-list {
  max-height: 270px;
  overflow-y: auto;
  padding-right: 0.25rem;
  border-bottom: 1px solid #f1f5f9;
}
.cat-list-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.4rem 0.5rem;
  border-bottom: 1px solid #f1f5f9;
}
.cat-list-name {
  font-size: 0.85rem;
  font-weight: 600;
  color: #334155;
}
.cat-list-actions {
  display: flex;
  gap: 0.25rem;
}
</style>
