<?php

declare(strict_types=1);

/**
 * Observes var/fake/*.json (and var/fake/empty/*.json) and writes one response schema per ALPS state to var/json_schema/.
 * Required keys are the keys every observed object has. Type, enum, format and length bounds are declared per
 * descriptor id in FIELDS; titles come from alps.json.
 */

$root = dirname(__DIR__);
$out = $root . '/var/json_schema';
@mkdir($out, 0755, true);

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const TIME = '^([01][0-9]|2[0-3]):[0-5][0-9]$';
const MONTH = '^[0-9]{4}-(0[1-9]|1[0-2])$';
const NAME = ['type' => 'string', 'minLength' => 1, 'maxLength' => 20];
const BODY = ['type' => 'string', 'minLength' => 1, 'maxLength' => 500];
const DATE = ['type' => 'string', 'format' => 'date'];
const FLAG = ['type' => 'boolean'];

/** @return array<string, array<string, mixed>> */
function fields(): array
{
    $count = ['type' => 'integer', 'minimum' => 0];
    $page = ['type' => 'integer', 'minimum' => 1];

    return [
        'studentId' => ['type' => 'string', 'pattern' => '^st-[0-9A-Z]{2,}$'],
        'teacherId' => ['type' => 'string', 'pattern' => '^tc-[0-9A-Z]{2,}$'],
        'slotId' => ['type' => 'string', 'pattern' => '^sl-[0-9A-Z]{2,}$'],
        'recitalId' => ['type' => 'string', 'pattern' => '^rc-[0-9A-Z]{2,}$'],
        'trialRequestId' => ['type' => 'string', 'pattern' => '^tr-[0-9A-Z]{2,}$'],
        'lessonId' => ['type' => 'string', 'pattern' => '^(s-st-[0-9A-Z]{2,}-[0-9]{4}-[0-9]{2}-[0-9]{2}|m-sl-[0-9A-Z]{2,}|t-tr-[0-9A-Z]{2,})$'],
        'studentName' => NAME,
        'teacherName' => NAME,
        'guardianName' => NAME,
        'applicantName' => NAME,
        'recitalName' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
        'guardianPhone' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 20, 'pattern' => '^[0-9-]+$'],
        'applicantPhone' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 20, 'pattern' => '^[0-9-]+$'],
        'applicantNote' => ['type' => 'string', 'maxLength' => 100],
        'notebookBody' => BODY,
        'replyBody' => BODY,
        'message' => ['type' => 'string', 'minLength' => 1],
        'lessonDate' => DATE,
        'leaveDate' => DATE,
        'makeupUntil' => DATE,
        'enrolledOn' => DATE,
        'withdrawnOn' => DATE,
        'paidDate' => DATE,
        'week' => DATE,
        'month' => ['type' => 'string', 'pattern' => MONTH],
        'paymentMonth' => ['type' => 'string', 'pattern' => MONTH],
        'startTime' => ['type' => 'string', 'pattern' => TIME],
        'endTime' => ['type' => 'string', 'pattern' => TIME],
        'recitalAt' => ['type' => 'string', 'pattern' => '^[0-9]{4}-[0-9]{2}-[0-9]{2}T([01][0-9]|2[0-3]):[0-5][0-9]$'],
        'weekday' => ['type' => 'string', 'enum' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat']],
        'lessonKind' => ['type' => 'string', 'enum' => ['regular', 'makeup', 'trial']],
        'lessonStatus' => ['type' => 'string', 'enum' => ['scheduled', 'absentReported', 'teacherLeave']],
        'attendance' => ['type' => 'string', 'enum' => ['present', 'absent']],
        'paymentState' => ['type' => 'string', 'enum' => ['paid', 'unpaid']],
        'amount' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100000],
        'capacity' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 30],
        'performanceOrder' => ['type' => 'integer', 'minimum' => 1],
        'entryCount' => $count,
        'page' => $page,
        'lastPage' => $page,
        'booked' => FLAG,
        'applied' => FLAG,
        'assigned' => FLAG,
        'notebookWritten' => FLAG,
    ];
}

/** @param list<mixed> $instances decoded values observed at one position */
function observe(array $instances, string $key, array $fields, array $titles, bool $root = false): array
{
    $isArray = static fn ($v): bool => is_array($v);
    if ($root || $isArray($instances[0])) {
        $lists = $root ? [] : array_filter($instances, static fn ($v): bool => is_array($v) && array_is_list($v));
        if ($lists !== []) {
            $items = array_merge(...array_values($lists));

            return $items === [] ? ['type' => 'array'] : ['type' => 'array', 'items' => observe($items, $key . '[]', $fields, $titles)];
        }

        $objects = array_values(array_filter($instances, static fn ($v): bool => is_array($v)));
        $keys = [];
        foreach ($objects as $o) {
            foreach (array_keys($o) as $k) {
                $keys[$k] = true;
            }
        }

        $properties = [];
        $required = [];
        foreach (array_keys($keys) as $k) {
            $values = [];
            foreach ($objects as $o) {
                if (array_key_exists($k, $o)) {
                    $values[] = $o[$k];
                }
            }

            $properties[$k] = observe($values, (string) $k, $fields, $titles);
            if (count($values) === count($objects)) {
                $required[] = $k;
            }
        }

        $schema = ['type' => 'object'];
        if ($required !== []) {
            $schema['required'] = $required;
        }

        if ($properties !== []) {
            $schema['properties'] = $properties;
        }

        return $schema;
    }

    $base = $fields[$key] ?? null;
    if ($base === null) {
        fwrite(STDERR, "no declaration for '$key'\n");
        exit(1);
    }

    foreach ($instances as $v) {
        if (isset($base['enum']) && ! in_array($v, $base['enum'], true)) {
            fwrite(STDERR, "'$key' has undeclared value " . json_encode($v) . "\n");
            exit(1);
        }
    }

    return isset($titles[$key]) ? ['description' => $titles[$key]] + $base : $base;
}

$alps = json_decode((string) file_get_contents($root . '/alps.json'), true, 512, JSON_THROW_ON_ERROR);
$titles = [];
foreach ($alps['alps']['descriptor'] as $d) {
    if (isset($d['id'], $d['title'])) {
        $titles[$d['id']] = $d['title'];
    }
}

$load = static fn (string $path): mixed => json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$fields = fields();
foreach (glob($root . '/var/fake/*.json') ?: [] as $path) {
    $name = basename($path);
    $instances = [$load($path)];
    $empty = $root . '/var/fake/empty/' . $name;
    if (is_file($empty)) {
        $instances[] = $load($empty);
    }

    $schema = observe($instances, '', $fields, $titles, true);
    $schema = ['$schema' => DRAFT, 'title' => ucfirst(basename($name, '.json'))] + $schema;
    file_put_contents($out . '/' . $name, json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    echo "$name\n";
}
