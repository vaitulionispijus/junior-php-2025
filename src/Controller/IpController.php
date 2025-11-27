<?php

declare(strict_types=1);

namespace App\Controller;

use OpenApi\Attributes as OA;
use App\Service\IpInfoService;
// use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/ip')]
class IpController extends AbstractController
{
    private IpInfoService $ipService;

    public function __construct(IpInfoService $ipService)
    {
        $this->ipService = $ipService;
    }

    /**
    * Remove bulk ips from the database
    */
    #[OA\Delete(
        path: "/api/ip/bulk",
        summary: "Bulk delete IPs from database",
        tags: ["IP"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: "object",
                properties: [
                    new OA\Property(
                        property: "ips",
                        type: "array",
                        items: new OA\Items(type: "string")
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Bulk delete finished"),
            new OA\Response(response: 400, description: "Invalid request body")
        ]
    )]  
    #[Route('/bulk', name: "bulk_delete_ip", methods: ["DELETE"])]
    public function bulkDelete(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['ips']) || !is_array($data['ips'])) {
            return $this->json(['error' => 'Missing "ips" array in request body'], 400);
        }

        $results = [];

        foreach ($data['ips'] as $ip) {
            try {
                $this->ipService->deleteIp($ip);
                $results[] = [
                    'ip' => $ip,
                    'status' => 'deleted'
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'ip' => $ip,
                    'status' => 'error',
                    'message' => $e->getMessage()
                ];
            }
        }

        return $this->json(['results' => $results]);
    }

    /**
        * Retrieve information for multiple IP addresses (bulk request) if ip is not blacklisted (need plan with Bulk endpoint)
    */
    // #[OA\Get(
    //     path: "/api/ip/bulk",
    //     summary: "Bulk lookup for multiple IP addresses",
    //     description: "Returns data for up to 50 comma-separated IPs.",
    //     tags: ["IP"],
    //     parameters: [
    //         new OA\Parameter(
    //             name: "ips",
    //             in: "query",
    //             required: true,
    //             description: "Comma-separated list of IPs",
    //             schema: new OA\Schema(type: "string")
    //         )
    //     ],
    //     responses: [
    //         new OA\Response(response: 200, description: "Bulk data returned"),
    //         new OA\Response(response: 400, description: "Invalid input")
    //     ]
    // )]
    // #[Route("/bulk", name: "bulk_ip_info", methods: ["GET"])]
    // public function bulk(Request $request): JsonResponse
    // {
    //     $ipString = $request->query->get('ips');
    
    //     if (!$ipString) {
    //         return $this->json(['error' => 'Missing ?ips=1.1.1.1,8.8.8.8'], 400);
    //     }
    
    //     $ips = array_map('trim', explode(',', $ipString));
    
    //     if (count($ips) > 50) {
    //         return $this->json(['error' => 'Max 50 IPs allowed in bulk request'], 400);
    //     }
    
    //     try {
    //         $data = $this->ipService->getBulkIpInfo($ips);
    //         return $this->json($data);
    //     } catch (\Exception $e) {
    //         return $this->json(['error' => $e->getMessage()], 400);
    //     }
    // }

    /**
        * Retrieve information for a single IP address if ip is not blacklisted.
    */
    #[OA\Get(
        path: '/api/ip/{ip}',
        summary: 'Retrieve IP information',
        tags: ['IP'],
        parameters: [
            new OA\Parameter(
                name: 'ip',
                in: 'path',
                description: 'The IP address to fetch information for',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'IP information retrieved successfully'
            ),
            new OA\Response(
                response: 400,
                description: 'Error retrieving IP information'
            ),
            new OA\Response(
                response: 403,
                description: 'IP is blacklisted'
            )
        ]
    )]
    #[Route('/{ip}', name: 'get_ip_info', methods: ['GET'])]
    public function getIpInfo(string $ip): JsonResponse
    {
        try {
            // Call service to get IP data
            $data = $this->ipService->getIpInfo($ip);

            return $this->json($data);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
        * Remove single IP address from the database
    */
    #[OA\Delete(
        path: '/api/ip/{ip}',
        summary: 'Delete IP information',
        tags: ['IP'],
        parameters: [
            new OA\Parameter(
                name: 'ip',
                in: 'path',
                description: 'The IP address to delete',
                required: true,
                schema: new OA\Schema(type: 'string')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'IP successfully deleted'
            ),
            new OA\Response(
                response: 404,
                description: 'IP not found'
            )
        ]
    )]
    #[Route('/{ip}', name: 'delete_ip_info', methods: ['DELETE'])]
    public function deleteIp(string $ip): JsonResponse
    {
        try {
            // Call service to delete IP
            $this->ipService->deleteIp($ip);

            return $this->json([
                'message' => "IP {$ip} successfully deleted."
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => $e->getMessage()], 404);
        }
    }


}
