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

import {getLeavePeriodHalves} from '../leave-period';

const dates = (startDate: string, endDate: string) =>
  getLeavePeriodHalves({startDate, endDate}).map((half) => [
    half.startDate,
    half.endDate,
  ]);

describe('orangehrmLeavePlugin/util/helper/leave-period', () => {
  test('January - December', () => {
    expect(dates('2026-01-01', '2026-12-31')).toStrictEqual([
      ['2026-01-01', '2026-06-30'],
      ['2026-07-01', '2026-12-31'],
    ]);
  });

  test('April - March', () => {
    expect(dates('2026-04-01', '2027-03-31')).toStrictEqual([
      ['2026-04-01', '2026-09-30'],
      ['2026-10-01', '2027-03-31'],
    ]);
  });

  test('period starts at the end of a month', () => {
    expect(dates('2026-08-31', '2027-08-30')).toStrictEqual([
      ['2026-08-31', '2027-02-27'],
      ['2027-02-28', '2027-08-30'],
    ]);
  });

  test('extended and short periods', () => {
    expect(dates('2026-01-01', '2027-03-31')).toStrictEqual([
      ['2026-01-01', '2026-06-30'],
      ['2026-07-01', '2027-03-31'],
    ]);
    expect(dates('2026-10-01', '2026-12-31')).toStrictEqual([
      ['2026-10-01', '2026-12-31'],
    ]);
  });

  test('leave period not defined', () => {
    expect(getLeavePeriodHalves(null)).toStrictEqual([]);
  });

  test('label', () => {
    const [first, second] = getLeavePeriodHalves({
      startDate: '2026-04-01',
      endDate: '2027-03-31',
    });
    expect(first.label).toBe('First Half (Apr 2026 - Sep 2026)');
    expect(second.label).toBe('Second Half (Oct 2026 - Mar 2027)');
  });
});
