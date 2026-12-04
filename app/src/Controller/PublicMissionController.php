<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\CompteEntreprise;
use App\Entity\Competence;
use App\Entity\Mission;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/missions', name: 'public_mission_')]
final class PublicMissionController extends AbstractController
{
    private const PAGE_SIZE = 12;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $query = $request->query->all();
        $search = $this->getString($query, 'q', 100);
        $domains = $this->getValues($query, 'domaines');
        $zones = $this->getValues($query, 'zones');
        $modalities = array_values(array_intersect(
            $this->getValues($query, 'modalites'),
            [Mission::MODALITY_REMOTE, Mission::MODALITY_ONSITE, Mission::MODALITY_HYBRID]
        ));
        $competenceIds = [];

        foreach ($this->getValues($query, 'competences') as $value) {
            if (ctype_digit($value) && (int) $value > 0) {
                $competenceIds[] = (int) $value;
            }
        }

        $competenceIds = array_values(array_unique($competenceIds));
        $rawDate = $this->getString($query, 'dateDebut', 10);
        $startDate = $rawDate !== ''
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $rawDate)
            : false;

        if ($startDate === false || $startDate->format('Y-m-d') !== $rawDate) {
            $startDate = null;
        }

        $sort = $this->getString($query, 'tri', 20);
        if (!in_array($sort, ['publication', 'date_limite'], true)) {
            $sort = 'publication';
        }

        $rawPage = $query['page'] ?? 1;
        $page = is_scalar($rawPage)
            ? filter_var((string) $rawPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $page = $page === false ? 1 : $page;

        $qb = $this->publicMissions($entityManager);
        if ($search !== '') {
            $keywords = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach (array_slice($keywords, 0, 8) as $index => $word) {
                $name = 'keyword' . $index;
                $qb->andWhere("(LOWER(m.titre) LIKE :$name OR LOWER(m.description) LIKE :$name)")
                    ->setParameter($name, '%' . mb_strtolower($word) . '%');
            }
        }

        if ($domains !== []) {
            $qb->andWhere('m.domaine IN (:domains)')->setParameter('domains', $domains);
        }
        if ($zones !== []) {
            $qb->andWhere('m.zone IN (:zones)')->setParameter('zones', $zones);
        }
        if ($modalities !== []) {
            $qb->andWhere('m.modalite IN (:modalities)')->setParameter('modalities', $modalities);
        }
        if ($competenceIds !== []) {
            $qb->innerJoin('m.competences', 'selectedCompetence')
                ->andWhere('selectedCompetence.id IN (:competenceIds)')
                ->setParameter('competenceIds', $competenceIds);
        }
        if ($startDate !== null) {
            $qb->andWhere('m.dateDebutSouhaitee >= :startDate')
                ->setParameter('startDate', $startDate, Types::DATE_IMMUTABLE);
        }

        $total = (int) (clone $qb)
            ->select('COUNT(DISTINCT m.id)')
            ->getQuery()
            ->getSingleScalarResult();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $totalPages);

        $idQuery = (clone $qb)->select(
            'DISTINCT m.id AS missionId, m.publishedAt AS publicationDate, m.dateLimiteReponse AS deadline'
        );
        if ($sort === 'date_limite') {
            $idQuery->orderBy('m.dateLimiteReponse', 'ASC');
        } else {
            $idQuery->orderBy('m.publishedAt', 'DESC');
        }
        $idRows = $idQuery
            ->addOrderBy('m.id', 'DESC')
            ->setFirstResult(($page - 1) * self::PAGE_SIZE)
            ->setMaxResults(self::PAGE_SIZE)
            ->getQuery()
            ->getScalarResult();
        $ids = array_map(static fn (array $row): int => (int) $row['missionId'], $idRows);

        $missions = [];
        if ($ids !== []) {
            $entities = $this->publicMissions($entityManager)
                ->addSelect('c', 'skill')
                ->leftJoin('m.competences', 'skill')
                ->andWhere('m.id IN (:ids)')
                ->setParameter('ids', $ids)
                ->getQuery()
                ->getResult();
            $byId = [];
            foreach ($entities as $mission) {
                $byId[$mission->getId()] = $this->publicData($mission);
            }
            foreach ($ids as $id) {
                if (isset($byId[$id])) {
                    $missions[] = $byId[$id];
                }
            }
        }

        $competences = [];
        foreach ($entityManager->getRepository(Competence::class)->findAll() as $competence) {
            $competences[] = [
                'id' => $competence->getId(),
                'label' => $this->competenceLabel($competence),
            ];
        }
        usort($competences, static fn (array $a, array $b): int => strcmp(
            mb_strtolower($a['label']),
            mb_strtolower($b['label'])
        ));

        $domainRows = (clone $this->publicMissions($entityManager))
            ->select('DISTINCT m.domaine AS value')
            ->andWhere('m.domaine IS NOT NULL')
            ->orderBy('m.domaine', 'ASC')
            ->getQuery()
            ->getScalarResult();
        $zoneRows = (clone $this->publicMissions($entityManager))
            ->select('DISTINCT m.zone AS value')
            ->andWhere('m.zone IS NOT NULL')
            ->orderBy('m.zone', 'ASC')
            ->getQuery()
            ->getScalarResult();

        $response = $this->render('public_mission/index.html.twig', [
            'missions' => $missions,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => [
                'q' => $search,
                'domaines' => $domains,
                'zones' => $zones,
                'modalites' => $modalities,
                'competences' => $competenceIds,
                'dateDebut' => $startDate?->format('Y-m-d') ?? '',
                'tri' => $sort,
            ],
            'availableCompetences' => $competences,
            'availableDomains' => array_column($domainRows, 'value'),
            'availableZones' => array_column($zoneRows, 'value'),
        ]);
        $response->headers->set('Cache-Control', 'no-store, max-age=0');

        return $response;
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $entityManager): Response
    {
        $mission = $this->publicMissions($entityManager)
            ->addSelect('c', 'skill')
            ->leftJoin('m.competences', 'skill')
            ->andWhere('m.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$mission instanceof Mission) {
            throw $this->createNotFoundException('Cette mission est indisponible.');
        }

        $response = $this->render('public_mission/show.html.twig', [
            'mission' => $this->publicData($mission),
        ]);
        $response->headers->set('Cache-Control', 'no-store, max-age=0');

        return $response;
    }

    private function publicMissions(EntityManagerInterface $entityManager): QueryBuilder
    {
        return $entityManager->getRepository(Mission::class)
            ->createQueryBuilder('m')
            ->innerJoin('m.compteEntreprise', 'c')
            ->andWhere('m.statut = :published')
            ->andWhere('c.statut = :approved')
            ->andWhere('m.dateLimiteReponse >= :today')
            ->setParameter('published', Mission::STATUS_PUBLISHED)
            ->setParameter('approved', CompteEntreprise::STATUS_APPROVED)
            ->setParameter('today', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE);
    }

    private function getString(array $query, string $key, int $maxLength): string
    {
        $value = $query[$key] ?? '';
        return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
    }

    private function getValues(array $query, string $key): array
    {
        $values = $query[$key] ?? [];
        if (!is_array($values)) {
            $values = [$values];
        }
        $result = [];
        foreach (array_slice($values, 0, 20) as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '' && mb_strlen($value) <= 120) {
                $result[] = $value;
            }
        }
        return array_values(array_unique($result));
    }

    private function competenceLabel(Competence $competence): string
    {
        foreach (['getName', 'getLibelle', 'getNom'] as $getter) {
            if (method_exists($competence, $getter)) {
                $value = $competence->{$getter}();
                if (is_string($value) && trim($value) !== '') {
                    return $value;
                }
            }
        }
        return 'Compétence #' . $competence->getId();
    }

    private function publicData(Mission $mission): array
    {
        $competences = [];
        foreach ($mission->getCompetences() as $competence) {
            $competences[] = [
                'id' => $competence->getId(),
                'label' => $this->competenceLabel($competence),
            ];
        }

        return [
            'id' => $mission->getId(),
            'titre' => $mission->getTitre(),
            'description' => $mission->getDescription(),
            'raisonSociale' => $mission->getCompteEntreprise()->getRaisonSociale(),
            'competences' => $competences,
            'domaine' => $mission->getDomaine(),
            'zone' => $mission->getZone(),
            'modalite' => $mission->getModalite(),
            'dateDebutSouhaitee' => $mission->getDateDebutSouhaitee(),
            'dureeEstimee' => $mission->getDureeEstimee(),
            'dateLimiteReponse' => $mission->getDateLimiteReponse(),
            'budgetMin' => $mission->getBudgetMin(),
            'budgetMax' => $mission->getBudgetMax(),
            'uniteBudget' => $mission->getUniteBudget(),
            'publishedAt' => $mission->getPublishedAt(),
        ];
    }
}
