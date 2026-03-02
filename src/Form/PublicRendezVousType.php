<?php

namespace App\Form;

use App\Dto\PublicRendezVousRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PublicRendezVousType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'Nom complet',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'maxlength' => 150,
                    'minlength' => 3,
                    'required' => true,
                ],
            ])
            ->add('phone', TextType::class, [
                'label' => 'Téléphone',
                'required' => true,
                'attr' => [
                    'class' => 'form-control',
                    'maxlength' => 8,
                    'pattern' => '[2459][0-9]{7}',
                    'inputmode' => 'numeric',
                    'required' => true,
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email (optionnel)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'maxlength' => 180,
                ],
            ])
            ->add('birthDate', DateType::class, [
                'label' => 'Date de naissance (optionnel)',
                'required' => false,
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control',
                ],
            ])
            ->add('sexe', ChoiceType::class, [
                'label' => 'Sexe',
                'required' => true,
                'placeholder' => 'Choisissez votre sexe',
                'choices' => [
                    'Homme' => 'Homme',
                    'Femme' => 'Femme',
                ],
                'attr' => [
                    'class' => 'form-select',
                    'required' => true,
                ],
            ])
            ->add('serviceType', ChoiceType::class, [
                'label' => 'Type de service',
                'required' => true,
                'placeholder' => 'Sélectionnez un service',
                'choices' => [
                    'Consultation' => 'consultation',
                    'Détartrage' => 'detartrage',
                    'Extraction' => 'extraction',
                    'Blanchiment' => 'blanchiment',
                    'Urgence' => 'urgence',
                ],
                'attr' => [
                    'class' => 'form-select',
                    'required' => true,
                ],
            ])
            ->add('appointmentDate', DateType::class, [
                'label' => 'Date du rendez-vous',
                'required' => true,
                'widget' => 'single_text',
                'attr' => [
                    'class' => 'form-control',
                    'required' => true,
                ],
            ])
            ->add('shift', ChoiceType::class, [
                'label' => 'Shift',
                'required' => true,
                'placeholder' => 'Sélectionnez un shift',
                'choices' => [
                    'MATIN (08:00 – 13:30)' => 'morning',
                    'SOIR (14:00 – 20:00)' => 'afternoon',
                ],
                'attr' => [
                    'class' => 'form-select',
                    'required' => true,
                ],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message (optionnel)',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 5,
                    'maxlength' => 800,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PublicRendezVousRequest::class,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'public_rendez_vous',
        ]);
    }
}
