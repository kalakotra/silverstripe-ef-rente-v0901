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
 * Ziffer 9 - Ergänzende Angaben bei Erstattung an Hinterbliebene (only for a claim according to Ziffer 1.2).
 */
class Form_Step11 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 11;

    private static $next_steps = Form_Step12::class;

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Ergänzende Angaben bei Erstattung an Hinterbliebene'), 4),
            LiteralField::create('ProofNotice', '<p class="alert alert-info">' . _t(
                __CLASS__ . '.ProofNotice',
                'Beweismittel bitte beifügen.'
            ) . '</p>'),
            DateField::create('DeathDate', _t(__CLASS__ . '.DeathDate', 'Todestag')),
            TextField::create('CauseOfDeath', _t(__CLASS__ . '.CauseOfDeath', 'Todesursache'))
                ->setMaxLength(30),
            DropdownField::create('DeathCausedByAccident', _t(
                __CLASS__ . '.DeathCausedByAccident',
                'Ist der Tod des Versicherten durch Unfall, Arbeitsunfall oder eine Berufskrankheit, Wehrdienstbeschädigung beziehungsweise Zivildienstbeschädigung verursacht worden?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.DeathCausedByAccident.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.DeathCausedByAccident.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),

            HeaderField::create('SchoolHeader', _t(
                __CLASS__ . '.SchoolHeader',
                'Bis wann stand der Verstorbene in Schulausbildung beziehungsweise Berufsausbildung?'
            ), 5),
            DateField::create('SchoolFrom', _t(__CLASS__ . '.SchoolFrom', 'vom')),
            DateField::create('SchoolTo', _t(__CLASS__ . '.SchoolTo', 'bis')),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'DeathDate',
            'CauseOfDeath',
            'DeathCausedByAccident',
        ]);
    }
}
