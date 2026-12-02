<?php
if ( ! defined('ABSPATH') ) exit;

require_once __DIR__ . '/document-layout.php';

/**
 * プライバシーポリシー
 * - 文面の編集はこのファイルだけでOK（項目を足すと目次も自動で増える）
 */
function mytheme_privacy_policy_dates(): array {
    return [
        'established' => '2026-01-16',
        'updated'     => '2026-12-02',
    ];
}

/**
 * @return array<int,array{id:string,title:string,html:string}>
 */
function mytheme_privacy_policy_sections(string $contact_url): array {
    $link = 'mytheme_legal_external_link';

    return [
        [
            'id'    => 'privacy-collect',
            'title' => '取得する情報',
            'html'  =>
                '<p>当サイトでは、お問い合わせ等の際に、お名前（ハンドルネーム）・メールアドレス・お問い合わせ内容等の情報をご提供いただく場合があります。</p>' .
                '<p>当サイトのお問い合わせフォームは、Google LLC が提供する「Googleフォーム」を利用しています。フォームに入力された情報は、当サイト運営者に送信されるほか、Google LLC によって収集・保存される場合があります。Google による情報の取り扱いについては、' . $link('https://policies.google.com/privacy', 'Google プライバシーポリシー') . 'をご確認ください。</p>' .
                '<p>また、当サイトは広告配信やアクセス解析に関連して、Cookie等により利用状況に関する情報を取得する場合があります。</p>',
        ],
        [
            'id'    => 'privacy-purpose',
            'title' => '利用目的',
            'html'  =>
                '<ul>' .
                '<li>お問い合わせへの対応、必要なご連絡のため</li>' .
                '<li>当サイトの利便性向上、品質改善のため</li>' .
                '<li>アクセス状況の分析・把握のため</li>' .
                '</ul>',
        ],
        [
            'id'    => 'privacy-ads',
            'title' => '広告配信について（Google AdSense）',
            'html'  =>
                '<p>当サイトは第三者配信の広告サービス（Google AdSense）を利用します（または利用する予定があります）。</p>' .
                '<p>第三者配信事業者は、ユーザーの興味に応じた広告を表示するためにCookie等を使用することがあります。</p>' .
                '<p>Googleによる広告におけるCookieの取り扱いについては、' . $link('https://policies.google.com/technologies/ads', 'Google 広告に関するポリシー') . 'をご確認ください。</p>',
        ],
        [
            'id'    => 'privacy-analytics',
            'title' => 'アクセス解析について（Google Analytics）',
            'html'  =>
                '<p>当サイトでは、アクセス解析ツール「Google Analytics」を利用しています。</p>' .
                '<p>Google Analyticsは、トラフィックデータの収集のためにCookie等を使用します。これらのデータは匿名で収集されており、個人を特定するものではありません。</p>' .
                '<div class="legal-doc-note">' .
                '<p class="legal-doc-note__title">収集される情報の例</p>' .
                '<ul>' .
                '<li>閲覧したページ、滞在時間、参照元（検索/他サイト/SNS等）</li>' .
                '<li>ブラウザ/OS/端末情報</li>' .
                '<li>おおよその地域情報（国/都道府県等）</li>' .
                '</ul>' .
                '</div>' .
                '<p>Google Analyticsのデータ利用については、' . $link('https://policies.google.com/technologies/partner-sites', 'Google のサービスを使用するサイトやアプリから収集した情報の Google による使用') . 'をご確認ください。</p>' .
                '<p>ユーザーは、ブラウザ設定によりCookieを無効にすることで収集を拒否できます。また、' . $link('https://tools.google.com/dlpage/gaoptout', 'Google アナリティクス オプトアウト アドオン') . 'により無効化することも可能です。</p>',
        ],
        [
            'id'    => 'privacy-cookie',
            'title' => 'Cookieの利用について',
            'html'  =>
                '<p>当サイトでは、利便性向上のためCookieを使用する場合があります（例：電子書籍ページの表示言語の保持など）。</p>' .
                '<p>ブラウザ設定によりCookieを無効化することも可能ですが、サイトの一部機能が利用できなくなる場合があります。</p>',
        ],
        [
            'id'    => 'privacy-third-party',
            'title' => '個人情報の第三者提供',
            'html'  => '<p>当サイトは、法令に基づく場合を除き、本人の同意なく個人情報を第三者に提供しません。</p>',
        ],
        [
            'id'    => 'privacy-security',
            'title' => '安全管理措置',
            'html'  => '<p>当サイトは、取得した情報の漏えい・改ざん・不正アクセス等を防止するために、適切な安全管理措置を講じるよう努めます。</p>',
        ],
        [
            'id'    => 'privacy-retention',
            'title' => '保管期間',
            'html'  => '<p>お問い合わせ内容は、対応のために必要な期間保管し、一定期間経過後に削除します。</p>',
        ],
        [
            'id'    => 'privacy-contact',
            'title' => 'お問い合わせ窓口',
            'html'  => '<p>当サイトへのお問い合わせは、「<a href="' . esc_url($contact_url) . '">お問い合わせ</a>」ページよりご連絡ください。</p>',
        ],
        [
            'id'    => 'privacy-changes',
            'title' => 'ポリシーの変更',
            'html'  => '<p>本ポリシーは、法令の改正や運営方針の変更等により、予告なく変更する場合があります。</p>',
        ],
    ];
}

function mytheme_render_privacy_policy_page(): void {
    mytheme_render_legal_document_page([
        'lead'         => '当サイト（「' . get_bloginfo('name') . '」、以下「当サイト」）は、個人情報の保護に最大限配慮し、以下のとおりプライバシーポリシーを定めます。',
        'dates'        => mytheme_privacy_policy_dates(),
        'sections'     => mytheme_privacy_policy_sections(mytheme_legal_contact_url()),
        'contact_text' => '内容のご確認や削除のご依頼などは、お問い合わせフォームより受け付けております。',
    ]);
}
