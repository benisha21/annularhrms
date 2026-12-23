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
use OrangeHRM\Core\Api\V2\CrudEndpoint;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointCollectionResult;
use OrangeHRM\Core\Api\V2\EndpointResourceResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\Model\ArrayModel;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Documents\Traits\Service\DocumentsServiceTrait;
use OrangeHRM\Entity\DocumentApproval;

class MyDocumentAPI extends Endpoint implements CrudEndpoint
{
    use DocumentsServiceTrait;
    use AuthUserTrait;

    public const PARAMETER_COMMENT = 'comment';
    public const PARAMETER_STATUS = 'status';

    /**
     * @OA\Get(
     *     path="/api/v2/documents/my-documents",
     *     tags={"Documents/MyDocuments"},
     *     summary="List Active Documents for Current Employee",
     *     operationId="list-my-documents",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $empNumber = $this->getAuthUser()->getEmpNumber();
        if (empty($empNumber)) {
            return new EndpointCollectionResult(
                ArrayModel::class,
                [],
                new ParameterBag([CommonParams::PARAMETER_TOTAL => 0, 'pendingCount' => 0, 'approvedCount' => 0])
            );
        }

        $result = $this->getDocumentsService()->getDocumentsForEmployee((int)$empNumber);
        return new EndpointCollectionResult(
            ArrayModel::class,
            $result['items'],
            new ParameterBag([
                CommonParams::PARAMETER_TOTAL => $result['total'],
                'pendingCount' => $result['pendingCount'],
                'approvedCount' => $result['approvedCount'],
                'rejectedCount' => $result['rejectedCount'],
            ])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            ...$this->getSortingAndPaginationParamsRules()
        );
    }

    public function getOne(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $empNumber = $this->getAuthUser()->getEmpNumber();
        if (empty($empNumber)) {
            throw $this->getRecordNotFoundException();
        }
        $result = $this->getDocumentsService()->getDocumentsForEmployee((int)$empNumber);
        foreach ($result['items'] as $item) {
            if ((int)$item['id'] === $id) {
                return new EndpointResourceResult(ArrayModel::class, $item);
            }
        }
        throw $this->getRecordNotFoundException();
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/documents/my-documents/{id}",
     *     tags={"Documents/MyDocuments"},
     *     summary="Approve / Acknowledge a Company Document",
     *     operationId="approve-my-document",
     *     @OA\PathParameter(name="id", @OA\Schema(type="integer")),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $status = $this->getRequestParams()->getString(
            RequestParams::PARAM_TYPE_BODY,
            self::PARAMETER_STATUS,
            DocumentApproval::STATUS_APPROVED
        );
        $comment = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_COMMENT);
        $empNumber = $this->getAuthUser()->getEmpNumber();
        if (empty($empNumber)) {
            throw $this->getForbiddenException();
        }

        $approval = $this->getDocumentsService()->submitDocumentActionForEmployee(
            $id,
            (int)$empNumber,
            $status,
            $comment
        );
        if (!$approval instanceof DocumentApproval) {
            throw $this->getRecordNotFoundException();
        }

        return new EndpointResourceResult(ArrayModel::class, [
            'id' => $id,
            'status' => $approval->getStatus(),
            'approvedAt' => $approval->getApprovedAt()->format('Y-m-d H:i:s'),
            'comment' => $approval->getComment(),
        ]);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(
                    self::PARAMETER_STATUS,
                    new Rule(Rules::IN, [[DocumentApproval::STATUS_APPROVED, DocumentApproval::STATUS_REJECTED]])
                )
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_COMMENT, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [0, 500])),
                true
            )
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
