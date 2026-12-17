<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\BusinessPhoto;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The position and the removal of a photo that is already stored.
 */
class BusinessPhotoType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('position', IntegerType::class, [
                // A photo added in another tab is missing in the request and keeps its position.
                'empty_data' => static function (FormInterface $form): string {
                    $photo = $form->getParent()?->getData();

                    return $photo instanceof BusinessPhoto ? (string) $photo->position : '0';
                },
                'constraints' => [new Range(min: 0, max: 10000)],
            ])
            ->add('remove', CheckboxType::class, [
                'mapped' => false,
                'required' => false,
            ])
        ;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => BusinessPhoto::class,
            'label_format' => 'business.form.photo.%name%',
        ]);
    }
}
