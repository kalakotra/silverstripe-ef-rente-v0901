<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DateField;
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
 * Ziffer 5.2 - 5.4 - fehlende Zeiten, freiwillige Beiträge, Kindererziehung.
 * Only reached when no insurance record was issued or it is incomplete (Form_Step6::getNextStep()).
 * 5.2 has no yes/no box in the PDF: the number of periods (max. 5 rows on pages 6 and 7) drives the rows.
 */
class Form_Step7 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 7;

    private static $next_steps = Form_Step8::class;

    private static array $conditional_required = [
        'Period1From',
        'Period1To',
        'Period1Job',
        'Period1Employer',
        'Period2From',
        'Period2To',
        'Period2Job',
        'Period2Employer',
        'Period3From',
        'Period3To',
        'Period3Job',
        'Period3Employer',
        'Period4From',
        'Period4To',
        'Period4Job',
        'Period4Employer',
        'Period5From',
        'Period5To',
        'Period5Job',
        'Period5Employer',
        'VoluntaryFrom',
        'VoluntaryTo',
        'VoluntaryInsurer',
    ];

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Fehlende Zeiten und freiwillige Beiträge'), 4),
            DropdownField::create('MissingPeriods', _t(
                __CLASS__ . '.MissingPeriods',
                'Haben Sie Beitragszeiten oder Beschäftigungszeiten zurückgelegt, die im Versicherungsverlauf und in den beigefügten Versicherungsunterlagen nicht enthalten sind?'
            ))
                ->setSource([
                    'none' => _t(__CLASS__ . '.MissingPeriods.none', 'nein'),
                    '1' => _t(__CLASS__ . '.MissingPeriods.1', 'ja, 1 Zeitraum'),
                    '2' => _t(__CLASS__ . '.MissingPeriods.2', 'ja, 2 Zeiträume'),
                    '3' => _t(__CLASS__ . '.MissingPeriods.3', 'ja, 3 Zeiträume'),
                    '4' => _t(__CLASS__ . '.MissingPeriods.4', 'ja, 4 Zeiträume'),
                    '5' => _t(__CLASS__ . '.MissingPeriods.5', 'ja, 5 Zeiträume'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                HeaderField::create('Period1Header', _t(__CLASS__ . '.Period1Header', 'Zeitraum 1'), 5),
                DateField::create('Period1From', _t(__CLASS__ . '.Period1From', 'vom')),
                DateField::create('Period1To', _t(__CLASS__ . '.Period1To', 'bis')),
                TextareaField::create('Period1Job', _t(__CLASS__ . '.Period1Job', 'Genaue Bezeichnung der Beschäftigung beziehungsweise Tätigkeit'))
                    ->setRows(2)
                    ->setMaxLength(72)
                    ->setDescription(_t(__CLASS__ . '.Period1JobDescription', 'Zum Beispiel nicht „kaufmännischer Angestellter“, sondern „Bilanzbuchhalter“')),
                TextareaField::create('Period1Employer', _t(__CLASS__ . '.Period1Employer', 'Arbeitgeber (Name, Sitz und Art des Betriebes) beziehungsweise Vermerk „selbständig“'))
                    ->setRows(2)
                    ->setMaxLength(60),
                TextareaField::create('Period1Insurer', _t(__CLASS__ . '.Period1Insurer', 'An welche Krankenkasse und zu welchem Rentenversicherungsträger wurden Beiträge gezahlt?'))
                    ->setRows(2)
                    ->setMaxLength(55),
            )
                ->displayIf('MissingPeriods')->isEqualTo('1')->orIf('MissingPeriods')->isEqualTo('2')->orIf('MissingPeriods')->isEqualTo('3')->orIf('MissingPeriods')->isEqualTo('4')->orIf('MissingPeriods')->isEqualTo('5')->end(),
            Wrapper::create(
                HeaderField::create('Period2Header', _t(__CLASS__ . '.Period2Header', 'Zeitraum 2'), 5),
                DateField::create('Period2From', _t(__CLASS__ . '.Period2From', 'vom')),
                DateField::create('Period2To', _t(__CLASS__ . '.Period2To', 'bis')),
                TextareaField::create('Period2Job', _t(__CLASS__ . '.Period2Job', 'Genaue Bezeichnung der Beschäftigung beziehungsweise Tätigkeit'))
                    ->setRows(2)
                    ->setMaxLength(72)
                    ->setDescription(_t(__CLASS__ . '.Period2JobDescription', 'Zum Beispiel nicht „kaufmännischer Angestellter“, sondern „Bilanzbuchhalter“')),
                TextareaField::create('Period2Employer', _t(__CLASS__ . '.Period2Employer', 'Arbeitgeber (Name, Sitz und Art des Betriebes) beziehungsweise Vermerk „selbständig“'))
                    ->setRows(2)
                    ->setMaxLength(60),
                TextareaField::create('Period2Insurer', _t(__CLASS__ . '.Period2Insurer', 'An welche Krankenkasse und zu welchem Rentenversicherungsträger wurden Beiträge gezahlt?'))
                    ->setRows(2)
                    ->setMaxLength(55),
            )
                ->displayIf('MissingPeriods')->isEqualTo('2')->orIf('MissingPeriods')->isEqualTo('3')->orIf('MissingPeriods')->isEqualTo('4')->orIf('MissingPeriods')->isEqualTo('5')->end(),
            Wrapper::create(
                HeaderField::create('Period3Header', _t(__CLASS__ . '.Period3Header', 'Zeitraum 3'), 5),
                DateField::create('Period3From', _t(__CLASS__ . '.Period3From', 'vom')),
                DateField::create('Period3To', _t(__CLASS__ . '.Period3To', 'bis')),
                TextareaField::create('Period3Job', _t(__CLASS__ . '.Period3Job', 'Genaue Bezeichnung der Beschäftigung beziehungsweise Tätigkeit'))
                    ->setRows(2)
                    ->setMaxLength(72)
                    ->setDescription(_t(__CLASS__ . '.Period3JobDescription', 'Zum Beispiel nicht „kaufmännischer Angestellter“, sondern „Bilanzbuchhalter“')),
                TextareaField::create('Period3Employer', _t(__CLASS__ . '.Period3Employer', 'Arbeitgeber (Name, Sitz und Art des Betriebes) beziehungsweise Vermerk „selbständig“'))
                    ->setRows(2)
                    ->setMaxLength(60),
                TextareaField::create('Period3Insurer', _t(__CLASS__ . '.Period3Insurer', 'An welche Krankenkasse und zu welchem Rentenversicherungsträger wurden Beiträge gezahlt?'))
                    ->setRows(2)
                    ->setMaxLength(55),
            )
                ->displayIf('MissingPeriods')->isEqualTo('3')->orIf('MissingPeriods')->isEqualTo('4')->orIf('MissingPeriods')->isEqualTo('5')->end(),
            Wrapper::create(
                HeaderField::create('Period4Header', _t(__CLASS__ . '.Period4Header', 'Zeitraum 4'), 5),
                DateField::create('Period4From', _t(__CLASS__ . '.Period4From', 'vom')),
                DateField::create('Period4To', _t(__CLASS__ . '.Period4To', 'bis')),
                TextareaField::create('Period4Job', _t(__CLASS__ . '.Period4Job', 'Genaue Bezeichnung der Beschäftigung beziehungsweise Tätigkeit'))
                    ->setRows(2)
                    ->setMaxLength(72)
                    ->setDescription(_t(__CLASS__ . '.Period4JobDescription', 'Zum Beispiel nicht „kaufmännischer Angestellter“, sondern „Bilanzbuchhalter“')),
                TextareaField::create('Period4Employer', _t(__CLASS__ . '.Period4Employer', 'Arbeitgeber (Name, Sitz und Art des Betriebes) beziehungsweise Vermerk „selbständig“'))
                    ->setRows(2)
                    ->setMaxLength(60),
                TextareaField::create('Period4Insurer', _t(__CLASS__ . '.Period4Insurer', 'An welche Krankenkasse und zu welchem Rentenversicherungsträger wurden Beiträge gezahlt?'))
                    ->setRows(2)
                    ->setMaxLength(55),
            )
                ->displayIf('MissingPeriods')->isEqualTo('4')->orIf('MissingPeriods')->isEqualTo('5')->end(),
            Wrapper::create(
                HeaderField::create('Period5Header', _t(__CLASS__ . '.Period5Header', 'Zeitraum 5'), 5),
                DateField::create('Period5From', _t(__CLASS__ . '.Period5From', 'vom')),
                DateField::create('Period5To', _t(__CLASS__ . '.Period5To', 'bis')),
                TextareaField::create('Period5Job', _t(__CLASS__ . '.Period5Job', 'Genaue Bezeichnung der Beschäftigung beziehungsweise Tätigkeit'))
                    ->setRows(2)
                    ->setMaxLength(72)
                    ->setDescription(_t(__CLASS__ . '.Period5JobDescription', 'Zum Beispiel nicht „kaufmännischer Angestellter“, sondern „Bilanzbuchhalter“')),
                TextareaField::create('Period5Employer', _t(__CLASS__ . '.Period5Employer', 'Arbeitgeber (Name, Sitz und Art des Betriebes) beziehungsweise Vermerk „selbständig“'))
                    ->setRows(2)
                    ->setMaxLength(60),
                TextareaField::create('Period5Insurer', _t(__CLASS__ . '.Period5Insurer', 'An welche Krankenkasse und zu welchem Rentenversicherungsträger wurden Beiträge gezahlt?'))
                    ->setRows(2)
                    ->setMaxLength(55),
            )
                ->displayIf('MissingPeriods')->isEqualTo('5')->end(),

            HeaderField::create('VoluntaryHeader', _t(__CLASS__ . '.VoluntaryHeader', 'Freiwillige Beiträge'), 5),
            DropdownField::create('VoluntaryContributions', _t(
                __CLASS__ . '.VoluntaryContributions',
                'Haben Sie (weitere) freiwillige Beiträge zur deutschen gesetzlichen Rentenversicherung gezahlt?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.VoluntaryContributions.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.VoluntaryContributions.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                DateField::create('VoluntaryFrom', _t(__CLASS__ . '.VoluntaryFrom', 'vom')),
                DateField::create('VoluntaryTo', _t(__CLASS__ . '.VoluntaryTo', 'bis')),
                TextField::create('VoluntaryInsurer', _t(__CLASS__ . '.VoluntaryInsurer', 'Name des Versicherungsträgers'))
                    ->setMaxLength(30),
            )
                ->displayIf('VoluntaryContributions')->isEqualTo('yes')->end(),

            HeaderField::create('ChildRaisingHeader', _t(__CLASS__ . '.ChildRaisingHeader', 'Kindererziehung'), 5),
            DropdownField::create('ChildRaising', _t(
                __CLASS__ . '.ChildRaising',
                'Haben Sie Kinder innerhalb der ersten 10 Lebensjahre erzogen, für die Zeiten der Kindererziehung bisher nicht oder nicht vollständig bei Ihnen angerechnet wurden?'
            ))
                ->setSource([
                    'no' => _t(__CLASS__ . '.ChildRaising.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.ChildRaising.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                LiteralField::create('ChildRaisingNotice', '<p class="alert alert-warning">' . _t(
                    __CLASS__ . '.ChildRaisingNotice',
                    'Bitte füllen Sie zusätzlich den Vordruck V0800 (Antrag auf Feststellung von Kindererziehungszeiten) aus und legen Sie ihn bei, wenn diese Zeiten bisher bei keinem anderen Berechtigten angerechnet wurden beziehungsweise angerechnet werden sollen.'
                ) . '</p>'),
            )
                ->displayIf('ChildRaising')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'MissingPeriods',
            'VoluntaryContributions',
            'ChildRaising',
        ]);
    }
}
