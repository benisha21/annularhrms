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

use DateTime;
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
use OrangeHRM\Core\Dto\Base64Attachment;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Documents\Dto\DocumentSearchFilterParams;
use OrangeHRM\Documents\Traits\Service\DocumentsServiceTrait;
use OrangeHRM\Entity\CompanyDocument;
use OrangeHRM\Entity\User;

class DocumentAPI extends Endpoint implements CrudEndpoint
{
    use DocumentsServiceTrait;
    use AuthUserTrait;
    use EntityManagerHelperTrait;

    public const PARAMETER_TITLE = 'title';
    public const PARAMETER_CATEGORY = 'category';
    public const PARAMETER_DESCRIPTION = 'description';
    public const PARAMETER_IS_ACTIVE = 'isActive';
    public const PARAMETER_ATTACHMENT = 'attachment';
    public const PARAMETER_CURRENT_ATTACHMENT = 'currentAttachment';

    public const KEEP_CURRENT = 'keepCurrent';
    public const REPLACE_CURRENT = 'replaceCurrent';

    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/x-pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
        'image/png',
        'image/jpeg',
    ];

    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'txt', 'png', 'jpg', 'jpeg'];

    /**
     * @OA\Get(
     *     path="/api/v2/documents/documents",
     *     tags={"Documents/Manage"},
     *     summary="List Company Documents",
     *     operationId="list-company-documents",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $filterParams = new DocumentSearchFilterParams();
        $this->setSortingAndPaginationParams($filterParams);
        $filterParams->setTitle(
            $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_TITLE)
        );
        $filterParams->setCategory(
            $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_CATEGORY)
        );

        $dao = $this->getDocumentsService()->getDocumentsDao();
        $docs = $dao->getDocumentList($filterParams);
        $count = $dao->getDocumentCount($filterParams);

        $docIds = array_map(static fn (CompanyDocument $d) => $d->getId(), $docs);
        $statusCounts = $dao->getStatusCountsByDocumentIds($docIds);
        $totalEmployees = $dao->getActiveEmployeeCount();

        $items = [];
        foreach ($docs as $doc) {
            $c = $statusCounts[$doc->getId()] ?? ['approved' => 0, 'rejected' => 0];
            $items[] = $this->getDocumentsService()->formatDocumentForAdmin(
                $doc,
                $c['approved'],
                $totalEmployees,
                $c['rejected']
            );
        }

        return new EndpointCollectionResult(
            ArrayModel::class,
            $items,
            new ParameterBag([CommonParams::PARAMETER_TOTAL => $count])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_TITLE, new Rule(Rules::STRING_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_CATEGORY, new Rule(Rules::STRING_TYPE))
            ),
            ...$this->getSortingAndPaginationParamsRules(DocumentSearchFilterParams::ALLOWED_SORT_FIELDS)
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v2/documents/documents/{id}",
     *     tags={"Documents/Manage"},
     *     summary="Get a Company Document",
     *     operationId="get-company-document",
     *     @OA\PathParameter(name="id", @OA\Schema(type="integer")),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getOne(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $dao = $this->getDocumentsService()->getDocumentsDao();
        $doc = $dao->getDocumentById($id);
        $this->throwRecordNotFoundExceptionIfNotExist($doc, CompanyDocument::class);

        $statusCounts = $dao->getStatusCountsByDocumentIds([$doc->getId()]);
        $c = $statusCounts[$doc->getId()] ?? ['approved' => 0, 'rejected' => 0];
        $totalEmployees = $dao->getActiveEmployeeCount();

        return new EndpointResourceResult(
            ArrayModel::class,
            $this->getDocumentsService()->formatDocumentForAdmin(
                $doc,
                $c['approved'],
                $totalEmployees,
                $c['rejected']
            )
        );
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v2/documents/documents",
     *     tags={"Documents/Manage"},
     *     summary="Upload a Company Document",
     *     operationId="create-company-document",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function create(): EndpointResult
    {
        $dao = $this->getDocumentsService()->getDocumentsDao();
        $categoryName = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_CATEGORY);
        if ($categoryName !== null && trim($categoryName) !== '') {
            $categoryName = $dao->ensureCategoryExists($categoryName)->getName();
        } else {
            $categoryName = null;
        }

        $doc = new CompanyDocument();
        $doc->setTitle($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_TITLE));
        $doc->setCategory($categoryName);
        $doc->setDescription($this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_DESCRIPTION));
        $doc->setIsActive($this->getRequestParams()->getBoolean(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_IS_ACTIVE, true));

        $attachment = $this->getRequestParams()->getAttachment(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_ATTACHMENT);
        $this->applyAttachment($doc, $attachment);

        $userId = $this->getAuthUser()->getUserId();
        if ($userId) {
            $user = $this->getRepository(User::class)->find($userId);
            if ($user instanceof User) {
                $doc->setCreatedBy($user);
            }
        }

        $dao->saveDocument($doc);
        $totalEmployees = $dao->getActiveEmployeeCount();

        return new EndpointResourceResult(
            ArrayModel::class,
            $this->getDocumentsService()->formatDocumentForAdmin($doc, 0, $totalEmployees)
        );
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->requiredParamRule(
                new ParamRule(self::PARAMETER_TITLE, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 200]))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_CATEGORY, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [0, 100])),
                true
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_DESCRIPTION, new Rule(Rules::STRING_TYPE)),
                true
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_IS_ACTIVE, new Rule(Rules::BOOL_VAL))
            ),
            $this->getValidationDecorator()->requiredParamRule($this->getAttachmentRule()),
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/documents/documents/{id}",
     *     tags={"Documents/Manage"},
     *     summary="Update a Company Document",
     *     operationId="update-company-document",
     *     @OA\PathParameter(name="id", @OA\Schema(type="integer")),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $dao = $this->getDocumentsService()->getDocumentsDao();
        $doc = $dao->getDocumentById($id);
        $this->throwRecordNotFoundExceptionIfNotExist($doc, CompanyDocument::class);

        $categoryName = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_CATEGORY);
        if ($categoryName !== null && trim($categoryName) !== '') {
            $categoryName = $dao->ensureCategoryExists($categoryName)->getName();
        } else {
            $categoryName = null;
        }

        $doc->setTitle($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_TITLE));
        $doc->setCategory($categoryName);
        $doc->setDescription($this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_DESCRIPTION));
        $doc->setIsActive($this->getRequestParams()->getBoolean(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_IS_ACTIVE, true));
        $doc->setUpdatedAt(new DateTime());

        $currentAttachment = $this->getRequestParams()->getStringOrNull(
            RequestParams::PARAM_TYPE_BODY,
            self::PARAMETER_CURRENT_ATTACHMENT
        );
        if ($currentAttachment === self::REPLACE_CURRENT) {
            $attachment = $this->getRequestParams()->getAttachment(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_ATTACHMENT);
            $this->applyAttachment($doc, $attachment);
        }

        $dao->saveDocument($doc);
        $statusCounts = $dao->getStatusCountsByDocumentIds([$doc->getId()]);
        $c = $statusCounts[$doc->getId()] ?? ['approved' => 0, 'rejected' => 0];
        $totalEmployees = $dao->getActiveEmployeeCount();

        return new EndpointResourceResult(
            ArrayModel::class,
            $this->getDocumentsService()->formatDocumentForAdmin(
                $doc,
                $c['approved'],
                $totalEmployees,
                $c['rejected']
            )
        );
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        $currentAttachment = $this->getRequestParams()->getStringOrNull(
            RequestParams::PARAM_TYPE_BODY,
            self::PARAMETER_CURRENT_ATTACHMENT
        );
        $rules = new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            $this->getValidationDecorator()->requiredParamRule(
                new ParamRule(self::PARAMETER_TITLE, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 200]))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_CATEGORY, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [0, 100])),
                true
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_DESCRIPTION, new Rule(Rules::STRING_TYPE)),
                true
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_IS_ACTIVE, new Rule(Rules::BOOL_VAL))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_CURRENT_ATTACHMENT, new Rule(Rules::IN, [[self::KEEP_CURRENT, self::REPLACE_CURRENT]]))
            ),
        );

        if ($currentAttachment === self::REPLACE_CURRENT) {
            $rules->addParamValidation($this->getValidationDecorator()->requiredParamRule($this->getAttachmentRule()));
        } else {
            $rules->addParamValidation($this->getValidationDecorator()->notRequiredParamRule($this->getAttachmentRule()));
        }
        return $rules;
    }

    /**
     * @OA\Delete(
     *     path="/api/v2/documents/documents",
     *     tags={"Documents/Manage"},
     *     summary="Delete Company Documents",
     *     operationId="delete-company-documents",
     *     @OA\RequestBody(ref="#/components/requestBodies/DeleteRequestBody"),
     *     @OA\Response(response="200", ref="#/components/responses/DeleteResponse")
     * )
     */
    public function delete(): EndpointResult
    {
        $dao = $this->getDocumentsService()->getDocumentsDao();
        $ids = $dao->getExistingDocumentIds(
            $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, CommonParams::PARAMETER_IDS)
        );
        $this->throwRecordNotFoundExceptionIfEmptyIds($ids);
        $dao->deleteDocuments($ids);
        return new EndpointResourceResult(ArrayModel::class, $ids);
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_IDS)
        );
    }

    private function applyAttachment(CompanyDocument $doc, Base64Attachment $attachment): void
    {
        $doc->setFileName($attachment->getFilename());
        $doc->setFileType($attachment->getFileType());
        $doc->setFileSize($attachment->getSize());
        $doc->setFileContent($attachment->getContent());
    }

    private function getAttachmentRule(): ParamRule
    {
        return new ParamRule(
            self::PARAMETER_ATTACHMENT,
            new Rule(
                Rules::BASE_64_ATTACHMENT,
                [self::ALLOWED_MIME_TYPES, self::ALLOWED_EXTENSIONS, 200, null, true, 5242880]
            )
        );
    }
}
