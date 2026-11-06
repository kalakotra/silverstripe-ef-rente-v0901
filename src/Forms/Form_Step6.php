<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 5.1 - deutscher Versicherungsverlauf.
 * "ja (weiter bei Ziffer 6)" on the second question skips 5.2 - 5.4 (Form_Step7).
 */
class Form_Step6 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 6;

    private static $next_steps = [
        Form_Step7::class,
        Form_Step8::class,
    ];

    private static array $conditional_required = [
        'RecordComplete',
    ];

    public function getNextStep()
    {
        // own step data: read directly, the cross-step cache could be stale right after saveData()
        $data = $this->loadData();

        return (($data['RecordIssued'] ?? null) === 'yes' && ($data['RecordComplete'] ?? null) === 'yes')
            ? Form_Step8::class
            : Form_Step7::class;
    }

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Angaben zum Versicherungsverhältnis in Deutschland'), 4),
            LiteralField::create('DocumentsNotice', '<p class="alert alert-info">' . _t(
                __CLASS__ . '.DocumentsNotice',
                'Sämtliche vorhandenen Versicherungsunterlagen bitte beifügen.'
            ) . '</p>'),
            DropdownField::create('RecordIssued', _t(__CLASS__ . '.RecordIssued', 'Wurde bereits ein deutscher Versicherungsverlauf erteilt?'))
                ->setSource([
                    'no' => _t(__CLASS__ . '.RecordIssued.no', 'nein'),
                    'yes' => _t(__CLASS__ . '.RecordIssued.yes', 'ja'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                DropdownField::create('RecordComplete', _t(__CLASS__ . '.RecordComplete', 'Ist er vollständig und richtig?'))
                    ->setSource([
                        'no' => _t(__CLASS__ . '.RecordComplete.no', 'nein'),
                        'yes' => _t(__CLASS__ . '.RecordComplete.yes', 'ja'),
                    ])
                    ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            )
                ->displayIf('RecordIssued')->isEqualTo('yes')->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'RecordIssued',
        ]);
    }
}
