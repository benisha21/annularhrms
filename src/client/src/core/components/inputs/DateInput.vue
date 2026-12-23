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
  <oxd-input-field
    type="date"
    :placeholder="userDateFormat"
    :day-attributes="attributes"
    :events="events"
    :display-format="jsDateFormat"
    :locale="locale"
    @select-year="onSelectYear"
  />
</template>

<script>
import {onBeforeMount, reactive, toRefs} from 'vue';
import {APIService} from '@ohrm/core/util/services/api.service';
import {
  startOfYear,
  endOfYear,
  formatDate,
  parseDate,
} from '@ohrm/core/util/helper/datefns';
import useDateFormat from '@/core/util/composable/useDateFormat';
import useLocale from '@/core/util/composable/useLocale';

let workweekPromise = null;
const holidaysPromises = new Map();

const responseValidator = (status) => {
  return (status >= 200 && status < 300) || status === 403;
};

const getWorkweekCached = (http) => {
  if (!workweekPromise) {
    workweekPromise = http
      .request({
        method: 'GET',
        url: '/api/v2/leave/workweek',
        params: {
          model: 'indexed',
        },
        validateStatus: responseValidator,
      })
      .then(({data}) => data?.data || null)
      .catch(() => {
        workweekPromise = null;
        return null;
      });
  }
  return workweekPromise;
};

const getHolidaysCached = (http, fromDate, toDate) => {
  const key = `${fromDate}:${toDate}`;
  if (!holidaysPromises.has(key)) {
    const req = http
      .request({
        method: 'GET',
        url: '/api/v2/leave/holidays',
        params: {
          fromDate,
          toDate,
        },
        validateStatus: responseValidator,
      })
      .then(({data}) => (Array.isArray(data?.data) ? data.data : []))
      .catch(() => {
        holidaysPromises.delete(key);
        return [];
      });
    holidaysPromises.set(key, req);
  }
  return holidaysPromises.get(key);
};

export default {
  name: 'DateInput',
  setup() {
    const state = reactive({
      attributes: [],
      events: [],
    });
    const http = new APIService(window.appGlobal.baseUrl, '');
    const {jsDateFormat, userDateFormat} = useDateFormat();
    const {locale} = useLocale();

    const fetchWorkWeek = async () => {
      const workweekData = await getWorkweekCached(http);
      if (workweekData) {
        state.attributes = Object.keys(workweekData).map((i) => {
          return {
            index: parseInt(i),
            class:
              workweekData[i] === 8
                ? '--non-working-day'
                : workweekData[i] === 4
                ? '--working-day-half'
                : '',
          };
        });
      }
    };

    const fetchEvents = async (fromDate, toDate) => {
      const holidaysData = await getHolidaysCached(http, fromDate, toDate);
      state.events = holidaysData.map((event) => {
        return {
          date: parseDate(event.date, 'yyyy-MM-dd'),
          type: event.name,
          class: event.length === 0 ? '--holiday-full' : '--holiday-half',
        };
      });
    };

    const onSelectYear = async ({year}) => {
      const now = new Date().setFullYear(year);
      const fromDate = formatDate(startOfYear(now), 'yyyy-MM-dd');
      const endDate = formatDate(endOfYear(now), 'yyyy-MM-dd');
      fetchEvents(fromDate, endDate);
    };

    onBeforeMount(async () => {
      await fetchWorkWeek();
      await onSelectYear({year: new Date().getFullYear()});
    });

    return {
      jsDateFormat,
      userDateFormat,
      ...toRefs(state),
      onSelectYear,
      locale,
    };
  },
};
</script>
