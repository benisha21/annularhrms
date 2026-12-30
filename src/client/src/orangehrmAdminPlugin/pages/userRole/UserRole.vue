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
  <div class="adm-page">
    <!-- Executive Header Banner Card -->
    <div class="adm-hero">
      <div class="adm-hero-accent"></div>

      <div class="adm-hero-main">
        <div class="adm-hero-brand">
          <div class="adm-hero-badge">
            <oxd-icon name="shield-lock-fill" />
          </div>
          <div>
            <div class="adm-title-row">
              <h2 class="adm-page-title">User Roles</h2>
              <span class="adm-total-pill">{{ total }} Total</span>
            </div>
            <p class="adm-page-sub">
              Create custom roles and choose the exact modules and screens each
              role can access
            </p>
          </div>
        </div>

        <div class="adm-hero-actions">
          <div class="adm-quick-search">
            <oxd-icon name="search" class="adm-search-icon" />
            <input
              v-model="searchQuery"
              type="text"
              class="adm-search-input"
              placeholder="Search role or module..."
            />
            <button
              v-if="searchQuery"
              type="button"
              class="adm-search-clear"
              title="Clear search"
              @click="searchQuery = ''"
            >
              &times;
            </button>
          </div>

          <button type="button" class="adm-btn --primary" @click="openCreate">
            <oxd-icon name="plus" class="adm-plus-icon" />
            <span>Add Role</span>
          </button>
        </div>
      </div>

      <!-- Summary Metrics Strip -->
      <div class="adm-hero-footer">
        <div class="adm-metric-chips">
          <div class="adm-metric-chip">
            <span class="adm-metric-dot --sky"></span>
            <span class="adm-metric-label">Custom Roles:</span>
            <span class="adm-metric-val">{{ customRolesCount }}</span>
          </div>
          <div class="adm-metric-chip">
            <span class="adm-metric-dot --emerald"></span>
            <span class="adm-metric-label">Assigned Users:</span>
            <span class="adm-metric-val">{{ assignedUsersCount }}</span>
          </div>
          <div class="adm-metric-chip">
            <span class="adm-metric-dot --indigo"></span>
            <span class="adm-metric-label">Available Screens:</span>
            <span class="adm-metric-val">
              {{ totalScreensCount }} across {{ permissionTree.length }} modules
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Roles Table Card -->
    <div class="adm-table-card">
      <div v-if="checkedIds.length > 0" class="adm-selection-bar">
        <div class="adm-toolbar-left">
          <span class="adm-count-pill --selected">
            {{ checkedIds.length }} Selected
          </span>
          <span class="adm-selection-hint">
            Unused custom roles ready to delete
          </span>
        </div>
        <div class="adm-selection-actions">
          <button type="button" class="adm-link-btn" @click="checkedIds = []">
            Clear selection
          </button>
          <button
            type="button"
            class="adm-btn --danger"
            @click="onClickDeleteSelected"
          >
            <oxd-icon name="trash" class="adm-btn-icon" />
            <span>Delete Selected</span>
          </button>
        </div>
      </div>

      <div v-if="isLoading" class="adm-loading-box">
        <oxd-loading-spinner />
      </div>

      <div v-else-if="filteredRows.length === 0" class="adm-empty-box">
        <div class="adm-empty-icon">
          <oxd-icon name="shield-lock" />
        </div>
        <p class="adm-empty-title">
          {{
            searchQuery
              ? 'No matching roles found'
              : 'No custom roles added yet'
          }}
        </p>
        <p class="adm-empty-sub">
          {{
            searchQuery
              ? 'Try clearing your search term to view all defined roles.'
              : 'Click "+ Add Role" above to define role permissions across modules.'
          }}
        </p>
        <button
          v-if="searchQuery"
          type="button"
          class="adm-btn --outline"
          @click="searchQuery = ''"
        >
          Clear Search
        </button>
        <button
          v-else
          type="button"
          class="adm-btn --primary"
          @click="openCreate"
        >
          <oxd-icon name="plus" class="adm-plus-icon" />
          <span>Add Role</span>
        </button>
      </div>

      <div v-else class="adm-table-scroll">
        <table class="adm-table">
          <thead>
            <tr>
              <th class="adm-th-check">
                <input
                  type="checkbox"
                  class="adm-checkbox"
                  :checked="allSelectableChecked"
                  :disabled="selectableRowIds.length === 0"
                  aria-label="Select all deletable roles"
                  @change="toggleSelectAll"
                />
              </th>
              <th>Role Name</th>
              <th class="adm-th-type">Type</th>
              <th>Screen Access</th>
              <th class="adm-th-users">Users</th>
              <th class="adm-th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in filteredRows"
              :key="row.id"
              class="adm-tr"
              :class="{
                '--clickable': !row.isPredefined,
                '--checked': checkedIds.includes(row.id),
              }"
              @click="!row.isPredefined && openEdit(row)"
            >
              <td class="adm-td-check" @click.stop>
                <input
                  v-if="row.isSelectable"
                  type="checkbox"
                  class="adm-checkbox"
                  :checked="checkedIds.includes(row.id)"
                  :aria-label="`Select ${row.displayName}`"
                  @change="toggleRowSelect(row.id)"
                />
              </td>
              <td class="adm-td-name">
                <span class="adm-role-name">{{ row.displayName }}</span>
              </td>
              <td class="adm-td-type">
                <span
                  class="adm-type-pill"
                  :class="row.isPredefined ? '--system' : '--custom'"
                >
                  {{ row.isPredefined ? 'System' : 'Custom' }}
                </span>
              </td>
              <td class="adm-td-access">
                <div class="adm-access-chips">
                  <span
                    v-for="(chip, idx) in row.accessChips"
                    :key="idx"
                    class="adm-access-chip"
                    :class="{'--all': chip.isAll}"
                  >
                    <span class="adm-access-mod">{{ chip.module }}</span>
                    <span v-if="chip.detail" class="adm-access-detail">
                      {{ chip.detail }}
                    </span>
                  </span>
                </div>
              </td>
              <td class="adm-td-users">
                <span class="adm-users-pill">
                  {{ row.userCount }}
                </span>
              </td>
              <td class="adm-td-actions" @click.stop>
                <div v-if="!row.isPredefined" class="adm-row-actions">
                  <button
                    type="button"
                    class="adm-icon-act"
                    title="Edit Role"
                    @click="openEdit(row)"
                  >
                    <oxd-icon name="pencil-fill" />
                  </button>
                  <button
                    type="button"
                    class="adm-icon-act --danger"
                    title="Delete Role"
                    @click="onDeleteOne(row)"
                  >
                    <oxd-icon name="trash" />
                  </button>
                </div>
                <span v-else class="adm-locked-hint">Protected</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="!isLoading && filteredRows.length > 0"
        class="adm-table-footer"
      >
        <span class="adm-footer-summary">
          Showing {{ filteredRows.length }} of {{ total }}
          {{ total === 1 ? 'role' : 'roles' }}
        </span>
      </div>
    </div>

    <!-- Create / Edit Role Modal -->
    <oxd-dialog
      v-if="showModal"
      :style="{width: '94%', maxWidth: '840px'}"
      @update:show="showModal = false"
    >
      <div class="adm-modal-header">
        <div>
          <h4 class="adm-modal-title">
            {{ editingId ? 'Edit User Role' : 'Add User Role' }}
          </h4>
          <p class="modal-subtitle">
            Select the exact modules and screens this role can view and manage.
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
          <div class="scope-box">
            <div>
              <p class="role-section-title">Employee Data Scope</p>
              <span class="permissions-counter">
                Choose whether this role sees only assigned Reporting Manager
                team members or all company employees
              </span>
            </div>
            <div class="scope-options">
              <label
                class="scope-pill"
                :class="{'--active': form.employeeScope === 'team'}"
              >
                <input
                  v-model="form.employeeScope"
                  type="radio"
                  value="team"
                  class="scope-radio"
                />
                <span>Assigned Team Only (Reporting Manager)</span>
              </label>
              <label
                class="scope-pill"
                :class="{'--active': form.employeeScope === 'all'}"
              >
                <input
                  v-model="form.employeeScope"
                  type="radio"
                  value="all"
                  class="scope-radio"
                />
                <span>All Company Employees (HR / Admin)</span>
              </label>
            </div>
          </div>
        </oxd-form-row>

        <oxd-form-row>
          <div class="permissions-toolbar">
            <div>
              <p class="role-section-title">Screen Access Permissions</p>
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

    <oxd-dialog
      v-if="showReassignModal"
      :style="{width: '92%', maxWidth: '460px'}"
      @update:show="showReassignModal = false"
    >
      <div class="adm-reassign-modal">
        <h6 class="adm-reassign-title">Reassign Users &amp; Delete Role</h6>
        <p class="adm-reassign-desc">
          Role <strong>{{ reassignTargetRole?.displayName }}</strong> currently
          has <strong>{{ reassignTargetRole?.userCount }}</strong> assigned
          user(s). Choose a replacement role for those accounts before deleting:
        </p>
        <div class="adm-reassign-field">
          <label class="adm-reassign-label">Replacement Role</label>
          <select v-model="reassignRoleId" class="adm-reassign-select">
            <option
              v-for="opt in reassignOptions"
              :key="opt.id"
              :value="opt.id"
            >
              {{ opt.label }}
            </option>
          </select>
        </div>
        <div class="adm-reassign-actions">
          <oxd-button
            display-type="ghost"
            label="Cancel"
            @click="showReassignModal = false"
          />
          <oxd-button
            display-type="danger"
            label="Reassign &amp; Delete"
            @click="confirmReassignDelete"
          />
        </div>
      </div>
    </oxd-dialog>
  </div>
</template>

<script>
import {computed, ref} from 'vue';
import {OxdDialog, OxdIcon, OxdSpinner} from '@ohrm/oxd';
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
    'oxd-icon': OxdIcon,
    'oxd-loading-spinner': OxdSpinner,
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
    const searchQuery = ref('');
    const checkedIds = ref([]);
    const showModal = ref(false);
    const editingId = ref(null);
    const isSaving = ref(false);
    const deleteDialog = ref(null);
    const showReassignModal = ref(false);
    const reassignTargetRole = ref(null);
    const reassignRoleId = ref(2);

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
      employeeScope: 'team',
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

    const buildAccessChips = (item) => {
      if (item.isPredefined) {
        return [
          {
            module:
              item.name === 'Admin'
                ? 'All Modules & Screens'
                : 'ESS Self-Service',
            detail: '',
            isAll: item.name === 'Admin',
          },
        ];
      }
      const screens = item.screens || [];
      if (screens.length === 0) {
        return [{module: 'Dashboard Only', detail: '', isAll: false}];
      }
      const chips = [];
      props.permissionTree.forEach((mod) => {
        const picked = (mod.screens || []).filter((s) =>
          screens.includes(s.key),
        );
        if (picked.length === 0) return;
        if (picked.length === mod.screens.length) {
          chips.push({
            module: mod.label,
            detail: 'All',
            isAll: true,
          });
        } else {
          chips.push({
            module: mod.label,
            detail: picked.map((s) => s.label).join(', '),
            isAll: false,
          });
        }
      });
      return chips;
    };

    const {total, response, isLoading, execQuery} = usePaginate(http, {
      normalizer: (data) =>
        data.map((item) => {
          const accessChips = buildAccessChips(item);
          return {
            ...item,
            typeLabel: item.isPredefined ? 'System' : 'Custom',
            accessChips,
            modulesLabel: accessChips
              .map((c) => (c.detail ? `${c.module} ${c.detail}` : c.module))
              .join(' '),
            isSelectable: !item.isPredefined,
          };
        }),
    });

    const rows = computed(() => response.value?.data || []);

    const filteredRows = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      if (!q) return rows.value;
      return rows.value.filter(
        (r) =>
          String(r.displayName || '')
            .toLowerCase()
            .includes(q) ||
          String(r.modulesLabel || '')
            .toLowerCase()
            .includes(q) ||
          String(r.typeLabel || '')
            .toLowerCase()
            .includes(q),
      );
    });

    const customRolesCount = computed(
      () => rows.value.filter((r) => !r.isPredefined).length,
    );

    const assignedUsersCount = computed(() =>
      rows.value.reduce((sum, r) => sum + (Number(r.userCount) || 0), 0),
    );

    const selectableRowIds = computed(() =>
      filteredRows.value.filter((r) => r.isSelectable).map((r) => r.id),
    );

    const allSelectableChecked = computed(
      () =>
        selectableRowIds.value.length > 0 &&
        selectableRowIds.value.every((id) => checkedIds.value.includes(id)),
    );

    const toggleSelectAll = (event) => {
      if (event.target.checked) {
        checkedIds.value = [...selectableRowIds.value];
      } else {
        checkedIds.value = [];
      }
    };

    const toggleRowSelect = (id) => {
      const idx = checkedIds.value.indexOf(id);
      if (idx === -1) {
        checkedIds.value.push(id);
      } else {
        checkedIds.value.splice(idx, 1);
      }
    };

    const openCreate = () => {
      editingId.value = null;
      form.value = {
        displayName: '',
        employeeScope: 'team',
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
        employeeScope: item.employeeScope === 'all' ? 'all' : 'team',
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
        employeeScope: form.value.employeeScope || 'team',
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

    const reassignOptions = computed(() => {
      const targetId = reassignTargetRole.value?.id;
      const customOpts = rows.value
        .filter((r) => !r.isPredefined && r.id !== targetId)
        .map((r) => ({id: r.id, label: r.displayName}));
      return [{id: 2, label: 'ESS (Default Employee Access)'}, ...customOpts];
    });

    const onDeleteOne = (item) => {
      if (item.isPredefined) {
        toast.cannotDelete();
        return;
      }
      if (item.userCount > 0) {
        reassignTargetRole.value = item;
        reassignRoleId.value = 2;
        showReassignModal.value = true;
        return;
      }
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids: [item.id]})
            .then(() => {
              checkedIds.value = [];
              toast.deleteSuccess();
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    const confirmReassignDelete = () => {
      const item = reassignTargetRole.value;
      if (!item) return;
      isLoading.value = true;
      showReassignModal.value = false;
      http
        .deleteAll({
          ids: [item.id],
          reassignRoleId: reassignRoleId.value || 2,
        })
        .then(() => {
          checkedIds.value = [];
          toast.deleteSuccess();
          execQuery();
        })
        .finally(() => {
          isLoading.value = false;
        });
    };

    const onClickDeleteSelected = () => {
      const ids = [...checkedIds.value];
      if (ids.length === 0) {
        toast.cannotDelete();
        return;
      }
      deleteDialog.value.showDialog().then((confirmation) => {
        if (confirmation === 'ok') {
          isLoading.value = true;
          http
            .deleteAll({ids, reassignRoleId: 2})
            .then(() => {
              checkedIds.value = [];
              toast.deleteSuccess();
              execQuery();
            })
            .finally(() => {
              isLoading.value = false;
            });
        }
      });
    };

    return {
      searchQuery,
      filteredRows,
      customRolesCount,
      assignedUsersCount,
      selectableRowIds,
      allSelectableChecked,
      toggleSelectAll,
      toggleRowSelect,
      isLoading,
      total,
      checkedIds,
      showModal,
      editingId,
      isSaving,
      form,
      rules,
      deleteDialog,
      showReassignModal,
      reassignTargetRole,
      reassignRoleId,
      reassignOptions,
      confirmReassignDelete,
      totalScreensCount,
      selectedScreensCount,
      countSelectedInModule,
      isModuleFullySelected,
      toggleModuleAll,
      selectAllScreens,
      openCreate,
      openEdit,
      onSave,
      onDeleteOne,
      onClickDeleteSelected,
    };
  },
};
</script>

<style lang="scss" scoped>
.adm-page {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 0.25rem 0 1.5rem;
  font-family: $oxd-font-family;
}

.adm-hero {
  background: linear-gradient(180deg, #f8fbff 0%, #ffffff 68%);
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}

.adm-hero-accent {
  height: 4px;
  width: 100%;
  background: linear-gradient(90deg, #0369a1 0%, #0284c7 52%, #38bdf8 100%);
}

.adm-hero-main {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1.15rem 1.35rem;
}

.adm-hero-brand {
  display: flex;
  align-items: center;
  gap: 0.9rem;
  flex: 1 1 320px;
  min-width: 0;
}

.adm-hero-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
  color: #ffffff;
  font-size: 1.15rem;
  flex-shrink: 0;
  box-shadow: 0 4px 10px rgba(2, 132, 199, 0.22);
}

::v-deep(.adm-hero-badge .oxd-icon) {
  color: #ffffff !important;
  font-size: 1.15rem;
}

.adm-title-row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

.adm-page-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
  color: #0f172a;
  letter-spacing: -0.01em;
}

.adm-total-pill {
  display: inline-flex;
  align-items: center;
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.14rem 0.55rem;
  border-radius: 999px;
  background-color: #e0f2fe;
  color: #0369a1;
  font-variant-numeric: tabular-nums;
}

.adm-page-sub {
  margin: 0.2rem 0 0;
  font-size: 12.5px;
  font-weight: 400;
  color: #64748b;
}

.adm-hero-actions {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 0.55rem;
  flex-shrink: 0;

  @media (max-width: 640px) {
    width: 100%;
    flex-wrap: wrap;
  }
}

.adm-quick-search {
  position: relative;
  display: inline-flex;
  align-items: center;
  width: 240px;
  background-color: #ffffff;
  border: 1px solid #cbd5e1;
  border-radius: 9px;
  padding: 0 0.7rem;
  height: 38px;
  transition: all 0.15s ease;

  &:focus-within {
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
  }

  @media (max-width: 640px) {
    width: 100%;
  }
}

.adm-search-icon {
  font-size: 0.85rem;
  color: #94a3b8;
  margin-right: 0.45rem;
  flex-shrink: 0;
}

.adm-search-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-family: $oxd-font-family;
  font-size: 13px;
  color: #0f172a;

  &::placeholder {
    color: #94a3b8;
  }
}

.adm-search-clear {
  border: none;
  background: transparent;
  color: #94a3b8;
  font-size: 1rem;
  line-height: 1;
  cursor: pointer;
  padding: 0 0.15rem;

  &:hover {
    color: #475569;
  }
}

.adm-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  height: 38px;
  padding: 0 0.95rem;
  border-radius: 9px;
  font-family: $oxd-font-family;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;
  white-space: nowrap;

  &.--outline {
    background-color: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;

    &:hover {
      border-color: #bae6fd;
      background-color: #f0f9ff;
      color: #0284c7;
    }
  }

  &.--primary {
    background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
    border: 1px solid #0284c7;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25);

    &:hover {
      background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
      border-color: #0369a1;
    }
  }

  &.--danger {
    height: 32px;
    padding: 0 0.75rem;
    background-color: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    font-size: 12.5px;

    &:hover {
      background-color: #fee2e2;
    }
  }
}

::v-deep(.adm-btn.--primary .oxd-icon),
::v-deep(.adm-plus-icon) {
  color: #ffffff !important;
  font-size: 0.9rem;
}

.adm-btn-icon {
  font-size: 0.78rem;
}

.adm-hero-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 1.35rem;
  background-color: #ffffff;
  border-top: 1px solid #f1f5f9;
}

.adm-metric-chips {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem;
}

.adm-metric-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.7rem;
  border-radius: 999px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  font-size: 12px;
}

.adm-metric-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;

  &.--sky {
    background-color: #0ea5e9;
  }
  &.--emerald {
    background-color: #10b981;
  }
  &.--indigo {
    background-color: #6366f1;
  }
}

.adm-metric-label {
  color: #64748b;
  font-weight: 400;
}

.adm-metric-val {
  color: #0f172a;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.adm-table-card {
  background-color: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
  overflow: hidden;
}

.adm-selection-bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.75rem 1.35rem;
  background-color: #f0f9ff;
  border-bottom: 1px solid #bae6fd;
}

.adm-toolbar-left,
.adm-selection-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
}

.adm-selection-hint {
  font-size: 12.5px;
  color: #0369a1;
}

.adm-count-pill {
  font-size: 11.5px;
  font-weight: 600;
  padding: 0.18rem 0.6rem;
  border-radius: 999px;

  &.--selected {
    background-color: #0284c7;
    color: #ffffff;
  }
}

.adm-link-btn {
  border: none;
  background: transparent;
  font-family: $oxd-font-family;
  font-size: 12.5px;
  font-weight: 500;
  color: #0284c7;
  cursor: pointer;
  padding: 0;

  &:hover {
    text-decoration: underline;
  }
}

.adm-loading-box,
.adm-empty-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3.5rem 1rem;
  text-align: center;
}

.adm-empty-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background-color: #f0f9ff;
  color: #0284c7;
  font-size: 1.35rem;
  margin-bottom: 0.75rem;
}

.adm-empty-title {
  margin: 0;
  font-size: 14.5px;
  font-weight: 600;
  color: #0f172a;
}

.adm-empty-sub {
  margin: 0.25rem 0 1rem;
  font-size: 12.5px;
  color: #64748b;
}

.adm-table-scroll {
  width: 100%;
  overflow-x: auto;
}

.adm-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-family: $oxd-font-family;

  thead th {
    padding: 0.8rem 1rem;
    background-color: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    font-size: 11.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
    white-space: nowrap;
  }

  tbody td {
    padding: 0.9rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: #1e293b;
    vertical-align: middle;
  }

  tbody tr:last-child td {
    border-bottom: none;
  }
}

.adm-th-check,
.adm-td-check {
  width: 44px;
  text-align: center;
}

.adm-th-type,
.adm-td-type {
  width: 110px;
}

.adm-th-users,
.adm-td-users {
  width: 90px;
  text-align: center;
}

.adm-th-actions,
.adm-td-actions {
  width: 110px;
  text-align: right;
}

.adm-tr {
  transition: background-color 0.14s ease, box-shadow 0.14s ease;

  &.--clickable {
    cursor: pointer;
  }

  &:hover {
    background-color: #f8fbff;
    box-shadow: inset 3px 0 0 #0284c7;

    .adm-role-name {
      color: #0284c7;
    }
  }

  &.--checked {
    background-color: #f0f9ff;
    box-shadow: inset 3px 0 0 #0284c7;
  }
}

.adm-checkbox {
  width: 15px;
  height: 15px;
  accent-color: #0284c7;
  cursor: pointer;
}

.adm-role-name {
  font-size: 13.5px;
  font-weight: 600;
  color: #0f172a;
  transition: color 0.14s ease;
}

.adm-type-pill {
  display: inline-flex;
  align-items: center;
  font-size: 11.5px;
  font-weight: 500;
  padding: 0.2rem 0.6rem;
  border-radius: 999px;

  &.--custom {
    background-color: #f0f9ff;
    color: #0369a1;
    border: 1px solid #bae6fd;
  }

  &.--system {
    background-color: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
  }
}

.adm-access-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.adm-access-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.2rem 0.55rem;
  border-radius: 7px;
  background-color: #f8fafc;
  border: 1px solid #e2e8f0;
  font-size: 12px;

  &.--all {
    background-color: #ecfdf5;
    border-color: #bbf7d0;

    .adm-access-mod {
      color: #15803d;
    }
    .adm-access-detail {
      color: #059669;
    }
  }
}

.adm-access-mod {
  font-weight: 600;
  color: #0f172a;
}

.adm-access-detail {
  color: #64748b;
  font-weight: 400;
}

.adm-users-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  height: 24px;
  padding: 0 0.5rem;
  border-radius: 999px;
  background-color: #f1f5f9;
  color: #334155;
  font-size: 12px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.adm-row-actions {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.35rem;
}

.adm-icon-act {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid #e2e8f0;
  background-color: #f8fafc;
  color: #475569;
  cursor: pointer;
  transition: all 0.14s ease;

  &:hover {
    background-color: #f0f9ff;
    border-color: #bae6fd;
    color: #0284c7;
  }

  &.--danger:hover {
    background-color: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
  }
}

.adm-locked-hint {
  font-size: 12px;
  color: #94a3b8;
}

.adm-table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.8rem 1.35rem;
  background-color: #ffffff;
  border-top: 1px solid #e2e8f0;
}

.adm-footer-summary {
  font-size: 12.5px;
  color: #64748b;
}

/* Modal */
.adm-modal-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding-bottom: 0.25rem;
}

.adm-modal-title {
  margin: 0;
  font-size: 17px;
  font-weight: 600;
  color: #0f172a;
}

.modal-subtitle {
  margin: 0.2rem 0 0;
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
  font-weight: 600;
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
  color: #0284c7;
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
  border-radius: 10px;
  background: #f8fafc;
  padding: 0.8rem;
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
  font-weight: 600;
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
  border-radius: 7px;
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
  accent-color: #0284c7;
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

.scope-box {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  padding: 0.75rem 0.9rem;
  border-radius: 10px;
  border: 1px solid #e2e8f0;
  background-color: #f8fafc;
}

.scope-options {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.scope-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.4rem 0.85rem;
  border-radius: 999px;
  border: 1px solid #cbd5e1;
  background-color: #ffffff;
  color: #334155;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;

  &.--active {
    border-color: #0284c7;
    background-color: #e0f2fe;
    color: #0369a1;
  }
}

.scope-radio {
  accent-color: #0284c7;
}

.adm-reassign-modal {
  padding: 0.4rem 0.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.adm-reassign-title {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: #0f172a;
}

.adm-reassign-desc {
  margin: 0;
  font-size: 13px;
  color: #475569;
  line-height: 1.5;
}

.adm-reassign-field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.adm-reassign-label {
  font-size: 12px;
  font-weight: 600;
  color: #334155;
}

.adm-reassign-select {
  height: 38px;
  padding: 0 0.7rem;
  border-radius: 8px;
  border: 1px solid #cbd5e1;
  font-size: 13px;
  color: #0f172a;
  background-color: #ffffff;
}

.adm-reassign-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.6rem;
  margin-top: 0.25rem;
}
</style>
