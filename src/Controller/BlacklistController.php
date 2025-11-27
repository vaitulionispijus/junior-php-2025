<?php

declare(strict_types=1);

namespace App\Controller;

use OpenApi\Attributes as OA;
use App\Service\IpBlacklistService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/blacklist')]
class BlacklistController extends AbstractController
{
    public function __construct(
        private readonly IpBlacklistService $ipBlacklistService,
    ) {}

    /**
     * Add bulk ips to blacklist
     */
    #[OA\Post(
        path: '/api/blacklist/bulk',
        summary: 'Add multiple IPs to blacklist',
        tags: ['Blacklist'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['ips'],
                properties: [
                    new OA\Property(
                        property: 'ips',
                        type: 'array',
                        items: new OA\Items(type: 'string')
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Bulk IP blacklist processed'),
            new OA\Response(response: 400, description: 'Invalid request body')
        ]
    )]
    #[Route('/bulk', name: 'blacklist_bulk_add', methods: ['POST'])]
    public function bulkAdd(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['ips']) || !is_array($data['ips'])) {
            return $this->json(['error' => 'Missing "ips" array in request body.'], 400);
        }

        $results = [];

        foreach ($data['ips'] as $ipString) {
            $ipList = array_map('trim', explode(',', $ipString));
            foreach ($ipList as $ip) {
                try {
                    $this->ipBlacklistService->addToBlacklist($ip);
                    $results[] = ['ip' => $ip, 'status' => 'added'];
                } catch (\Exception $e) {
                    $results[] = ['ip' => $ip, 'status' => 'error', 'message' => $e->getMessage()];
                }
            }
        }

        return $this->json(['results' => $results]);
    }

    /**
     * Remove bulk ips from blacklist
     */
    #[OA\Delete(
        path: '/api/blacklist/bulk',
        summary: 'Remove multiple IPs from blacklist',
        tags: ['Blacklist'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['ips'],
                properties: [
                    new OA\Property(
                        property: 'ips',
                        type: 'array',
                        items: new OA\Items(type: 'string')
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Bulk remove processed'),
            new OA\Response(response: 400, description: 'Invalid request body')
        ]
    )]
    #[Route('/bulk', name: 'blacklist_bulk_remove', methods: ['DELETE'])]
    public function bulkRemove(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['ips']) || !is_array($data['ips'])) {
            return $this->json(['error' => 'Missing "ips" array in request body.'], 400);
        }

        $results = [];

        foreach ($data['ips'] as $ip) {
            try {
                $this->ipBlacklistService->removeFromBlacklist($ip);
                $results[] = ['ip' => $ip, 'status' => 'removed'];
            } catch (\Exception $e) {
                $results[] = ['ip' => $ip, 'status' => 'error', 'message' => $e->getMessage()];
            }
        }

        return $this->json(['results' => $results]);
    }

    /**
     * Add single IP
     */

    #[OA\Post(
        path: '/api/blacklist/{ip}',
        summary: 'Add IP to blacklist',
        tags: ['Blacklist'],
        parameters: [
            new OA\Parameter(
                name: 'ip',
                in: 'path',
                description: 'The IP address to blacklist',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'IP successfully added to blacklist'
            ),
            new OA\Response(
                response: 400,
                description: 'Error adding IP to blacklist'
            )
        ]
    )]
    #[Route('/{ip}', name: 'blacklist_add', methods: ['POST'])]
    public function add(string $ip): JsonResponse
    {
        try {
            $this->ipBlacklistService->addToBlacklist($ip);
            return $this->json([
                'success' => true,
                'message' => "IP {$ip} has been added to the blacklist."
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Remove single IP
     */

    #[OA\Delete(
        path: '/api/blacklist/{ip}',
        summary: 'Remove IP from blacklist',
        tags: ['Blacklist'],
        parameters: [
            new OA\Parameter(
                name: 'ip',
                in: 'path',
                description: 'The IP address to remove from the blacklist',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'IP successfully removed from blacklist'
            ),
            new OA\Response(
                response: 400,
                description: 'Error removing IP from blacklist'
            )
        ]
    )]
    #[Route('/{ip}', name: 'blacklist_remove', methods: ['DELETE'])]
    public function remove(string $ip): JsonResponse
    {
        try {
            $this->ipBlacklistService->removeFromBlacklist($ip);
            return $this->json([
                'success' => true,
                'message' => "IP {$ip} has been removed from blacklist."
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }
}
