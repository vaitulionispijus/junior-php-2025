<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\IpAddress;
use App\Entity\BlacklistedIp;
use Doctrine\ORM\EntityManagerInterface;

class IpBlacklistService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

        /**
         * Add an IP to the blacklist
    */
    public function addToBlacklist(string $ip): BlacklistedIp
    {
        $ipRepo = $this->em->getRepository(IpAddress::class);
        $blacklistRepo = $this->em->getRepository(BlacklistedIp::class);

        /** @var IpAddress|null $ipEntity */
        $ipEntity = $ipRepo->find($ip);

        if (!$ipEntity) {
            throw new \Exception("IP not found in database, cannot blacklist.");
        }

        if ($blacklistRepo->findOneBy(['ipAddress' => $ipEntity])) {
            throw new \Exception("IP is already blacklisted.");
        }

        $blacklisted = new BlacklistedIp();
        $blacklisted->setIpAddress($ipEntity);

        $this->em->persist($blacklisted);
        $this->em->flush();

        return $blacklisted;
    }

    /**
        * Remove an IP from the blacklist
    */
    public function removeFromBlacklist(string $ip): void
    {
        $ipRepo = $this->em->getRepository(IpAddress::class);
        $blacklistRepo = $this->em->getRepository(BlacklistedIp::class);

        /** @var IpAddress|null $ipEntity */
        $ipEntity = $ipRepo->find($ip);
        if (!$ipEntity) {
            throw new \Exception("IP not found in database.");
        }

        /** @var BlacklistedIp|null $blacklisted */
        $blacklisted = $blacklistRepo->findOneBy(['ipAddress' => $ipEntity]);
        if (!$blacklisted) {
            throw new \Exception("IP is not blacklisted.");
        }

        $this->em->remove($blacklisted);
        $this->em->flush();
    }
}