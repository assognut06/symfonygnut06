<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class ManifestationInteretType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('message', TextareaType::class, [
                'label' => 'Votre message à l’entreprise',
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank(message: 'Rédigez un message.'),
                    new Assert\Length(max: 1000, maxMessage: 'Le message ne peut pas dépasser 1 000 caractères.'),
                ],
                'attr' => [
                    'rows' => 6,
                    'maxlength' => 1000,
                    'placeholder' => 'Présentez brièvement votre intérêt pour cette mission.',
                ],
            ])
            ->add('sharePhone', CheckboxType::class, [
                'label' => 'Transmettre également mon numéro de téléphone professionnel à cette entreprise',
                'required' => false,
            ])
            ->add('agreeToTransmit', CheckboxType::class, [
                'label' => 'Je confirme la transmission de mon nom professionnel, de mon courriel et de mon message à cette entreprise pour cette mission uniquement.',
                'required' => true,
                'constraints' => [
                    new Assert\IsTrue(message: 'Vous devez confirmer la transmission avant l’envoi.'),
                ],
            ])
            ->add('send', SubmitType::class, [
                'label' => 'Confirmer et transmettre mon intérêt',
                'attr' => ['class' => 'mi-button mi-button-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'csrf_protection' => true,
            'csrf_token_id' => 'mission_interest_send',
        ]);
    }
}
