<?php

declare(strict_types=1);

namespace Music\School\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use Music\School\Query\PeopleQueryInterface;
use Music\School\Service\Auth\Home;
use Music\School\Service\Dates;
use Music\School\Types;
use Qiq\Helper\Html\HtmlHelpers;

use function array_map;

/**
 * Qiq's HTML helpers plus what every template shares: the CSRF field, the menu and the words of the stored values.
 *
 * @psalm-import-type HomeLink from Types
 */
final class MusicHelpers extends HtmlHelpers
{
    private const array WORDS = [
        'lessonKind' => ['regular' => '通常', 'makeup' => '振替', 'trial' => '体験'],
        'lessonStatus' => ['scheduled' => '予定どおり', 'absentReported' => '休みの連絡あり', 'teacherLeave' => '講師の都合で休み'],
        'attendance' => ['present' => '出席', 'absent' => '欠席'],
        'paymentState' => ['paid' => '入金済み', 'unpaid' => '未入金'],
        'weekday' => ['mon' => '月曜', 'tue' => '火曜', 'wed' => '水曜', 'thu' => '木曜', 'fri' => '金曜', 'sat' => '土曜'],
    ];

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
        private readonly Home $home,
        private readonly PeopleQueryInterface $people,
        private readonly Dates $dates,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function signedIn(): bool
    {
        return $this->home->signedIn();
    }

    /** @return list<HomeLink> */
    public function menu(): array
    {
        return $this->home->menu();
    }

    /** @return HomeLink */
    public function firstScreen(): array
    {
        return $this->home->first();
    }

    /** The screen word of a stored value of `$descriptor` (`lessonKind`, `lessonStatus`, ...). */
    public function word(string $descriptor, string $value): string
    {
        return self::WORDS[$descriptor][$value] ?? $value;
    }

    /** @return list<array{teacherId: string, teacherName: string}> The teachers an office form can choose from */
    public function teachers(): array
    {
        return array_map(
            static fn (array $teacher): array => ['teacherId' => (string) $teacher['teacherId'], 'teacherName' => (string) $teacher['teacherName']],
            $this->people->teachers(),
        );
    }

    /** Today in the classroom's time, `YYYY-MM-DD`. */
    public function today(): string
    {
        return $this->dates->today();
    }

    public function started(string $lessonDate, string $startTime): bool
    {
        return $this->dates->started($lessonDate, $startTime);
    }
}
