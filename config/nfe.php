<?php

return [

    /*
    |--------------------------------------------------------------------------
    | NF-e de entrada (distribuição de DF-e)
    |--------------------------------------------------------------------------
    |
    | O hub consulta na SEFAZ as NF-e emitidas contra o CNPJ do certificado digital.
    | A distribuição de DF-e só tem documentos reais em produção (1); homologação (2) é
    | útil apenas para testar a comunicação.
    |
    */

    'ambiente' => (int) env('NFE_AMBIENTE', 1),

    // Espera após "nenhum documento" ou "consumo indevido" (a SEFAZ bloqueia consultas seguidas).
    'intervalo_minutos' => (int) env('NFE_INTERVALO_MINUTOS', 60),

    // Quantas páginas (até 50 documentos cada) ler por execução, para não estourar o tempo do cron.
    'max_paginas_por_execucao' => 10,

    // Registrar automaticamente a Ciência da Operação nos resumos, para liberar o XML completo.
    'ciencia_automatica' => (bool) env('NFE_CIENCIA_AUTOMATICA', true),

];
