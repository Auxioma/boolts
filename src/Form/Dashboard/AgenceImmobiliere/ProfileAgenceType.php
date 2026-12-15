<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 *
 * Ce code source est la propriété exclusive de Auxioma Web Agency et Pastelit Co.
 * Toute reproduction, modification, distribution ou utilisation sans autorisation préalable est interdite.
 */

namespace App\Form\Dashboard\AgenceImmobiliere;

use App\Entity\Devise;
use App\Entity\FuseauHoraire;
use App\Entity\LangueParler;
use App\Entity\Langues;
use App\Entity\User;
use App\Repository\DeviseRepository;
use App\Repository\FuseauHoraireRepository;
use App\Repository\LangueParlerRepository;
use App\Repository\LanguesRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Vich\UploaderBundle\Form\Type\VichImageType;

class ProfileAgenceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom')
            ->add('nom')
            ->add('email')
            ->add('telephone', TelType::class, [
                'label' => 'form.phone.label',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'data-phone-target' => 'input',
                ],
            ])
            ->add('adresse')
            ->add('adresseComplement')
            ->add('ville')
            ->add('codePostal')
            ->add('pays')

->add('entreprise', TextType::class, [
    'required' => false,
    'attr' => [
        'maxlength' => 255,
    ],
    'constraints' => [
        new Length(max: 255),
    ],
])
            ->add('description', TextareaType::class, [
                'required' => false,
                'attr' => [
                    'maxlength' => 500,
                    'rows' => 3,
                    'onkeydown' => "if (event.key === 'Enter') event.preventDefault();",
                ],
                'constraints' => [
                    new Length(max: 500),
                ],
            ])

            ->add('numeroContact', TelType::class, [
                'label' => 'form.phone.label',
                'required' => false,
                'attr' => [
                    'class' => 'form-control',
                    'data-phone-target' => 'input',
                ],
            ])

            ->add('adresseContact')
            ->add('codePostalContact')
            ->add('villeContact')
            ->add('paysContact')
            ->add('emailContact')

            ->add('imageFile', VichImageType::class, [
                'required' => false,
                'label' => 'form.profile_picture.label',
                'allow_delete' => false,
                'download_uri' => false,
                'image_uri' => false,
                'asset_helper' => true,
            ])

        ->add('whatsApp', TelType::class, [
            'label' => 'form.phone.label',
            'required' => false,
            'attr' => [
                'class' => 'form-control',
                'data-phone-target' => 'input',
            ],
        ])

            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,

                'options' => [
                    'attr' => [
                        'autocomplete' => 'new-password',
                    ],
                ],

                'first_options' => [
                    'toggle' => true,

                    // ⚠️ DOIT être string (pas bool)
                    'visible_label' => '',
                    'hidden_label' => '',

                    // icônes
                    'visible_icon' => 'eye',
                    'hidden_icon' => 'eye-slash',

                    // ⚠️ DOIT être tableau
                    'button_classes' => ['password-toggle-button'],
                    'toggle_container_classes' => ['password-toggle'],

                    'label' => 'form.password.new',
                    'attr' => [
                        'class' => 'form-control password-input',
                        'placeholder' => 'form.password.placeholder',
                    ],

                    'constraints' => [
                        new NotBlank(
                            message: 'form.password.error.blank'
                        ),
                        new Length(
                            min: 8,
                            max: 4096,
                            minMessage: 'form.password.error.min',
                            maxMessage: 'form.password.error.max',
                        ),
                    ],
                ],

                'second_options' => [
                    'toggle' => true,

                    'visible_label' => '',
                    'hidden_label' => '',

                    'visible_icon' => 'eye',
                    'hidden_icon' => 'eye-slash',

                    'button_classes' => ['password-toggle-button'],
                    'toggle_container_classes' => ['password-toggle'],

                    'label' => 'form.password.repeat',
                    'attr' => [
                        'placeholder' => 'form.password.confirm_placeholder',
                        'class' => 'form-control password-input mt-8 mb-12',
                    ],
                ],

                'invalid_message' => 'form.password.error.mismatch',
                'mapped' => false,
            ])

            ->add('langues', EntityType::class, [
                'class' => Langues::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'form.language.placeholder',
                'query_builder' => static function (LanguesRepository $repository) {
                    return $repository->createQueryBuilder('langue')
                        ->orderBy('langue.name', 'ASC');
                },
            ])

            ->add('devise', EntityType::class, [
                'class' => Devise::class,
                'choice_label' => 'nom',
                'required' => false,
                'placeholder' => 'form.currency.placeholder',
                'query_builder' => static function (DeviseRepository $repository) {
                    return $repository->createQueryBuilder('devise')
                        ->orderBy('devise.nom', 'ASC');
                },
            ])
            ->add('fuseauHoraire', EntityType::class, [
                'class' => FuseauHoraire::class,
                'choice_label' => 'nom',
                'query_builder' => static function (FuseauHoraireRepository $repository) {
                    return $repository->createOrderedByUtcQueryBuilder();
                },
            ])
            ->add('horaireOuvertures', CollectionType::class, [
                'entry_type' => OpenHourType::class,
                'entry_options' => [
                    'label' => false,
                ],
                'required' => false,
                'label' => false,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ])

->add('langueParlers', EntityType::class, [
    'class' => LangueParler::class,
    'choice_label' => 'labelWithFlag',
    'query_builder' => static fn (LangueParlerRepository $repository) => $repository->createQueryBuilder('l')->orderBy('l.name', 'ASC'),
    'required' => false,
    'multiple' => true,
    'expanded' => false,
    'placeholder' => 'form.language.search',
    'attr' => [
        'class' => 'agency-languages-select d-none',
        'data-languages-target' => 'select',
    ],
])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'csrf_protection' => false,
        ]);
    }
}
