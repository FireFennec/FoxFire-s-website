<?php

declare(strict_types=1);

namespace App\Form\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class ProfilePictureType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder->add('profilePicture', FileType::class, [
            'label' => 'Profile Picture',
            'mapped' => false,
            'required' => true,
            'attr' => [
                'accept' => 'image/jpeg,image/png,image/webp',
            ],
            'constraints' => [
                new Assert\NotBlank(
                    message: 'Please select an image.'
                ),
                new Assert\Image(
                    maxSize: 2097152,
                    mimeTypes: [
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                    ],
                    maxWidth: 4096,
                    maxHeight: 4096,
                    maxSizeMessage: 'The image must not exceed 2 MB.',
                    mimeTypesMessage: 'Please upload a JPG, PNG or WebP image.',
                ),
            ],
        ]);
    }

    public function configureOptions(
        OptionsResolver $resolver
    ): void {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_token_id' => 'profile_picture_upload',
        ]);
    }
}
