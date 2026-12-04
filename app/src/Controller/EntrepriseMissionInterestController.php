<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\CompteEntreprise;
use App\Entity\ManifestationInteret;
use App\Entity\Mission;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/entreprise/missions', name: 'entreprise_mission_interests_')]
#[IsGranted('ROLE_ENTREPRISE')]
final class EntrepriseMissionInterestController extends AbstractController
{
    #[Route('/{id}/interets', name: 'index', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function index(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Connexion requise.');
        }

        $company = $entityManager->getRepository(CompteEntreprise::class)
            ->findOneBy(['user' => $user]);

        if (!$company instanceof CompteEntreprise || !$company->isApproved()) {
            throw $this->createAccessDeniedException('Le compte entreprise doit être approuvé.');
        }

        $mission = $entityManager->getRepository(Mission::class)
            ->findOneBy(['id' => $id, 'compteEntreprise' => $company]);

        if (!$mission instanceof Mission) {
            throw $this->createNotFoundException('Mission introuvable.');
        }

        $rawPage = $request->query->get('page', '1');
        $page = filter_var((string) $rawPage, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]) ?: 1;

        $repository = $entityManager->getRepository(ManifestationInteret::class);
        $baseQuery = $repository->createQueryBuilder('i')
            ->where('i.mission = :mission')
            ->andWhere('i.withdrawnAt IS NULL')
            ->setParameter('mission', $mission);

        $total = (int) (clone $baseQuery)
            ->select('COUNT(i.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $totalPages = max(1, (int) ceil($total / 20));
        $page = min($page, $totalPages);

        $interests = $baseQuery
            ->orderBy('i.submittedAt', 'DESC')
            ->addOrderBy('i.id', 'DESC')
            ->setFirstResult(($page - 1) * 20)
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();

        $response = $this->render('entreprise_mission_interest/index.html.twig', [
            'mission' => $mission,
            'interests' => $interests,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
