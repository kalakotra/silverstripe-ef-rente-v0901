<?php

declare(strict_types=1);

namespace Kalakotra\EFormRenteV0901\Model;

use app\forms\basemodel\BaseSubmission;
use mikehaertl\pdftk\Pdf;
use Psr\Log\LoggerInterface;
use RuntimeException;
use setasign\Fpdi\Fpdi;
use SilverStripe\Core\Injector\Injector;

/**
 * DRV V0901 submission (Antrag auf Beitragserstattung bei Aufenthalt im Ausland).
 *
 * Mapping conventions (see BaseSubmission::getArrayDataForPDF):
 *   'PDF field' => 'DbField'                       plain value
 *   'PDF field' => 'Method:DbField:Arg'            computed value (always exactly 3 parts)
 *
 * Checkboxes are button groups with several named on-states on ONE PDF field (some with a trailing space,
 * e.g. "nein " in AW_VV_1/2), so they are mapped with StateValue:DbField:PdfField and resolved via $state_map.
 * Dates are 8-char comb fields -> DateFormating:Field:dmY. All text fields use a FIXED 10 pt font:
 * the step fields carry max lengths matching the printed boxes.
 */
class Submission extends BaseSubmission
{
    private static string $table_name = 'Kalakotra_EFormRenteV0901_Submission';

    private const YES_NO = ['no' => 'nein', 'yes' => 'ja'];

    /** AW_VV_1 / AW_VV_2: the "nein" state carries a trailing space in this PDF. */
    private const YES_NO_RECORD = ['no' => 'nein ', 'yes' => 'ja'];

    private const CHECKED = ['1' => 'ja'];

    private const CLAIM_TYPE = [
        'insured' => 'Erstattung an Versicherte',
        // trailing space is part of the PDF state name
        'survivor' => 'Erstattung an Witwen oder Witwer oder hinterbliebene Lebenspartnerinnen oder '
            . 'hinterbliebene Lebenspartner oder Waisen ',
    ];

    /** Ziffer 2: capitalised states. */
    private const GENDER_INSURED = [
        'male' => 'Männlich',
        'female' => 'Weiblich',
        'unspecified' => 'ohne Eintrag',
        'diverse' => 'divers',
    ];

    /** Ziffer 3, 3.1.1, 3.1.2: lowercase states. */
    private const GENDER = [
        'male' => 'männlich',
        'female' => 'weiblich',
        'unspecified' => 'ohne Eintrag',
        'diverse' => 'divers',
    ];

    private const CAPACITY = [
        'legal' => 'gesetzlicher Vertreter',
        'guardian' => 'Vormund',
        'custodian' => 'Betreuer',
        'authorized' => 'Bevollmächtigter',
    ];

    /** Ziffer 6.2: printed country names (the DRV processes German). */
    private const RESIDENCE_COUNTRIES = [
        'DK' => 'Dänemark',
        'NL' => 'Niederlande',
        'AU' => 'Australien',
        'FI' => 'Finnland',
        'IS' => 'Island',
        'IL' => 'Israel',
        'CA' => 'Kanada / Quebec',
        'LI' => 'Liechtenstein',
        'NO' => 'Norwegen',
        'SE' => 'Schweden',
        'CH' => 'Schweiz',
    ];

    /**
     * Fallback when pdftk cannot use the replacement font: pdftk then drops non-WinAnsi characters (ž, ć, ...),
     * so values are transliterated to ASCII (German rules first, remaining diacritics stripped via Normalizer).
     */
    private const TRANSLITERATION = [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss',
        'đ' => 'dj', 'Đ' => 'Dj', 'ł' => 'l', 'Ł' => 'L', 'ı' => 'i', 'ø' => 'o', 'Ø' => 'O', 'æ' => 'ae', 'Æ' => 'Ae',
        'œ' => 'oe', 'Œ' => 'Oe', '„' => '"', '“' => '"', '”' => '"', '‚' => "'", '‘' => "'", '’' => "'", '–' => '-', '—' => '-',
    ];

    private static array $db = [
        // Ziffer 1
        'InsuranceNumber' => 'Varchar(16)',
        'Kennzeichen' => 'Varchar(4)',
        'ClaimType' => 'Varchar(20)',
        // Ziffer 2
        'LastName' => 'Varchar(30)',
        'FirstName' => 'Varchar(30)',
        'NameSuffix' => 'Varchar(30)',
        'NamePrefix' => 'Varchar(30)',
        'Title' => 'Varchar(30)',
        'BirthName' => 'Varchar(30)',
        'FormerNames' => 'Varchar(30)',
        'BirthDate' => 'Date',
        'Gender' => 'Varchar(20)',
        'Nationality' => 'Varchar(80)',
        'BirthPlace' => 'Varchar(30)',
        'Street' => 'Varchar(30)',
        'AddressAddition' => 'Varchar(30)',
        'PostalCode' => 'Varchar(8)',
        'City' => 'Varchar(22)',
        'Country' => 'Varchar(30)',
        'Phone' => 'Varchar(30)',
        'Fax' => 'Varchar(30)',
        'EmigrationDate' => 'Date',
        'LastGermanAddress' => 'Varchar(80)',
        // Ziffer 3
        'SurvivorLastName' => 'Varchar(30)',
        'SurvivorFirstName' => 'Varchar(30)',
        'SurvivorNameSuffix' => 'Varchar(30)',
        'SurvivorNamePrefix' => 'Varchar(30)',
        'SurvivorTitle' => 'Varchar(30)',
        'SurvivorBirthName' => 'Varchar(30)',
        'SurvivorBirthDate' => 'Date',
        'SurvivorGender' => 'Varchar(20)',
        'SurvivorNationality' => 'Varchar(80)',
        'SurvivorMaritalStatus' => 'Varchar(30)',
        'SurvivorStreet' => 'Varchar(30)',
        'SurvivorAddressAddition' => 'Varchar(30)',
        'SurvivorPostalCode' => 'Varchar(8)',
        'SurvivorCity' => 'Varchar(22)',
        'SurvivorCountry' => 'Varchar(30)',
        'SurvivorPhone' => 'Varchar(30)',
        'SurvivorFax' => 'Varchar(30)',
        // Ziffer 3.1
        'OtherSurvivors' => 'Varchar(20)',
        'OtherSurvivorWidow' => 'Boolean',
        'OtherSurvivorWidower' => 'Boolean',
        'OtherSurvivorPartnerFemale' => 'Boolean',
        'OtherSurvivorPartnerMale' => 'Boolean',
        'OtherSurvivorHalfOrphan' => 'Boolean',
        'OtherSurvivorFullOrphan' => 'Boolean',
        'OtherSurvivor1LastName' => 'Varchar(30)',
        'OtherSurvivor1FirstName' => 'Varchar(30)',
        'OtherSurvivor1NameSuffix' => 'Varchar(30)',
        'OtherSurvivor1NamePrefix' => 'Varchar(30)',
        'OtherSurvivor1Title' => 'Varchar(30)',
        'OtherSurvivor1BirthName' => 'Varchar(30)',
        'OtherSurvivor1BirthDate' => 'Date',
        'OtherSurvivor1Gender' => 'Varchar(20)',
        'OtherSurvivor1Nationality' => 'Varchar(80)',
        'OtherSurvivor1Street' => 'Varchar(30)',
        'OtherSurvivor1AddressAddition' => 'Varchar(30)',
        'OtherSurvivor1PostalCode' => 'Varchar(8)',
        'OtherSurvivor1City' => 'Varchar(22)',
        'OtherSurvivor1Country' => 'Varchar(30)',
        'AddOtherSurvivor2' => 'Boolean',
        'OtherSurvivor2LastName' => 'Varchar(30)',
        'OtherSurvivor2FirstName' => 'Varchar(30)',
        'OtherSurvivor2NameSuffix' => 'Varchar(30)',
        'OtherSurvivor2NamePrefix' => 'Varchar(30)',
        'OtherSurvivor2Title' => 'Varchar(30)',
        'OtherSurvivor2BirthName' => 'Varchar(30)',
        'OtherSurvivor2BirthDate' => 'Date',
        'OtherSurvivor2Gender' => 'Varchar(20)',
        'OtherSurvivor2Nationality' => 'Varchar(80)',
        'OtherSurvivor2Street' => 'Varchar(30)',
        'OtherSurvivor2AddressAddition' => 'Varchar(30)',
        'OtherSurvivor2PostalCode' => 'Varchar(8)',
        'OtherSurvivor2City' => 'Varchar(22)',
        'OtherSurvivor2Country' => 'Varchar(30)',
        // Ziffer 4
        'FiledByRepresentative' => 'Varchar(20)',
        'RepresentativeName' => 'Varchar(90)',
        'RepresentativeCapacity' => 'Varchar(20)',
        'RepresentativeStreet' => 'Varchar(30)',
        'RepresentativeAddressAddition' => 'Varchar(30)',
        'RepresentativePostalCode' => 'Varchar(8)',
        'RepresentativeCity' => 'Varchar(22)',
        'RepresentativeCountry' => 'Varchar(30)',
        'RepresentativePhone' => 'Varchar(30)',
        'RepresentativeFax' => 'Varchar(30)',
        // Ziffer 5.1
        'RecordIssued' => 'Varchar(20)',
        'RecordComplete' => 'Varchar(20)',
        // Ziffer 5.2 - 5.4
        'MissingPeriods' => 'Varchar(20)',
        'Period1From' => 'Date',
        'Period1To' => 'Date',
        'Period1Job' => 'Varchar(72)',
        'Period1Employer' => 'Varchar(60)',
        'Period1Insurer' => 'Varchar(55)',
        'Period2From' => 'Date',
        'Period2To' => 'Date',
        'Period2Job' => 'Varchar(72)',
        'Period2Employer' => 'Varchar(60)',
        'Period2Insurer' => 'Varchar(55)',
        'Period3From' => 'Date',
        'Period3To' => 'Date',
        'Period3Job' => 'Varchar(72)',
        'Period3Employer' => 'Varchar(60)',
        'Period3Insurer' => 'Varchar(55)',
        'Period4From' => 'Date',
        'Period4To' => 'Date',
        'Period4Job' => 'Varchar(72)',
        'Period4Employer' => 'Varchar(60)',
        'Period4Insurer' => 'Varchar(55)',
        'Period5From' => 'Date',
        'Period5To' => 'Date',
        'Period5Job' => 'Varchar(72)',
        'Period5Employer' => 'Varchar(60)',
        'Period5Insurer' => 'Varchar(55)',
        'VoluntaryContributions' => 'Varchar(20)',
        'VoluntaryFrom' => 'Date',
        'VoluntaryTo' => 'Date',
        'VoluntaryInsurer' => 'Varchar(30)',
        'ChildRaising' => 'Varchar(20)',
        // Ziffer 6.1 - 6.2
        'ForeignContributions' => 'Varchar(20)',
        'Foreign1From' => 'Date',
        'Foreign1To' => 'Date',
        'Foreign1Country' => 'Varchar(30)',
        'Foreign1Insurer' => 'Varchar(30)',
        'Foreign1Number' => 'Varchar(30)',
        'AddForeign2' => 'Boolean',
        'Foreign2From' => 'Date',
        'Foreign2To' => 'Date',
        'Foreign2Country' => 'Varchar(30)',
        'Foreign2Insurer' => 'Varchar(30)',
        'Foreign2Number' => 'Varchar(30)',
        'Residence' => 'Varchar(20)',
        'Residence1From' => 'Date',
        'Residence1To' => 'Date',
        'Residence1Country' => 'Varchar(20)',
        'AddResidence2' => 'Boolean',
        'Residence2From' => 'Date',
        'Residence2To' => 'Date',
        'Residence2Country' => 'Varchar(20)',
        // Ziffer 6.3 - 6.4
        'CurrentlyInsuredAbroad' => 'Varchar(20)',
        'CurrentInsuredCountry' => 'Varchar(30)',
        'CurrentInsuredInsurer' => 'Varchar(30)',
        'CurrentInsuredNumber' => 'Varchar(30)',
        'VoluntaryAbroad' => 'Varchar(20)',
        'VoluntaryAbroadCountry' => 'Varchar(30)',
        'VoluntaryAbroadInsurer' => 'Varchar(30)',
        'VoluntaryAbroadNumber' => 'Varchar(30)',
        // Ziffer 7, 8
        'Divorce' => 'Varchar(20)',
        'FamilyCourt' => 'Varchar(30)',
        'CourtFileNumber' => 'Varchar(30)',
        'GermanBenefits' => 'Varchar(20)',
        'BenefitType' => 'Varchar(30)',
        'BenefitInsurer' => 'Varchar(30)',
        'BenefitInsuranceNumber' => 'Varchar(30)',
        'ForeignPension' => 'Varchar(20)',
        'ForeignPensionInsurer' => 'Varchar(30)',
        'ForeignPensionNumber' => 'Varchar(30)',
        // Ziffer 9
        'DeathDate' => 'Date',
        'CauseOfDeath' => 'Varchar(30)',
        'DeathCausedByAccident' => 'Varchar(20)',
        'SchoolFrom' => 'Date',
        'SchoolTo' => 'Date',
        // Ziffer 11
        'PaymentMethod' => 'Varchar(20)',
        'IbanGermany' => 'Varchar(34)',
        'BankGermany' => 'Varchar(30)',
        'IbanEurope' => 'Varchar(42)',
        'BicEurope' => 'Varchar(11)',
        'BankEurope' => 'Varchar(30)',
        'BankAbroad' => 'Varchar(120)',
        'AccountNumberAbroad' => 'Varchar(30)',
        'BankIdAbroad' => 'Varchar(30)',
        'AccountHolderDiffers' => 'Boolean',
        'AccountHolderName' => 'Varchar(60)',
        'AccountHolderAddress' => 'Varchar(32)',
        // Ziffer 10, 13, 14
        'DeclarationAccepted' => 'Boolean',
        'EnclosureRecordCopies' => 'Boolean',
        'EnclosureInsuranceCards' => 'Boolean',
        'InsuranceCardNumbers' => 'Varchar(9)',
        'EnclosureContributionCertificates' => 'Boolean',
        'ContributionCertificateNumbers' => 'Varchar(9)',
        'EnclosureOtherInsuranceProof' => 'Boolean',
        'EnclosureMinersDocuments' => 'Boolean',
        'EnclosureDeathCertificate' => 'Boolean',
        'EnclosureOtherDocuments' => 'Boolean',
        'Place' => 'Varchar(18)',
    ];

    private static array $field_mapping = [
        // Header (every page)
        'PAF_VSNR_trim' => 'Compact:InsuranceNumber:12',
        'PAF_AIGR' => 'Compact:Kennzeichen:4',
        // Ziffer 1
        'AW_ANTRAGSART_1' => 'StateValue:ClaimType:AW_ANTRAGSART_1',
        // Ziffer 2
        'Q_PAF_Vers_Name' => 'LastName',
        'Q_PAF_Vers_Vorname' => 'FirstName',
        'VERS_NZ_1' => 'NameSuffix',
        'VERS_VORSATZ_1' => 'NamePrefix',
        'VERS_TITEL_1' => 'Title',
        'Q_PAF_Vers_GebName' => 'BirthName',
        'X_PAF_Vers_FrNamen' => 'FormerNames',
        'Q_PAF_Vers_GebDat_trim' => 'DateFormating:BirthDate:dmY',
        'Q_PAF_Vers_Geschlecht' => 'StateValue:Gender:Q_PAF_Vers_Geschlecht',
        'Q_PAF_Vers_Staatsangehörigkeit' => 'Nationality',
        'Q_PAF_Vers_GebOrt' => 'BirthPlace',
        'Q_PAF_Vers_Straße_Postfach' => 'Street',
        'VERS_ADR_ZS' => 'AddressAddition',
        'Q_PAF_Vers_Ort' => 'PostalCity:PostalCode:City',
        'Q_PAF_Vers_Land' => 'Country',
        'TEL_1' => 'Phone',
        'FAX_1' => 'Fax',
        'VERS_AUSREISEDAT_1' => 'DateFormating:EmigrationDate:dmY',
        'VERS_LASTADR_1' => 'LeadingBreak:LastGermanAddress:1',
        // Ziffer 3
        'Q_PAF_Ber_Name_HIRT' => 'SurvivorLastName',
        'Q_PAF_Ber_Vorname_HIRT' => 'SurvivorFirstName',
        'HINT_NZ_1' => 'SurvivorNameSuffix',
        'HINT_VORSATZ_1' => 'SurvivorNamePrefix',
        'HINT_TITEL_1' => 'SurvivorTitle',
        'Q_PAF_Ber_GebName_HIRT' => 'SurvivorBirthName',
        'Q_PAF_Ber_GebDat_HIRT_trim' => 'DateFormating:SurvivorBirthDate:dmY',
        'AW_GESCHLECHT_2' => 'StateValue:SurvivorGender:AW_GESCHLECHT_2',
        'VERS_STAAT_2' => 'SurvivorNationality',
        'HINT_FAMILIENSTAND_1' => 'SurvivorMaritalStatus',
        'Q_PAF_Ber_Straße_Postfach_HIRT' => 'SurvivorStreet',
        'HINT_ADR_ZS_1' => 'SurvivorAddressAddition',
        'Q_PAF_Ber_PLZ_Ort_HIRT' => 'PostalCity:SurvivorPostalCode:SurvivorCity',
        'Q_PAF_Ber_Land_HIRT' => 'SurvivorCountry',
        'HINT_TEL_1' => 'SurvivorPhone',
        'HINT_FAX_1' => 'SurvivorFax',
        // Ziffer 3.1
        'AW_WEITERE_HINT_1' => 'StateValue:OtherSurvivors:AW_WEITERE_HINT_1',
        'AW_HINT_VORHANDEN_1' => 'StateValue:OtherSurvivorWidow:AW_HINT_VORHANDEN_1',
        'AW_HINT_VORHANDEN_2' => 'StateValue:OtherSurvivorWidower:AW_HINT_VORHANDEN_2',
        'AW_HINT_VORHANDEN_3' => 'StateValue:OtherSurvivorPartnerFemale:AW_HINT_VORHANDEN_3',
        'AW_HINT_VORHANDEN_4' => 'StateValue:OtherSurvivorPartnerMale:AW_HINT_VORHANDEN_4',
        'AW_HINT_VORHANDEN_5' => 'StateValue:OtherSurvivorHalfOrphan:AW_HINT_VORHANDEN_5',
        'AW_HINT_VORHANDEN_6' => 'StateValue:OtherSurvivorFullOrphan:AW_HINT_VORHANDEN_6',
        // Ziffer 3.1.1
        'HINT_N_2' => 'OtherSurvivor1LastName',
        'HINT_VN_2' => 'OtherSurvivor1FirstName',
        'HINT_NZ_2' => 'OtherSurvivor1NameSuffix',
        'HINT_VORSATZ_2' => 'OtherSurvivor1NamePrefix',
        'HINT_TITEL_2' => 'OtherSurvivor1Title',
        'HINT_GN_2' => 'OtherSurvivor1BirthName',
        'HINT_GDAT_2' => 'DateFormating:OtherSurvivor1BirthDate:dmY',
        'AW_GESCHLECHT_3' => 'StateValue:OtherSurvivor1Gender:AW_GESCHLECHT_3',
        'VERS_STAAT_3' => 'OtherSurvivor1Nationality',
        'HINT_ADR_2' => 'OtherSurvivor1Street',
        'HINT_ADR_ZS_2' => 'OtherSurvivor1AddressAddition',
        'HINT_PLZ_2' => 'PostalCity:OtherSurvivor1PostalCode:OtherSurvivor1City',
        'HINT_ORT_2' => 'OtherSurvivor1Country',
        // Ziffer 3.1.2
        'HINT_N_3' => 'OtherSurvivor2LastName',
        'HINT_VN_3' => 'OtherSurvivor2FirstName',
        'HINT_NZ_3' => 'OtherSurvivor2NameSuffix',
        'HINT_VORSATZ_3' => 'OtherSurvivor2NamePrefix',
        'HINT_TITEL_3' => 'OtherSurvivor2Title',
        'HINT_GN_3' => 'OtherSurvivor2BirthName',
        'HINT_GDAT_3' => 'DateFormating:OtherSurvivor2BirthDate:dmY',
        'AW_GESCHLECHT_4' => 'StateValue:OtherSurvivor2Gender:AW_GESCHLECHT_4',
        'VERS_STAAT_4' => 'OtherSurvivor2Nationality',
        'HINT_ADR_3' => 'OtherSurvivor2Street',
        'HINT_ADR_ZS_3' => 'OtherSurvivor2AddressAddition',
        'HINT_PLZ_3' => 'PostalCity:OtherSurvivor2PostalCode:OtherSurvivor2City',
        'HINT_ORT_3' => 'OtherSurvivor2Country',
        // Ziffer 4
        'VERT_N_VN_D_1' => 'RepresentativeName',
        'AW_EIGENSCHAFT_1' => 'StateValue:RepresentativeCapacity:AW_EIGENSCHAFT_1',
        'VERT_ADR_1' => 'RepresentativeStreet',
        'VERT_ADR_ZS_1' => 'RepresentativeAddressAddition',
        'VERT_PLZ_1' => 'PostalCity:RepresentativePostalCode:RepresentativeCity',
        'VERT_ORT_1' => 'RepresentativeCountry',
        'TEL_2' => 'RepresentativePhone',
        'FAX_2' => 'RepresentativeFax',
        // Ziffer 5.1
        'AW_VV_1' => 'StateValue:RecordIssued:AW_VV_1',
        'AW_VV_2' => 'StateValue:RecordComplete:AW_VV_2',
        // Ziffer 5.2 (rows 1-3 page 6, rows 4-5 page 7)
        'VERS_ZEITRAUM_1' => 'DateFormating:Period1From:dmY',
        'VERS_ZEITRAUM_2' => 'DateFormating:Period1To:dmY',
        'VERS_BESCHAEFTIGUNG_1' => 'Period1Job',
        'VERS_AGEBER_1' => 'Period1Employer',
        'VERS_KK_1' => 'Period1Insurer',
        'VERS_ZEITRAUM_3' => 'DateFormating:Period2From:dmY',
        'VERS_ZEITRAUM_4' => 'DateFormating:Period2To:dmY',
        'VERS_BESCHAEFTIGUNG_2' => 'Period2Job',
        'VERS_AGEBER_2' => 'Period2Employer',
        'VERS_KK_2' => 'Period2Insurer',
        'VERS_ZEITRAUM_5' => 'DateFormating:Period3From:dmY',
        'VERS_ZEITRAUM_6' => 'DateFormating:Period3To:dmY',
        'VERS_BESCHAEFTIGUNG_3' => 'Period3Job',
        'VERS_AGEBER_3' => 'Period3Employer',
        'VERS_KK_3' => 'Period3Insurer',
        'VERS_ZEITRAUM_7' => 'DateFormating:Period4From:dmY',
        'VERS_ZEITRAUM_8' => 'DateFormating:Period4To:dmY',
        'VERS_BESCHAEFTIGUNG_4' => 'Period4Job',
        'VERS_AGEBER_4' => 'Period4Employer',
        'VERS_KK_4' => 'Period4Insurer',
        'VERS_ZEITRAUM_9' => 'DateFormating:Period5From:dmY',
        'VERS_ZEITRAUM_10' => 'DateFormating:Period5To:dmY',
        'VERS_BESCHAEFTIGUNG_5' => 'Period5Job',
        'VERS_AGEBER_5' => 'Period5Employer',
        'VERS_KK_5' => 'Period5Insurer',
        // Ziffer 5.3
        'AW_FRW_BTRGE' => 'StateValue:VoluntaryContributions:AW_FRW_BTRGE',
        'VERS_FRW_BTRGE_ZR_1' => 'DateFormating:VoluntaryFrom:dmY',
        'VERS_FRW_BTRGE_ZR_2' => 'DateFormating:VoluntaryTo:dmY',
        'VERS_FRW_BTRGE_VT' => 'VoluntaryInsurer',
        // Ziffer 5.4
        'AW_KEZ/BUEZ' => 'StateValue:ChildRaising:AW_KEZ/BUEZ',
        // Ziffer 6.1
        'AW_BEITR_AUSL_VT' => 'StateValue:ForeignContributions:AW_BEITR_AUSL_VT',
        'VER_BEITRAG_AUSL_ZR_01' => 'DateFormating:Foreign1From:dmY',
        'VER_BEITRAG_AUSL_ZR_02' => 'DateFormating:Foreign1To:dmY',
        'VERS_BEITRAG_STAAT_01' => 'Foreign1Country',
        'VERS_BEITRAG_TRAEGER_01' => 'Foreign1Insurer',
        'VERS_AUSL_VSNR_01' => 'Foreign1Number',
        'VER_BEITRAG_AUSL_ZR_03' => 'DateFormating:Foreign2From:dmY',
        'VER_BEITRAG_AUSL_ZR_04' => 'DateFormating:Foreign2To:dmY',
        'VERS_BEITRAG_STAAT_02' => 'Foreign2Country',
        'VERS_BEITRAG_TRAEGER_02' => 'Foreign2Insurer',
        'VERS_AUSL_VSNR_02' => 'Foreign2Number',
        // Ziffer 6.2
        'AW_AUFENTHALT_AUSL' => 'StateValue:Residence:AW_AUFENTHALT_AUSL',
        'VERS_AUFENTHALT_AUSL_ZR_1' => 'DateFormating:Residence1From:dmY',
        'VERS_AUFENTHALT_AUSL_ZR_2' => 'DateFormating:Residence1To:dmY',
        'VERS_AUFENTHALT_AUSL_STAAT_1' => 'CountryName:Residence1Country:de',
        'VERS_AUFENTHALT_AUSL_ZR_3' => 'DateFormating:Residence2From:dmY',
        'VERS_AUFENTHALT_AUSL_ZR_4' => 'DateFormating:Residence2To:dmY',
        'VERS_AUFENTHALT_AUSL_STAAT_2' => 'CountryName:Residence2Country:de',
        // Ziffer 6.3
        'AW_AUSLAND_VP_1' => 'StateValue:CurrentlyInsuredAbroad:AW_AUSLAND_VP_1',
        'VERS_BEITRAG_STAAT_03' => 'CurrentInsuredCountry',
        'VERS_BEITRAG_TRAEGER_03' => 'CurrentInsuredInsurer',
        'VERS_AUSL_VSNR_03' => 'CurrentInsuredNumber',
        // Ziffer 6.4 (state/insurer/number on page 10)
        'AW_AUSLAND_FW_1' => 'StateValue:VoluntaryAbroad:AW_AUSLAND_FW_1',
        'VERS_BEITRAG_STAAT_04' => 'VoluntaryAbroadCountry',
        'VERS_BEITRAG_TRAEGER_04' => 'VoluntaryAbroadInsurer',
        'VERS_AUSL_VSNR_04' => 'VoluntaryAbroadNumber',
        // Ziffer 7
        'AW_EHESCHEIDUNG' => 'StateValue:Divorce:AW_EHESCHEIDUNG',
        'VERS_N_FG' => 'FamilyCourt',
        'VERS_FG_AZ' => 'CourtFileNumber',
        // Ziffer 8.1
        'AW_SACH_GELD' => 'StateValue:GermanBenefits:AW_SACH_GELD',
        'VERS_SACH_GELD_ART' => 'BenefitType',
        'VERS_SACH_GELD_STELLE_1' => 'BenefitInsurer',
        'VERS_SACH_GELD_AZ' => 'BenefitInsuranceNumber',
        // Ziffer 8.2
        'AW_AUSLAND_RB_1' => 'StateValue:ForeignPension:AW_AUSLAND_RB_1',
        'VERS_BEITRAG_TRAEGER_05' => 'ForeignPensionInsurer',
        'VERS_AUSL_VSNR_05' => 'ForeignPensionNumber',
        // Ziffer 9
        'Q_PAF_Vers_TDDT_trim' => 'DateFormating:DeathDate:dmY',
        'VERS_URSACHE_TOD_1' => 'CauseOfDeath',
        'AW_URSACHE_TOD_2' => 'StateValue:DeathCausedByAccident:AW_URSACHE_TOD_2',
        'VER_SCHULEL_ZR_1' => 'DateFormating:SchoolFrom:dmY',
        'VER_SCHULEL_ZR_2' => 'DateFormating:SchoolTo:dmY',
        // Ziffer 11 ("DE" is pre-printed in IBAN_1)
        'IBAN_1' => 'IbanDigits:IbanGermany:20',
        'BANK_1' => 'LeadingBreak:BankGermany:1',
        'IBAN_2' => 'IbanCompact:IbanEurope:31',
        'BIC_2' => 'Compact:BicEurope:11',
        'BANK_2' => 'LeadingBreak:BankEurope:1',
        'BANK_AUSLAND_1' => 'BankAbroad',
        'BANK_AUSLAND_2' => 'AccountNumberAbroad',
        'BANK_AUSLAND_3' => 'BankIdAbroad',
        'KONTO_N_VN_1' => 'AccountHolderName',
        'KONTO_ANSCHRIFT_1' => 'LeadingBreak:AccountHolderAddress:1',
        // Ziffer 13
        'AW_ANLAGEN_1' => 'StateValue:EnclosureRecordCopies:AW_ANLAGEN_1',
        'AW_ANLAGEN_2' => 'StateValue:EnclosureInsuranceCards:AW_ANLAGEN_2',
        'AW_ANLAGEN_3' => 'StateValue:EnclosureContributionCertificates:AW_ANLAGEN_3',
        'AW_ANLAGEN_4' => 'StateValue:EnclosureOtherInsuranceProof:AW_ANLAGEN_4',
        'AW_ANLAGEN_5' => 'StateValue:EnclosureMinersDocuments:AW_ANLAGEN_5',
        'AW_ANLAGEN_6' => 'StateValue:EnclosureDeathCertificate:AW_ANLAGEN_6',
        'AW_ANLAGEN_7' => 'StateValue:EnclosureOtherDocuments:AW_ANLAGEN_7',
        'VERS_ANLAGE_VERSKARTENNUMMER' => 'InsuranceCardNumbers',
        'VERS_ANLAGE_AUFRECHNUNGSBESCH_NR' => 'ContributionCertificateNumbers',
        // Ort, Datum
        'VERS_O_DAT_1' => 'PlaceAndDate:Place:1',
        // Not filled on purpose (official agency, Ziffer 12): AW_P_DATEN_1..4, VERS_DATEN_SONST_1. Ziffer 6.5 has no fields.
    ];

    private static array $state_map = [
        'AW_ANTRAGSART_1' => self::CLAIM_TYPE,
        'Q_PAF_Vers_Geschlecht' => self::GENDER_INSURED,
        'AW_GESCHLECHT_2' => self::GENDER,
        'AW_GESCHLECHT_3' => self::GENDER,
        'AW_GESCHLECHT_4' => self::GENDER,
        'AW_WEITERE_HINT_1' => self::YES_NO,
        'AW_HINT_VORHANDEN_1' => self::CHECKED,
        'AW_HINT_VORHANDEN_2' => self::CHECKED,
        'AW_HINT_VORHANDEN_3' => self::CHECKED,
        'AW_HINT_VORHANDEN_4' => self::CHECKED,
        'AW_HINT_VORHANDEN_5' => self::CHECKED,
        'AW_HINT_VORHANDEN_6' => self::CHECKED,
        'AW_EIGENSCHAFT_1' => self::CAPACITY,
        'AW_VV_1' => self::YES_NO_RECORD,
        'AW_VV_2' => self::YES_NO_RECORD,
        'AW_FRW_BTRGE' => self::YES_NO,
        'AW_KEZ/BUEZ' => self::YES_NO,
        'AW_BEITR_AUSL_VT' => self::YES_NO,
        'AW_AUFENTHALT_AUSL' => self::YES_NO,
        'AW_AUSLAND_VP_1' => self::YES_NO,
        'AW_AUSLAND_FW_1' => self::YES_NO,
        'AW_EHESCHEIDUNG' => self::YES_NO,
        'AW_SACH_GELD' => self::YES_NO,
        'AW_AUSLAND_RB_1' => self::YES_NO,
        'AW_URSACHE_TOD_2' => self::YES_NO,
        'AW_ANLAGEN_1' => self::CHECKED,
        'AW_ANLAGEN_2' => self::CHECKED,
        'AW_ANLAGEN_3' => self::CHECKED,
        'AW_ANLAGEN_4' => self::CHECKED,
        'AW_ANLAGEN_5' => self::CHECKED,
        'AW_ANLAGEN_6' => self::CHECKED,
        'AW_ANLAGEN_7' => self::CHECKED,
    ];

    /**
     * Field dependencies (single source for step cleanup, conditional required and onBeforeWrite cleanup),
     * mirrored by display-logic in the steps. Parents before children; several condition sets = OR.
     * Whole-step gates (controller in another step) are the onBeforeWrite safety net for skipped steps.
     *
     * @see FieldConditions
     */
    private static array $field_conditions = [
        // whole-step gate: Ziffer 3, 3.1 and 9 only for survivors (Ziffer 1.2)
        [
            [
                'SurvivorLastName',
                'SurvivorFirstName',
                'SurvivorNameSuffix',
                'SurvivorNamePrefix',
                'SurvivorTitle',
                'SurvivorBirthName',
                'SurvivorBirthDate',
                'SurvivorGender',
                'SurvivorNationality',
                'SurvivorMaritalStatus',
                'SurvivorStreet',
                'SurvivorAddressAddition',
                'SurvivorPostalCode',
                'SurvivorCity',
                'SurvivorCountry',
                'SurvivorPhone',
                'SurvivorFax',
                'OtherSurvivors',
                'OtherSurvivorWidow',
                'OtherSurvivorWidower',
                'OtherSurvivorPartnerFemale',
                'OtherSurvivorPartnerMale',
                'OtherSurvivorHalfOrphan',
                'OtherSurvivorFullOrphan',
                'OtherSurvivor1LastName',
                'OtherSurvivor1FirstName',
                'OtherSurvivor1NameSuffix',
                'OtherSurvivor1NamePrefix',
                'OtherSurvivor1Title',
                'OtherSurvivor1BirthName',
                'OtherSurvivor1BirthDate',
                'OtherSurvivor1Gender',
                'OtherSurvivor1Nationality',
                'OtherSurvivor1Street',
                'OtherSurvivor1AddressAddition',
                'OtherSurvivor1PostalCode',
                'OtherSurvivor1City',
                'OtherSurvivor1Country',
                'AddOtherSurvivor2',
                'OtherSurvivor2LastName',
                'OtherSurvivor2FirstName',
                'OtherSurvivor2NameSuffix',
                'OtherSurvivor2NamePrefix',
                'OtherSurvivor2Title',
                'OtherSurvivor2BirthName',
                'OtherSurvivor2BirthDate',
                'OtherSurvivor2Gender',
                'OtherSurvivor2Nationality',
                'OtherSurvivor2Street',
                'OtherSurvivor2AddressAddition',
                'OtherSurvivor2PostalCode',
                'OtherSurvivor2City',
                'OtherSurvivor2Country',
                'DeathDate',
                'CauseOfDeath',
                'DeathCausedByAccident',
                'SchoolFrom',
                'SchoolTo',
            ],
            ['ClaimType' => 'survivor'],
        ],
        // Ziffer 3.1
        [
            [
                'OtherSurvivorWidow',
                'OtherSurvivorWidower',
                'OtherSurvivorPartnerFemale',
                'OtherSurvivorPartnerMale',
                'OtherSurvivorHalfOrphan',
                'OtherSurvivorFullOrphan',
                'OtherSurvivor1LastName',
                'OtherSurvivor1FirstName',
                'OtherSurvivor1NameSuffix',
                'OtherSurvivor1NamePrefix',
                'OtherSurvivor1Title',
                'OtherSurvivor1BirthName',
                'OtherSurvivor1BirthDate',
                'OtherSurvivor1Gender',
                'OtherSurvivor1Nationality',
                'OtherSurvivor1Street',
                'OtherSurvivor1AddressAddition',
                'OtherSurvivor1PostalCode',
                'OtherSurvivor1City',
                'OtherSurvivor1Country',
                'AddOtherSurvivor2',
            ],
            ['OtherSurvivors' => 'yes'],
        ],
        // Ziffer 3.1.2
        [
            [
                'OtherSurvivor2LastName',
                'OtherSurvivor2FirstName',
                'OtherSurvivor2NameSuffix',
                'OtherSurvivor2NamePrefix',
                'OtherSurvivor2Title',
                'OtherSurvivor2BirthName',
                'OtherSurvivor2BirthDate',
                'OtherSurvivor2Gender',
                'OtherSurvivor2Nationality',
                'OtherSurvivor2Street',
                'OtherSurvivor2AddressAddition',
                'OtherSurvivor2PostalCode',
                'OtherSurvivor2City',
                'OtherSurvivor2Country',
            ],
            ['AddOtherSurvivor2' => '1'],
        ],
        // Ziffer 4
        [
            [
                'RepresentativeName',
                'RepresentativeCapacity',
                'RepresentativeStreet',
                'RepresentativeAddressAddition',
                'RepresentativePostalCode',
                'RepresentativeCity',
                'RepresentativeCountry',
                'RepresentativePhone',
                'RepresentativeFax',
            ],
            ['FiledByRepresentative' => 'yes'],
        ],
        // Ziffer 5.1
        [
            [
                'RecordComplete',
            ],
            ['RecordIssued' => 'yes'],
        ],
        // whole-step gate: 5.2 - 5.4 skipped when the record is complete ("weiter bei Ziffer 6")
        [
            [
                'MissingPeriods',
                'Period1From',
                'Period1To',
                'Period1Job',
                'Period1Employer',
                'Period1Insurer',
                'Period2From',
                'Period2To',
                'Period2Job',
                'Period2Employer',
                'Period2Insurer',
                'Period3From',
                'Period3To',
                'Period3Job',
                'Period3Employer',
                'Period3Insurer',
                'Period4From',
                'Period4To',
                'Period4Job',
                'Period4Employer',
                'Period4Insurer',
                'Period5From',
                'Period5To',
                'Period5Job',
                'Period5Employer',
                'Period5Insurer',
                'VoluntaryContributions',
                'VoluntaryFrom',
                'VoluntaryTo',
                'VoluntaryInsurer',
                'ChildRaising',
            ],
            ['RecordIssued' => 'no'],
            ['RecordComplete' => 'no'],
        ],
        // Ziffer 5.2 row 1
        [
            [
                'Period1From',
                'Period1To',
                'Period1Job',
                'Period1Employer',
                'Period1Insurer',
            ],
            ['MissingPeriods' => ['1', '2', '3', '4', '5']],
        ],
        // Ziffer 5.2 row 2
        [
            [
                'Period2From',
                'Period2To',
                'Period2Job',
                'Period2Employer',
                'Period2Insurer',
            ],
            ['MissingPeriods' => ['2', '3', '4', '5']],
        ],
        // Ziffer 5.2 row 3
        [
            [
                'Period3From',
                'Period3To',
                'Period3Job',
                'Period3Employer',
                'Period3Insurer',
            ],
            ['MissingPeriods' => ['3', '4', '5']],
        ],
        // Ziffer 5.2 row 4
        [
            [
                'Period4From',
                'Period4To',
                'Period4Job',
                'Period4Employer',
                'Period4Insurer',
            ],
            ['MissingPeriods' => ['4', '5']],
        ],
        // Ziffer 5.2 row 5
        [
            [
                'Period5From',
                'Period5To',
                'Period5Job',
                'Period5Employer',
                'Period5Insurer',
            ],
            ['MissingPeriods' => ['5']],
        ],
        // Ziffer 5.3
        [
            [
                'VoluntaryFrom',
                'VoluntaryTo',
                'VoluntaryInsurer',
            ],
            ['VoluntaryContributions' => 'yes'],
        ],
        // Ziffer 6.1
        [
            [
                'Foreign1From',
                'Foreign1To',
                'Foreign1Country',
                'Foreign1Insurer',
                'Foreign1Number',
                'AddForeign2',
            ],
            ['ForeignContributions' => 'yes'],
        ],
        // Ziffer 6.1 second entry
        [
            [
                'Foreign2From',
                'Foreign2To',
                'Foreign2Country',
                'Foreign2Insurer',
                'Foreign2Number',
            ],
            ['AddForeign2' => '1'],
        ],
        // Ziffer 6.2
        [
            [
                'Residence1From',
                'Residence1To',
                'Residence1Country',
                'AddResidence2',
            ],
            ['Residence' => 'yes'],
        ],
        // Ziffer 6.2 second entry
        [
            [
                'Residence2From',
                'Residence2To',
                'Residence2Country',
            ],
            ['AddResidence2' => '1'],
        ],
        // Ziffer 6.3
        [
            [
                'CurrentInsuredCountry',
                'CurrentInsuredInsurer',
                'CurrentInsuredNumber',
            ],
            ['CurrentlyInsuredAbroad' => 'yes'],
        ],
        // Ziffer 6.4
        [
            [
                'VoluntaryAbroadCountry',
                'VoluntaryAbroadInsurer',
                'VoluntaryAbroadNumber',
            ],
            ['VoluntaryAbroad' => 'yes'],
        ],
        // Ziffer 7
        [
            [
                'FamilyCourt',
                'CourtFileNumber',
            ],
            ['Divorce' => 'yes'],
        ],
        // Ziffer 8.1
        [
            [
                'BenefitType',
                'BenefitInsurer',
                'BenefitInsuranceNumber',
            ],
            ['GermanBenefits' => 'yes'],
        ],
        // Ziffer 8.2
        [
            [
                'ForeignPensionInsurer',
                'ForeignPensionNumber',
            ],
            ['ForeignPension' => 'yes'],
        ],
        // Ziffer 11.1
        [
            [
                'IbanGermany',
                'BankGermany',
            ],
            ['PaymentMethod' => 'germany'],
        ],
        // Ziffer 11.2
        [
            [
                'IbanEurope',
                'BicEurope',
                'BankEurope',
            ],
            ['PaymentMethod' => 'europe'],
        ],
        // Ziffer 11.3
        [
            [
                'BankAbroad',
                'AccountNumberAbroad',
                'BankIdAbroad',
            ],
            ['PaymentMethod' => 'abroad'],
        ],
        // Ziffer 11.4
        [
            [
                'AccountHolderName',
                'AccountHolderAddress',
            ],
            ['AccountHolderDiffers' => '1'],
        ],
        // Ziffer 13
        [
            [
                'InsuranceCardNumbers',
            ],
            ['EnclosureInsuranceCards' => '1'],
        ],
        // Ziffer 13
        [
            [
                'ContributionCertificateNumbers',
            ],
            ['EnclosureContributionCertificates' => '1'],
        ],
    ];

    /** mm from the top-left corner of the last page ("Unterschrift der antragstellenden Person"). */
    private static float $signature_default_x = 76.0;

    private static float $signature_default_y = 254.0;

    private static float $signature_width = 30.0;

    /**
     * TTF used by pdftk for field appearances (ž, ć, đ ... are dropped by pdftk's own appearance generation).
     * Relative to the module root or absolute; '' disables it. Liberation Sans: SIL OFL 1.1, see fonts/.
     */
    private static string $replacement_font = 'fonts/LiberationSans-Regular.ttf';

    /**
     * Safety net: values of inactive (hidden or skipped) fields are never stored, whatever the steps delivered.
     */
    protected function onBeforeWrite(): void
    {
        parent::onBeforeWrite();

        $rules = (array) $this->config()->get('field_conditions');
        $data = [];
        foreach (FieldConditions::referencedFields($rules) as $field) {
            $data[$field] = $this->getField($field);
        }

        $cleaned = FieldConditions::apply($data, $rules);
        foreach ($cleaned as $field => $value) {
            if ($value === null && $data[$field] !== null) {
                $this->setField($field, null);
            }
        }
    }

    // ---------------------------------------------------------------------------------------------
    // Mapping helpers (signature fixed by BaseSubmission::getArrayDataForPDF: method($field, $arg))
    // ---------------------------------------------------------------------------------------------

    /** Checkbox group: stored value -> PDF on-state of $pdfField (via $state_map). */
    public function StateValue(string $fieldName, string $pdfField): string
    {
        $map = (array) ($this->config()->get('state_map')[$pdfField] ?? []);
        $value = (string) ($this->getField($fieldName) ?? '');

        return (string) ($map[$value] ?? '');
    }

    /** Comb fields (Versicherungsnummer, Kennzeichen, BIC): uppercase, no whitespace, cut to the box count. */
    public function Compact(string $fieldName, string $length): string
    {
        $value = strtoupper((string) preg_replace('/\s+/', '', (string) ($this->getField($fieldName) ?? '')));

        return (int) $length > 0 ? substr($value, 0, (int) $length) : $value;
    }

    /** "Postleitzahl, Wohnort" is a single PDF field. */
    public function PostalCity(string $postalField, string $cityField): string
    {
        $postal = trim((string) ($this->getField($postalField) ?? ''));
        $city = trim((string) ($this->getField($cityField) ?? ''));

        return trim($postal . ' ' . $city);
    }

    /**
     * VERS_LASTADR_1, BANK_1, BANK_2, KONTO_ANSCHRIFT_1: multiline boxes whose rectangle overlaps the row above,
     * so a first line would be printed across the border. A leading line break moves the value into the visible part
     * (VERS_LASTADR_1: 3 lines, the 35 pt boxes: 1 line - see the max lengths in the steps).
     */
    public function LeadingBreak(string $fieldName, string $unused = ''): string
    {
        $value = trim((string) preg_replace('/\s+/', ' ', (string) ($this->getField($fieldName) ?? '')));

        return $value === '' ? '' : "\n" . $value;
    }

    /** Ziffer 6.2 country code -> German name. */
    public function CountryName(string $fieldName, string $unused = ''): string
    {
        $code = (string) ($this->getField($fieldName) ?? '');

        return self::RESIDENCE_COUNTRIES[$code] ?? '';
    }

    /** Ziffer 11.1: "DE" is pre-printed, the comb takes the 20 digits after it. */
    public function IbanDigits(string $fieldName, string $length): string
    {
        $iban = self::compactIban((string) ($this->getField($fieldName) ?? ''));
        if (str_starts_with($iban, 'DE')) {
            $iban = substr($iban, 2);
        }

        return substr($iban, 0, (int) $length);
    }

    /** Ziffer 11.2: full IBAN in the 31-box comb. */
    public function IbanCompact(string $fieldName, string $length): string
    {
        return substr(self::compactIban((string) ($this->getField($fieldName) ?? '')), 0, (int) $length);
    }

    /** "Ort, Datum" (Ziffer 13/14) - date of submission. */
    public function PlaceAndDate(string $fieldName, string $unused = ''): string
    {
        $place = trim((string) ($this->getField($fieldName) ?? ''));
        $timestamp = $this->Created ? strtotime((string) $this->Created) : time();

        return ltrim($place . ', ' . date('d.m.Y', $timestamp ?: time()), ', ');
    }

    public static function compactIban(string $iban): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $iban));
    }

    /** ISO 13616 check digits (mod 97 == 1). */
    public static function isValidIban(string $iban): bool
    {
        $iban = self::compactIban($iban);
        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }

        $digits = '';
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $char) {
            $digits .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }

        $remainder = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder . $chunk) % 97;
        }

        return $remainder === 1;
    }

    // ---------------------------------------------------------------------------------------------
    // PDF generation
    // ---------------------------------------------------------------------------------------------

    public function generateFilledPDF(): Pdf
    {
        $basePdfPath = getcwd() . '/assets/' . $this->FormSubmission()->getBasePDFLink('PDFFile');
        $filled = $this->fillPdf($basePdfPath);

        $signature = trim((string) $this->Signature);
        if ($signature === '') {
            return new Pdf($filled);
        }

        $tmpSignature = $this->writeSignatureImage($signature);

        try {
            $outputPath = $this->stampSignature($filled, $tmpSignature);
        } finally {
            @unlink($tmpSignature);
            @unlink($filled);
        }

        return new Pdf($outputPath);
    }

    /**
     * Fills + flattens into a temp file with the replacement font (BiH/HR/RS names: ž, ć, č, đ, š);
     * pdftk builds without "replacement_font" (pdftk < 3.0) fall back to ASCII-transliterated values.
     */
    private function fillPdf(string $basePdfPath): string
    {
        $target = sys_get_temp_dir() . '/v0901_filled_' . uniqid('', true) . '.pdf';
        $font = $this->replacementFontPath();

        $pdf = $this->newFilledPdf($basePdfPath, $font);
        if ($pdf->saveAs($target)) {
            return $target;
        }

        $error = $pdf->getError();
        if ($font !== null) {
            Injector::inst()->get(LoggerInterface::class)->warning(
                'V0901: pdftk fill with replacement_font failed, retrying with ASCII transliteration: ' . $error
            );
            $pdf = $this->newFilledPdf($basePdfPath, null);
            if ($pdf->saveAs($target)) {
                return $target;
            }
            $error = $pdf->getError();
        }

        throw new RuntimeException('pdftk error: ' . $error);
    }

    private function newFilledPdf(string $basePdfPath, ?string $font): Pdf
    {
        $data = $this->getArrayDataForPDF();
        if ($font === null) {
            // state names (Männlich, Bevollmächtigter ...) must stay untouched
            $stateFields = array_keys((array) $this->config()->get('state_map'));
            foreach ($data as $pdfField => $value) {
                if (is_string($value) && !in_array($pdfField, $stateFields, true)) {
                    $data[$pdfField] = $this->toAscii($value);
                }
            }
        }

        $pdf = new Pdf($basePdfPath);
        $pdf->fillForm($data)
            ->needAppearances();

        if ($font !== null) {
            $pdf->replacementFont($font);
        }

        return $pdf->flatten();
    }

    private function toAscii(string $value): string
    {
        $value = strtr($value, self::TRANSLITERATION);

        if (class_exists(\Normalizer::class)) {
            $value = (string) preg_replace('/\p{Mn}+/u', '', (string) \Normalizer::normalize($value, \Normalizer::FORM_D));
        }

        return (string) preg_replace('/[^\x20-\x7E\n]/', '', $value);
    }

    /** Config replacement_font: absolute path or relative to the module root; empty disables it. */
    private function replacementFontPath(): ?string
    {
        $font = trim((string) $this->config()->get('replacement_font'));
        if ($font === '') {
            return null;
        }

        $path = str_starts_with($font, '/') ? $font : dirname(__DIR__, 2) . '/' . $font;

        return is_file($path) ? $path : null;
    }

    /**
     * Places the signature on the last page ("Unterschrift der antragstellenden Person").
     * Position: PDFMultiFormPage.SignaturePositionX/Y (mm) if set, otherwise module config.
     */
    private function stampSignature(string $sourcePdf, string $signaturePng): string
    {
        $holder = $this->getMyHolderPage();
        $x = (float) ($holder?->SignaturePositionX ?: $this->config()->get('signature_default_x'));
        $y = (float) ($holder?->SignaturePositionY ?: $this->config()->get('signature_default_y'));
        $width = (float) $this->config()->get('signature_width');

        $fpdi = new Fpdi();
        $fpdi->SetAutoPageBreak(false);
        $pageCount = $fpdi->setSourceFile($sourcePdf);

        for ($i = 1; $i <= $pageCount; $i++) {
            $template = $fpdi->importPage($i);
            $size = $fpdi->getTemplateSize($template);

            $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $fpdi->useTemplate($template, 0, 0, $size['width'], $size['height']);

            if ($i === $pageCount) {
                $fpdi->Image($signaturePng, $x, $y, $width, 0, 'PNG');
            }
        }

        $outputPath = sys_get_temp_dir() . '/v0901_signed_' . uniqid('', true) . '.pdf';
        $fpdi->Output('F', $outputPath);

        return $outputPath;
    }

    /**
     * jSignature delivers a PNG data URI; base64 SVG is supported as fallback (needs Imagick).
     */
    private function writeSignatureImage(string $signature): string
    {
        $path = sys_get_temp_dir() . '/v0901_sig_' . uniqid('', true) . '.png';

        if (preg_match('#^data:image/png;base64,(.+)$#i', $signature, $matches)) {
            $png = base64_decode($matches[1], true);
            if ($png === false || file_put_contents($path, $png) === false) {
                throw new RuntimeException('Invalid PNG signature payload.');
            }

            return $path;
        }

        $svgBase64 = preg_match('#^data:image/svg\+xml(?:;charset=[^;]+)?;base64,(.+)$#i', $signature, $matches)
            ? $matches[1]
            : $signature;
        $svg = base64_decode($svgBase64, true);
        if ($svg === false) {
            throw new RuntimeException('Invalid signature payload.');
        }

        $imagick = new \Imagick();
        $imagick->readImageBlob($svg);
        $imagick->setBackgroundColor(new \ImagickPixel('white'));
        $imagick = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
        $imagick->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
        $imagick->setImageFormat('png');
        $imagick->writeImage($path);
        $imagick->clear();

        return $path;
    }
}
