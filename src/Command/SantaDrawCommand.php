<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\ExchangeDraw;
use Cake\Console\BaseCommand;
use Cake\Console\CommandFactoryInterface;
use Cake\Console\ConsoleOptionParser;

/**
 * Runs the Secret Santa draw from the command line: `bin/cake santa draw`.
 */
class SantaDrawCommand extends BaseCommand
{
    /**
     * @param \App\Service\ExchangeDraw $draw The same service the controller action uses.
     * @param \Cake\Console\CommandFactoryInterface|null $factory Passed on to the base command.
     */
    public function __construct(private ExchangeDraw $draw, ?CommandFactoryInterface $factory = null)
    {
        parent::__construct($factory);
    }

    /**
     * @inheritDoc
     */
    public static function defaultName(): string
    {
        return 'santa draw';
    }

    /**
     * @inheritDoc
     */
    public static function getDescription(): string
    {
        return 'Match every elf with another one and notify them.';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser The parser to define options on.
     * @return \Cake\Console\ConsoleOptionParser
     */
    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->addOption('names', [
            'boolean' => true,
            'help' => 'Also print who gives to whom. Not much of a secret then.',
        ]);
    }

    /**
     * @return int The exit code.
     */
    public function execute(): int
    {
        $assignments = $this->draw->run();

        foreach ($assignments as $assignment) {
            $this->io->out($this->args->getOption('names')
                ? sprintf('%s gives to %s', $assignment->giver->name, $assignment->receiver->name)
                : sprintf('%s has a match', $assignment->giver->name));
        }
        $this->io->success(sprintf('%d elves notified.', count($assignments)));

        return static::CODE_SUCCESS;
    }
}
