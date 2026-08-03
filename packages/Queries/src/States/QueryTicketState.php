<?php

namespace Packages\Queries\States;

use Packages\Queries\States\Transitions\CloseQueryTicket;
use Packages\Queries\States\Transitions\MarkQueryTicketInProgress;
use Packages\Queries\States\Transitions\ReopenQueryTicket;
use Packages\Queries\States\Transitions\WaitOnQueryTicket;
use Spatie\ModelStates\State;
use Spatie\ModelStates\StateConfig;

abstract class QueryTicketState extends State
{
    abstract public function label(): string;

    public static function config(): StateConfig
    {
        return parent::config()
            ->default(Open::class)
            ->allowTransition(Open::class, InProgress::class, MarkQueryTicketInProgress::class)
            ->allowTransition(Open::class, Waiting::class, WaitOnQueryTicket::class)
            ->allowTransition(Open::class, Closed::class, CloseQueryTicket::class)
            ->allowTransition(InProgress::class, Waiting::class, WaitOnQueryTicket::class)
            ->allowTransition(InProgress::class, Closed::class, CloseQueryTicket::class)
            ->allowTransition(Waiting::class, InProgress::class, MarkQueryTicketInProgress::class)
            ->allowTransition(Waiting::class, Closed::class, CloseQueryTicket::class)
            ->allowTransition(Closed::class, Open::class, ReopenQueryTicket::class);
    }
}
