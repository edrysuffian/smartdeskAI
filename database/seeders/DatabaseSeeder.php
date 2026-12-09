<?php

namespace Database\Seeders;

use App\Enums\AiStatus;
use App\Enums\SourceType;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketSentiment;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'agent@smartdesk.test'],
            [
                'name' => 'Support Agent',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $this->importSampleTickets();
    }

    protected function importSampleTickets(): void
    {
        $path = base_path('sample-tickets.csv');

        if (! is_readable($path)) {
            $this->command?->warn('sample-tickets.csv not found; skipping ticket import.');

            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            return;
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return;
        }

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);

            if ($data === false) {
                continue;
            }

            $email = $data['customer_email'] ?? null;
            $subject = $data['subject'] ?? null;

            if (! $email || ! $subject) {
                continue;
            }

            $exists = Ticket::query()
                ->where('customer_email', $email)
                ->where('subject', $subject)
                ->exists();

            if ($exists) {
                continue;
            }

            Ticket::query()->create([
                'reference' => Ticket::generateReference(),
                'customer_name' => $data['customer_name'],
                'customer_email' => $email,
                'subject' => $subject,
                'message' => $data['message'],
                'status' => TicketStatus::New,
                'category' => TicketCategory::tryFrom($data['category'] ?? '')?->value,
                'priority' => TicketPriority::tryFrom($data['priority'] ?? '')?->value,
                'sentiment' => TicketSentiment::tryFrom($data['sentiment'] ?? '')?->value,
                'summary' => mb_substr('Imported sample: '.$subject, 0, 200),
                'language' => $data['language'] ?? 'en',
                'category_source' => isset($data['category']) ? SourceType::Ai : null,
                'priority_source' => isset($data['priority']) ? SourceType::Ai : null,
                'ai_status' => AiStatus::Done,
            ]);
        }

        fclose($handle);
    }
}
