<?php

namespace App\Services\Ai;

use App\Contracts\TicketAiService;
use App\DTO\TicketClassification;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Models\Ticket;

class FakeTicketAiService implements TicketAiService
{
    public function classify(Ticket $ticket): TicketClassification
    {
        $text = strtolower($ticket->subject.' '.$ticket->message);

        $category = match (true) {
            str_contains($text, 'bill') || str_contains($text, 'invoice') || str_contains($text, 'refund') || str_contains($text, 'payment') => TicketCategory::Billing,
            str_contains($text, 'login') || str_contains($text, 'password') || str_contains($text, 'account') => TicketCategory::Account,
            str_contains($text, 'feature') || str_contains($text, 'request') || str_contains($text, 'suggest') => TicketCategory::FeatureRequest,
            str_contains($text, 'error') || str_contains($text, 'bug') || str_contains($text, 'crash') || str_contains($text, 'not working') => TicketCategory::Technical,
            default => TicketCategory::Other,
        };

        $priority = match (true) {
            str_contains($text, 'urgent') || str_contains($text, 'asap') || str_contains($text, 'immediately') => TicketPriority::Urgent,
            str_contains($text, 'important') || str_contains($text, 'critical') || str_contains($text, 'cannot') => TicketPriority::High,
            str_contains($text, 'when possible') || str_contains($text, 'low priority') => TicketPriority::Low,
            default => TicketPriority::Medium,
        };

        $sentiment = match (true) {
            str_contains($text, 'thank') || str_contains($text, 'great') || str_contains($text, 'love') => TicketSentiment::Positive,
            str_contains($text, 'angry') || str_contains($text, 'frustrated') || str_contains($text, 'terrible') || str_contains($text, 'worst') => TicketSentiment::Negative,
            default => TicketSentiment::Neutral,
        };

        $language = match (true) {
            preg_match('/[\x{4e00}-\x{9fff}]/u', $ticket->message) === 1 => 'zh',
            preg_match('/\b(saya|tolong|tidak|akaun)\b/iu', $ticket->message) === 1 => 'ms',
            default => 'en',
        };

        $summary = mb_substr('Customer reports: '.$ticket->subject, 0, 200);

        return new TicketClassification(
            category: $category,
            priority: $priority,
            sentiment: $sentiment,
            summary: $summary,
            language: $language,
        );
    }

    public function draftReply(Ticket $ticket): string
    {
        $name = $ticket->customer_name;
        $language = $ticket->language ?? 'en';

        return match ($language) {
            'ms' => "Hai {$name},\n\nTerima kasih kerana menghubungi SmartDesk. Kami telah menerima tiket anda mengenai \"{$ticket->subject}\" dan sedang menyiasatnya. Kami akan mengemas kini anda tidak lama lagi.\n\nSalam hormat,\nPasukan Sokongan SmartDesk",
            'zh' => "您好 {$name}，\n\n感谢联系 SmartDesk。我们已收到您关于「{$ticket->subject}」的工单，正在跟进处理，稍后会向您更新进展。\n\n此致\nSmartDesk 支持团队",
            default => "Hello {$name},\n\nThank you for contacting SmartDesk. We have received your ticket about \"{$ticket->subject}\" and are looking into it. We will update you shortly.\n\nKind regards,\nSmartDesk Support",
        };
    }
}
