<?php

namespace App\Controller;

use App\DTO\ReportRequest;
use App\Service\ReportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ReportController extends AbstractController
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route('/api/report', name: 'api_report', methods: ['GET'])]
    public function __invoke(Request $request): JsonResponse
    {
        $dto = new ReportRequest();
        $dto->vehicle = $request->query->get('vehicle');
        $dto->from = $request->query->get('from');
        $dto->to = $request->query->get('to');

        $violations = $this->validator->validate($dto);

        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getPropertyPath() . ': ' . $violation->getMessage();
            }

            return $this->json([
                'error' => 'Validation failed',
                'violations' => $errors,
            ], Response::HTTP_BAD_REQUEST);
        }

        $result = $this->reportService->getReport($dto);

        if ($result === null) {
            return $this->json([
                'error' => sprintf("No records found for vehicle '%s' in the requested range.", $dto->vehicle),
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json($result);
    }
}
