<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use Kalakotra\EFormRenteV0901\Model\Submission;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\TextareaField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 11 - Zahlungsweg (Konto in Deutschland / in Europa / außerhalb Europas, abweichender Kontoinhaber).
 */
class Form_Step12 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 12;

    private static $next_steps = Form_Step13::class;

    private static array $conditional_required = [
        'IbanGermany',
        'BankGermany',
        'IbanEurope',
        'BicEurope',
        'BankEurope',
        'BankAbroad',
        'AccountNumberAbroad',
        'AccountHolderName',
        'AccountHolderAddress',
    ];

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Zahlungsweg'), 4),
            DropdownField::create('PaymentMethod', _t(__CLASS__ . '.PaymentMethod', 'Der Erstattungsbetrag soll überwiesen werden auf ein Konto'))
                ->setSource([
                    'germany' => _t(__CLASS__ . '.PaymentMethod.germany', 'in Deutschland'),
                    'europe' => _t(__CLASS__ . '.PaymentMethod.europe', 'innerhalb Europas (außer Deutschland)'),
                    'abroad' => _t(__CLASS__ . '.PaymentMethod.abroad', 'im Ausland (außerhalb Europas)'),
                ])
                ->setEmptyString('-- ' . _t(__CLASS__ . '.DEFAULT_SELECT', 'Bitte auswählen') . ' --'),
            Wrapper::create(
                TextField::create('IbanGermany', _t(__CLASS__ . '.IbanGermany', 'IBAN'))
                    ->setMaxLength(34)
                    ->setDescription(_t(__CLASS__ . '.IbanGermanyDescription', 'DE und 20 Ziffern, z. B. DE89 3704 0044 0532 0130 00')),
                TextField::create('BankGermany', _t(__CLASS__ . '.BankGermany', 'Geldinstitut (Name, Ort)'))
                    ->setMaxLength(30),
            )
                ->displayIf('PaymentMethod')->isEqualTo('germany')->end(),
            Wrapper::create(
                TextField::create('IbanEurope', _t(__CLASS__ . '.IbanEurope', 'IBAN'))
                    ->setMaxLength(42)
                    ->setDescription(_t(__CLASS__ . '.IbanEuropeDescription', 'Internationale Kontonummer, z. B. BA39 1290 0794 0102 8494')),
                TextField::create('BicEurope', _t(__CLASS__ . '.BicEurope', 'BIC (Bank Identifier Code)'))
                    ->setMaxLength(11),
                TextField::create('BankEurope', _t(__CLASS__ . '.BankEurope', 'Geldinstitut (Name, Ort)'))
                    ->setMaxLength(30),
            )
                ->displayIf('PaymentMethod')->isEqualTo('europe')->end(),
            Wrapper::create(
                TextareaField::create('BankAbroad', _t(__CLASS__ . '.BankAbroad', 'Geldinstitut (Name, Anschrift)'))
                    ->setRows(3)
                    ->setMaxLength(120),
                TextField::create('AccountNumberAbroad', _t(__CLASS__ . '.AccountNumberAbroad', 'Kontonummer'))
                    ->setMaxLength(30),
                TextField::create('BankIdAbroad', _t(__CLASS__ . '.BankIdAbroad', 'Identifikationsnummer der Bank'))
                    ->setMaxLength(30),
            )
                ->displayIf('PaymentMethod')->isEqualTo('abroad')->end(),

            CheckboxField::create('AccountHolderDiffers', _t(
                __CLASS__ . '.AccountHolderDiffers',
                'Der Betrag soll nicht auf das Konto der Antragstellerin / des Antragstellers überwiesen werden'
            )),
            Wrapper::create(
                TextareaField::create('AccountHolderName', _t(__CLASS__ . '.AccountHolderName', 'Kontoinhaber (Name, Vorname)'))
                    ->setRows(2)
                    ->setMaxLength(60),
                TextField::create('AccountHolderAddress', _t(__CLASS__ . '.AccountHolderAddress', 'Straße, Hausnummer, Postleitzahl, Wohnort'))
                    ->setMaxLength(32),
            )
                ->displayIf('AccountHolderDiffers')->isChecked()->end(),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'PaymentMethod',
        ]);
    }

    /**
     * Conditional required fields + IBAN/BIC format (the PDF has comb boxes: 20 digits after the printed "DE",
     * 31 IBAN characters and 11 BIC characters for Europe).
     */
    public function validateStep($data, $form)
    {
        $valid = $this->validateConditionalRequired($data, $form);

        // normalised form data, not the raw request (see StepTrait)
        $values = $form->getData();
        $errors = [];

        switch ((string) ($values['PaymentMethod'] ?? '')) {
            case 'germany':
                $iban = Submission::compactIban((string) ($values['IbanGermany'] ?? ''));
                if ($iban !== '' && (!preg_match('/^DE\d{20}$/', $iban) || !Submission::isValidIban($iban))) {
                    $errors['IbanGermany'] = _t(
                        __CLASS__ . '.IbanGermanyInvalid',
                        'Bitte geben Sie eine gültige deutsche IBAN ein (DE und 20 Ziffern).'
                    );
                }
                break;
            case 'europe':
                $iban = Submission::compactIban((string) ($values['IbanEurope'] ?? ''));
                if ($iban !== '' && str_starts_with($iban, 'DE')) {
                    $errors['IbanEurope'] = _t(
                        __CLASS__ . '.IbanEuropeGerman',
                        'Für ein deutsches Konto wählen Sie bitte "in Deutschland".'
                    );
                } elseif ($iban !== '' && (strlen($iban) > 31 || !Submission::isValidIban($iban))) {
                    $errors['IbanEurope'] = _t(
                        __CLASS__ . '.IbanEuropeInvalid',
                        'Bitte geben Sie eine gültige IBAN ein (höchstens 31 Zeichen).'
                    );
                }

                $bic = strtoupper((string) preg_replace('/\s+/', '', (string) ($values['BicEurope'] ?? '')));
                if ($bic !== '' && !preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic)) {
                    $errors['BicEurope'] = _t(
                        __CLASS__ . '.BicEuropeInvalid',
                        'Bitte geben Sie einen gültigen BIC ein (8 oder 11 Zeichen).'
                    );
                }
                break;
        }

        foreach ($errors as $field => $message) {
            $form->sessionFieldError($message, $field);
        }

        if ($errors !== []) {
            $form->sessionMessage(implode(' ', $errors));
        }

        return $valid && $errors === [] && parent::validateStep($data, $form);
    }
}
