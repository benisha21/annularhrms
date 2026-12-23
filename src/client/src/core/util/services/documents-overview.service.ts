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

export interface DocumentOverviewItem {
  id: number;
  title: string;
  approvedCount?: number;
  rejectedCount?: number;
  pendingCount?: number;
  totalEmployees?: number;
}

const CACHE_TTL_MS = 10000;
let cachedDocs: DocumentOverviewItem[] | null = null;
let cachedAt = 0;
let inFlightRequest: Promise<DocumentOverviewItem[]> | null = null;

export function fetchAdminDocumentsOverview(
  force = false,
): Promise<DocumentOverviewItem[]> {
  const now = Date.now();
  if (!force && cachedDocs && now - cachedAt < CACHE_TTL_MS) {
    return Promise.resolve(cachedDocs);
  }
  if (!force && inFlightRequest) {
    return inFlightRequest;
  }

  const baseUrl = (window as unknown as {appGlobal: {baseUrl: string}})
    .appGlobal.baseUrl;
  const http = new APIService(baseUrl, '/api/v2/documents/documents');

  const req = http
    .getAll({limit: 50})
    .then(({data}) => {
      const list = Array.isArray(data?.data)
        ? (data.data as DocumentOverviewItem[])
        : [];
      cachedDocs = list;
      cachedAt = Date.now();
      return list;
    })
    .finally(() => {
      if (inFlightRequest === req) {
        inFlightRequest = null;
      }
    });

  inFlightRequest = req;
  return req;
}
