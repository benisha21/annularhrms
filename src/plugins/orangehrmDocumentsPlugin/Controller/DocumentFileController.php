<?php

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

namespace OrangeHRM\Documents\Controller;

use OrangeHRM\Authentication\Exception\ForbiddenException;
use OrangeHRM\Core\Controller\AbstractFileController;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Documents\Service\DocxPreviewService;
use OrangeHRM\Documents\Traits\Service\DocumentsServiceTrait;
use OrangeHRM\Entity\CompanyDocument;
use OrangeHRM\Framework\Http\Request;
use OrangeHRM\Framework\Http\Response;

class DocumentFileController extends AbstractFileController
{
    use DocumentsServiceTrait;
    use UserRoleManagerTrait;

    public function handle(Request $request): Response
    {
        $id = $request->attributes->getInt('id');
        $response = $this->getResponse();
        $doc = $this->getDocumentsService()->getDocumentsDao()->getDocumentById($id);

        if (!$doc instanceof CompanyDocument) {
            return $this->handleBadRequest();
        }

        $canManage = $this->getUserRoleManager()
            ->getDataGroupPermissions('apiv2_documents_documents')
            ->canRead();

        if (!$doc->isActive() && !$canManage) {
            throw new ForbiddenException();
        }

        $isDownload = $request->query->getBoolean('download', false);
        if (!$isDownload && $this->isDocx($doc)) {
            $html = (new DocxPreviewService())->getHtml($doc->getFileContentString(), $doc->getTitle());
            if ($html !== null) {
                $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
                $response->headers->set('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'");
                $response->headers->set('Cache-Control', 'must-revalidate, post-check=0, pre-check=0');
                $response->setContent($html);
                return $response;
            }
        }

        $disposition = $isDownload ? 'attachment' : 'inline';

        $response->headers->set('Content-Type', $doc->getFileType());
        $response->headers->set('Content-Length', (string)$doc->getFileSize());
        $response->headers->set(
            'Content-Disposition',
            $disposition . '; filename="' . str_replace('"', '', $doc->getFileName()) . '"'
        );
        $response->headers->set('Pragma', 'public');
        $response->headers->set('Cache-Control', 'must-revalidate, post-check=0, pre-check=0');
        $response->setContent($doc->getFileContentString());

        return $response;
    }

    private function isDocx(CompanyDocument $doc): bool
    {
        return strtolower(pathinfo($doc->getFileName(), PATHINFO_EXTENSION)) === 'docx';
    }
}
