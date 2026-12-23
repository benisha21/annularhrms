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

namespace OrangeHRM\Documents\Api;

use OpenApi\Annotations as OA;
use OrangeHRM\Core\Api\CommonParams;
use OrangeHRM\Core\Api\V2\CollectionEndpoint;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointCollectionResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\Model\ArrayModel;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Documents\Traits\Service\DocumentsServiceTrait;
use OrangeHRM\Entity\CompanyDocument;
use OrangeHRM\Entity\DocumentApproval;

class DocumentApprovalsAPI extends Endpoint implements CollectionEndpoint
{
    use DocumentsServiceTrait;

    public const PARAMETER_DOCUMENT_ID = 'documentId';
    public const PARAMETER_STATUS = 'status';
    public const PARAMETER_SEARCH = 'search';

    /**
     * @OA\Get(
     *     path="/api/v2/documents/documents/{documentId}/approvals",
     *     tags={"Documents/Approvals"},
     *     summary="List Employee Approval Status for a Document",
     *     operationId="list-document-approvals",
     *     @OA\PathParameter(name="documentId", @OA\Schema(type="integer")),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $documentId = $this->getRequestParams()->getInt(
            RequestParams::PARAM_TYPE_ATTRIBUTE,
            self::PARAMETER_DOCUMENT_ID
        );
        $doc = $this->getDocumentsService()->getDocumentsDao()->getDocumentById($documentId);
        $this->throwRecordNotFoundExceptionIfNotExist($doc, CompanyDocument::class);

        $status = $this->getRequestParams()->getStringOrNull(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_STATUS
        );
        $search = $this->getRequestParams()->getStringOrNull(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_SEARCH
        );

        $result = $this->getDocumentsService()->getEmployeeApprovalList($documentId, $status, $search);

        return new EndpointCollectionResult(
            ArrayModel::class,
            $result['items'],
            new ParameterBag([
                CommonParams::PARAMETER_TOTAL => count($result['items']),
                'totalEmployees' => $result['total'],
                'approvedCount' => $result['approvedCount'],
                'rejectedCount' => $result['rejectedCount'],
                'pendingCount' => $result['pendingCount'],
            ])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(self::PARAMETER_DOCUMENT_ID, new Rule(Rules::POSITIVE)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(
                    self::PARAMETER_STATUS,
                    new Rule(Rules::IN, [[
                        DocumentApproval::STATUS_APPROVED,
                        DocumentApproval::STATUS_REJECTED,
                        DocumentApproval::STATUS_PENDING,
                    ]])
                )
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_SEARCH, new Rule(Rules::STRING_TYPE))
            ),
            ...$this->getSortingAndPaginationParamsRules()
        );
    }

    public function create(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }

    public function delete(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }
}
