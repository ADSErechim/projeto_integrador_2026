<?php

namespace App\Console\Commands;

use App\Mail\DynamicTemplateMail;
use App\Models\EmailQueue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use InvalidArgumentException;
use Symfony\Component\Console\Command\Command as CommandAlias;
use Throwable;

#[Signature('emails:process {--limit=50 : Quantidade máxima de e-mails a processar}')]
#[Description('Consome registros pendentes da tabela de e-mails e realiza os disparos')]
class ProcessEmailQueueCommand extends Command
{
    /**
     * @return int
     * @throws Throwable
     */
    public function handle(): int
    {
        $limit = (int) $this->option('limit');

        // Busca registros pendentes com lock para evitar concorrência em múltiplas instâncias
        $emails = DB::transaction(function () use ($limit) {
            $records = EmailQueue::where('status', 'pending')
                ->where('attempts', '<', 3)
                ->orderBy('id', 'asc')
                ->limit($limit)
                ->lockForUpdate()
                ->get();

            if ($records->isNotEmpty()) {
                EmailQueue::whereIn('id', $records->pluck('id'))
                    ->update(['status' => 'processing']);
            }

            return $records;
        });

        if ($emails->isEmpty()) {
            $this->info('Nenhum e-mail pendente para envio.');
            return Command::SUCCESS;
        }

        $this->info("Processando {$emails->count()} e-mail(s)...");

        foreach ($emails as $email) {
            try {
                // Valida se o template Blade existe antes de disparar
                if (!View::exists("emails.{$email->template}")) {
                    throw new InvalidArgumentException("Template 'emails.{$email->template}' não encontrado.");
                }

                Mail::to($email->recipient)->send(
                    new DynamicTemplateMail(
                        subjectText: $email->subject,
                        templateName: $email->template,
                        payloadData: $email->payload ?? []
                    )
                );

                $email->update([
                    'status' => 'sent',
                    'attempts' => $email->attempts + 1,
                ]);

                $this->line("<info>✔</info> E-mail ID #{$email->id} enviado para {$email->recipient}");
            } catch (Throwable $e) {
                $email->update([
                    'status' => ($email->attempts + 1 >= 3) ? 'failed' : 'pending',
                    'attempts' => $email->attempts + 1,
                    'error_message' => $e->getMessage(),
                ]);

                $this->error("✖ Falha no e-mail ID #{$email->id}: {$e->getMessage()}");
            }
        }

        $this->info('Lote finalizado com sucesso.');
        return CommandAlias::SUCCESS;
    }
}
