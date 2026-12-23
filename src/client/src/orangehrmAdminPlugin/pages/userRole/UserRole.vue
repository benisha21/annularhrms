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
    <div class="orangehrm-paper-container">
      <div class="orangehrm-header-container">
        <oxd-text tag="h6" class="orangehrm-main-title">User Roles</oxd-text>
        <oxd-button
          label="Add"
          icon-name="plus"
          display-type="secondary"
          @click="openCreate"
        />
      </div>
      <table-header
        :total="total"
        :loading="isLoading"
        :selected="checkedItems.length"
        @delete="onClickDeleteSelected"
      />
      <div class="orangehrm-container">
        <oxd-card-table
          v-model:selected="checkedItems"
          :items="items.data"
          :headers="headers"
          :selectable="true"
          :clickable="false"
          :loading="isLoading"
          row-decorator="oxd-table-decorator-card"
        />
      </div>
    </div>

    <oxd-dialog
      v-if="showModal"
      :style="{width: '92%', maxWidth: '640px'}"
      @update:show="showModal = false"
    >
      <div class="orangehrm-modal-header">
        <oxd-text tag="h6" class="orangehrm-main-title">
          {{ editingId ? 'Edit User Role' : 'Add User Role' }}
        </oxd-text>
      </div>
      <oxd-divider />
      <oxd-form :loading="isSaving" @submit-valid="onSave">
        <oxd-form-row>
          <oxd-input-field
            v-model="form.displayName"
            label="Role Name"
            placeholder="e.g. HR Manager, Payroll Manager, Team Lead"
            :rules="rules.displayName"
            required
          />
        </oxd-form-row>
        <oxd-form-row>
          <oxd-text tag="p" class="role-section-title">
            Module Permissions (every user also keeps ESS Self-Service)
          </oxd-text>
          <div class="role-modules-grid">
            <div
              v-for="mod in availableModules"
              :key="mod.id"
              class="role-module-item"
            >
              <oxd-switch-input
                v-model="form.modulesMap[mod.id]"
                class="role-module-switch"
              />
              <span class="role-module-label">{{ mod.label }}</span>
            </div>
          </div>
        </oxd-form-row>
        <oxd-divider />
        <oxd-form-actions>
          <required-text />
          <oxd-button
            display-type="ghost"
            label="Cancel"
            @click="showModal = false"
          />
          <submit-button />
        </oxd-form-actions>
      </oxd-form>
    </oxd-dialog>

    <delete-confirmation ref="deleteDialog" />
  </div>
</template>

<script>
import {ref} from 'vue';
import {OxdDialog, OxdSwitchInput} from '@ohrm/oxd';
import usePaginate from '@ohrm/core/util/composable/usePaginate';
import {APIService} from '@/core/util/services/api.service';
import useToast from '@/core/util/composable/useToast';
import {
  required,
  shouldNotExceedCharLength,
} from '@ohrm/core/util/validation/rules';
import DeleteConfirmationDialog from '@ohrm/components/dialogs/DeleteConfirmationDialog.vue';

export default {
  name: 'UserRoles',
  components: {
    'oxd-dialog': OxdDialog,
    'oxd-switch-input': OxdSwitchInput,
    'delete-confirmation': DeleteConfirmationDialog,
  },
  props: {
    availableModules: {
      type: Array,
      default: () => [],
    },
  },
  setup(props) {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/admin/user-roles',
    );
    const toast = useToast();
    const checkedItems = ref([]);
    const showModal = ref(false);
    const editingId = ref(null);
    const isSaving = ref(false);
    const deleteDialog = ref(null);

    const buildEmptyMap = (selected = []) => {
      const map = {};
      props.availableModules.forEach((m) => {
        map[m.id] = selected.includes(m.id);
      });
      return map;
    };

    const form = ref({
      displayName: '',
      modulesMap: buildEmptyMap([]),
    });

    const rules = {
      displayName: [required, shouldNotExceedCharLength(100)],
    };

    const moduleDisplayNames = {};
    props.availableModules.forEach((m) => {
      moduleDisplayNames[m.id] = m.label.split(' (')[0];
    });

    const {total, response, isLoading, execQuery} = usePaginate(http, {
      normalizer: (data) =>
        data.map((item) => ({
          ...item,
          typeLabel: item.isPredefined ? 'System (Predefined)' : 'Custom',
          modulesLabel: item.isPredefined
            ? item.name === 'Admin'
              ? 'All Modules'
              : 'ESS Self-Service'
            : (item.modules || []).length > 0
            ? item.modules.map((m) => moduleDisplayNames[m] || m).join(', ')
            : 'ESS Self-Service Only',
          isSelectable: !item.isPredefined && item.userCount === 0,
        })),
    });

    const openCreate = () => {
      editingId.value = null;
      form.value = {
        displayName: '',
        modulesMap: buildEmptyMap([]),
      };
      showModal.value = true;
    };

    const openEdit = (item) => {
      if (item.isPredefined) {
        toast.warn({
          title: 'Predefined Role',
          message: 'System roles (Admin / ESS) cannot be edited.',
        });
        return;
      }
      editingId.value = item.id;
      form.value = {
        displayName: item.displayName,
        modulesMap: buildEmptyMap(item.modules || []),
      };
      showModal.value = true;
    };

    const onSave = () => {
      isSaving.value = true;
      const modules = Object.keys(form.value.modulesMap).filter(
        (key) => form.value.modulesMap[key],
      );
      const payload = {
        displayName: form.value.displayName.trim(),
        modules,
      };
      const req = editingId.value
        ? http.update(editingId.value, payload)
        : http.create(payload);

      req
        .then(() => {
          showModal.value = false;
          toast.saveSuccess();
          execQuery();
        })
        .catch(() => {
          toast.warn({
            title: 'Could Not Save',
            message: 'Role name may already exist.',
          });
        })
        .finally(() => {
          isSaving.value = false;
        });
    };

    const onDeleteOne = (item) => {
      if (item.isPredefined || item.userCount > 0) {
        toast.cannotDelete();
        return;
      }
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids: [item.id]})
            .then(() => {
              checkedItems.value = [];
              toast.deleteSuccess();
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const onClickDeleteSelected = () => {
      const ids = checkedItems.value
        .map((idx) => response.value.data[idx])
        .filter((item) => item && !item.isPredefined && item.userCount === 0)
        .map((item) => item.id);
      if (ids.length === 0) {
        toast.cannotDelete();
        return;
      }
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids})
            .then(() => {
              checkedItems.value = [];
              toast.deleteSuccess();
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const actionsCellRenderer = (...[, , , row]) => {
      if (row.isPredefined) {
        return {
          props: {
            header: {
              cellConfig: {},
            },
          },
        };
      }

      const cellConfig = {
        edit: {
          onClick: openEdit,
          props: {name: 'pencil-fill', title: 'Edit Role'},
        },
      };

      if (row.userCount === 0) {
        cellConfig.delete = {
          onClick: onDeleteOne,
          component: 'oxd-icon-button',
          props: {name: 'trash', title: 'Delete Role'},
        };
      }

      return {
        props: {
          header: {
            cellConfig,
          },
        },
      };
    };

    const headers = [
      {
        name: 'displayName',
        slot: 'title',
        title: 'Role Name',
        style: {flex: 1.3},
      },
      {name: 'typeLabel', title: 'Type', style: {flex: 1}},
      {name: 'modulesLabel', title: 'Modules Access', style: {flex: 2.2}},
      {name: 'userCount', title: 'Users', style: {flex: 0.6}},
      {
        name: 'actions',
        slot: 'action',
        title: 'Actions',
        style: {flex: 0.8},
        cellType: 'oxd-table-cell-actions',
        cellRenderer: actionsCellRenderer,
      },
    ];

    return {
      headers,
      items: response,
      isLoading,
      total,
      checkedItems,
      showModal,
      editingId,
      isSaving,
      form,
      rules,
      deleteDialog,
      openCreate,
      onSave,
      onClickDeleteSelected,
    };
  },
};
</script>

<style lang="scss" scoped>
.role-section-title {
  font-size: 0.82rem;
  font-weight: 700;
  margin-bottom: 0.75rem;
}
.role-modules-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.85rem 1.25rem;
  width: 100%;
  margin-bottom: 0.5rem;
  @media (max-width: 640px) {
    grid-template-columns: 1fr;
  }
}
.role-module-item {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.25rem 0;
}
.role-module-switch {
  margin-top: 0.12rem;
  flex-shrink: 0;
}
.role-module-label {
  font-size: 0.82rem;
  line-height: 1.35;
}
</style>
