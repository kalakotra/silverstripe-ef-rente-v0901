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
 * Ziffer 7 - Ehescheidung und Versorgungsausgleich, Ziffer 8 - bisherige Leistungen.
 */
class Form_Step10 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 10;

    private static $next_steps = [
        Form_Step11::class,
        Form_Step12::class,
    ];

    private static array $conditional_required = [
        'FamilyCourt',
        'BenefitType',
        'BenefitInsurer',
        'ForeignPensionInsurer',
    ];

    public function getNextStep()
    {
        // survivor claim -> Ziffer 9 (Ergänzende Angaben bei Erstattung an Hinterbliebene)
        return $this->isSurvivorClaim() ? Form_Step11::class : Form_Step12::class;
    }

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Ehescheidung und bisherige Leistungen'), 4),
            DropdownField::create('Divorce', _t(
                __CLASS__ . '.Divorce',
                'War oder ist ein Ehescheidungsverfahren beziehungsweise ein Verfahren zur Aufhebung der Lebenspartnerschaft oder ein damit zusammenhängendes Verfahren über den Versorgungsausgleich bei einem deutschen Gericht anhängig?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.Divorce.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.Divorce.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                TextField::create('FamilyCourt', _t(__CLASS__ . '.FamilyCourt', 'Familiengericht'))
                    ->setMaxLength(30),
                TextField::create('CourtFileNumber', _t(__CLASS__ . '.CourtFileNumber', 'Aktenzeichen'))
                    ->setMaxLength(30),
            )
                ->displayIf('Divorce')->isEqualTo('yes')->end(),

            HeaderField::create('BenefitsHeader', _t(__CLASS__ . '.BenefitsHeader', 'Bisherige Leistungen der gesetzlichen Rentenversicherung'), 5),
            LiteralField::create('BenefitsNotice', '<p class="alert alert-info">' . _t(
                __CLASS__ . '.BenefitsNotice',
                'Beweismittel bitte beifügen.'
            ) . '</p>'),
            DropdownField::create('GermanBenefits', _t(
                __CLASS__ . '.GermanBenefits',
                'Haben Sie in Deutschland eine Leistung bereits erhalten oder beantragt (zum Beispiel Renten wegen Berufsunfähigkeit und Erwerbsunfähigkeit oder Erwerbsminderung, Leistungen zur medizinischen Rehabilitation oder zur Teilhabe am Arbeitsleben sowie Zuschüsse zu Heilmitteln und Hilfsmitteln - auch für Ehegatte / eingetragenen Lebenspartner / Kind - oder eine Beitragserstattung)?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.GermanBenefits.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.GermanBenefits.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                TextField::create('BenefitType', _t(__CLASS__ . '.BenefitType', 'Art der Leistung'))
                    ->setMaxLength(30),
                TextField::create('BenefitInsurer', _t(__CLASS__ . '.BenefitInsurer', 'Versicherungsträger'))
                    ->setMaxLength(30),
                TextField::create('BenefitInsuranceNumber', _t(__CLASS__ . '.BenefitInsuranceNumber', 'Versicherungsnummer'))
                    ->setMaxLength(30),
            )
                ->displayIf('GermanBenefits')->isEqualTo('yes')->end(),
            DropdownField::create('ForeignPension', _t(__CLASS__ . '.ForeignPension', 'Haben Sie im Ausland eine Rente erhalten oder beantragt?'))
                ->setSource([
                    'no' => _t(__CLASS__ . '.ForeignPension.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.ForeignPension.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                TextField::create('ForeignPensionInsurer', _t(__CLASS__ . '.ForeignPensionInsurer', 'ausländischer Versicherungsträger'))
                    ->setMaxLength(30),
                TextField::create('ForeignPensionNumber', _t(__CLASS__ . '.ForeignPensionNumber', 'ausländische Versicherungsnummer'))
                    ->setMaxLength(30),
            )
                ->displayIf('ForeignPension')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'Divorce',
            'GermanBenefits',
            'ForeignPension',
        ]);
    }
}
