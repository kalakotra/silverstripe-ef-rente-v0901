<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 6.3 - 6.4 - aktuelle Versicherungspflicht / freiwillige Versicherung im Ausland.
 * Ziffer 6.5 (Dienststempel des ausländischen Versicherungsträgers) is completed by that authority.
 */
class Form_Step9 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 9;

    private static $next_steps = Form_Step10::class;

    private static array $conditional_required = [
        'CurrentInsuredCountry',
        'CurrentInsuredInsurer',
        'VoluntaryAbroadCountry',
        'VoluntaryAbroadInsurer',
    ];

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Aktuelle Versicherung im Ausland'), 4),
            DropdownField::create('CurrentlyInsuredAbroad', _t(__CLASS__ . '.CurrentlyInsuredAbroad', 'Sind Sie aktuell im Ausland rentenversicherungspflichtig?'))
                ->setSource([
                    'no' => _t(__CLASS__ . '.CurrentlyInsuredAbroad.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.CurrentlyInsuredAbroad.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                TextField::create('CurrentInsuredCountry', _t(__CLASS__ . '.CurrentInsuredCountry', 'Staat'))
                    ->setMaxLength(30),
                TextField::create('CurrentInsuredInsurer', _t(__CLASS__ . '.CurrentInsuredInsurer', 'ausländischer Versicherungsträger'))
                    ->setMaxLength(30),
                TextField::create('CurrentInsuredNumber', _t(__CLASS__ . '.CurrentInsuredNumber', 'ausländische Versicherungsnummer'))
                    ->setMaxLength(30),
            )
                ->displayIf('CurrentlyInsuredAbroad')->isEqualTo('yes')->end(),

            DropdownField::create('VoluntaryAbroad', _t(
                __CLASS__ . '.VoluntaryAbroad',
                'Sind Sie nach dem Recht eines anderen Staates der EU / des EWR oder der Schweiz beziehungsweise im Vereinigten Königreich aktuell in der gesetzlichen Rentenversicherung freiwillig versichert?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.VoluntaryAbroad.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.VoluntaryAbroad.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                TextField::create('VoluntaryAbroadCountry', _t(__CLASS__ . '.VoluntaryAbroadCountry', 'Staat'))
                    ->setMaxLength(30),
                TextField::create('VoluntaryAbroadInsurer', _t(__CLASS__ . '.VoluntaryAbroadInsurer', 'ausländischer Versicherungsträger'))
                    ->setMaxLength(30),
                TextField::create('VoluntaryAbroadNumber', _t(__CLASS__ . '.VoluntaryAbroadNumber', 'ausländische Versicherungsnummer'))
                    ->setMaxLength(30),
            )
                ->displayIf('VoluntaryAbroad')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'CurrentlyInsuredAbroad',
            'VoluntaryAbroad',
        ]);
    }
}
