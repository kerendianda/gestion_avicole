<?php

namespace App\Form;

use App\Entity\Transaction;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TransactionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
       // src/Form/TransactionType.php

$builder
    ->add('type', ChoiceType::class, [
        'label' => 'Nature de la transaction',
        'choices' => [
            '📈 Recette (Vente globale)' => 'RECETTE',
            '⚙️ Dépense : Fonctionnement (Aliment, Soins...)' => 'DEPENSE_FONCTIONNEMENT',
            '🏗️ Dépense : Investissement / Travaux (Murs, Cages...)' => 'DEPENSE_INVESTISSEMENT',
            '👨‍🌾 Retrait : Revenu Personnel' => 'RETRAIT_PROPRIETAIRE',
        ],
        'attr' => ['class' => 'form-control']
    ])
    ->add('amount', NumberType::class, [
        'label' => 'Montant (FCFA)',
        'attr' => ['class' => 'form-control']
    ])
    ->add('description', TextType::class, [
        'label' => 'Description / Détails',
        'required' => false, // Pour s'accorder avec ton entité nullable
        'attr' => ['class' => 'form-control']
    ]);
    // ❌ NE METS PAS LE CHAMP DATE ICI !
    }
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Transaction::class,
        ]);
    }
}