<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();
?>
<div class="sq sq--app sq--japanese" data-science-quiz data-subject-quiz data-sq-layout="v2">
    <header class="sq-intro">
        <div class="sq-intro__text">
            <p class="sq-kicker">Japanese Quiz</p>
            <h1 class="sq-title">中学国語クイズ</h1>
            <p class="sq-lead">分野を選ぶと、ランダムに4択問題が出題されます。</p>
        </div>
        <ol class="sq-steps" aria-label="進行状況">
            <li class="sq-steps__item is-current" aria-current="step">1. 設定</li>
            <li class="sq-steps__item">2. 出題</li>
            <li class="sq-steps__item">3. 結果</li>
        </ol>
    </header>

    <section class="sq-panel sq-setup" data-sq-setup aria-labelledby="sq-setup-title">
        <div class="sq-setup__head">
            <h2 class="sq-setup__title" id="sq-setup-title">出題条件を選ぶ</h2>
            <p class="sq-setup__lead">分野を選ぶと、ランダムに4択が出題されます。</p>
        </div>
        <div class="sq-field" data-sq-grade-field hidden>
            <span class="sq-label">学年</span>
            <div class="sq-chips" data-sq-grades></div>
        </div>
        <div class="sq-field">
            <span class="sq-label">分野</span>
            <div class="sq-chips" data-sq-units></div>
        </div>
        <div class="sq-field">
            <span class="sq-label">問題数</span>
            <div class="sq-chips" data-sq-counts></div>
        </div>
        <p class="sq-hint" data-sq-pool-hint></p>
        <div class="sq-setup__foot">
            <p class="sq-setup__summary" data-sq-summary></p>
            <button type="button" class="sq-start" data-sq-start disabled>クイズを始める</button>
        </div>
    </section>

    <section class="sq-panel sq-panel--play" data-sq-play hidden>
        <div class="sq-progress">
            <span class="sq-progress__count" data-sq-progress>1 / 10</span>
            <span class="sq-progress__context" data-sq-context></span>
        </div>
        <div class="sq-bar" aria-hidden="true"><span class="sq-bar__fill" data-sq-bar></span></div>
        <p class="sq-question" data-sq-question></p>
        <div class="sq-play-stage">
            <div class="sq-choices" data-sq-choices></div>
            <div class="sq-stamp" data-sq-stamp hidden></div>
        </div>
        <p class="sq-visually-hidden" data-sq-feedback aria-live="polite"></p>
        <div class="sq-actions">
            <button type="button" class="sq-btn sq-btn--ghost" data-sq-again>← 設定に戻る</button>
            <button type="button" class="sq-next" data-sq-next disabled>次の問題へ</button>
        </div>
    </section>

    <section class="sq-result" data-sq-result hidden aria-labelledby="sq-summary-title">
        <div class="sq-panel sq-summary">
            <div class="sq-summary__text">
                <p class="sq-summary__kicker" data-sq-summary-context></p>
                <h2 class="sq-summary__title" id="sq-summary-title" data-sq-summary-title></h2>
                <p class="sq-summary__note" data-sq-summary-note></p>
            </div>
            <p class="sq-score" data-sq-score></p>
        </div>
        <div class="sq-filter" role="group" aria-label="表示する問題">
            <button type="button" class="sq-filter__btn is-on" data-sq-filter="all" aria-pressed="true">すべて</button>
            <button type="button" class="sq-filter__btn" data-sq-filter="ng" aria-pressed="false">不正解のみ</button>
        </div>
        <div class="sq-panel sq-review" data-sq-review></div>
        <div class="sq-result-actions">
            <button type="button" class="sq-start sq-retry" data-sq-retry>もう一度挑戦する</button>
            <button type="button" class="sq-btn sq-btn--ghost" data-sq-change>条件を変更する</button>
        </div>
    </section>

    <div class="sq-ad sq-ad--bottom" data-sq-ad>
        <ins class="adsbygoogle"
             style="display:block;max-height:90px;overflow:hidden"
             data-ad-client="ca-pub-6924336257757707"
             data-ad-format="horizontal"
             data-full-width-responsive="false"></ins>
    </div>
</div>
<?php
get_footer();
