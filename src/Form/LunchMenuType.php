<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\LunchMenu;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\UX\Upload\Form\UploadType;

class LunchMenuType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isNew = !($options['data'] ?? null) instanceof LunchMenu || null === $options['data']->id;

        $builder
            ->add('restaurant', TextType::class, ['empty_data' => ''])
            // The limits for size and type are in config/packages/ux_upload.yaml.
            ->add('imageFile', UploadType::class, [
                'mapped' => false,
                // A new menu needs a picture. Without a new file, an existing menu keeps its picture.
                'required' => $isNew,
                'constraints' => $isNew ? [new NotNull(message: 'lunch_menu.image_required')] : [],
                'layout' => 'dropzone',
                'show_preview' => true,
                'help_text' => '',
                'help' => 'lunch_menu.form.help.image',
            ])
            ->add('published', CheckboxType::class, [
                'required' => false,
                'help' => 'lunch_menu.form.help.published',
                'label_attr' => ['class' => 'checkbox-switch'],
            ])
        ;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LunchMenu::class,
            'label_format' => 'lunch_menu.form.%name%',
        ]);
    }
}
