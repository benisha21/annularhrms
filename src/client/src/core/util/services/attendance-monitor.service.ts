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

import {APIService} from '@/core/util/services/api.service';

export interface AttendanceMonitorSummary {
  totalEmployees: number;
  punchedInCount: number;
  punchedOutCount: number;
  notPunchedCount: number;
  workingDayMissingCount: number;
}

export interface PendingDocumentSummaryItem {
  id: number;
  title: string;
  pendingCount: number;
}

export interface PendingLeaveSummaryItem {
  id: number;
  empNumber: number;
  employeeName: string;
  leaveType: string;
  fromDate: string;
  toDate: string;
  noOfDays: number;
  dateApplied: string;
}

export interface AttendanceMonitorData {
  currentDate: string;
  dayContext: string;
  isWorkingDay: boolean;
  summary: AttendanceMonitorSummary;
  punchedInEmployees: Array<Record<string, unknown>>;
  punchedOutEmployees: Array<Record<string, unknown>>;
  notPunchedEmployees: Array<Record<string, unknown>>;
  documentsSummary?: {
    totalDocuments: number;
    documentsWithPending: number;
    pendingDocuments?: PendingDocumentSummaryItem[];
  };
  leaveSummary?: {
    pendingApprovalCount: number;
    pendingLeaves: PendingLeaveSummaryItem[];
  };
}

const CACHE_TTL_MS = 10000;
let cachedData: AttendanceMonitorData | null = null;
let cachedAt = 0;
let inFlightRequest: Promise<AttendanceMonitorData | null> | null = null;

function getLocalYmd(): string {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

export function fetchAdminAttendanceMonitor(
  force = false,
): Promise<AttendanceMonitorData | null> {
  const now = Date.now();
  if (!force && cachedData && now - cachedAt < CACHE_TTL_MS) {
    return Promise.resolve(cachedData);
  }
  if (!force && inFlightRequest) {
    return inFlightRequest;
  }

  const baseUrl = (window as unknown as {appGlobal: {baseUrl: string}})
    .appGlobal.baseUrl;
  const http = new APIService(
    baseUrl,
    '/api/v2/dashboard/admin/attendance-monitor',
  );
  const tzOffset = -(new Date().getTimezoneOffset() / 60);

  const req = http
    .request({
      method: 'GET',
      url: '/api/v2/dashboard/admin/attendance-monitor',
      params: {
        currentDate: getLocalYmd(),
        timezoneOffset: tzOffset,
      },
    })
    .then(({data}) => {
      const payload = (data?.data as AttendanceMonitorData | undefined) ?? null;
      if (payload) {
        cachedData = payload;
        cachedAt = Date.now();
      }
      return payload;
    })
    .finally(() => {
      if (inFlightRequest === req) {
        inFlightRequest = null;
      }
    });

  inFlightRequest = req;
  return req;
}
