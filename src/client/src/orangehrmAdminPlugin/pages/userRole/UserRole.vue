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
        <div>
          <oxd-text tag="h6" class="orangehrm-main-title">User Roles</oxd-text>
          <p class="roles-subtitle">
            Create custom roles and choose the exact modules and screens each
            role can access.
          </p>
        </div>
        <oxd-button
          label="Add Role"
          icon-name="plus"
          display-type="secondary"
          @click="openCreate"
        />
      </div>
      <template v-if="isLoading || total > 0">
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
      </template>
      <div v-else class="roles-empty-state">
        <p class="roles-empty-title">No custom roles added yet</p>
        <p class="roles-empty-desc">
          Click "+ Add Role" to create a role and choose which screens it can
          access.
        </p>
      </div>
    </div>

    <oxd-dialog
      v-if="showModal"
      :style="{width: '94%', maxWidth: '820px'}"
      @update:show="showModal = false"
    >
      <div class="orangehrm-modal-header">
        <div>
          <oxd-text tag="h6" class="orangehrm-main-title">
            {{ editingId ? 'Edit User Role' : 'Add User Role' }}
          </oxd-text>
          <p class="modal-subtitle">
            Select the screens this role can view and manage (every user also
            keeps ESS Self-Service).
          </p>
        </div>
      </div>
      <oxd-divider />
      <oxd-form :loading="isSaving" @submit-valid="onSave">
        <oxd-form-row>
          <oxd-input-field
            v-model="form.displayName"
            label="Role Name"
            placeholder="e.g. HR Manager, Leave Approver, Team Lead"
            :rules="rules.displayName"
            required
          />
        </oxd-form-row>

        <oxd-form-row>
          <div class="permissions-toolbar">
            <div>
              <oxd-text tag="p" class="role-section-title">
                Screen Access Permissions
              </oxd-text>
              <span class="permissions-counter">
                {{ selectedScreensCount }} of {{ totalScreensCount }} screens
                selected
              </span>
            </div>
            <div class="permissions-toolbar-actions">
              <button
                type="button"
                class="toolbar-link-btn"
                @click="selectAllScreens(true)"
              >
                Select All
              </button>
              <span class="toolbar-sep">|</span>
              <button
                type="button"
                class="toolbar-link-btn"
                @click="selectAllScreens(false)"
              >
                Clear All
              </button>
            </div>
          </div>

          <div class="modules-accordion-grid">
            <div
              v-for="mod in permissionTree"
              :key="mod.id"
              class="module-permission-card"
            >
              <div class="module-card-header">
                <div class="module-card-title-wrap">
                  <span class="module-card-title">{{ mod.label }}</span>
                  <span class="module-count-pill">
                    {{ countSelectedInModule(mod) }}/{{ mod.screens.length }}
                  </span>
                </div>
                <button
                  type="button"
                  class="module-toggle-btn"
                  @click="toggleModuleAll(mod)"
                >
                  {{ isModuleFullySelected(mod) ? 'Clear' : 'Select All' }}
                </button>
              </div>
              <div class="module-screens-list">
                <label
                  v-for="scr in mod.screens"
                  :key="scr.key"
                  class="screen-checkbox-row"
                  :class="{'is-checked': form.screensMap[scr.key]}"
                >
                  <input
                    v-model="form.screensMap[scr.key]"
                    type="checkbox"
                    class="screen-checkbox-input"
                  />
                  <div class="screen-text-wrap">
                    <span class="screen-label">{{ scr.label }}</span>
                    <span class="screen-desc">{{ scr.description }}</span>
                  </div>
                </label>
              </div>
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
import {computed, ref} from 'vue';
import {OxdDialog} from '@ohrm/oxd';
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
    'delete-confirmation': DeleteConfirmationDialog,
  },
  props: {
    availableModules: {
      type: Array,
      default: () => [],
    },
    permissionTree: {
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

    const screenMetaMap = {};
    const moduleScreensMap = {};
    props.permissionTree.forEach((mod) => {
      moduleScreensMap[mod.id] = (mod.screens || []).map((s) => s.key);
      (mod.screens || []).forEach((s) => {
        screenMetaMap[s.key] = {
          module: mod.id,
          moduleLabel: mod.label,
          label: s.label,
        };
      });
    });

    const buildScreensMap = (selectedScreens = [], selectedModules = []) => {
      const map = {};
      const screenSet = new Set(selectedScreens || []);
      if (screenSet.size === 0 && (selectedModules || []).length > 0) {
        selectedModules.forEach((modId) => {
          (moduleScreensMap[modId] || []).forEach((k) => screenSet.add(k));
        });
      }
      props.permissionTree.forEach((mod) => {
        (mod.screens || []).forEach((scr) => {
          map[scr.key] = screenSet.has(scr.key);
        });
      });
      return map;
    };

    const form = ref({
      displayName: '',
      screensMap: buildScreensMap([], []),
    });

    const rules = {
      displayName: [required, shouldNotExceedCharLength(100)],
    };

    const totalScreensCount = computed(() =>
      props.permissionTree.reduce(
        (sum, m) => sum + (m.screens || []).length,
        0,
      ),
    );

    const selectedScreensCount = computed(
      () => Object.values(form.value.screensMap).filter(Boolean).length,
    );

    const countSelectedInModule = (mod) =>
      (mod.screens || []).filter((s) => form.value.screensMap[s.key]).length;

    const isModuleFullySelected = (mod) =>
      (mod.screens || []).length > 0 &&
      countSelectedInModule(mod) === mod.screens.length;

    const toggleModuleAll = (mod) => {
      const target = !isModuleFullySelected(mod);
      (mod.screens || []).forEach((s) => {
        form.value.screensMap[s.key] = target;
      });
    };

    const selectAllScreens = (value) => {
      props.permissionTree.forEach((mod) => {
        (mod.screens || []).forEach((s) => {
          form.value.screensMap[s.key] = value;
        });
      });
    };

    const formatAccessSummary = (item) => {
      if (item.isPredefined) {
        return item.name === 'Admin'
          ? 'All Modules & Screens'
          : 'ESS Self-Service';
      }
      const screens = item.screens || [];
      if (screens.length === 0) {
        return 'ESS Self-Service Only';
      }
      const grouped = [];
      props.permissionTree.forEach((mod) => {
        const picked = (mod.screens || []).filter((s) =>
          screens.includes(s.key),
        );
        if (picked.length === 0) return;
        if (picked.length === mod.screens.length) {
          grouped.push(`${mod.label} (All)`);
        } else {
          grouped.push(
            `${mod.label}: ${picked.map((s) => s.label).join(', ')}`,
          );
        }
      });
      return grouped.join(' | ');
    };

    const {total, response, isLoading, execQuery} = usePaginate(http, {
      normalizer: (data) =>
        data.map((item) => ({
          ...item,
          typeLabel: item.isPredefined ? 'System (Predefined)' : 'Custom',
          modulesLabel: formatAccessSummary(item),
          isSelectable: !item.isPredefined && item.userCount === 0,
        })),
    });

    const openCreate = () => {
      editingId.value = null;
      form.value = {
        displayName: '',
        screensMap: buildScreensMap([], []),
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
        screensMap: buildScreensMap(item.screens || [], item.modules || []),
      };
      showModal.value = true;
    };

    const onSave = () => {
      const screens = Object.keys(form.value.screensMap).filter(
        (key) => form.value.screensMap[key],
      );
      if (screens.length === 0) {
        toast.warn({
          title: 'Select Screen Access',
          message: 'Please select at least one screen for this role.',
        });
        return;
      }
      const modules = Array.from(
        new Set(
          screens.map((key) => screenMetaMap[key]?.module).filter(Boolean),
        ),
      );
      isSaving.value = true;
      const payload = {
        displayName: form.value.displayName.trim(),
        modules,
        screens,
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
        style: {flex: 1.1},
      },
      {name: 'typeLabel', title: 'Type', style: {flex: 0.9}},
      {name: 'modulesLabel', title: 'Screen Access', style: {flex: 2.6}},
      {name: 'userCount', title: 'Users', style: {flex: 0.5}},
      {
        name: 'actions',
        slot: 'action',
        title: 'Actions',
        style: {flex: 0.7},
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
      totalScreensCount,
      selectedScreensCount,
      countSelectedInModule,
      isModuleFullySelected,
      toggleModuleAll,
      selectAllScreens,
      openCreate,
      onSave,
      onClickDeleteSelected,
    };
  },
};
</script>

<style lang="scss" scoped>
.roles-subtitle,
.modal-subtitle {
  margin: 0.25rem 0 0;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}
.roles-empty-state {
  padding: 2.25rem 1.5rem;
  text-align: center;
  border-top: 1px solid #f1f5f9;
}
.roles-empty-title {
  margin: 0;
  font-size: 14px;
  font-weight: 500;
  color: #1e293b;
}
.roles-empty-desc {
  margin: 0.3rem 0 0;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}
.permissions-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  width: 100%;
  margin-bottom: 0.75rem;
}
.role-section-title {
  font-size: 13.5px;
  font-weight: 500;
  color: #0f172a;
  margin: 0;
}
.permissions-counter {
  font-size: 12px;
  font-weight: 400;
  color: #64748b;
}
.permissions-toolbar-actions {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.toolbar-link-btn,
.module-toggle-btn {
  background: transparent;
  border: none;
  padding: 0.15rem 0.35rem;
  font-size: 12px;
  font-weight: 500;
  color: var(--oxd-primary-one-color, #0ea5e9);
  cursor: pointer;
  &:hover {
    text-decoration: underline;
  }
}
.toolbar-sep {
  color: #cbd5e1;
  font-size: 12px;
}
.modules-accordion-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 0.85rem;
  width: 100%;
  max-height: 410px;
  overflow-y: auto;
  padding-right: 0.25rem;
  @media (max-width: 720px) {
    grid-template-columns: 1fr;
  }
}
.module-permission-card {
  border: 1px solid #e2e8f0;
  border-radius: 0.6rem;
  background: #f8fafc;
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.module-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
  border-bottom: 1px solid #e2e8f0;
  padding-bottom: 0.45rem;
}
.module-card-title-wrap {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}
.module-card-title {
  font-size: 13px;
  font-weight: 500;
  color: #0f172a;
}
.module-count-pill {
  font-size: 11px;
  font-weight: 500;
  color: #0369a1;
  background: #e0f2fe;
  padding: 0.1rem 0.45rem;
  border-radius: 999px;
}
.module-screens-list {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.screen-checkbox-row {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  padding: 0.45rem 0.55rem;
  border-radius: 0.45rem;
  border: 1px solid transparent;
  background: #ffffff;
  cursor: pointer;
  transition: border-color 0.15s ease, background-color 0.15s ease;
  &:hover {
    border-color: #cbd5e1;
  }
  &.is-checked {
    border-color: #7dd3fc;
    background: #f0f9ff;
  }
}
.screen-checkbox-input {
  margin-top: 0.18rem;
  width: 15px;
  height: 15px;
  accent-color: var(--oxd-primary-one-color, #0ea5e9);
  cursor: pointer;
  flex-shrink: 0;
}
.screen-text-wrap {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}
.screen-label {
  font-size: 12.5px;
  font-weight: 500;
  color: #1e293b;
  line-height: 1.3;
}
.screen-desc {
  font-size: 11.5px;
  font-weight: 400;
  color: #64748b;
  line-height: 1.3;
}
</style>
