<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DateField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;

/**
 * Ziffer 3 - Angaben zur Person der Witwe / des Witwers / der hinterbliebenen Lebenspartnerin /
 * des hinterbliebenen Lebenspartners / der Waise (only for a claim according to Ziffer 1.2).
 */
class Form_Step3 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 3;

    private static $next_steps = Form_Step4::class;

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Angaben zur hinterbliebenen Person (Antragstellerin / Antragsteller)'), 4),
            LiteralField::create('DeathCertificateNotice', '<p class="alert alert-info">' . _t(
                __CLASS__ . '.DeathCertificateNotice',
                'Witwe / Witwer / hinterbliebene Lebenspartnerin / hinterbliebener Lebenspartner / Waise. Sterbeurkunde bitte beifügen.'
            ) . '</p>'),
            TextField::create('SurvivorLastName', _t(__CLASS__ . '.SurvivorLastName', 'Name'))
                ->setMaxLength(30),
            TextField::create('SurvivorFirstName', _t(__CLASS__ . '.SurvivorFirstName', 'Vorname'))
                ->setMaxLength(30),
            TextField::create('SurvivorNameSuffix', _t(__CLASS__ . '.SurvivorNameSuffix', 'Namenszusatz (Beispiel: Freifrau, Graf)'))
                ->setMaxLength(30),
            TextField::create('SurvivorNamePrefix', _t(__CLASS__ . '.SurvivorNamePrefix', 'Vorsatzwort zum Namen (Beispiel: von, van, de)'))
                ->setMaxLength(30),
            TextField::create('SurvivorTitle', _t(__CLASS__ . '.SurvivorTitle', 'Titel (Beispiel: Prof. Dr. med.)'))
                ->setMaxLength(30),
            TextField::create('SurvivorBirthName', _t(__CLASS__ . '.SurvivorBirthName', 'Geburtsname'))
                ->setMaxLength(30),
            DateField::create('SurvivorBirthDate', _t(__CLASS__ . '.SurvivorBirthDate', 'Geburtsdatum')),
            DropdownField::create('SurvivorGender', _t(__CLASS__ . '.SurvivorGender', 'Geschlecht'))
                ->setSource([
                    'male' => _t(__CLASS__ . '.SurvivorGender.male', 'männlich'),
                    'female' => _t(__CLASS__ . '.SurvivorGender.female', 'weiblich'),
                    'unspecified' => _t(__CLASS__ . '.SurvivorGender.unspecified', 'ohne Eintrag'),
                    'diverse' => _t(__CLASS__ . '.SurvivorGender.diverse', 'divers'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            TextField::create('SurvivorNationality', _t(__CLASS__ . '.SurvivorNationality', 'Staatsangehörigkeit (gegebenenfalls weitere oder bis wann frühere Staatsangehörigkeit)'))
                ->setMaxLength(80),
            TextField::create('SurvivorMaritalStatus', _t(__CLASS__ . '.SurvivorMaritalStatus', 'Familienstand'))
                ->setMaxLength(30)
                ->setDescription(_t(__CLASS__ . '.SurvivorMaritalStatusDescription', 'z. B. verwitwet, ledig, wieder verheiratet')),

            HeaderField::create('AddressHeader', _t(__CLASS__ . '.AddressHeader', 'Anschrift'), 5),
            TextField::create('SurvivorStreet', _t(__CLASS__ . '.SurvivorStreet', 'Straße, Hausnummer'))
                ->setMaxLength(30),
            TextField::create('SurvivorAddressAddition', _t(__CLASS__ . '.SurvivorAddressAddition', 'Adresszusatz'))
                ->setMaxLength(30),
            TextField::create('SurvivorPostalCode', _t(__CLASS__ . '.SurvivorPostalCode', 'Postleitzahl'))
                ->setMaxLength(8),
            TextField::create('SurvivorCity', _t(__CLASS__ . '.SurvivorCity', 'Wohnort'))
                ->setMaxLength(22),
            TextField::create('SurvivorCountry', _t(__CLASS__ . '.SurvivorCountry', 'Staat'))
                ->setMaxLength(30),
            TextField::create('SurvivorPhone', _t(__CLASS__ . '.SurvivorPhone', 'Telefon'))
                ->setMaxLength(30),
            TextField::create('SurvivorFax', _t(__CLASS__ . '.SurvivorFax', 'Telefax'))
                ->setMaxLength(30),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'SurvivorLastName',
            'SurvivorFirstName',
            'SurvivorBirthDate',
            'SurvivorGender',
            'SurvivorNationality',
            'SurvivorMaritalStatus',
            'SurvivorStreet',
            'SurvivorCity',
            'SurvivorCountry',
        ]);
    }
}
