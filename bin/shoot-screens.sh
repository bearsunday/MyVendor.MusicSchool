#!/bin/bash
# Screenshots of every built screen into var/tmp/screens/, named like mock/approved/.
# Serves tests/Http/html-index.php over a copy of the seeded test database; empty screens use a copy with the rows removed.
set -eu
cd "$(dirname "$0")/.."
CH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
PORT=8082
BASE="http://127.0.0.1:$PORT"
OUT=var/tmp/screens
DB=var/db
HTML=$OUT/_html
rm -rf "$OUT" && mkdir -p "$HTML"
php -S "127.0.0.1:$PORT" -t public tests/Http/html-index.php >var/tmp/shoot-server.log 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null' EXIT
sleep 1

fresh() { cp "$DB/test.sqlite3" "$DB/html.sqlite3"; if [ "${1:-}" ]; then sqlite3 "$DB/html.sqlite3" "PRAGMA foreign_keys=OFF; $1"; fi; }

# name, actor, path, optional sql that empties the data
shot() {
  local name=$1 actor=$2 path=$3 sql=${4:-}
  fresh "$sql"
  local headers=(-H 'Sec-Fetch-Site: same-origin')
  [ -n "$actor" ] && headers+=(-H "X-Test-Actor: $actor")
  curl -s "${headers[@]}" "$BASE$path" | sed "s#href=\"/css/#href=\"file://$PWD/public/css/#" > "$HTML/$name.html"
  render "$name"
}

render() {
  local name=$1 h
  sed 's#</body>#<script>document.body.setAttribute("data-h",document.documentElement.scrollHeight)</script></body>#' "$HTML/$name.html" > "$HTML/_h_$name.html"
  h=$("$CH" --headless=new --disable-gpu --window-size=1100,900 --dump-dom "file://$PWD/$HTML/_h_$name.html" 2>/dev/null | grep -o 'data-h="[0-9]*"' | grep -o '[0-9]*')
  "$CH" --headless=new --disable-gpu --hide-scrollbars --window-size=1100,$((h+20)) --screenshot="$PWD/$OUT/$name.png" "file://$PWD/$HTML/$name.html" >/dev/null 2>&1
  rm -f "$HTML/_h_$name.html"
  echo "$name $h"
}

shot login '' /login
fresh
token=$(curl -s -H 'Sec-Fetch-Site: same-origin' "$BASE/login" | grep -o 'name="[^"]*" value="[^"]*" *>\?' | grep -iv 'loginId\|password' | head -1)
tname=$(echo "$token" | sed 's/name="\([^"]*\)".*/\1/'); tvalue=$(echo "$token" | sed 's/.*value="\([^"]*\)".*/\1/')
curl -s -H 'Sec-Fetch-Site: same-origin' --data-urlencode "$tname=$tvalue" -d 'loginId=09011112222&password=wrong' -L "$BASE/login-guardian" | sed "s#href=\"/css/#href=\"file://$PWD/public/css/#" > "$HTML/login-failed.html"; render login-failed
shot trialform '' /trial-form
shot trialaccepted '' /trial-accepted
shot guardianschedule g-01 '/guardian-schedule?studentId=st-01'
shot guardianschedule-empty g-01 '/guardian-schedule?studentId=st-02'
shot makeupslots g-01 '/makeup-slots?lessonId=s-st-01-2026-12-24'
shot makeupslots-empty g-01 '/makeup-slots?lessonId=s-st-01-2026-12-24' 'DELETE FROM makeup_bookings; DELETE FROM slots;'
shot notebooklist g-01 '/notebooks?studentId=st-01'
shot notebooklist-empty g-01 '/notebooks?studentId=st-02'
shot guardianrecitals g-01 '/guardian-recitals?studentId=st-01'
shot guardianrecitals-empty g-01 '/guardian-recitals?studentId=st-01' 'DELETE FROM recital_entries; DELETE FROM recitals;'
shot tuitionrecord g-01 '/tuition?studentId=st-01'
shot teacherweek tc-01 /teacher-week
shot teacherweek-empty tc-03 /teacher-week
shot lessonnote tc-01 '/lesson-note?lessonId=s-st-03-2026-12-22'
shot teachernotebooks tc-01 /teacher-notebooks
shot teachernotebooks-empty tc-03 /teacher-notebooks
shot studentlist office /students
shot studentlist-empty office /students 'DELETE FROM students;'
shot trialrequests office /trial-requests
shot trialrequests-empty office /trial-requests 'DELETE FROM trial_requests;'
shot unpaid office '/unpaid?month=2026-12'
shot unpaid-empty office '/unpaid?month=2026-11'
shot officerecitals office /recitals
shot officerecitals-empty office /recitals 'DELETE FROM recital_entries; DELETE FROM recitals;'
shot recitalentries office '/recital-entries?recitalId=rc-01'
shot recitalentries-empty office '/recital-entries?recitalId=rc-02'
rm -rf "$HTML"
