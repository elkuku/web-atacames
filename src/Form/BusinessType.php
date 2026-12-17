<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Business;
use App\Entity\BusinessPhoto;
use App\Enum\BusinessCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\Upload\Form\UploadType;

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
            ->add('description', TextareaType::class, [
                'empty_data' => '',
                'attr' => ['rows' => 3],
            ])
            ->add('address', TextType::class, ['required' => false])
            ->add('latitude', NumberType::class, [
                'required' => false,
                'scale' => 6,
                'attr' => ['placeholder' => 'business.form.placeholder.latitude'],
            ])
            ->add('longitude', NumberType::class, [
                'required' => false,
                'scale' => 6,
                'attr' => ['placeholder' => 'business.form.placeholder.longitude'],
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
                'attr' => ['rows' => 2],
            ])
            ->add('photos', CollectionType::class, [
                'mapped' => false,
                'entry_type' => BusinessPhotoType::class,
                'data' => $this->getPhotosById($options['data'] ?? null),
            ])
            // The limits for size and type are in config/packages/ux_upload.yaml.
            ->add('photoFiles', UploadType::class, [
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'max_files' => 20,
                'layout' => 'dropzone',
                'show_preview' => true,
                'help_text' => '',
                'help' => 'business.form.help.photos',
            ])
            ->add('published', CheckboxType::class, [
                'required' => false,
                'help' => 'business.form.help.published',
                'label_attr' => ['class' => 'checkbox-switch'],
            ])
        ;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Business::class,
            'label_format' => 'business.form.%name%',
        ]);
    }

    /**
     * The IDs become the names of the fields. With a list index, a photo deleted in another tab
     * would shift the fields, and the form would change the wrong photo.
     *
     * @return array<int, BusinessPhoto>
     */
    private function getPhotosById(mixed $business): array
    {
        $photos = [];

        if ($business instanceof Business) {
            foreach ($business->photos as $photo) {
                $photos[(int) $photo->id] = $photo;
            }
        }

        return $photos;
    }
}
