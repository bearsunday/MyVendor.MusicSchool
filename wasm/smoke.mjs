import { PhpCgiNode } from 'php-cgi-wasm/PhpCgiNode';
import phar from 'php-wasm-phar';
import sqlite from 'php-wasm-sqlite';
import mbstring from 'php-wasm-mbstring';
import { chmodSync, mkdirSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { DatabaseSync } from 'node:sqlite';

// PhpCgiNode keeps /persist in ./persist; start from the seed database every run.
rmSync('persist', { recursive: true, force: true });

const php = new PhpCgiNode({
    version: '8.5',
    docroot: '/',
    prefix: '/',
    sharedLibs: [phar, sqlite, mbstring],
    ini: 'sys_temp_dir=/tmp\ndisplay_errors=0\n',
});

const app = new Uint8Array(readFileSync(new URL('../app.phar', import.meta.url)));

// Same as sw.js: a PHP instance refreshed after a non-zero exit has lost the phar.
async function loadApp() {
    if (!(await php.analyzePath('/index.php')).exists) {
        await php.writeFile('/index.php', app);
    }
}

// php-cgi-wasm passes PHP no request headers. Like sw.js, tell PHP where the request comes from in its environment.
async function request(method, path, body, site = 'same-origin') {
    const headers = body === undefined ? {} : { 'Content-Type': 'application/x-www-form-urlencoded' };
    php.env.HTTP_SEC_FETCH_SITE = site;
    await loadApp();
    const response = await php.request({ url: path, method, headers, body: body === undefined ? undefined : new Response(body).body });
    const html = await response.text();
    const location = response.headers.get('location');
    console.log(`${method} ${path} -> ${response.status} ${location ?? ''}`);
    if (response.status >= 500) {
        console.log(html.slice(0, 2000));
    }

    return { status: response.status, location, html };
}

const post = (path, fields, site) => request('POST', path, new URLSearchParams(fields).toString(), site);

function expect(ok, message) {
    if (!ok) {
        throw new Error(message);
    }
}

function csrf(html) {
    const field = html.match(/<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]+)"/);
    expect(field !== null, 'the page has no CSRF field');

    return [[field[1], field[2]]];
}

const DAY = 86400000;
const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Tokyo' });
const daysFromToday = (date) => Math.round((Date.parse(date) - Date.parse(today)) / DAY);
const dates = (html, name) => [...html.matchAll(new RegExp(`class="${name}[^"]*" datetime="([0-9-]{10})`, 'g'))].map((m) => m[1]);
const hidden = (html, form) => {
    const block = html.match(new RegExp(`<form[^>]*class="${form}[^"]*"[\\s\\S]*?</form>`));
    expect(block !== null, `the page has no ${form} form`);

    return [...block[0].matchAll(/<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]*)"/g)].map((m) => [m[1], m[2]]);
};
const signIn = async (path, loginId) => {
    const form = await request('GET', '/login');
    const signed = await post(path, [...csrf(form.html), ['loginId', loginId], ['password', 'music-fake']]);
    expect(signed.status === 303, `${loginId} does not sign in`);

    return signed.location;
};

// The start page and the sign-in forms with the sample IDs.
let r = await request('GET', '/');
expect(r.status === 303 && r.location === '/login', 'the start page does not go to the sign-in');
r = await request('GET', '/login');
expect(r.status === 200 && r.html.includes('/css/level3.css'), 'the sign-in does not start with the finished look');
for (const sample of ['090-1111-2222', 'tc-01', 'value="office"', 'music-fake']) {
    expect(r.html.includes(sample), `the sign-in form lacks the sample ${sample}`);
}
const token = csrf(r.html);
r = await post('/login-guardian', [...token, ['loginId', '090-1111-2222'], ['password', 'music-fake']], 'cross-site');
expect(r.status === 403, 'a form from another site is not refused');
r = await post('/login-guardian', [...token, ['loginId', '090-1111-2222'], ['password', 'wrong']]);
expect(r.status >= 400 && r.status < 500, 'a wrong password is not refused');

// A guardian sees this week's lessons, an absence offers the make-up slots, and a slot can be booked.
let location = await signIn('/login-guardian', '090-1111-2222');
expect(location === '/guardian-schedule', 'a guardian does not land on the schedule');
r = await request('GET', location);
const lessonDays = dates(r.html, 'lessonDate').map(daysFromToday);
expect(r.status === 200 && lessonDays.length > 0, 'the schedule is empty');
expect(Math.min(...lessonDays) >= 0 && Math.min(...lessonDays) <= 7, `the schedule does not start this week: ${lessonDays}`);
const slotsLink = r.html.match(/href="(\/makeup-slots\?[^"]+)" class="goMakeupSlots/);
expect(slotsLink !== null, 'the schedule offers no make-up slots');
const slotsPath = slotsLink[1].replaceAll('&amp;', '&');
r = await request('GET', slotsPath);
const slotDays = dates(r.html, 'lessonDate').map(daysFromToday);
expect(r.status === 200 && slotDays.length > 0 && slotDays.every((day) => day >= 0), 'there are no make-up slots after today');
const booking = hidden(r.html, 'doBookMakeup');
r = await post('/makeup-bookings', booking);
expect(r.status === 303, 'booking a make-up slot does not go on');
r = await request('GET', slotsPath);
expect(dates(r.html, 'lessonDate').length < slotDays.length || r.status !== 200, 'the booked slot is still offered');

// A teacher sees the week, the office sees the recitals after today.
location = await signIn('/login-teacher', 'tc-01');
r = await request('GET', location);
const weekDays = dates(r.html, 'lessonDate').map(daysFromToday);
expect(r.status === 200 && weekDays.length > 0 && weekDays.every((day) => day >= -7 && day <= 7), `the week is empty or not this week: ${weekDays}`);
location = await signIn('/login-office', 'office');
r = await request('GET', '/recitals');
expect(r.status === 200 && dates(r.html, 'recitalAt').concat(dates(r.html, 'heldAt')).every((day) => daysFromToday(day) >= -7), 'the recitals are not around today');

// A reset puts the sample data back and signs everyone out. Before any error page: a failed request restarts PHP.
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('初めの状態に戻しました'), 'a reset does not say so');
r = await request('GET', '/guardian-schedule');
expect(r.status !== 200, 'a reset keeps the sign-in');
await signIn('/login-guardian', '090-1111-2222');
r = await request('GET', slotsPath);
expect(dates(r.html, 'lessonDate').length === slotDays.length, 'the booked slot is still taken after a reset');

// A database moves with the date: forward on a later day, and back to where it was.
const TABLES = ['students', 'student_lessons', 'teacher_leaves', 'slots', 'makeup_bookings', 'lesson_absences', 'attendances', 'notebooks', 'trial_requests', 'recitals', 'recital_entries', 'payments'];
const dump = () => {
    const db = new DatabaseSync('persist/music.sqlite3');
    const tables = Object.fromEntries(TABLES.map((table) => [table, db.prepare(`SELECT * FROM ${table} ORDER BY rowid`).all()]));
    const weeks = db.prepare('PRAGMA user_version').get().user_version;
    db.close();

    return { tables, weeks };
};
const WEEKS_LATER = 9;
const origin = dump();
php.env.MUSIC_DEMO_TODAY = new Date(Date.parse(today) + WEEKS_LATER * 7 * DAY).toISOString().slice(0, 10);
await request('GET', '/login');
const later = dump();
expect(later.weeks - origin.weeks === WEEKS_LATER, 'the moved weeks are not kept');
const firstSlot = (state) => state.tables.slots.map((slot) => slot.slot_date).sort()[0];
expect(daysFromToday(firstSlot(later)) - daysFromToday(firstSlot(origin)) === WEEKS_LATER * 7, 'the slots do not move to the later week');
const lessonIds = (state) => state.tables.lesson_absences.map((absence) => absence.lesson_id).sort();
expect(JSON.stringify(lessonIds(later)) !== JSON.stringify(lessonIds(origin)) && lessonIds(later).every((id) => id.startsWith('s-st-')), 'the lesson ids do not move with their dates');
const months = (state) => state.tables.payments.map((payment) => payment.month);
expect(months(later).every((month) => /^\d{4}-\d{2}$/.test(month)) && JSON.stringify(months(later)) !== JSON.stringify(months(origin)), 'the payment months do not move');
expect(later.tables.makeup_bookings.every((row) => lessonIds(later).includes(row.origin_lesson_id) || row.origin_lesson_id.startsWith('s-')), 'a make-up booking lost its lesson');
php.env.MUSIC_DEMO_TODAY = 'today';
await request('GET', '/login');
const back = dump();
expect(JSON.stringify(back) === JSON.stringify(origin), 'the data does not come back after the weeks move back');

r = await request('GET', '/no-such-page');
expect(r.status === 404 && r.html.includes('<a href="/'), 'the not-found page has no way back');

// A reset recovers a broken database.
writeFileSync('persist/music.sqlite3', '');
r = await post('/login-guardian', [...csrf((await request('GET', '/login')).html), ['loginId', '090-1111-2222'], ['password', 'music-fake']]);
expect(r.status >= 500, 'an empty database does not fail');
await request('GET', '/?reset');
r = await request('GET', '/login');
expect(r.status === 200 && r.html.includes('class="doLoginGuardian'), 'a reset does not bring the sign-in back');
await signIn('/login-guardian', '090-1111-2222');
r = await request('GET', '/guardian-schedule');
expect(r.status === 200 && dates(r.html, 'lessonDate').length > 0, 'a reset does not bring the lessons back');

// A reset that cannot copy the seed says so and keeps the sessions; one that keeps a session says it is incomplete.
const sessions = readdirSync('persist/music-sessions');
// Read-only on the host: PHP's filesystem caches the file's node, so swapping the file for a directory would not show.
chmodSync('persist/music.sqlite3', 0o444);
r = await request('GET', '/?reset');
chmodSync('persist/music.sqlite3', 0o644);
expect(r.status === 500 && r.html.includes('戻せませんでした'), 'a failed copy is not reported');
expect(sessions.length > 0 && readdirSync('persist/music-sessions').length === sessions.length, 'a failed reset deletes sessions');
mkdirSync('persist/music-sessions/stuck');
r = await request('GET', '/?reset');
expect(r.status === 500 && r.html.includes('消しきれませんでした'), 'a session left behind is not reported');
rmSync('persist/music-sessions/stuck', { recursive: true });
r = await request('GET', '/?reset');
expect(r.status === 200 && r.html.includes('初めの状態に戻しました'), 'a reset after the failures does not succeed');

console.log('smoke test passed');
