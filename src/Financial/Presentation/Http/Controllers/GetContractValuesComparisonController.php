<?php

declare(strict_types=1);

namespace App\Financial\Presentation\Http\Controllers;

use App\BuildPanel\Application\Exception\TechnicalNotebookUnavailableException;
use App\Core\Exception\GoogleSheetReadException;
use App\Financial\Application\Interfaces\Adapter\GetContractValuesComparisonAdapterInterface;
use App\Financial\Application\Interfaces\Usecase\GetContractValuesComparisonUsecaseInterface;
use App\Http\Controllers\Controller;
use App\Http\Helper\ResponseJsend;
use Illuminate\Http\JsonResponse;

class GetContractValuesComparisonController extends Controller
{
    public function __construct(
        private readonly GetContractValuesComparisonUsecaseInterface $usecase,
        private readonly GetContractValuesComparisonAdapterInterface $adapter,
    ) {}

    public function __invoke(): JsonResponse
    {
        try {
            $result = $this->usecase->__invoke();

            $response = new ResponseJsend($this->adapter->toArray($result));

            return response()
                ->json($response);
        } catch (TechnicalNotebookUnavailableException $e) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: $e->getMessage(),
                code: $e->getCode(),
            );

            return response()
                ->json($response->toArray(), 503);
        } catch (GoogleSheetReadException $e) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: $e->getMessage(),
                code: $e->getCode(),
            );

            return response()
                ->json($response->toArray(), 500);
        } catch (\Throwable) {
            $response = new ResponseJsend(
                status: ResponseJsend::STATUS_ERROR,
                message: 'An unexpected error occurred',
                code: 500,
            );

            return response()
                ->json($response->toArray(), 500);
        }
    }
}
