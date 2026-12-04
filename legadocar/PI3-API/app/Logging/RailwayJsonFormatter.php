<?php

namespace App\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

class RailwayJsonFormatter extends JsonFormatter
{
    public function format(LogRecord $record): string
    {
        $normalized = $this->normalizeRecord($record);
        $normalized['level'] = match ($record->level->name) {
            'WARNING' => 'warn',
            'CRITICAL', 'ALERT', 'EMERGENCY' => 'error',
            default => strtolower($record->level->name),
        };

        return $this->toJson($normalized, true) . ($this->appendNewline ? "\n" : '');
    }
}
