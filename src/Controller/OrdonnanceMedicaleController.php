<?php

namespace App\Controller;

use App\Entity\OrdonnanceMedicale;
use App\Entity\Patient;
use App\Entity\User;
use App\Repository\OrdonnanceMedicaleRepository;
use App\Repository\PatientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/ordonnances-medicales', name: 'app_ordonnance_')]
class OrdonnanceMedicaleController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(OrdonnanceMedicaleRepository $ordonnanceRepository): Response
    {
        $this->denyUnlessSecretaireOrAdmin();

        return $this->render('ordonnance_medicale/index.html.twig', [
            'ordonnances' => $ordonnanceRepository->findLatest(200),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, PatientRepository $patientRepository, EntityManagerInterface $em): Response
    {
        $this->denyUnlessAdmin();

        $ordonnance = new OrdonnanceMedicale();
        $currentUser = $this->getUser();
        if ($currentUser instanceof User) {
            $ordonnance->setDoctorName($currentUser->getFullName() !== '' ? $currentUser->getFullName() : $currentUser->getEmail());
            $ordonnance->setCabinetPhone($currentUser->getTelephone());
            $ordonnance->setCreatedBy($currentUser);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('create_ordonnance', (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton CSRF invalide.');

                return $this->redirectToRoute('app_ordonnance_new');
            }

            $this->hydrateFromRequest($ordonnance, $request, $patientRepository);
            if (!$ordonnance->getPatient()) {
                $this->addFlash('danger', 'Veuillez sélectionner un patient.');
            } elseif (trim($ordonnance->getPrescription()) === '') {
                $this->addFlash('danger', 'Veuillez saisir la prescription.');
            } else {
                $em->persist($ordonnance);
                $em->flush();
                $this->addFlash('success', 'Ordonnance médicale créée avec succès.');

                return $this->redirectToRoute('app_ordonnance_index');
            }
        }

        return $this->render('ordonnance_medicale/form.html.twig', [
            'ordonnance' => $ordonnance,
            'patients' => $patientRepository->findAllOrdered(),
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(OrdonnanceMedicale $ordonnance, Request $request, PatientRepository $patientRepository, EntityManagerInterface $em): Response
    {
        $this->denyUnlessAdmin();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_ordonnance_' . $ordonnance->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton CSRF invalide.');

                return $this->redirectToRoute('app_ordonnance_edit', ['id' => $ordonnance->getId()]);
            }

            $this->hydrateFromRequest($ordonnance, $request, $patientRepository);
            if (!$ordonnance->getPatient()) {
                $this->addFlash('danger', 'Veuillez sélectionner un patient.');
            } elseif (trim($ordonnance->getPrescription()) === '') {
                $this->addFlash('danger', 'Veuillez saisir la prescription.');
            } else {
                $em->flush();
                $this->addFlash('success', 'Ordonnance médicale modifiée avec succès.');

                return $this->redirectToRoute('app_ordonnance_index');
            }
        }

        return $this->render('ordonnance_medicale/form.html.twig', [
            'ordonnance' => $ordonnance,
            'patients' => $patientRepository->findAllOrdered(),
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/print', name: 'print', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function print(OrdonnanceMedicale $ordonnance): Response
    {
        $this->denyUnlessSecretaireOrAdmin();

        return $this->render('ordonnance_medicale/print.html.twig', [
            'ordonnance' => $ordonnance,
        ]);
    }

    private function hydrateFromRequest(OrdonnanceMedicale $ordonnance, Request $request, PatientRepository $patientRepository): void
    {
        $patientId = (int) $request->request->get('patient_id', 0);
        $patient = $patientId > 0 ? $patientRepository->find($patientId) : null;
        $ordonnance->setPatient($patient instanceof Patient ? $patient : null);

        $ordonnance->setDoctorName(trim((string) $request->request->get('doctor_name', '')) ?: 'Dr.');
        $ordonnance->setDoctorTitle(trim((string) $request->request->get('doctor_title', '')) ?: 'Chirurgien Dentiste');
        $ordonnance->setCabinetName(trim((string) $request->request->get('cabinet_name', '')) ?: 'CABINET DENTAIRE TBIBTECH');
        $ordonnance->setCabinetAddress(trim((string) $request->request->get('cabinet_address', '')) ?: null);
        $ordonnance->setCabinetPhone(trim((string) $request->request->get('cabinet_phone', '')) ?: null);
        $ordonnance->setPrescription(trim((string) $request->request->get('prescription', '')));
        $ordonnance->setObservations(trim((string) $request->request->get('observations', '')) ?: null);
        $ordonnance->setPrescribedAt($this->parseDate((string) $request->request->get('prescribed_at', '')) ?: new \DateTime());

        $currentUser = $this->getUser();
        if ($currentUser instanceof User && !$ordonnance->getCreatedBy()) {
            $ordonnance->setCreatedBy($currentUser);
        }
    }

    private function parseDate(string $value): ?\DateTimeInterface
    {
        if (trim($value) === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return $date ?: null;
    }

    private function denyUnlessSecretaireOrAdmin(): void
    {
        $hasAccess = $this->isGranted('ROLE_ADMIN')
            || $this->isGranted('ROLE_SECRETAIRE')
            || $this->isGranted('ROLE_SECRETAIRE_MATIN')
            || $this->isGranted('ROLE_SECRETAIRE_NUIT')
            || $this->isGranted('ROLE_SECRETAIRE_TEMPSPLEIN');

        if (!$hasAccess) {
            throw $this->createAccessDeniedException('Accès réservé à l\'administration et au secrétariat.');
        }
    }

    private function denyUnlessAdmin(): void
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Seul le docteur (admin) peut créer ou modifier une ordonnance.');
        }
    }
}
