<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 4 - Antragstellung durch andere Personen (gesetzlicher Vertreter, Vormund, Betreuer, Bevollmächtigter).
 */
class Form_Step5 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 5;

    private static $next_steps = Form_Step6::class;

    private static array $conditional_required = [
        'RepresentativeName',
        'RepresentativeCapacity',
        'RepresentativeStreet',
        'RepresentativeCity',
        'RepresentativeCountry',
    ];

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Antragstellung durch andere Personen'), 4),
            DropdownField::create('FiledByRepresentative', _t(__CLASS__ . '.FiledByRepresentative', 'Wird der Antrag in Vertretung gestellt?'))
                ->setSource([
                    'no' => _t(__CLASS__ . '.FiledByRepresentative.no', 'nein, ich stelle den Antrag selbst'),
                    'yes' => _t(__CLASS__ . '.FiledByRepresentative.yes', 'ja, der Antrag wird von einer Vertreterin / einem Vertreter gestellt'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                LiteralField::create('RepresentativeNotice', '<p class="alert alert-info">' . _t(
                    __CLASS__ . '.RepresentativeNotice',
                    'Beweismittel (zum Beispiel Vollmacht, Bestellungsurkunde) bitte beifügen.'
                ) . '</p>'),
                TextareaField::create('RepresentativeName', _t(
                    __CLASS__ . '.RepresentativeName',
                    'Name, Vorname, Dienststelle (gegebenenfalls Aktenzeichen)'
                ))
                    ->setRows(2)
                    ->setMaxLength(90),
                DropdownField::create('RepresentativeCapacity', _t(__CLASS__ . '.RepresentativeCapacity', 'in der Eigenschaft als'))
                    ->setSource([
                        'legal' => _t(__CLASS__ . '.RepresentativeCapacity.legal', 'gesetzlicher Vertreter'),
                        'guardian' => _t(__CLASS__ . '.RepresentativeCapacity.guardian', 'Vormund'),
                        'custodian' => _t(__CLASS__ . '.RepresentativeCapacity.custodian', 'Betreuer'),
                        'authorized' => _t(__CLASS__ . '.RepresentativeCapacity.authorized', 'Bevollmächtigter'),
                    ])
                    ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
                TextField::create('RepresentativeStreet', _t(__CLASS__ . '.RepresentativeStreet', 'Straße, Hausnummer'))
                    ->setMaxLength(30),
                TextField::create('RepresentativeAddressAddition', _t(__CLASS__ . '.RepresentativeAddressAddition', 'Adresszusatz'))
                    ->setMaxLength(30),
                TextField::create('RepresentativePostalCode', _t(__CLASS__ . '.RepresentativePostalCode', 'Postleitzahl'))
                    ->setMaxLength(8),
                TextField::create('RepresentativeCity', _t(__CLASS__ . '.RepresentativeCity', 'Wohnort'))
                    ->setMaxLength(22),
                TextField::create('RepresentativeCountry', _t(__CLASS__ . '.RepresentativeCountry', 'Staat'))
                    ->setMaxLength(30),
                TextField::create('RepresentativePhone', _t(__CLASS__ . '.RepresentativePhone', 'Telefon'))
                    ->setMaxLength(30),
                TextField::create('RepresentativeFax', _t(__CLASS__ . '.RepresentativeFax', 'Telefax'))
                    ->setMaxLength(30),
            )
                ->displayIf('FiledByRepresentative')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'FiledByRepresentative',
        ]);
    }
}
