<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Business;
use App\Enum\BusinessCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

class BusinessType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            // The properties are not nullable: an empty field must become an empty string.
            ->add('name', TextType::class, ['empty_data' => ''])
            ->add('category', EnumType::class, [
                'class' => BusinessCategory::class,
                'placeholder' => 'business.form.choose_category',
            ])
            ->add('descriptionEs', TextareaType::class, [
                'empty_data' => '',
                'attr' => ['rows' => 5],
            ])
            ->add('descriptionEn', TextareaType::class, [
                'help' => 'business.form.help.translation',
                'required' => false,
                'attr' => ['rows' => 5],
            ])
            ->add('descriptionDe', TextareaType::class, [
                'help' => 'business.form.help.translation',
                'required' => false,
                'attr' => ['rows' => 5],
            ])
            ->add('address', TextType::class, ['required' => false])
            ->add('latitude', NumberType::class, [
                'required' => false,
                'scale' => 6,
                'help' => 'business.form.help.latitude',
            ])
            ->add('longitude', NumberType::class, [
                'required' => false,
                'scale' => 6,
                'help' => 'business.form.help.longitude',
            ])
            ->add('phone', TelType::class, ['required' => false])
            ->add('whatsapp', TelType::class, [
                'required' => false,
                'help' => 'business.form.help.whatsapp',
            ])
            ->add('website', UrlType::class, [
                'required' => false,
                'default_protocol' => 'https',
            ])
            ->add('openingHours', TextareaType::class, [
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('photoFile', FileType::class, [
                'mapped' => false,
                'required' => false,
                'help' => 'business.form.help.photo',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Image(maxSize: '2M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp']),
                ],
            ])
        ;

        if ($options['has_photo']) {
            $builder->add('removePhoto', CheckboxType::class, [
                'mapped' => false,
                'required' => false,
            ]);
        }

        $builder->add('published', CheckboxType::class, [
            'required' => false,
            'help' => 'business.form.help.published',
        ]);
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Business::class,
            'has_photo' => false,
            'label_format' => 'business.form.%name%',
        ]);
        $resolver->setAllowedTypes('has_photo', 'bool');
    }
}
