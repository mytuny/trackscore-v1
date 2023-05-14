<?php

namespace App\Form;

use App\Entity\Board;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BoardType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        

        $builder
            ->add('title', TextType::class)
            ->add('description', TextareaType::class, ['required' => false])
            ->add('commentable', CheckboxType::class, ['required' => false])
            ->add('score_unit', TextType::class, ['required' => false])
            ->add('score_format', ChoiceType::class, [
                'choices' => [
                    'No decimal places' => '0',
                    '1 decimal place (ex: 15.3)' => '1',
                    '2 decimal places (ex: 15.33)' => '2',
                ],
            ])
        ;

        $builder->addEventListener(FormEvents::PRE_SET_DATA, function(FormEvent $event) {
            $board = $event->getData();
            $form = $event->getForm();

            $regular = [
                'Default theme' => 'default',
                'Black & White' => 'black-white',
                'Dark' => 'dark',
                'Spring' => 'spring',
                'Handwrittn' => 'handwrittn',
            ];
            
            $premium = [
                'Dots Circle' => 'dots-circle',
                'Blue Cat' => 'blue-cat',
                'Goal Score' => 'goal-score',
            ];

            // New Board
            if (!$board || null === $board->getId()) {
                $form->add('type', ChoiceType::class, [
                    'required' => true,
                    'choices' => [
                        'Classic Leaderboard' => Board::TYPE_LEADERBOARD,
                        'Leaderboard With Rounds' => Board::TYPE_SCOREBOARD,
                    ],
                    'expanded' => true,
                ]);

                $form->add('public', CheckboxType::class, ['required' => false]);
            } 
            
            // Existing Board
            else {
                $themes = $board->isPremium() ? array_merge($regular, $premium) : $regular;

                $form->add('theme', ChoiceType::class, [
                    'choices' => $themes,
                ]);

                $form->add('scoreSort', ChoiceType::class, [
                    'choices' => [
                        'UP (The higher the score the higher the ranking)' => 'up',
                        'DOWN (The lower the score the higher the ranking)' => 'down'
                    ],
                ]);
            }

            if ($board->getType() == Board::TYPE_SCOREBOARD) {
                $form->add('layout', ChoiceType::class, [
                    'choices' => [
                        'Table layout' => 'table',
                        'Compact layout' => 'compact',
                    ]
                ]);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Board::class,
        ]);
    }
}
