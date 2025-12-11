<?php

namespace App\Repository;

use App\Entity\Device;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Device>
 */
class DeviceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Device::class);
    }

    public function save(Device $device, bool $flush = true): void
    {
        $this->_em->persist($device);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function remove(Device $device, bool $flush = true): void
    {
        $this->_em->remove($device);
        if ($flush) {
            $this->_em->flush();
        }
    }

    public function findByDeviceToken(string $token): ?Device
    {
        return $this->findOneBy(['deviceToken' => $token]);
    }

    public function findByPlatFormEndpoinArn(string $endpointArn): ?Device
    {
        return $this->findOneBy(['endpointArn' => $endpointArn]);
    }

    // You can add more custom query methods here
}
