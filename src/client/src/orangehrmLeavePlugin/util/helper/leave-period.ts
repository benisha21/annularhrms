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

import {addDays, formatDate, parseDate} from '@/core/util/helper/datefns';

export interface LeavePeriodOption {
  id: string;
  label: string;
  startDate: string;
  endDate: string;
}

const toYmd = (date: Date) => formatDate(date, 'yyyy-MM-dd') as string;

/**
 * Split a leave period into two halves. First half is the first 6 months of the period.
 * If the leave period is not longer than 6 months, only the first half is returned.
 */
export const getLeavePeriodHalves = (
  leavePeriod: {startDate: string; endDate: string} | null,
): LeavePeriodOption[] => {
  const start = parseDate(leavePeriod?.startDate ?? '');
  const end = parseDate(leavePeriod?.endDate ?? '');
  if (!start || !end) return [];

  // Leave periods starting at the end of a month should not overflow to the next month
  const lastDayOfMonth = new Date(
    start.getFullYear(),
    start.getMonth() + 7,
    0,
  ).getDate();
  const secondHalfStart = new Date(
    start.getFullYear(),
    start.getMonth() + 6,
    Math.min(start.getDate(), lastDayOfMonth),
  );

  const createHalf = (name: string, from: Date, to: Date) => {
    const startDate = toYmd(from);
    const endDate = toYmd(to);
    return {
      id: `${startDate}_${endDate}`,
      label: `${name} (${formatDate(from, 'MMM yyyy')} - ${formatDate(
        to,
        'MMM yyyy',
      )})`,
      startDate,
      endDate,
    };
  };

  if (secondHalfStart > end) {
    return [createHalf('First Half', start, end)];
  }
  return [
    createHalf('First Half', start, addDays(secondHalfStart, -1)),
    createHalf('Second Half', secondHalfStart, end),
  ];
};
