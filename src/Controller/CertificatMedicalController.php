<?php

namespace App\Controller;

use App\Entity\CertificatMedical;
use App\Entity\Patient;
use App\Entity\User;
use App\Repository\CertificatMedicalRepository;
use App\Repository\PatientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/certificats-medicaux', name: 'app_certificat_')]
class CertificatMedicalController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CertificatMedicalRepository $certificatRepository): Response
    {
        $this->denyUnlessSecretaireOrAdmin();

        return $this->render('certificat_medical/index.html.twig', [
            'certificats' => $certificatRepository->findLatest(200),
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, PatientRepository $patientRepository, EntityManagerInterface $em): Response
    {
        $this->denyUnlessAdmin();

        $certificat = new CertificatMedical();
        $currentUser = $this->getUser();
        if ($currentUser instanceof User) {
            $certificat->setDoctorName($currentUser->getFullName() !== '' ? $currentUser->getFullName() : $currentUser->getEmail());
            $certificat->setCabinetPhone($currentUser->getTelephone());
            $certificat->setCreatedBy($currentUser);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('create_certificat', (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton CSRF invalide.');

                return $this->redirectToRoute('app_certificat_new');
            }

            $this->hydrateFromRequest($certificat, $request, $patientRepository);
            if (!$certificat->getPatient()) {
                $this->addFlash('danger', 'Veuillez sélectionner un patient.');
            } else {
                $em->persist($certificat);
                $em->flush();
                $this->addFlash('success', 'Certificat médical créé avec succès.');

                return $this->redirectToRoute('app_certificat_index');
            }
        }

        return $this->render('certificat_medical/form.html.twig', [
            'certificat' => $certificat,
            'patients' => $patientRepository->findAllOrdered(),
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(CertificatMedical $certificat, Request $request, PatientRepository $patientRepository, EntityManagerInterface $em): Response
    {
        $this->denyUnlessAdmin();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('edit_certificat_' . $certificat->getId(), (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton CSRF invalide.');

                return $this->redirectToRoute('app_certificat_edit', ['id' => $certificat->getId()]);
            }

            $this->hydrateFromRequest($certificat, $request, $patientRepository);
            if (!$certificat->getPatient()) {
                $this->addFlash('danger', 'Veuillez sélectionner un patient.');
            } else {
                $em->flush();
                $this->addFlash('success', 'Certificat médical modifié avec succès.');

                return $this->redirectToRoute('app_certificat_index');
            }
        }

        return $this->render('certificat_medical/form.html.twig', [
            'certificat' => $certificat,
            'patients' => $patientRepository->findAllOrdered(),
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/print', name: 'print', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function print(CertificatMedical $certificat): Response
    {
        $this->denyUnlessSecretaireOrAdmin();

        return $this->render('certificat_medical/print.html.twig', [
            'certificat' => $certificat,
        ]);
    }

    private function hydrateFromRequest(CertificatMedical $certificat, Request $request, PatientRepository $patientRepository): void
    {
        $patientId = (int) $request->request->get('patient_id', 0);
        $patient = $patientId > 0 ? $patientRepository->find($patientId) : null;
        $certificat->setPatient($patient instanceof Patient ? $patient : null);

        $certificat->setDoctorName(trim((string) $request->request->get('doctor_name', '')) ?: 'Dr.');
        $certificat->setDoctorTitle(trim((string) $request->request->get('doctor_title', '')) ?: 'Chirurgien Dentiste');
        $certificat->setCabinetName(trim((string) $request->request->get('cabinet_name', '')) ?: 'CABINET DENTAIRE TBIBTECH');
        $certificat->setCabinetAddress(trim((string) $request->request->get('cabinet_address', '')) ?: null);
        $certificat->setCabinetPhone(trim((string) $request->request->get('cabinet_phone', '')) ?: null);

        $restDays = trim((string) $request->request->get('rest_days', ''));
        $certificat->setRestDays($restDays !== '' ? max(0, (int) $restDays) : null);

        $certificat->setRestFrom($this->parseDate((string) $request->request->get('rest_from', '')));
        $certificat->setRestTo($this->parseDate((string) $request->request->get('rest_to', '')));
        $certificat->setExaminedAt($this->parseDate((string) $request->request->get('examined_at', '')) ?: new \DateTime());

        $currentUser = $this->getUser();
        if ($currentUser instanceof User && !$certificat->getCreatedBy()) {
            $certificat->setCreatedBy($currentUser);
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
            throw $this->createAccessDeniedException('Seul le docteur (admin) peut créer ou modifier un certificat.');
        }
    }
}
