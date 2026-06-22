<?php

namespace App\Controller;

use App\DTO\IngestRequest;
use App\DTO\RecordData;
use App\Service\IngestService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class IngestController extends AbstractController
{
    public function __construct(
        private readonly IngestService $ingestService,
        private readonly ValidatorInterface $validator,
    ) {}

    #[Route('/api/ingest', name: 'api_ingest', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!is_array($data)) {
                return $this->json(['error' => 'Invalid JSON payload'], Response::HTTP_BAD_REQUEST);
            }

            $dto = new IngestRequest();
            $dto->records = array_map(function (mixed $item) {
                $record = new RecordData();
                $record->io = is_array($item) ? ($item['io'] ?? null) : null;
                return $record;
            }, $data['records'] ?? []);
        } catch (\Throwable) {
            return $this->json(['error' => 'Invalid JSON payload'], Response::HTTP_BAD_REQUEST);
        }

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

        $result = $this->ingestService->ingest($dto);

        $status = $result['accepted'] === 0
            ? Response::HTTP_UNPROCESSABLE_ENTITY
            : Response::HTTP_ACCEPTED;

        return $this->json($result, $status);
    }
}
