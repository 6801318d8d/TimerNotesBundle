<?php

namespace KimaiPlugin\TimerNotesBundle\EventSubscriber;

use App\Configuration\SystemConfiguration;
use App\Event\TimesheetStopPreEvent;
use App\Repository\TimesheetRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * When starting a new entry stops the running one (Kimai's default of one running entry per user), the running one
 * ends when the new one begins, not when the new one was saved. Kimai stops it at "now", so an entry started from a
 * form opened a minute earlier, or with an earlier begin, would overlap the previous one.
 *
 * Only with one running entry allowed (timesheet.active_entries.hard_limit = 1): then another running entry of the
 * same user exists during a stop only while Kimai is starting a new one. With more running entries allowed, stopping
 * one of several parallel timers is left alone.
 */
final class SwitchSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly SystemConfiguration $configuration,
        private readonly TimesheetRepository $repository,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [TimesheetStopPreEvent::class => 'onStop'];
    }

    public function onStop(TimesheetStopPreEvent $event): void
    {
        if ($this->configuration->getTimesheetActiveEntriesHardLimit() !== 1) {
            return;
        }
        $stopped = $event->getTimesheet();
        $begin = $stopped->getBegin();
        $end = $stopped->getEnd();
        if ($begin === null || $end === null || $stopped->getUser() === null) {
            return;
        }
        $next = null;
        foreach ($this->repository->getActiveEntries($stopped->getUser()) as $entry) {
            $start = $entry->getBegin();
            if ($entry->getId() === $stopped->getId() || $start === null) {
                continue;
            }
            if ($start > $begin && $start < $end && ($next === null || $start < $next)) {
                $next = $start;
            }
        }
        if ($next !== null) {
            $stopped->setEnd((clone $next)->setTimezone($end->getTimezone()));
        }
    }
}
