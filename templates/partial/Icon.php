<?php
/**
 * Lucide icons (ISC, some derived from Feather under MIT), copied from lucide-static 1.94.0.
 * License: templates/partial/LICENSE-lucide.txt
 *
 * @var string $icon A menu link class, `state-*` or `kind-*`. Anything else prints nothing.
 */
$lucide = [
    'calendar' => '<path d="M8 2v3" /><path d="M16 2v3" /><rect x="3" y="3" width="18" height="18" rx="2" /><path d="M3 9h18" />',
    'notebook-pen' => '<path d="M13.4 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7.4" /><path d="M2 6h4" /><path d="M2 10h4" /><path d="M2 14h4" /><path d="M2 18h4" /><path d="M21.378 5.626a1 1 0 1 0-3.004-3.004l-5.01 5.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z" />',
    'music' => '<path d="M21 16V3a1 1 0 0 0-1.28-.96l-10 2.917a1 1 0 0 0-.72.96V19" /><circle cx="18" cy="16" r="3" /><circle cx="6" cy="19" r="3" />',
    'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" /><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><path d="M16 3.128a4 4 0 0 1 0 7.744" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><circle cx="9" cy="7" r="4" />',
    'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><line x1="19" x2="19" y1="8" y2="14" /><line x1="22" x2="16" y1="11" y2="11" />',
    'calendar-x' => '<path d="M8 2v3" /><path d="M16 2v3" /><rect x="3" y="3" width="18" height="18" rx="2" /><path d="M3 9h18" /><path d="m14 13-4 4" /><path d="m10 13 4 4" />',
    'repeat' => '<path d="m17 2 4 4-4 4" /><path d="M3 11v-1a4 4 0 0 1 4-4h14" /><path d="m7 22-4-4 4-4" /><path d="M21 13v1a4 4 0 0 1-4 4H3" />',
    'circle-check' => '<circle cx="12" cy="12" r="10" /><path d="m16 9-5.5 5.5L8 12" />',
    'circle-alert' => '<circle cx="12" cy="12" r="10" /><line x1="12" x2="12" y1="8" y2="12" /><line x1="12" x2="12.01" y1="16" y2="16" />',
    'circle-x' => '<circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" />',
];
$lucideFor = [
    'goGuardianSchedule' => 'calendar',
    'goTeacherWeek' => 'calendar',
    'goNotebookList' => 'notebook-pen',
    'goTeacherNotebooks' => 'notebook-pen',
    'goGuardianRecitals' => 'music',
    'goOfficeRecitals' => 'music',
    'goTuitionRecord' => 'wallet',
    'goUnpaid' => 'wallet',
    'goStudentList' => 'users',
    'goTrialRequests' => 'user-plus',
    'state-absentReported' => 'calendar-x',
    'state-teacherLeave' => 'calendar-x',
    'kind-makeup' => 'repeat',
    'kind-trial' => 'user-plus',
    'state-present' => 'circle-check',
    'state-paid' => 'circle-check',
    'state-done' => 'circle-check',
    'state-unpaid' => 'circle-alert',
    'state-todo' => 'circle-alert',
    'state-absent' => 'circle-x',
];
$lucideName = $lucideFor[$icon] ?? null;
?>
<?php if ($lucideName !== null): ?><svg class="icon" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $lucide[$lucideName] ?></svg><?php endif ?>