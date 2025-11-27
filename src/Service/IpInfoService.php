<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\IpAddress;
use App\Entity\BlacklistedIp;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class IpInfoService
{
    private const string IPSTACK_API_URL = 'http://api.ipstack.com/';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly HttpClientInterface $client,
        private readonly string $accessKey,
    ) {}

    /**
     * Get information for an IP address
     *
     * @throws \Exception if the IP is blacklisted
     */
    public function getIpInfo(string $ip): array
    {
        //Check if IP exists
        $ipRepo = $this->em->getRepository(IpAddress::class);
        $blacklistRepo = $this->em->getRepository(BlacklistedIp::class);

        /** @var IpAddress|null $ipEntity */
        $ipEntity = $ipRepo->find($ip);

        //Check if IP is blacklisted
        if ($ipEntity && $blacklistRepo->findOneBy(['ipAddress' => $ipEntity])) {
            throw new \Exception("This IP is blacklisted!");
        }

        $now = new \DateTime();

        //If it exists and is recent, return cached data.
        if ($ipEntity && $now->diff($ipEntity->getUpdatedAt())->days < 1) {
            return $ipEntity->getData();
        }

        $ipEntity = new IpAddress();
        $ipEntity->setIp($ip);

        // Call private fetchFromIpstack to fetch fresh data
        $data = $this->fetchFromIpstack($ip);

        // Save/update entity
        $ipEntity->setData($data);
        // $ipEntity->setUpdatedAt($now);

        $this->em->persist($ipEntity);
        $this->em->flush();

        return $data;
    }

    /**
     * Get info for multiple IP addresses (bulk request but need plan with Bulk Endpoint)
     *
     * @param array $ips Array of IP strings
     * @return array Associative array keyed by IP address
     * @throws \Exception If some IPs are blacklisted
     */
    public function getBulkIpInfo(array $ips): array
    {
        $ipRepo = $this->em->getRepository(IpAddress::class);
        $blacklistRepo = $this->em->getRepository(BlacklistedIp::class);

        $now = new \DateTime();
        $results = [];
        $ipsToFetch = [];

        foreach ($ips as $ip) {

            /** @var IpAddress|null $entity */
            $entity = $ipRepo->find($ip);

            // Check blacklist
            if ($entity && $blacklistRepo->findOneBy(['ipAddress' => $entity])) {
                $results[$ip] = [
                    'error' => 'This IP is blacklisted'
                ];
                continue;
            }

            if ($entity) {
                $diff = $now->diff($entity->getUpdatedAt());
                if ($diff->days < 1) {
                    $results[$ip] = $entity->getData();
                    continue;
                }
            } else {
                $entity = new IpAddress();
                $entity->setIp($ip);
            }

            // Needs fresh fetch
            $ipsToFetch[$ip] = $entity;
        }

        // One bulk request to ipstack
        if (!empty($ipsToFetch)) {
            $freshData = $this->fetchBulkFromIpstack(array_keys($ipsToFetch));

            foreach ($freshData as $ip => $data) {
                $entity = $ipsToFetch[$ip];

                $entity->setData($data);
                $entity->setUpdatedAt($now);

                $this->em->persist($entity);
                $results[$ip] = $data;
            }

            $this->em->flush();
        }

        return $results;
    }

    /**
     * Delete an IP from the database if exist
     */
    public function deleteIp(string $ip): void
    {
        $ipRepo = $this->em->getRepository(IpAddress::class);

        /** @var IpAddress|null $ipEntity */
        $ipEntity = $ipRepo->find($ip);

        if (!$ipEntity) {
            throw new \Exception("IP address not found and cannot be deleted.");
        }

        $this->em->remove($ipEntity);
        $this->em->flush();
    }

    /**
     * Fetch data from ipstack
     */
    private function fetchFromIpstack(string $ip): array
    {
        $url = self::IPSTACK_API_URL . $ip . '?access_key=' . $this->accessKey;
        //$response = file_get_contents($url);

        try {
            $response = $this->client->request('GET', $url);
            return $response->toArray();
        } catch (\Exception $e) {
            throw new \RuntimeException("Failed to fetch IP data from ipstack: " . $e->getMessage());
        }
    }

    /**
     * Fetch bulk data from ipstack / will not work with free plan
     */
    private function fetchBulkFromIpstack(array $ips): array
    {
        $ipList = implode(',', $ips);
        $url = self::IPSTACK_API_URL . $ipList . '?access_key=' . $this->accessKey;

        try {
            $response = $this->client->request('GET', $url);
            $data = $response->toArray();
        } catch (\Exception $e) {
            throw new \RuntimeException("Bulk IP fetch failed: " . $e->getMessage());
        }

        // ipstack bulk response is a numeric array
        $result = [];

        foreach ($data as $entry) {
            // Ensure entry contains 'ip'
            if (isset($entry['ip'])) {
                $result[$entry['ip']] = $entry;
            }
        }

        return $result;
    }
}
