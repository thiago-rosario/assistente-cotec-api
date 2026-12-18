<?php

declare(strict_types=1);

namespace App\Core\Infra\Message;

class WhatsappCoreDefaultReplies
{
    private const string GreetingMessage = "Olá! 👋\n\n"
        ."Sou o *Assistente COTEC*, assistente virtual da COTEC\n\n"
        ."🏗️ Para consultar o extrato consolidado de obras, envie o nome do município.\n\n"
        ."📍 Exemplos:\n- Salvador\n- Feira de Santana\n- Vitória da Conquista\n\n"
        .'Como posso ajudar?';

    private const string QueryCompletedMessage = '✅ Consulta concluída.';

    public function greeting(): string
    {
        return self::GreetingMessage;
    }

    public function queryCompleted(): string
    {
        return self::QueryCompletedMessage;
    }
}
