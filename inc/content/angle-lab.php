<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * 数学学習アプリ「Angle Lab」の公式・プライバシーポリシー・サポートページ。
 * 固定ページ angle-lab と、その子ページ privacy / support を page-angle-lab.php で表示する。
 * 本文は外部PM提供の掲載原稿に基づく。学習機能・データの取り扱いの記述は原稿どおりに保つこと。
 */

const MYTHEME_ANGLE_LAB_PAGES = [
    'angle-lab'         => 'top',
    'angle-lab/privacy' => 'privacy',
    'angle-lab/support' => 'support',
];

/**
 * 表示中のページが Angle Lab のどのページか（'top' / 'privacy' / 'support'、対象外は ''）。
 */
function mytheme_angle_lab_page_key(): string {
    if ( ! is_page() ) return '';
    $page_id = (int) get_queried_object_id();
    if ( $page_id <= 0 ) return '';
    $uri = (string) get_page_uri($page_id);
    return MYTHEME_ANGLE_LAB_PAGES[$uri] ?? '';
}

function mytheme_is_angle_lab_page(): bool {
    return mytheme_angle_lab_page_key() !== '';
}

function mytheme_angle_lab_url(string $key = 'top'): string {
    $path = (string) array_search($key, MYTHEME_ANGLE_LAB_PAGES, true);
    if ( $path === '' ) $path = 'angle-lab';
    return function_exists('mytheme_get_page_url_by_path')
        ? (string) mytheme_get_page_url_by_path($path, home_url('/' . $path . '/'))
        : home_url('/' . $path . '/');
}

function mytheme_angle_lab_contact_url(): string {
    $url = function_exists('mytheme_legal_contact_url')
        ? mytheme_legal_contact_url()
        : home_url('/contact/');
    return add_query_arg('inquiry', 'angle-lab', $url);
}

function mytheme_angle_lab_template_include($template) {
    if ( ! mytheme_is_angle_lab_page() ) return $template;
    $custom = locate_template('page-angle-lab.php');
    return $custom !== '' ? $custom : $template;
}
add_filter('template_include', 'mytheme_angle_lab_template_include', 20);

function mytheme_angle_lab_body_class(array $classes): array {
    if ( mytheme_is_angle_lab_page() ) $classes[] = 'is-angle-lab';
    return $classes;
}
add_filter('body_class', 'mytheme_angle_lab_body_class');

// 本番の AdSense はテーマ（footer.php）とは別に Site Kit からも出力されるため、こちらも3ページだけ止める。
function mytheme_angle_lab_block_sitekit_adsense($blocked) {
    return $blocked || mytheme_is_angle_lab_page();
}
add_filter('googlesitekit_adsense_tag_blocked', 'mytheme_angle_lab_block_sitekit_adsense');

function mytheme_angle_lab_enqueue_assets(): void {
    if ( is_admin() || ! mytheme_is_angle_lab_page() ) return;
    if ( ! function_exists('mytheme_get_theme_asset_rel_path') ) return;

    $css_rel = mytheme_get_theme_asset_rel_path('/assets/css/pages/angle-lab', '.css');
    $css_path = get_template_directory() . $css_rel;
    if ( file_exists($css_path) ) {
        wp_enqueue_style('mytheme-angle-lab', get_template_directory_uri() . $css_rel, ['mytheme-main'], (string) filemtime($css_path));
    }
}
add_action('wp_enqueue_scripts', 'mytheme_angle_lab_enqueue_assets', 20);

/**
 * メタディスクリプション。子ページのスラッグ（privacy / support）は他と衝突しやすいため、ページパスで判定する。
 */
function mytheme_angle_lab_seo_description(): string {
    $descriptions = [
        'top'     => '図形と角度のトレーニングアプリ「Angle Lab」の公式ページ。8つのレベル・19種類の問題形式、手書きで考える学習、学習進捗と誤答復習を紹介します。iPhone・iPad向けに公開準備中です。',
        'privacy' => '学習アプリ「Angle Lab」のプライバシーポリシー。端末内に保存する学習記録、外部通信・広告・第三者サービス、記録の削除、お問い合わせ時の情報の取り扱いについて説明します。',
        'support' => '学習アプリ「Angle Lab」のサポートページ。基本的な使い方、よくある質問、学習記録や問題表示について、不具合・改善要望のお問い合わせ方法を案内します。',
    ];
    return $descriptions[mytheme_angle_lab_page_key()] ?? '';
}

function mytheme_angle_lab_button(string $url, string $label): string {
    return '<a class="al-btn" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
}

function mytheme_angle_lab_render_top(): void {
    $features = [
        ['title' => '8レベル・19種類の問題形式', 'text' => '8つのレベル・19種類の図形問題を通じて、角度の理解を深めます。'],
        ['title' => '手書きで考える', 'text' => '図を見ながら、必要に応じて手書きで考えられます。'],
        ['title' => '解答・採点', 'text' => 'テンキーで角度を入力し、「決定」を押して解答します。入力した答えが採点されます。'],
        ['title' => '学習進捗', 'text' => '問題形式ごとの練習回数、正解数、不正解数を学習進捗で確認できます。'],
        ['title' => '誤答復習', 'text' => '間違えた問題は誤答一覧に残り、同じ条件の問題で復習できます。'],
    ];
    ?>
    <div class="al-hero">
        <p class="al-hero__subtitle">図形と角度のトレーニング</p>
        <p class="al-hero__text">Angle Lab は、8つのレベル・19種類の図形問題を通じて角度の理解を深める学習アプリです。</p>
        <p class="al-status"><span class="al-status__label">公開準備中</span>現在、iPhone・iPad向けの公開準備を進めています。</p>
    </div>

    <section class="al-section" aria-labelledby="al-audience">
        <h2 id="al-audience" class="al-section__title">こんな方に</h2>
        <ul class="al-audience">
            <li>図形や角度の問題を練習したい中学生・高校生</li>
            <li>授業や家庭学習の教材を探している学校・塾の先生</li>
            <li>数学を学び直したい方</li>
        </ul>
    </section>

    <section class="al-section" aria-labelledby="al-features">
        <h2 id="al-features" class="al-section__title">主な学習機能</h2>
        <ul class="al-features">
            <?php foreach ( $features as $feature ) : ?>
                <li class="al-card">
                    <h3 class="al-card__title"><?php echo esc_html($feature['title']); ?></h3>
                    <p class="al-card__text"><?php echo esc_html($feature['text']); ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="al-section" aria-labelledby="al-howto">
        <h2 id="al-howto" class="al-section__title">学習の流れ</h2>
        <ol class="al-steps">
            <li>ホームから学習するレベル・問題形式を選びます。</li>
            <li>図形を確認し、必要に応じて手書きで考えます。</li>
            <li>テンキーで角度を入力し、「決定」を押します。</li>
            <li>学習進捗から記録を確認し、誤答一覧から復習します。</li>
        </ol>
    </section>

    <section class="al-section" aria-labelledby="al-data">
        <h2 id="al-data" class="al-section__title">学習記録とプライバシー</h2>
        <p>アカウント登録は不要です。学習記録は利用者の端末内に保存され、開発者が外部から学習記録を閲覧する仕組みはありません。詳しくはプライバシーポリシーをご確認ください。</p>
    </section>

    <nav class="al-section al-links" aria-labelledby="al-info">
        <h2 id="al-info" class="al-section__title">サポート・プライバシー情報</h2>
        <ul class="al-links__list">
            <li><a class="al-links__item" href="<?php echo esc_url(mytheme_angle_lab_url('support')); ?>"><span class="al-links__name">Angle Lab サポート</span><span class="al-links__desc">使い方、よくある質問、お問い合わせ方法</span></a></li>
            <li><a class="al-links__item" href="<?php echo esc_url(mytheme_angle_lab_url('privacy')); ?>"><span class="al-links__name">Angle Lab プライバシーポリシー</span><span class="al-links__desc">学習記録や個人情報の取り扱い</span></a></li>
        </ul>
    </nav>
    <?php
}

function mytheme_angle_lab_render_privacy(): void {
    $site_privacy_url = function_exists('mytheme_legal_privacy_url') ? mytheme_legal_privacy_url() : home_url('/privacy-policy/');
    $sections = [
        'al-scope'       => '適用範囲',
        'al-collection'  => '取得する情報',
        'al-storage'     => '端末内に保存する情報と利用目的',
        'al-third-party' => '外部通信・広告・第三者サービス',
        'al-deletion'    => '記録の保存期間と削除',
        'al-minors'      => '未成年者の利用',
        'al-site'        => 'Webサイト・お問い合わせ',
        'al-update'      => '本ポリシーの変更',
        'al-contact'     => '運営者・お問い合わせ窓口',
    ];
    $n = 0;
    $heading = static function (string $id) use ( $sections, &$n ): void {
        $n++;
        echo '<h2 id="' . esc_attr($id) . '" class="al-section__title">' . esc_html($n . '. ' . $sections[$id]) . '</h2>';
    };
    ?>
    <div class="al-intro">
        <p class="al-intro__kicker">ANGLE LAB</p>
        <p class="al-intro__text">「Angle Lab」（以下「本アプリ」）は、図形と角度の学習アプリです。本ポリシーでは、本アプリの学習記録や個人情報の取り扱いについて説明します。</p>
    </div>

    <nav class="al-toc" aria-labelledby="al-toc-title">
        <p id="al-toc-title" class="al-toc__title">目次</p>
        <ol class="al-toc__list">
            <?php foreach ( $sections as $id => $title ) : ?>
                <li><a href="#<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></a></li>
            <?php endforeach; ?>
        </ol>
    </nav>

    <section class="al-section"><?php $heading('al-scope'); ?>
        <p>本ポリシーは「Angle Lab」のアプリ本体に適用します。運営者が提供するWebサイトや、利用者がWebサイトから送信するお問い合わせについては、後述するWebサイトのプライバシーポリシーも適用されます。</p>
    </section>

    <section class="al-section"><?php $heading('al-collection'); ?>
        <p>本アプリはアカウント登録を必要とせず、開発者が利用者の個人情報や学習記録を外部サーバーへ収集する仕組みを設けていません。学習機能の利用にあたり、氏名、メールアドレス、位置情報、連絡先、写真、カメラ、マイクへのアクセスを求めません。</p>
    </section>

    <section class="al-section"><?php $heading('al-storage'); ?>
        <p>学習進捗の表示や誤答の復習に必要な情報を、利用者の端末内に保存します。</p>
        <ul>
            <li>問題形式ごとの練習回数、正解数、不正解数</li>
            <li>誤答した問題を再現するための情報（問題形式、生成条件など）</li>
            <li>誤答回数、最後に誤答した日時</li>
        </ul>
        <p>これらの記録は、アプリ内で学習状況を確認し、間違えた問題を復習するために利用します。開発者が記録を閲覧したり、広告配信のために利用したりする仕組みは設けていません。</p>
    </section>

    <section class="al-section"><?php $heading('al-third-party'); ?>
        <p>本アプリの学習機能はオフラインで利用できるよう設計されています。初回公開版には、広告配信、利用状況の追跡、アクセス解析、開発者へのクラッシュレポート送信を行う機能を組み込んでいません。</p>
        <p>端末内保存と画面表示にはFlutterの関連ライブラリを使用しています。本アプリの設計上、学習記録を外部サービスと共有する機能はありません。なお、OS自身のバックアップや診断情報に関する設定・処理は、アプリのデータ収集とは別のものです。</p>
    </section>

    <section class="al-section"><?php $heading('al-deletion'); ?>
        <p>端末内に保存された学習記録は、利用者が継続して学習できるよう保持されます。アプリを完全に削除することで、アプリの保存領域にある記録を削除できる設計です。iPhone・iPadでは、データを保持する「Appを取り除く」ではなく、「Appを削除」を選択してください。</p>
        <p>OSのバックアップや復元機能を利用している場合は、以前の記録が復元される場合があります。本アプリ独自のクラウド同期や機種変更時の引き継ぎ機能はありません。開発者は端末内の記録にアクセスできないため、外部から記録を削除することはできません。</p>
    </section>

    <section class="al-section"><?php $heading('al-minors'); ?>
        <p>本アプリは中学生を含む学習者や、学校・塾などの教育関係者の利用を想定しています。学習機能に個人情報を入力する必要はありません。未成年の方がお問い合わせを行う場合は、必要に応じて保護者や先生と相談し、氏名、学校名などの不要な個人情報を入力しないようにしてください。</p>
    </section>

    <section class="al-section"><?php $heading('al-site'); ?>
        <p>サポートページや外部ブラウザで開くWebサイトには、<a href="<?php echo esc_url($site_privacy_url); ?>">塾講師K5の学習準備室のプライバシーポリシー</a>が適用されます。Webサイトで使用されるCookie、アクセス解析、広告等は、アプリ本体とは区別されます。</p>
        <p>お問い合わせでは、回答や必要な連絡のためにメールアドレスや送信内容等を取得する場合があります。取り扱い、保管期間、外部フォームの利用、訂正・削除のご依頼については、上記のWebサイトのポリシーをご確認ください。</p>
    </section>

    <section class="al-section"><?php $heading('al-update'); ?>
        <p>機能の追加やデータの取り扱いの変更に伴い、本ポリシーを更新する場合があります。広告や外部通信を伴う機能を導入する場合には、変更内容に応じて本ポリシーとストアのプライバシー情報を更新します。</p>
    </section>

    <section class="al-section"><?php $heading('al-contact'); ?>
        <p>運営者：塾講師K5の学習準備室</p>
        <p>本ポリシー、学習記録の取り扱い、その他のご質問については、以下よりお問い合わせください。</p>
        <p class="al-actions"><?php echo mytheme_angle_lab_button(mytheme_angle_lab_contact_url(), 'お問い合わせフォーム'); ?></p>
        <p><a href="<?php echo esc_url(mytheme_angle_lab_url('support')); ?>">Angle Lab のサポートページ</a></p>
    </section>
    <?php
}

function mytheme_angle_lab_render_support(): void {
    $faqs = [
        ['q' => '無料で利用できますか？', 'a' => '<p>はい。初回公開版は無料で、アプリ内課金、サブスクリプション、広告はありません。</p>'],
        ['q' => 'インターネット接続やアカウント登録は必要ですか？', 'a' => '<p>アプリ内の練習や学習記録、誤答復習はオフラインで利用する設計で、アカウント登録も不要です。アプリの入手やWebサイトの閲覧、お問い合わせにはインターネット接続が必要です。</p>'],
        ['q' => '学習記録はどこに保存されますか？', 'a' => '<p>利用者の端末内に保存されます。開発者が外部から学習記録を閲覧する仕組みはありません。</p>'],
        ['q' => '学習記録を削除するにはどうすればよいですか？', 'a' => '<p>アプリを完全に削除することで端末内の記録を削除できる設計です。データを保持する「Appを取り除く」とは異なります。OSのバックアップから記録が復元される可能性がありますのでご注意ください。記録は開発者が外部から削除することはできません。</p>'],
        ['q' => '機種変更時に学習記録を引き継げますか？', 'a' => '<p>アプリ独自の同期・引き継ぎ機能はありません。OSのバックアップ・復元機能による引き継ぎは保証していません。</p>'],
        ['q' => '「この問題は出せません。」と表示されました。', 'a' => '<p>画面が小さい、文字サイズが大きいなどの理由で図形を適切に表示できない場合に表示されます。このときは採点を行いません。</p><ul><li>通常の練習では、スキップで次の問題に進んでください。</li><li>誤答復習では別の問題へのスキップはできません。画面の向きや文字サイズを変更することで表示できる場合があります。</li></ul>'],
        ['q' => '角度の問題や正解に疑問があります。', 'a' => '<p>該当するレベル、問題形式、表示された角度、入力した答えなど、分かる範囲の情報をお問い合わせフォームからお知らせください。</p>'],
    ];
    ?>
    <div class="al-intro">
        <p class="al-intro__kicker">ANGLE LAB</p>
        <p class="al-intro__text">図形と角度の練習アプリ「Angle Lab」のサポートページです。使い方や学習記録、不具合に関する情報をご確認いただけます。</p>
    </div>

    <section class="al-section" aria-labelledby="al-about">
        <h2 id="al-about" class="al-section__title">Angle Lab について</h2>
        <p>8つのレベル・19種類の問題形式で図形と角度を学ぶアプリです。図を見ながら手書きで考え、角度を入力して解答できます。学習進捗や間違えた問題の復習にも対応しています。</p>
        <p><a href="<?php echo esc_url(mytheme_angle_lab_url('top')); ?>">Angle Lab 公式ページ</a></p>
    </section>

    <section class="al-section" aria-labelledby="al-usage">
        <h2 id="al-usage" class="al-section__title">基本的な使い方</h2>
        <ol class="al-steps">
            <li>ホームから学習するレベル・問題形式を選びます。</li>
            <li>図形を確認し、必要に応じて手書きで考えます。</li>
            <li>テンキーで角度を入力し、「決定」を押します。</li>
            <li>学習進捗から記録を確認し、誤答一覧から復習します。</li>
        </ol>
    </section>

    <section class="al-section" aria-labelledby="al-faq">
        <h2 id="al-faq" class="al-section__title">よくある質問</h2>
        <div class="al-faq">
            <?php foreach ( $faqs as $faq ) : ?>
                <div class="al-card al-faq__item">
                    <h3 class="al-card__title"><span class="al-faq__q" aria-hidden="true">Q.</span><span class="screen-reader-text">質問：</span><?php echo esc_html($faq['q']); ?></h3>
                    <div class="al-card__text"><?php echo wp_kses_post($faq['a']); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="al-section" aria-labelledby="al-report">
        <h2 id="al-report" class="al-section__title">不具合・改善要望のお問い合わせ</h2>
        <p>不具合や数学の問題に関するご指摘、使い方のご質問、改善要望を受け付けています。</p>
        <p>以下の内容を、分かる範囲でお知らせいただくと状況を確認しやすくなります。</p>
        <ul>
            <li>お使いの端末の種類（iPhone、iPadなど）とOSバージョン</li>
            <li>アプリのバージョン</li>
            <li>該当するレベル・問題形式</li>
            <li>発生した状況と操作手順</li>
        </ul>
        <p class="al-note">学校名、住所、学習者本人の氏名など、対応に不要な個人情報の送信はお控えください。未成年の方は必要に応じて保護者や先生と相談してください。</p>
        <div class="al-contact">
            <p class="al-contact__title">お問い合わせ窓口</p>
            <p>塾講師K5の学習準備室のお問い合わせフォームをご利用ください。本文に「Angle Lab」と明記してください。返信まで数日お時間をいただく場合があります。</p>
            <p class="al-actions"><?php echo mytheme_angle_lab_button(mytheme_angle_lab_contact_url(), 'お問い合わせフォームを開く'); ?></p>
        </div>
    </section>

    <section class="al-section" aria-labelledby="al-policy">
        <h2 id="al-policy" class="al-section__title">プライバシーポリシー</h2>
        <p>学習記録の保存や個人情報の取り扱いについては、<a href="<?php echo esc_url(mytheme_angle_lab_url('privacy')); ?>">Angle Lab 専用プライバシーポリシー</a>をご覧ください。</p>
    </section>
    <?php
}
