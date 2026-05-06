<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Mailer\Mailer;

class SendTestEmailCommand extends Command
{
    public static function defaultName(): string
    {
        return 'send_test_email';
    }

    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser->addArgument('to', [
            'help' => 'Recipient email address for the test message.',
            'required' => true,
        ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $to = (string)$args->getArgument('to');

        try {
            $mailer = new Mailer('default');
            $mailer
                ->setTo($to)
                ->setSubject('Hear and See test email')
                ->deliver("This is a test email from Hear and See.\n\nIf you received this, the CakePHP email transport is working.");

            $io->success('Test email sent to ' . $to);
            return static::CODE_SUCCESS;
        } catch (\Throwable $e) {
            $io->err('Test email failed: ' . $e->getMessage());
            return static::CODE_ERROR;
        }
    }
}
