{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}体験レッスンの申込 - 音楽教室{{ endBlock() }}
<section class="TrialForm page-narrow">
<h1>体験レッスンの申込</h1>
<form method="post" action="/trial-request" class="doApplyTrial form-stack">
{{= csrfField() }}
<label>申込者の名前 <input type="text" name="applicantName" value="" class="applicantName" required maxlength="20" autocomplete="name" aria-describedby="applicantName-hint"><small id="applicantName-hint" class="hint">20 文字まで</small></label>
<label>申込者の電話番号 <input type="tel" name="applicantPhone" value="" class="applicantPhone" required maxlength="20" autocomplete="tel" inputmode="tel" aria-describedby="applicantPhone-hint"><small id="applicantPhone-hint" class="hint">数字とハイフンで 20 文字まで</small></label>
<label>希望の楽器やひとこと <textarea name="applicantNote" class="applicantNote" maxlength="100" rows="3" aria-describedby="applicantNote-hint"></textarea><small id="applicantNote-hint" class="hint">書かなくても申し込めます。100 文字まで</small></label>
<button type="submit" title="体験レッスンを申し込む">体験レッスンを申し込む</button></form>
</section>
