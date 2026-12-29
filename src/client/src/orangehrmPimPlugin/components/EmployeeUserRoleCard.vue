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
  <div class="emp-role-card-wrap">
    <div class="emp-role-card">
      <div class="emp-role-card-header">
        <div>
          <h6 class="emp-role-card-title">Login Account &amp; User Role</h6>
          <p class="emp-role-card-sub">
            Assign or update this employee's login credentials and screen
            permissions.
          </p>
        </div>
        <button
          v-if="!isEditing && !isLoading"
          type="button"
          class="emp-role-action-btn"
          @click="openEditor"
        >
          <span>
            {{
              existingUserId ? 'Change Role / Account' : '+ Assign Login & Role'
            }}
          </span>
        </button>
      </div>

      <div v-if="isLoading" class="emp-role-loading">
        <oxd-spinner :with-container="false" />
      </div>

      <template v-else-if="!isEditing">
        <div v-if="existingUserId" class="emp-role-summary-body">
          <div class="emp-role-grid">
            <div class="emp-role-field">
              <span class="emp-role-label">{{ $t('general.username') }}</span>
              <span class="emp-role-value">{{ currentAccount.username }}</span>
            </div>
            <div class="emp-role-field">
              <span class="emp-role-label">{{ $t('general.user_role') }}</span>
              <span class="emp-role-value">
                <span class="emp-role-pill">{{
                  currentAccount.roleLabel
                }}</span>
              </span>
            </div>
            <div class="emp-role-field">
              <span class="emp-role-label">{{ $t('general.status') }}</span>
              <span class="emp-role-value">
                <span
                  class="emp-account-status"
                  :class="currentAccount.enabled ? '--enabled' : '--disabled'"
                >
                  {{
                    currentAccount.enabled
                      ? $t('general.enabled')
                      : $t('general.disabled')
                  }}
                </span>
              </span>
            </div>
          </div>

          <role-access-preview
            :role-id="currentAccount.roleId"
            :role-details="roleDetails"
            :permission-tree="permissionTree"
          />
        </div>
        <div v-else class="emp-role-empty">
          No login account or user role is assigned to this employee yet. Click
          <strong>Assign Login &amp; Role</strong> to create access credentials.
        </div>
      </template>

      <oxd-form
        v-else
        :loading="isSaving"
        class="emp-role-form"
        @submit-valid="onSave"
      >
        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="form.role"
                type="select"
                :label="$t('general.user_role')"
                :rules="rules.role"
                :options="userRoles"
                required
              />
            </oxd-grid-item>
            <oxd-grid-item>
              <oxd-input-field
                v-model="form.status"
                type="select"
                :label="$t('general.status')"
                :rules="rules.status"
                :options="userStatuses"
                required
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <role-access-preview
          :role-id="form.role?.id"
          :role-details="roleDetails"
          :permission-tree="permissionTree"
        />

        <oxd-form-row>
          <oxd-grid :cols="2" class="orangehrm-full-width-grid">
            <oxd-grid-item>
              <oxd-input-field
                v-model="form.username"
                :label="$t('general.username')"
                :rules="rules.username"
                required
                autocomplete="off"
              />
            </oxd-grid-item>
            <oxd-grid-item v-if="existingUserId">
              <oxd-input-field
                v-model="form.changePassword"
                type="checkbox"
                value="true"
                :true-value="true"
                :false-value="false"
                option-label="Yes"
                :label="$t('general.change_password_question')"
              />
            </oxd-grid-item>
          </oxd-grid>
        </oxd-form-row>

        <password-input
          v-if="!existingUserId || form.changePassword"
          v-model:password="form.password"
          v-model:passwordConfirm="form.passwordConfirm"
          :is-password-required="isPasswordRequired"
        />

        <oxd-divider />
        <oxd-form-actions>
          <required-text />
          <oxd-button
            type="button"
            display-type="ghost"
            :label="$t('general.cancel')"
            @click="cancelEditor"
          />
          <submit-button />
        </oxd-form-actions>
      </oxd-form>
    </div>
  </div>
</template>

<script>
import {ref} from 'vue';
import {OxdSpinner, promiseDebounce} from '@ohrm/oxd';
import {APIService} from '@/core/util/services/api.service';
import PasswordInput from '@/core/components/inputs/PasswordInput';
import RoleAccessPreview from '@/orangehrmAdminPlugin/components/RoleAccessPreview.vue';
import {
  required,
  shouldNotExceedCharLength,
  shouldNotLessThanCharLength,
} from '@/core/util/validation/rules';

export default {
  name: 'EmployeeUserRoleCard',
  components: {
    'oxd-spinner': OxdSpinner,
    'password-input': PasswordInput,
    'role-access-preview': RoleAccessPreview,
  },
  props: {
    empNumber: {
      type: [String, Number],
      required: true,
    },
    userRoles: {
      type: Array,
      default: () => [],
    },
    roleDetails: {
      type: Array,
      default: () => [],
    },
    permissionTree: {
      type: Array,
      default: () => [],
    },
    isPasswordRequired: {
      type: Boolean,
      default: true,
    },
  },
  setup(props) {
    const http = new APIService(
      window.appGlobal.baseUrl,
      '/api/v2/admin/users',
    );
    http.setIgnorePath('/api/v2/admin/validation/user-name');

    const isLoading = ref(false);
    const isSaving = ref(false);
    const isEditing = ref(false);
    const existingUserId = ref(null);

    const currentAccount = ref({
      username: '',
      roleId: null,
      roleLabel: '',
      enabled: true,
    });

    const form = ref({
      username: '',
      role: null,
      status: null,
      changePassword: false,
      password: '',
      passwordConfirm: '',
    });

    return {
      http,
      isLoading,
      isSaving,
      isEditing,
      existingUserId,
      currentAccount,
      form,
      empNumberInt: Number(props.empNumber),
    };
  },
  data() {
    return {
      userStatuses: [
        {id: 1, label: this.$t('general.enabled')},
        {id: 2, label: this.$t('general.disabled')},
      ],
      rules: {
        role: [required],
        status: [required],
        username: [
          required,
          shouldNotLessThanCharLength(5),
          shouldNotExceedCharLength(40),
          promiseDebounce(this.validateUserName, 500),
        ],
      },
    };
  },
  beforeMount() {
    this.fetchEmployeeAccount();
  },
  methods: {
    fetchEmployeeAccount() {
      this.isLoading = true;
      return this.http
        .getAll({empNumber: this.empNumberInt, limit: 1})
        .then(({data}) => {
          const item = Array.isArray(data?.data) ? data.data[0] : null;
          if (item) {
            this.existingUserId = item.id;
            const matchedOption = this.userRoles.find(
              (r) => Number(r.id) === Number(item.userRole?.id),
            );
            this.currentAccount = {
              username: item.userName,
              roleId: item.userRole?.id || null,
              roleLabel:
                matchedOption?.label ||
                item.userRole?.displayName ||
                item.userRole?.name ||
                '—',
              enabled: Boolean(item.status),
            };
          } else {
            this.existingUserId = null;
            this.currentAccount = {
              username: '',
              roleId: null,
              roleLabel: '',
              enabled: true,
            };
          }
        })
        .finally(() => {
          this.isLoading = false;
        });
    },
    openEditor() {
      const matchedRole =
        this.userRoles.find(
          (r) => Number(r.id) === Number(this.currentAccount.roleId),
        ) || null;
      this.form = {
        username: this.currentAccount.username || '',
        role: matchedRole,
        status: this.currentAccount.enabled
          ? this.userStatuses[0]
          : this.userStatuses[1],
        changePassword: false,
        password: '',
        passwordConfirm: '',
      };
      this.isEditing = true;
    },
    cancelEditor() {
      this.isEditing = false;
    },
    validateUserName(value) {
      return new Promise((resolve) => {
        if (!value || !String(value).trim()) {
          resolve(true);
          return;
        }
        const params = {userName: String(value).trim()};
        if (this.existingUserId) {
          params.userId = this.existingUserId;
        }
        this.http
          .request({
            method: 'GET',
            url: '/api/v2/admin/validation/user-name',
            params,
          })
          .then((response) => {
            const {data} = response.data;
            resolve(
              data.valid === true ? true : this.$t('general.already_exists'),
            );
          });
      });
    },
    onSave() {
      this.isSaving = true;
      const basePayload = {
        username: String(this.form.username || '').trim(),
        password: this.form.password || '',
        status: this.form.status?.id === 1,
        userRoleId: Number(this.form.role?.id),
        empNumber: this.empNumberInt,
      };
      const req = this.existingUserId
        ? this.http.update(this.existingUserId, {
            ...basePayload,
            changePassword: Boolean(this.form.changePassword),
          })
        : this.http.create(basePayload);

      req
        .then(() => {
          return this.existingUserId
            ? this.$toast.updateSuccess()
            : this.$toast.saveSuccess();
        })
        .then(() => {
          this.isEditing = false;
          return this.fetchEmployeeAccount();
        })
        .finally(() => {
          this.isSaving = false;
        });
    },
  },
};
</script>

<style lang="scss" scoped>
.emp-role-card-wrap {
  margin-top: 1.25rem;
}

.emp-role-card {
  background: #fafbfc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 1.1rem 1.25rem;
}

.emp-role-card-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid #e2e8f0;
}

.emp-role-card-title {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: #1e293b;
}

.emp-role-card-sub {
  margin: 0.15rem 0 0;
  font-size: 12px;
  color: #64748b;
}

.emp-role-action-btn {
  display: inline-flex;
  align-items: center;
  padding: 0.36rem 0.85rem;
  border-radius: 7px;
  border: 1px solid #bae6fd;
  background: #f0f9ff;
  color: #0284c7;
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s ease;

  &:hover {
    background: #e0f2fe;
    border-color: #7dd3fc;
  }
}

.emp-role-loading {
  display: flex;
  justify-content: center;
  padding: 1.25rem 0;
}

.emp-role-summary-body {
  padding-top: 0.9rem;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.emp-role-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1rem;

  @media (max-width: 768px) {
    grid-template-columns: 1fr;
  }
}

.emp-role-field {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.emp-role-label {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
}

.emp-role-value {
  font-size: 13.5px;
  font-weight: 500;
  color: #0f172a;
}

.emp-role-pill {
  display: inline-block;
  background: #e0f2fe;
  color: #0369a1;
  border: 1px solid #bae6fd;
  border-radius: 6px;
  padding: 0.14rem 0.55rem;
  font-size: 12.5px;
  font-weight: 500;
}

.emp-account-status {
  display: inline-block;
  border-radius: 999px;
  padding: 0.14rem 0.6rem;
  font-size: 12px;
  font-weight: 500;

  &.--enabled {
    background: #ecfdf5;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }

  &.--disabled {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }
}

.emp-role-empty {
  padding-top: 0.9rem;
  font-size: 13px;
  color: #475569;
}

.emp-role-form {
  padding-top: 0.9rem;
}
</style>
