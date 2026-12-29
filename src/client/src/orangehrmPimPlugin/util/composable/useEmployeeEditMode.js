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

import {ref} from 'vue';

const initialMode =
  typeof window !== 'undefined' &&
  new URLSearchParams(window.location.search).get('mode') === 'edit';

const isEditMode = ref(initialMode);

const setEditMode = (value) => {
  const next = Boolean(value);
  isEditMode.value = next;
  if (typeof window !== 'undefined') {
    const url = new URL(window.location.href);
    if (next) {
      url.searchParams.set('mode', 'edit');
    } else {
      url.searchParams.delete('mode');
    }
    window.history.replaceState({}, '', url.toString());
  }
};

export default function useEmployeeEditMode() {
  return {
    isEditMode,
    setEditMode,
  };
}
