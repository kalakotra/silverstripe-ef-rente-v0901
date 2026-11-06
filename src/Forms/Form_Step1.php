<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 1 - Antragsart (+ Versicherungsnummer / Kennzeichen from the page header).
 */
class Form_Step1 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 1;

    private static $next_steps = Form_Step2::class;

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Antragsart'), 4),
            LiteralField::create('IntroNotice', '<p>' . _t(
                __CLASS__ . '.IntroNotice',
                'Mit diesem Antrag (V0901) beantragen Sie die Erstattung Ihrer Beiträge zur deutschen Rentenversicherung, '
                . 'wenn Sie außerhalb Deutschlands wohnen. Mit der Erstattung wird das bisherige Versicherungsverhältnis aufgelöst.'
            ) . '</p>'),
            TextField::create('InsuranceNumber', _t(__CLASS__ . '.InsuranceNumber', 'Versicherungsnummer (soweit bekannt)'))
                ->setMaxLength(16)
                ->setDescription(_t(__CLASS__ . '.InsuranceNumberDescription', '12 Zeichen (Leerzeichen werden entfernt), z. B. 12 150385 M 012')),
            TextField::create('Kennzeichen', _t(__CLASS__ . '.Kennzeichen', 'Kennzeichen (soweit bekannt)'))
                ->setMaxLength(4),
            DropdownField::create('ClaimType', _t(__CLASS__ . '.ClaimType', 'Wer beantragt die Erstattung?'))
                ->setSource([
                    'insured' => _t(__CLASS__ . '.ClaimType.insured', 'Erstattung an Versicherte (ich bin die versicherte Person)'),
                    'survivor' => _t(
                        __CLASS__ . '.ClaimType.survivor',
                        'Erstattung an Witwen / Witwer / hinterbliebene Lebenspartner / Waisen (die versicherte Person ist verstorben)'
                    ),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                LiteralField::create('SurvivorNotice', '<p class="alert alert-info">' . _t(
                    __CLASS__ . '.SurvivorNotice',
                    'Bitte legen Sie dem Antrag die Sterbeurkunde der versicherten Person bei.'
                ) . '</p>'),
            )
                ->displayIf('ClaimType')->isEqualTo('survivor')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'ClaimType',
        ]);
    }
}
