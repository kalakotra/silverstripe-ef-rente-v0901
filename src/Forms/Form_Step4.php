<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 3.1 - weitere Hinterbliebene (3.1.1 and 3.1.2: up to two further persons, as printed in the PDF).
 */
class Form_Step4 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 4;

    private static $next_steps = Form_Step5::class;

    private static array $conditional_required = [
        'OtherSurvivor1LastName',
        'OtherSurvivor1FirstName',
        'OtherSurvivor1BirthDate',
        'OtherSurvivor2LastName',
        'OtherSurvivor2FirstName',
        'OtherSurvivor2BirthDate',
    ];

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Weitere Hinterbliebene'), 4),
            DropdownField::create('OtherSurvivors', _t(__CLASS__ . '.OtherSurvivors', 'Sind weitere Hinterbliebene vorhanden?'))
                ->setSource([
                    'no' => _t(__CLASS__ . '.OtherSurvivors.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.OtherSurvivors.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                LiteralField::create('OtherSurvivorsNotice', '<p class="alert alert-info">' . _t(
                    __CLASS__ . '.OtherSurvivorsNotice',
                    'Falls ja, welche? Beweismittel bitte beifügen.'
                ) . '</p>'),
                CheckboxField::create('OtherSurvivorWidow', _t(__CLASS__ . '.OtherSurvivorWidow', 'Witwe')),
                CheckboxField::create('OtherSurvivorWidower', _t(__CLASS__ . '.OtherSurvivorWidower', 'Witwer')),
                CheckboxField::create('OtherSurvivorPartnerFemale', _t(__CLASS__ . '.OtherSurvivorPartnerFemale', 'hinterbliebene Lebenspartnerin')),
                CheckboxField::create('OtherSurvivorPartnerMale', _t(__CLASS__ . '.OtherSurvivorPartnerMale', 'hinterbliebener Lebenspartner')),
                CheckboxField::create('OtherSurvivorHalfOrphan', _t(__CLASS__ . '.OtherSurvivorHalfOrphan', 'Halbwaise / Halbwaisen')),
                CheckboxField::create('OtherSurvivorFullOrphan', _t(__CLASS__ . '.OtherSurvivorFullOrphan', 'Vollwaise / Vollwaisen')),

                HeaderField::create('OtherSurvivor1Header', _t(__CLASS__ . '.OtherSurvivor1Header', 'Weitere hinterbliebene Person (3.1.1)'), 5),
                TextField::create('OtherSurvivor1LastName', _t(__CLASS__ . '.OtherSurvivor1LastName', 'Name'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1FirstName', _t(__CLASS__ . '.OtherSurvivor1FirstName', 'Vorname'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1NameSuffix', _t(__CLASS__ . '.OtherSurvivor1NameSuffix', 'Namenszusatz (Beispiel: Freifrau, Graf)'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1NamePrefix', _t(__CLASS__ . '.OtherSurvivor1NamePrefix', 'Vorsatzwort zum Namen (Beispiel: von, van, de)'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1Title', _t(__CLASS__ . '.OtherSurvivor1Title', 'Titel (Beispiel: Prof. Dr. med.)'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1BirthName', _t(__CLASS__ . '.OtherSurvivor1BirthName', 'Geburtsname'))
                    ->setMaxLength(30),
                DateField::create('OtherSurvivor1BirthDate', _t(__CLASS__ . '.OtherSurvivor1BirthDate', 'Geburtsdatum')),
                DropdownField::create('OtherSurvivor1Gender', _t(__CLASS__ . '.OtherSurvivor1Gender', 'Geschlecht'))
                    ->setSource([
                        'male' => _t(__CLASS__ . '.OtherSurvivor1Gender.male', 'männlich'),
                        'female' => _t(__CLASS__ . '.OtherSurvivor1Gender.female', 'weiblich'),
                        'unspecified' => _t(__CLASS__ . '.OtherSurvivor1Gender.unspecified', 'ohne Eintrag'),
                        'diverse' => _t(__CLASS__ . '.OtherSurvivor1Gender.diverse', 'divers'),
                    ])
                    ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
                TextField::create('OtherSurvivor1Nationality', _t(__CLASS__ . '.OtherSurvivor1Nationality', 'Staatsangehörigkeit (gegebenenfalls weitere oder bis wann frühere Staatsangehörigkeit)'))
                    ->setMaxLength(80),
                TextField::create('OtherSurvivor1Street', _t(__CLASS__ . '.OtherSurvivor1Street', 'Straße, Hausnummer'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1AddressAddition', _t(__CLASS__ . '.OtherSurvivor1AddressAddition', 'Adresszusatz'))
                    ->setMaxLength(30),
                TextField::create('OtherSurvivor1PostalCode', _t(__CLASS__ . '.OtherSurvivor1PostalCode', 'Postleitzahl'))
                    ->setMaxLength(8),
                TextField::create('OtherSurvivor1City', _t(__CLASS__ . '.OtherSurvivor1City', 'Wohnort'))
                    ->setMaxLength(22),
                TextField::create('OtherSurvivor1Country', _t(__CLASS__ . '.OtherSurvivor1Country', 'Staat'))
                    ->setMaxLength(30),

                CheckboxField::create('AddOtherSurvivor2', _t(__CLASS__ . '.AddOtherSurvivor2', 'Eine weitere hinterbliebene Person angeben (3.1.2)')),
                Wrapper::create(
                    HeaderField::create('OtherSurvivor2Header', _t(__CLASS__ . '.OtherSurvivor2Header', 'Weitere hinterbliebene Person (3.1.2)'), 5),
                    TextField::create('OtherSurvivor2LastName', _t(__CLASS__ . '.OtherSurvivor2LastName', 'Name'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2FirstName', _t(__CLASS__ . '.OtherSurvivor2FirstName', 'Vorname'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2NameSuffix', _t(__CLASS__ . '.OtherSurvivor2NameSuffix', 'Namenszusatz (Beispiel: Freifrau, Graf)'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2NamePrefix', _t(__CLASS__ . '.OtherSurvivor2NamePrefix', 'Vorsatzwort zum Namen (Beispiel: von, van, de)'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2Title', _t(__CLASS__ . '.OtherSurvivor2Title', 'Titel (Beispiel: Prof. Dr. med.)'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2BirthName', _t(__CLASS__ . '.OtherSurvivor2BirthName', 'Geburtsname'))
                        ->setMaxLength(30),
                    DateField::create('OtherSurvivor2BirthDate', _t(__CLASS__ . '.OtherSurvivor2BirthDate', 'Geburtsdatum')),
                    DropdownField::create('OtherSurvivor2Gender', _t(__CLASS__ . '.OtherSurvivor2Gender', 'Geschlecht'))
                        ->setSource([
                            'male' => _t(__CLASS__ . '.OtherSurvivor2Gender.male', 'männlich'),
                            'female' => _t(__CLASS__ . '.OtherSurvivor2Gender.female', 'weiblich'),
                            'unspecified' => _t(__CLASS__ . '.OtherSurvivor2Gender.unspecified', 'ohne Eintrag'),
                            'diverse' => _t(__CLASS__ . '.OtherSurvivor2Gender.diverse', 'divers'),
                        ])
                        ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
                    TextField::create('OtherSurvivor2Nationality', _t(__CLASS__ . '.OtherSurvivor2Nationality', 'Staatsangehörigkeit (gegebenenfalls weitere oder bis wann frühere Staatsangehörigkeit)'))
                        ->setMaxLength(80),
                    TextField::create('OtherSurvivor2Street', _t(__CLASS__ . '.OtherSurvivor2Street', 'Straße, Hausnummer'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2AddressAddition', _t(__CLASS__ . '.OtherSurvivor2AddressAddition', 'Adresszusatz'))
                        ->setMaxLength(30),
                    TextField::create('OtherSurvivor2PostalCode', _t(__CLASS__ . '.OtherSurvivor2PostalCode', 'Postleitzahl'))
                        ->setMaxLength(8),
                    TextField::create('OtherSurvivor2City', _t(__CLASS__ . '.OtherSurvivor2City', 'Wohnort'))
                        ->setMaxLength(22),
                    TextField::create('OtherSurvivor2Country', _t(__CLASS__ . '.OtherSurvivor2Country', 'Staat'))
                        ->setMaxLength(30),
                )
                    ->displayIf('AddOtherSurvivor2')->isChecked()->end(),
            )
                ->displayIf('OtherSurvivors')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'OtherSurvivors',
        ]);
    }
}
