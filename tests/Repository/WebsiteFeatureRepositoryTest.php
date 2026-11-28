<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Repository\WebsiteFeatureRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\WebsiteFeature;
use App\Model\FeaturePriorityEnum;
use App\Model\FeaturesStatusEnum;

class WebsiteFeatureRepositoryTest extends KernelTestCase
{
    private WebsiteFeatureRepository $repository;
    private EntityManagerInterface $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->entityManager = $container->get(EntityManagerInterface::class);
        $this->repository = $container->get(WebsiteFeatureRepository::class);

        $this->connection = $this->entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        $this->entityManager->close();

        parent::tearDown();
    }

    public function testFindRecentlyCompletedReturnsMaximumFifteenFeatures(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $feature = new WebsiteFeature();

            $feature->setName('Test completed feature ' . $i);
            $feature->setDescription('Repository integration test');
            $feature->setStatus(FeaturesStatusEnum::COMPLETED_FEATURE);
            $feature->setPriority(FeaturePriorityEnum::ANYTIME);

            $this->entityManager->persist($feature);
        }

        $this->entityManager->flush();

        $completedFeatures = $this->repository->findRecentlyCompleted();

        self::assertCount(15, $completedFeatures);
    }

    public function testFindRecentlyCompletedReturnsFeaturesInCompletionOrder(): void
    {
        $features = [
            [
                'name' => 'Older Completed Feature',
                'status' => FeaturesStatusEnum::COMPLETED_FEATURE,
                'priority' => FeaturePriorityEnum::ASAP,
                'completedAt' => '2026-01-10 12:00:00',
            ],
            [
                'name' => 'Newest Completed Feature A',
                'status' => FeaturesStatusEnum::COMPLETED_FEATURE,
                'priority' => FeaturePriorityEnum::SOON,
                'completedAt' => '2026-03-10 12:00:00',
            ],
            [
                'name' => 'Middle Completed Feature',
                'status' => FeaturesStatusEnum::COMPLETED_FEATURE,
                'priority' => FeaturePriorityEnum::HIGH_PRIORITY,
                'completedAt' => '2026-02-10 12:00:00',
            ],
            [
                'name' => 'Newest Completed Feature B',
                'status' => FeaturesStatusEnum::COMPLETED_FEATURE,
                'priority' => FeaturePriorityEnum::NICE_TO_HAVE,
                'completedAt' => '2026-03-10 12:00:00',
            ],
            [
                'name' => 'Unfinished New Feature',
                'status' => FeaturesStatusEnum::NEW_FEATURE,
                'priority' => FeaturePriorityEnum::ASAP,
                'completedAt' => null,
            ],
            [
                'name' => 'Unfinished Update Feature',
                'status' => FeaturesStatusEnum::UPDATE_FEATURE,
                'priority' => FeaturePriorityEnum::ASAP,
                'completedAt' => null,
            ],
        ];

        foreach ($features as $data) {
            $feature = (new WebsiteFeature())
                ->setName($data['name'])
                ->setDescription('Repository ordering test.')
                ->setStatus($data['status'])
                ->setPriority($data['priority'])
                ->setCompletedAt(
                    $data['completedAt'] !== null
                        ? new \DateTimeImmutable($data['completedAt'])
                        : null
                );

            $this->entityManager->persist($feature);
            $this->entityManager->flush();
        }

        $this->entityManager->clear();

        $completedFeatures = $this->repository->findRecentlyCompleted();

        self::assertCount(4, $completedFeatures);

        $featureNames = array_map(
            static fn (WebsiteFeature $feature): ?string => $feature->getName(),
            $completedFeatures
        );

        self::assertSame([
            'Newest Completed Feature B',
            'Newest Completed Feature A',
            'Middle Completed Feature',
            'Older Completed Feature',
        ], $featureNames);
    }
}
