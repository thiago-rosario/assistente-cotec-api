<?php

declare(strict_types=1);

namespace App\BuildPanel\Presentation\Whatsapp;

class WhatsappDefaultReplies
{
    private const string NoRecordsMessage = 'Não encontrei registros para essa consulta. Tente informar o nome do município.';

    private const string WelcomeMessage = "Olá! Bem-vindo ao módulo do *Painel de Obras da CEIRF/SSP*. 👋\n\n"
        ."Aqui você pode consultar o extrato de obras por município, com dados como situação do pleito, da licitação e do contrato, valor estimado e status das obras.\n\n"
        .'Para iniciar a consulta, envie o nome do município.';

    private const string UnknownIntentMessage = 'Não consegui identificar exatamente qual consulta você deseja fazer. Envie o nome do município.';

    private const string UnsupportedMessageContentMessage = 'Recebi sua mensagem, mas não consegui ler conteúdo em texto. Envie a consulta em texto com o nome do município.';

    private const string RateLimitedMessage = 'Recebi sua mensagem, mas o serviço de interpretação está temporariamente no limite. Tente novamente em alguns instantes.';

    private const string DataSourceUnavailableMessage = 'Entendi sua consulta, mas não consegui acessar a fonte de dados agora. Tente novamente em alguns instantes.';

    private const string ErrorMessage = 'Não consegui processar sua solicitação agora. Tente novamente informando o nome do município.';

    private const string ConversationClosedMessage = "✅ Consulta encerrada.\n\n"
        ."🙏 Agradecemos por utilizar o Assistente da COTEC!\n"
        .'Quando precisar, envie uma nova mensagem para iniciar uma nova consulta.';

    public function noRecords(): string
    {
        return self::NoRecordsMessage;
    }

    public function greeting(): string
    {
        return self::WelcomeMessage;
    }

    public function unknownIntent(): string
    {
        return self::UnknownIntentMessage;
    }

    public function unsupportedMessageContent(): string
    {
        return self::UnsupportedMessageContentMessage;
    }

    public function rateLimited(): string
    {
        return self::RateLimitedMessage;
    }

    public function dataSourceUnavailable(): string
    {
        return self::DataSourceUnavailableMessage;
    }

    public function error(): string
    {
        return self::ErrorMessage;
    }

    public function conversationClosed(): string
    {
        return self::ConversationClosedMessage;
    }
}
