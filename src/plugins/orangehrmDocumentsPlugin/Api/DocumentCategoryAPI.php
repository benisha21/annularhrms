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
use OrangeHRM\Documents\Traits\Service\DocumentsServiceTrait;
use OrangeHRM\Entity\DocumentCategory;

class DocumentCategoryAPI extends Endpoint implements CrudEndpoint
{
    use DocumentsServiceTrait;

    public const PARAMETER_NAME = 'name';

    /**
     * @OA\Get(
     *     path="/api/v2/documents/categories",
     *     tags={"Documents/Categories"},
     *     summary="List Document Categories",
     *     operationId="list-document-categories",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $categories = $this->getDocumentsService()->getDocumentsDao()->getAllCategories();
        $items = array_map(
            static fn (DocumentCategory $c): array => [
                'id' => $c->getId(),
                'name' => $c->getName(),
            ],
            $categories
        );

        return new EndpointCollectionResult(
            ArrayModel::class,
            $items,
            new ParameterBag([CommonParams::PARAMETER_TOTAL => count($items)])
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
        $category = $this->getDocumentsService()->getDocumentsDao()->getCategoryById($id);
        $this->throwRecordNotFoundExceptionIfNotExist($category, DocumentCategory::class);

        return new EndpointResourceResult(ArrayModel::class, [
            'id' => $category->getId(),
            'name' => $category->getName(),
        ]);
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v2/documents/categories",
     *     tags={"Documents/Categories"},
     *     summary="Create a Document Category",
     *     operationId="create-document-category",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function create(): EndpointResult
    {
        $name = trim($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_NAME));
        $category = $this->getDocumentsService()->getDocumentsDao()->ensureCategoryExists($name);

        return new EndpointResourceResult(ArrayModel::class, [
            'id' => $category->getId(),
            'name' => $category->getName(),
        ]);
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->requiredParamRule(
                new ParamRule(self::PARAMETER_NAME, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 100]))
            )
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/documents/categories/{id}",
     *     tags={"Documents/Categories"},
     *     summary="Rename a Document Category",
     *     operationId="update-document-category",
     *     @OA\PathParameter(name="id", @OA\Schema(type="integer")),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $dao = $this->getDocumentsService()->getDocumentsDao();
        $category = $dao->getCategoryById($id);
        $this->throwRecordNotFoundExceptionIfNotExist($category, DocumentCategory::class);

        $newName = trim($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_NAME));
        $oldName = $category->getName();
        $category->setName($newName);
        $dao->saveCategory($category);

        if ($oldName !== $newName) {
            $dao->renameCategoryInDocuments($oldName, $newName);
        }

        return new EndpointResourceResult(ArrayModel::class, [
            'id' => $category->getId(),
            'name' => $category->getName(),
        ]);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            $this->getValidationDecorator()->requiredParamRule(
                new ParamRule(
                    self::PARAMETER_NAME,
                    new Rule(Rules::STRING_TYPE),
                    new Rule(Rules::LENGTH, [1, 100])
                )
            )
        );
    }

    /**
     * @OA\Delete(
     *     path="/api/v2/documents/categories",
     *     tags={"Documents/Categories"},
     *     summary="Delete Document Categories",
     *     operationId="delete-document-categories",
     *     @OA\RequestBody(ref="#/components/requestBodies/DeleteRequestBody"),
     *     @OA\Response(response="200", ref="#/components/responses/DeleteResponse")
     * )
     */
    public function delete(): EndpointResult
    {
        $dao = $this->getDocumentsService()->getDocumentsDao();
        $ids = $dao->getExistingCategoryIds(
            $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, CommonParams::PARAMETER_IDS)
        );
        $this->throwRecordNotFoundExceptionIfEmptyIds($ids);
        $dao->deleteCategories($ids);
        return new EndpointResourceResult(ArrayModel::class, $ids);
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_IDS)
        );
    }
}
