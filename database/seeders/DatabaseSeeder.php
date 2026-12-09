<?php

namespace Database\Seeders;

use App\Enums\AiStatus;
use App\Enums\SourceType;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Ai\FakeTicketAiService;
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

        $fakeAi = app(FakeTicketAiService::class);

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);

            if ($data === false) {
                continue;
            }

            // Official CSV columns: name, email, subject, message, status
            $email = $data['email'] ?? $data['customer_email'] ?? null;
            $name = $data['name'] ?? $data['customer_name'] ?? null;
            $subject = $data['subject'] ?? null;
            $message = $data['message'] ?? null;

            if (! $email || ! $name || ! $subject || ! $message) {
                continue;
            }

            $exists = Ticket::query()
                ->where('customer_email', $email)
                ->where('subject', $subject)
                ->exists();

            if ($exists) {
                continue;
            }

            $status = TicketStatus::tryFrom(strtolower((string) ($data['status'] ?? 'new')))
                ?? TicketStatus::New;

            $ticket = Ticket::query()->create([
                'reference' => Ticket::generateReference(),
                'customer_name' => $name,
                'customer_email' => $email,
                'subject' => $subject,
                'message' => $message,
                'status' => $status,
                'ai_status' => AiStatus::Pending,
            ]);

            // Pre-classify with the fake driver so migrate --seed gives a usable dashboard
            // without requiring queue:work first. Live tickets still go through the queue job.
            try {
                $classification = $fakeAi->classify($ticket);

                $ticket->forceFill([
                    'category' => $classification->category,
                    'priority' => $classification->priority,
                    'sentiment' => $classification->sentiment,
                    'summary' => $classification->summary,
                    'language' => $classification->language,
                    'category_source' => SourceType::Ai,
                    'priority_source' => SourceType::Ai,
                    'ai_status' => AiStatus::Done,
                ])->save();
            } catch (\Throwable) {
                $ticket->forceFill(['ai_status' => AiStatus::Failed])->save();
            }
        }

        fclose($handle);
    }
}
