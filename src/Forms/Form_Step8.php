<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 6.1 - 6.2 - Versicherungszeiten und gewöhnlicher Aufenthalt im Ausland (two entries each, as printed).
 */
class Form_Step8 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 8;

    private static $next_steps = Form_Step9::class;

    private static array $conditional_required = [
        'Foreign1From',
        'Foreign1To',
        'Foreign1Country',
        'Foreign1Insurer',
        'Foreign2From',
        'Foreign2To',
        'Foreign2Country',
        'Foreign2Insurer',
        'Residence1From',
        'Residence1To',
        'Residence1Country',
        'Residence2From',
        'Residence2To',
        'Residence2Country',
    ];

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Angaben zum Versicherungsverhältnis im Ausland'), 4),
            DropdownField::create('ForeignContributions', _t(
                __CLASS__ . '.ForeignContributions',
                'Haben Sie Beiträge zu einem Versicherungsträger in einem Staat der EU, des EWR, in der Schweiz, im Vereinigten Königreich oder in einem Abkommensstaat gezahlt oder Zeiten einer gesetzlichen Versicherung im Ausland zurückgelegt?'
            ))
                ->setDescription(_t(
                    __CLASS__ . '.ForeignContributionsDescription',
                    'Abkommensstaaten: Albanien, Australien, Bosnien-Herzegowina, Brasilien, Chile, Indien, Israel, Japan, Kanada / Quebec, Kosovo, Marokko, Nordmazedonien, Montenegro, Philippinen, Republik Korea, Republik Moldau, Serbien, Tunesien, Türkei, Uruguay, USA'
                ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.ForeignContributions.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.ForeignContributions.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                HeaderField::create('Foreign1Header', _t(__CLASS__ . '.Foreign1Header', 'Ausländische Versicherungszeit 1'), 5),
                DateField::create('Foreign1From', _t(__CLASS__ . '.Foreign1From', 'vom')),
                DateField::create('Foreign1To', _t(__CLASS__ . '.Foreign1To', 'bis')),
                TextField::create('Foreign1Country', _t(__CLASS__ . '.Foreign1Country', 'Staat'))
                    ->setMaxLength(30),
                TextField::create('Foreign1Insurer', _t(__CLASS__ . '.Foreign1Insurer', 'ausländischer Versicherungsträger'))
                    ->setMaxLength(30),
                TextField::create('Foreign1Number', _t(__CLASS__ . '.Foreign1Number', 'ausländische Versicherungsnummer'))
                    ->setMaxLength(30),
                CheckboxField::create('AddForeign2', _t(__CLASS__ . '.AddForeign2', 'Eine weitere ausländische Versicherungszeit angeben')),
                Wrapper::create(
                    HeaderField::create('Foreign2Header', _t(__CLASS__ . '.Foreign2Header', 'Ausländische Versicherungszeit 2'), 5),
                    DateField::create('Foreign2From', _t(__CLASS__ . '.Foreign2From', 'vom')),
                    DateField::create('Foreign2To', _t(__CLASS__ . '.Foreign2To', 'bis')),
                    TextField::create('Foreign2Country', _t(__CLASS__ . '.Foreign2Country', 'Staat'))
                        ->setMaxLength(30),
                    TextField::create('Foreign2Insurer', _t(__CLASS__ . '.Foreign2Insurer', 'ausländischer Versicherungsträger'))
                        ->setMaxLength(30),
                    TextField::create('Foreign2Number', _t(__CLASS__ . '.Foreign2Number', 'ausländische Versicherungsnummer'))
                        ->setMaxLength(30),
                )
                    ->displayIf('AddForeign2')->isChecked()->end(),
            )
                ->displayIf('ForeignContributions')->isEqualTo('yes')->end(),

            HeaderField::create('ResidenceHeader', _t(__CLASS__ . '.ResidenceHeader', 'Gewöhnlicher Aufenthalt'), 5),
            DropdownField::create('Residence', _t(
                __CLASS__ . '.Residence',
                'Haben Sie sich nach Vollendung des 15. Lebensjahres in Dänemark oder in den Niederlanden beziehungsweise nach Vollendung des 16. Lebensjahres gewöhnlich in einem der folgenden Länder aufgehalten: Australien, Finnland, Island, Israel, Kanada / Quebec, Liechtenstein, Norwegen, Schweden, Schweiz?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.Residence.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.Residence.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                HeaderField::create('Residence1Header', _t(__CLASS__ . '.Residence1Header', 'Aufenthalt 1'), 5),
                DateField::create('Residence1From', _t(__CLASS__ . '.Residence1From', 'vom')),
                DateField::create('Residence1To', _t(__CLASS__ . '.Residence1To', 'bis')),
                DropdownField::create('Residence1Country', _t(__CLASS__ . '.Residence1Country', 'Staat'))
                    ->setSource([
                        'DK' => _t(__CLASS__ . '.Residence1Country.DK', 'Dänemark'),
                        'NL' => _t(__CLASS__ . '.Residence1Country.NL', 'Niederlande'),
                        'AU' => _t(__CLASS__ . '.Residence1Country.AU', 'Australien'),
                        'FI' => _t(__CLASS__ . '.Residence1Country.FI', 'Finnland'),
                        'IS' => _t(__CLASS__ . '.Residence1Country.IS', 'Island'),
                        'IL' => _t(__CLASS__ . '.Residence1Country.IL', 'Israel'),
                        'CA' => _t(__CLASS__ . '.Residence1Country.CA', 'Kanada / Quebec'),
                        'LI' => _t(__CLASS__ . '.Residence1Country.LI', 'Liechtenstein'),
                        'NO' => _t(__CLASS__ . '.Residence1Country.NO', 'Norwegen'),
                        'SE' => _t(__CLASS__ . '.Residence1Country.SE', 'Schweden'),
                        'CH' => _t(__CLASS__ . '.Residence1Country.CH', 'Schweiz'),
                    ])
                    ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
                CheckboxField::create('AddResidence2', _t(__CLASS__ . '.AddResidence2', 'Einen weiteren Aufenthalt angeben')),
                Wrapper::create(
                    HeaderField::create('Residence2Header', _t(__CLASS__ . '.Residence2Header', 'Aufenthalt 2'), 5),
                    DateField::create('Residence2From', _t(__CLASS__ . '.Residence2From', 'vom')),
                    DateField::create('Residence2To', _t(__CLASS__ . '.Residence2To', 'bis')),
                    DropdownField::create('Residence2Country', _t(__CLASS__ . '.Residence2Country', 'Staat'))
                        ->setSource([
                            'DK' => _t(__CLASS__ . '.Residence2Country.DK', 'Dänemark'),
                            'NL' => _t(__CLASS__ . '.Residence2Country.NL', 'Niederlande'),
                            'AU' => _t(__CLASS__ . '.Residence2Country.AU', 'Australien'),
                            'FI' => _t(__CLASS__ . '.Residence2Country.FI', 'Finnland'),
                            'IS' => _t(__CLASS__ . '.Residence2Country.IS', 'Island'),
                            'IL' => _t(__CLASS__ . '.Residence2Country.IL', 'Israel'),
                            'CA' => _t(__CLASS__ . '.Residence2Country.CA', 'Kanada / Quebec'),
                            'LI' => _t(__CLASS__ . '.Residence2Country.LI', 'Liechtenstein'),
                            'NO' => _t(__CLASS__ . '.Residence2Country.NO', 'Norwegen'),
                            'SE' => _t(__CLASS__ . '.Residence2Country.SE', 'Schweden'),
                            'CH' => _t(__CLASS__ . '.Residence2Country.CH', 'Schweiz'),
                        ])
                        ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
                )
                    ->displayIf('AddResidence2')->isChecked()->end(),
            )
                ->displayIf('Residence')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'ForeignContributions',
            'Residence',
        ]);
    }
}
