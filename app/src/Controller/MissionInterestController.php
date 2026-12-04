<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\ManifestationInteret;
use App\Entity\ManifestationInteretEvent;
use App\Entity\Mission;
use App\Entity\Tih;
use App\Entity\User;
use App\Form\ManifestationInteretType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TIH')]
final class MissionInterestController extends AbstractController
{
    #[Route('/missions/{id}/interet', name: 'mission_interest_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();
        $tih = $this->getTih($entityManager, $user);
        $mission = $entityManager->getRepository(Mission::class)->find($id);

        if (!$mission instanceof Mission || !$mission->isPubliclyVisible()) {
            throw $this->createNotFoundException('Cette mission n’est plus disponible.');
        }

        $existing = $entityManager->getRepository(ManifestationInteret::class)->findOneBy([
            'mission' => $mission,
            'tih' => $tih,
        ]);

        if ($existing instanceof ManifestationInteret && $existing->isActive()) {
            $this->addFlash('info', 'Vous avez déjà manifesté votre intérêt pour cette mission.');
            return $this->redirectToRoute('mission_interest_index');
        }

        $firstName = $this->getOptionalValue($tih, ['getFirstName', 'getFirstname']);
        $lastName = $this->getOptionalValue($tih, ['getLastName', 'getLastname']);
        $professionalName = trim($firstName . ' ' . $lastName);
        $professionalEmail = $this->getOptionalValue($tih, ['getProfessionalEmail']);

        if ($professionalEmail === '') {
            $professionalEmail = (string) $user->getEmail();
        }

        $professionalPhone = $this->getOptionalValue($tih, ['getPhone']);

        $form = $this->createForm(ManifestationInteretType::class, [
            'message' => '',
            'sharePhone' => false,
            'agreeToTransmit' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $message = trim((string) ($data['message'] ?? ''));
            $sharePhone = ($data['sharePhone'] ?? false) === true;
            $agreed = ($data['agreeToTransmit'] ?? false) === true;

            if ($professionalName === '' || mb_strlen($professionalName) > 160) {
                $form->addError(new FormError('Complétez votre nom et votre prénom dans votre profil TIH avant de transmettre votre intérêt.'));
            }

            if (!filter_var($professionalEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($professionalEmail) > 180) {
                $form->addError(new FormError('Votre courriel professionnel doit être renseigné et valide.'));
            }

            if ($sharePhone && ($professionalPhone === '' || mb_strlen($professionalPhone) > 30)) {
                $form->addError(new FormError('Votre téléphone professionnel n’est pas disponible dans votre profil TIH.'));
            }

            if (!$agreed) {
                $form->addError(new FormError('La confirmation de transmission est obligatoire.'));
            }

            if ($existing instanceof ManifestationInteret) {
                $secondsSincePrevious = time() - $existing->getSubmittedAt()->getTimestamp();
                if ($secondsSincePrevious < 3600) {
                    $form->addError(new FormError('Patientez au moins une heure avant de transmettre à nouveau un intérêt retiré.'));
                }
            }

            $maxPerDay = $this->dailyLimit();
            $since = new \DateTimeImmutable('-24 hours');
            $sentRecently = (int) $entityManager->getRepository(ManifestationInteretEvent::class)
                ->createQueryBuilder('e')
                ->select('COUNT(e.id)')
                ->where('e.actor = :actor')
                ->andWhere('e.action IN (:actions)')
                ->andWhere('e.occurredAt >= :since')
                ->setParameter('actor', $user)
                ->setParameter('actions', [
                    ManifestationInteretEvent::ACTION_SENT,
                    ManifestationInteretEvent::ACTION_RESENT,
                ])
                ->setParameter('since', $since)
                ->getQuery()
                ->getSingleScalarResult();

            if ($sentRecently >= $maxPerDay) {
                $form->addError(new FormError('Limite d’envois atteinte. Réessayez dans 24 heures.'));
            }

            if ($form->isValid()) {
                $phoneToShare = $sharePhone ? $professionalPhone : null;

                if ($existing instanceof ManifestationInteret) {
                    $existing->resend($message, $professionalName, $professionalEmail, $phoneToShare);
                    $interest = $existing;
                    $action = ManifestationInteretEvent::ACTION_RESENT;
                } else {
                    $interest = new ManifestationInteret(
                        $mission,
                        $tih,
                        $message,
                        $professionalName,
                        $professionalEmail,
                        $phoneToShare
                    );
                    $entityManager->persist($interest);
                    $action = ManifestationInteretEvent::ACTION_SENT;
                }

                $entityManager->persist(new ManifestationInteretEvent($interest, $user, $action));

                try {
                    $entityManager->flush();
                } catch (UniqueConstraintViolationException) {
                    $this->addFlash('warning', 'Une manifestation d’intérêt existe déjà pour cette mission.');
                    return $this->redirectToRoute('mission_interest_index');
                }

                $this->addFlash('success', 'Votre manifestation d’intérêt a bien été transmise à l’entreprise.');
                return $this->redirectToRoute('mission_interest_index');
            }
        }

        return $this->privateResponse($this->render('mission_interest/new.html.twig', [
            'mission' => $mission,
            'form' => $form->createView(),
            'professionalName' => $professionalName,
            'professionalEmail' => $professionalEmail,
            'professionalPhone' => $professionalPhone,
            'isResubmission' => $existing instanceof ManifestationInteret,
        ]));
    }

    #[Route('/mes-interets', name: 'mission_interest_index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $tih = $this->getTih($entityManager, $this->getCurrentUser());

        $interests = $entityManager->getRepository(ManifestationInteret::class)
            ->findBy(['tih' => $tih], ['submittedAt' => 'DESC', 'id' => 'DESC']);

        return $this->privateResponse($this->render('mission_interest/index.html.twig', [
            'interests' => $interests,
        ]));
    }

    #[Route('/mes-interets/{id}/retirer', name: 'mission_interest_withdraw', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function withdraw(int $id, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getCurrentUser();
        $tih = $this->getTih($entityManager, $user);
        $interest = $entityManager->getRepository(ManifestationInteret::class)
            ->findOneBy(['id' => $id, 'tih' => $tih]);

        if (!$interest instanceof ManifestationInteret) {
            throw $this->createNotFoundException('Manifestation introuvable.');
        }

        if (!$this->isCsrfTokenValid('interest_withdraw_' . $id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        if (!$interest->isActive()) {
            $this->addFlash('info', 'Cette manifestation a déjà été retirée.');
            return $this->redirectToRoute('mission_interest_index');
        }

        $interest->withdraw();
        $entityManager->persist(new ManifestationInteretEvent(
            $interest,
            $user,
            ManifestationInteretEvent::ACTION_WITHDRAWN
        ));
        $entityManager->flush();
        $this->addFlash('success', 'Votre manifestation a été retirée. L’entreprise ne peut plus accéder à son contenu depuis la plateforme.');

        return $this->redirectToRoute('mission_interest_index');
    }

    private function getCurrentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Connexion requise.');
        }
        return $user;
    }

    private function getTih(EntityManagerInterface $entityManager, User $user): Tih
    {
        $tih = $entityManager->getRepository(Tih::class)->findOneBy(['user' => $user]);
        if (!$tih instanceof Tih) {
            throw $this->createAccessDeniedException('Un profil TIH lié à votre compte est nécessaire.');
        }
        return $tih;
    }

    private function getOptionalValue(object $object, array $methods): string
    {
        foreach ($methods as $method) {
            if (method_exists($object, $method)) {
                $value = $object->{$method}();
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }
        return '';
    }

    private function dailyLimit(): int
    {
        $raw = $_SERVER['GNUT_INTEREST_MAX_PER_DAY']
            ?? $_ENV['GNUT_INTEREST_MAX_PER_DAY']
            ?? (getenv('GNUT_INTEREST_MAX_PER_DAY') ?: 5);

        return max(1, min(100, (int) $raw));
    }

    private function privateResponse(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        return $response;
    }
}
