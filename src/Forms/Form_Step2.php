<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;

/**
 * Ziffer 2 - Angaben zur Person der Versicherten / des Versicherten.
 * Text fields of this PDF use a fixed 10 pt font: max lengths match the printed boxes.
 */
class Form_Step2 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 2;

    private static $next_steps = [
        Form_Step3::class,
        Form_Step5::class,
    ];

    public function getNextStep()
    {
        // survivor claim -> Ziffer 3 (Hinterbliebene), otherwise straight to Ziffer 4
        return $this->isSurvivorClaim() ? Form_Step3::class : Form_Step5::class;
    }

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Angaben zur Person der Versicherten / des Versicherten'), 4),
            TextField::create('LastName', _t(__CLASS__ . '.LastName', 'Name'))
                ->setMaxLength(30),
            TextField::create('FirstName', _t(__CLASS__ . '.FirstName', 'Vorname'))
                ->setMaxLength(30),
            TextField::create('NameSuffix', _t(__CLASS__ . '.NameSuffix', 'Namenszusatz (Beispiel: Freifrau, Graf)'))
                ->setMaxLength(30),
            TextField::create('NamePrefix', _t(__CLASS__ . '.NamePrefix', 'Vorsatzwort zum Namen (Beispiel: von, van, de)'))
                ->setMaxLength(30),
            TextField::create('Title', _t(__CLASS__ . '.Title', 'Titel (Beispiel: Prof. Dr. med.)'))
                ->setMaxLength(30),
            TextField::create('BirthName', _t(__CLASS__ . '.BirthName', 'Geburtsname'))
                ->setMaxLength(30),
            TextField::create('FormerNames', _t(__CLASS__ . '.FormerNames', 'Frühere Namen'))
                ->setMaxLength(30),
            DateField::create('BirthDate', _t(__CLASS__ . '.BirthDate', 'Geburtsdatum')),
            DropdownField::create('Gender', _t(__CLASS__ . '.Gender', 'Geschlecht'))
                ->setSource([
                    'male' => _t(__CLASS__ . '.Gender.male', 'männlich'),
                    'female' => _t(__CLASS__ . '.Gender.female', 'weiblich'),
                    'unspecified' => _t(__CLASS__ . '.Gender.unspecified', 'ohne Eintrag'),
                    'diverse' => _t(__CLASS__ . '.Gender.diverse', 'divers'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            TextField::create('Nationality', _t(__CLASS__ . '.Nationality', 'Staatsangehörigkeit (gegebenenfalls weitere oder bis wann frühere Staatsangehörigkeit)'))
                ->setMaxLength(80),
            TextField::create('BirthPlace', _t(__CLASS__ . '.BirthPlace', 'Geburtsort (Kreis, Land)'))
                ->setMaxLength(30),

            HeaderField::create('AddressHeader', _t(__CLASS__ . '.AddressHeader', 'Anschrift'), 5),
            TextField::create('Street', _t(__CLASS__ . '.Street', 'Straße, Hausnummer'))
                ->setMaxLength(30),
            TextField::create('AddressAddition', _t(__CLASS__ . '.AddressAddition', 'Adresszusatz'))
                ->setMaxLength(30),
            TextField::create('PostalCode', _t(__CLASS__ . '.PostalCode', 'Postleitzahl'))
                ->setMaxLength(8),
            TextField::create('City', _t(__CLASS__ . '.City', 'Wohnort'))
                ->setMaxLength(22),
            TextField::create('Country', _t(__CLASS__ . '.Country', 'Staat'))
                ->setMaxLength(30),
            TextField::create('Phone', _t(__CLASS__ . '.Phone', 'Telefon'))
                ->setMaxLength(30),
            TextField::create('Fax', _t(__CLASS__ . '.Fax', 'Telefax'))
                ->setMaxLength(30),

            HeaderField::create('GermanyHeader', _t(__CLASS__ . '.GermanyHeader', 'Ausreise aus Deutschland'), 5),
            DateField::create('EmigrationDate', _t(__CLASS__ . '.EmigrationDate', 'Datum der Ausreise aus Deutschland')),
            TextareaField::create('LastGermanAddress', _t(
                __CLASS__ . '.LastGermanAddress',
                'Letzte Adresse in der Bundesrepublik Deutschland (Straße, Hausnummer, Postleitzahl, Wohnort)'
            ))
                ->setRows(3)
                ->setMaxLength(80),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'LastName',
            'FirstName',
            'BirthDate',
            'Gender',
            'Nationality',
            'BirthPlace',
            'Street',
            'City',
            'Country',
            'EmigrationDate',
            'LastGermanAddress',
        ]);
    }
}
