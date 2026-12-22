<?php

// Classes do legado (ieducar/) usadas por arquivo de app/ e src/.
// Gerado por composer test:arch:baseline. Só pode diminuir: não acrescente
// entradas à mão.

return [
    'app/Exceptions/Handler.php' => [
        'App_Model_Exception',
    ],
    'app/Http/Controllers/EducacensoController.php' => [
        'ComponenteCurricular_Model_CodigoEducacenso',
    ],
    'app/Http/Controllers/FaltasComponenteController.php' => [
        'Avaliacao_Model_FaltaComponente',
        'CoreExt_Exception_InvalidArgumentException',
        'CoreExt_Service_Exception',
        'RegraAvaliacao_Model_TipoPresenca',
    ],
    'app/Http/Controllers/FaltasGeralController.php' => [
        'Avaliacao_Model_FaltaGeral',
        'CoreExt_Exception_InvalidArgumentException',
        'CoreExt_Service_Exception',
        'RegraAvaliacao_Model_TipoPresenca',
    ],
    'app/Http/Controllers/LegacyController.php' => [
        'CoreExt_Exception_FileNotFoundException',
        'Portabilis_View_Helper_Application',
        'clsBase',
    ],
    'app/Http/Controllers/NotasController.php' => [
        'Avaliacao_Model_NotaComponente',
        'CoreExt_Exception_InvalidArgumentException',
        'CoreExt_Service_Exception',
    ],
    'app/Http/Controllers/PareceresAnualGeralController.php' => [
        'Avaliacao_Model_ParecerDescritivoGeral',
        'CoreExt_Service_Exception',
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Http/Controllers/PareceresAnualPorComponenteController.php' => [
        'Avaliacao_Model_ParecerDescritivoComponente',
        'CoreExt_Service_Exception',
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Http/Controllers/PareceresPorEtapaComponenteController.php' => [
        'Avaliacao_Model_ParecerDescritivoComponente',
        'CoreExt_Exception_InvalidArgumentException',
        'CoreExt_Service_Exception',
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Http/Controllers/PareceresPorEtapaGeralController.php' => [
        'Avaliacao_Model_ParecerDescritivoGeral',
        'CoreExt_Exception_InvalidArgumentException',
        'CoreExt_Service_Exception',
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Http/Controllers/SchoolClassController.php' => [
        'ComponenteCurricular_Model_TurmaDataMapper',
    ],
    'app/Http/Controllers/UpdateSchoolClassReportCardController.php' => [
        'CoreExt_Exception',
    ],
    'app/Http/Requests/UpdateRegistrationStatusRequest.php' => [
        'App_Model_MatriculaSituacao',
    ],
    'app/Jobs/EnrollmentsPromotionJob.php' => [
        'PromocaoApiController',
    ],
    'app/Listeners/AuthenticatedUser.php' => [
        'Portabilis_Date_Utils',
    ],
    'app/Models/Builders/SituationBuilder.php' => [
        'App_Model_MatriculaSituacao',
    ],
    'app/Models/Educacenso/Registro20.php' => [
        'App_Model_LocalFuncionamentoDiferenciado',
        'App_Model_TipoMediacaoDidaticoPedagogico',
    ],
    'app/Models/Educacenso/Registro60.php' => [
        'App_Model_LocalFuncionamentoDiferenciado',
    ],
    'app/Models/LegacyRegistration.php' => [
        'App_Model_MatriculaSituacao',
    ],
    'app/Models/LegacySchoolClass.php' => [
        'App_Model_MatriculaSituacao',
    ],
    'app/Models/LegacySchoolHistoryDiscipline.php' => [
        'ComponenteCurricular_Model_TipoBase',
    ],
    'app/Models/LegacyStudentAbsence.php' => [
        'RegraAvaliacao_Model_TipoPresenca',
    ],
    'app/Models/LegacyStudentDescriptiveOpinion.php' => [
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Queries/SebExport/ExportQuery.php' => [
        'App_Model_MatriculaSituacao',
    ],
    'app/Rules/CheckMandatoryCensoFields.php' => [
        'App_Model_LocalFuncionamentoDiferenciado',
        'App_Model_TipoMediacaoDidaticoPedagogico',
    ],
    'app/Rules/CityRestrictOperationRule.php' => [
        'App_Model_NivelTipoUsuario',
    ],
    'app/Rules/CountryRestrictOperationRule.php' => [
        'App_Model_NivelTipoUsuario',
    ],
    'app/Rules/DistrictRestrictOperationRule.php' => [
        'App_Model_NivelTipoUsuario',
    ],
    'app/Rules/IncompatibleDescriptiveOpinion.php' => [
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Rules/IncompatibleRetakeType.php' => [
        'RegraAvaliacao_Model_TipoRecuperacaoParalela',
    ],
    'app/Rules/StateRestrictOperationRule.php' => [
        'App_Model_NivelTipoUsuario',
    ],
    'app/Services/CopyAbsenceService.php' => [
        'RegraAvaliacao_Model_TipoPresenca',
    ],
    'app/Services/CopyDescriptiveOpinionService.php' => [
        'RegraAvaliacao_Model_TipoParecerDescritivo',
    ],
    'app/Services/CopyScoreService.php' => [
        'RegraAvaliacao_Model_Nota_TipoValor',
    ],
    'app/Services/CyclicRegimeService.php' => [
        'App_Model_MatriculaSituacao',
    ],
    'app/Services/DiarioControllerService.php' => [
        'App_Model_IedFinder',
        'App_Model_MatriculaSituacao',
        'Avaliacao_Service_Boletim',
        'CoreExt_Entity',
        'CoreExt_Exception',
        'RegraAvaliacao_Model_TipoRecuperacaoParalela',
    ],
    'app/Services/EnrollmentService.php' => [
        'SequencialEnturmacao',
    ],
    'app/Services/Exemption/ExemptionService.php' => [
        'App_Model_IedFinder',
        'Avaliacao_Model_FaltaAlunoDataMapper',
        'Avaliacao_Model_FaltaComponenteDataMapper',
        'Avaliacao_Model_NotaAlunoDataMapper',
        'Avaliacao_Model_NotaComponenteDataMapper',
    ],
    'app/Services/FinalStatusImportService.php' => [
        'Avaliacao_Model_NotaComponenteMediaDataMapper',
    ],
    'app/Services/GlobalAverageService.php' => [
        'App_Model_IedFinder',
        'RegraAvaliacao_Model_Regra',
    ],
    'app/Services/GradeService.php' => [
        'RegraAvaliacao_Model_RegraDataMapper',
    ],
    'app/Services/PromotionService.php' => [
        'CoreExt_Controller_Request',
        'CoreExt_Exception',
        'PromocaoApiController',
    ],
    'app/Services/RegistrationService.php' => [
        'App_Model_MatriculaSituacao',
        'Avaliacao_Model_NotaComponenteMediaDataMapper',
    ],
    'app/Services/SchoolHistoryService.php' => [
        'App_Model_IedFinder',
    ],
    'src/Modules/Educacenso/Analysis/Register30CommonDataAnalysis.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Analysis/Register30StudentDataAnalysis.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Data/Registro00.php' => [
        'Portabilis_Date_Utils',
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Data/Registro10.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Data/Registro20.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Data/Registro30.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Data/Registro50.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Data/Registro60.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/ExportRule/RecebeEscolarizacaoOutroEspaco.php' => [
        'App_Model_LocalFuncionamentoDiferenciado',
    ],
    'src/Modules/Educacenso/ExportRule/RegrasGeraisRegistro30.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Modules/Educacenso/Formatters.php' => [
        'Portabilis_String_Utils',
    ],
    'src/Modules/Educacenso/Model/EtapaEnsino.php' => [
        'App_Model_TipoMediacaoDidaticoPedagogico',
    ],
    'src/Modules/Educacenso/Model/FaixaEtariaEducacenso.php' => [
        'App_Model_LocalFuncionamentoDiferenciado',
    ],
    'src/Modules/Educacenso/Validator/DifferentiatedLocationValidator.php' => [
        'App_Model_ZonaLocalizacao',
    ],
    'src/Reports/JsonDataSource.php' => [
        'Portabilis_Utils_Database',
    ],
    'src/Support/View/SelectOptions.php' => [
        'App_Model_TipoMediacaoDidaticoPedagogico',
    ],
];
