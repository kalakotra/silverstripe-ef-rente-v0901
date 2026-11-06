<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Forms;

use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\HeaderField;
use SilverStripe\Forms\LiteralField;
use SilverStripe\Forms\TextField;
use SilverStripe\Forms\Validation\RequiredFieldsValidator;
use SilverStripe\MultiForm\Models\MultiFormStep;
use UncleCheese\DisplayLogic\Forms\Wrapper;

/**
 * Ziffer 10 (Erklärung), Ziffer 12 (notice: official confirmation), Ziffer 13 (Anlagen), "Ort, Datum".
 */
class Form_Step13 extends MultiFormStep
{
    use StepTrait;

    private static $default_sort_order = 13;

    private static $next_steps = Form_Preview::class;

    public function getFields(): FieldList
    {
        return FieldList::create(
            HeaderField::create('IntroText', _t(__CLASS__ . '.IntroText', 'Erklärung, Bestätigung und Anlagen'), 4),

            HeaderField::create('DeclarationHeader', _t(__CLASS__ . '.DeclarationHeader', 'Erklärung der Antragstellerin / des Antragstellers'), 5),
            LiteralField::create('DeclarationText', '<div class="alert alert-warning"><p>' . _t(
                __CLASS__ . '.DeclarationText',
                'Es ist mir bekannt, dass mit der Beitragserstattung das bisherige Versicherungsverhältnis aufgelöst wird. '
                . 'Ansprüche aus den bis zur Erstattung zurückgelegten rentenrechtlichen Zeiten (Beitragszeiten, Ersatzzeiten, '
                . 'Anrechnungszeiten, Berücksichtigungszeiten) bestehen nicht mehr. Dies gilt auch für Zeiten, für die keine '
                . 'Beiträge erstattet werden (zum Beispiel Kindererziehungszeiten, Wehrdienstzeiten und Zivildienstzeiten, '
                . 'Nachversicherungszeiten, Beiträge vor einer Leistung zur medizinischen Rehabilitation oder zur Teilhabe am Arbeitsleben).'
            ) . '</p><p>' . _t(
                __CLASS__ . '.DeclarationText2',
                'Ich versichere, dass ich sämtliche Angaben in diesem Vordruck nach bestem Wissen gemacht habe. '
                . 'Mir ist bekannt, dass wissentlich falsche Angaben zu einer strafrechtlichen Verfolgung führen können.'
            ) . '</p></div>'),
            CheckboxField::create('DeclarationAccepted', _t(
                __CLASS__ . '.DeclarationAccepted',
                'Ich habe die Erklärung (Ziffer 10) gelesen und bestätige sie.'
            )),

            HeaderField::create('ConfirmationHeader', _t(__CLASS__ . '.ConfirmationHeader', 'Bestätigung durch eine amtliche Stelle'), 5),
            LiteralField::create('ConfirmationNotice', '<p class="alert alert-info">' . _t(
                __CLASS__ . '.ConfirmationNotice',
                'Ihre Angaben zur Person (Ziffer 2 und 3) müssen von einer amtlichen Stelle bestätigt werden (Ziffer 12): '
                . 'zum Beispiel von einer Behörde Ihres Wohnlandes, dem dortigen Rentenversicherungsträger, einem Notar, einer Bank, '
                . 'einem Krankenhaus oder dem Roten Kreuz, im Ausnahmefall von einer deutschen Botschaft oder einem Konsulat. '
                . 'Bitte lassen Sie den ausgedruckten Antrag dort mit Stempel, Unterschrift und Datum versehen, bevor Sie ihn absenden.'
            ) . '</p>'),

            HeaderField::create('EnclosuresHeader', _t(__CLASS__ . '.EnclosuresHeader', 'Anlagen'), 5),
            LiteralField::create('EnclosuresNotice', '<p>' . _t(
                __CLASS__ . '.EnclosuresNotice',
                'Bitte senden Sie Fotokopien, sofern nicht ausdrücklich Originale oder bestätigte Kopien angefordert werden. '
                . 'Unterlagen bitte nicht heften oder klammern.'
            ) . '</p>'),
            CheckboxField::create('EnclosureRecordCopies', _t(
                __CLASS__ . '.EnclosureRecordCopies',
                'Durchschriften aus Sozialversicherungsnachweisheft oder entsprechende maschinelle Bescheinigungen des Arbeitgebers'
            )),
            CheckboxField::create('EnclosureInsuranceCards', _t(__CLASS__ . '.EnclosureInsuranceCards', 'Versicherungskarten')),
            Wrapper::create(
                TextField::create('InsuranceCardNumbers', _t(__CLASS__ . '.InsuranceCardNumbers', 'Versicherungskarten Nummer'))
                    ->setMaxLength(9),
            )
                ->displayIf('EnclosureInsuranceCards')->isChecked()->end(),
            CheckboxField::create('EnclosureContributionCertificates', _t(__CLASS__ . '.EnclosureContributionCertificates', 'Aufrechnungsbescheinigungen')),
            Wrapper::create(
                TextField::create('ContributionCertificateNumbers', _t(__CLASS__ . '.ContributionCertificateNumbers', 'Aufrechnungsbescheinigungen Nummer'))
                    ->setMaxLength(9),
            )
                ->displayIf('EnclosureContributionCertificates')->isChecked()->end(),
            CheckboxField::create('EnclosureOtherInsuranceProof', _t(__CLASS__ . '.EnclosureOtherInsuranceProof', 'sonstige Versicherungsnachweise')),
            CheckboxField::create('EnclosureMinersDocuments', _t(__CLASS__ . '.EnclosureMinersDocuments', 'knappschaftliche Beitragsunterlagen')),
            CheckboxField::create('EnclosureDeathCertificate', _t(__CLASS__ . '.EnclosureDeathCertificate', 'Sterbeurkunde')),
            CheckboxField::create('EnclosureOtherDocuments', _t(__CLASS__ . '.EnclosureOtherDocuments', 'sonstige Urkunden oder Beweismittel')),

            HeaderField::create('PlaceHeader', _t(__CLASS__ . '.PlaceHeader', 'Ort, Datum'), 5),
            TextField::create('Place', _t(__CLASS__ . '.Place', 'Ort'))
                ->setMaxLength(18)
                ->setDescription(_t(__CLASS__ . '.PlaceDescription', 'Das Datum wird beim Absenden automatisch eingetragen.')),
        );
    }

    public function getValidator(): RequiredFieldsValidator
    {
        return RequiredFieldsValidator::create([
            'DeclarationAccepted',
            'Place',
        ]);
    }
}
